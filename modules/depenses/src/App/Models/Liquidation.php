<?php

namespace Asnec\Depenses\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Liquidation extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'date_liquidation' => 'date',
    ];

    /**
     * Get the bon engagement that owns the liquidation.
     */
    public function bonEngagement(): BelongsTo
    {
        return $this->belongsTo(BonEngagement::class);
    }

    /**
     * Get the document engagement that owns the liquidation.
     */
    public function documentEngagement(): BelongsTo
    {
        return $this->belongsTo(DocumentEngagement::class);
    }

    /**
     * Get the user that created the liquidation.
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user that last updated the liquidation.
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
