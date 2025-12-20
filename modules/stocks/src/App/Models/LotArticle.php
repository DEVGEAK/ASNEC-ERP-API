<?php

namespace Asnec\Stocks\App\Models;

use Asnec\Stocks\App\Models\Article;
use Asnec\Referentiels\App\Models\Department;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class LotArticle extends Model
{
    use HasFactory;

    protected $table = 'lot_articles';
    
    protected $guarded = [];

    protected $casts = [
        'quantite_physique' => 'decimal:2',
        'quantite_virtuelle' => 'decimal:2',
        'quantite_disponible' => 'decimal:2',
        'quantite_reservee' => 'decimal:2',
        'quantite_temp' => 'decimal:2',
        'prix_achat' => 'decimal:2',
        'prix_vente' => 'decimal:2',
        'date_peremption' => 'date',
        'date_fabrication' => 'date',
    ];

    public function article(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_id');
    }

    public function entrepot(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, 'entrepot_id');
    }

    public function entreeArticle(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(EntreeArticle::class, 'entree_article_id');
    }

    public function entree(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Entree::class, 'entree_id');
    }

    public function mouvements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Mouvement::class, 'article_id', 'article_id')
                    ->where('entrepot_id', $this->entrepot_id);
    }

    /**
     * Générer automatiquement un numéro de lot
     * Format: LOT-{ARTICLE_CODE}-{ENTREPOT_CODE}-YYYY-MM
     */
    public static function generateNumeroLot($articleCode, $entrepotCode): string
    {
        $yearMonth = Carbon::now()->format('Y-m');
        return "LOT-{$articleCode}-{$entrepotCode}-{$yearMonth}";
    }

    /**
     * Rechercher ou créer un lot pour un article dans un entrepôt
     */
    public static function findOrCreateLot($articleId, $entrepotId): self
    {
        $lot = self::where('article_id', $articleId)
                   ->where('entrepot_id', $entrepotId)
                   ->first();

        if (!$lot) {
            $article = Article::findOrFail($articleId);
            $entrepot = Department::findOrFail($entrepotId);
            
            $numeroLot = self::generateNumeroLot(
                $article->code_article, 
                $entrepot->code_department_sys ?? 'ENT' . $entrepotId
            );

            $lot = self::create([
                'article_id' => $articleId,
                'entrepot_id' => $entrepotId,
                'numero_lot' => $numeroLot,
                'quantite_physique' => 0,
                'quantite_virtuelle' => 0,
                'quantite_disponible' => 0,
                'quantite_reservee' => 0,
                'prix_achat' => 0,
                'prix_vente' => 0,
            ]);
        }

        return $lot;
    }

    /**
     * Ajouter du stock au lot
     */
    public function ajouterStock($quantite, $prixAchat = null, $prixVente = null, $datePeremption = null, $dateFabrication = null): void
    {
        $this->quantite_physique += $quantite;
        $this->quantite_virtuelle += $quantite;
        $this->quantite_disponible += $quantite;
        
        if ($prixAchat !== null) {
            $this->prix_achat = $prixAchat;
        }
        
        if ($prixVente !== null) {
            $this->prix_vente = $prixVente;
        }

        if ($datePeremption !== null) {
            $this->date_peremption = $datePeremption;
        }

        if ($dateFabrication !== null) {
            $this->date_fabrication = $dateFabrication;
        }
        
        $this->save();
    }

    /**
     * Retirer du stock du lot
     */
    public function retirerStock($quantite): void
    {
        if ($this->quantite_disponible < $quantite) {
            throw new \Exception("Stock insuffisant. Disponible: {$this->quantite_disponible}, Demandé: {$quantite}");
        }

        $this->quantite_physique -= $quantite;
        $this->quantite_virtuelle -= $quantite;
        $this->quantite_disponible -= $quantite;
        
        $this->save();
    }

    /**
     * Réserver du stock
     */
    public function reserverStock($quantite): void
    {
        if ($this->quantite_disponible < $quantite) {
            throw new \Exception("Stock disponible insuffisant pour réservation");
        }

        $this->quantite_disponible -= $quantite;
        $this->quantite_reservee += $quantite;
        
        $this->save();
    }

    /**
     * Libérer du stock réservé
     */
    public function libererStock($quantite): void
    {
        if ($this->quantite_reservee < $quantite) {
            throw new \Exception("Quantité réservée insuffisante à libérer");
        }

        $this->quantite_reservee -= $quantite;
        $this->quantite_disponible += $quantite;
        
        $this->save();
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

    public function scopeAvecStock($query)
    {
        return $query->where('quantite_physique', '>', 0);
    }

    public function scopeStockDisponible($query)
    {
        return $query->where('quantite_disponible', '>', 0);
    }

    public function scopePerime($query)
    {
        return $query->where('date_peremption', '<', Carbon::now());
    }

    public function scopeProchePeremp($query, $jours = 30)
    {
        return $query->where('date_peremption', '<=', Carbon::now()->addDays($jours))
                    ->where('date_peremption', '>', Carbon::now());
    }

    /**
     * Obtenir les lots disponibles triés par priorité de sortie (FIFO par date de péremption)
     */
    public static function getLotsDisponiblesFIFO($articleId, $entrepotId)
    {
        return self::where('article_id', $articleId)
            ->where('entrepot_id', $entrepotId)
            ->where('quantite_disponible', '>', 0)
            ->orderByRaw('
                CASE 
                    WHEN date_peremption IS NULL THEN 1 
                    ELSE 0 
                END ASC,
                date_peremption ASC,
                created_at ASC
            ')
            ->get();
    }

    /**
     * Vérifier si le lot est périmé
     */
    public function isPerime(): bool
    {
        return $this->date_peremption && $this->date_peremption < Carbon::now();
    }

    /**
     * Vérifier si le lot est proche de la péremption (30 jours par défaut)
     */
    public function isProchePeremp($jours = 30): bool
    {
        return $this->date_peremption && 
               $this->date_peremption <= Carbon::now()->addDays($jours) &&
               $this->date_peremption > Carbon::now();
    }

    /**
     * Obtenir le statut de péremption du lot
     */
    public function getStatutPeremption(): string
    {
        if (!$this->date_peremption) {
            return 'SANS_DATE';
        }
        
        if ($this->isPerime()) {
            return 'PERIME';
        }
        
        if ($this->isProchePeremp()) {
            return 'PROCHE_PEREMPTION';
        }
        
        return 'VALIDE';
    }
}