<?php

declare(strict_types=1);

namespace Bhhaskin\LaravelWebpush\Exceptions;

use RuntimeException;

class CouldNotSendNotification extends RuntimeException
{
    public static function missingToWebPushMethod(string $notification): self
    {
        return new self(
            "Notification [{$notification}] does not define a toWebPush() method. "
            ."Add: public function toWebPush(\$notifiable): WebPushMessage { ... }",
        );
    }

    public static function missingVapidConfiguration(): self
    {
        return new self(
            'VAPID configuration is missing. Set VAPID_SUBJECT, VAPID_PUBLIC_KEY, '
            .'and VAPID_PRIVATE_KEY in your environment, or publish config/webpush.php.',
        );
    }
}
