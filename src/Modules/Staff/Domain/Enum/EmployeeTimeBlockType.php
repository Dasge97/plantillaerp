<?php

namespace App\Modules\Staff\Domain\Enum;

enum EmployeeTimeBlockType: string
{
    case ABSENCE = 'absence';
    case BREAK = 'break';
    case BLOCKED = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::ABSENCE => 'Ausencia',
            self::BREAK => 'Pausa',
            self::BLOCKED => 'Bloqueo',
        };
    }
}
