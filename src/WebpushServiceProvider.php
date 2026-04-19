<?php

declare(strict_types=1);

namespace Bhhaskin\LaravelWebpush;

use Bhhaskin\LaravelWebpush\Channels\WebPushChannel;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class WebpushServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/webpush.php', 'webpush');

        $this->app->singleton(WebPushChannel::class, fn ($app) => new WebPushChannel(
            $app->make(Config::class),
            $app->make(Dispatcher::class),
        ));
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/webpush.php' => config_path('webpush.php'),
        ], 'webpush-config');

        $this->publishes([
            __DIR__.'/../database/migrations/' => database_path('migrations'),
        ], 'webpush-migrations');

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->registerChannel();
        $this->registerRoutes();
    }

    protected function registerChannel(): void
    {
        $this->app->resolving(ChannelManager::class, function (ChannelManager $manager): void {
            $manager->extend('webpush', fn ($app) => $app->make(WebPushChannel::class));
        });
    }

    protected function registerRoutes(): void
    {
        $config = $this->app->make(Config::class);

        if (! $config->get('webpush.routes.enabled', true)) {
            return;
        }

        Route::group([
            'prefix' => $config->get('webpush.routes.prefix', 'api/push-subscriptions'),
            'middleware' => $config->get('webpush.routes.middleware', ['api']),
        ], function (): void {
            $this->loadRoutesFrom(__DIR__.'/../routes/webpush.php');
        });
    }
}
