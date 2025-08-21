<?php

namespace Asnec\Stocks\App\Models;

use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inventaire extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            $model->code_inventaire = self::generateCode();
        });
    }

    public static function generateCode()
    {
        $prefix = 'INV';
        $year = date('Y');
        $lastInventaire = self::where('code_inventaire', 'like', "$prefix-$year-%")
            ->orderBy('id', 'desc')
            ->first();

        if ($lastInventaire) {
            $lastNumber = (int) substr($lastInventaire->code_inventaire, -3);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . '-' . $year . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    protected $casts = [
        'date_inventaire' => 'date',
        'date_debut_comptage' => 'date', 
        'date_fin_comptage' => 'date',
        'valeur_ecart_total' => 'decimal:2',
        'validated_at' => 'datetime',
    ];

    // Relations
    public function entrepot(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, 'entrepot_id');
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function validated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function articles(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(InventaireArticle::class, 'inventaire_id');
    }

    // Scopes
    public function scopeByEntrepot($query, $entrepotId)
    {
        return $query->where('entrepot_id', $entrepotId);
    }

    public function scopeByStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type_inventaire', $type);
    }

    public function scopeEnCours($query)
    {
        return $query->where('statut', 'EN_COURS');
    }

    public function scopeTermines($query)
    {
        return $query->where('statut', 'TERMINE');
    }

    public function scopeValides($query)
    {
        return $query->where('statut', 'VALIDE');
    }

    // Méthodes utilitaires
    public function isPlanifie(): bool
    {
        return $this->statut === 'PLANIFIE';
    }

    public function isEnCours(): bool
    {
        return $this->statut === 'EN_COURS';
    }

    public function isTermine(): bool
    {
        return $this->statut === 'TERMINE';
    }

    public function isValide(): bool
    {
        return $this->statut === 'VALIDE';
    }

    public function isAnnule(): bool
    {
        return $this->statut === 'ANNULE';
    }

    public function canBeStarted(): bool
    {
        return $this->statut === 'PLANIFIE' && $this->articles()->count() > 0;
    }

    public function canBeFinished(): bool
    {
        return $this->statut === 'EN_COURS';
    }

    public function canBeValidated(): bool
    {
        return $this->statut === 'TERMINE';
    }

    public function canBeModified(): bool
    {
        return in_array($this->statut, ['PLANIFIE']);
    }

    public function canBeDeleted(): bool
    {
        return in_array($this->statut, ['PLANIFIE', 'ANNULE']);
    }

    public function calculateStats(): void
    {
        $stats = $this->articles()
            ->selectRaw('
                COUNT(*) as total_articles,
                SUM(CASE WHEN statut_article != "EN_ATTENTE" THEN 1 ELSE 0 END) as articles_comptes,
                SUM(CASE WHEN ABS(ecart) > 0 THEN 1 ELSE 0 END) as ecarts_detectes,
                SUM(valeur_ecart) as valeur_ecart_total
            ')
            ->first();

        $this->update([
            'nombre_articles_comptes' => $stats->articles_comptes ?? 0,
            'nombre_ecarts_detectes' => $stats->ecarts_detectes ?? 0,
            'valeur_ecart_total' => $stats->valeur_ecart_total ?? 0,
        ]);
    }

    public function getProgressPercentage(): float
    {
        $total = $this->articles()->count();
        if ($total === 0) return 0;
        
        $comptes = $this->articles()->where('statut_article', '!=', 'EN_ATTENTE')->count();
        return round(($comptes / $total) * 100, 2);
    }
}