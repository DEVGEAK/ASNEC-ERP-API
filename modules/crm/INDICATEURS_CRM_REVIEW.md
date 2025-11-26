# Review des Indicateurs CRM - Module CRM

## 📊 Vue d'ensemble

Ce document présente une review complète des indicateurs disponibles et proposés pour le module CRM, incluant les modes de calcul et les champs utilisés. Cette version révisée se concentre sur les indicateurs à fort impact.

**Date de création** : 2025-01-XX  
**Dernière mise à jour** : 2025-01-XX  
**Version** : 2.0 (Révisée - Indicateurs à fort impact uniquement)

---

## 📋 Table des matières

1. [Indicateurs Leads](#indicateurs-leads)
2. [Indicateurs Opportunités](#indicateurs-opportunités)
3. [Indicateurs Devis](#indicateurs-devis)
4. [Indicateurs Tiers](#indicateurs-tiers)
5. [Indicateurs Concurrents](#indicateurs-concurrents)
6. [Indicateurs Activités CRM](#indicateurs-activités-crm)
7. [Indicateurs Relances](#indicateurs-relances)
8. [Indicateurs Croisés](#indicateurs-croisés)
9. [Filtres Globaux Disponibles](#filtres-globaux-disponibles)
10. [Périodes de Calcul](#périodes-de-calcul)

---

## 🎯 Indicateurs Leads

### 🔍 Filtres Disponibles

Tous les indicateurs de Leads peuvent être filtrés par :
- **Période** : today, week, month, year, last_year, custom (date_debut, date_fin)
- **Par équipe** : `WHERE equipe_id = ?` (via `leads.equipe_id`)
- **Par utilisateur/agent** : Via table pivot `leads_agents` (relation many-to-many avec `Agent`)
- **Par état** : `WHERE etat_lead = ?`
- **Par source** : `WHERE source_leads_id = ?`
- **Par secteur d'activité** : `WHERE secteur_activite_id = ?`

### ✅ Indicateurs Existants (Implémentés)

#### 1. Statistiques Générales
**Endpoint** : `GET /api/v1/crm/leads/statistiques`

| Indicateur | Mode de Calcul | Champs Utilisés |
|------------|----------------|-----------------|
| **Total leads** | `COUNT(*) WHERE created_at BETWEEN date_debut AND date_fin` | `leads.created_at` |
| **Nouveaux** | `COUNT(*) WHERE etat_lead = 'NOUVEAU'` | `leads.etat_lead` |
| **Qualifiés** | `COUNT(*) WHERE etat_lead = 'QUALIFIE'` | `leads.etat_lead` |
| **Propositions** | `COUNT(*) WHERE etat_lead = 'PROPOSITION'` | `leads.etat_lead` |
| **Gagnés** | `COUNT(*) WHERE etat_lead = 'GAGNE'` | `leads.etat_lead` |
| **Perdus** | `COUNT(*) WHERE etat_lead = 'PERDU'` | `leads.etat_lead` |
| **Standby** | `COUNT(*) WHERE etat_lead = 'STANDBY'` | `leads.etat_lead` |

#### 2. Statistiques par État
**Endpoint** : `GET /api/v1/crm/leads/statistiques/par-etat`

| Indicateur | Mode de Calcul | Champs Utilisés |
|------------|----------------|-----------------|
| **Répartition par état** | `GROUP BY etat_lead, COUNT(*)` | `leads.etat_lead` |

#### 3. Statistiques par Source
**Endpoint** : `GET /api/v1/crm/leads/statistiques/par-source`

| Indicateur | Mode de Calcul | Champs Utilisés |
|------------|----------------|-----------------|
| **Répartition par source** | `GROUP BY source_leads_id, COUNT(*)` | `leads.source_leads_id` |

#### 4. Taux de Conversion
**Endpoint** : `GET /api/v1/crm/leads/statistiques/taux-conversion`

| Indicateur | Mode de Calcul | Champs Utilisés |
|------------|----------------|-----------------|
| **Taux de conversion** | `(COUNT(GAGNE) / COUNT(*)) * 100` | `leads.etat_lead` |
| **Taux de perte** | `(COUNT(PERDU) / COUNT(*)) * 100` | `leads.etat_lead` |
| **Taux en cours** | `(COUNT(NON GAGNE ET NON PERDU) / COUNT(*)) * 100` | `leads.etat_lead` |

#### 5. Indicateurs de Qualification
**Endpoint** : `GET /api/v1/crm/leads/statistiques/indicateurs-avances` → `qualification`

| Indicateur | Mode de Calcul | Champs Utilisés |
|------------|----------------|-----------------|
| **Taux de qualification** | `(COUNT(QUALIFIE) / COUNT(*)) * 100` | `leads.etat_lead` |
| **Score moyen** | `AVG(score)` | `leads.score` |
| **Taux fort intérêt** | `(COUNT(interet = 'ELEVE') / COUNT(*)) * 100` | `leads.interet` |
| **Ratio activités** | `AVG((nombre_activite_realise * 100) / nombre_activite_planifie)` | `leads.nombre_activite_realise`, `leads.nombre_activite_planifie` |
| **Temps moyen qualification** | `AVG(DATEDIFF(date_qualifie, created_at))` | `leads.date_qualifie`, `leads.created_at` |

#### 6. Indicateurs de Conversion
**Endpoint** : `GET /api/v1/crm/leads/statistiques/indicateurs-avances` → `conversion`

| Indicateur | Mode de Calcul | Champs Utilisés |
|------------|----------------|-----------------|
| **Taux de conversion** | `(COUNT(GAGNE) / COUNT(*)) * 100` | `leads.etat_lead` |
| **Taux de perte** | `(COUNT(PERDU) / COUNT(*)) * 100` | `leads.etat_lead` |
| **Montant moyen validé** | `AVG(budget_valide) WHERE etat_lead = 'GAGNE'` | `leads.budget_valide`, `leads.etat_lead` |
| **Total propositions** | `SUM(nombre_proposition_effectuee)` | `leads.nombre_proposition_effectuee` |
| **Délai moyen conversion** | `AVG(DATEDIFF(date_gagne, created_at))` | `leads.date_gagne`, `leads.created_at` |

#### 7. Indicateurs de Suivi et Relance
**Endpoint** : `GET /api/v1/crm/leads/statistiques/indicateurs-avances` → `suivi_relance`

| Indicateur | Mode de Calcul | Champs Utilisés |
|------------|----------------|-----------------|
| **Taux relance effectuée** | `(SUM(nombre_relance_realise) / SUM(nombre_relance_planifie)) * 100` | `leads.nombre_relance_realise`, `leads.nombre_relance_planifie` |
| **Taux activité réalisée** | `(SUM(nombre_activite_realise) / SUM(nombre_activite_planifie)) * 100` | `leads.nombre_activite_realise`, `leads.nombre_activite_planifie` |
| **Délai moyen entre interactions** | `AVG(DATEDIFF(NOW(), date_derniere_interaction))` | `leads.date_derniere_interaction` |
| **Leads sans interaction 30j** | `COUNT(*) WHERE DATEDIFF(NOW(), date_derniere_interaction) > 30` | `leads.date_derniere_interaction` |
| **Ratio propositions/relances** | `SUM(nombre_proposition_effectuee) / SUM(nombre_relance_realise)` | `leads.nombre_proposition_effectuee`, `leads.nombre_relance_realise` |

#### 8. Indicateurs de Pipeline
**Endpoint** : `GET /api/v1/crm/leads/statistiques/indicateurs-avances` → `pipeline`

| Indicateur | Mode de Calcul | Champs Utilisés |
|------------|----------------|-----------------|
| **Valeur potentielle pipeline** | `SUM(budget_estimatif) WHERE etat_lead != 'PERDU'` | `leads.budget_estimatif`, `leads.etat_lead` |
| **Valeur réelle pipeline** | `SUM(budget_valide) WHERE etat_lead = 'GAGNE'` | `leads.budget_valide`, `leads.etat_lead` |
| **Durée moyenne pipeline** | `AVG(DATEDIFF(date_gagne OU date_perdu, created_at))` | `leads.date_gagne`, `leads.date_perdu`, `leads.created_at` |

#### 9. Conversion par Source
**Endpoint** : `GET /api/v1/crm/leads/statistiques/indicateurs-avances` → `conversion_par_source`

| Indicateur | Mode de Calcul | Champs Utilisés |
|------------|----------------|-----------------|
| **Taux conversion par source** | `GROUP BY source_leads_id: (COUNT(GAGNE) / COUNT(*)) * 100` | `leads.source_leads_id`, `leads.etat_lead` |

#### 10. Perte par Raison
**Endpoint** : `GET /api/v1/crm/leads/statistiques/indicateurs-avances` → `perte_par_raison`

| Indicateur | Mode de Calcul | Champs Utilisés |
|------------|----------------|-----------------|
| **Répartition pertes par raison** | `GROUP BY raison_perte_id, COUNT(*) WHERE etat_lead = 'PERDU'` | `leads.raison_perte_id`, `leads.etat_lead` |

### 🆕 Indicateurs Proposés (Nouveaux champs disponibles)

#### 11. Indicateurs Temporels Avancés

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Temps moyen en proposition** | `AVG(DATEDIFF(date_gagne OU date_perdu, date_proposition)) WHERE etat_lead IN ('GAGNE', 'PERDU')` | `leads.date_proposition`, `leads.date_gagne`, `leads.date_perdu` | ⭐⭐⭐ |
| **Temps moyen en standby** | `AVG(DATEDIFF(NOW() OU date_gagne OU date_perdu, date_standby))` | `leads.date_standby` | ⭐⭐ |
| **Taux de reprise après standby** | `(COUNT(GAGNE OU PERDU après STANDBY) / COUNT(STANDBY)) * 100` | `leads.etat_lead`, `leads.date_standby` | ⭐⭐ |
| **Délai moyen par étape** | `AVG(DATEDIFF(date_qualifie, created_at))`, `AVG(DATEDIFF(date_proposition, date_qualifie))`, etc. | `leads.date_qualifie`, `leads.date_proposition`, `leads.created_at` | ⭐⭐⭐ |

#### 12. Indicateurs Budgétaires Avancés

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Écart budgétaire moyen** | `AVG(budget_valide - budget_estimatif) WHERE etat_lead = 'GAGNE'` | `leads.budget_valide`, `leads.budget_estimatif` | ⭐⭐⭐ |
| **Taux de réalisation budgétaire** | `AVG((budget_valide / budget_estimatif) * 100) WHERE etat_lead = 'GAGNE'` | `leads.budget_valide`, `leads.budget_estimatif` | ⭐⭐⭐ |
| **Valeur moyenne par lead gagné** | `AVG(budget_valide) WHERE etat_lead = 'GAGNE'` | `leads.budget_valide` | ⭐⭐ |

#### 13. Indicateurs par Type et Taille

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Taux conversion par type** | `GROUP BY type: (COUNT(GAGNE) / COUNT(*)) * 100` | `leads.type`, `leads.etat_lead` | ⭐⭐⭐ |
| **Taux conversion par taille** | `GROUP BY taille: (COUNT(GAGNE) / COUNT(*)) * 100` | `leads.taille`, `leads.etat_lead` | ⭐⭐⭐ |
| **Taux conversion par secteur** | `GROUP BY secteur_activite_id: (COUNT(GAGNE) / COUNT(*)) * 100` | `leads.secteur_activite_id`, `leads.etat_lead` | ⭐⭐⭐ |

#### 14. Indicateurs de Performance par Raison de Gain

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Répartition gains par raison** | `GROUP BY raison_gagne_id, COUNT(*) WHERE etat_lead = 'GAGNE'` | `leads.raison_gagne_id`, `leads.etat_lead` | ⭐⭐⭐ |

---

## 🎯 Indicateurs Opportunités

### 🔍 Filtres Disponibles

Tous les indicateurs d'Opportunités peuvent être filtrés par :
- **Période** : today, week, month, year, last_year, custom (date_debut, date_fin)
- **Par équipe** : `WHERE equipe_id = ?` (via `opportunites.equipe_id`)
- **Par utilisateur/agent** : Via relations avec les leads assignés (relation `opportunites.lead_id` → `leads.agents`)
- **Par étape pipeline** : `WHERE etape_pipeline = ?`
- **Par catégorie** : `WHERE categorie_opportunite_id = ?`
- **Par type opportunité** : `WHERE type_opportunite = ?`
- **Par priorité** : `WHERE priorite = ?`
- **Par secteur d'activité** : `WHERE secteur_activite_id = ?`

### ✅ Indicateurs Existants (Partiellement implémentés via modèles)

Les opportunités ont des accessors calculés dans le modèle `Opportunite` :

| Indicateur | Mode de Calcul | Champs Utilisés | Accessor |
|------------|----------------|-----------------|----------|
| **Budget pondéré** | `budget_estimatif * (probabilite / 100)` | `opportunites.budget_estimatif`, `opportunites.probabilite` | `budget_pondere` |
| **Durée cycle de vente** | `DATEDIFF(date_cloture_reelle, date_creation)` | `opportunites.date_cloture_reelle`, `opportunites.date_creation` | `duree_cycle` |
| **Écart date** | `DATEDIFF(date_cloture_reelle, date_cloture_prevue)` | `opportunites.date_cloture_reelle`, `opportunites.date_cloture_prevue` | `ecart_date` |
| **Écart budgétaire** | `budget_valide - budget_estimatif` | `opportunites.budget_valide`, `opportunites.budget_estimatif` | `ecart_budget` |
| **Taux réalisation** | `(budget_valide / budget_estimatif) * 100` | `opportunites.budget_valide`, `opportunites.budget_estimatif` | `taux_realisation` |
| **Jours restants** | `DATEDIFF(date_cloture_prevue, NOW())` | `opportunites.date_cloture_prevue` | `jours_restants` |
| **Statut urgence** | Basé sur `jours_restants` | `opportunites.date_cloture_prevue` | `statut_urgence` |

### 🆕 Indicateurs Proposés pour Opportunités (À fort impact uniquement)

#### 1. Statistiques Générales Opportunités

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Total opportunités** | `COUNT(*) WHERE created_at BETWEEN date_debut AND date_fin` | `opportunites.created_at` | ⭐⭐⭐ |
| **Par étape pipeline** | `GROUP BY etape_pipeline, COUNT(*)` | `opportunites.etape_pipeline` | ⭐⭐⭐ |
| **Par type opportunité** | `GROUP BY type_opportunite, COUNT(*)` | `opportunites.type_opportunite` | ⭐⭐⭐ |
| **Par priorité** | `GROUP BY priorite, COUNT(*)` | `opportunites.priorite` | ⭐⭐⭐ |
| **Par catégorie** | `GROUP BY categorie_opportunite_id, COUNT(*)` | `opportunites.categorie_opportunite_id` | ⭐⭐⭐ |

#### 2. Indicateurs de Conversion Opportunités

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Taux conversion opportunités** | `(COUNT(etape_pipeline = 'GAGNE') / COUNT(*)) * 100` | `opportunites.etape_pipeline` | ⭐⭐⭐ |
| **Taux perte opportunités** | `(COUNT(etape_pipeline = 'PERDU') / COUNT(*)) * 100` | `opportunites.etape_pipeline` | ⭐⭐⭐ |
| **Délai moyen conversion** | `AVG(DATEDIFF(date_cloture_reelle, date_creation)) WHERE etape_pipeline = 'GAGNE'` | `opportunites.date_cloture_reelle`, `opportunites.date_creation` | ⭐⭐⭐ |

#### 3. Indicateurs de Valeur Opportunités

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Valeur pipeline totale** | `SUM(budget_estimatif) WHERE etape_pipeline != 'PERDU'` | `opportunites.budget_estimatif`, `opportunites.etape_pipeline` | ⭐⭐⭐ |
| **Valeur pipeline pondérée** | `SUM(budget_estimatif * (probabilite / 100)) WHERE etape_pipeline != 'PERDU'` | `opportunites.budget_estimatif`, `opportunites.probabilite` | ⭐⭐⭐ |
| **Valeur réelle gagnée** | `SUM(budget_valide) WHERE etape_pipeline = 'GAGNE'` | `opportunites.budget_valide`, `opportunites.etape_pipeline` | ⭐⭐⭐ |
| **Valeur finale signée** | `SUM(budget_final) WHERE etape_pipeline = 'GAGNE'` | `opportunites.budget_final`, `opportunites.etape_pipeline` | ⭐⭐⭐ |

#### 4. Indicateurs de Performance Opportunités

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Taux activité réalisée** | `AVG((nombre_activite_realise / nombre_activite_planifie) * 100)` | `opportunites.nombre_activite_realise`, `opportunites.nombre_activite_planifie` | ⭐⭐⭐ |
| **Taux relance réalisée** | `AVG((nombre_relance_realise / nombre_relance_planifie) * 100)` | `opportunites.nombre_relance_realise`, `opportunites.nombre_relance_planifie` | ⭐⭐⭐ |
| **Probabilité moyenne** | `AVG(probabilite) WHERE etape_pipeline != 'PERDU'` | `opportunites.probabilite`, `opportunites.etape_pipeline` | ⭐⭐⭐ |

#### 5. Indicateurs par Source et Secteur

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Conversion par source** | `GROUP BY source_leads_id: (COUNT(GAGNE) / COUNT(*)) * 100` | `opportunites.source_leads_id`, `opportunites.etape_pipeline` | ⭐⭐⭐ |
| **Conversion par secteur** | `GROUP BY secteur_activite_id: (COUNT(GAGNE) / COUNT(*)) * 100` | `opportunites.secteur_activite_id`, `opportunites.etape_pipeline` | ⭐⭐⭐ |

#### 6. Indicateurs Concurrents

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Taux opportunités avec concurrents** | `(COUNT(DISTINCT opportunite_id avec competitor) / COUNT(*)) * 100` | `opportunites_competitor.opportunite_id` | ⭐⭐⭐ |
| **Taux perte face concurrent** | `(COUNT(PERDU avec competitor_choisi_id) / COUNT(PERDU)) * 100` | `opportunites.competitor_choisi_id`, `opportunites.etape_pipeline` | ⭐⭐⭐ |

#### 7. Indicateurs Temporels Opportunités

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Délai moyen par étape** | `AVG(DATEDIFF(date_creation, date_conversion_lead))`, etc. | `opportunites.date_creation`, `opportunites.date_conversion_lead` | ⭐⭐⭐ |
| **Taux opportunités en retard** | `(COUNT(statut_urgence = 'EN_RETARD') / COUNT(*)) * 100` | `opportunites.date_cloture_prevue` | ⭐⭐⭐ |
| **Taux opportunités urgentes** | `(COUNT(statut_urgence = 'URGENT') / COUNT(*)) * 100` | `opportunites.date_cloture_prevue` | ⭐⭐⭐ |

---

## 📄 Indicateurs Devis

### 🔍 Filtres Disponibles

Tous les indicateurs de Devis peuvent être filtrés par :
- **Période** : today, week, month, year, last_year, custom (date_debut, date_fin)
- **Par équipe** : Via relation avec leads/opportunités (`factures.lead_id` → `leads.equipe_id` ou `factures.opportunite_id` → `opportunites.equipe_id`)
- **Par utilisateur/agent** : Via relation avec leads/opportunités (`factures.lead_id` → `leads.agents` ou `factures.opportunite_id` → `opportunites.lead_id` → `leads.agents`)
- **Par statut** : `WHERE status = ?`
- **Par type** : `WHERE type = 'proforma'` (devis) ou `WHERE type = 'facture'` (factures)
- **Par tiers** : `WHERE tiers_id = ?`

### 🆕 Indicateurs Proposés pour Devis (Version simplifiée)

Les devis sont stockés dans la table `factures` avec `type = 'proforma'` et sont liés aux leads/opportunités/tiers.

#### 1. Statistiques Générales Devis

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Total devis** | `COUNT(*) WHERE type = 'proforma' AND created_at BETWEEN date_debut AND date_fin` | `factures.type`, `factures.created_at` | ⭐⭐⭐ |
| **Cumul des montants de devis** | `SUM(montant_total) WHERE type = 'proforma'` | `factures.montant_total`, `factures.type` | ⭐⭐⭐ |

#### 2. Indicateurs de Statut Devis

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Devis brouillon ou en attente** | `COUNT(*) WHERE type = 'proforma' AND status IN ('brouillon', 'en attente')` | `factures.type`, `factures.status` | ⭐⭐⭐ |
| **Devis validés** | `COUNT(*) WHERE type = 'proforma' AND status IN ('validee', 'commandee')` | `factures.type`, `factures.status` | ⭐⭐⭐ |
| **Taux devis validés** | `(COUNT(status IN ('validee', 'commandee')) / COUNT(*)) * 100 WHERE type = 'proforma'` | `factures.status`, `factures.type` | ⭐⭐⭐ |

#### 3. Indicateurs de Valeur Devis

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Montant devis en attente** | `SUM(montant_total) WHERE type = 'proforma' AND status IN ('brouillon', 'en attente')` | `factures.montant_total`, `factures.type`, `factures.status` | ⭐⭐⭐ |
| **Montant facture validée** | `SUM(montant_total) WHERE type = 'facture' AND status = 'validee'` | `factures.montant_total`, `factures.type`, `factures.status` | ⭐⭐⭐ |
| **Ratio montant devis en attente / montant facture validée** | `(SUM(montant_total) WHERE type='proforma' AND status IN ('brouillon', 'en attente')) / (SUM(montant_total) WHERE type='facture' AND status='validee') * 100` | `factures.montant_total`, `factures.type`, `factures.status` | ⭐⭐⭐ |

---

## 👥 Indicateurs Tiers

### 🔍 Filtres Disponibles

Tous les indicateurs de Tiers peuvent être filtrés par :
- **Période** : today, week, month, year, last_year, custom (date_debut, date_fin)
- **Par équipe** : Via relation avec leads/opportunités associés (`tiers.source_leads_id` → `leads.equipe_id`)
- **Par utilisateur/agent** : Via relation avec leads/opportunités associés (`tiers.source_leads_id` → `leads.agents`)
- **Par type** : `WHERE type = ?` (CLIENT, FOURNISSEUR, etc.)
- **Par secteur d'activité** : `WHERE secteur_activite_id = ?`

### 🆕 Indicateurs Proposés pour Tiers (Version simplifiée)

#### 1. Statistiques Générales Tiers

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Total tiers** | `COUNT(*) WHERE created_at BETWEEN date_debut AND date_fin` | `tiers.created_at` | ⭐⭐⭐ |

#### 2. Indicateurs de Conversion Tiers (Type Client uniquement)

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Total tiers type client** | `COUNT(*) WHERE type = 'CLIENT'` | `tiers.type` | ⭐⭐⭐ |
| **Tiers clients non gagnés** | `COUNT(*) WHERE type = 'CLIENT' AND (source_leads_id IS NULL OR source_leads_id NOT IN (SELECT id FROM leads WHERE etat_lead = 'GAGNE'))` | `tiers.type`, `tiers.source_leads_id`, `leads.etat_lead` | ⭐⭐⭐ |
| **Rapport tiers non gagné / tiers (type client)** | `(COUNT(tiers clients non gagnés) / COUNT(tiers type client)) * 100` | Relations croisées | ⭐⭐⭐ |

---

## 🏆 Indicateurs Concurrents

### 🔍 Filtres Disponibles

Tous les indicateurs de Concurrents peuvent être filtrés par :
- **Période** : today, week, month, year, last_year, custom (date_debut, date_fin)
- **Par équipe** : Via relation avec opportunités (`opportunites_competitor.opportunite_id` → `opportunites.equipe_id`)
- **Par utilisateur/agent** : Via relation avec opportunités (`opportunites_competitor.opportunite_id` → `opportunites.lead_id` → `leads.agents`)
- **Par niveau menace** : `WHERE niveau_menace = ?`
- **Par phase identification** : `WHERE phase_identification = ?`
- **Par statut** : `WHERE statut = ?`

### 🆕 Indicateurs Proposés pour Concurrents

#### 1. Statistiques Générales Concurrents

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Total concurrents identifiés** | `COUNT(DISTINCT competitor_id) FROM opportunites_competitor` | `opportunites_competitor.competitor_id` | ⭐⭐⭐ |
| **Par niveau menace** | `GROUP BY niveau_menace, COUNT(*) FROM opportunites_competitor` | `opportunites_competitor.niveau_menace` | ⭐⭐⭐ |
| **Par phase identification** | `GROUP BY phase_identification, COUNT(*) FROM opportunites_competitor` | `opportunites_competitor.phase_identification` | ⭐⭐⭐ |
| **Par statut** | `GROUP BY statut, COUNT(*) FROM opportunites_competitor` | `opportunites_competitor.statut` | ⭐⭐⭐ |

#### 2. Indicateurs de Performance Concurrents

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Taux opportunités avec concurrents** | `(COUNT(DISTINCT opportunite_id avec competitor) / COUNT(opportunites)) * 100` | `opportunites_competitor.opportunite_id`, `opportunites.id` | ⭐⭐⭐ |
| **Taux perte face concurrent** | `(COUNT(opportunites PERDU avec competitor_choisi_id) / COUNT(opportunites PERDU)) * 100` | `opportunites.competitor_choisi_id`, `opportunites.etape_pipeline` | ⭐⭐⭐ |
| **Concurrent le plus fréquent** | `GROUP BY competitor_id, COUNT(*) ORDER BY COUNT DESC LIMIT 1` | `opportunites_competitor.competitor_id` | ⭐⭐⭐ |

---

## 📅 Indicateurs Activités CRM

### 🔍 Filtres Disponibles

Tous les indicateurs d'Activités CRM peuvent être filtrés par :
- **Période** : today, week, month, year, last_year, custom (date_debut, date_fin)
- **Par équipe** : Via relation avec leads/opportunités (`activite_crm.lead_id` → `leads.equipe_id` ou `activite_crm.opportunite_id` → `opportunites.equipe_id`)
- **Par utilisateur/agent** : Via `activite_crm.user_id` ou via relations avec leads/opportunités
- **Par statut** : `WHERE statut = ?` (PLANIFIE, EN_COURS, TERMINE, ANNULE)
- **Par priorité** : `WHERE priorite = ?`
- **Par type activité** : `WHERE type_activites_tiers_id = ?`
- **Par entité** : `WHERE lead_id = ?`, `WHERE opportunite_id = ?`, `WHERE tiers_id = ?`

### 🆕 Indicateurs Proposés pour Activités

Les activités sont stockées dans la table `activite_crm`.

#### 1. Statistiques Générales Activités

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Total activités** | `COUNT(*) WHERE created_at BETWEEN date_debut AND date_fin` | `activite_crm.created_at` | ⭐⭐⭐ |
| **Par statut** | `GROUP BY statut, COUNT(*)` | `activite_crm.statut` | ⭐⭐⭐ |
| **Par priorité** | `GROUP BY priorite, COUNT(*)` | `activite_crm.priorite` | ⭐⭐⭐ |
| **Par type activité** | `GROUP BY type_activites_tiers_id, COUNT(*)` | `activite_crm.type_activites_tiers_id` | ⭐⭐⭐ |
| **Activités planifiées** | `COUNT(*) WHERE statut = 'PLANIFIE'` | `activite_crm.statut` | ⭐⭐⭐ |
| **Activités en cours** | `COUNT(*) WHERE statut = 'EN_COURS'` | `activite_crm.statut` | ⭐⭐⭐ |
| **Activités terminées** | `COUNT(*) WHERE statut = 'TERMINE'` | `activite_crm.statut` | ⭐⭐⭐ |

#### 2. Indicateurs de Performance Activités

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Taux activités réalisées** | `(COUNT(statut = 'TERMINE') / COUNT(*)) * 100` | `activite_crm.statut` | ⭐⭐⭐ |
| **Taux activités en retard** | `(COUNT(statut IN ('PLANIFIE', 'EN_COURS') AND date_echeance < NOW()) / COUNT(*)) * 100` | `activite_crm.statut`, `activite_crm.date_echeance` | ⭐⭐⭐ |

#### 3. Indicateurs par Entité

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Activités par lead** | `GROUP BY lead_id, COUNT(*)` | `activite_crm.lead_id` | ⭐⭐⭐ |
| **Activités par opportunité** | `GROUP BY opportunite_id, COUNT(*)` | `activite_crm.opportunite_id` | ⭐⭐⭐ |
| **Activités par tiers** | `GROUP BY tiers_id, COUNT(*)` | `activite_crm.tiers_id` | ⭐⭐⭐ |

---

## 📞 Indicateurs Relances

### 🔍 Filtres Disponibles

Tous les indicateurs de Relances peuvent être filtrés par :
- **Période** : today, week, month, year, last_year, custom (date_debut, date_fin)
- **Par équipe** : Via relation avec tiers → leads → équipe (`suivi_relances_tiers.tiers_id` → `tiers.source_leads_id` → `leads.equipe_id`)
- **Par utilisateur/agent** : Via relation avec tiers → leads → agents (`suivi_relances_tiers.tiers_id` → `tiers.source_leads_id` → `leads.agents`)
- **Par statut** : `WHERE statut = ?` (PLANIFIE, REALISE, REPORTE, ANNULE)
- **Par priorité** : `WHERE priorite = ?`
- **Par canal communication** : `WHERE canal_communication = ?`
- **Par tiers** : `WHERE tiers_id = ?`

### 🆕 Indicateurs Proposés pour Relances

Les relances sont stockées dans la table `suivi_relances_tiers`.

#### 1. Statistiques Générales Relances

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Total relances** | `COUNT(*) WHERE created_at BETWEEN date_debut AND date_fin` | `suivi_relances_tiers.created_at` | ⭐⭐⭐ |
| **Par statut** | `GROUP BY statut, COUNT(*)` | `suivi_relances_tiers.statut` | ⭐⭐⭐ |
| **Par priorité** | `GROUP BY priorite, COUNT(*)` | `suivi_relances_tiers.priorite` | ⭐⭐⭐ |
| **Par canal communication** | `GROUP BY canal_communication, COUNT(*)` | `suivi_relances_tiers.canal_communication` | ⭐⭐⭐ |
| **Relances planifiées** | `COUNT(*) WHERE statut = 'PLANIFIE'` | `suivi_relances_tiers.statut` | ⭐⭐⭐ |
| **Relances réalisées** | `COUNT(*) WHERE statut = 'REALISE'` | `suivi_relances_tiers.statut` | ⭐⭐⭐ |

#### 2. Indicateurs de Performance Relances

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Taux relances réalisées** | `(COUNT(statut = 'REALISE') / COUNT(*)) * 100` | `suivi_relances_tiers.statut` | ⭐⭐⭐ |
| **Taux relances en retard** | `(COUNT(statut = 'PLANIFIE' AND date_prevue < NOW()) / COUNT(*)) * 100` | `suivi_relances_tiers.statut`, `suivi_relances_tiers.date_prevue` | ⭐⭐⭐ |

#### 3. Indicateurs par Tiers

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Relances par tiers** | `GROUP BY tiers_id, COUNT(*)` | `suivi_relances_tiers.tiers_id` | ⭐⭐⭐ |
| **Tiers avec relances en retard** | `COUNT(DISTINCT tiers_id) WHERE statut = 'PLANIFIE' AND date_prevue < NOW()` | `suivi_relances_tiers.tiers_id`, `suivi_relances_tiers.date_prevue` | ⭐⭐⭐ |

---

## 🔗 Indicateurs Croisés

### 🔍 Filtres Disponibles

Tous les indicateurs croisés peuvent être filtrés par :
- **Période** : today, week, month, year, last_year, custom (date_debut, date_fin)
- **Par équipe** : Via `equipe_id` présent dans les tables leads/opportunités
- **Par utilisateur/agent** : Via table pivot `leads_agents` pour les leads, et via relations pour les opportunités
- **Autres filtres** : Selon les entités croisées (source, secteur, type, etc.)

### 🆕 Indicateurs Proposés (Relations entre entités)

#### 1. Lead → Opportunité → Devis → Facture

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Taux lead → opportunité** | `(COUNT(opportunites depuis lead) / COUNT(leads)) * 100` | `opportunites.lead_id`, `leads.id` | ⭐⭐⭐ |
| **Taux opportunité → devis** | `(COUNT(devis depuis opportunite) / COUNT(opportunites)) * 100` | `factures.opportunite_id`, `opportunites.id` | ⭐⭐⭐ |
| **Taux devis → facture** | `(COUNT(factures depuis devis) / COUNT(devis)) * 100` | `factures.type`, `factures.status` | ⭐⭐⭐ |
| **Taux conversion complet** | `(COUNT(factures depuis lead) / COUNT(leads)) * 100` | Relations croisées | ⭐⭐⭐ |

#### 2. Performance par Équipe

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Conversion par équipe (leads)** | `GROUP BY equipe_id: (COUNT(GAGNE) / COUNT(*)) * 100` | `leads.equipe_id`, `leads.etat_lead` | ⭐⭐⭐ |
| **Conversion par équipe (opportunités)** | `GROUP BY equipe_id: (COUNT(GAGNE) / COUNT(*)) * 100` | `opportunites.equipe_id`, `opportunites.etape_pipeline` | ⭐⭐⭐ |

#### 3. Performance par Agent

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Conversion par agent** | Via table pivot `leads_agents`: `GROUP BY agent_id: (COUNT(GAGNE) / COUNT(*)) * 100` | `leads_agents.agent_id`, `leads.etat_lead` | ⭐⭐⭐ |
| **Nombre leads par agent** | `GROUP BY agent_id, COUNT(*) FROM leads_agents` | `leads_agents.agent_id` | ⭐⭐⭐ |

---

## 📈 Périodes de Calcul

Tous les indicateurs peuvent être calculés pour les périodes suivantes :

- **today** : Aujourd'hui
- **week** : Cette semaine
- **month** : Ce mois
- **year** : Cette année
- **last_year** : Année dernière
- **custom** : Période personnalisée (date_debut, date_fin)

---

## 🔍 Filtres Globaux Disponibles

### Filtres Communs à Tous les Indicateurs

Tous les indicateurs CRM peuvent être filtrés par les critères suivants, là où ils sont implémentés :

#### 1. Filtres par Utilisateur/Agent
- **Filtrage par agent individuel** : Via relation `agents` (table pivot `leads_agents` pour les leads)
- **Filtrage par créateur** : `WHERE created_by = ?` (user_id) - Disponible pour : Opportunités, Concurrents, Activités, Relances
- **Filtrage par modificateur** : `WHERE updated_by = ?` (user_id) - Disponible pour : Opportunités, Concurrents, Activités, Relances
- **Application** : 
  - **Leads** : Via relation `agents` (table pivot `leads_agents`)
  - **Opportunités** : Via `created_by` et `updated_by` (direct), et via relations avec leads → agents
  - **Concurrents** : Via `created_by` et `updated_by` (direct)
  - **Activités CRM** : Via `created_by` et `updated_by` (direct), et via relations avec leads/opportunités → agents
  - **Relances** : Via `created_by` et `updated_by` (direct), et via relations avec tiers → leads → agents

#### 2. Filtres par Équipe
- **Filtrage par équipe** : Via `equipe_id` présent dans les tables `leads` et `opportunites` uniquement
- **Filtrage indirect** : Pour les autres entités via leurs relations avec leads/opportunités
- **Application** : 
  - **Leads** : Direct (via `leads.equipe_id`)
  - **Opportunités** : Direct (via `opportunites.equipe_id`)
  - **Devis** : Indirect (via `factures.lead_id` → `leads.equipe_id` ou `factures.opportunite_id` → `opportunites.equipe_id`)
  - **Tiers** : Indirect (via `tiers.source_leads_id` → `leads.equipe_id`)
  - **Activités** : Indirect (via `activite_crm.lead_id` → `leads.equipe_id` ou `activite_crm.opportunite_id` → `opportunites.equipe_id`)
  - **Relances** : Indirect (via `suivi_relances_tiers.tiers_id` → `tiers.source_leads_id` → `leads.equipe_id`)
  - **Concurrents** : Indirect (via `opportunites_competitor.opportunite_id` → `opportunites.equipe_id`)

#### 3. Structure de Filtrage

```sql
-- Exemple de filtrage par équipe pour les leads
WHERE leads.equipe_id = ?

-- Exemple de filtrage par agent pour les leads
WHERE EXISTS (
    SELECT 1 FROM leads_agents 
    WHERE leads_agents.lead_id = leads.id 
    AND leads_agents.agent_id = ?
)

-- Exemple de filtrage par équipe pour les opportunités
WHERE opportunites.equipe_id = ?

-- Exemple de filtrage par équipe pour les devis (via leads)
WHERE factures.type = 'proforma' 
AND EXISTS (
    SELECT 1 FROM leads 
    WHERE leads.id = factures.lead_id 
    AND leads.equipe_id = ?
)

-- Exemple de filtrage par créateur pour les opportunités
WHERE opportunites.created_by = ?

-- Exemple de filtrage par créateur pour les concurrents
WHERE competitors.created_by = ?

-- Exemple de filtrage par créateur pour les activités
WHERE activite_crm.created_by = ?

-- Exemple de filtrage par créateur pour les relances
WHERE suivi_relances_tiers.created_by = ?

-- Exemple de filtrage par modificateur
WHERE opportunites.updated_by = ?
```

#### 4. Recommandations d'Implémentation

Les filtres par utilisateur/agent et équipe doivent être :
- **Optionnels** : Les indicateurs doivent pouvoir être calculés sans ces filtres
- **Combinables** : Possibilité de combiner plusieurs filtres (équipe + agent + période)
- **Performants** : Utiliser des index sur `equipe_id`, `created_by`, et les clés étrangères de relations
- **Documentés** : Indiquer clairement dans les endpoints quels filtres sont disponibles

---

## 🎯 Priorités d'Implémentation

- ⭐⭐⭐ : **Haute priorité** - Indicateurs essentiels pour le pilotage
- ⭐⭐ : **Priorité moyenne** - Indicateurs utiles pour l'analyse approfondie
- ⭐ : **Basse priorité** - Indicateurs complémentaires

---

## 📝 Notes Techniques

### Champs Nouveaux Identifiés

#### Table `leads`
- `date_qualifie` : Date de qualification
- `date_proposition` : Date de proposition
- `date_gagne` : Date de gain
- `date_perdu` : Date de perte
- `date_standby` : Date de mise en standby
- `raison_gagne_id` : Raison de gain
- `montant_previsionnel` : Montant prévisionnel (nouveau champ)
- `montant_final` : Montant final (nouveau champ)
- `equipe_id` : Équipe assignée (nouveau champ)

#### Table `opportunites`
- `budget_final` : Montant réel signé
- `type_opportunite` : Type d'opportunité (Nouveau client, Upsell, etc.)
- `categorie_opportunite_id` : Catégorie d'opportunité
- `created_by` : ID de l'utilisateur qui a créé l'opportunité
- `updated_by` : ID de l'utilisateur qui a modifié l'opportunité
- `equipe_id` : Équipe assignée
- Relations avec concurrents via `opportunites_competitor`

#### Table `factures` (Devis)
- `status` : Statut du devis (brouillon, en attente, etc.)
- `type` : Type (proforma, facture)
- Relations avec `lead_id`, `opportunite_id`, `tiers_id`
- `montant_paye`, `montant_restant` : Suivi des paiements
- `date_proposition`, `duree_validite` : Gestion de la validité

#### Table `activite_crm`
- `statut` : PLANIFIE, EN_COURS, TERMINE, ANNULE
- `priorite` : BASSE, NORMALE, HAUTE, URGENTE
- `date_debut`, `date_fin`, `date_echeance`, `date_realisation`
- `created_by` : ID de l'utilisateur qui a créé l'activité
- `updated_by` : ID de l'utilisateur qui a modifié l'activité
- Relations avec `tiers_id`, `lead_id`, `opportunite_id`

#### Table `suivi_relances_tiers`
- `statut` : PLANIFIE, REALISE, REPORTE, ANNULE
- `priorite` : BASSE, NORMALE, HAUTE, URGENTE
- `canal_communication` : TEL, EMAIL, SMS, COURRIER, VISITE
- `date_prevue`, `date_realisee`, `prochaine_relance`
- `created_by` : ID de l'utilisateur qui a créé la relance
- `updated_by` : ID de l'utilisateur qui a modifié la relance

#### Table `competitors`
- `niveau_menace` : Faible, Moyen, Élevé, Très élevé
- `victoires_total`, `defaites_total`, `taux_victoire`
- `montant_perdu_total` : CA total perdu face à ce concurrent
- `created_by` : ID de l'utilisateur qui a créé le concurrent
- `updated_by` : ID de l'utilisateur qui a modifié le concurrent

#### Table `opportunites_competitor` (Pivot)
- `phase_identification` : Qualification, Proposition, Négociation
- `niveau_menace` : Faible, Moyen, Élevé
- `statut` : En compétition, Éliminé, Vainqueur, Inconnu
- `prix_concurrent` : Prix proposé par le concurrent

### Recommandations

1. **Créer un service `OpportuniteStatistiqueService`** similaire à `LeadStatistiqueService`
2. **Créer un service `DevisStatistiqueService`** pour les indicateurs devis simplifiés
3. **Créer un service `TiersStatistiqueService`** pour les indicateurs tiers simplifiés
4. **Créer un controller `IndicateursCrmController`** unifié pour tous les indicateurs
5. **Ajouter des endpoints dédiés** pour chaque catégorie d'indicateurs
6. **Implémenter le cache** pour les indicateurs lourds (période year, last_year)
7. **Ajouter des agrégations pré-calculées** dans des tables de synthèse pour améliorer les performances

---

## 🔄 Évolution Future

### Indicateurs Avancés Proposés

1. **Prédictions** : Modèles de prédiction de conversion basés sur l'historique
2. **Alertes** : Indicateurs de seuil avec notifications automatiques
3. **Comparaisons** : Comparaison période actuelle vs période précédente
4. **Tendances** : Calcul de tendances sur plusieurs périodes
5. **Benchmarks** : Comparaison avec des objectifs/benchmarks définis

---

**Document généré automatiquement** - À mettre à jour lors de l'ajout de nouveaux champs ou indicateurs.

**Version 2.0** - Révisée pour se concentrer sur les indicateurs à fort impact uniquement.
