# Documentation du Système Facture

## 📋 Table des matières

1. [Vue d'ensemble](#vue-densemble)
2. [Architecture](#architecture)
3. [Interfaces](#interfaces)
4. [Services](#services)
5. [Interactions entre services](#interactions-entre-services)
6. [Flux de données](#flux-de-données)
7. [Diagrammes](#diagrammes)
8. [Système de taxes](#système-de-taxes)
9. [Génération automatique des écritures comptables](#génération-automatique-des-écritures-comptables)

---

## Vue d'ensemble

Le système Facture est un module générique de gestion des documents commerciaux (devis et factures) dans l'ERP ASNEC. Il est conçu selon une architecture orientée service avec séparation des responsabilités.

### Caractéristiques principales

- **Générique** : Gère à la fois les devis (`proforma`) et les factures (`facture`)
- **Modulaire** : Services spécialisés pour chaque domaine fonctionnel
- **Traçable** : Historique complet des actions et changements d'état
- **Flexible** : Peut être utilisé depuis différents modules (CRM, Ventes, RAA, etc.)

### Types de documents

- **Devis (proforma)** : Proposition commerciale envoyée au client
- **Facture** : Document de facturation après validation du devis

---

## Architecture

### Structure des dossiers

```
modules/comptabilite/src/App/
├── Interfaces/
│   └── Facture/
│       ├── IFactureService.php              # Interface principale
│       ├── IFactureCreationService.php      # Création et duplication
│       ├── IFactureModificationService.php   # Modification et suppression
│       ├── IFactureEtatService.php          # Gestion des états
│       ├── IFactureEnvoiService.php          # Envoi des documents
│       ├── IFacturePrestationService.php     # Gestion des prestations
│       ├── IFactureCalculService.php         # Calculs financiers
│       ├── IFactureConversionService.php     # Conversion devis → facture
│       ├── IFacturePaiementService.php       # Gestion des paiements
│       └── IFactureHistoriqueService.php     # Historique des actions
│
├── Services/
│   └── Facture/
│       ├── FactureService.php               # Service principal (orchestrateur)
│       ├── FactureCreationService.php
│       ├── FactureModificationService.php
│       ├── FactureEtatService.php
│       ├── FactureEcritureComptableService.php  # Génération écritures comptables
│       ├── FactureEnvoiService.php
│       ├── FacturePrestationService.php
│       ├── FactureCalculService.php
│       ├── FactureConversionService.php
│       ├── FacturePaiementService.php
│       └── FactureHistoriqueService.php
│
└── Http/
    ├── Controllers/
    │   └── Facture/
    │       ├── FactureController.php              # Contrôleur principal (lecture)
    │       ├── FactureCreationController.php       # Création et duplication
    │       ├── FactureModificationController.php    # Modification et suppression
    │       ├── FactureEtatController.php           # Gestion des états
    │       ├── FactureEnvoiController.php         # Envoi des documents
    │       ├── FacturePrestationController.php     # Gestion des prestations
    │       ├── FactureConversionController.php     # Conversion devis → facture
    │       └── FacturePaiementController.php       # Gestion des paiements
    │
    └── Requests/
        └── Facture/
            ├── FactureCreationRequest.php          # Validation création
            ├── FactureModificationRequest.php       # Validation modification
            ├── FactureEtatRequest.php              # Validation changements d'état
            ├── FactureEnvoiRequest.php             # Validation envoi
            ├── FacturePrestationRequest.php        # Validation prestations
            └── FactureConversionRequest.php        # Validation conversion
```

### Principe de conception

Le système suit le pattern **Service Layer** avec :

1. **Service Principal** (`FactureService`) : Point d'entrée unique, délègue aux services spécialisés
2. **Services Spécialisés** : Chaque service gère un domaine fonctionnel spécifique
3. **Injection de dépendances** : Tous les services sont injectés via leurs interfaces

---

## Interfaces

### IFactureService

**Rôle** : Interface principale du système, point d'entrée unique pour toutes les opérations.

**Méthodes principales** :
- `create(array $data)` : Créer un document (devis ou facture)
- `update(int $id, array $data)` : Mettre à jour un document
- `delete(int $id)` : Supprimer un document (soft delete)
- `get(int $id)` : Récupérer un document avec ses relations
- `getAll(array $filters, int $perPage)` : Liste paginée avec filtres
- `addPrestation(int $factureId, array $data)` : Ajouter une prestation
- `validateInterne(int $id, int $userId)` : Valider par la hiérarchie
- `envoyerDevis(int $id, int $userId, array $options)` : Envoyer un devis
- `convertToFacture(int $devisId, array $options)` : Convertir devis en facture

**Implémentation** : `FactureService`

---

### IFactureCreationService

**Rôle** : Gère la création de nouveaux documents et leur duplication.

**Méthodes** :
- `create(array $data, string $type)` : Créer un document
  - Génère un code unique (DEV-YYYY-XXXX ou FAC-YYYY-XXXX)
  - Initialise les statuts selon le type
  - Crée les prestations associées
  - Met à jour les entités liées (opportunités, leads)
- `duplicate(int $factureId, array $overrides)` : Dupliquer un document existant

**Dépendances** :
- `IFacturePrestationService` : Pour ajouter les prestations
- `IFactureCalculService` : Pour recalculer les montants
- `IFactureHistoriqueService` : Pour logger la création

**Implémentation** : `FactureCreationService`

---

### IFactureModificationService

**Rôle** : Gère la modification et la suppression de documents.

**Méthodes** :
- `update(int $id, array $data)` : Mettre à jour un document
  - Met à jour les champs autorisés
  - Gère la mise à jour des prestations
  - Recalcule les montants
- `delete(int $id)` : Supprimer un document (soft delete)

**Dépendances** :
- `IFacturePrestationService` : Pour gérer les prestations
- `IFactureCalculService` : Pour recalculer après modification
- `IFactureHistoriqueService` : Pour logger les modifications

**Implémentation** : `FactureModificationService`

---

### IFactureEtatService

**Rôle** : Gère les transitions d'état des documents (validation, annulation, archivage).

**Méthodes** :
- `validateInterne(int $id, int $userId)` : Validation par la hiérarchie
  - Met à jour `etat_validation_interne` → `valide_par_hierarchie`
  - Enregistre `date_validation_interne` et `validated_by`
- `validateExterne(int $id, string $etat, int $userId)` : Validation/refus par le client
  - Met à jour `etat_validation_externe` → `valide_par_client` ou `refuse`
  - Enregistre `date_validation_externe` et `validation_externe_par`
- `annuler(int $id, int $userId, ?string $raison)` : Annuler un document
  - Met à jour `etat_validation_interne` → `annule`
  - Enregistre `date_annulation` et `annule_par`
- `archiver(int $id, int $userId)` : Archiver un document
  - Met à jour `etat_validation_interne` → `archive`
  - Enregistre `date_archivage` et `archive_par`

**Dépendances** :
- `IFactureHistoriqueService` : Pour logger chaque changement d'état

**Implémentation** : `FactureEtatService`

---

### IFactureEnvoiService

**Rôle** : Gère l'envoi des documents aux clients (devis et factures).

**Méthodes** :
- `envoyerDevis(int $id, int $userId, array $options)` : Envoyer un devis
  - Met à jour `statut_envoie_devis` → `envoye`
  - Enregistre `date_envoi_devis` et `envoye_devis_par`
  - TODO: Génération PDF et envoi email
- `envoyerFacture(int $id, int $userId, array $options)` : Envoyer une facture
  - Met à jour `statut_envoie_facture` → `envoye`
  - Enregistre `date_envoi_facture` et `envoye_facture_par`
  - TODO: Génération PDF et envoi email

**Dépendances** :
- `IFactureHistoriqueService` : Pour logger l'envoi

**Implémentation** : `FactureEnvoiService`

---

### IFacturePrestationService

**Rôle** : Gère les prestations associées à un document.

**Méthodes** :
- `addPrestation(int $factureId, array $prestationData)` : Ajouter une prestation
  - Crée une `FacturePrestation`
  - Gère les taxes (parentes et enfants) si fournies
  - Recalcule automatiquement les montants
- `updatePrestation(int $prestationId, array $data)` : Modifier une prestation
  - Met à jour les champs (quantity, montant, etc.)
  - Met à jour les taxes si fournies
  - Recalcule les montants
- `removePrestation(int $prestationId)` : Supprimer une prestation
  - Supprime la prestation et ses taxes (cascade)
  - Recalcule les montants

**Dépendances** :
- `IFactureCalculService` : Pour recalculer après chaque modification

**Implémentation** : `FacturePrestationService`

**Note** : Les taxes sont stockées dans `facture_prestation_taxes`. Voir `CAS_UTILISATION_TAXES.md` pour la logique de calcul.

---

### IFactureCalculService

**Rôle** : Gère tous les calculs financiers (montants HT, TVA, TTC, paiements).

**Méthodes** :
- `recalculateMontants(int $factureId)` : Recalculer tous les montants
  - Calcule `montant_ht` (somme des prestations)
  - Calcule `montant_tva` (somme de toutes les taxes depuis `facture_prestation_taxes`)
  - Calcule `montant_ttc` (HT + TVA)
  - Calcule `montant_a_payer` (TTC - réductions)
  - Calcule `part_assureur` et `part_client` (si assurance)
- `updateEtatPaiement(int $factureId)` : Mettre à jour l'état de paiement
  - Calcule `etat_paiement` : `non_paye`, `partiel`, `paye`, `rembourse`
- `calculatePaiementDates(int $factureId)` : Calculer les dates de paiement
  - `date_premier_paiement` : Date du premier paiement reçu
  - `date_paiement_complet` : Date où le paiement est complet

**Dépendances** : Aucune (service autonome)

**Implémentation** : `FactureCalculService`

**Note** : Les taxes sont calculées selon la logique parent/enfant. Voir `CAS_UTILISATION_TAXES.md` pour les détails.

---

### IFactureConversionService

**Rôle** : Gère la conversion d'un devis en facture définitive.

**Méthodes** :
- `convertToFacture(int $devisId, array $options)` : Convertir un devis en facture
  - Crée une nouvelle facture à partir du devis
  - Copie toutes les prestations
  - Génère un numéro de facture unique
  - Met à jour le devis (marqué comme validé)
  - Initialise les statuts de facture

**Dépendances** :
- `IFactureCreationService` : Pour créer la nouvelle facture
- `IFacturePrestationService` : Pour copier les prestations
- `IFactureHistoriqueService` : Pour logger la conversion

**Implémentation** : `FactureConversionService`

---

### IFacturePaiementService

**Rôle** : Gère l'enregistrement et la gestion des paiements.

**Méthodes** :
- `enregistrerPaiement(int $factureId, array $paiementData)` : Enregistrer un paiement
  - Crée un enregistrement `Paiement`
  - Met à jour `montant_paye` et `montant_restant`
  - Met à jour l'état de paiement
  - Calcule les dates de paiement
- `getPaiements(int $factureId)` : Récupérer tous les paiements d'une facture
- `annulerPaiement(int $paiementId)` : Annuler un paiement
  - Supprime le paiement
  - Recalcule les montants et états

**Dépendances** :
- `IFactureCalculService` : Pour mettre à jour les états et dates

**Implémentation** : `FacturePaiementService`

---

### IFactureHistoriqueService

**Rôle** : Gère l'historique des actions sur les documents.

**Méthodes** :
- `log(int $factureId, string $action, array $data, ?int $userId)` : Enregistrer une action
  - Log dans l'historique de l'opportunité (si liée)
  - Log dans l'historique du lead (si lié)
  - TODO: Table dédiée `historique_factures`
- `getHistorique(int $factureId)` : Récupérer l'historique d'un document

**Dépendances** : Aucune (service autonome)

**Implémentation** : `FactureHistoriqueService`

---

## Services

### FactureService (Service Principal)

**Rôle** : Orchestrateur principal, délègue toutes les opérations aux services spécialisés.

**Responsabilités** :
- Point d'entrée unique pour toutes les opérations
- Délégation aux services spécialisés
- Gestion des méthodes de compatibilité (anciennes méthodes)
- Requêtes complexes avec filtres et pagination

**Dépendances injectées** :
```php
- IFactureCreationService
- IFactureModificationService
- IFactureEtatService
- IFactureEnvoiService
- IFacturePrestationService
- IFactureCalculService
- IFactureConversionService
- IFacturePaiementService
```

**Méthodes principales** :
- `getAllFactures(int $id = null)` : Récupération avec relations
- `getFacturesWithFilters(array $filters, int $perPage)` : Recherche avancée
- Toutes les méthodes de `IFactureService` qui délèguent aux services spécialisés

---

### FactureCreationService

**Logique métier** :
1. Validation du type (`proforma` ou `facture`)
2. Génération d'un code unique (format : `DEV-YYYY-XXXX` ou `FAC-YYYY-XXXX`)
3. Initialisation des statuts selon le type :
   - **Devis** : `etat_validation_interne` = `brouillon`, `statut_envoie_devis` = `en_attente`
   - **Facture** : `etat_validation_interne` = `brouillon`, `statut_envoie_facture` = `en_attente`, `etat_paiement` = `non_paye`
4. Création du document avec montants à zéro
5. Ajout des prestations si fournies
6. Recalcul des montants
7. Mise à jour des entités liées (opportunités, leads)
8. Logging dans l'historique

**Interactions** :
- Appelle `FacturePrestationService` pour ajouter les prestations
- Appelle `FactureCalculService` pour recalculer
- Appelle `FactureHistoriqueService` pour logger
- Met à jour directement les modèles `Opportunite` et `Lead` (CRM)

---

### FactureModificationService

**Logique métier** :
1. Récupération du document existant
2. Validation et filtrage des champs autorisés
3. Mise à jour des champs
4. Gestion des prestations (suppression/ajout si fournies)
5. Recalcul des montants
6. Logging dans l'historique

**Interactions** :
- Appelle `FacturePrestationService` pour gérer les prestations
- Appelle `FactureCalculService` pour recalculer
- Appelle `FactureHistoriqueService` pour logger

---

### FactureEtatService

**Logique métier** :
1. Validation de l'état actuel du document
2. Vérification des permissions de transition
3. Mise à jour des champs d'état
4. Enregistrement des dates et utilisateurs
5. **Génération automatique de l'écriture comptable** (si facture fournisseur)
6. Logging dans l'historique

**Transitions d'état** :

```
Brouillon → Validé par hiérarchie → Envoyé → Validé par client → Converti en facture
     ↓
  Annulé
     ↓
  Archivé
```

**Génération Automatique des Écritures Comptables** :

Lors de la validation interne d'une **facture** (fournisseur ou client), le système génère automatiquement une écriture comptable dans le journal approprié ("AC" pour achats, "VE" pour ventes).

**Service utilisé :** `FactureEcritureComptableService::genererEcritureComptable()`

**Génération automatique du numéro de facture :**

Lors de la validation, le système génère automatiquement le `numero_facture` si celui-ci est manquant. Cela peut se produire dans deux cas :

1. **Conversion de proforma en facture lors de la validation** :
   - Si le document est de type `proforma`, il est converti en `facture` lors de la validation
   - Le `numero_facture` est généré automatiquement si non défini

2. **Facture déjà convertie par acompte** :
   - Si la facture a été convertie de `proforma` en `facture` lors du paiement par acompte complet
   - Le `numero_facture` n'est pas généré lors de la conversion (validation interne non forcée)
   - Lors de la validation manuelle ultérieure, le `numero_facture` est généré automatiquement

**Note importante :** Le `numero_facture` est obligatoire pour la génération de l'écriture comptable. Si la facture n'a pas de `numero_facture` lors de la validation, celui-ci est généré automatiquement avant la création de l'écriture.

**Ce qui est créé automatiquement :**

**Pour FACTURES FOURNISSEURS (Achats) :**
- ✅ Écriture comptable dans le journal "AC" (Achats)
- ✅ Ligne crédit : Compte fournisseur (montant TTC calculé)
- ✅ Lignes débit : Comptes charges (groupées par compte)
- ✅ Lignes débit : Comptes taxes récupérables (groupées par taxe + compte)

**Pour FACTURES CLIENTS (Ventes) :**
- ✅ Écriture comptable dans le journal "VE" (Ventes)
- ✅ Ligne débit : Compte client (montant TTC calculé)
- ✅ Lignes crédit : Comptes produits/ventes (groupées par compte)
- ✅ Lignes crédit : Comptes taxes collectées (groupées par taxe + compte)

**Commun :**
- ✅ Vérification de l'équilibre (Débit = Crédit)
- ✅ Regroupement intelligent (une ligne par compte/taxe unique)

**Résolution des comptes (hiérarchie) :**

**Achats :**
1. Compte fournisseur : `tiers.compte_fournisseur_id` → `entreprise.compte_fournisseur_par_defaut_id`
2. Compte charge : `categorie_prestation.compte_plan_comptable_achat_id` (si vide → `entreprise.compte_achat_par_defaut_id`)
3. Compte taxes : 
   - TVA : `taxe.compte_deduction_id` (si vide → `taxe_parente.compte_deduction_id` → `entreprise.compte_tva_deductible_par_defaut_id`)
   - Autres taxes : `taxe.compte_collecte_id` (si vide → `taxe_parente.compte_collecte_id`)

**Ventes :**
1. Compte client : `tiers.compte_client_id` → `entreprise.compte_client_par_defaut_id`
2. Compte vente : `categorie_prestation.compte_plan_comptable_vente_id` (si vide → `entreprise.compte_vente_par_defaut_id`)
3. Compte taxes : 
   - Toutes les taxes : `taxe.compte_collecte_id` (si vide → `taxe_parente.compte_collecte_id` → `entreprise.compte_tva_collectee_par_defaut_id` pour TVA)

**Filtres et regroupements (commun) :**
- **Filtre :** Seules les taxes avec `est_comptabilisable = true` sont prises en compte
- **Regroupement :** Les prestations avec le même compte sont regroupées en une seule ligne
- **Regroupement :** Les taxes identiques (même taxe + même compte) sont regroupées en une seule ligne

**Calcul des montants :**
- Produits HT : `facture_prestation.montant_prestation × quantity` (pas `montant_ht`)
  - **Groupées par compte** : Une ligne par compte unique avec montant total
- Taxes : `facture_prestation_taxe.montant_taxe` pour chaque taxe comptabilisable
  - **Groupées par taxe + compte** : Une ligne par combinaison taxe + compte unique avec montant total
- Tiers (Fournisseur/Client) : `Produits HT groupées + Taxes comptabilisées groupées` (pas `facture.montant_ttc` directement)
   - Cela garantit l'équilibre même si la facture contient d'autres taxes non comptabilisables

**Cas particuliers - Paiement par acompte :**

Lors du paiement par acompte complet d'une facture `proforma` :
- La facture est automatiquement convertie en `facture` (type changé)
- **La validation interne n'est PAS forcée** (`etat_validation_interne` reste inchangé, généralement `brouillon`)
- Le `numero_facture` n'est PAS généré lors de la conversion
- **L'écriture comptable de la facture peut être générée automatiquement** même si la facture n'est pas validée (spécifique aux acomptes)
- Lors de la validation manuelle ultérieure, le `numero_facture` est généré automatiquement si manquant

**En cas d'erreur :**
- ❌ Si un compte est manquant → Validation bloquée avec message explicite
- ❌ Si l'écriture n'est pas équilibrée → Validation bloquée
- ❌ Si le `numero_facture` est manquant → Génération automatique avant création de l'écriture
- ✅ Rollback complet de la transaction (facture non validée, aucune écriture créée)

**Documentation complète :** Voir `DOCUMENTATION_GENERATION_ECRITURE_COMPTABLE.md`

**Interactions** :
- Appelle `FactureEcritureComptableService` pour générer l'écriture (si facture fournisseur)
- Appelle `FactureHistoriqueService` pour logger chaque transition

---

### FactureEnvoiService

**Logique métier** :
1. Vérification du type de document (devis ou facture)
2. Mise à jour du statut d'envoi
3. Enregistrement de la date et de l'utilisateur
4. TODO: Génération du PDF
5. TODO: Envoi par email
6. Logging dans l'historique

**Interactions** :
- Appelle `FactureHistoriqueService` pour logger l'envoi

---

### FacturePrestationService

**Logique métier** :
1. Validation des données de prestation
2. Création/modification/suppression de `FacturePrestation`
3. Recalcul automatique des montants après chaque opération

**Interactions** :
- Appelle `FactureCalculService` après chaque modification

---

### FactureCalculService

**Logique métier** :

#### Recalcul des montants :
1. Récupération de toutes les prestations
2. Calcul du montant HT (somme des prestations × quantité)
3. Calcul du montant TVA (selon les taux applicables)
4. Calcul du montant TTC (HT + TVA)
5. Application des réductions
6. Calcul des parts assureur/client (si assurance)

#### Mise à jour de l'état de paiement :
1. Récupération du montant à payer et du montant payé
2. Détermination de l'état :
   - `non_paye` : Aucun paiement
   - `partiel` : Paiement partiel
   - `paye` : Paiement complet
   - `rembourse` : Montant payé négatif

#### Calcul des dates de paiement :
1. Récupération de tous les paiements (triés par date)
2. `date_premier_paiement` : Date du premier paiement
3. `date_paiement_complet` : Date où le montant cumulé atteint le total

**Interactions** : Aucune (service autonome)

---

### FactureConversionService

**Logique métier** :
1. Vérification que le document est un devis
2. Génération d'un numéro de facture unique
3. Création d'une nouvelle facture avec les données du devis
4. Copie de toutes les prestations
5. Initialisation des statuts de facture
6. Mise à jour du devis (marqué comme validé)
7. Logging dans l'historique (devis et facture)

**Interactions** :
- Appelle `FactureCreationService` pour créer la facture
- Appelle `FacturePrestationService` pour copier les prestations
- Appelle `FactureHistoriqueService` pour logger

---

### FacturePaiementService

**Logique métier** :
1. Vérification que le document est une facture
2. Création de l'enregistrement `Paiement`
3. Recalcul du montant payé (somme de tous les paiements)
4. Mise à jour de `montant_restant`
5. Mise à jour de l'état de paiement
6. Calcul des dates de paiement

**Interactions** :
- Appelle `FactureCalculService` pour mettre à jour les états et dates

---

### FactureHistoriqueService

**Logique métier** :
1. Récupération du document et de ses relations
2. Si lié à une opportunité : log dans `HistoriqueOpportunite`
3. Si lié à un lead : log dans `HistoriqueLead`
4. TODO: Log dans une table dédiée `historique_factures`

**Interactions** :
- Utilise les modèles CRM (`HistoriqueOpportunite`, `HistoriqueLead`)

---

## Interactions entre services

### Diagramme de dépendances

```
FactureService (Principal)
    │
    ├──→ FactureCreationService
    │       ├──→ FacturePrestationService
    │       │       └──→ FactureCalculService
    │       ├──→ FactureCalculService
    │       └──→ FactureHistoriqueService
    │
    ├──→ FactureModificationService
    │       ├──→ FacturePrestationService
    │       │       └──→ FactureCalculService
    │       ├──→ FactureCalculService
    │       └──→ FactureHistoriqueService
    │
    ├──→ FactureEtatService
    │       └──→ FactureHistoriqueService
    │
    ├──→ FactureEnvoiService
    │       └──→ FactureHistoriqueService
    │
    ├──→ FacturePrestationService
    │       └──→ FactureCalculService
    │
    ├──→ FactureCalculService (autonome)
    │
    ├──→ FactureConversionService
    │       ├──→ FactureCreationService
    │       │       ├──→ FacturePrestationService
    │       │       └──→ FactureCalculService
    │       ├──→ FacturePrestationService
    │       └──→ FactureHistoriqueService
    │
    └──→ FacturePaiementService
            └──→ FactureCalculService
```

### Règles d'interaction

1. **FactureService** est le seul point d'entrée public
2. Les services spécialisés ne s'appellent pas directement entre eux (sauf dépendances explicites)
3. **FactureCalculService** est appelé automatiquement après chaque modification de prestation
4. **FactureHistoriqueService** est appelé après chaque action importante
5. Les transactions DB sont gérées au niveau de chaque service

---

## Flux de données

### 1. Création d'un devis

```
Controller → FactureService → FactureCreationService
                                    │
                                    ├──→ Génère code unique
                                    ├──→ Crée Facture (montants = 0)
                                    ├──→ FacturePrestationService (ajoute prestations)
                                    │       └──→ FactureCalculService (recalcule)
                                    ├──→ Met à jour Opportunite/Lead (CRM)
                                    └──→ FactureHistoriqueService (log)
```

### 2. Ajout d'une prestation

```
Controller → FactureService → FacturePrestationService
                                    │
                                    ├──→ Crée FacturePrestation
                                    └──→ FactureCalculService (recalcule montants)
```

### 3. Validation interne

```
Controller → FactureService → FactureEtatService
                                    │
                                    ├──→ Met à jour etat_validation_interne
                                    ├──→ Enregistre date_validation_interne
                                    ├──→ Enregistre validated_by
                                    └──→ FactureHistoriqueService (log)
```

### 4. Envoi d'un devis

```
Controller → FactureService → FactureEnvoiService
                                    │
                                    ├──→ Met à jour statut_envoie_devis
                                    ├──→ Enregistre date_envoi_devis
                                    ├──→ Enregistre envoye_devis_par
                                    ├──→ TODO: Génère PDF
                                    ├──→ TODO: Envoie email
                                    └──→ FactureHistoriqueService (log)
```

### 5. Conversion devis → facture

```
Controller → FactureService → FactureConversionService
                                    │
                                    ├──→ FactureCreationService (crée facture)
                                    │       ├──→ Génère numéro facture
                                    │       ├──→ Crée Facture
                                    │       └──→ FacturePrestationService (copie prestations)
                                    │               └──→ FactureCalculService
                                    ├──→ Met à jour devis (validé)
                                    └──→ FactureHistoriqueService (log devis + facture)
```

### 6. Enregistrement d'un paiement

```
Controller → FactureService → FacturePaiementService
                                    │
                                    ├──→ Crée Paiement
                                    ├──→ Calcule montant_paye
                                    ├──→ Calcule montant_restant
                                    └──→ FactureCalculService
                                            ├──→ Met à jour etat_paiement
                                            └──→ Calcule dates paiement
```

---

## Diagrammes

### Diagramme de séquence : Création d'un devis

```
Client → Controller → FactureService → FactureCreationService
                                              │
                                              ├──→ Facture::create()
                                              │
                                              ├──→ FacturePrestationService::addPrestation()
                                              │       └──→ FactureCalculService::recalculateMontants()
                                              │
                                              ├──→ Opportunite::update() (si lié)
                                              │
                                              └──→ FactureHistoriqueService::log()
```

### Diagramme de classes simplifié

```
┌─────────────────────┐
│  IFactureService    │
└──────────┬──────────┘
           │ implements
           │
┌──────────▼──────────┐
│  FactureService     │
│  (Orchestrateur)    │
└──────────┬──────────┘
           │ uses
           ├──→ IFactureCreationService
           ├──→ IFactureModificationService
           ├──→ IFactureEtatService
           ├──→ IFactureEnvoiService
           ├──→ IFacturePrestationService
           ├──→ IFactureCalculService
           ├──→ IFactureConversionService
           └──→ IFacturePaiementService
```

### États d'un devis

```
┌──────────┐
│ Brouillon│
└────┬─────┘
     │ validateInterne()
     ▼
┌────────────────────┐
│ Valide par         │
│ hiérarchie         │
└────┬───────────────┘
     │ envoyerDevis()
     ▼
┌──────────┐
│ Envoyé   │
└────┬─────┘
     │ validateExterne()
     ├──→ valide_par_client
     │    │ convertToFacture()
     │    ▼
     │ ┌──────────┐
     │ │ Facture  │
     │ └──────────┘
     │
     └──→ refuse
          │ annuler()
          ▼
     ┌──────────┐
     │ Annulé   │
     └──────────┘
```

### États d'une facture

```
┌──────────┐
│ Brouillon│
└────┬─────┘
     │ validateInterne()
     ▼
┌────────────────────┐
│ Valide par         │
│ hiérarchie         │
└────┬───────────────┘
     │ envoyerFacture()
     ▼
┌──────────┐
│ Envoyé   │
└────┬─────┘
     │ enregistrerPaiement()
     ▼
┌─────────────────────┐
│ État de paiement    │
│ - non_paye          │
│ - partiel            │
│ - paye               │
│ - rembourse          │
└─────────────────────┘
```

---

## Classes Request (Validation)

Toutes les classes Request sont situées dans `App/Http/Requests/Facture/` et étendent `FormRequest` de Laravel. Elles gèrent la validation des données avant qu'elles n'atteignent les contrôleurs.

### FactureCreationRequest

**Rôle** : Valide les données lors de la création d'un document.

**Règles de validation** :
- `type` : Obligatoire, doit être `proforma` ou `facture`
- `tiers_id`, `lead_id`, `opportunite_id`, etc. : Validation des relations (exists)
- `date_echeance` : Doit être supérieure ou égale à `date_facture`
- `prestations` : Tableau optionnel avec validation de chaque prestation
- Statuts : Optionnels (le service les initialise par défaut)

**Utilisation** : Utilisée par `FactureCreationController::store()` et `duplicate()`

---

### FactureModificationRequest

**Rôle** : Valide les données lors de la modification d'un document.

**Règles de validation** :
- Tous les champs sont optionnels (seuls les champs fournis sont validés)
- `code` : Unique, sauf pour le document en cours de modification
- Mêmes règles que `FactureCreationRequest` pour les champs communs

**Utilisation** : Utilisée par `FactureModificationController::update()`

---

### FactureEtatRequest

**Rôle** : Valide les données lors des changements d'état.

**Règles de validation** :
- Pour `validateExterne()` : `etat` obligatoire, doit être `valide_par_client` ou `refuse`
- Pour `annuler()` : `raison` optionnelle, max 500 caractères
- Pour `validateInterne()` et `archiver()` : Pas de règles spécifiques

**Utilisation** : Utilisée par `FactureEtatController` pour toutes les méthodes

---

### FactureEnvoiRequest

**Rôle** : Valide les données lors de l'envoi d'un document.

**Règles de validation** :
- `email` : Optionnel, doit être une adresse email valide
- `sujet` : Optionnel, max 255 caractères
- `message` : Optionnel
- `envoyer_pdf` : Optionnel, boolean
- `copie_cachee` : Optionnel, tableau d'emails

**Utilisation** : Utilisée par `FactureEnvoiController::envoyerDevis()` et `envoyerFacture()`

---

### FacturePrestationRequest

**Rôle** : Valide les données lors de l'ajout ou modification d'une prestation.

**Règles de validation** :
- Pour `store()` :
  - `prestation_id` : Obligatoire, doit exister
  - `quantity` : Obligatoire, entier, minimum 1
  - `montant_prestation` : Obligatoire, numérique, minimum 0
- Pour `update()` :
  - Tous les champs sont optionnels (utilise `sometimes`)

**Utilisation** : Utilisée par `FacturePrestationController::store()` et `update()`

---

### FactureConversionRequest

**Rôle** : Valide les données lors de la conversion d'un devis en facture.

**Règles de validation** :
- `date_facture` : Optionnel, date
- `date_echeance` : Optionnel, doit être supérieure ou égale à `date_facture`
- `numero_facture` : Optionnel, unique
- `mode_reglement_id` : Optionnel, doit exister
- `copier_prestations`, `copier_notes` : Optionnels, boolean

**Utilisation** : Utilisée par `FactureConversionController::convertToFacture()`

---

## Utilisation

### Exemple : Créer un devis depuis le CRM

```php
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureService;

class PropositionCommercialeService
{
    protected IFactureService $factureService;

    public function createPropositionCommerciale(array $data)
    {
        // Forcer le type à proforma
        $data['type'] = 'proforma';
        
        // Les statuts sont initialisés automatiquement par le service
        // Pas besoin de les spécifier sauf si valeurs personnalisées

        // Le service gère tout automatiquement
        return $this->factureService->create($data);
    }
}
```

### Exemple : Créer une facture via l'API

```php
// POST /api/v1/comptabilite/factures
{
    "type": "facture",
    "tiers_id": 123,
    "date_facture": "2025-12-15",
    "date_echeance": "2026-01-15",
    "prestations": [
        {
            "prestation_id": 456,
            "quantity": 2,
            "montant_prestation": 100.00,
            "taux_applicable": null,
            "contenu": "Description de la prestation"
        }
    ]
}

// Les statuts sont automatiquement initialisés :
// - etat_validation_interne = 'brouillon'
// - statut_envoie_facture = 'en_attente' (si type = facture)
// - etat_paiement = 'non_paye' (si type = facture)
// - statut_envoie_devis = 'en_attente' (si type = proforma)
```

### Exemple : Convertir un devis en facture

```php
// Le service gère automatiquement :
// - Création de la facture
// - Copie des prestations
// - Génération du numéro
// - Mise à jour des statuts
// - Historique

$facture = $factureService->convertToFacture($devisId, [
    'date_facture' => now()->format('Y-m-d'),
    'date_echeance' => now()->addDays(30)->format('Y-m-d')
]);
```

### Exemple : Ajouter une prestation

```php
// Le service recalcule automatiquement les montants
$prestation = $factureService->addPrestation($factureId, [
    'prestation_id' => 123,
    'quantity' => 2,
    'montant_prestation' => 100.00,
    'taux_applicable' => 'standard'
]);
```

---

## Notes importantes

### Transactions

Tous les services utilisent des transactions DB pour garantir la cohérence :
- Si une étape échoue, tout est annulé (rollback)
- Les transactions sont gérées au niveau de chaque service

### Historique

L'historique est enregistré dans :
- `HistoriqueOpportunite` (si le document est lié à une opportunité)
- `HistoriqueLead` (si le document est lié à un lead)
- TODO: Table dédiée `historique_factures`

### Statuts

Le système utilise des statuts granulaires :
- `etat_validation_interne` : Brouillon, Validé, Annulé, Archivé
- `statut_envoie_devis` : En attente, Envoyé (devis uniquement)
- `etat_validation_externe` : En attente, Validé, Refusé (devis uniquement)
- `statut_envoie_facture` : En attente, Envoyé (factures uniquement)
- `etat_paiement` : Non payé, Partiel, Payé, Remboursé (factures uniquement)

### Traçabilité

Toutes les actions importantes enregistrent :
- La date de l'action
- L'utilisateur qui a effectué l'action
- Les données supplémentaires dans l'historique

---

## Cas Particuliers

### Paiement par Acompte

**Workflow complet :**

1. **Création d'une facture proforma** :
   - Type : `proforma`
   - État : `etat_validation_interne = 'brouillon'`
   - Pas de `numero_facture` (généré lors de la conversion en facture)

2. **Paiement par acompte complet** :
   - La facture est automatiquement convertie de `proforma` en `facture`
   - **La validation interne n'est PAS forcée** (`etat_validation_interne` reste `brouillon`)
   - Le `numero_facture` n'est **PAS** généré lors de la conversion
   - L'écriture comptable de la facture peut être générée automatiquement même si non validée
   - L'écriture comptable de l'acompte est toujours générée

3. **Validation manuelle ultérieure** :
   - Le `numero_facture` est généré automatiquement si manquant
   - `etat_validation_interne` passe à `'valide_par_hierarchie'`
   - L'écriture comptable est générée si elle n'existe pas déjà

**Avantages :**
- Permet de payer par acompte sans attendre la validation formelle
- La facture peut être validée ultérieurement même si déjà payée
- Traçabilité comptable complète dès le paiement

**Service responsable :** `AcompteService::enregistrerAcompteClient()` ou `enregistrerAcompteFournisseur()`

---

## Évolutions futures

1. **Génération PDF** : Implémenter dans `FactureEnvoiService`
2. **Envoi email** : Implémenter dans `FactureEnvoiService`
3. **Table historique dédiée** : Créer `historique_factures`
4. **Notifications** : Système de notifications pour les changements d'état
5. **Workflow** : Système de workflow configurable pour les validations
6. **Export** : Export Excel/CSV des documents
7. **Templates** : Système de templates pour les documents

---

## Système de taxes

Le système de taxes permet de gérer des taxes complexes avec une hiérarchie parent/enfant. Les taxes enfants sont calculées sur le montant de la taxe parente, pas sur le montant HT.

### Structure de la table `facture_prestation_taxes`

**Important** : Cette table stocke les taxes au niveau de chaque **ligne de prestation** dans une facture (`facture_prestation_id`), pas directement au niveau de la prestation. Cela permet de gérer les cas où les taxes peuvent varier selon le contexte (quantité, montant HT, etc.).

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | bigint | ID unique |
| `facture_prestation_id` | bigint | **FK vers `facture_prestations`** (OBLIGATOIRE - lien avec la ligne de prestation) |
| `taxe_id` | bigint | FK vers `taxes` |
| `montant_taxe` | decimal(15,2) | Montant calculé de la taxe |
| `taux` | decimal(5,2) | Taux en pourcentage |
| `is_parent` | boolean | true si parente, false si enfant |
| `parent_taxe_id` | bigint nullable | FK vers `facture_prestation_taxes` (si enfant) |
| `created_by` | bigint nullable | Utilisateur créateur |
| `updated_by` | bigint nullable | Utilisateur modificateur |
| `created_at` | timestamp | Date de création |
| `updated_at` | timestamp | Date de modification |
| `deleted_at` | timestamp nullable | Soft delete |

**Relations** :
- `facture_prestation_id` → `facture_prestations` → `factures` et `prestations`
- `taxe_id` → `taxes`
- `parent_taxe_id` → `facture_prestation_taxes` (auto-référence pour les taxes enfants)

**Pourquoi `facture_prestation_id` et non `prestation_id` ?**
- Les taxes sont calculées sur le montant HT de la **ligne** (quantité × prix unitaire)
- Les taxes peuvent varier selon le contexte (même prestation, taxes différentes)
- Traçabilité précise : chaque taxe est liée à une ligne spécifique de facture

### Logique de calcul

1. **Taxes parentes** : Calculées sur le montant HT de la ligne
   ```
   montantHTLigne = montant_prestation × quantity
   montantTaxeParente = (montantHTLigne × tauxParente) / 100
   ```

2. **Taxes enfants** : Calculées sur le montant de la taxe parente
   ```
   montantTaxeEnfant = (montantTaxeParente × tauxEnfant) / 100
   ```

3. **Total** : Somme de toutes les taxes (parentes + enfants)

### Documentation complète

Pour les détails complets, les scénarios d'utilisation avec tableaux des tables/lignes, et les exemples, voir :
- **[CAS_UTILISATION_TAXES.md](./CAS_UTILISATION_TAXES.md)** : Documentation complète du système de taxes

### Exemple rapide

```
Prestation : 1000 FCFA × 2 = 2000 FCFA HT
TVA 18% (parente) : 2000 × 18% = 360 FCFA
Taxe sur TVA 5% (enfant) : 360 × 5% = 18 FCFA
Total taxes : 360 + 18 = 378 FCFA
Total TTC : 2000 + 378 = 2378 FCFA
```

---

## Génération automatique des écritures comptables

### Vue d'ensemble

Lors de la **validation interne** d'une **facture fournisseur**, le système génère automatiquement une écriture comptable complète dans le journal "AC" (Achats).

### Service dédié

**Fichier :** `src/App/Services/Facture/FactureEcritureComptableService.php`

**Méthode principale :** `genererEcritureComptable(Facture $facture)`

### Fonctionnalités

- ✅ Résolution automatique des comptes selon la hiérarchie (Tiers → Catégorie → Entreprise)
- ✅ Création de l'écriture comptable dans le journal "AC"
- ✅ Génération de toutes les lignes (Fournisseur, Charges groupées, Taxes groupées)
- ✅ **Regroupement intelligent** : Une ligne par compte unique (charges) et par taxe + compte unique (taxes)
- ✅ Support de toutes les taxes (TVA, CA, IS, etc.) avec `est_comptabilisable`
- ✅ Gestion des taxes enfants avec héritage du compte parent
- ✅ Vérification de l'équilibre (Débit = Crédit)
- ✅ Blocage de la validation si un compte est manquant
- ✅ Messages d'erreur explicites indiquant où configurer les comptes
- ✅ **Comportement Odoo/Sage** : Regroupement automatique pour éviter les lignes multiples

### Intégration

La génération est appelée automatiquement depuis `FactureEtatService::validateInterne()` lors de la validation d'une facture fournisseur.

### Documentation complète

Pour tous les détails, exemples, et configuration, voir :
- **[DOCUMENTATION_GENERATION_ECRITURE_COMPTABLE.md](./DOCUMENTATION_GENERATION_ECRITURE_COMPTABLE.md)**

---

## Support

Pour toute question ou problème, consulter :
- Le code source des services
- Les interfaces pour comprendre les contrats
- Les tests unitaires (à venir)
- **[CAS_UTILISATION_TAXES.md](./CAS_UTILISATION_TAXES.md)** : Pour les questions sur les taxes
- **[DOCUMENTATION_GENERATION_ECRITURE_COMPTABLE.md](./DOCUMENTATION_GENERATION_ECRITURE_COMPTABLE.md)** : Pour la génération automatique des écritures comptables

