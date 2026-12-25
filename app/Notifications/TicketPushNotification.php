<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class TicketPushNotification extends Notification
{
    use Queueable;

    public function __construct(
        private string $title,
        private string $body,
        private string $url,
        private string $tag = 'ticket',
    ) {}

    public function via($notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->title)
            ->icon('/images/E1Icon.webp')
            ->body($this->body)
            ->tag($this->tag)
            ->vibrate([200, 100, 200])
            ->data(['url' => $this->url])
            ->options(['TTL' => 86400, 'urgency' => 'high']);
    }
}
