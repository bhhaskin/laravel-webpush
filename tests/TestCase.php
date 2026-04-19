<?php

declare(strict_types=1);

namespace Bhhaskin\LaravelWebpush\Tests;

use Bhhaskin\LaravelWebpush\Tests\Fixtures\User;
use Bhhaskin\LaravelWebpush\WebpushServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [
            WebpushServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testbench');
        $app['config']->set('database.connections.testbench', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);

        $app['config']->set('auth.providers.users.model', User::class);

        $app['config']->set('webpush.vapid.subject', 'mailto:tests@example.com');
        $app['config']->set('webpush.vapid.public_key', 'BJxUq-b9tsa0r7bG8Hv9O_v3MGnw1E6Xz-sT8y1t5X_test-public-key-ignored');
        $app['config']->set('webpush.vapid.private_key', 'test-private-key-ignored');

        $app['config']->set('webpush.routes.middleware', ['api']);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->artisan('migrate', ['--database' => 'testbench'])->run();
    }
}
