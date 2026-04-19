<?php

declare(strict_types=1);

use Bhhaskin\LaravelWebpush\Models\PushSubscription;
use Bhhaskin\LaravelWebpush\Tests\Fixtures\User;

it('exposes the public VAPID key', function () {
    $response = $this->getJson('/api/push-subscriptions/vapid-key');

    $response->assertOk();
    expect($response->json('vapid_key'))->toBe(config('webpush.vapid.public_key'));
});

it('returns 503 if no VAPID key is configured', function () {
    config(['webpush.vapid.public_key' => null]);

    $this->getJson('/api/push-subscriptions/vapid-key')->assertStatus(503);
});

it('stores a subscription for the authenticated user', function () {
    $user = makeUserForController();

    $response = $this->actingAs($user)->postJson('/api/push-subscriptions', [
        'endpoint' => 'https://fcm.googleapis.com/fcm/send/abc',
        'keys' => ['p256dh' => 'p-key', 'auth' => 'a-token'],
    ]);

    $response->assertCreated();
    expect(PushSubscription::count())->toBe(1);
    $sub = PushSubscription::first();
    expect($sub->owner_id)->toBe($user->getKey());
    expect($sub->endpoint)->toBe('https://fcm.googleapis.com/fcm/send/abc');
    expect($sub->p256dh_key)->toBe('p-key');
    expect($sub->auth_token)->toBe('a-token');
});

it('treats duplicate subscribe calls as idempotent', function () {
    $user = makeUserForController();

    $payload = [
        'endpoint' => 'https://push/1',
        'keys' => ['p256dh' => 'p', 'auth' => 'a'],
    ];

    $this->actingAs($user)->postJson('/api/push-subscriptions', $payload)->assertCreated();
    $this->actingAs($user)->postJson('/api/push-subscriptions', $payload)->assertCreated();

    expect(PushSubscription::count())->toBe(1);
});

it('rejects unauthenticated subscribe requests', function () {
    $this->postJson('/api/push-subscriptions', [
        'endpoint' => 'https://push/1',
        'keys' => ['p256dh' => 'p', 'auth' => 'a'],
    ])->assertStatus(401);
});

it('validates subscribe payload', function () {
    $user = makeUserForController();

    $this->actingAs($user)
        ->postJson('/api/push-subscriptions', ['endpoint' => 'https://push/1'])
        ->assertStatus(422);
});

it('rejects non-https subscribe endpoints', function () {
    $user = makeUserForController();

    $this->actingAs($user)
        ->postJson('/api/push-subscriptions', [
            'endpoint' => 'http://fcm.googleapis.com/fcm/send/abc',
            'keys' => ['p256dh' => 'p', 'auth' => 'a'],
        ])
        ->assertStatus(422);
});

it('rejects subscribe endpoints that target private IPs', function () {
    $user = makeUserForController();

    $this->actingAs($user)
        ->postJson('/api/push-subscriptions', [
            'endpoint' => 'https://127.0.0.1/steal',
            'keys' => ['p256dh' => 'p', 'auth' => 'a'],
        ])
        ->assertStatus(422);
});

it('returns 409 when another user already owns the endpoint', function () {
    $original = makeUserForController();
    $attacker = makeUserForController();

    $original->addPushSubscription('https://fcm.googleapis.com/fcm/send/abc', 'p', 'a');

    $this->actingAs($attacker)
        ->postJson('/api/push-subscriptions', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/abc',
            'keys' => ['p256dh' => 'p-attacker', 'auth' => 'a-attacker'],
        ])
        ->assertStatus(409);

    $row = PushSubscription::first();
    expect($row->owner_id)->toBe($original->getKey());
    expect($row->p256dh_key)->toBe('p');
});

it('removes a subscription by endpoint', function () {
    $user = makeUserForController();
    $user->addPushSubscription('https://push/1', 'p', 'a');
    $user->addPushSubscription('https://push/2', 'p', 'a');

    $this->actingAs($user)
        ->deleteJson('/api/push-subscriptions', ['endpoint' => 'https://push/1'])
        ->assertOk();

    expect(PushSubscription::pluck('endpoint')->all())->toBe(['https://push/2']);
});

function makeUserForController(): User
{
    static $counter = 1;

    return User::create([
        'name' => 'User '.$counter,
        'email' => 'user-ctrl-'.$counter++.'@example.com',
    ]);
}
