<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

class AdminUser extends Authenticatable
{
    protected $connection = 'master';
    protected $table      = 'admin_users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = ['password'];

    protected $casts = [
        'is_active'     => 'boolean',
        'last_login_at' => 'datetime',
    ];

    public function tokens()
    {
        return $this->hasMany(AdminToken::class);
    }

    public function createAdminToken(): string
    {
        $this->tokens()->delete();

        $token = AdminToken::create([
            'admin_user_id' => $this->id,
            'token'         => Str::random(80),
            'expires_at'    => now()->addHours(8),
        ]);

        return $token->token;
    }
}
