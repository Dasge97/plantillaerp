<?php

namespace App\Modules\Reservations\Domain\ValueObject;

use InvalidArgumentException;

final class ReservationCode
{
    public function __construct(private readonly string $value)
    {
        if (!preg_match('/^[A-Z0-9]{6,32}$/', $value)) {
            throw new InvalidArgumentException('Reservation code format is invalid.');
        }
    }

    public static function generate(): self
    {
        return new self(strtoupper(bin2hex(random_bytes(4))));
    }

    public function value(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
