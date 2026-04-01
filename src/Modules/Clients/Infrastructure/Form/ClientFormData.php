<?php

namespace App\Modules\Clients\Infrastructure\Form;

use App\Modules\Clients\Domain\Entity\Client;

final class ClientFormData
{
    public string $name = '';

    public string $phone = '';

    public ?string $notes = null;

    public static function fromEntity(Client $client): self
    {
        $data = new self();
        $data->name = $client->getName();
        $data->phone = $client->getPhone();
        $data->notes = $client->getNotes();

        return $data;
    }
}
