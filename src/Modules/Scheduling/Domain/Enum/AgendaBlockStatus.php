<?php

namespace App\Modules\Scheduling\Domain\Enum;

enum AgendaBlockStatus: string
{
    case OPEN = 'open';
    case BUSY = 'busy';
    case BLOCKED = 'blocked';
}
