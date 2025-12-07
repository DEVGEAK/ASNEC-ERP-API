<?php

namespace Asnec\Comptabilite\Database\Seeders;

use Asnec\Referentiels\App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionFactureSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $donnees = [
            // Factures/Devis - Menu principal
            ["name" => "Gestion des factures et devis", "slug" => "menu-facture", "status" => 1, "parent" => null, "module_id" => 3, "code_permission_sys" => "CPT-FAC-MENU"], // 1

            // Factures/Devis - Actions de base
            ["name" => "Liste des factures et devis", "slug" => "list-facture", "status" => 1, "parent" => 1, "module_id" => 3, "code_permission_sys" => "CPT-FAC-LIST"], // 2
            ["name" => "Création de factures et devis", "slug" => "create-facture", "status" => 1, "parent" => 1, "module_id" => 3, "code_permission_sys" => "CPT-FAC-CREATE"], // 3
            ["name" => "Modification de factures et devis", "slug" => "update-facture", "status" => 1, "parent" => 1, "module_id" => 3, "code_permission_sys" => "CPT-FAC-UPDATE"], // 4
            ["name" => "Suppression de factures et devis", "slug" => "delete-facture", "status" => 1, "parent" => 1, "module_id" => 3, "code_permission_sys" => "CPT-FAC-DELETE"], // 5
            ["name" => "Affichage détaillé de factures et devis", "slug" => "show-facture", "status" => 1, "parent" => 1, "module_id" => 3, "code_permission_sys" => "CPT-FAC-SHOW"], // 6

            // Factures/Devis - Gestion des états
            ["name" => "Validation interne (par hiérarchie)", "slug" => "validate-interne-facture", "status" => 1, "parent" => 1, "module_id" => 3, "code_permission_sys" => "CPT-FAC-VALIDATE-INT"], // 7
            ["name" => "Validation externe (par client)", "slug" => "validate-externe-facture", "status" => 1, "parent" => 1, "module_id" => 3, "code_permission_sys" => "CPT-FAC-VALIDATE-EXT"], // 8
            ["name" => "Annulation de factures et devis", "slug" => "cancel-facture", "status" => 1, "parent" => 1, "module_id" => 3, "code_permission_sys" => "CPT-FAC-CANCEL"], // 9
            ["name" => "Archivage de factures et devis", "slug" => "archive-facture", "status" => 1, "parent" => 1, "module_id" => 3, "code_permission_sys" => "CPT-FAC-ARCHIVE"], // 10

            // Factures/Devis - Envoi
            ["name" => "Envoi de devis", "slug" => "send-devis", "status" => 1, "parent" => 1, "module_id" => 3, "code_permission_sys" => "CPT-FAC-SEND-DEVIS"], // 11
            ["name" => "Envoi de factures", "slug" => "send-facture", "status" => 1, "parent" => 1, "module_id" => 3, "code_permission_sys" => "CPT-FAC-SEND-FACTURE"], // 12

            // Factures/Devis - Conversion
            ["name" => "Conversion devis en facture", "slug" => "convert-devis-facture", "status" => 1, "parent" => 1, "module_id" => 3, "code_permission_sys" => "CPT-FAC-CONVERT"], // 13
            ["name" => "Duplication de factures et devis", "slug" => "duplicate-facture", "status" => 1, "parent" => 1, "module_id" => 3, "code_permission_sys" => "CPT-FAC-DUPLICATE"], // 14

            // Factures/Devis - Prestations
            ["name" => "Ajout de prestations", "slug" => "add-prestation-facture", "status" => 1, "parent" => 1, "module_id" => 3, "code_permission_sys" => "CPT-FAC-PREST-ADD"], // 15
            ["name" => "Modification de prestations", "slug" => "update-prestation-facture", "status" => 1, "parent" => 1, "module_id" => 3, "code_permission_sys" => "CPT-FAC-PREST-UPDATE"], // 16
            ["name" => "Suppression de prestations", "slug" => "delete-prestation-facture", "status" => 1, "parent" => 1, "module_id" => 3, "code_permission_sys" => "CPT-FAC-PREST-DELETE"], // 17

            // Factures - Paiements
            ["name" => "Gestion des paiements", "slug" => "menu-paiement", "status" => 1, "parent" => null, "module_id" => 3, "code_permission_sys" => "CPT-PAI-MENU"], // 18
            ["name" => "Enregistrement de paiements", "slug" => "create-paiement", "status" => 1, "parent" => 18, "module_id" => 3, "code_permission_sys" => "CPT-PAI-CREATE"], // 19
            ["name" => "Liste des paiements", "slug" => "list-paiement", "status" => 1, "parent" => 18, "module_id" => 3, "code_permission_sys" => "CPT-PAI-LIST"], // 20
            ["name" => "Annulation de paiements", "slug" => "cancel-paiement", "status" => 1, "parent" => 18, "module_id" => 3, "code_permission_sys" => "CPT-PAI-CANCEL"], // 21

            // Factures - Recalcul
            ["name" => "Recalcul des montants", "slug" => "recalculate-facture", "status" => 1, "parent" => 1, "module_id" => 3, "code_permission_sys" => "CPT-FAC-RECALCULATE"], // 22
        ];

        foreach ($donnees as $fonc) {
            Permission::create($fonc);
        }
    }
}

