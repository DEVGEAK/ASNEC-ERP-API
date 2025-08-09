<?php

namespace Asnec\Users\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TokenConfigurationLastAction extends Model
{
    use HasFactory;

    protected $table = 'asnec_last_action_time';

    protected $fillable = ['duration'];
}
