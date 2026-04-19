<?php

declare(strict_types=1);

namespace Bhhaskin\LaravelWebpush\Exceptions;

use RuntimeException;

/**
 * Thrown by addPushSubscription() when the endpoint is already registered
 * to a different owner. Browser endpoints are globally unique, so a
 * cross-owner collision usually means a stale row or a bad-faith submit.
 * Callers (e.g. the controller) should surface this as HTTP 409.
 */
class EndpointAlreadyRegistered extends RuntimeException
{
    public static function forEndpoint(string $endpoint): self
    {
        return new self(
            "Push endpoint is already registered to another owner: {$endpoint}",
        );
    }
}
