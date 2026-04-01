<?php

namespace App\Modules\Notifications\Domain\Entity;

use App\Core\Company\Domain\Entity\Company;
use App\Modules\Notifications\Infrastructure\Persistence\Doctrine\NotificationSettingsRepository;
use App\Shared\Domain\Model\TimestampableTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\UuidV7;

#[ORM\Entity(repositoryClass: NotificationSettingsRepository::class)]
#[ORM\Table(name: 'notification_settings')]
#[ORM\HasLifecycleCallbacks]
class NotificationSettings
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private UuidV7 $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Company $company;

    #[ORM\Column(options: ['default' => true])]
    private bool $smsEnabled = true;

    #[ORM\Column(options: ['default' => true])]
    private bool $emailEnabled = true;

    #[ORM\Column(options: ['default' => true])]
    private bool $reminderEnabled = true;

    #[ORM\Column(options: ['default' => 24])]
    private int $reminderHours = 24;

    #[ORM\Column(options: ['default' => true])]
    private bool $confirmationEnabled = true;

    #[ORM\Column(options: ['default' => true])]
    private bool $cancellationEnabled = true;

    #[ORM\Column(options: ['default' => true])]
    private bool $stockLowEnabled = true;

    public function __construct(Company $company)
    {
        $this->id = new UuidV7();
        $this->company = $company;
    }

    public function getCompany(): Company
    {
        return $this->company;
    }

    public function isSmsEnabled(): bool
    {
        return $this->smsEnabled;
    }

    public function setSmsEnabled(bool $enabled): void
    {
        $this->smsEnabled = $enabled;
    }

    public function isEmailEnabled(): bool
    {
        return $this->emailEnabled;
    }

    public function setEmailEnabled(bool $enabled): void
    {
        $this->emailEnabled = $enabled;
    }

    public function isReminderEnabled(): bool
    {
        return $this->reminderEnabled;
    }

    public function setReminderEnabled(bool $enabled): void
    {
        $this->reminderEnabled = $enabled;
    }

    public function getReminderHours(): int
    {
        return $this->reminderHours;
    }

    public function setReminderHours(int $hours): void
    {
        $this->reminderHours = max(1, $hours);
    }

    public function isConfirmationEnabled(): bool
    {
        return $this->confirmationEnabled;
    }

    public function setConfirmationEnabled(bool $enabled): void
    {
        $this->confirmationEnabled = $enabled;
    }

    public function isCancellationEnabled(): bool
    {
        return $this->cancellationEnabled;
    }

    public function setCancellationEnabled(bool $enabled): void
    {
        $this->cancellationEnabled = $enabled;
    }

    public function isStockLowEnabled(): bool
    {
        return $this->stockLowEnabled;
    }

    public function setStockLowEnabled(bool $enabled): void
    {
        $this->stockLowEnabled = $enabled;
    }

    public function update(
        bool $smsEnabled,
        bool $emailEnabled,
        bool $reminderEnabled,
        int $reminderHours,
        bool $confirmationEnabled,
        bool $cancellationEnabled,
        bool $stockLowEnabled,
    ): void {
        $this->smsEnabled = $smsEnabled;
        $this->emailEnabled = $emailEnabled;
        $this->reminderEnabled = $reminderEnabled;
        $this->reminderHours = max(1, $reminderHours);
        $this->confirmationEnabled = $confirmationEnabled;
        $this->cancellationEnabled = $cancellationEnabled;
        $this->stockLowEnabled = $stockLowEnabled;
    }
}
