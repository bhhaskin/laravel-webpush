<?php

declare(strict_types=1);

use Bhhaskin\LaravelWebpush\Channels\WebPushChannel;
use Bhhaskin\LaravelWebpush\Exceptions\CouldNotSendNotification;
use Bhhaskin\LaravelWebpush\Tests\Fixtures\NotificationWithoutMethod;
use Bhhaskin\LaravelWebpush\Tests\Fixtures\TestNotification;
use Bhhaskin\LaravelWebpush\Tests\Fixtures\User;
use Illuminate\Notifications\ChannelManager;

it('is registered under the "webpush" channel name', function () {
    $channel = app(ChannelManager::class)->channel('webpush');

    expect($channel)->toBeInstanceOf(WebPushChannel::class);
});

it('throws when the notification lacks toWebPush()', function () {
    $user = makeChannelUser();
    $user->addPushSubscription('https://push/1', 'p', 'a');

    $channel = app(WebPushChannel::class);

    expect(fn () => $channel->send($user, new NotificationWithoutMethod()))
        ->toThrow(CouldNotSendNotification::class);
});

it('is a no-op when the notifiable has no subscriptions', function () {
    $user = makeChannelUser();

    $channel = app(WebPushChannel::class);

    // Should return without throwing; no WebPush client is built.
    $channel->send($user, new TestNotification());

    expect(true)->toBeTrue();
});

it('throws when VAPID config is missing and subscriptions exist', function () {
    config(['webpush.vapid.private_key' => null]);

    $user = makeChannelUser();
    $user->addPushSubscription('https://push/1', 'p', 'a');

    $channel = app(WebPushChannel::class);

    expect(fn () => $channel->send($user, new TestNotification()))
        ->toThrow(CouldNotSendNotification::class);
});

it('integrates with the Notifiable trait via $user->notify()', function () {
    $user = makeChannelUser();
    // No subscriptions: channel should be resolved, invoked, and return cleanly.
    // This proves the full Notifiable::notify() -> ChannelManager -> WebPushChannel
    // -> routeNotificationForWebpush() path is wired up.
    $user->notify(new TestNotification());

    expect(true)->toBeTrue();
});

it('resolves WebPushChannel when using the class name in via()', function () {
    // Laravel also allows returning the channel class directly from via().
    // Verify the container binding supports that form too.
    $channel = app(WebPushChannel::class);

    expect($channel)->toBeInstanceOf(WebPushChannel::class);
});

function makeChannelUser(): User
{
    static $counter = 1;

    return User::create([
        'name' => 'User '.$counter,
        'email' => 'user-ch-'.$counter++.'@example.com',
    ]);
}
