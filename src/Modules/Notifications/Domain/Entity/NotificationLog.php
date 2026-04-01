<?php

namespace App\Modules\Notifications\Domain\Entity;

use App\Core\Company\Domain\Entity\Company;
use App\Modules\Notifications\Domain\Enum\NotificationChannel;
use App\Modules\Notifications\Domain\Enum\NotificationStatus;
use App\Modules\Notifications\Domain\Enum\NotificationType;
use App\Modules\Notifications\Infrastructure\Persistence\Doctrine\NotificationLogRepository;
use App\Shared\Domain\Model\TimestampableTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\UuidV7;

#[ORM\Entity(repositoryClass: NotificationLogRepository::class)]
#[ORM\Table(name: 'notifications')]
#[ORM\HasLifecycleCallbacks]
class NotificationLog
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private UuidV7 $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Company $company;

    #[ORM\Column(length: 64)]
    private string $type;

    #[ORM\Column(length: 32)]
    private string $channel;

    #[ORM\Column(length: 190, nullable: true)]
    private ?string $recipient = null;

    #[ORM\Column(type: 'json')]
    private array $payload = [];

    #[ORM\Column(length: 32)]
    private string $status;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $error = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $sentAt = null;

    public function __construct(Company $company, NotificationType $type, NotificationChannel $channel, ?string $recipient, array $payload)
    {
        $this->id = new UuidV7();
        $this->company = $company;
        $this->type = $type->value;
        $this->channel = $channel->value;
        $this->recipient = $recipient;
        $this->payload = $payload;
        $this->status = NotificationStatus::QUEUED->value;
    }

    public function markSent(): void
    {
        $this->status = NotificationStatus::SENT->value;
        $this->sentAt = new \DateTimeImmutable();
        $this->error = null;
    }

    public function markFailed(string $error): void
    {
        $this->status = NotificationStatus::FAILED->value;
        $this->error = $error;
    }

    public function getType(): NotificationType
    {
        return NotificationType::from($this->type);
    }

    public function getChannel(): NotificationChannel
    {
        return NotificationChannel::from($this->channel);
    }

    public function getRecipient(): ?string
    {
        return $this->recipient;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }
}
