<?php

namespace App\Filament\Concerns;

use Filament\Notifications\Notification;

trait HasFilamentNotifications
{
    public function sendFilamentNotification(
        string $type,
        string $title,
        ?string $body = null,
    ): void {
        $notification = Notification::make()->title($title);

        if (filled($body)) {
            $notification->body($body);
        }

        match ($type) {
            'success' => $notification->success(),
            'warning' => $notification->warning(),
            'error', 'danger' => $notification->danger(),
            default => $notification->info(),
        };

        $notification->send();
    }
}
