<?php

namespace Asnec\Stocks\App\Models;

use Asnec\Crm\App\Models\Tiers;
use Asnec\Raa\App\Models\Facture as VenteFacture;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Commande extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'commandes';

    protected $guarded = [];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->ref_commande = self::generateReference();
        });
    }

    public static function generateReference()
    {
        $prefix = 'CMD';
        $year = date('Y');
        $lastCommande = self::where('ref_commande', 'like', "$prefix-$year-%")
            ->orderBy('id', 'desc')
            ->first();

        if ($lastCommande) {
            $lastNumber = (int) substr($lastCommande->ref_commande, -3);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . '-' . $year . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    protected $casts = [
        'date_commande' => 'date',
        'montant_total' => 'decimal:2',
        'validated_at' => 'datetime',
        'rejected_at' => 'datetime',
        'archived_at' => 'datetime',
        'date_validation' => 'datetime',
        'date_visa' => 'datetime',
        'date_rejet' => 'datetime',
        'date_traite' => 'datetime',
        'date_annulation' => 'datetime',
        'date_archive' => 'datetime',
    ];

    public function expressionBesoin(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ExpressionBesoin::class, 'expression_besoin_id');
    }

    public function fournisseur(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Tiers::class, 'fournisseur_id');
    }

    public function tiers(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Tiers::class, 'tiers_id');
    }

    public function facture(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(VenteFacture::class, 'facture_id');
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function validated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function rejected_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function archived_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    public function validation_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'validation_by');
    }

    public function visa_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'visa_by');
    }

    public function rejet_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'rejet_by');
    }

    public function traite_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'traite_by');
    }

    public function annulation_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'annulation_by');
    }

    public function archive_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'archive_by');
    }

    public function articles(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CommandePrestation::class, 'commande_id');
    }

    public function prestations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CommandePrestation::class, 'commande_id');
    }

    public function scopeByStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    public function scopeByEtat($query, $etat)
    {
        return $query->where('etat', $etat);
    }

    public function scopeByFournisseur($query, $fournisseurId)
    {
        return $query->where('fournisseur_id', $fournisseurId);
    }

    public function scopeByExpressionBesoin($query, $expressionBesoinId)
    {
        return $query->where('expression_besoin_id', $expressionBesoinId);
    }

    // 📋 SCOPES STATUT (Validation)
    public function scopeBrouillons($query)
    {
        return $query->where('statut', 'BROUILLON');
    }

    public function scopeVisees($query)
    {
        return $query->where('statut', 'VISEE');
    }

    public function scopeValidees($query)
    {
        return $query->where('statut', 'VALIDEE');
    }

    public function scopeRejetees($query)
    {
        return $query->where('statut', 'REJETEE');
    }

    public function scopeArchivees($query)
    {
        return $query->where('statut', 'ARCHIVEE');
    }

    // 📦 SCOPES STATUT LIVRAISON
    public function scopeLivraisonEnAttente($query)
    {
        return $query->where('statut_livraison', 'EN_ATTENTE');
    }

    public function scopePartiellementLivrees($query)
    {
        return $query->where('statut_livraison', 'LIVREE_PARTIELLE');
    }

    public function scopeLivrees($query)
    {
        return $query->where('statut_livraison', 'LIVREE');
    }

    public function scopeLivraisonAnnulee($query)
    {
        return $query->where('statut_livraison', 'ANNULEE');
    }

    // 📦 SCOPES ÉTAT (Traitement)
    public function scopeEnAttente($query)
    {
        return $query->where('etat', 'EN_ATTENTE');
    }

    public function scopeAnnulees($query)
    {
        return $query->where('etat', 'ANNULEE');
    }

    // 📁 SCOPES STATUT ARCHIVAGE
    public function scopeArchiveesStatut($query)
    {
        return $query->where('statut_archive', 'ARCHIVEE');
    }

    public function scopeNonArchivees($query)
    {
        return $query->where('statut_archive', 'NON_ARCHIVEE');
    }

    // 🎯 SCOPES PRIORITÉ
    public function scopeByPriorite($query, $priorite)
    {
        return $query->where('priorite', $priorite);
    }

    // 📦 SCOPES MODULE
    public function scopeByModule($query, $module)
    {
        return $query->where('module', $module);
    }

    // 📦 SCOPES ÉTAT ADAPTÉ
    public function scopeTraitees($query)
    {
        return $query->where('etat', 'TRAITE');
    }

    // 🔐 PERMISSIONS SELON STATUT (Validation)
    public function isModifiable(): bool
    {
        return $this->statut === 'BROUILLON';
    }

    public function canBeVised(): bool
    {
        return $this->statut === 'BROUILLON' && $this->articles()->count() > 0;
    }

    public function canBeValidated(): bool
    {
        return in_array($this->statut, ['BROUILLON', 'VISEE']) && $this->articles()->count() > 0;
    }

    public function canBeRejected(): bool
    {
        return in_array($this->statut, ['BROUILLON', 'VISEE']);
    }

    public function canBeArchived(): bool
    {
        return in_array($this->statut, ['VALIDEE', 'REJETEE']);
    }

    // 📦 PERMISSIONS SELON ÉTAT (Livraison)
    public function canBeDelivered(): bool
    {
        return $this->statut === 'VALIDEE' && in_array($this->statut_livraison, ['EN_ATTENTE', 'LIVREE_PARTIELLE']);
    }

    public function canBeCancelled(): bool
    {
        return $this->statut === 'VALIDEE' && $this->statut_livraison === 'EN_ATTENTE';
    }

    // 📊 ÉTATS DE LIVRAISON
    public function isCompletelyDelivered(): bool
    {
        return $this->articles()->where('quantite_recu', '<', \Illuminate\Support\Facades\DB::raw('quantite_commandee'))->count() === 0;
    }

    public function isPartiallyDelivered(): bool
    {
        return $this->articles()->where('quantite_recu', '>', 0)->count() > 0 && !$this->isCompletelyDelivered();
    }

    // 📋 CALCUL AUTOMATIQUE DU STATUT DE LIVRAISON
    public function calculateStatutLivraison(): string
    {
        if ($this->isCompletelyDelivered()) {
            return 'LIVREE';
        }
        
        if ($this->isPartiallyDelivered()) {
            return 'LIVREE_PARTIELLE';
        }
        
        return 'EN_ATTENTE';
    }

    public function calculateMontantTotal(): void
    {
        $montantTotal = $this->articles()->get()->sum(function ($article) {
            return $article->quantite_commandee * ($article->prix_unitaire ?? 0);
        });

        // Vérifier que le montant ne dépasse pas la limite de decimal(15,2)
        $maxMontant = 9999999999999.99;
        if ($montantTotal > $maxMontant) {
            throw new \Exception("Le montant total ({$montantTotal}) dépasse la limite autorisée ({$maxMontant})");
        }

        $this->update(['montant_total' => $montantTotal]);
    }
}
