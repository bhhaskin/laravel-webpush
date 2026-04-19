<?php

declare(strict_types=1);

namespace Bhhaskin\LaravelWebpush\Messages;

/**
 * Fluent builder for a browser push notification payload.
 *
 * The service worker receives the JSON returned by toPayload() and is
 * responsible for calling registration.showNotification() with it.
 */
class WebPushMessage
{
    protected ?string $title = null;
    protected ?string $body = null;
    protected ?string $icon = null;
    protected ?string $badge = null;
    protected ?string $image = null;
    protected ?string $tag = null;
    protected ?string $url = null;
    protected ?string $lang = null;
    protected ?string $dir = null;
    protected ?bool $requireInteraction = null;
    protected ?bool $renotify = null;
    protected ?bool $silent = null;

    /** @var array<int, int>|null */
    protected ?array $vibrate = null;

    /** @var array<int, array<string, mixed>> */
    protected array $actions = [];

    /** @var array<string, mixed> */
    protected array $data = [];

    /** @var array<string, mixed> */
    protected array $options = [];

    public static function create(?string $title = null, ?string $body = null): self
    {
        $message = new self();

        if ($title !== null) {
            $message->title($title);
        }
        if ($body !== null) {
            $message->body($body);
        }

        return $message;
    }

    public function title(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function body(string $body): self
    {
        $this->body = $body;

        return $this;
    }

    public function icon(string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    public function badge(string $badge): self
    {
        $this->badge = $badge;

        return $this;
    }

    public function image(string $image): self
    {
        $this->image = $image;

        return $this;
    }

    public function tag(string $tag): self
    {
        $this->tag = $tag;

        return $this;
    }

    public function url(string $url): self
    {
        $this->url = $url;

        return $this;
    }

    public function lang(string $lang): self
    {
        $this->lang = $lang;

        return $this;
    }

    public function dir(string $dir): self
    {
        $this->dir = $dir;

        return $this;
    }

    public function requireInteraction(bool $require = true): self
    {
        $this->requireInteraction = $require;

        return $this;
    }

    public function renotify(bool $renotify = true): self
    {
        $this->renotify = $renotify;

        return $this;
    }

    public function silent(bool $silent = true): self
    {
        $this->silent = $silent;

        return $this;
    }

    /**
     * @param  array<int, int>  $pattern
     */
    public function vibrate(array $pattern): self
    {
        $this->vibrate = $pattern;

        return $this;
    }

    public function action(string $action, string $title, ?string $icon = null): self
    {
        $entry = ['action' => $action, 'title' => $title];
        if ($icon !== null) {
            $entry['icon'] = $icon;
        }

        $this->actions[] = $entry;

        return $this;
    }

    public function data(string $key, mixed $value): self
    {
        $this->data[$key] = $value;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function withData(array $data): self
    {
        $this->data = array_merge($this->data, $data);

        return $this;
    }

    public function ttl(int $seconds): self
    {
        $this->options['TTL'] = $seconds;

        return $this;
    }

    public function urgency(string $urgency): self
    {
        $this->options['urgency'] = $urgency;

        return $this;
    }

    public function topic(string $topic): self
    {
        $this->options['topic'] = $topic;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        $payload = [
            'title' => $this->title,
            'body' => $this->body,
            'icon' => $this->icon,
            'badge' => $this->badge,
            'image' => $this->image,
            'tag' => $this->tag,
            'url' => $this->url,
            'lang' => $this->lang,
            'dir' => $this->dir,
            'requireInteraction' => $this->requireInteraction,
            'renotify' => $this->renotify,
            'silent' => $this->silent,
            'vibrate' => $this->vibrate,
            'actions' => $this->actions !== [] ? $this->actions : null,
            'data' => $this->data !== [] ? $this->data : null,
        ];

        return array_filter($payload, fn ($value) => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    public function getOptions(): array
    {
        return $this->options;
    }
}
