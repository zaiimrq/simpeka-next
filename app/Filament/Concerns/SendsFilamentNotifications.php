<?php

namespace App\Filament\Concerns;

use Filament\Notifications\Notification;
use Livewire\Attributes\Renderless;

trait SendsFilamentNotifications
{
    /**
     * Dipanggil langsung dari Alpine.js untuk memunculkan popup default Filament di kanan atas
     * tanpa memicu re-render DOM Livewire.
     */
    #[Renderless]
    public function notify(
        string $title,
        ?string $body = null,
        string $type = 'info',
    ): void {
        $this->pushFilamentNotification($title, $body, $type);
    }

    protected function pushFilamentNotification(
        string $title,
        ?string $body = null,
        string $type = 'info',
    ): void {
        $notification = Notification::make()->title($title);

        if (filled($body)) {
            $notification->body($body);
        }

        match ($type) {
            'success' => $notification->success(),
            'warning' => $notification->warning(),
            'danger', 'error' => $notification->danger(),
            default => $notification->info(),
        };

        $notification->send();
    }
}
