<?php

namespace Asnec\Comptabilite\App\Services;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PisteAuditService
{
    /**
     * Retourne la piste d'audit des opérations comptables pour une période.
     * Sources : historique_factures, ecritures_comptables, releves_bancaires, lettrages
     */
    public function generer(int $entrepriseId, string $dateDebut, string $dateFin, array $filters = []): array
    {
        $debut = Carbon::parse($dateDebut)->startOfDay();
        $fin   = Carbon::parse($dateFin)->endOfDay();

        $evenements = collect();

        // 1. Historique des factures
        $histoFactures = DB::table('historique_factures as hf')
            ->join('factures as f', 'hf.facture_id', '=', 'f.id')
            ->leftJoin('users as u', 'hf.user_id', '=', 'u.id')
            ->where('f.entreprise_id', $entrepriseId)
            ->whereBetween('hf.created_at', [$debut, $fin])
            ->select([
                'hf.id',
                'hf.created_at as date_evenement',
                'hf.action',
                'hf.description',
                'hf.donnees',
                'hf.user_id',
                DB::raw("COALESCE(u.name, u.username, CONCAT('Utilisateur #', hf.user_id)) as utilisateur"),
                DB::raw("'facture' as source"),
                DB::raw("CONCAT(f.identifiant) as reference"),
                'f.id as objet_id',
            ])
            ->orderBy('hf.created_at', 'desc')
            ->limit(500)
            ->get();

        foreach ($histoFactures as $h) {
            $evenements->push([
                'id'              => "facture-{$h->id}",
                'date'            => $h->date_evenement,
                'source'          => 'Facture',
                'action'          => $this->traduireAction($h->action),
                'action_code'     => $h->action,
                'reference'       => $h->reference,
                'objet_id'        => $h->objet_id,
                'description'     => $h->description,
                'utilisateur'     => $h->utilisateur,
                'donnees'         => $h->donnees ? json_decode($h->donnees, true) : null,
            ]);
        }

        // 2. Création/validation d'écritures comptables
        $ecritures = DB::table('ecritures_comptables as ec')
            ->leftJoin('users as uc', 'ec.created_by', '=', 'uc.id')
            ->leftJoin('users as uv', 'ec.updated_by', '=', 'uv.id')
            ->where('ec.entreprise_id', $entrepriseId)
            ->where(function ($q) use ($debut, $fin) {
                $q->whereBetween('ec.created_at', [$debut, $fin])
                  ->orWhereBetween('ec.updated_at', [$debut, $fin]);
            })
            ->select([
                'ec.id',
                'ec.identifiant',
                'ec.libelle',
                'ec.statut',
                'ec.created_at',
                'ec.updated_at',
                'ec.created_by',
                'ec.updated_by',
                DB::raw("COALESCE(uc.name, uc.username, CONCAT('User #', ec.created_by)) as createur"),
                DB::raw("COALESCE(uv.name, uv.username, CONCAT('User #', ec.updated_by)) as modificateur"),
            ])
            ->orderBy('ec.created_at', 'desc')
            ->limit(300)
            ->get();

        foreach ($ecritures as $e) {
            // Événement de création
            if ($e->created_at && Carbon::parse($e->created_at)->between($debut, $fin)) {
                $evenements->push([
                    'id'          => "ecriture-create-{$e->id}",
                    'date'        => $e->created_at,
                    'source'      => 'Écriture comptable',
                    'action'      => 'Saisie',
                    'action_code' => 'created',
                    'reference'   => $e->identifiant,
                    'objet_id'    => $e->id,
                    'description' => $e->libelle,
                    'utilisateur' => $e->createur,
                    'donnees'     => null,
                ]);
            }
            // Événement de mise à jour (si différent de created_at)
            if ($e->updated_at && $e->updated_at !== $e->created_at
                && Carbon::parse($e->updated_at)->between($debut, $fin)) {
                $evenements->push([
                    'id'          => "ecriture-update-{$e->id}",
                    'date'        => $e->updated_at,
                    'source'      => 'Écriture comptable',
                    'action'      => $e->statut === 'validee' ? 'Validation' : 'Modification',
                    'action_code' => $e->statut === 'validee' ? 'validated' : 'updated',
                    'reference'   => $e->identifiant,
                    'objet_id'    => $e->id,
                    'description' => $e->libelle,
                    'utilisateur' => $e->modificateur,
                    'donnees'     => null,
                ]);
            }
        }

        // 3. Rapprochements bancaires
        $releves = DB::table('releves_bancaires as rb')
            ->leftJoin('comptes_bancaires as cb', 'rb.compte_bancaire_id', '=', 'cb.id')
            ->leftJoin('users as uc', 'rb.created_by', '=', 'uc.id')
            ->leftJoin('users as uv', 'rb.valide_par', '=', 'uv.id')
            ->where('rb.entreprise_id', $entrepriseId)
            ->where(function ($q) use ($debut, $fin) {
                $q->whereBetween('rb.created_at', [$debut, $fin])
                  ->orWhereBetween('rb.date_validation', [$debut, $fin]);
            })
            ->select([
                'rb.id', 'rb.statut', 'rb.date_validation', 'rb.created_at',
                'cb.libelle_compte as compte_libelle',
                DB::raw("COALESCE(uc.name, uc.username, '') as createur"),
                DB::raw("COALESCE(uv.name, uv.username, '') as validateur"),
            ])
            ->get();

        foreach ($releves as $r) {
            if ($r->created_at && Carbon::parse($r->created_at)->between($debut, $fin)) {
                $evenements->push([
                    'id'          => "releve-create-{$r->id}",
                    'date'        => $r->created_at,
                    'source'      => 'Rapprochement bancaire',
                    'action'      => 'Création relevé',
                    'action_code' => 'created',
                    'reference'   => "Relevé #{$r->id}",
                    'objet_id'    => $r->id,
                    'description' => $r->compte_libelle,
                    'utilisateur' => $r->createur,
                    'donnees'     => null,
                ]);
            }
            if ($r->date_validation && Carbon::parse($r->date_validation)->between($debut, $fin)) {
                $evenements->push([
                    'id'          => "releve-validate-{$r->id}",
                    'date'        => $r->date_validation,
                    'source'      => 'Rapprochement bancaire',
                    'action'      => 'Validation rapprochement',
                    'action_code' => 'validated',
                    'reference'   => "Relevé #{$r->id}",
                    'objet_id'    => $r->id,
                    'description' => $r->compte_libelle,
                    'utilisateur' => $r->validateur,
                    'donnees'     => null,
                ]);
            }
        }

        // Filtrer par source si demandé
        if (!empty($filters['source'])) {
            $evenements = $evenements->filter(fn ($e) => strtolower($e['source']) === strtolower($filters['source']));
        }
        if (!empty($filters['utilisateur'])) {
            $evenements = $evenements->filter(fn ($e) => str_contains(strtolower($e['utilisateur'] ?? ''), strtolower($filters['utilisateur'])));
        }

        // Trier par date décroissante
        $evenements = $evenements->sortByDesc('date')->values();

        // Pagination simple
        $perPage = min((int)($filters['per_page'] ?? 50), 200);
        $page    = max((int)($filters['page'] ?? 1), 1);
        $total   = $evenements->count();
        $items   = $evenements->forPage($page, $perPage)->values();

        return [
            'data'         => $items->all(),
            'total'        => $total,
            'per_page'     => $perPage,
            'current_page' => $page,
            'last_page'    => max(1, (int)ceil($total / $perPage)),
        ];
    }

    private function traduireAction(string $action): string
    {
        return [
            'created'               => 'Création',
            'updated'               => 'Modification',
            'deleted'               => 'Suppression',
            'validation_interne'    => 'Validation interne',
            'validation_externe'    => 'Validation client',
            'annulation'            => 'Annulation',
            'archivage'             => 'Archivage',
            'devis_envoye'          => 'Devis envoyé',
            'facture_envoyee'       => 'Facture envoyée',
            'converted_to_facture'  => 'Converti en facture',
            'paiement_enregistre'   => 'Paiement enregistré',
        ][$action] ?? ucfirst(str_replace('_', ' ', $action));
    }
}
