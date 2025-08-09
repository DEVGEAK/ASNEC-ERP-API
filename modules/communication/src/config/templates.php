<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Templates de messages pour l'hôpital
    |--------------------------------------------------------------------------
    | Format simple avec variables :nomvariable
    */

    "templates" => [
        // ===== RENDEZ-VOUS =====
        "rdv_confirmation" => "RDV confirmé le :date à :heure avec Dr :medecin, service :service. Présentez-vous 15min avant. :hopital",

        "rdv_rappel_24h" => "Rappel : RDV demain :date à :heure avec Dr :medecin, service :service. Confirmez en répondant OUI. :hopital",

        "rdv_rappel_2h" => "RAPPEL : RDV dans 2h avec Dr :medecin, service :service. Présentez-vous 15min avant. :hopital",

        "rdv_annulation" => "ANNULATION : Votre RDV du :date à :heure avec Dr :medecin est annulé. Contactez :telephone pour reprogrammer.",

        "rdv_report" => "RDV reporté. Nouveau créneau : :nouvelledate à :nouvelleheure avec Dr :medecin. Confirmez par SMS.",

        // ===== EXAMENS =====
        "examen_resultat_pret" => "Vos résultats d'examen :typeexamen sont prêts. Récupérez-les au service :service avec une pièce d'identité. :hopital",

        "examen_preparation" => "Rappel : Examen :typeexamen demain à :heure. Instructions : :instructions. À jeun requis : :jeune. :hopital",

        "examen_resultat_urgent" => "Résultats d'examen importants disponibles. Contactez rapidement Dr :medecin au :telephone ou présentez-vous au service.",

        // ===== URGENCES =====
        "urgence_code_rouge" => "🚨 CODE ROUGE - :lieu. Intervention immédiate requise. Tous disponibles au poste.",

        "urgence_plan_blanc" => "🚨 PLAN BLANC ACTIVÉ. Rejoignez votre poste immédiatement. Instructions : :instructions.",

        "urgence_famille" => "Information urgente concernant :patient. Contactez le service :service au :telephone dans les plus brefs délais.",

        // ===== CAMPAGNES =====
        "campagne_vaccination" => "Campagne :nomvaccin en cours. Prenez RDV au :telephone. Gratuit pour :publiccible. :hopital",

        "campagne_depistage" => "Dépistage gratuit :typedepistage du :datedebut au :datefin. Sans RDV de :horaires. :hopital",

        "campagne_prevention" => "Conseil santé : :conseil. Pour plus d'infos : :hopital - :telephone",

        // ===== ADMINISTRATIF =====
        "facture_rappel" => "Facture n°:numero de :montant en attente. Échéance : :echeance. Régularisez au service comptabilité. :hopital",

        "documents_manquants" => "Documents manquants pour votre dossier : :documents. Apportez-les au service administratif avant le :datelimite. :hopital",

        "assurance_expiree" => "Votre assurance expire le :dateexpiration. Renouvelez avant votre prochain RDV pour éviter les frais supplémentaires. :hopital",

        // ===== NOTIFICATIONS SPÉCIALES =====
        "medication_rappel" => "Rappel : Prenez votre traitement :medicament à :heure. Durée restante : :duree jours. Dr :medecin",

        "sortie_instructions" => ":patient, instructions de sortie : :instructions. Prochain RDV : :prochainrdv. Contact urgence : :urgence",

        "visite_famille" => "Visite autorisée pour :patient en chambre :chambre. Horaires : :horaires. Maximum :nbpersonnes personnes. :hopital",

        // ===== PERSONNEL MÉDICAL =====
        "garde_convocation" => "Garde programmée le :date de :heuredebut à :heurefin, service :service. Confirmez réception.",

        "formation_rappel" => "Formation obligatoire :formation le :date à :heure, salle :salle. Présence requise.",

        "reunion_service" => "Réunion de service :service le :date à :heure, salle :salle. Ordre du jour : :sujet",

        // ===== SYSTÈME =====
        "desincription_confirmation" => "Vous êtes désinscrit des SMS de :hopital. Répondez OUI pour vous réinscrire. Service patient : :telephone",

        "service_fermeture" => "Service :service fermé du :datedebut au :datefin pour :motif. Urgences : service des urgences. :hopital",

        "test_message" => "Message de test envoyé le :date à :heure. Système de communication fonctionnel. :hopital",
    ],

    /*
    |--------------------------------------------------------------------------
    | Variables globales disponibles
    |--------------------------------------------------------------------------
    */
    "variables_globales" => [
        ":hopital" => "Nom de l'hôpital",
        ":telephone" => "Téléphone principal",
        ":urgence" => "Numéro d'urgence",
        ":date" => "Date actuelle",
        ":heure" => "Heure actuelle",
    ],

    /*
    |--------------------------------------------------------------------------
    | Configuration
    |--------------------------------------------------------------------------
    */
    "config" => [
        "longueur_max_sms" => 160,
        "prefixe_variable" => ":",
        "langue_defaut" => "fr",
        "validation_variables" => true,
        "troncature_auto" => true,
    ],
];
