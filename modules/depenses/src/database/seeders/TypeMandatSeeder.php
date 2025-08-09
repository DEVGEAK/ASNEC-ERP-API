<?php

namespace Asnec\Depenses\database\seeders;

use Asnec\Depenses\App\Models\TypeMandat;
use Illuminate\Database\Seeder;

class TypeMandatSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'nom' => 'Mandat standard',
                'description' => "Utilisé dans la procédure normale des dépenses, émis après l'engagement, la liquidation et l'ordonnancement.",
            ],
            [
                'nom' => 'Mandat de régularisation',
                'description' => "l est utilisé pour régulariser: Les dépenses effectuées avant émission de titre (procédure avant émission de titre) Les caisses d'avance et de menues dépenses",
            ],
            [
                'nom' => 'Mandat pour le net à payer',
                'description' => "spécifiquement pour la procédure simplifiée, notamment pour le traitement de la solde (salaires) par catégorie de personnel.",
            ],
        ];

        foreach ($data as $item) {
            TypeMandat::create($item);
        }
        
    }
}
