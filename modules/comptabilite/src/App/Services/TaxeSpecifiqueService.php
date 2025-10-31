<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Interfaces\ITaxeSpecifiqueService;
use Asnec\Comptabilite\App\Models\TaxeSpecifique;
use Illuminate\Support\Str;

class TaxeSpecifiqueService implements ITaxeSpecifiqueService
{
    public function all()
    {
        return TaxeSpecifique::with(['entreprise'])->get();
    }

    public function find($id)
    {
        return TaxeSpecifique::with(['entreprise'])->findOrFail($id);
    }

    public function create(array $data)
    {
        $data['identifiant'] = $this->generateIdentifiant();
        $data['date_creation'] = now();
        $data['cree_par'] = auth()->id();

        return TaxeSpecifique::create($data);
    }

    public function update($id, array $data)
    {
        $taxe = TaxeSpecifique::findOrFail($id);
        $data['date_modification'] = now();
        $data['modifie_par'] = auth()->id();

        $taxe->update($data);
        return $taxe->fresh();
    }

    public function delete($id)
    {
        return TaxeSpecifique::findOrFail($id)->delete();
    }

    public function getActives()
    {
        return TaxeSpecifique::actif()->get();
    }

    public function getByEntreprise($entrepriseId)
    {
        return TaxeSpecifique::byEntreprise($entrepriseId)->get();
    }

    public function getByType($type)
    {
        return TaxeSpecifique::byType($type)->get();
    }

    public function toggleActif($id)
    {
        $taxe = TaxeSpecifique::findOrFail($id);
        $taxe->actif = !$taxe->actif;
        $taxe->date_modification = now();
        $taxe->modifie_par = auth()->id();
        $taxe->save();

        return $taxe;
    }

    private function generateIdentifiant(): string
    {
        do {
            $identifiant = 'TAX-' . strtoupper(Str::random(8));
        } while (TaxeSpecifique::where('identifiant', $identifiant)->exists());

        return $identifiant;
    }
}
