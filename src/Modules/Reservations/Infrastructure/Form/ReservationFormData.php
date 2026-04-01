<?php

namespace App\Modules\Reservations\Infrastructure\Form;

use App\Modules\Clients\Domain\Entity\Client;
use App\Modules\Reservations\Domain\Entity\Reservation;
use App\Modules\Reservations\Domain\Enum\ReservationStatus;
use App\Modules\Services\Domain\Entity\Service;
use App\Modules\Staff\Domain\Entity\Employee;
use DateTimeImmutable;

final class ReservationFormData
{
    public ?Client $client = null;

    public ?Service $service = null;

    public ?Employee $employee = null;

    public ?DateTimeImmutable $startDateTime = null;

    public ReservationStatus $status = ReservationStatus::PENDING;

    public ?string $internalNotes = null;

    public static function fromEntity(Reservation $reservation): self
    {
        $data = new self();
        $data->client = $reservation->getClient();
        $data->service = $reservation->getService();
        $data->employee = $reservation->getEmployee();
        $data->startDateTime = $reservation->getStartDateTime();
        $data->status = $reservation->getStatus();
        $data->internalNotes = $reservation->getInternalNotes();

        return $data;
    }
}
