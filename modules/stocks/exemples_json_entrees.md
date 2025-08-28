● 2️⃣ JSON DES DIFFÉRENTS CAS

  🔗 NOUVELLE ROUTE AJOUTÉE

  GET /api/v1/stocks/entrees/commandes-disponibles

  ---
  📋 CAS 1 : RÉCUPÉRER LES COMMANDES DISPONIBLES

  REQUEST:
  GET /api/v1/stocks/entrees/commandes-disponibles
  Authorization: Bearer {token}

  RESPONSE:
  {
    "status": true,
    "msg": "Commandes disponibles pour entrée",
    "data": [
      {
        "id": 15,
        "ref_commande": "CMD-2025-001",
        "date_commande": "2025-08-20",
        "statut": "VALIDEE",
        "etat": "EN_ATTENTE",
        "montant_total": "1500.00",
        "fournisseur": {
          "id": 5,
          "raison_sociale": "Fournisseur BTP Pro",
          "nom": "BTP Pro"
        },
        "articles": [
          {
            "id": 25,
            "article_id": 2,
            "quantite_commandee": "100.00",
            "quantite_recu": "0.00",
            "prix_unitaire": "15.00",
            "article": {
              "id": 2,
              "code_article": "ART000002",
              "designation": "Fer de 6",
              "perissable": false,
              "destine_vente": 1
            }
          }
        ]
      }
    ]
  }

  ---
  📦 CAS 2 : CRÉER ENTRÉE AVEC ARTICLE NON PÉRISSABLE

  REQUEST:
  POST /api/v1/stocks/entrees
  Content-Type: application/json
  Authorization: Bearer {token}

  {
    "entree": {
      "date_entree": "2025-08-28",
      "entrepot_id": 1,
      "fournisseur_id": 5,
      "type_entree": "ACHAT",
      "commande_id": 15,
      "numero_bon_livraison": "BL-2025-001"
    },
    "articles": [
      {
        "article_id": 2,
        "quantite_recu": 50
        // Prix récupérés automatiquement depuis la commande
      }
    ]
  }

  RESPONSE SUCCESS:
  {
    "status": true,
    "msg": "Entrée créée avec succès",
    "data": {
      "id": 120,
      "code_entree": "ENT000120",
      "date_entree": "2025-08-28",
      "entrepot_id": 1,
      "fournisseur_id": 5,
      "commande_id": 15,
      "statut": "BROUILLON",
      "articles": [
        {
          "id": 180,
          "article_id": 2,
          "quantite_recu": "50.00",
          "quantite_restant": "0.00",
          "lots": [
            {
              "id": 250,
              "numero_lot": "LOT-ART000002-1-2025-08",
              "quantite_physique": "50.00",
              "prix_achat": "15.00", // Récupéré depuis commande
              "prix_vente": "0.00"
            }
          ]
        }
      ]
    }
  }

  ---
  📦 CAS 3 : CRÉER ENTRÉE AVEC ARTICLE PÉRISSABLE

  REQUEST:
  POST /api/v1/stocks/entrees
  Content-Type: application/json

  {
    "entree": {
      "date_entree": "2025-08-28",
      "entrepot_id": 1,
      "fournisseur_id": 5,
      "type_entree": "ACHAT",
      "numero_bon_livraison": "BL-2025-002"
    },
    "articles": [
      {
        "article_id": 3,
        "lots": [
          {
            "numero_lot": "MED-001",
            "quantite": 60,
            "date_peremption": "2025-12-31",
            "prix_achat": 25.00,
            "prix_vente": 40.00
          },
          {
            "numero_lot": "MED-002",
            "quantite": 40,
            "date_peremption": "2026-06-30",
            "prix_achat": 25.00,
            "prix_vente": 40.00
          }
        ]
        // quantite_recu sera calculé automatiquement = 100
      }
    ]
  }

  RESPONSE SUCCESS:
  {
    "status": true,
    "msg": "Entrée créée avec succès",
    "data": {
      "id": 121,
      "code_entree": "ENT000121",
      "articles": [
        {
          "id": 181,
          "article_id": 3,
          "quantite_recu": "100.00", // Calculé automatiquement
          "lots": [
            {
              "id": 251,
              "numero_lot": "MED-001",
              "quantite_physique": "60.00",
              "date_peremption": "2025-12-31",
              "prix_achat": "25.00",
              "prix_vente": "40.00"
            },
            {
              "id": 252,
              "numero_lot": "MED-002",
              "quantite_physique": "40.00",
              "date_peremption": "2026-06-30",
              "prix_achat": "25.00",
              "prix_vente": "40.00"
            }
          ]
        }
      ]
    }
  }

  ---
  ❌ CAS 4 : ERREURS DE VALIDATION

  A) Article périssable sans lots:
  {
    "status": false,
    "msg": "L'article 'Médicament X' est périssable et nécessite la saisie obligatoire des lots."
  }

  B) Quantité dépassée:
  {
    "status": false,
    "msg": "Quantité reçue (150) supérieure à la quantité restante à livrer (100) pour l'article Fer de 6"
  }

  C) Prix manquants pour article destiné vente:
  {
    "status": false,
    "msg": "Prix d'achat obligatoire pour l'article destiné à la vente: Fer de 6"
  }

  ---
  🔄 CAS 5 : MISE À JOUR LOT EXISTANT

  REQUEST: (Même numéro de lot)
  POST /api/v1/stocks/entrees

  {
    "articles": [
      {
        "article_id": 3,
        "lots": [
          {
            "numero_lot": "MED-001", // Lot déjà existant
            "quantite": 30,
            "prix_achat": 30.00,     // Nouveau prix
            "date_peremption": "2025-10-31" // Nouvelle date
          }
        ]
      }
    ]
  }

  RÉSULTAT EN BASE:
  {
    "lot_existant": {
      "numero_lot": "MED-001",
      "quantite_physique": "90.00", // 60 + 30 (additionné)
      "prix_achat": "30.00",        // Écrasé par nouvelle valeur
      "date_peremption": "2025-10-31" // Écrasé par nouvelle valeur
    }
  }