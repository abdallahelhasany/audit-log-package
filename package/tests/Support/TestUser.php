<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Tests\Support;

use Illuminate\Foundation\Auth\User;

class TestUser extends User
{
    protected $table = 'users';

    protected $guarded = [];
}
