<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminToken extends Model
{
    protected $connection = 'master';
    protected $table      = 'admin_tokens';

    protected $fillable = [
        'admin_user_id',
        'token',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function adminUser()
    {
        return $this->belongsTo(AdminUser::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
