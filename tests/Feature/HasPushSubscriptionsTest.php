<?php

declare(strict_types=1);

use Bhhaskin\LaravelWebpush\Models\PushSubscription;
use Bhhaskin\LaravelWebpush\Tests\Fixtures\User;

it('creates a subscription via addPushSubscription', function () {
    $user = makeUser();

    $subscription = $user->addPushSubscription(
        endpoint: 'https://fcm.googleapis.com/fcm/send/abc',
        p256dhKey: 'p256dh-value',
        authToken: 'auth-value',
        userAgent: 'Chrome/test',
    );

    expect($subscription)->toBeInstanceOf(PushSubscription::class);
    expect($subscription->owner_type)->toBe($user->getMorphClass());
    expect($subscription->owner_id)->toBe($user->getKey());
    expect($subscription->endpoint)->toBe('https://fcm.googleapis.com/fcm/send/abc');
    expect($subscription->user_agent)->toBe('Chrome/test');
});

it('updates an existing subscription when the endpoint matches', function () {
    $user = makeUser();

    $user->addPushSubscription('https://push/1', 'p1', 'a1');
    $user->addPushSubscription('https://push/1', 'p2', 'a2');

    expect($user->pushSubscriptions()->count())->toBe(1);
    expect($user->pushSubscriptions()->first()->p256dh_key)->toBe('p2');
});

it('removes subscriptions by endpoint', function () {
    $user = makeUser();
    $user->addPushSubscription('https://push/1', 'p', 'a');
    $user->addPushSubscription('https://push/2', 'p', 'a');

    $user->removePushSubscription('https://push/1');

    expect($user->pushSubscriptions()->pluck('endpoint')->all())->toBe(['https://push/2']);
});

it('returns subscriptions for the webpush notification route', function () {
    $user = makeUser();
    $user->addPushSubscription('https://push/1', 'p', 'a');
    $user->addPushSubscription('https://push/2', 'p', 'a');

    $subscriptions = $user->routeNotificationForWebpush();

    expect($subscriptions)->toHaveCount(2);
});

function makeUser(array $attributes = []): User
{
    static $counter = 1;

    return User::create(array_merge([
        'name' => 'User '.$counter,
        'email' => 'user-'.$counter++.'@example.com',
    ], $attributes));
}
