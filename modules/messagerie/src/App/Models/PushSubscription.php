<?php

namespace Asnec\Messagerie\App\Models;

use Illuminate\Database\Eloquent\Model;

class PushSubscription extends Model
{
    protected $table   = 'push_subscriptions';
    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'user_id');
    }
}
