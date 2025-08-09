<?php

namespace Asnec\Raa\App\Models\InfosSanitairePatient;

use App\Models\Document;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AntDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "ant_pb_mobilites";

    protected $guarded = [];

    public function document()
    {
        return $this->belongsTo(Document::class, "document_id");
    }

    public function antecedent()
    {
        return $this->belongsTo(Antecedent::class, "ant_antecedent_id");
    }
}
