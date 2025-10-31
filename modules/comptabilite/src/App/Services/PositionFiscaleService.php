<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Interfaces\IPositionFiscaleService;
use Asnec\Comptabilite\App\Models\PositionFiscale;
use Illuminate\Support\Str;

class PositionFiscaleService implements IPositionFiscaleService
{
    public function all()
    {
        return PositionFiscale::with(['entreprise', 'tauxTvaDefaut'])->get();
    }

    public function find($id)
    {
        return PositionFiscale::with(['entreprise', 'tauxTvaDefaut'])->findOrFail($id);
    }

    public function create(array $data)
    {
        $data['identifiant'] = $this->generateIdentifiant();
        
        // Générer automatiquement le code_position s'il n'est pas fourni
        if (empty($data['code_position'])) {
            $data['code_position'] = $this->generateCodePosition($data['type_position'] ?? 'nationale');
        }
        
        $data['date_creation'] = now();
        $data['cree_par'] = auth()->id();

        return PositionFiscale::create($data);
    }
    
    /**
     * Génère un code position basé sur le type
     */
    private function generateCodePosition(string $typePosition): string
    {
        $prefixes = [
            'nationale' => 'NAT',
            'export' => 'EXP',
            'cemac' => 'CEM',
            'import' => 'IMP',
            'intracommunautaire' => 'INT'
        ];
        
        $prefix = $prefixes[$typePosition] ?? 'POS';
        
        // Chercher le dernier numéro pour ce type
        $lastPosition = PositionFiscale::where('code_position', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();
        
        $number = 1;
        if ($lastPosition && preg_match('/' . $prefix . '(\d+)/', $lastPosition->code_position, $matches)) {
            $number = (int)$matches[1] + 1;
        }
        
        return $prefix . str_pad($number, 3, '0', STR_PAD_LEFT);
    }

    public function update($id, array $data)
    {
        $position = PositionFiscale::findOrFail($id);
        $data['date_modification'] = now();
        $data['modifie_par'] = auth()->id();

        $position->update($data);
        return $position->fresh();
    }

    public function delete($id)
    {
        return PositionFiscale::findOrFail($id)->delete();
    }

    public function getActives()
    {
        return PositionFiscale::actif()->get();
    }

    public function getByEntreprise($entrepriseId)
    {
        return PositionFiscale::byEntreprise($entrepriseId)->get();
    }

    public function getByType($type)
    {
        return PositionFiscale::byType($type)->get();
    }

    public function toggleActif($id)
    {
        $position = PositionFiscale::findOrFail($id);
        $position->actif = !$position->actif;
        $position->date_modification = now();
        $position->modifie_par = auth()->id();
        $position->save();

        return $position;
    }

    private function generateIdentifiant(): string
    {
        do {
            $identifiant = 'POS-' . strtoupper(Str::random(8));
        } while (PositionFiscale::where('identifiant', $identifiant)->exists());

        return $identifiant;
    }
}
