<?php

namespace App\Modules\Scheduling\Domain\Enum;

enum AgendaBlockType: string
{
    case SHIFT = 'shift';
    case RESERVATION = 'reservation';
    case MANUAL_BLOCK = 'manual_block';

    public function label(): string
    {
        return match ($this) {
            self::SHIFT => 'Turno',
            self::RESERVATION => 'Reserva',
            self::MANUAL_BLOCK => 'Bloqueo',
        };
    }
}
