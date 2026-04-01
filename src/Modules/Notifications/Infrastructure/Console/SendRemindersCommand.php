<?php

namespace App\Modules\Notifications\Infrastructure\Console;

use App\Modules\Notifications\Application\NotificationService;
use App\Modules\Reservations\Domain\Enum\ReservationStatus;
use App\Modules\Reservations\Infrastructure\Persistence\Doctrine\ReservationRepository;
use DateInterval;
use DateTimeImmutable;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:notifications:send-reminders', description: 'Envía recordatorios de reservas próximas (demo, transport falso)')]
final class SendRemindersCommand extends Command
{
    public function __construct(
        private readonly ReservationRepository $reservationRepository,
        private readonly NotificationService $notificationService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $now = new DateTimeImmutable();
        $windowStart = $now->add(new DateInterval('PT23H30M'));
        $windowEnd = $now->add(new DateInterval('PT24H30M'));

        $reservations = $this->reservationRepository->findConfirmedBetween($windowStart, $windowEnd);

        foreach ($reservations as $reservation) {
            $this->notificationService->sendReminder($reservation);
        }

        $output->writeln(sprintf('Recordatorios procesados: %d', count($reservations)));

        return Command::SUCCESS;
    }
}
