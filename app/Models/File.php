<?php

namespace App\Models;

use Asnec\Depenses\App\Models\DocumentEngagement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class File extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function document_engagements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DocumentEngagement::class);
    }

    public function consultations()
    {
        return $this->belongsToMany(\Asnec\Consultations\App\Models\Consultation::class, 'consultation_file', 'file_id', 'consultation_id')->withTimestamps();
    }
}
