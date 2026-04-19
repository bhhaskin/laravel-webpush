<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Config::get('webpush.table', 'push_subscriptions'), function (Blueprint $table) {
            $table->id();
            $table->morphs('owner');
            $table->string('endpoint', 500)->unique();
            $table->string('p256dh_key');
            $table->string('auth_token');
            $table->string('content_encoding', 32)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Config::get('webpush.table', 'push_subscriptions'));
    }
};
