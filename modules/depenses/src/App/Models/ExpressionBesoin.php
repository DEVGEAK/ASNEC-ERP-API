<?php

namespace Asnec\Depenses\App\Models;

use Asnec\Referentiels\App\Models\Department;
use Asnec\Referentiels\App\Models\TypeBesoin;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExpressionBesoin extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $table = "expression_besoins";

    public function ligneBesoins()
    {
        return $this->hasMany(LigneBesoin::class, 'expression_besoin_id');
    }

    public function departmentDemandeur()
    {
        return $this->belongsTo(Department::class, 'department_demandeur_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function documentEngagement()
    {
        return $this->belongsTo(DocumentEngagement::class);
    }

    public function typeBesoin()
    {
        return $this->belongsTo(TypeBesoin::class, 'type_besoin_id');
    }
}
