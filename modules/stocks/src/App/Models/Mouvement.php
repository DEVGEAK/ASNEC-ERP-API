<?php

namespace Asnec\Stocks\App\Models;

use Asnec\Referentiels\App\Models\Article;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Mouvement extends Model
{
    use HasFactory;

    protected $table = 'mouvements';
    
    protected $guarded = [];

    protected $casts = [
        'quantite' => 'decimal:2',
        'stock_avant' => 'decimal:2',
        'stock_apres' => 'decimal:2',
        'date_mouvement' => 'datetime',
    ];

    public function article(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_id');
    }

    public function entrepot(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, 'entrepot_id');
    }

    public function createdBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Créer un mouvement de stock
     */
    public static function creerMouvement(
        $articleId, 
        $entrepotId, 
        $typeMouvement, 
        $quantite, 
        $stockAvant, 
        $stockApres, 
        $createdBy,
        $referenceMouvement = null,
        $referenceType = null,
        $referenceId = null,
        $numeroLot = null
    ): self {
        return self::create([
            'article_id' => $articleId,
            'entrepot_id' => $entrepotId,
            'type_mouvement' => $typeMouvement,
            'quantite' => $quantite,
            'stock_avant' => $stockAvant,
            'stock_apres' => $stockApres,
            'date_mouvement' => Carbon::now(),
            'created_by' => $createdBy,
            'reference_mouvement' => $referenceMouvement,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'numero_lot' => $numeroLot,
        ]);
    }

    /**
     * Enregistrer un mouvement d'entrée
     */
    public static function enregistrerEntree(
        $articleId, 
        $entrepotId, 
        $quantite, 
        $stockAvant, 
        $createdBy, 
        $entreeId = null
    ): self {
        $stockApres = $stockAvant + $quantite;
        
        return self::creerMouvement(
            $articleId,
            $entrepotId,
            'ENTREE',
            $quantite,
            $stockAvant,
            $stockApres,
            $createdBy,
            $entreeId ? "ENT-{$entreeId}" : null,
            'ENTREE',
            $entreeId
        );
    }

    /**
     * Enregistrer un mouvement de sortie
     */
    public static function enregistrerSortie(
        $articleId, 
        $entrepotId, 
        $quantite, 
        $stockAvant, 
        $createdBy, 
        $sortieId = null,
        $typeSortie = 'SORTIE',
        $numeroLot = null
    ): self {
        $stockApres = $stockAvant - $quantite;
        
        return self::creerMouvement(
            $articleId,
            $entrepotId,
            'SORTIE',
            -$quantite, // Négatif pour sortie
            $stockAvant,
            $stockApres,
            $createdBy,
            $sortieId ? "SORT-{$sortieId}" : null,
            $typeSortie,
            $sortieId,
            $numeroLot
        );
    }

    /**
     * Enregistrer un mouvement d'entrée pour transfert
     */
    public static function enregistrerEntreeTransfert(
        $articleId, 
        $entrepotId, 
        $quantite, 
        $stockAvant, 
        $createdBy, 
        $sortieId = null
    ): self {
        $stockApres = $stockAvant + $quantite;
        
        return self::creerMouvement(
            $articleId,
            $entrepotId,
            'ENTREE',
            $quantite,
            $stockAvant,
            $stockApres,
            $createdBy,
            $sortieId ? "TRANS-{$sortieId}" : null,
            'TRANSFERT_ENTREE',
            $sortieId
        );
    }

    /**
     * Enregistrer un mouvement de transfert
     */
    public static function enregistrerTransfert(
        $articleId, 
        $entrepotSource, 
        $entrepotDestination, 
        $quantite, 
        $stockAvantSource, 
        $stockAvantDestination, 
        $createdBy, 
        $transfertId = null
    ): array {
        $referenceMouvement = $transfertId ? "TRANS-{$transfertId}" : null;
        
        // Mouvement de sortie de l'entrepôt source
        $mouvementSortie = self::creerMouvement(
            $articleId,
            $entrepotSource,
            'TRANSFERT',
            -$quantite,
            $stockAvantSource,
            $stockAvantSource - $quantite,
            $createdBy,
            $referenceMouvement,
            'TRANSFERT_SORTIE',
            $transfertId
        );
        
        // Mouvement d'entrée dans l'entrepôt destination
        $mouvementEntree = self::creerMouvement(
            $articleId,
            $entrepotDestination,
            'TRANSFERT',
            $quantite,
            $stockAvantDestination,
            $stockAvantDestination + $quantite,
            $createdBy,
            $referenceMouvement,
            'TRANSFERT_ENTREE',
            $transfertId
        );
        
        return [$mouvementSortie, $mouvementEntree];
    }

    /**
     * Enregistrer un ajustement de stock
     */
    public static function enregistrerAjustement(
        $articleId, 
        $entrepotId, 
        $quantiteAjustement, 
        $stockAvant, 
        $createdBy, 
        $motif = null
    ): self {
        $stockApres = $stockAvant + $quantiteAjustement;
        
        return self::creerMouvement(
            $articleId,
            $entrepotId,
            'AJUSTEMENT',
            $quantiteAjustement,
            $stockAvant,
            $stockApres,
            $createdBy,
            $motif,
            'AJUSTEMENT',
            null
        );
    }

    /**
     * Enregistrer un mouvement d'ajustement d'inventaire
     */
    public static function enregistrerAjustementInventaire(
        $articleId, 
        $entrepotId, 
        $quantite, 
        $stockAvant, 
        $createdBy, 
        $inventaireId = null,
        $typeMouvement = 'ENTREE',
        $motif = null
    ): self {
        $quantiteSignee = $typeMouvement === 'ENTREE' ? $quantite : -$quantite;
        $stockApres = $stockAvant + $quantiteSignee;
        $referenceMouvement = $inventaireId ? "INV-{$inventaireId}" : null;
        
        return self::creerMouvement(
            $articleId,
            $entrepotId,
            $typeMouvement,
            $quantiteSignee,
            $stockAvant,
            $stockApres,
            $createdBy,
            $referenceMouvement,
            'AJUSTEMENT_INVENTAIRE',
            $inventaireId
        );
    }

    /**
     * Scopes
     */
    public function scopeByArticle($query, $articleId)
    {
        return $query->where('article_id', $articleId);
    }

    public function scopeByEntrepot($query, $entrepotId)
    {
        return $query->where('entrepot_id', $entrepotId);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type_mouvement', $type);
    }

    public function scopeEntrees($query)
    {
        return $query->where('type_mouvement', 'ENTREE');
    }

    public function scopeSorties($query)
    {
        return $query->where('type_mouvement', 'SORTIE');
    }

    public function scopeTransferts($query)
    {
        return $query->where('type_mouvement', 'TRANSFERT');
    }

    public function scopeAjustements($query)
    {
        return $query->where('type_mouvement', 'AJUSTEMENT');
    }

    public function scopePeriode($query, $dateDebut, $dateFin)
    {
        return $query->whereBetween('date_mouvement', [$dateDebut, $dateFin]);
    }

    public function scopeByReference($query, $referenceType, $referenceId)
    {
        return $query->where('reference_type', $referenceType)
                    ->where('reference_id', $referenceId);
    }

    /**
     * Calculer le stock actuel d'un article dans un entrepôt
     */
    public static function calculerStockActuel($articleId, $entrepotId): float
    {
        $stockActuel = self::where('article_id', $articleId)
                          ->where('entrepot_id', $entrepotId)
                          ->orderBy('date_mouvement', 'desc')
                          ->orderBy('id', 'desc')
                          ->value('stock_apres');
                          
        return $stockActuel ?? 0;
    }

    /**
     * Historique des mouvements d'un article dans un entrepôt
     */
    public static function historiqueArticle($articleId, $entrepotId, $limit = 50)
    {
        return self::with(['article', 'entrepot', 'createdBy'])
                  ->where('article_id', $articleId)
                  ->where('entrepot_id', $entrepotId)
                  ->orderBy('date_mouvement', 'desc')
                  ->limit($limit)
                  ->get();
    }
}