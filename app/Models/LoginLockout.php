<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Failed admin sign-ins from one IP address (see App\Services\Security\LoginGuard). */
class LoginLockout extends Model
{
    protected $guarded = [];

    protected $casts = ['window_started_at' => 'datetime', 'locked_until' => 'datetime', 'attempts' => 'integer', 'level' => 'integer'];
}
