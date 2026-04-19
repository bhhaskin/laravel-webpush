<?php

declare(strict_types=1);

namespace Bhhaskin\LaravelWebpush\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validate that a submitted value is a safe browser push endpoint.
 *
 * Blocks non-https schemes and obvious SSRF targets (localhost, private
 * IPv4/IPv6 ranges, link-local, loopback, reserved ranges). This guards
 * the registration entry point; it does not resolve DNS, so hostnames
 * that later resolve to internal addresses are not caught here. If you
 * run on infrastructure where egress to internal services is possible,
 * enforce a network-level allowlist in front of the outbound HTTP client
 * as well.
 */
class PushEndpoint implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            $fail('The :attribute must be a string.');

            return;
        }

        $parts = parse_url($value);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            $fail('The :attribute is not a valid URL.');

            return;
        }

        if (strtolower($parts['scheme']) !== 'https') {
            $fail('The :attribute must use https.');

            return;
        }

        if ($this->isBlockedHost($parts['host'])) {
            $fail('The :attribute host is not allowed.');
        }
    }

    protected function isBlockedHost(string $host): bool
    {
        $host = strtolower(trim($host, '[]'));

        if (in_array($host, ['localhost', 'localhost.localdomain', 'ip6-localhost', 'ip6-loopback'], true)) {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var(
                $host,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
            ) === false;
        }

        return false;
    }
}
