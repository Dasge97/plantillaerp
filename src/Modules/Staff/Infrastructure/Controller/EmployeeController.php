<?php

namespace App\Modules\Staff\Infrastructure\Controller;

use App\Core\User\Domain\Entity\User;
use App\Core\User\Domain\Enum\UserRole;
use App\Modules\Staff\Domain\Entity\Employee;
use App\Modules\Staff\Infrastructure\Form\EmployeeFormData;
use App\Modules\Staff\Infrastructure\Form\EmployeeType;
use App\Modules\Staff\Infrastructure\Persistence\Doctrine\EmployeeRepository;
use App\Modules\Services\Infrastructure\Persistence\Doctrine\ServiceRepository;
use App\Modules\Scheduling\Application\AgendaBuilder;
use App\Shared\Infrastructure\Symfony\Controller\AuthenticatedUserTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

#[Route('/staff')]
final class EmployeeController extends AbstractController
{
    use AuthenticatedUserTrait;

    #[Route('', name: 'app_staff_index', methods: ['GET'])]
    public function index(EmployeeRepository $employeeRepository): Response
    {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);

        return $this->render('staff/index.html.twig', [
            'employees' => $employeeRepository->findByCompany($this->getAuthenticatedUser()->getCompany()),
        ]);
    }

    #[Route('/new', name: 'app_staff_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        ServiceRepository $serviceRepository,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        AgendaBuilder $agendaBuilder,
    ): Response {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        $currentUser = $this->getAuthenticatedUser();
        $data = new EmployeeFormData();
        $form = $this->createForm(EmployeeType::class, $data, [
            'services' => $serviceRepository->findByCompany($currentUser->getCompany()),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user = new User($currentUser->getCompany(), $data->email, [UserRole::EMPLOYEE->value]);
            $user->setPassword($passwordHasher->hashPassword($user, (string) $data->plainPassword));

            $employee = new Employee($currentUser->getCompany(), $user, $data->name);
            $data->isActive ? $employee->activate() : $employee->deactivate();
            $employee->updateWorkingHours($data->workdayStartTime, $data->workdayEndTime);
            $employee->synchronizeWorkingDays([
                1 => $data->worksOnMonday,
                2 => $data->worksOnTuesday,
                3 => $data->worksOnWednesday,
                4 => $data->worksOnThursday,
                5 => $data->worksOnFriday,
                6 => $data->worksOnSaturday,
                7 => $data->worksOnSunday,
            ]);
            foreach ($data->services as $service) {
                $employee->assignService($service);
            }

            $entityManager->persist($user);
            $entityManager->persist($employee);
            $entityManager->flush();

            $agendaBuilder->rebuildRange(
                $currentUser->getCompany(),
                new \DateTimeImmutable('today 00:00:00'),
                (new \DateTimeImmutable('today 00:00:00'))->modify('+30 days')->setTime(23, 59, 59),
                [(string) $employee->getId()],
            );

            $this->addFlash('success', 'Empleado creado correctamente.');

            return $this->redirectToRoute('app_staff_index');
        }

        return $this->render('staff/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Nuevo empleado',
        ]);
    }

    #[Route('/{id}/edit', name: 'app_staff_edit', methods: ['GET', 'POST'])]
    public function edit(
        string $id,
        Request $request,
        EmployeeRepository $employeeRepository,
        ServiceRepository $serviceRepository,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        AgendaBuilder $agendaBuilder,
    ): Response {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        $employee = $employeeRepository->find(Uuid::fromString($id));
        if (!$employee instanceof Employee) {
            throw $this->createNotFoundException('Empleado no encontrado.');
        }

        $data = EmployeeFormData::fromEntity($employee);
        $form = $this->createForm(EmployeeType::class, $data, [
            'is_edit' => true,
            'services' => $serviceRepository->findByCompany($this->getAuthenticatedUser()->getCompany()),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $employee->rename($data->name);
            $data->isActive ? $employee->activate() : $employee->deactivate();
            $employee->updateWorkingHours($data->workdayStartTime, $data->workdayEndTime);
            $employee->synchronizeWorkingDays([
                1 => $data->worksOnMonday,
                2 => $data->worksOnTuesday,
                3 => $data->worksOnWednesday,
                4 => $data->worksOnThursday,
                5 => $data->worksOnFriday,
                6 => $data->worksOnSaturday,
                7 => $data->worksOnSunday,
            ]);
            $employee->getUser()->changeEmail($data->email);

            if (!empty($data->plainPassword)) {
                $employee->getUser()->setPassword($passwordHasher->hashPassword($employee->getUser(), $data->plainPassword));
            }

            foreach ($employee->getServices()->toArray() as $service) {
                $employee->revokeService($service);
            }
            foreach ($data->services as $service) {
                $employee->assignService($service);
            }

            $entityManager->flush();

            $agendaBuilder->rebuildRange(
                $employee->getCompany(),
                new \DateTimeImmutable('today 00:00:00'),
                (new \DateTimeImmutable('today 00:00:00'))->modify('+30 days')->setTime(23, 59, 59),
                [(string) $employee->getId()],
            );

            $this->addFlash('success', 'Empleado actualizado.');

            return $this->redirectToRoute('app_staff_index');
        }

        return $this->render('staff/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Editar empleado',
            'employee' => $employee,
        ]);
    }
}
