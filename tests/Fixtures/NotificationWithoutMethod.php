<?php

declare(strict_types=1);

namespace Bhhaskin\LaravelWebpush\Tests\Fixtures;

use Illuminate\Notifications\Notification;

class NotificationWithoutMethod extends Notification
{
    /**
     * @return array<int, string>
     */
    public function via(mixed $notifiable): array
    {
        return ['webpush'];
    }
}
