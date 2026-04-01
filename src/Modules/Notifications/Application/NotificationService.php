<?php

namespace App\Modules\Notifications\Application;

use App\Core\Company\Domain\Entity\Company;
use App\Modules\Inventory\Domain\Entity\InventoryItem;
use App\Modules\Inventory\Domain\Entity\Product;
use App\Modules\Notifications\Domain\Entity\NotificationLog;
use App\Modules\Notifications\Domain\Enum\NotificationChannel;
use App\Modules\Notifications\Domain\Enum\NotificationType;
use App\Modules\Notifications\Infrastructure\Persistence\Doctrine\NotificationLogRepository;
use App\Modules\Notifications\Application\NotificationSettingsProvider;
use App\Modules\Reservations\Domain\Entity\Reservation;
use App\Modules\Reservations\Domain\Enum\ReservationStatus;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;

final class NotificationService
{
    public function __construct(
        private readonly NotificationLogRepository $notificationLogRepository,
        private readonly FakeNotificationSender $sender,
        private readonly NotificationSettingsProvider $settingsProvider,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function sendConfirmation(Reservation $reservation): void
    {
        if ($reservation->getStatus() !== ReservationStatus::CONFIRMED) {
            return;
        }
        $settings = $this->settingsProvider->getOrCreate($reservation->getCompany());
        if (!$settings->isConfirmationEnabled()) {
            return;
        }
        $channel = $this->resolveChannel($settings);
        if (null === $channel) {
            return;
        }
        $this->createAndSend(
            $reservation->getCompany(),
            NotificationType::CONFIRMATION,
            $channel,
            $reservation->getClient()->getPhone(),
            [
                'reservation' => (string) $reservation->getId(),
                'when' => $reservation->getStartDateTime()->format(DATE_ATOM),
                'service' => $reservation->getService()->getName(),
                'employee' => $reservation->getEmployee()->getName(),
            ],
        );
    }

    public function sendCancellation(Reservation $reservation): void
    {
        if ($reservation->getStatus() !== ReservationStatus::CANCELLED) {
            return;
        }
        $settings = $this->settingsProvider->getOrCreate($reservation->getCompany());
        if (!$settings->isCancellationEnabled()) {
            return;
        }
        $channel = $this->resolveChannel($settings);
        if (null === $channel) {
            return;
        }
        $this->createAndSend(
            $reservation->getCompany(),
            NotificationType::CANCELLATION,
            $channel,
            $reservation->getClient()->getPhone(),
            [
                'reservation' => (string) $reservation->getId(),
                'when' => $reservation->getStartDateTime()->format(DATE_ATOM),
                'service' => $reservation->getService()->getName(),
                'employee' => $reservation->getEmployee()->getName(),
            ],
        );
    }

    public function sendReminder(Reservation $reservation): void
    {
        if ($reservation->getStatus() !== ReservationStatus::CONFIRMED) {
            return;
        }
        $settings = $this->settingsProvider->getOrCreate($reservation->getCompany());
        if (!$settings->isReminderEnabled()) {
            return;
        }
        $channel = $this->resolveChannel($settings);
        if (null === $channel) {
            return;
        }
        $this->createAndSend(
            $reservation->getCompany(),
            NotificationType::REMINDER,
            $channel,
            $reservation->getClient()->getPhone(),
            [
                'reservation' => (string) $reservation->getId(),
                'when' => $reservation->getStartDateTime()->format(DATE_ATOM),
                'service' => $reservation->getService()->getName(),
                'employee' => $reservation->getEmployee()->getName(),
            ],
        );
    }

    public function sendStockLow(Company $company, Product $product, InventoryItem $item): void
    {
        if ($item->getStockCurrent() > $item->getStockMinimum()) {
            return;
        }
        $settings = $this->settingsProvider->getOrCreate($company);
        if (!$settings->isStockLowEnabled()) {
            return;
        }

        $this->createAndSend(
            $company,
            NotificationType::STOCK_LOW,
            $this->resolveChannel($settings) ?? NotificationChannel::EMAIL,
            null,
            [
                'product' => $product->getName(),
                'sku' => $product->getSku(),
                'stock' => $item->getStockCurrent(),
                'minimum' => $item->getStockMinimum(),
            ],
        );
    }

    public function sendManual(Company $company, NotificationType $type, NotificationChannel $channel, ?string $recipient, array $payload): void
    {
        $this->createAndSend($company, $type, $channel, $recipient, $payload);
    }

    private function createAndSend(Company $company, NotificationType $type, NotificationChannel $channel, ?string $recipient, array $payload): void
    {
        $notification = new NotificationLog($company, $type, $channel, $recipient, $payload);
        $this->entityManager->persist($notification);

        try {
            $this->sender->send($notification);
        } catch (\Throwable $exception) {
            $notification->markFailed($exception->getMessage());
        }

        $this->entityManager->flush();
    }

    private function resolveChannel(\App\Modules\Notifications\Domain\Entity\NotificationSettings $settings): ?NotificationChannel
    {
        if ($settings->isSmsEnabled()) {
            return NotificationChannel::SMS;
        }
        if ($settings->isEmailEnabled()) {
            return NotificationChannel::EMAIL;
        }

        return null;
    }
}
