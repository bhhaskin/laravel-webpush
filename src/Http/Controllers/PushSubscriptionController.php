<?php

declare(strict_types=1);

namespace Bhhaskin\LaravelWebpush\Http\Controllers;

use Bhhaskin\LaravelWebpush\Concerns\HasPushSubscriptions;
use Bhhaskin\LaravelWebpush\Exceptions\EndpointAlreadyRegistered;
use Bhhaskin\LaravelWebpush\Rules\PushEndpoint;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;

class PushSubscriptionController extends Controller
{
    public function __construct(
        protected Config $config,
    ) {
    }

    public function vapidKey(): JsonResponse
    {
        $publicKey = $this->config->get('webpush.vapid.public_key');

        abort_if(empty($publicKey), 503, 'VAPID public key is not configured.');

        return new JsonResponse(['vapid_key' => $publicKey]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:500', new PushEndpoint()],
            'keys.p256dh' => ['required', 'string'],
            'keys.auth' => ['required', 'string'],
            'content_encoding' => ['sometimes', 'string', 'max:32'],
        ]);

        $notifiable = $this->resolveNotifiable($request);

        try {
            $notifiable->addPushSubscription(
                endpoint: $data['endpoint'],
                p256dhKey: $data['keys']['p256dh'],
                authToken: $data['keys']['auth'],
                contentEncoding: $data['content_encoding'] ?? null,
                userAgent: $request->userAgent(),
            );
        } catch (EndpointAlreadyRegistered $e) {
            abort(409, $e->getMessage());
        }

        return new JsonResponse(['message' => 'Subscribed.'], 201);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:500'],
        ]);

        $notifiable = $this->resolveNotifiable($request);

        $notifiable->removePushSubscription($data['endpoint']);

        return new JsonResponse(['message' => 'Unsubscribed.']);
    }

    /**
     * Resolve the authenticated model and ensure it can hold push subscriptions.
     */
    protected function resolveNotifiable(Request $request): object
    {
        $user = $request->user();

        abort_if($user === null, 401);

        if (! in_array(HasPushSubscriptions::class, class_uses_recursive($user::class), true)) {
            throw ValidationException::withMessages([
                'notifiable' => 'Authenticated model does not use HasPushSubscriptions.',
            ]);
        }

        return $user;
    }
}
