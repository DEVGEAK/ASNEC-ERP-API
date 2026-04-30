<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Models\Facture;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class BalanceAgeeService
{
    /**
     * Génère la balance âgée clients ou fournisseurs.
     *
     * @param int    $entrepriseId
     * @param string $tiersType    CLIENT | FOURNISSEUR
     * @param array  $filters      date_reference (optional), search (optional)
     * @return array
     */
    public function generer(int $entrepriseId, string $tiersType, array $filters = []): array
    {
        $dateRef = isset($filters['date_reference'])
            ? Carbon::parse($filters['date_reference'])->startOfDay()
            : Carbon::today();

        // Récupérer les factures non soldées avec le tiers
        $query = Facture::with(['tiers:id,raison_sociale,nom,code_tiers,telephone,email'])
            ->where('entreprise_id', $entrepriseId)
            ->where('type', 'facture')
            ->whereIn('etat_paiement', ['non_paye', 'partiel'])
            ->whereHas('tiers', fn ($q) => $q->where('type', $tiersType))
            ->whereNotNull('montant_restant')
            ->where('montant_restant', '>', 0);

        // Filtre optionnel sur le tiers
        if (!empty($filters['tiers_id'])) {
            $query->where('tiers_id', $filters['tiers_id']);
        }

        // Filtre recherche (raison sociale ou nom)
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('tiers', function ($q) use ($search) {
                $q->where('raison_sociale', 'like', "%{$search}%")
                  ->orWhere('nom', 'like', "%{$search}%")
                  ->orWhere('code_tiers', 'like', "%{$search}%");
            });
        }

        $factures = $query->orderBy('date_echeance')->get();

        // Grouper par tiers
        $parTiers = [];

        foreach ($factures as $facture) {
            $tiersId = $facture->tiers_id;
            if (!isset($parTiers[$tiersId])) {
                $tiers = $facture->tiers;
                $parTiers[$tiersId] = [
                    'id'            => $tiersId,
                    'raison_sociale'=> $tiers?->raison_sociale ?? $tiers?->nom ?? "Tiers #{$tiersId}",
                    'code_tiers'    => $tiers?->code_tiers ?? '',
                    'telephone'     => $tiers?->telephone ?? '',
                    'email'         => $tiers?->email ?? '',
                    'courant'       => 0.0,
                    'j1_30'         => 0.0,
                    'j31_60'        => 0.0,
                    'j61_90'        => 0.0,
                    'plus_90j'      => 0.0,
                    'total'         => 0.0,
                    'nb_factures'   => 0,
                ];
            }

            $montant = (float) $facture->montant_restant;
            $bucket  = $this->getBucket($facture->date_echeance, $dateRef, $montant);

            $parTiers[$tiersId][$bucket] += $montant;
            $parTiers[$tiersId]['total'] += $montant;
            $parTiers[$tiersId]['nb_factures']++;
        }

        // Trier par total décroissant
        usort($parTiers, fn ($a, $b) => $b['total'] <=> $a['total']);

        // Calculer les totaux
        $totaux = [
            'courant'  => 0.0,
            'j1_30'    => 0.0,
            'j31_60'   => 0.0,
            'j61_90'   => 0.0,
            'plus_90j' => 0.0,
            'total'    => 0.0,
        ];
        foreach ($parTiers as $t) {
            $totaux['courant']  += $t['courant'];
            $totaux['j1_30']    += $t['j1_30'];
            $totaux['j31_60']   += $t['j31_60'];
            $totaux['j61_90']   += $t['j61_90'];
            $totaux['plus_90j'] += $t['plus_90j'];
            $totaux['total']    += $t['total'];
        }

        return [
            'tiers_type'     => $tiersType,
            'date_reference' => $dateRef->toDateString(),
            'tiers'          => array_values($parTiers),
            'totaux'         => $totaux,
        ];
    }

    /**
     * Détail des factures d'un tiers pour la balance âgée.
     */
    public function detailTiers(int $entrepriseId, int $tiersId, string $tiersType, ?string $dateReference = null): array
    {
        $dateRef = $dateReference ? Carbon::parse($dateReference)->startOfDay() : Carbon::today();

        $factures = Facture::where('entreprise_id', $entrepriseId)
            ->where('tiers_id', $tiersId)
            ->where('type', 'facture')
            ->whereIn('etat_paiement', ['non_paye', 'partiel'])
            ->where('montant_restant', '>', 0)
            ->orderBy('date_echeance')
            ->get(['id', 'identifiant', 'date_facture', 'date_echeance', 'montant_ttc', 'montant_restant', 'etat_paiement']);

        return $factures->map(function ($f) use ($dateRef) {
            $retard = $f->date_echeance
                ? (int) $dateRef->diffInDays(Carbon::parse($f->date_echeance), false) * -1
                : null;
            return [
                'id'             => $f->id,
                'identifiant'    => $f->identifiant,
                'date_facture'   => $f->date_facture?->toDateString(),
                'date_echeance'  => $f->date_echeance?->toDateString(),
                'montant_ttc'    => (float) $f->montant_ttc,
                'montant_restant'=> (float) $f->montant_restant,
                'etat_paiement'  => $f->etat_paiement,
                'jours_retard'   => $retard !== null ? max(0, $retard) : null,
                'bucket'         => $this->getBucket($f->date_echeance, $dateRef, (float)$f->montant_restant),
            ];
        })->all();
    }

    private function getBucket($dateEcheance, Carbon $dateRef, float $montant): string
    {
        if (!$dateEcheance) {
            // Pas d'échéance → considéré courant
            return 'courant';
        }
        $echeance = Carbon::parse($dateEcheance)->startOfDay();
        $joursRetard = (int) $echeance->diffInDays($dateRef, false);

        if ($joursRetard <= 0) return 'courant';
        if ($joursRetard <= 30) return 'j1_30';
        if ($joursRetard <= 60) return 'j31_60';
        if ($joursRetard <= 90) return 'j61_90';
        return 'plus_90j';
    }
}
