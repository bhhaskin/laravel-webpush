<?php

declare(strict_types=1);

use Bhhaskin\LaravelWebpush\Http\Controllers\PushSubscriptionController;
use Bhhaskin\LaravelWebpush\Models\PushSubscription;

return [
    /*
    |--------------------------------------------------------------------------
    | VAPID Keys
    |--------------------------------------------------------------------------
    |
    | VAPID identifies the application server to push services. Generate a
    | keypair once per deployment, e.g. with:
    |
    |     vendor/bin/web-push generate-vapid-keys
    |
    | "subject" is either a mailto: URL or an https: URL that push services
    | can use to contact you if your server misbehaves.
    */
    'vapid' => [
        'subject' => env('VAPID_SUBJECT'),
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Model & Table
    |--------------------------------------------------------------------------
    |
    | The Eloquent model and table used to persist browser push subscriptions.
    | Swap the model if you need additional fields or behavior; the package
    | only relies on the shape defined by the shipped migration.
    */
    'model' => PushSubscription::class,
    'table' => 'push_subscriptions',

    /*
    |--------------------------------------------------------------------------
    | HTTP Routes
    |--------------------------------------------------------------------------
    |
    | When enabled, the package registers three routes for managing browser
    | subscriptions:
    |
    |     GET    {prefix}/vapid-key   → returns the public VAPID key
    |     POST   {prefix}             → subscribe the authenticated notifiable
    |     DELETE {prefix}             → unsubscribe by endpoint
    |
    | Disable this and mount PushSubscriptionController manually if you need
    | different paths, middleware, or multiple guards.
    */
    'routes' => [
        'enabled' => true,
        'prefix' => 'api/push-subscriptions',
        'middleware' => ['api', 'auth:sanctum'],
        'controller' => PushSubscriptionController::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Sending Options
    |--------------------------------------------------------------------------
    |
    | Defaults applied to every notification the channel dispatches. Per-
    | message values set via WebPushMessage override these.
    |
    |   TTL:     seconds the push service should retain the message if the
    |            client is offline (0 = deliver immediately or drop).
    |   urgency: "very-low" | "low" | "normal" | "high".
    |   topic:   if set, later notifications with the same topic replace
    |            earlier undelivered ones on the push service.
    */
    'options' => [
        'TTL' => 2419200,
        'urgency' => 'normal',
        'topic' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Automatic Pruning
    |--------------------------------------------------------------------------
    |
    | When a push service reports a subscription is gone (HTTP 404/410), the
    | channel fires PushSubscriptionExpired. Enable this to also delete the
    | row automatically.
    */
    'prune_expired' => true,
];
