<?php

declare(strict_types=1);

namespace Bhhaskin\LaravelWebpush\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property string $owner_type
 * @property int|string $owner_id
 * @property string $endpoint
 * @property string $p256dh_key
 * @property string $auth_token
 * @property ?string $content_encoding
 * @property ?string $user_agent
 */
class PushSubscription extends Model
{
    protected $fillable = [
        'owner_type',
        'owner_id',
        'endpoint',
        'p256dh_key',
        'auth_token',
        'content_encoding',
        'user_agent',
    ];

    public function getTable()
    {
        return config('webpush.table', parent::getTable() ?: 'push_subscriptions');
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Shape consumed by minishlink/web-push Subscription::create(). The
     * contentEncoding key is omitted when unset so the library chooses the
     * modern default (aes128gcm, RFC 8291) rather than legacy aesgcm.
     *
     * @return array<string, string>
     */
    public function toSubscriptionArray(): array
    {
        $payload = [
            'endpoint' => $this->endpoint,
            'publicKey' => $this->p256dh_key,
            'authToken' => $this->auth_token,
        ];

        if (! empty($this->content_encoding)) {
            $payload['contentEncoding'] = $this->content_encoding;
        }

        return $payload;
    }
}
