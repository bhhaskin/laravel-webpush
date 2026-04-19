<?php

declare(strict_types=1);

namespace Bhhaskin\LaravelWebpush\Concerns;

use Bhhaskin\LaravelWebpush\Exceptions\EndpointAlreadyRegistered;
use Bhhaskin\LaravelWebpush\Models\PushSubscription;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property-read Collection<int, PushSubscription> $pushSubscriptions
 */
trait HasPushSubscriptions
{
    public function pushSubscriptions(): MorphMany
    {
        /** @var class-string<PushSubscription> $model */
        $model = config('webpush.model', PushSubscription::class);

        return $this->morphMany($model, 'owner');
    }

    /**
     * Laravel's Notification system calls routeNotificationFor('webpush'),
     * which resolves to this method. Return the subscriptions the channel
     * should deliver to.
     */
    public function routeNotificationForWebpush(): Collection
    {
        return $this->pushSubscriptions()->get();
    }

    public function addPushSubscription(
        string $endpoint,
        string $p256dhKey,
        string $authToken,
        ?string $contentEncoding = null,
        ?string $userAgent = null,
    ): PushSubscription {
        /** @var class-string<PushSubscription> $model */
        $model = config('webpush.model', PushSubscription::class);

        $existing = $model::query()->where('endpoint', $endpoint)->first();
        if ($existing !== null && ! $this->ownsPushSubscription($existing)) {
            throw EndpointAlreadyRegistered::forEndpoint($endpoint);
        }

        /** @var PushSubscription $subscription */
        $subscription = $this->pushSubscriptions()->updateOrCreate(
            ['endpoint' => $endpoint],
            [
                'p256dh_key' => $p256dhKey,
                'auth_token' => $authToken,
                'content_encoding' => $contentEncoding,
                'user_agent' => $userAgent,
            ],
        );

        return $subscription;
    }

    protected function ownsPushSubscription(PushSubscription $subscription): bool
    {
        return $subscription->owner_type === $this->getMorphClass()
            && (string) $subscription->owner_id === (string) $this->getKey();
    }

    public function removePushSubscription(string $endpoint): void
    {
        $this->pushSubscriptions()->where('endpoint', $endpoint)->delete();
    }
}
