<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Asnec\Referentiels\App\Models\TypeResultat;

class CreateTexteLibreTypeResultat extends Command
{
    protected $signature = 'create:texte-libre-type';
    protected $description = 'Create TEXTE_LIBRE type resultat if not exists';

    public function handle()
    {
        // Vérifier si le type TEXTE_LIBRE existe déjà
        $existing = TypeResultat::where('libelle', 'TEXTE_LIBRE')->first();

        if ($existing) {
            $this->info("Type TEXTE_LIBRE existe déjà: ID={$existing->id}, actif={$existing->actif}");
            return;
        }

        // Créer le type TEXTE_LIBRE
        $typeResultat = TypeResultat::create([
            'code' => 'TEXTE_LIBRE',
            'libelle' => 'TEXTE_LIBRE',
            'description' => 'Type de résultat pour les examens à saisie libre de texte',
            'actif' => true
        ]);

        $this->info("Type TEXTE_LIBRE créé avec succès: ID={$typeResultat->id}");

        // Afficher tous les types pour vérification
        $this->info("\nTous les types de résultats:");
        $types = TypeResultat::all(['id', 'libelle', 'actif']);
        foreach ($types as $type) {
            $status = $type->actif ? 'actif' : 'inactif';
            $this->line("  {$type->id}: {$type->libelle} ({$status})");
        }
    }
}