<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** One simple shape for every in-app message. */
class PharmaNotification extends Notification
{
    public function __construct(
        private readonly string $kind,
        private readonly string $title,
        private readonly string $body,
        private readonly string $url = '/account',
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return ['kind' => $this->kind, 'title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }
}
