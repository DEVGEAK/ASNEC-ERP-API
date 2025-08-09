# API Documentation - Module RAA

## 📋 Table des matières

1. [Vue d'ensemble](#vue-densemble)
2. [Authentification](#authentification)
3. [Endpoints Réceptions](#endpoints-réceptions)
4. [Endpoints Patients](#endpoints-patients)
5. [Endpoints Factures](#endpoints-factures)
6. [Endpoints Admissions](#endpoints-admissions)
7. [Endpoints Rendez-vous](#endpoints-rendez-vous)
8. [Codes de réponse](#codes-de-réponse)
9. [Exemples d'utilisation](#exemples-dutilisation)
10. [Gestion des erreurs](#gestion-des-erreurs)

---

## 🎯 Vue d'ensemble

L'API du module RAA fournit un accès RESTful complet aux fonctionnalités de réception, accueil et admission des patients.

### Base URL
```
https://api.asnec-health.com/api/v1/raa
```

### Format des réponses
Toutes les réponses sont au format JSON avec la structure suivante :
```json
{
    "success": true,
    "message": "Message de succès",
    "data": {},
    "status_code": 200
}
```

---

## 🔐 Authentification

### Headers requis
```http
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

### Middleware
- `auth:api` : Authentification obligatoire
- `check.token.expiration` : Vérification de l'expiration du token

---

## 🏥 Endpoints Réceptions

### GET /receptions
Récupère la liste de toutes les réceptions.

**Paramètres de requête :**
- `page` (optionnel) : Numéro de page pour la pagination
- `limit` (optionnel) : Nombre d'éléments par page (défaut: 15)

**Réponse :**
```json
{
    "success": true,
    "message": "Liste des réceptions.",
    "data": [
        {
            "id": 1,
            "patient_id": 1,
            "date_reception": "2024-06-10T09:00:00.000000Z",
            "numero_ticket": "TKT-2024-001",
            "nep": "NEP-2024-001",
            "status": "AC",
            "type_arrive": "Auto-référe",
            "urgence": false,
            "is_archived": false,
            "traite": false,
            "patient": {
                "id": 1,
                "nip": "BZV-2024-001",
                "personne": {
                    "nom": "DUPONT",
                    "prenom": "Jean"
                }
            },
            "factures": [],
            "admissions": []
        }
    ],
    "status_code": 200
}
```

### GET /receptions/services
Récupère les réceptions du service de l'utilisateur connecté.

**Réponse :** Même structure que `/receptions`

### GET /receptions/to-days
Récupère les réceptions créées aujourd'hui.

**Réponse :** Même structure que `/receptions`

### GET /receptions/show/{id}
Récupère une réception spécifique par son ID.

**Paramètres :**
- `id` : ID de la réception

**Réponse :**
```json
{
    "success": true,
    "message": "Reception trouvée",
    "data": {
        "id": 1,
        "patient_id": 1,
        "date_reception": "2024-06-10T09:00:00.000000Z",
        "numero_ticket": "TKT-2024-001",
        "nep": "NEP-2024-001",
        "status": "AC",
        "type_arrive": "Auto-référe",
        "urgence": false,
        "is_archived": false,
        "traite": false,
        "patient": {
            "id": 1,
            "nip": "BZV-2024-001",
            "personne": {
                "nom": "DUPONT",
                "prenom": "Jean"
            }
        },
        "factures": [
            {
                "id": 1,
                "montant_total": 1000.00,
                "part_assureur": 800.00,
                "part_client": 200.00,
                "montant_a_payer": 200.00,
                "status": "en attente",
                "prestations": []
            }
        ],
        "admissions": [
            {
                "id": 1,
                "type_admission": "Ordinaire",
                "department": {
                    "id": 5,
                    "name": "Cardiologie"
                }
            }
        ]
    },
    "status_code": 200
}
```

### POST /receptions/create
Crée une nouvelle réception.

**Corps de la requête :**
```json
{
    "reception": {
        "date_reception": "2024-06-10 09:00:00",
        "patient_id": 1,
        "numero_personne_contact": "0123456789",
        "nom_personne_contact": "Jean Dupont",
        "relation": "Conjoint(e)",
        "type_arrive": "Auto-référe",
        "motif_reference": "Douleur thoracique",
        "structure_id_reference": 3,
        "parent_id": null
    },
    "prestations": [
        {
            "id": 1,
            "quantity": 2
        },
        {
            "id": 3,
            "quantity": 1
        }
    ],
    "admission": {
        "department_id": 5
    }
}
```

**Réponse :**
```json
{
    "success": true,
    "message": "Réception créée avec succès.",
    "data": {
        "id": 2,
        "numero_ticket": "TKT-2024-002",
        "nep": "NEP-2024-002",
        "patient": {
            "id": 1,
            "nip": "BZV-2024-001",
            "personne": {
                "nom": "DUPONT",
                "prenom": "Jean"
            }
        },
        "factures": [
            {
                "id": 2,
                "montant_total": 1500.00,
                "part_assureur": 1200.00,
                "part_client": 300.00,
                "montant_a_payer": 300.00,
                "status": "en attente"
            }
        ],
        "admissions": [
            {
                "id": 2,
                "type_admission": "Ordinaire",
                "department": {
                    "id": 5,
                    "name": "Cardiologie"
                }
            }
        ]
    },
    "status_code": 201
}
```

### PUT /receptions/update/{id}
Met à jour une réception existante.

**Paramètres :**
- `id` : ID de la réception à modifier

**Corps de la requête :** Même structure que POST /receptions/create

**Réponse :**
```json
{
    "success": true,
    "message": "Réception mise à jour avec succès.",
    "data": {
        // Même structure que la réponse de création
    },
    "status_code": 200
}
```

### POST /receptions/archive/{id}
Archive une réception.

**Paramètres :**
- `id` : ID de la réception à archiver

**Corps de la requête :**
```json
{
    "raison_archivage": "Doublon ou erreur d'enregistrement"
}
```

**Réponse :**
```json
{
    "success": true,
    "message": "Réception archivée avec succès.",
    "data": {
        "id": 1,
        "is_archived": true,
        "raison_archivage": "Doublon ou erreur d'enregistrement",
        "archived_by": 1,
        "date_archivage": "2024-06-10T10:30:00.000000Z"
    },
    "status_code": 200
}
```

### POST /receptions/search
Recherche des réceptions selon différents critères.

**Corps de la requête :**
```json
{
    "nom": "DUPONT",
    "prenom": "Jean",
    "nip": "BZV-2024-001",
    "telephone": "0123456789",
    "numero_piece_identite": "123456789",
    "numero_ticket": "TKT-2024-001",
    "nep": "NEP-2024-001",
    "date_naissance": "1980-01-01",
    "sexe": "M",
    "date_debut": "2024-06-01",
    "date_fin": "2024-06-10"
}
```

**Réponse :**
```json
{
    "success": true,
    "message": "Résultats de la recherche",
    "data": [
        // Liste des réceptions correspondant aux critères
    ],
    "status_code": 200
}
```

---

## 👥 Endpoints Patients

### GET /patients
Récupère la liste de tous les patients.

**Paramètres de requête :**
- `page` (optionnel) : Numéro de page
- `limit` (optionnel) : Nombre d'éléments par page

**Réponse :**
```json
{
    "success": true,
    "message": "Liste des patients",
    "data": [
        {
            "id": 1,
            "nip": "BZV-2024-001",
            "telephone": "0123456789",
            "email": "jean.dupont@email.com",
            "adresse": "123 Rue de la Paix",
            "religion": "Christianisme",
            "niveau_etudes": "Universitaire",
            "urgence": false,
            "personne": {
                "id": 1,
                "nom": "DUPONT",
                "prenom": "Jean",
                "sexe": "M",
                "date_naissance": "1980-01-01"
            },
            "type_patients": [
                {
                    "id": 1,
                    "type": "assuré",
                    "date_debut": "2024-01-01T00:00:00.000000Z",
                    "date_fin": null
                }
            ],
            "assurances": [
                {
                    "id": 1,
                    "name": "Assurance Santé Plus",
                    "numero_assurance": "AS-001",
                    "taux": 80.00,
                    "taux_globale": true,
                    "is_active": true
                }
            ]
        }
    ],
    "status_code": 200
}
```

### GET /patients/to-days
Récupère les patients enrôlés aujourd'hui.

**Réponse :** Même structure que `/patients`

### GET /patients/show/{id}
Récupère un patient spécifique par son ID.

**Paramètres :**
- `id` : ID du patient

**Réponse :**
```json
{
    "success": true,
    "message": "Patient trouvé",
    "data": {
        "id": 1,
        "nip": "BZV-2024-001",
        "telephone": "0123456789",
        "email": "jean.dupont@email.com",
        "adresse": "123 Rue de la Paix",
        "religion": "Christianisme",
        "niveau_etudes": "Universitaire",
        "urgence": false,
        "personne": {
            "id": 1,
            "nom": "DUPONT",
            "prenom": "Jean",
            "sexe": "M",
            "date_naissance": "1980-01-01"
        },
        "type_patients": [],
        "assurances": [],
        "receptions": [],
        "information_sanitaires": {
            "id": 1,
            "antecedents": [],
            "habitude_vies": [],
            "pb_sensoriels": [],
            "vaccinations": [],
            "pb_mobilites": []
        }
    },
    "status_code": 200
}
```

### POST /patients/create
Crée un nouveau patient.

**Corps de la requête :**
```json
{
    "nom": "DUPONT",
    "prenom": "Jean",
    "sexe": "M",
    "date_naissance": "1980-01-01",
    "telephone": "0123456789",
    "email": "jean.dupont@email.com",
    "adresse": "123 Rue de la Paix",
    "religion": "Christianisme",
    "niveau_etudes": "Universitaire",
    "profession_id": 1,
    "assure": true,
    "type_patient": {
        "type": "assuré",
        "date_debut": "2024-01-01"
    },
    "assurance": {
        "name": "Assurance Santé Plus",
        "numero_assurance": "AS-001",
        "assureur_id": 1,
        "taux": 80.00,
        "is_active": true,
        "taux_globale": true
    },
    "assurance_prestation": [
        {
            "prestation_id": 1,
            "taux": 80.00
        },
        {
            "prestation_id": 2,
            "taux": 70.00
        }
    ],
    "patient_assurance": {
        "date_debut": "2024-01-01",
        "date_fin": "2024-12-31"
    }
}
```

**Réponse :**
```json
{
    "success": true,
    "message": "Patient créé avec succès",
    "data": {
        "id": 2,
        "nip": "BZV-2024-002",
        "telephone": "0123456789",
        "email": "jean.dupont@email.com",
        "adresse": "123 Rue de la Paix",
        "religion": "Christianisme",
        "niveau_etudes": "Universitaire",
        "personne": {
            "id": 2,
            "nom": "DUPONT",
            "prenom": "Jean",
            "sexe": "M",
            "date_naissance": "1980-01-01"
        },
        "type_patients": [
            {
                "id": 2,
                "type": "assuré",
                "date_debut": "2024-01-01T00:00:00.000000Z"
            }
        ],
        "assurances": [
            {
                "id": 2,
                "name": "Assurance Santé Plus",
                "numero_assurance": "AS-001",
                "taux": 80.00,
                "taux_globale": true,
                "is_active": true
            }
        ]
    },
    "status_code": 201
}
```

### PUT /patients/update/{id}
Met à jour un patient existant.

**Paramètres :**
- `id` : ID du patient à modifier

**Corps de la requête :** Même structure que POST /patients/create

**Réponse :**
```json
{
    "success": true,
    "message": "Patient modifié avec succès",
    "data": {
        // Même structure que la réponse de création
    },
    "status_code": 200
}
```

### POST /patients/create-urgence
Crée un patient en urgence.

**Corps de la requête :**
```json
{
    "urgence": true,
    "urgence_date_arrivee": "2024-06-10 08:30:00",
    "urgence_circonstance": "Accident de la route",
    "sexe": "M",
    "telephone": "0123456789",
    "date_naissance": "1985-05-15"
}
```

**Réponse :**
```json
{
    "success": true,
    "message": "Patient urgence créé avec succès",
    "data": {
        "id": 3,
        "nip": "BZV-2024-003",
        "urgence": true,
        "urgence_date_arrivee": "2024-06-10",
        "urgence_circonstance": "Accident de la route",
        "personne": {
            "id": 3,
            "nom": "PATIENT URGENT 1",
            "prenom": "PRENOM URGENT 1",
            "sexe": "M",
            "date_naissance": "1985-05-15"
        }
    },
    "status_code": 201
}
```

### POST /patients/search
Recherche des patients selon différents critères.

**Corps de la requête :**
```json
{
    "nom": "DUPONT",
    "prenom": "Jean",
    "nip": "BZV-2024-001",
    "telephone": "0123456789",
    "numero_piece_identite": "123456789",
    "date_naissance": "1980-01-01",
    "sexe": "M",
    "date_debut": "2024-01-01",
    "date_fin": "2024-12-31"
}
```

**Réponse :**
```json
{
    "success": true,
    "message": "Résultats de la recherche",
    "data": [
        // Liste des patients correspondant aux critères
    ],
    "status_code": 200
}
```

---

## 💰 Endpoints Factures

### GET /factures/en-attente
Récupère les factures en attente de paiement.

**Réponse :**
```json
{
    "success": true,
    "message": "Factures en attente",
    "data": [
        {
            "id": 1,
            "patient_id": 1,
            "reception_id": 1,
            "montant_total": 1000.00,
            "part_assureur": 800.00,
            "part_client": 200.00,
            "montant_a_payer": 200.00,
            "status": "en attente",
            "taux_assurance": 80.00,
            "taux_applicable": "taux global",
            "patient": {
                "id": 1,
                "nip": "BZV-2024-001",
                "personne": {
                    "nom": "DUPONT",
                    "prenom": "Jean"
                }
            },
            "prestations": [
                {
                    "id": 1,
                    "name": "Consultation",
                    "quantity": 1,
                    "montant_prestation": 500.00
                }
            ]
        }
    ],
    "status_code": 200
}
```

### GET /factures/paye
Récupère les factures payées.

**Réponse :** Même structure que `/factures/en-attente`

### GET /factures/partiellement-paye
Récupère les factures partiellement payées.

**Réponse :** Même structure que `/factures/en-attente`

### GET /factures/a-rembourse
Récupère les factures à rembourser.

**Réponse :** Même structure que `/factures/en-attente`

### GET /factures
Récupère toutes les factures.

**Réponse :** Même structure que `/factures/en-attente`

### GET /factures/show/{id}
Récupère une facture spécifique par son ID.

**Paramètres :**
- `id` : ID de la facture

**Réponse :**
```json
{
    "success": true,
    "message": "Facture trouvée",
    "data": {
        "id": 1,
        "patient_id": 1,
        "reception_id": 1,
        "montant_total": 1000.00,
        "part_assureur": 800.00,
        "part_client": 200.00,
        "montant_a_payer": 200.00,
        "status": "en attente",
        "taux_assurance": 80.00,
        "taux_applicable": "taux global",
        "patient": {
            "id": 1,
            "nip": "BZV-2024-001",
            "personne": {
                "nom": "DUPONT",
                "prenom": "Jean"
            }
        },
        "prestations": [],
        "paiements": []
    },
    "status_code": 200
}
```

---

## 🏥 Endpoints Admissions

### GET /admissions
Récupère les admissions du département de l'utilisateur connecté.

**Réponse :**
```json
{
    "success": true,
    "message": "Admissions du département",
    "data": [
        {
            "id": 1,
            "type_admission": "Ordinaire",
            "reception_id": 1,
            "patient_id": 1,
            "department_id": 5,
            "date_entree": "2024-06-10T09:00:00.000000Z",
            "date_sortie": null,
            "department": {
                "id": 5,
                "name": "Cardiologie",
                "category": {
                    "id": 1,
                    "name": "Médecine"
                }
            },
            "patient": {
                "id": 1,
                "nip": "BZV-2024-001",
                "personne": {
                    "nom": "DUPONT",
                    "prenom": "Jean"
                }
            }
        }
    ],
    "status_code": 200
}
```

---

## 📅 Endpoints Rendez-vous

### GET /rendez-vous
Récupère la liste de tous les rendez-vous.

**Réponse :**
```json
{
    "success": true,
    "message": "Liste des rendez-vous",
    "data": [
        {
            "id": 1,
            "patient_id": 1,
            "date_rdv": "2024-06-15T10:00:00.000000Z",
            "heure_rdv": "10:00:00",
            "motif": "Consultation de suivi",
            "status": "confirmé",
            "patient": {
                "id": 1,
                "nip": "BZV-2024-001",
                "personne": {
                    "nom": "DUPONT",
                    "prenom": "Jean"
                }
            }
        }
    ],
    "status_code": 200
}
```

### GET /rendez-vous/to-days
Récupère les rendez-vous d'aujourd'hui.

**Réponse :** Même structure que `/rendez-vous`

### GET /rendez-vous/show/{id}
Récupère un rendez-vous spécifique par son ID.

**Paramètres :**
- `id` : ID du rendez-vous

**Réponse :**
```json
{
    "success": true,
    "message": "Rendez-vous trouvé",
    "data": {
        "id": 1,
        "patient_id": 1,
        "date_rdv": "2024-06-15T10:00:00.000000Z",
        "heure_rdv": "10:00:00",
        "motif": "Consultation de suivi",
        "status": "confirmé",
        "patient": {
            "id": 1,
            "nip": "BZV-2024-001",
            "personne": {
                "nom": "DUPONT",
                "prenom": "Jean"
            }
        }
    },
    "status_code": 200
}
```

### POST /rendez-vous/create
Crée un nouveau rendez-vous.

**Corps de la requête :**
```json
{
    "patient_id": 1,
    "date_rdv": "2024-06-15",
    "heure_rdv": "10:00:00",
    "motif": "Consultation de suivi",
    "department_id": 5
}
```

**Réponse :**
```json
{
    "success": true,
    "message": "Rendez-vous créé avec succès",
    "data": {
        "id": 2,
        "patient_id": 1,
        "date_rdv": "2024-06-15T00:00:00.000000Z",
        "heure_rdv": "10:00:00",
        "motif": "Consultation de suivi",
        "status": "en attente",
        "patient": {
            "id": 1,
            "nip": "BZV-2024-001",
            "personne": {
                "nom": "DUPONT",
                "prenom": "Jean"
            }
        }
    },
    "status_code": 201
}
```

### PUT /rendez-vous/update/{id}
Met à jour un rendez-vous existant.

**Paramètres :**
- `id` : ID du rendez-vous à modifier

**Corps de la requête :** Même structure que POST /rendez-vous/create

**Réponse :**
```json
{
    "success": true,
    "message": "Rendez-vous modifié avec succès",
    "data": {
        // Même structure que la réponse de création
    },
    "status_code": 200
}
```

### DELETE /rendez-vous/delete/{id}
Supprime un rendez-vous.

**Paramètres :**
- `id` : ID du rendez-vous à supprimer

**Réponse :**
```json
{
    "success": true,
    "message": "Rendez-vous supprimé avec succès",
    "data": null,
    "status_code": 200
}
```

### POST /rendez-vous/search
Recherche des rendez-vous selon différents critères.

**Corps de la requête :**
```json
{
    "patient_id": 1,
    "date_debut": "2024-06-01",
    "date_fin": "2024-06-30",
    "status": "confirmé"
}
```

**Réponse :**
```json
{
    "success": true,
    "message": "Résultats de la recherche",
    "data": [
        // Liste des rendez-vous correspondant aux critères
    ],
    "status_code": 200
}
```

### POST /rendez-vous/traiter/{id}
Traite un rendez-vous (marque comme traité).

**Paramètres :**
- `id` : ID du rendez-vous à traiter

**Réponse :**
```json
{
    "success": true,
    "message": "Rendez-vous traité avec succès",
    "data": {
        "id": 1,
        "status": "traité",
        "traite_at": "2024-06-10T10:30:00.000000Z"
    },
    "status_code": 200
}
```

---

## 📊 Codes de réponse

### Codes de succès
- `200` : OK - Requête traitée avec succès
- `201` : Created - Ressource créée avec succès
- `204` : No Content - Requête traitée mais pas de contenu à retourner

### Codes d'erreur client
- `400` : Bad Request - Requête malformée
- `401` : Unauthorized - Authentification requise
- `403` : Forbidden - Accès interdit
- `404` : Not Found - Ressource non trouvée
- `422` : Unprocessable Entity - Données de validation invalides

### Codes d'erreur serveur
- `500` : Internal Server Error - Erreur interne du serveur
- `502` : Bad Gateway - Erreur de communication avec un service externe
- `503` : Service Unavailable - Service temporairement indisponible

---

## 📝 Exemples d'utilisation

### Création d'une réception complète
```bash
curl -X POST https://api.asnec-health.com/api/v1/raa/receptions/create \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "reception": {
      "date_reception": "2024-06-10 09:00:00",
      "patient_id": 1,
      "numero_personne_contact": "0123456789",
      "nom_personne_contact": "Jean Dupont",
      "relation": "Conjoint(e)",
      "type_arrive": "Auto-référe"
    },
    "prestations": [
      {"id": 1, "quantity": 2},
      {"id": 3, "quantity": 1}
    ],
    "admission": {
      "department_id": 5
    }
  }'
```

### Recherche de patients
```bash
curl -X POST https://api.asnec-health.com/api/v1/raa/patients/search \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "nom": "DUPONT",
    "prenom": "Jean",
    "telephone": "0123456789",
    "date_debut": "2024-01-01",
    "date_fin": "2024-12-31"
  }'
```

### Archivage d'une réception
```bash
curl -X POST https://api.asnec-health.com/api/v1/raa/receptions/archive/1 \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "raison_archivage": "Doublon ou erreur d'enregistrement"
  }'
```

---

## ⚠️ Gestion des erreurs

### Structure d'erreur
```json
{
    "success": false,
    "message": "Message d'erreur descriptif",
    "errors": {
        "field_name": [
            "Message de validation spécifique"
        ]
    },
    "status_code": 422
}
```

### Erreurs courantes

#### 401 Unauthorized
```json
{
    "success": false,
    "message": "Token d'authentification manquant ou invalide",
    "status_code": 401
}
```

#### 404 Not Found
```json
{
    "success": false,
    "message": "Réception non trouvée",
    "status_code": 404
}
```

#### 422 Unprocessable Entity
```json
{
    "success": false,
    "message": "Les données fournies sont invalides",
    "errors": {
        "reception.date_reception": [
            "La date de réception est obligatoire"
        ],
        "reception.patient_id": [
            "Le patient sélectionné n'existe pas"
        ]
    },
    "status_code": 422
}
```

#### 500 Internal Server Error
```json
{
    "success": false,
    "message": "Une erreur interne s'est produite",
    "status_code": 500
}
```

---

## 🔧 Configuration et limites

### Limites de requêtes
- **Rate limiting** : 1000 requêtes par heure par utilisateur
- **Taille maximale** : 10MB par requête
- **Timeout** : 30 secondes par requête

### Pagination
- **Page par défaut** : 1
- **Limite par défaut** : 15 éléments
- **Limite maximale** : 100 éléments

### Filtres disponibles
- **Date** : Format ISO 8601 (YYYY-MM-DD)
- **Heure** : Format 24h (HH:MM:SS)
- **Statuts** : Enumérés dans la documentation
- **Types** : Enumérés dans la documentation

---

*Documentation API générée le : 2024-12-19*
*Version de l'API : 1.0.0* 