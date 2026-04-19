<?php

declare(strict_types=1);

use Bhhaskin\LaravelWebpush\Rules\PushEndpoint;
use Illuminate\Support\Facades\Validator;

function validateEndpoint(string $value): array
{
    return Validator::make(
        ['endpoint' => $value],
        ['endpoint' => [new PushEndpoint()]],
    )->errors()->all();
}

it('accepts a real FCM endpoint', function () {
    expect(validateEndpoint('https://fcm.googleapis.com/fcm/send/abcDEF-123_xyz'))->toBe([]);
});

it('accepts a real Mozilla autopush endpoint', function () {
    expect(validateEndpoint('https://updates.push.services.mozilla.com/wpush/v2/abc'))->toBe([]);
});

it('rejects non-https schemes', function () {
    expect(validateEndpoint('http://fcm.googleapis.com/fcm/send/abc'))
        ->toContain('The endpoint must use https.');
});

it('rejects localhost', function () {
    expect(validateEndpoint('https://localhost/fcm/send/abc'))
        ->toContain('The endpoint host is not allowed.');
});

it('rejects private IPv4 ranges', function () {
    foreach ([
        'https://10.0.0.1/push',
        'https://172.16.5.4/push',
        'https://192.168.1.100/push',
    ] as $url) {
        expect(validateEndpoint($url))
            ->toContain('The endpoint host is not allowed.');
    }
});

it('rejects loopback and link-local IPv4', function () {
    foreach ([
        'https://127.0.0.1/push',
        'https://169.254.169.254/latest/meta-data/', // AWS metadata
    ] as $url) {
        expect(validateEndpoint($url))
            ->toContain('The endpoint host is not allowed.');
    }
});

it('rejects IPv6 loopback and ULA', function () {
    foreach ([
        'https://[::1]/push',
        'https://[fc00::1]/push',
    ] as $url) {
        expect(validateEndpoint($url))
            ->toContain('The endpoint host is not allowed.');
    }
});

it('rejects malformed URLs', function () {
    expect(validateEndpoint('not a url'))
        ->toContain('The endpoint is not a valid URL.');
});
