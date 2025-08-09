<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContreIndication extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'contre_indications';

    protected $guarded = [];
}
