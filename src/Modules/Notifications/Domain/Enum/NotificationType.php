<?php

namespace App\Modules\Notifications\Domain\Enum;

enum NotificationType: string
{
    case CONFIRMATION = 'confirmation';
    case CANCELLATION = 'cancellation';
    case REMINDER = 'reminder';
    case STOCK_LOW = 'stock_low';
}
