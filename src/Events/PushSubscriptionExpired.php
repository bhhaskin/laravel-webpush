<?php

declare(strict_types=1);

namespace Bhhaskin\LaravelWebpush\Events;

use Bhhaskin\LaravelWebpush\Models\PushSubscription;
use Illuminate\Foundation\Events\Dispatchable;

class PushSubscriptionExpired
{
    use Dispatchable;

    public function __construct(
        public readonly PushSubscription $subscription,
        public readonly ?int $statusCode = null,
        public readonly ?string $reason = null,
    ) {
    }
}
