<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MemberInboxNotification extends Notification
{
    use Queueable;

    public string $title;
    public string $body;
    public ?string $url;
    public string $type;
    public array $meta;

    public function __construct(
        string $title,
        string $body,
        ?string $url = null,
        string $type = 'info',
        array $meta = []
    ) {
        $this->title = $title;
        $this->body = $body;
        $this->url = $url;
        $this->type = $type;
        $this->meta = $meta;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'type' => $this->type,
            'meta' => $this->meta,
        ];
    }
}
