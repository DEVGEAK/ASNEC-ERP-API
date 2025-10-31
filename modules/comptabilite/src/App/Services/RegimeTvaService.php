<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Interfaces\IRegimeTvaService;
use Asnec\Comptabilite\App\Models\RegimeTva;
use Illuminate\Support\Str;

class RegimeTvaService implements IRegimeTvaService
{
    public function all()
    {
        return RegimeTva::orderBy('code_regime')->get();
    }

    public function find($id)
    {
        return RegimeTva::findOrFail($id);
    }

    public function create(array $data)
    {
        $data['identifiant'] = $this->generateIdentifiant();
        return RegimeTva::create($data);
    }

    public function update($id, array $data)
    {
        $regime = RegimeTva::findOrFail($id);
        $regime->update($data);
        return $regime->fresh();
    }

    public function delete($id)
    {
        $regime = RegimeTva::findOrFail($id);

        if ($regime->declarations()->exists()) {
            throw new \Exception("Ce régime TVA est utilisé et ne peut pas être supprimé.");
        }

        return $regime->delete();
    }

    public function getActifs()
    {
        return RegimeTva::actif()->get();
    }

    public function getByCode($code)
    {
        return RegimeTva::byCode($code)->first();
    }

    public function toggleActif($id)
    {
        $regime = RegimeTva::findOrFail($id);
        $regime->actif = !$regime->actif;
        $regime->save();

        return $regime;
    }

    private function generateIdentifiant(): string
    {
        do {
            $identifiant = 'REG-' . strtoupper(Str::random(8));
        } while (RegimeTva::where('identifiant', $identifiant)->exists());

        return $identifiant;
    }
}
