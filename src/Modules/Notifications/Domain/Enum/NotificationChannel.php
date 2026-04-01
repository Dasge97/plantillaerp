<?php

namespace App\Modules\Notifications\Domain\Enum;

enum NotificationChannel: string
{
    case EMAIL = 'email';
    case SMS = 'sms';
}
