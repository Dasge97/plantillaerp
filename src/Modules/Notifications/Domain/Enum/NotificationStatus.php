<?php

namespace App\Modules\Notifications\Domain\Enum;

enum NotificationStatus: string
{
    case QUEUED = 'queued';
    case SENT = 'sent';
    case FAILED = 'failed';
}
