<?php

namespace App\Modules\Notifications\Application;

use App\Modules\Notifications\Domain\Entity\NotificationLog;

/**
 * Demo sender: marca como enviado siempre.
 */
final class FakeNotificationSender
{
    public function send(NotificationLog $notification): void
    {
        // En un futuro aquí se llamaría a email/SMS real
        $notification->markSent();
    }
}
