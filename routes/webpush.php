<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/** @var class-string $controller */
$controller = config('webpush.routes.controller');

Route::get('vapid-key', [$controller, 'vapidKey'])->name('webpush.vapid-key');
Route::post('/', [$controller, 'subscribe'])->name('webpush.subscribe');
Route::delete('/', [$controller, 'unsubscribe'])->name('webpush.unsubscribe');
