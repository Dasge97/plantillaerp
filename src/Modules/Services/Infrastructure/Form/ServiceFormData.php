<?php

namespace App\Modules\Services\Infrastructure\Form;

use App\Modules\Services\Domain\Entity\Service;

final class ServiceFormData
{
    public string $name = '';

    public int $priceAmountInCents = 0;

    public int $durationMinutes = 30;

    public bool $isActive = true;

    public static function fromEntity(Service $service): self
    {
        $data = new self();
        $data->name = $service->getName();
        $data->priceAmountInCents = $service->getPrice()->getAmountInCents();
        $data->durationMinutes = $service->getDurationMinutes();
        $data->isActive = $service->isActive();

        return $data;
    }
}
