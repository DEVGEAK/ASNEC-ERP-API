# 🚀 SCÉNARIO COMPLET - MODULE VENTES
## ASNEC-IT SARL - République du Congo

---

## 📋 PRÉSENTATION DE L'ENTREPRISE

### ASNEC-IT SARL
**Raison sociale :** ASNEC-IT SARL  
**Secteur d'activité :** Technologies de l'information et commerce général  
**Siège social :** Brazzaville, République du Congo  
**NIF :** M052600987654T  
**RCCM :** CG-BZV-2023-B-08765  
**Régime fiscal :** Réel normal  
**Assujetti TVA :** Oui (18%)  
**CAC :** Oui (5% sur TVA collectée)

### Activités principales
1. **Services IT**
   - Développement d'applications web et mobile
   - Solutions SaaS (abonnements mensuels/annuels)
   - Fourniture de connexion internet (fibre optique, ADSL)
   - Maintenance et support technique

2. **Vente de matériel informatique**
   - Ordinateurs (portables, desktop, serveurs)
   - Équipements réseau (routeurs, switches, câbles)
   - Périphériques (imprimantes, scanners)

3. **Fournitures de bureau**
   - Papeterie (ramettes, stylos, classeurs)
   - Consommables informatiques (cartouches d'encre, toners)

4. **Matériaux de construction**
   - Ciment, fer, tuyaux PVC
   - Quincaillerie

5. **Produits alimentaires**
   - Lait liquide en carton
   - Confiture, café, thé
   - Produits d'épicerie fine

### Équipe commerciale
- **Directeur Commercial :** Michel OKANDZE
- **Agent Commercial 1 :** Sarah BANZOUZI
- **Agent Commercial 2 :** Patrick MABIALA

---

## 🎬 SCÉNARIO 1 : VENTE DE SERVICES IT (DÉVELOPPEMENT + HÉBERGEMENT)

### Contexte
**Client :** CONGO PHARMA SARL (nouvelle pharmacie)  
**Date :** 15 Janvier 2026  
**Commercial :** Sarah BANZOUZI  
**Besoin :** Application web de gestion de pharmacie + hébergement 12 mois

### Étape 1 : Création du prospect dans le CRM

**Navigation :** CRM → Prospects → Créer

**Table : prospects**

| Champ | Valeur |
|-------|--------|
| id | 1 |
| code_prospect | PROS-2026-0001 |
| nom | CONGO PHARMA SARL |
| contact_principal | Dr. Léon MAKAYA |
| telephone | +242 06 555 12 34 |
| email | contact@congopharma.cg |
| adresse | 89 Avenue de la Paix, Brazzaville |
| secteur_activite | Santé - Pharmacie |
| source | Prospection terrain |
| statut | Nouveau |
| temperature | Chaud |
| commercial_id | 2 (Sarah BANZOUZI) |
| date_creation | 2026-01-15 09:30:00 |

**Table : interactions_prospects**

| Champ | Valeur |
|-------|--------|
| id | 1 |
| prospect_id | 1 |
| type_interaction | Appel téléphonique |
| date_interaction | 2026-01-15 09:30:00 |
| duree_minutes | 25 |
| resume | Besoin application gestion pharmacie avec stock, ventes, ordonnances. Budget 8-10M FCFA. Urgent - ouverture prévue mars 2026. |
| prochaine_action | RDV démo le 17/01 à 14h |
| utilisateur_id | 2 |

### Étape 2 : Rendez-vous et démonstration

**Navigation :** CRM → Calendrier → Créer événement

**Table : evenements_crm**

| Champ | Valeur |
|-------|--------|
| id | 1 |
| titre | Démo application pharmacie - CONGO PHARMA |
| type_evenement | Rendez-vous client |
| prospect_id | 1 |
| client_id | NULL |
| date_debut | 2026-01-17 14:00:00 |
| date_fin | 2026-01-17 16:00:00 |
| lieu | Locaux CONGO PHARMA, Av. de la Paix |
| statut | Planifié |
| commercial_id | 2 |
| rappel_avant_minutes | 60 |

**Table : interactions_prospects** (suite après RDV)

| Champ | Valeur |
|-------|--------|
| id | 2 |
| prospect_id | 1 |
| type_interaction | Rendez-vous |
| date_interaction | 2026-01-17 14:00:00 |
| duree_minutes | 120 |
| resume | Démo réussie. Client convaincu. Fonctionnalités validées : gestion stock avec DCI, traçabilité péremption, gestion ordonnances, caisse rapide, états réglementaires. |
| prochaine_action | Envoi devis détaillé sous 48h |
| utilisateur_id | 2 |

### Étape 3 : Création du devis

**Navigation :** Ventes → Devis → Créer

**Table : devis**

| Champ | Valeur |
|-------|--------|
| id | 1 |
| numero_devis | DEV/2026/0001 |
| date_devis | 2026-01-18 |
| date_validite | 2026-02-17 |
| prospect_id | 1 |
| client_id | NULL |
| commercial_id | 2 |
| statut | Envoyé |
| montant_ht | 9500000 |
| montant_tva | 1710000 |
| montant_cac | 85500 |
| montant_ttc | 11295500 |
| conditions_paiement | 40% à la commande, 40% livraison, 20% fin formation |
| delai_livraison | 45 jours |
| validite_jours | 30 |
| notes | Développement sur mesure avec formation incluse |
| fichier_pdf | devis_DEV_2026_0001.pdf |
| envoye_le | 2026-01-18 11:30:00 |
| date_creation | 2026-01-18 10:00:00 |
| cree_par | 2 |

**Table : lignes_devis**

| id | devis_id | numero_ligne | type_ligne | produit_id | designation | quantite | prix_unitaire | remise_pct | montant_ht | compte_comptable | tva_id |
|----|----------|--------------|------------|------------|-------------|----------|---------------|------------|------------|------------------|--------|
| 1 | 1 | 1 | Service | NULL | Développement application web gestion pharmacie (frontend React + backend Laravel + base de données) | 1 | 7500000 | 0 | 7500000 | 706000 | 1 |
| 2 | 1 | 2 | Service | NULL | Hébergement cloud premium 12 mois (10GB SSD, backup quotidien, SSL) | 1 | 1200000 | 0 | 1200000 | 706000 | 1 |
| 3 | 1 | 3 | Service | NULL | Formation utilisateurs (3 jours sur site) | 1 | 600000 | 0 | 600000 | 706000 | 1 |
| 4 | 1 | 4 | Service | NULL | Support technique 6 mois inclus | 1 | 200000 | 0 | 200000 | 706000 | 1 |

**Table : taxes** (référence)

| id | code_taxe | nom_taxe | type_taxe | taux | compte_collecte | compte_deductible |
|----|-----------|----------|-----------|------|-----------------|-------------------|
| 1 | TVA-18 | TVA 18% | TVA | 18.00 | 443100 | 445200 |
| 2 | CAC-5 | CAC 5% | CAC | 5.00 | 443900 | NULL |

### Étape 4 : Suivi du devis

**Table : historique_devis**

| id | devis_id | statut_precedent | nouveau_statut | date_changement | utilisateur_id | commentaire |
|----|----------|------------------|----------------|-----------------|----------------|-------------|
| 1 | 1 | Brouillon | Envoyé | 2026-01-18 11:30:00 | 2 | Devis envoyé par email à Dr. MAKAYA |
| 2 | 1 | Envoyé | Accepté | 2026-01-22 15:45:00 | 2 | Client accepte - demande bon de commande |

### Étape 5 : Conversion prospect → client

**Navigation :** CRM → Prospects → CONGO PHARMA → Convertir en client

**Table : clients**

| Champ | Valeur |
|-------|--------|
| id | 1 |
| code_client | CLI-2026-0001 |
| type_client | Entreprise |
| nom_commercial | CONGO PHARMA SARL |
| raison_sociale | CONGO PHARMA SARL |
| forme_juridique | SARL |
| nif | M052600445566T |
| rccm | CG-BZV-2025-B-11234 |
| contact_principal | Dr. Léon MAKAYA |
| fonction_contact | Gérant |
| telephone_1 | +242 06 555 12 34 |
| email | contact@congopharma.cg |
| site_web | www.congopharma.cg |
| adresse_facturation | 89 Avenue de la Paix, Brazzaville |
| ville | Brazzaville |
| pays | Congo |
| secteur_activite | Santé - Pharmacie |
| commercial_id | 2 |
| condition_paiement_id | 3 (40-40-20) |
| compte_comptable | 411001 |
| plafond_credit | 15000000 |
| statut | Actif |
| date_creation | 2026-01-22 16:00:00 |

**Table : comptes_auxiliaires_clients**

| id | client_id | compte_general | compte_auxiliaire | libelle | solde_debit | solde_credit |
|----|-----------|----------------|-------------------|---------|-------------|--------------|
| 1 | 1 | 411000 | 411001 | CONGO PHARMA SARL | 0 | 0 |

### Étape 6 : Transformation devis → Bon de commande

**Navigation :** Ventes → Devis → DEV/2026/0001 → Créer bon de commande

**Table : bons_commande**

| Champ | Valeur |
|-------|--------|
| id | 1 |
| numero_bc | BC/2026/0001 |
| date_bc | 2026-01-23 |
| devis_id | 1 |
| client_id | 1 |
| commercial_id | 2 |
| statut | Confirmé |
| montant_ht | 9500000 |
| montant_tva | 1710000 |
| montant_cac | 85500 |
| montant_ttc | 11295500 |
| acompte_requis | 4518200 (40%) |
| conditions_paiement | 40% à la commande, 40% livraison, 20% fin formation |
| date_livraison_prevue | 2026-03-10 |
| fichier_pdf | bc_BC_2026_0001.pdf |
| signe_client | OUI |
| date_signature | 2026-01-23 |
| date_creation | 2026-01-23 09:00:00 |

### Étape 7 : Création facture d'acompte (40%)

**Navigation :** Ventes → Factures → Créer facture d'acompte

**Table : factures_clients**

| Champ | Valeur |
|-------|--------|
| id | 1 |
| numero_facture | FAC/2026/0001 |
| type_facture | Acompte |
| date_facture | 2026-01-23 |
| date_echeance | 2026-01-30 |
| client_id | 1 |
| bon_commande_id | 1 |
| devis_id | 1 |
| commercial_id | 2 |
| statut | Validée |
| montant_ht | 3800000 |
| montant_tva | 684000 |
| montant_cac | 34200 |
| montant_ttc | 4518200 |
| montant_paye | 0 |
| solde_restant | 4518200 |
| pourcentage_reglement | 40 |
| exercice_id | 1 |
| periode_id | 1 |
| journal_id | 1 (VTE) |
| piece_comptable_id | 1 |
| fichier_pdf | facture_FAC_2026_0001.pdf |
| date_validation | 2026-01-23 10:00:00 |
| validee_par | 2 |
| date_creation | 2026-01-23 09:30:00 |

**Table : lignes_factures_clients**

| id | facture_id | numero_ligne | produit_id | designation | quantite | prix_unitaire | remise_pct | montant_ht | tva_id | montant_tva | compte_comptable |
|----|------------|--------------|------------|-------------|----------|---------------|------------|------------|--------|-------------|------------------|
| 1 | 1 | 1 | NULL | Acompte 40% - Développement application pharmacie | 1 | 3800000 | 0 | 3800000 | 1 | 684000 | 419100 |

### Écritures comptables - Facture d'acompte

**Table : ecritures_comptables**

| Champ | Valeur |
|-------|--------|
| id | 1 |
| numero_piece | FAC/2026/0001 |
| journal_id | 1 (VTE) |
| date_ecriture | 2026-01-23 |
| libelle_ecriture | Facture acompte 40% CONGO PHARMA - Appli pharmacie |
| type_ecriture | Vente |
| origine_ecriture | Facture client |
| document_source_id | 1 |
| montant_total_debit | 4518200 |
| montant_total_credit | 4518200 |
| statut | Validée |

**Table : lignes_ecritures_comptables**

| id | ecriture_id | ligne | compte | libelle | debit | credit | tiers_id |
|----|-------------|-------|--------|---------|-------|--------|----------|
| 1 | 1 | 1 | 411001 | Client CONGO PHARMA SARL | 4518200 | 0 | 1 |
| 2 | 1 | 2 | 419100 | Clients - Avances et acomptes reçus | 0 | 3800000 | 1 |
| 3 | 1 | 3 | 443100 | État, TVA facturée | 0 | 684000 | NULL |
| 4 | 1 | 4 | 443900 | État, CAC à payer | 0 | 34200 | NULL |

### Étape 8 : Réception du paiement acompte

**Navigation :** Ventes → Factures → FAC/2026/0001 → Enregistrer paiement

**Table : reglements_clients**

| Champ | Valeur |
|-------|--------|
| id | 1 |
| numero_reglement | REG-CLI/2026/0001 |
| date_reglement | 2026-01-25 |
| client_id | 1 |
| montant | 4518200 |
| mode_reglement | Virement bancaire |
| banque_id | 1 (BCI) |
| reference | VIR-PHARMA-20260125 |
| statut | Encaissé |
| piece_comptable_id | 2 |
| date_encaissement | 2026-01-25 |
| rapproche | OUI |
| date_creation | 2026-01-25 14:30:00 |

**Table : affectations_reglements**

| id | reglement_id | facture_id | montant_affecte | date_affectation |
|----|--------------|------------|-----------------|------------------|
| 1 | 1 | 1 | 4518200 | 2026-01-25 14:30:00 |

### Écritures comptables - Encaissement acompte

**Table : ecritures_comptables**

| Champ | Valeur |
|-------|--------|
| id | 2 |
| numero_piece | REG-CLI/2026/0001 |
| journal_id | 3 (BQ-BCI) |
| date_ecriture | 2026-01-25 |
| libelle_ecriture | Encaissement virement CONGO PHARMA - Acompte FAC/2026/0001 |
| type_ecriture | Encaissement |
| origine_ecriture | Règlement client |
| document_source_id | 1 |
| montant_total_debit | 4518200 |
| montant_total_credit | 4518200 |
| statut | Validée |

**Table : lignes_ecritures_comptables**

| id | ecriture_id | ligne | compte | libelle | debit | credit | tiers_id |
|----|-------------|-------|--------|---------|-------|--------|----------|
| 5 | 2 | 1 | 521100 | Banques BCI - Compte courant | 4518200 | 0 | NULL |
| 6 | 2 | 2 | 411001 | Client CONGO PHARMA SARL | 0 | 4518200 | 1 |

### Étape 9 : Livraison application (40%)

**Date :** 08 Mars 2026 (après 45 jours de développement)

**Table : livraisons**

| Champ | Valeur |
|-------|--------|
| id | 1 |
| numero_livraison | LIV/2026/0001 |
| date_livraison | 2026-03-08 |
| bon_commande_id | 1 |
| client_id | 1 |
| type_livraison | Service - Livraison application |
| statut | Livrée |
| notes | Application déployée en production, tests d'acceptance OK, formation planifiée 10-12 mars |
| livree_par | 5 (Tech Lead) |
| receptionnee_par | Dr. MAKAYA |
| date_creation | 2026-03-08 16:00:00 |

**Table : factures_clients** (Facture de situation 40%)

| Champ | Valeur |
|-------|--------|
| id | 2 |
| numero_facture | FAC/2026/0015 |
| type_facture | Situation |
| date_facture | 2026-03-08 |
| date_echeance | 2026-03-15 |
| client_id | 1 |
| bon_commande_id | 1 |
| livraison_id | 1 |
| commercial_id | 2 |
| statut | Validée |
| montant_ht | 3800000 |
| montant_tva | 684000 |
| montant_cac | 34200 |
| montant_ttc | 4518200 |
| montant_paye | 0 |
| solde_restant | 4518200 |
| pourcentage_reglement | 40 |
| date_validation | 2026-03-08 17:00:00 |

### Écritures comptables - Facture situation 40%

**Table : ecritures_comptables**

| Champ | Valeur |
|-------|--------|
| id | 15 |
| numero_piece | FAC/2026/0015 |
| journal_id | 1 (VTE) |
| date_ecriture | 2026-03-08 |
| libelle_ecriture | Facture situation 40% CONGO PHARMA - Livraison application |
| montant_total_debit | 4518200 |
| montant_total_credit | 4518200 |
| statut | Validée |

**Table : lignes_ecritures_comptables**

| id | ecriture_id | ligne | compte | libelle | debit | credit |
|----|-------------|-------|--------|---------|-------|--------|
| 45 | 15 | 1 | 411001 | Client CONGO PHARMA SARL | 4518200 | 0 |
| 46 | 15 | 2 | 419100 | Reprise acompte précédent | 3800000 | 0 |
| 47 | 15 | 3 | 706000 | Prestations de services IT | 0 | 7600000 |
| 48 | 15 | 4 | 443100 | État, TVA facturée | 0 | 1368000 |
| 49 | 15 | 5 | 443900 | État, CAC à payer | 0 | 68400 |

### Étape 10 : Facture finale (20% restant)

**Date :** 15 Mars 2026 (après formation)

**Table : factures_clients**

| Champ | Valeur |
|-------|--------|
| id | 3 |
| numero_facture | FAC/2026/0022 |
| type_facture | Solde |
| date_facture | 2026-03-15 |
| date_echeance | 2026-03-22 |
| client_id | 1 |
| bon_commande_id | 1 |
| statut | Validée |
| montant_ht | 1900000 |
| montant_tva | 342000 |
| montant_cac | 17100 |
| montant_ttc | 2259100 |
| montant_paye | 2259100 |
| solde_restant | 0 |
| pourcentage_reglement | 20 |
| date_validation | 2026-03-15 10:00:00 |

### Écritures comptables - Facture solde 20%

**Table : lignes_ecritures_comptables**

| id | ecriture_id | ligne | compte | libelle | debit | credit |
|----|-------------|-------|--------|---------|-------|--------|
| 66 | 22 | 1 | 411001 | Client CONGO PHARMA SARL | 2259100 | 0 |
| 67 | 22 | 2 | 706000 | Prestations de services IT | 0 | 1900000 |
| 68 | 22 | 3 | 443100 | État, TVA facturée | 0 | 342000 |
| 69 | 22 | 4 | 443900 | État, CAC à payer | 0 | 17100 |

---

## 🎬 SCÉNARIO 2 : VENTE DE MATÉRIEL INFORMATIQUE

### Contexte
**Client :** Ministère de l'Éducation Nationale  
**Date :** 20 Janvier 2026  
**Commercial :** Michel OKANDZE  
**Besoin :** Équipement informatique pour 3 établissements scolaires

### Étape 1 : Création du client (déjà existant)

**Table : clients**

| id | code_client | nom_commercial | type_client | nif | commercial_id |
|----|-------------|----------------|-------------|-----|---------------|
| 2 | CLI-2025-0089 | Ministère de l'Éducation Nationale | Administration | M052600111111A | 1 |

### Étape 2 : Réception appel d'offres

**Table : opportunites**

| Champ | Valeur |
|-------|--------|
| id | 1 |
| numero_opportunite | OPP/2026/0001 |
| titre | Fourniture équipements informatiques lycées |
| client_id | 2 |
| commercial_id | 1 |
| type_vente | Appel d'offres |
| montant_estime | 45000000 |
| probabilite | 70 |
| etape | Proposition |
| date_cloture_prevue | 2026-02-15 |
| statut | En cours |
| source | Appel d'offres public |
| date_creation | 2026-01-20 10:00:00 |

### Étape 3 : Préparation devis (proforma)

**Table : devis**

| id | numero_devis | date_devis | client_id | montant_ht | montant_ttc | statut |
|----|--------------|------------|-----------|------------|-------------|--------|
| 2 | DEV/2026/0002 | 2026-01-25 | 2 | 38135593 | 45000000 | Envoyé |

**Table : lignes_devis**

| id | devis_id | ligne | designation | quantite | prix_unitaire | montant_ht | compte |
|----|----------|-------|-------------|----------|---------------|------------|--------|
| 5 | 2 | 1 | Ordinateur portable HP ProBook 450 G10 (i5, 8GB RAM, 512GB SSD) | 50 | 450000 | 22500000 | 701100 |
| 6 | 2 | 2 | Ordinateur desktop Dell OptiPlex 7010 (i5, 16GB RAM, 1TB HDD) | 15 | 550000 | 8250000 | 701100 |
| 7 | 2 | 3 | Imprimante multifonction HP LaserJet Pro MFP M428 | 10 | 380000 | 3800000 | 701100 |
| 8 | 2 | 4 | Vidéoprojecteur Epson EB-X06 | 6 | 320000 | 1920000 | 701100 |
| 9 | 2 | 5 | Switch réseau 24 ports Gigabit | 6 | 180000 | 1080000 | 701100 |
| 10 | 2 | 6 | Câblage réseau et installation | 1 | 585593 | 585593 | 706000 |

**Total HT :** 38 135 593 FCFA  
**TVA 18% :** 6 864 407 FCFA  
**CAC 5% :** (6 864 407 × 5%) = 343 220 FCFA (arrondi)  
**Total TTC :** 45 000 000 FCFA

### Étape 4 : Attribution marché

**Table : opportunites** (mise à jour)

| Champ | Valeur |
|-------|--------|
| etape | Gagnée |
| statut | Gagné |
| date_cloture_reelle | 2026-02-10 |
| montant_final | 45000000 |

### Étape 5 : Bon de commande officiel

**Table : bons_commande**

| Champ | Valeur |
|-------|--------|
| id | 2 |
| numero_bc | BC/2026/0002 |
| date_bc | 2026-02-12 |
| client_id | 2 |
| reference_client | BC-MINEDU-2026-045 |
| montant_ttc | 45000000 |
| delai_livraison | 21 jours |
| statut | Confirmé |

### Étape 6 : Approvisionnement (achat fournisseur)

**Table : commandes_fournisseurs**

| id | numero_commande | date_commande | fournisseur_id | montant_ht | montant_ttc |
|----|-----------------|---------------|----------------|------------|-------------|
| 1 | CACH/2026/0001 | 2026-02-13 | 5 (CFAO TECHNOLOGIES) | 28000000 | 33040000 |

**Table : receptions_achats**

| id | numero_reception | date_reception | commande_id | statut | controle |
|----|------------------|----------------|-------------|--------|----------|
| 1 | REC/2026/0001 | 2026-02-28 | 1 | Conforme | OK |

### Étape 7 : Bon de livraison client

**Table : bons_livraison**

| Champ | Valeur |
|-------|--------|
| id | 1 |
| numero_bl | BL/2026/0001 |
| date_bl | 2026-03-05 |
| bon_commande_id | 2 |
| client_id | 2 |
| adresse_livraison | Lycée Chaminade, Brazzaville |
| statut | Livrée |
| signe_client | OUI |
| nom_receptionnaire | M. Pierre LOUKABOU (Proviseur) |
| date_reception | 2026-03-05 |

**Table : lignes_bons_livraison**

| id | bl_id | ligne | produit_id | designation | quantite_commandee | quantite_livree |
|----|-------|-------|------------|-------------|-------------------|-----------------|
| 1 | 1 | 1 | 1 | HP ProBook 450 G10 | 50 | 50 |
| 2 | 1 | 2 | 2 | Dell OptiPlex 7010 | 15 | 15 |
| 3 | 1 | 3 | 3 | HP LaserJet Pro MFP M428 | 10 | 10 |
| 4 | 1 | 4 | 4 | Epson EB-X06 | 6 | 6 |
| 5 | 1 | 5 | 5 | Switch 24 ports | 6 | 6 |

### Étape 8 : Facturation

**Table : factures_clients**

| Champ | Valeur |
|-------|--------|
| id | 4 |
| numero_facture | FAC/2026/0032 |
| type_facture | Vente |
| date_facture | 2026-03-05 |
| date_echeance | 2026-04-04 (30 jours) |
| client_id | 2 |
| bon_livraison_id | 1 |
| bon_commande_id | 2 |
| montant_ht | 38135593 |
| montant_tva | 6864407 |
| montant_cac | 343220 |
| montant_ttc | 45000000 |
| statut | Validée |

### Écritures comptables - Facture vente matériel

**Table : ecritures_comptables**

| Champ | Valeur |
|-------|--------|
| id | 32 |
| numero_piece | FAC/2026/0032 |
| journal_id | 1 (VTE) |
| date_ecriture | 2026-03-05 |
| libelle_ecriture | Vente matériel informatique - Ministère Éducation |
| montant_total_debit | 45000000 |
| montant_total_credit | 45000000 |
| statut | Validée |

**Table : lignes_ecritures_comptables**

| id | ecriture_id | ligne | compte | libelle | debit | credit |
|----|-------------|-------|--------|---------|-------|--------|
| 96 | 32 | 1 | 411002 | Client Ministère Éducation | 45000000 | 0 |
| 97 | 32 | 2 | 701100 | Ventes de marchandises | 0 | 37550000 |
| 98 | 32 | 3 | 706000 | Prestations de services (installation) | 0 | 585593 |
| 99 | 32 | 4 | 443100 | État, TVA facturée | 0 | 6864407 |
| 100 | 32 | 5 | 443900 | État, CAC à payer | 0 | 343220 |

### Constatation du coût d'achat

**Table : lignes_ecritures_comptables**

| id | ecriture_id | ligne | compte | libelle | debit | credit |
|----|-------------|-------|--------|---------|-------|--------|
| 101 | 32 | 6 | 601100 | Achats de marchandises | 28000000 | 0 |
| 102 | 32 | 7 | 311000 | Marchandises en stock | 0 | 28000000 |

---

## 🎬 SCÉNARIO 3 : ABONNEMENT SAAS MENSUEL

### Contexte
**Client :** CABINET COMPTABLE FIDECO  
**Date :** 10 Février 2026  
**Commercial :** Sarah BANZOUZI  
**Produit :** Logiciel comptabilité en ligne (abonnement annuel)

### Étape 1 : Création du client

**Table : clients**

| id | code_client | nom_commercial | email | telephone | commercial_id |
|----|-------------|----------------|-------|-----------|---------------|
| 3 | CLI-2026-0012 | CABINET FIDECO | contact@fideco.cg | +242 06 789 45 12 | 2 |

### Étape 2 : Création du contrat d'abonnement

**Table : contrats_abonnements**

| Champ | Valeur |
|-------|--------|
| id | 1 |
| numero_contrat | ABO/2026/0001 |
| client_id | 3 |
| produit_abonnement_id | 1 |
| libelle | Abonnement logiciel comptabilité ASNEC-COMPTA PRO |
| type_abonnement | Annuel |
| date_debut | 2026-03-01 |
| date_fin | 2027-02-28 |
| duree_mois | 12 |
| montant_mensuel_ht | 85000 |
| montant_total_ht | 1020000 |
| mode_facturation | Mensuel |
| jour_facturation | 1 |
| statut | Actif |
| renouvellement_auto | OUI |
| date_signature | 2026-02-10 |

**Table : produits_abonnements**

| id | code_produit | nom_produit | type | tarif_mensuel_ht | compte_produit |
|----|--------------|-------------|------|------------------|----------------|
| 1 | SAAS-COMPTA-PRO | ASNEC-COMPTA PRO | SaaS | 85000 | 706100 |

### Étape 3 : Facturation mensuelle automatique (mars 2026)

**Table : factures_clients**

| Champ | Valeur |
|-------|--------|
| id | 5 |
| numero_facture | FAC/2026/0041 |
| type_facture | Abonnement |
| date_facture | 2026-03-01 |
| date_echeance | 2026-03-08 |
| client_id | 3 |
| contrat_abonnement_id | 1 |
| periode_abonnement | Mars 2026 |
| montant_ht | 85000 |
| montant_tva | 15300 |
| montant_cac | 765 |
| montant_ttc | 101065 |
| statut | Validée |
| mode_envoi | Email automatique |

**Table : lignes_factures_clients**

| id | facture_id | ligne | designation | quantite | prix_unitaire | montant_ht | compte |
|----|------------|-------|-------------|----------|---------------|------------|--------|
| 15 | 5 | 1 | Abonnement ASNEC-COMPTA PRO - Mars 2026 | 1 | 85000 | 85000 | 706100 |

### Écritures comptables - Facturation abonnement

**Table : ecritures_comptables**

| id | numero_piece | journal_id | date_ecriture | libelle_ecriture | montant_total_debit | montant_total_credit | statut |
|----|--------------|------------|---------------|------------------|---------------------|---------------------|--------|
| 41 | FAC/2026/0041 | 1 | 2026-03-01 | Abonnement SaaS Mars 2026 - FIDECO | 101065 | 101065 | Validée |

**Table : lignes_ecritures_comptables**

| id | ecriture_id | ligne | compte | libelle | debit | credit |
|----|-------------|-------|--------|---------|-------|--------|
| 123 | 41 | 1 | 411003 | Client FIDECO | 101065 | 0 |
| 124 | 41 | 2 | 706100 | Prestations de services SaaS | 0 | 85000 |
| 125 | 41 | 3 | 443100 | État, TVA facturée | 0 | 15300 |
| 126 | 41 | 4 | 443900 | État, CAC à payer | 0 | 765 |

### Étape 4 : Paiement par prélèvement automatique

**Table : prelevements_automatiques**

| id | client_id | contrat_id | date_prelevement | montant | statut | reference_bancaire |
|----|-----------|------------|------------------|---------|--------|--------------------|
| 1 | 3 | 1 | 2026-03-05 | 101065 | Accepté | PRLV-20260305-001 |

**Table : reglements_clients**

| id | numero_reglement | date_reglement | client_id | facture_id | montant | mode_reglement |
|----|------------------|----------------|-----------|------------|---------|----------------|
| 5 | REG-CLI/2026/0018 | 2026-03-05 | 3 | 5 | 101065 | Prélèvement |

---

## 🎬 SCÉNARIO 4 : VENTE MIXTE (FOURNITURES + ALIMENTAIRE)

### Contexte
**Client :** HOTEL ROYAL PALACE  
**Date :** 18 Février 2026  
**Commercial :** Patrick MABIALA  
**Besoin :** Fournitures bureau + produits alimentaires petit-déjeuner

### Étape 1 : Devis express

**Table : devis**

| id | numero_devis | date_devis | client_id | montant_ht | montant_ttc | validite_jours |
|----|--------------|------------|-----------|------------|-------------|----------------|
| 3 | DEV/2026/0008 | 2026-02-18 | 4 | 1840000 | 2171080 | 15 |

**Table : lignes_devis**

| id | devis_id | ligne | produit_id | designation | quantite | prix_unitaire | montant_ht | categorie | compte |
|----|----------|-------|------------|-------------|----------|---------------|------------|-----------|--------|
| 11 | 3 | 1 | 45 | Ramettes papier A4 (carton de 5) | 20 | 15000 | 300000 | Fournitures | 701200 |
| 12 | 3 | 2 | 46 | Stylos BIC (boîte de 50) | 10 | 8000 | 80000 | Fournitures | 701200 |
| 13 | 3 | 3 | 47 | Cartouches HP 302 couleur | 12 | 35000 | 420000 | Fournitures | 701200 |
| 14 | 3 | 4 | 85 | Lait liquide UHT 1L (carton de 12) | 30 | 12000 | 360000 | Alimentaire | 701300 |
| 15 | 3 | 5 | 86 | Confiture fraise Bonne Maman 370g (carton de 12) | 15 | 28000 | 420000 | Alimentaire | 701300 |
| 16 | 3 | 6 | 87 | Café Nescafé soluble 200g | 8 | 16000 | 128000 | Alimentaire | 701300 |
| 17 | 3 | 7 | 88 | Thé Lipton Yellow Label (boîte 100 sachets) | 6 | 22000 | 132000 | Alimentaire | 701300 |

**Total HT :** 1 840 000 FCFA  
**TVA 18% :** 331 200 FCFA  
**CAC 5% :** 16 560 FCFA (arrondi)  
**Total TTC :** 2 187 760 FCFA

### Étape 2 : Validation et transformation

**Table : bons_commande**

| id | numero_bc | date_bc | client_id | montant_ttc | statut |
|----|-----------|---------|-----------|-------------|--------|
| 3 | BC/2026/0008 | 2026-02-19 | 4 | 2187760 | Confirmé |

### Étape 3 : Préparation et livraison

**Table : bons_preparation**

| id | numero_bp | date_preparation | bc_id | prepare_par | statut |
|----|-----------|------------------|-------|-------------|--------|
| 1 | BP/2026/0001 | 2026-02-20 | 3 | Magasinier | Préparé |

**Table : bons_livraison**

| id | numero_bl | date_bl | client_id | statut | livreur | vehicule |
|----|-----------|---------|-----------|--------|---------|----------|
| 2 | BL/2026/0005 | 2026-02-21 | 4 | Livrée | Chauffeur Jean | Camionnette Toyota |

### Étape 4 : Facturation

**Table : factures_clients**

| id | numero_facture | date_facture | client_id | bl_id | montant_ht | montant_ttc | statut |
|----|----------------|--------------|-----------|-------|------------|-------------|--------|
| 6 | FAC/2026/0052 | 2026-02-21 | 4 | 2 | 1840000 | 2171080 | Validée |

### Écritures comptables - Vente mixte

**Table : ecritures_comptables**

| id | numero_piece | journal_id | date_ecriture | libelle_ecriture |
|----|--------------|------------|---------------|------------------|
| 52 | FAC/2026/0052 | 1 | 2026-02-21 | Vente fournitures + alimentaire HOTEL ROYAL |

**Table : lignes_ecritures_comptables**

| id | ecriture_id | ligne | compte | libelle | debit | credit |
|----|-------------|-------|--------|---------|-------|--------|
| 156 | 52 | 1 | 411004 | Client HOTEL ROYAL PALACE | 2171080 | 0 |
| 157 | 52 | 2 | 701200 | Ventes fournitures bureau | 0 | 800000 |
| 158 | 52 | 3 | 701300 | Ventes produits alimentaires | 0 | 1040000 |
| 159 | 52 | 4 | 443100 | État, TVA facturée | 0 | 331200 |
| 160 | 52 | 5 | 443900 | État, CAC à payer | 0 | 16560 |

### Constatation coût des ventes

**Table : lignes_ecritures_comptables**

| id | ecriture_id | ligne | compte | libelle | debit | credit |
|----|-------------|-------|--------|---------|-------|--------|
| 161 | 52 | 6 | 601200 | Achats fournitures bureau | 620000 | 0 |
| 162 | 52 | 7 | 601300 | Achats marchandises alimentaires | 780000 | 0 |
| 163 | 52 | 8 | 312000 | Stock fournitures | 0 | 620000 |
| 164 | 52 | 9 | 313000 | Stock produits alimentaires | 0 | 780000 |

---

## 🎬 SCÉNARIO 5 : VENTE INTERNET (ABONNEMENT FIBRE)

### Contexte
**Client :** CABINET JURIDIQUE NZAOU & ASSOCIES  
**Date :** 25 Février 2026  
**Commercial :** Sarah BANZOUZI  
**Produit :** Connexion fibre optique 100 Mbps

### Étape 1 : Visite technique

**Table : visites_techniques**

| id | numero_visite | date_visite | client_potentiel | adresse | technicien_id | statut | resultat |
|----|---------------|-------------|------------------|---------|---------------|--------|----------|
| 1 | VT/2026/0001 | 2026-02-26 | CABINET NZAOU | 12 Rue Félix Éboué | 8 | Effectuée | Éligible fibre |

### Étape 2 : Devis installation + abonnement

**Table : devis**

| id | numero_devis | date_devis | montant_ht | montant_ttc | type_devis |
|----|--------------|------------|------------|-------------|------------|
| 4 | DEV/2026/0012 | 2026-02-27 | 750000 | 885750 | Installation + Abonnement |

**Table : lignes_devis**

| id | devis_id | ligne | designation | quantite | prix_unitaire | montant_ht | type | compte |
|----|----------|-------|-------------|----------|---------------|------------|------|--------|
| 18 | 4 | 1 | Installation fibre optique (frais uniques) | 1 | 250000 | 250000 | Installation | 706200 |
| 19 | 4 | 2 | Routeur professionnel Cisco | 1 | 180000 | 180000 | Matériel | 701100 |
| 20 | 4 | 3 | Abonnement fibre 100 Mbps - 1 mois | 1 | 120000 | 120000 | Abonnement | 706300 |
| 21 | 4 | 4 | Abonnement fibre 100 Mbps - 11 mois (prépayé -10%) | 11 | 108000 | 1188000 | Abonnement | 706300 |

**Remise abonnement annuel :** -10%  
**Total HT :** 750 000 FCFA  
**TVA 18% :** 135 000 FCFA  
**CAC 5% :** 6 750 FCFA  
**Total TTC :** 891 750 FCFA

### Étape 3 : Contrat abonnement internet

**Table : contrats_internet**

| Champ | Valeur |
|-------|--------|
| id | 1 |
| numero_contrat | INT/2026/0001 |
| client_id | 5 |
| date_activation | 2026-03-05 |
| date_fin_engagement | 2027-03-04 |
| debit_down | 100 |
| debit_up | 50 |
| ip_fixe | OUI |
| adresse_ip | 41.243.15.78 |
| tarif_mensuel_ht | 120000 |
| frais_installation | 250000 |
| materiel_inclus | Routeur Cisco RV340 |
| statut | Actif |

### Étape 4 : Installation et facturation

**Table : interventions_techniques**

| id | numero_intervention | date_intervention | type | contrat_id | technicien_id | duree_heures | statut |
|----|---------------------|-------------------|------|------------|---------------|--------------|--------|
| 1 | INT-TECH/2026/0001 | 2026-03-05 | Installation fibre | 1 | 8 | 4 | Terminée |

**Table : factures_clients**

| id | numero_facture | date_facture | client_id | contrat_internet_id | montant_ht | montant_ttc |
|----|----------------|--------------|-----------|---------------------|------------|-------------|
| 7 | FAC/2026/0065 | 2026-03-05 | 5 | 1 | 750000 | 885750 |

### Écritures comptables - Installation internet

**Table : ecritures_comptables**

| id | numero_piece | journal_id | date_ecriture | libelle_ecriture |
|----|--------------|------------|---------------|------------------|
| 65 | FAC/2026/0065 | 1 | 2026-03-05 | Installation fibre + abonnement annuel Cabinet NZAOU |

**Table : lignes_ecritures_comptables**

| id | ecriture_id | ligne | compte | libelle | debit | credit |
|----|-------------|-------|--------|---------|-------|--------|
| 195 | 65 | 1 | 411005 | Client CABINET NZAOU | 885750 | 0 |
| 196 | 65 | 2 | 706200 | Installation fibre optique | 0 | 250000 |
| 197 | 65 | 3 | 701100 | Vente routeur | 0 | 180000 |
| 198 | 65 | 4 | 706300 | Abonnements internet | 0 | 1200000 |
| 199 | 65 | 5 | 709000 | Rabais accordés | 120000 | 0 |
| 200 | 65 | 6 | 443100 | État, TVA facturée | 0 | 135000 |
| 201 | 65 | 7 | 443900 | État, CAC à payer | 0 | 6750 |

### Constatation produit constaté d'avance (11 mois prépayés)

**Table : lignes_ecritures_comptables**

| id | ecriture_id | ligne | compte | libelle | debit | credit |
|----|-------------|-------|--------|---------|-------|--------|
| 202 | 65 | 8 | 706300 | Abonnements internet (à étaler) | 1080000 | 0 |
| 203 | 65 | 9 | 487100 | Produits constatés d'avance | 0 | 1080000 |

---

## 🎬 SCÉNARIO 6 : VENTE MATÉRIAUX DE CONSTRUCTION

### Contexte
**Client :** Entreprise BTP CONGO CONSTRUCTION  
**Date :** 10 Mars 2026  
**Commercial :** Patrick MABIALA  
**Besoin :** Matériaux pour chantier

### Étape 1 : Devis rapide (vente comptoir)

**Table : devis**

| id | numero_devis | date_devis | client_id | montant_ht | montant_ttc | type_devis |
|----|--------------|------------|-----------|------------|-------------|------------|
| 5 | DEV/2026/0018 | 2026-03-10 | 6 | 3850000 | 4543500 | Vente comptoir |

**Table : lignes_devis**

| id | devis_id | ligne | produit_id | designation | quantite | unite | prix_unitaire | montant_ht | compte |
|----|----------|-------|------------|-------------|----------|-------|---------------|------------|--------|
| 22 | 5 | 1 | 120 | Ciment CILU 50kg | 100 | Sacs | 12000 | 1200000 | 701400 |
| 23 | 5 | 2 | 121 | Fer à béton ø12mm (6m) | 80 | Barres | 8500 | 680000 | 701400 |
| 24 | 5 | 3 | 122 | Tuyaux PVC ø110mm (6m) | 50 | Tubes | 15000 | 750000 | 701400 |
| 25 | 5 | 4 | 123 | Gravier 5/15 | 10 | m³ | 45000 | 450000 | 701400 |
| 26 | 5 | 5 | 124 | Sable de rivière | 15 | m³ | 38000 | 570000 | 701400 |
| 27 | 5 | 6 | 125 | Brouettes métalliques | 8 | Unités | 25000 | 200000 | 701400 |

**Total HT :** 3 850 000 FCFA  
**TVA 18% :** 693 000 FCFA  
**CAC 5% :** 34 650 FCFA  
**Total TTC :** 4 577 650 FCFA

### Étape 2 : Validation immédiate et facturation

**Table : factures_clients**

| id | numero_facture | date_facture | date_echeance | client_id | montant_ht | montant_ttc | mode_vente |
|----|----------------|--------------|---------------|-----------|------------|-------------|------------|
| 8 | FAC/2026/0078 | 2026-03-10 | 2026-03-10 | 6 | 3850000 | 4543500 | Comptoir |

### Étape 3 : Paiement immédiat (espèces + mobile money)

**Table : reglements_clients**

| id | numero_reglement | date_reglement | client_id | facture_id | montant | mode_reglement | reference |
|----|------------------|----------------|-----------|------------|---------|----------------|-----------|
| 8 | REG-CLI/2026/0032 | 2026-03-10 | 6 | 8 | 2000000 | Espèces | CAISSE-001 |
| 9 | REG-CLI/2026/0033 | 2026-03-10 | 6 | 8 | 2543500 | Airtel Money | TXN-AM-2026031045678 |

### Écritures comptables - Vente matériaux

**Table : ecritures_comptables**

| id | numero_piece | journal_id | date_ecriture | libelle_ecriture |
|----|--------------|------------|---------------|------------------|
| 78 | FAC/2026/0078 | 1 | 2026-03-10 | Vente matériaux construction BTP CONGO CONSTRUCTION |

**Table : lignes_ecritures_comptables**

| id | ecriture_id | ligne | compte | libelle | debit | credit |
|----|-------------|-------|--------|---------|-------|--------|
| 234 | 78 | 1 | 411006 | Client CONGO CONSTRUCTION | 4543500 | 0 |
| 235 | 78 | 2 | 701400 | Ventes matériaux construction | 0 | 3850000 |
| 236 | 78 | 3 | 443100 | État, TVA facturée | 0 | 693000 |
| 237 | 78 | 4 | 443900 | État, CAC à payer | 0 | 34650 |

### Écritures encaissements

**Table : ecritures_comptables (espèces)**

| id | numero_piece | journal_id | date_ecriture | libelle_ecriture |
|----|--------------|------------|---------------|------------------|
| 79 | REG-CLI/2026/0032 | 4 | 2026-03-10 | Encaissement espèces FAC/2026/0078 |

**Table : lignes_ecritures_comptables**

| id | ecriture_id | ligne | compte | libelle | debit | credit |
|----|-------------|-------|--------|---------|-------|--------|
| 238 | 79 | 1 | 571000 | Caisse principale | 2000000 | 0 |
| 239 | 79 | 2 | 411006 | Client CONGO CONSTRUCTION | 0 | 2000000 |

**Table : ecritures_comptables (Airtel Money)**

| id | numero_piece | journal_id | date_ecriture | libelle_ecriture |
|----|--------------|------------|---------------|------------------|
| 80 | REG-CLI/2026/0033 | 3 | 2026-03-10 | Encaissement Airtel Money FAC/2026/0078 |

**Table : lignes_ecritures_comptables**

| id | ecriture_id | ligne | compte | libelle | debit | credit |
|----|-------------|-------|--------|---------|-------|--------|
| 240 | 80 | 1 | 521300 | Compte Airtel Money | 2543500 | 0 |
| 241 | 80 | 2 | 411006 | Client CONGO CONSTRUCTION | 0 | 2543500 |

---

## 📊 TABLEAUX RÉCAPITULATIFS

### Résumé des ventes par type

| Type de vente | Nombre | Montant HT | TVA | CAC | Montant TTC |
|---------------|--------|------------|-----|-----|-------------|
| Services IT | 1 | 9 500 000 | 1 710 000 | 85 500 | 11 295 500 |
| Matériel informatique | 1 | 38 135 593 | 6 864 407 | 343 220 | 45 000 000 |
| Abonnement SaaS | 1 | 85 000 | 15 300 | 765 | 101 065 |
| Fournitures mixtes | 1 | 1 840 000 | 331 200 | 16 560 | 2 171 080 |
| Internet fibre | 1 | 750 000 | 135 000 | 6 750 | 885 750 |
| Matériaux construction | 1 | 3 850 000 | 693 000 | 34 650 | 4 543 500 |
| **TOTAL** | **6** | **54 160 593** | **9 748 907** | **487 445** | **63 996 895** |

### Répartition du chiffre d'affaires par compte

| Compte | Libellé | Montant HT | % du CA |
|--------|---------|------------|---------|
| 701100 | Ventes marchandises informatiques | 38 315 593 | 70.73% |
| 701200 | Ventes fournitures bureau | 800 000 | 1.48% |
| 701300 | Ventes produits alimentaires | 1 040 000 | 1.92% |
| 701400 | Ventes matériaux construction | 3 850 000 | 7.11% |
| 706000 | Prestations services IT | 8 285 593 | 15.30% |
| 706100 | Services SaaS | 85 000 | 0.16% |
| 706200 | Installation fibre | 250 000 | 0.46% |
| 706300 | Abonnements internet | 1 200 000 | 2.22% |
| 419100 | Avances clients (reprise) | -3 800 000 | -7.02% |
| 709000 | Rabais accordés | 120 000 | 0.22% |
| **TOTAL** | | **54 160 593** | **100%** |

### État des créances clients

| Client | Facture | Montant TTC | Payé | Reste à payer | Échéance |
|--------|---------|-------------|------|---------------|----------|
| CONGO PHARMA | FAC/2026/0001 | 4 518 200 | 4 518 200 | 0 | Soldée |
| CONGO PHARMA | FAC/2026/0015 | 4 518 200 | 4 518 200 | 0 | Soldée |
| CONGO PHARMA | FAC/2026/0022 | 2 259 100 | 2 259 100 | 0 | Soldée |
| Ministère Éducation | FAC/2026/0032 | 45 000 000 | 0 | 45 000 000 | 04/04/2026 |
| FIDECO | FAC/2026/0041 | 101 065 | 101 065 | 0 | Soldée |
| HOTEL ROYAL | FAC/2026/0052 | 2 171 080 | 0 | 2 171 080 | 23/03/2026 |
| CABINET NZAOU | FAC/2026/0065 | 885 750 | 0 | 885 750 | 12/03/2026 |
| CONGO CONSTRUCTION | FAC/2026/0078 | 4 543 500 | 4 543 500 | 0 | Soldée |
| **TOTAL** | | **63 996 895** | **15 939 065** | **48 056 920** | |

### TVA collectée à reverser

| Période | Base HT | TVA 18% | CAC 5% | Total à reverser |
|---------|---------|---------|--------|------------------|
| Janvier 2026 | 3 800 000 | 684 000 | 34 200 | 718 200 |
| Février 2026 | 1 925 000 | 346 500 | 17 325 | 363 825 |
| Mars 2026 | 48 435 593 | 8 718 407 | 435 920 | 9 154 327 |
| **TOTAL** | **54 160 593** | **9 748 907** | **487 445** | **10 236 352** |

---

## 📈 INDICATEURS CLÉS DE PERFORMANCE (KPI)

### Performance commerciale

| Indicateur | Valeur | Période |
|------------|--------|---------|
| Chiffre d'affaires HT | 54 160 593 FCFA | Janv-Mars 2026 |
| Nombre de devis émis | 5 | Janv-Mars 2026 |
| Taux de transformation devis | 100% | Janv-Mars 2026 |
| Panier moyen | 10 660 149 FCFA | Janv-Mars 2026 |
| Délai moyen paiement | 15 jours | Janv-Mars 2026 |
| Créances en retard | 0 FCFA | Au 31/03/2026 |
| Taux encaissement | 75% | Au 31/03/2026 |

### Répartition CA par commercial

| Commercial | Nombre ventes | CA HT | % du CA |
|------------|---------------|-------|---------|
| Michel OKANDZE | 1 | 38 135 593 | 70.43% |
| Sarah BANZOUZI | 3 | 10 335 000 | 19.08% |
| Patrick MABIALA | 2 | 5 690 000 | 10.51% |
| **TOTAL** | **6** | **54 160 593** | **100%** |

---

## ✅ BÉNÉFICES DU MODULE VENTES

### Gains opérationnels
- ✅ Traçabilité complète du cycle de vente
- ✅ Automatisation de la facturation récurrente
- ✅ Génération automatique des écritures comptables
- ✅ Conformité fiscale (TVA, CAC) garantie
- ✅ Gestion multi-produits/services simplifiée
- ✅ Suivi des créances en temps réel

### Gains financiers
- ✅ Réduction délai de facturation : -50%
- ✅ Diminution erreurs de saisie : -95%
- ✅ Amélioration taux de recouvrement : +30%
- ✅ Visibilité trésorerie prévisionnelle
- ✅ Détection clients mauvais payeurs

### Gains commerciaux
- ✅ Taux de transformation devis : 100%
- ✅ Panier moyen en augmentation
- ✅ Historique client complet
- ✅ Statistiques ventes par commercial
- ✅ Identification produits/services rentables

---

**FIN DU SCÉNARIO COMPLET - MODULE VENTES ASNEC-IT SARL**
