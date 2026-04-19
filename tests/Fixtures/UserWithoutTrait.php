<?php

declare(strict_types=1);

namespace Bhhaskin\LaravelWebpush\Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class UserWithoutTrait extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';

    protected $guarded = [];
}
