<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Interfaces\IDeclarationTvaService;
use Asnec\Comptabilite\App\Models\DeclarationTva;
use Illuminate\Support\Str;

class DeclarationTvaService implements IDeclarationTvaService
{
    public function all()
    {
        return DeclarationTva::with(['entreprise', 'exercice', 'regimeTva', 'lignes'])
            ->orderBy('periode_debut', 'desc')
            ->get();
    }

    public function find($id)
    {
        return DeclarationTva::with(['entreprise', 'exercice', 'regimeTva', 'lignes.tauxTva'])
            ->findOrFail($id);
    }

    public function create(array $data)
    {
        $data['identifiant'] = $this->generateIdentifiant();
        $data['numero_declaration'] = $this->generateNumeroDeclaration($data['entreprise_id']);
        $data['date_creation'] = now();
        $data['preparee_par'] = auth()->id();
        $data['statut'] = 'brouillon';

        // Calculer automatiquement date_limite_paiement si non fournie
        // Généralement, la date limite de paiement est 15 jours après la date limite de dépôt
        if (empty($data['date_limite_paiement']) && !empty($data['date_limite_depot'])) {
            $dateLimiteDepot = \Carbon\Carbon::parse($data['date_limite_depot']);
            $data['date_limite_paiement'] = $dateLimiteDepot->copy()->addDays(15)->format('Y-m-d');
        }

        return DeclarationTva::create($data);
    }

    public function update($id, array $data)
    {
        $declaration = DeclarationTva::findOrFail($id);

        if (!$declaration->peutEtreModifiee()) {
            throw new \Exception("Cette déclaration ne peut plus être modifiée.");
        }

        $data['date_modification'] = now();
        $data['modifie_par'] = auth()->id();

        // Recalculer date_limite_paiement si date_limite_depot a changé et date_limite_paiement n'est pas fournie
        if (isset($data['date_limite_depot']) && empty($data['date_limite_paiement'])) {
            $dateLimiteDepot = \Carbon\Carbon::parse($data['date_limite_depot']);
            $data['date_limite_paiement'] = $dateLimiteDepot->copy()->addDays(15)->format('Y-m-d');
        }

        $declaration->update($data);
        return $declaration->fresh();
    }

    public function delete($id)
    {
        $declaration = DeclarationTva::findOrFail($id);

        if (!$declaration->peutEtreSupprimee()) {
            throw new \Exception("Cette déclaration ne peut pas être supprimée.");
        }

        return $declaration->delete();
    }

    public function getByStatut($statut)
    {
        return DeclarationTva::byStatut($statut)
            ->with(['entreprise', 'exercice'])
            ->orderBy('periode_debut', 'desc')
            ->get();
    }

    public function getByEntreprise($entrepriseId)
    {
        return DeclarationTva::byEntreprise($entrepriseId)
            ->with(['exercice', 'regimeTva'])
            ->orderBy('periode_debut', 'desc')
            ->get();
    }

    public function getByExercice($exerciceId)
    {
        return DeclarationTva::byExercice($exerciceId)
            ->with(['entreprise', 'regimeTva'])
            ->orderBy('periode_debut')
            ->get();
    }

    public function valider($id)
    {
        $declaration = DeclarationTva::findOrFail($id);

        if ($declaration->statut !== 'brouillon') {
            throw new \Exception("Seules les déclarations en brouillon peuvent être validées.");
        }

        // Recalculer les montants
        $this->calculerMontants($id);

        $declaration->statut = 'validee';
        $declaration->validee_par = auth()->id();
        $declaration->date_declaration = now();
        $declaration->save();

        return $declaration;
    }

    public function teledeclarer($id, array $data)
    {
        $declaration = DeclarationTva::findOrFail($id);

        if ($declaration->statut !== 'validee') {
            throw new \Exception("Seules les déclarations validées peuvent être télédéclarées.");
        }

        $declaration->statut = 'teledeclaree';
        $declaration->date_teledeclaration = now();
        $declaration->reference_teledeclaration = $data['reference_teledeclaration'] ?? null;
        $declaration->save();

        return $declaration;
    }

    public function marquerPayee($id, array $data)
    {
        $declaration = DeclarationTva::findOrFail($id);

        if (!in_array($declaration->statut, ['validee', 'teledeclaree'])) {
            throw new \Exception("Cette déclaration ne peut pas être marquée comme payée.");
        }

        $declaration->statut = 'payee';
        $declaration->date_paiement = $data['date_paiement'] ?? now();
        $declaration->mode_paiement = $data['mode_paiement'] ?? null;
        $declaration->reference_paiement = $data['reference_paiement'] ?? null;
        $declaration->save();

        return $declaration;
    }

    public function calculerMontants($id)
    {
        $declaration = DeclarationTva::with('lignes')->findOrFail($id);

        // Calculer TVA collectée
        $tvaCollectee = $declaration->lignes()
            ->where('type_ligne', 'collectee')
            ->sum('montant_tva');

        // Calculer TVA déductible
        $tvaDeductible = $declaration->lignes()
            ->where('type_ligne', 'deductible')
            ->sum('montant_tva');

        // Calculer TVA à payer
        $declaration->tva_collectee = $tvaCollectee;
        $declaration->tva_deductible = $tvaDeductible;
        $declaration->tva_a_payer = $declaration->calculerTvaAPayer();
        $declaration->save();

        return $declaration;
    }

    public function genererPdf($id)
    {
        $declaration = $this->find($id);

        // TODO: Implémenter la génération du PDF
        // Utiliser une bibliothèque comme DomPDF ou TCPDF

        throw new \Exception("Génération PDF non implémentée");
    }

    private function generateIdentifiant(): string
    {
        do {
            $identifiant = 'DEC-' . strtoupper(Str::random(10));
        } while (DeclarationTva::where('identifiant', $identifiant)->exists());

        return $identifiant;
    }

    private function generateNumeroDeclaration($entrepriseId): string
    {
        $year = date('Y');
        $month = date('m');

        $lastDeclaration = DeclarationTva::where('entreprise_id', $entrepriseId)
            ->whereYear('created_at', $year)
            ->orderBy('numero_declaration', 'desc')
            ->first();

        if ($lastDeclaration) {
            $lastNumber = (int) substr($lastDeclaration->numero_declaration, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return sprintf('TVA-%s%s-%04d', $year, $month, $newNumber);
    }
}
