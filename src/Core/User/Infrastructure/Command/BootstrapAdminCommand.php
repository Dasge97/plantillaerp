<?php

namespace App\Core\User\Infrastructure\Command;

use App\Core\Company\Domain\Entity\Company;
use App\Core\Company\Infrastructure\Persistence\Doctrine\CompanyRepository;
use App\Core\User\Domain\Entity\User;
use App\Core\User\Domain\Enum\UserRole;
use App\Core\User\Infrastructure\Persistence\Doctrine\UserRepository;
use App\Modules\Clients\Domain\Entity\Client;
use App\Modules\Clients\Infrastructure\Persistence\Doctrine\ClientRepository;
use App\Modules\Reservations\Domain\Entity\Reservation;
use App\Modules\Reservations\Infrastructure\Persistence\Doctrine\ReservationRepository;
use App\Modules\Services\Domain\Entity\Service;
use App\Modules\Services\Infrastructure\Persistence\Doctrine\ServiceRepository;
use App\Modules\Staff\Domain\Entity\Employee;
use App\Modules\Staff\Domain\Entity\EmployeeTimeBlock;
use App\Modules\Staff\Domain\Enum\EmployeeTimeBlockType;
use App\Modules\Staff\Infrastructure\Persistence\Doctrine\EmployeeRepository;
use App\Modules\Staff\Infrastructure\Persistence\Doctrine\EmployeeTimeBlockRepository;
use App\Shared\Domain\ValueObject\Money;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:bootstrap-admin', description: 'Creates the default company and admin user if they do not exist.')]
final class BootstrapAdminCommand extends Command
{
    public function __construct(
        private readonly CompanyRepository $companyRepository,
        private readonly UserRepository $userRepository,
        private readonly ServiceRepository $serviceRepository,
        private readonly ClientRepository $clientRepository,
        private readonly EmployeeRepository $employeeRepository,
        private readonly EmployeeTimeBlockRepository $employeeTimeBlockRepository,
        private readonly ReservationRepository $reservationRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $company = $this->companyRepository->findDefaultCompany();
        if (!$company instanceof Company) {
            $company = new Company('PlantillaERP Demo', 'plantillaerp-demo');
            $company->changeContactPhone('910000000');
            $company->changeBookingIntervalMinutes(30);
            $this->entityManager->persist($company);
            $output->writeln('<info>Default company created.</info>');
        }

        $admin = $this->userRepository->findOneBy(['email' => 'admin@plantillaerp.local']);
        if (!$admin instanceof User) {
            $admin = new User($company, 'admin@plantillaerp.local', [UserRole::ADMIN->value]);
            $admin->setPassword($this->passwordHasher->hashPassword($admin, 'admin1212'));
            $this->entityManager->persist($admin);
            $output->writeln('<info>Admin user created.</info>');
        } else {
            $output->writeln('<comment>Admin user already exists. Password kept unchanged.</comment>');
        }

        $this->entityManager->flush();

        $services = $this->seedServices($company, $output);
        $clients = $this->seedClients($company, $output);
        $employee = $this->seedEmployee($company, $services, $output);
        $this->seedTimeBlocks($company, $employee, $output);
        $this->seedReservations($company, $clients, $services, $employee, $output);

        $this->entityManager->flush();

        return Command::SUCCESS;
    }

    /** @return list<Service> */
    private function seedServices(Company $company, OutputInterface $output): array
    {
        $services = $this->serviceRepository->findByCompany($company);
        if ($services !== []) {
            $output->writeln('<comment>Demo services already exist.</comment>');

            return $services;
        }

        $catalog = [
            ['Corte premium', 1800, 45],
            ['Color express', 3200, 90],
            ['Masaje relajante', 3900, 60],
        ];

        foreach ($catalog as [$name, $priceInCents, $durationMinutes]) {
            $service = new Service($company, $name, new Money($priceInCents), $durationMinutes);
            $this->entityManager->persist($service);
            $services[] = $service;
        }

        $output->writeln('<info>Demo services created.</info>');

        return $services;
    }

    /** @return list<Client> */
    private function seedClients(Company $company, OutputInterface $output): array
    {
        $clients = $this->clientRepository->findByCompany($company);
        if ($clients !== []) {
            $output->writeln('<comment>Demo clients already exist.</comment>');

            return $clients;
        }

        $fixtures = [
            ['Laura Martin', '600111222', 'Prefiere cita a primera hora.'],
            ['Carlos Vega', '600333444', 'Suele reservar color y corte juntos.'],
            ['Ines Romero', '600555666', null],
        ];

        foreach ($fixtures as [$name, $phone, $notes]) {
            $client = new Client($company, $name, $phone, $notes);
            $this->entityManager->persist($client);
            $clients[] = $client;
        }

        $output->writeln('<info>Demo clients created.</info>');

        return $clients;
    }

    private function seedEmployee(Company $company, array $services, OutputInterface $output): Employee
    {
        $employeeUser = $this->userRepository->findOneBy(['email' => 'maria@plantillaerp.local']);
        if ($employeeUser instanceof User) {
            $employee = $this->employeeRepository->findOneByUser($employeeUser);
            if ($employee instanceof Employee) {
                $output->writeln('<comment>Demo employee already exists.</comment>');

                return $employee;
            }
        } else {
            $employeeUser = new User($company, 'maria@plantillaerp.local', [UserRole::EMPLOYEE->value]);
            $employeeUser->setPassword($this->passwordHasher->hashPassword($employeeUser, 'empleado1212'));
            $this->entityManager->persist($employeeUser);
        }

        $employee = new Employee($company, $employeeUser, 'Maria Torres');
        $employee->updateWorkingHours(new DateTimeImmutable('09:00'), new DateTimeImmutable('18:00'));
        $employee->synchronizeWorkingDays([1 => true, 2 => true, 3 => true, 4 => true, 5 => true, 6 => false, 7 => false]);
        foreach (array_slice($services, 0, 2) as $service) {
            $employee->assignService($service);
        }

        $this->entityManager->persist($employee);
        $output->writeln('<info>Demo employee created.</info>');

        return $employee;
    }

    private function seedReservations(Company $company, array $clients, array $services, Employee $employee, OutputInterface $output): void
    {
        if ($this->reservationRepository->count([]) > 0) {
            $existingReservations = $this->reservationRepository->findHistoryForClient($clients[0]);
            foreach ($existingReservations as $reservation) {
                if (null === $reservation->getInternalNotes()) {
                    $reservation->changeInternalNotes('Cliente habitual. Confirmar si quiere lavado adicional al llegar.');
                }
            }

            foreach ($this->reservationRepository->findHistoryForClient($clients[1]) as $reservation) {
                if (null === $reservation->getInternalNotes()) {
                    $reservation->changeInternalNotes('Traer referencia del tono antes de iniciar el servicio.');
                }
            }

            foreach ($this->reservationRepository->findAll() as $reservation) {
                if (null === $reservation->getInternalNotes()) {
                    $reservation->changeInternalNotes('Seguimiento operativo pendiente de completar.');
                }
            }

            $output->writeln('<comment>Demo reservations already exist. Notes synchronized.</comment>');

            return;
        }

        $firstSlot = new DateTimeImmutable('tomorrow 10:00');
        $secondSlot = new DateTimeImmutable('tomorrow 12:00');

        $firstReservation = new Reservation($company, $clients[0], $services[0], $employee, $firstSlot);
        $firstReservation->confirm();
        $firstReservation->changeInternalNotes('Cliente habitual. Confirmar si quiere lavado adicional al llegar.');
        $secondReservation = new Reservation($company, $clients[1], $services[1], $employee, $secondSlot);
        $secondReservation->changeInternalNotes('Traer referencia del tono antes de iniciar el servicio.');

        $this->entityManager->persist($firstReservation);
        $this->entityManager->persist($secondReservation);

        $output->writeln('<info>Demo reservations created.</info>');
    }

    private function seedTimeBlocks(Company $company, Employee $employee, OutputInterface $output): void
    {
        if ([] !== $this->employeeTimeBlockRepository->findByCompany($company, (string) $employee->getId())) {
            $output->writeln('<comment>Demo time blocks already exist.</comment>');

            return;
        }

        $lunchBreak = new EmployeeTimeBlock(
            $company,
            $employee,
            EmployeeTimeBlockType::BREAK,
            'Pausa comida',
            new DateTimeImmutable('tomorrow 14:00'),
            new DateTimeImmutable('tomorrow 15:00'),
            'Bloqueo operativo de ejemplo para la agenda demo.',
        );

        $this->entityManager->persist($lunchBreak);
        $output->writeln('<info>Demo time block created.</info>');
    }
}
