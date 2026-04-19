<?php

declare(strict_types=1);

namespace Bhhaskin\LaravelWebpush\Channels;

use Bhhaskin\LaravelWebpush\Events\PushSubscriptionExpired;
use Bhhaskin\LaravelWebpush\Exceptions\CouldNotSendNotification;
use Bhhaskin\LaravelWebpush\Messages\WebPushMessage;
use Bhhaskin\LaravelWebpush\Models\PushSubscription;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Arr;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class WebPushChannel
{
    public function __construct(
        protected Config $config,
        protected Dispatcher $events,
    ) {
    }

    public function send(mixed $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toWebPush')) {
            throw CouldNotSendNotification::missingToWebPushMethod($notification::class);
        }

        $subscriptions = $this->resolveSubscriptions($notifiable, $notification);

        if ($subscriptions === []) {
            return;
        }

        /** @var WebPushMessage $message */
        $message = $notification->toWebPush($notifiable, $notification);

        $payload = json_encode($message->toPayload(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($payload === false) {
            return;
        }

        $options = array_merge(
            array_filter((array) $this->config->get('webpush.options', []), fn ($v) => $v !== null),
            $message->getOptions(),
        );

        $webPush = $this->buildClient();

        /** @var array<string, PushSubscription> $byEndpoint */
        $byEndpoint = [];

        foreach ($subscriptions as $subscription) {
            $byEndpoint[$subscription->endpoint] = $subscription;

            $webPush->queueNotification(
                Subscription::create($subscription->toSubscriptionArray()),
                $payload,
                $options,
            );
        }

        $prune = (bool) $this->config->get('webpush.prune_expired', true);

        foreach ($webPush->flush() as $report) {
            if ($report->isSuccess()) {
                continue;
            }

            $endpoint = $report->getEndpoint();
            $subscription = $byEndpoint[$endpoint] ?? null;

            if ($subscription !== null && $report->isSubscriptionExpired()) {
                $this->events->dispatch(new PushSubscriptionExpired(
                    $subscription,
                    $report->getResponse()?->getStatusCode(),
                    $report->getReason(),
                ));

                if ($prune) {
                    $subscription->delete();
                }
            }
        }
    }

    /**
     * @return array<int, PushSubscription>
     */
    protected function resolveSubscriptions(mixed $notifiable, Notification $notification): array
    {
        $routed = $notifiable->routeNotificationFor('webpush', $notification);

        if ($routed === null || $routed === '' || $routed === []) {
            return [];
        }

        $items = is_iterable($routed) ? iterator_to_array($this->iterate($routed)) : [$routed];

        return array_values(array_filter(
            $items,
            fn ($item): bool => $item instanceof PushSubscription,
        ));
    }

    /**
     * @param  iterable<mixed>  $items
     * @return iterable<mixed>
     */
    protected function iterate(iterable $items): iterable
    {
        foreach ($items as $item) {
            yield $item;
        }
    }

    protected function buildClient(): WebPush
    {
        $vapid = (array) $this->config->get('webpush.vapid', []);

        $required = ['subject', 'public_key', 'private_key'];
        foreach ($required as $key) {
            if (empty($vapid[$key])) {
                throw CouldNotSendNotification::missingVapidConfiguration();
            }
        }

        return new WebPush([
            'VAPID' => [
                'subject' => Arr::get($vapid, 'subject'),
                'publicKey' => Arr::get($vapid, 'public_key'),
                'privateKey' => Arr::get($vapid, 'private_key'),
            ],
        ]);
    }
}
