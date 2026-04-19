<?php

declare(strict_types=1);

namespace Bhhaskin\LaravelWebpush\Tests\Fixtures;

use Bhhaskin\LaravelWebpush\Messages\WebPushMessage;
use Illuminate\Notifications\Notification;

class TestNotification extends Notification
{
    public function __construct(
        public string $title = 'Hello',
        public string $body = 'World',
        public ?string $url = null,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(mixed $notifiable): array
    {
        return ['webpush'];
    }

    public function toWebPush(mixed $notifiable): WebPushMessage
    {
        $message = WebPushMessage::create($this->title, $this->body)
            ->icon('/icons/icon-192.png')
            ->tag('test')
            ->withData(['source' => 'tests']);

        if ($this->url !== null) {
            $message->url($this->url);
        }

        return $message;
    }
}
