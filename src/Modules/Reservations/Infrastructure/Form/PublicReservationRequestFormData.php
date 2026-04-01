<?php

namespace App\Modules\Reservations\Infrastructure\Form;

use App\Modules\Services\Domain\Entity\Service;
use App\Modules\Staff\Domain\Entity\Employee;
use DateTimeImmutable;

final class PublicReservationRequestFormData
{
    public string $clientName = '';

    public string $clientPhone = '';

    public ?Service $service = null;

    public ?Employee $employee = null;

    public ?DateTimeImmutable $startDateTime;

    public ?string $notes = null;

    public function __construct()
    {
        $this->startDateTime = new DateTimeImmutable('tomorrow 09:00');
    }
}
