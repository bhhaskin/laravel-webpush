<?php

declare(strict_types=1);

use Bhhaskin\LaravelWebpush\Messages\WebPushMessage;

it('builds a minimal payload with just title and body', function () {
    $payload = WebPushMessage::create('Hi', 'there')->toPayload();

    expect($payload)->toBe(['title' => 'Hi', 'body' => 'there']);
});

it('includes optional fields when set', function () {
    $payload = WebPushMessage::create('Hi')
        ->body('there')
        ->icon('/icon.png')
        ->badge('/badge.png')
        ->image('/image.png')
        ->tag('chat-1')
        ->url('/chat/1')
        ->requireInteraction()
        ->renotify()
        ->vibrate([200, 100, 200])
        ->data('room', 'main')
        ->toPayload();

    expect($payload)
        ->toHaveKey('icon', '/icon.png')
        ->toHaveKey('badge', '/badge.png')
        ->toHaveKey('image', '/image.png')
        ->toHaveKey('tag', 'chat-1')
        ->toHaveKey('url', '/chat/1')
        ->toHaveKey('requireInteraction', true)
        ->toHaveKey('renotify', true)
        ->toHaveKey('vibrate', [200, 100, 200])
        ->toHaveKey('data', ['room' => 'main']);
});

it('omits null fields from payload', function () {
    $payload = WebPushMessage::create('Hi', 'there')->toPayload();

    expect($payload)->not->toHaveKey('icon');
    expect($payload)->not->toHaveKey('url');
    expect($payload)->not->toHaveKey('data');
    expect($payload)->not->toHaveKey('actions');
});

it('collects action buttons', function () {
    $payload = WebPushMessage::create('Reminder')
        ->action('snooze', 'Snooze')
        ->action('done', 'Done', '/icons/done.png')
        ->toPayload();

    expect($payload['actions'])->toBe([
        ['action' => 'snooze', 'title' => 'Snooze'],
        ['action' => 'done', 'title' => 'Done', 'icon' => '/icons/done.png'],
    ]);
});

it('separates sending options from payload', function () {
    $message = WebPushMessage::create('Hi')
        ->ttl(60)
        ->urgency('high')
        ->topic('news');

    expect($message->toPayload())->toBe(['title' => 'Hi']);
    expect($message->getOptions())->toBe(['TTL' => 60, 'urgency' => 'high', 'topic' => 'news']);
});
