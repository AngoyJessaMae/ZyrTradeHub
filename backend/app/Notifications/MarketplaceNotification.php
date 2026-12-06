<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class MarketplaceNotification extends Notification
{
    public function __construct(
        private readonly string $kind,
        private readonly string $message,
        private readonly string $url,
        private readonly array $metadata = [],
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            ...$this->metadata,
            'kind' => $this->kind,
            'message' => $this->message,
            'url' => $this->url,
        ];
    }
}