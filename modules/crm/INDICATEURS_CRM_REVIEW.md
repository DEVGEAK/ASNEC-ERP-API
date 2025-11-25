# Review des Indicateurs CRM - Module CRM

## 📊 Vue d'ensemble

Ce document présente une review complète des indicateurs disponibles et proposés pour le module CRM, incluant les modes de calcul et les champs utilisés.

**Date de création** : 2025-01-XX  
**Dernière mise à jour** : 2025-01-XX

---

## 📋 Table des matières

1. [Indicateurs Leads](#indicateurs-leads)
2. [Indicateurs Opportunités](#indicateurs-opportunités)
3. [Indicateurs Devis](#indicateurs-devis)
4. [Indicateurs Tiers](#indicateurs-tiers)
5. [Indicateurs Concurrents](#indicateurs-concurrents)
6. [Indicateurs Activités CRM](#indicateurs-activités-crm)
7. [Indicateurs Croisés](#indicateurs-croisés)

---

## 🎯 Indicateurs Leads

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
| **Valeur médiane par lead gagné** | `MEDIAN(budget_valide) WHERE etat_lead = 'GAGNE'` | `leads.budget_valide` | ⭐ |

#### 13. Indicateurs par Type et Taille

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Taux conversion par type** | `GROUP BY type: (COUNT(GAGNE) / COUNT(*)) * 100` | `leads.type`, `leads.etat_lead` | ⭐⭐⭐ |
| **Taux conversion par taille** | `GROUP BY taille: (COUNT(GAGNE) / COUNT(*)) * 100` | `leads.taille`, `leads.etat_lead` | ⭐⭐⭐ |
| **Taux conversion par secteur** | `GROUP BY secteur_activite_id: (COUNT(GAGNE) / COUNT(*)) * 100` | `leads.secteur_activite_id`, `leads.etat_lead` | ⭐⭐⭐ |
| **Valeur moyenne par type** | `GROUP BY type: AVG(budget_valide) WHERE etat_lead = 'GAGNE'` | `leads.type`, `leads.budget_valide` | ⭐⭐ |

#### 14. Indicateurs de Performance par Raison de Gain

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Répartition gains par raison** | `GROUP BY raison_gagne_id, COUNT(*) WHERE etat_lead = 'GAGNE'` | `leads.raison_gagne_id`, `leads.etat_lead` | ⭐⭐⭐ |
| **Valeur moyenne par raison de gain** | `GROUP BY raison_gagne_id: AVG(budget_valide) WHERE etat_lead = 'GAGNE'` | `leads.raison_gagne_id`, `leads.budget_valide` | ⭐⭐ |
| **Délai moyen par raison de gain** | `GROUP BY raison_gagne_id: AVG(DATEDIFF(date_gagne, created_at))` | `leads.raison_gagne_id`, `leads.date_gagne` | ⭐ |

---

## 🎯 Indicateurs Opportunités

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

### 🆕 Indicateurs Proposés pour Opportunités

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
| **Taux respect délais** | `(COUNT(ecart_date <= 0) / COUNT(GAGNE)) * 100` | `opportunites.date_cloture_reelle`, `opportunites.date_cloture_prevue` | ⭐⭐ |

#### 3. Indicateurs de Valeur Opportunités

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Valeur pipeline totale** | `SUM(budget_estimatif) WHERE etape_pipeline != 'PERDU'` | `opportunites.budget_estimatif`, `opportunites.etape_pipeline` | ⭐⭐⭐ |
| **Valeur pipeline pondérée** | `SUM(budget_estimatif * (probabilite / 100)) WHERE etape_pipeline != 'PERDU'` | `opportunites.budget_estimatif`, `opportunites.probabilite` | ⭐⭐⭐ |
| **Valeur réelle gagnée** | `SUM(budget_valide) WHERE etape_pipeline = 'GAGNE'` | `opportunites.budget_valide`, `opportunites.etape_pipeline` | ⭐⭐⭐ |
| **Valeur finale signée** | `SUM(budget_final) WHERE etape_pipeline = 'GAGNE'` | `opportunites.budget_final`, `opportunites.etape_pipeline` | ⭐⭐⭐ |
| **Écart moyen budgétaire** | `AVG(budget_valide - budget_estimatif) WHERE etate_pipeline = 'GAGNE'` | `opportunites.budget_valide`, `opportunites.budget_estimatif` | ⭐⭐ |

#### 4. Indicateurs de Performance Opportunités

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Taux activité réalisée** | `AVG((nombre_activite_realise / nombre_activite_planifie) * 100)` | `opportunites.nombre_activite_realise`, `opportunites.nombre_activite_planifie` | ⭐⭐⭐ |
| **Taux relance réalisée** | `AVG((nombre_relance_realise / nombre_relance_planifie) * 100)` | `opportunites.nombre_relance_realise`, `opportunites.nombre_relance_planifie` | ⭐⭐⭐ |
| **Ratio propositions/relances** | `SUM(nombre_proposition_effectuee) / SUM(nombre_relance_realise)` | `opportunites.nombre_proposition_effectuee`, `opportunites.nombre_relance_realise` | ⭐⭐ |
| **Probabilité moyenne** | `AVG(probabilite) WHERE etape_pipeline != 'PERDU'` | `opportunites.probabilite`, `opportunites.etape_pipeline` | ⭐⭐ |
| **Score priorité moyen** | `AVG(score_priorite)` | `opportunites.score_priorite` | ⭐ |

#### 5. Indicateurs par Source et Secteur

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Conversion par source** | `GROUP BY source_leads_id: (COUNT(GAGNE) / COUNT(*)) * 100` | `opportunites.source_leads_id`, `opportunites.etape_pipeline` | ⭐⭐⭐ |
| **Conversion par secteur** | `GROUP BY secteur_activite_id: (COUNT(GAGNE) / COUNT(*)) * 100` | `opportunites.secteur_activite_id`, `opportunites.etape_pipeline` | ⭐⭐⭐ |
| **Valeur moyenne par source** | `GROUP BY source_leads_id: AVG(budget_valide) WHERE etape_pipeline = 'GAGNE'` | `opportunites.source_leads_id`, `opportunites.budget_valide` | ⭐⭐ |
| **Valeur moyenne par secteur** | `GROUP BY secteur_activite_id: AVG(budget_valide) WHERE etape_pipeline = 'GAGNE'` | `opportunites.secteur_activite_id`, `opportunites.budget_valide` | ⭐⭐ |

#### 6. Indicateurs Concurrents

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Taux opportunités avec concurrents** | `(COUNT(DISTINCT opportunite_id avec competitor) / COUNT(*)) * 100` | `opportunites_competitor.opportunite_id` | ⭐⭐⭐ |
| **Taux perte face concurrent** | `(COUNT(PERDU avec competitor_choisi_id) / COUNT(PERDU)) * 100` | `opportunites.competitor_choisi_id`, `opportunites.etape_pipeline` | ⭐⭐⭐ |
| **Concurrent le plus fréquent** | `GROUP BY competitor_choisi_id, COUNT(*) ORDER BY COUNT DESC LIMIT 1` | `opportunites.competitor_choisi_id` | ⭐⭐ |
| **Valeur moyenne perdue face concurrent** | `AVG(budget_estimatif) WHERE etape_pipeline = 'PERDU' AND competitor_choisi_id IS NOT NULL` | `opportunites.budget_estimatif`, `opportunites.competitor_choisi_id` | ⭐⭐ |

#### 7. Indicateurs Temporels Opportunités

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Délai moyen par étape** | `AVG(DATEDIFF(date_creation, date_conversion_lead))`, etc. | `opportunites.date_creation`, `opportunites.date_conversion_lead` | ⭐⭐⭐ |
| **Taux opportunités en retard** | `(COUNT(statut_urgence = 'EN_RETARD') / COUNT(*)) * 100` | `opportunites.date_cloture_prevue` | ⭐⭐⭐ |
| **Taux opportunités urgentes** | `(COUNT(statut_urgence = 'URGENT') / COUNT(*)) * 100` | `opportunites.date_cloture_prevue` | ⭐⭐⭐ |
| **Durée moyenne par type** | `GROUP BY type_opportunite: AVG(DATEDIFF(date_cloture_reelle, date_creation))` | `opportunites.type_opportunite`, `opportunites.date_cloture_reelle` | ⭐⭐ |

---

## 📄 Indicateurs Devis

### 🆕 Indicateurs Proposés pour Devis

Les devis sont stockés dans la table `factures` avec `type = 'proforma'` et sont liés aux leads/opportunités/tiers.

#### 1. Statistiques Générales Devis

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Total devis** | `COUNT(*) WHERE type = 'proforma' AND created_at BETWEEN date_debut AND date_fin` | `factures.type`, `factures.created_at` | ⭐⭐⭐ |
| **Par statut** | `GROUP BY status, COUNT(*) WHERE type = 'proforma'` | `factures.status`, `factures.type` | ⭐⭐⭐ |
| **Devis brouillon** | `COUNT(*) WHERE type = 'proforma' AND status = 'brouillon'` | `factures.type`, `factures.status` | ⭐⭐⭐ |
| **Devis en attente** | `COUNT(*) WHERE type = 'proforma' AND status = 'en attente'` | `factures.type`, `factures.status` | ⭐⭐⭐ |
| **Devis validés** | `COUNT(*) WHERE type = 'proforma' AND status IN ('validee', 'commandee')` | `factures.type`, `factures.status` | ⭐⭐⭐ |

#### 2. Indicateurs de Conversion Devis

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Taux conversion devis** | `(COUNT(status = 'validee' OU 'commandee') / COUNT(*)) * 100` | `factures.status`, `factures.type` | ⭐⭐⭐ |
| **Taux devis payés** | `(COUNT(status = 'payée') / COUNT(*)) * 100` | `factures.status`, `factures.type` | ⭐⭐⭐ |
| **Délai moyen validation** | `AVG(DATEDIFF(date_updated, created_at)) WHERE status IN ('validee', 'commandee')` | `factures.updated_at`, `factures.created_at`, `factures.status` | ⭐⭐ |
| **Délai moyen paiement** | `AVG(DATEDIFF(date_updated, created_at)) WHERE status = 'payée'` | `factures.updated_at`, `factures.created_at`, `factures.status` | ⭐⭐ |

#### 3. Indicateurs de Valeur Devis

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Valeur totale devis** | `SUM(montant_total) WHERE type = 'proforma'` | `factures.montant_total`, `factures.type` | ⭐⭐⭐ |
| **Valeur devis en attente** | `SUM(montant_total) WHERE type = 'proforma' AND status = 'en attente'` | `factures.montant_total`, `factures.type`, `factures.status` | ⭐⭐⭐ |
| **Valeur devis validés** | `SUM(montant_total) WHERE type = 'proforma' AND status IN ('validee', 'commandee')` | `factures.montant_total`, `factures.type`, `factures.status` | ⭐⭐⭐ |
| **Valeur devis payés** | `SUM(montant_total) WHERE type = 'proforma' AND status = 'payée'` | `factures.montant_total`, `factures.type`, `factures.status` | ⭐⭐⭐ |
| **Montant moyen par devis** | `AVG(montant_total) WHERE type = 'proforma'` | `factures.montant_total`, `factures.type` | ⭐⭐ |
| **Montant moyen validé** | `AVG(montant_total) WHERE type = 'proforma' AND status IN ('validee', 'commandee')` | `factures.montant_total`, `factures.type`, `factures.status` | ⭐⭐ |
| **Taux encaissement** | `(SUM(montant_paye) / SUM(montant_total)) * 100 WHERE type = 'proforma'` | `factures.montant_paye`, `factures.montant_total`, `factures.type` | ⭐⭐⭐ |

#### 4. Indicateurs de Performance Devis

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Taux validité respectée** | `(COUNT(DATEDIFF(NOW(), date_proposition) <= duree_validite) / COUNT(*)) * 100` | `factures.date_proposition`, `factures.duree_validite` | ⭐⭐ |
| **Délai moyen expiration** | `AVG(DATEDIFF(NOW(), date_proposition + duree_validite)) WHERE status = 'en attente'` | `factures.date_proposition`, `factures.duree_validite`, `factures.status` | ⭐ |
| **Répartition par taux applicable** | `GROUP BY taux_applicable, COUNT(*) WHERE type = 'proforma'` | `factures.taux_applicable`, `factures.type` | ⭐⭐ |

#### 5. Indicateurs Devis par Source

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Conversion par lead** | `GROUP BY lead_id: (COUNT(status = 'validee') / COUNT(*)) * 100` | `factures.lead_id`, `factures.status` | ⭐⭐⭐ |
| **Conversion par opportunité** | `GROUP BY opportunite_id: (COUNT(status = 'validee') / COUNT(*)) * 100` | `factures.opportunite_id`, `factures.status` | ⭐⭐⭐ |
| **Valeur moyenne par lead** | `GROUP BY lead_id: AVG(montant_total) WHERE type = 'proforma'` | `factures.lead_id`, `factures.montant_total` | ⭐⭐ |
| **Valeur moyenne par opportunité** | `GROUP BY opportunite_id: AVG(montant_total) WHERE type = 'proforma'` | `factures.opportunite_id`, `factures.montant_total` | ⭐⭐ |

---

## 👥 Indicateurs Tiers

### 🆕 Indicateurs Proposés pour Tiers

#### 1. Statistiques Générales Tiers

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Total tiers** | `COUNT(*) WHERE created_at BETWEEN date_debut AND date_fin` | `tiers.created_at` | ⭐⭐⭐ |
| **Par type** | `GROUP BY type, COUNT(*)` | `tiers.type` | ⭐⭐⭐ |
| **Par type personne** | `GROUP BY type_personne, COUNT(*)` | `tiers.type_personne` | ⭐⭐⭐ |
| **Tiers actifs** | `COUNT(*) WHERE actif = true` | `tiers.actif` | ⭐⭐⭐ |
| **Nouveaux clients** | `COUNT(*) WHERE type = 'CLIENT' AND date_premier_contact BETWEEN date_debut AND date_fin` | `tiers.type`, `tiers.date_premier_contact` | ⭐⭐⭐ |

#### 2. Indicateurs de Conversion Tiers

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Taux conversion lead → client** | `(COUNT(tiers créés depuis lead GAGNE) / COUNT(leads GAGNE)) * 100` | `tiers.source_leads_id`, `leads.etat_lead` | ⭐⭐⭐ |
| **Temps moyen conversion** | `AVG(DATEDIFF(tiers.date_premier_contact, leads.date_gagne))` | `tiers.date_premier_contact`, `leads.date_gagne` | ⭐⭐ |

#### 3. Indicateurs d'Activité Tiers

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Tiers avec opportunités** | `COUNT(DISTINCT tiers_id) FROM opportunites` | `opportunites.tiers_id` | ⭐⭐⭐ |
| **Tiers avec devis** | `COUNT(DISTINCT tiers_id) FROM factures WHERE type = 'proforma'` | `factures.tiers_id`, `factures.type` | ⭐⭐⭐ |
| **Tiers actifs récemment** | `COUNT(*) WHERE date_derniere_action >= DATE_SUB(NOW(), INTERVAL 30 DAY)` | `tiers.date_derniere_action` | ⭐⭐⭐ |
| **Tiers inactifs** | `COUNT(*) WHERE date_derniere_action < DATE_SUB(NOW(), INTERVAL 90 DAY)` | `tiers.date_derniere_action` | ⭐⭐ |

#### 4. Indicateurs par Secteur et Source

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Répartition par secteur** | `GROUP BY secteur_activite_id, COUNT(*)` | `tiers.secteur_activite_id` | ⭐⭐⭐ |
| **Répartition par source** | `GROUP BY source_leads_id, COUNT(*)` | `tiers.source_leads_id` | ⭐⭐⭐ |
| **Taux conversion par secteur** | `GROUP BY secteur_activite_id: (COUNT(CLIENT) / COUNT(*)) * 100` | `tiers.secteur_activite_id`, `tiers.type` | ⭐⭐ |

---

## 🏆 Indicateurs Concurrents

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
| **Valeur moyenne perdue** | `AVG(opportunites.budget_estimatif) WHERE etape_pipeline = 'PERDU' AND competitor_choisi_id IS NOT NULL` | `opportunites.budget_estimatif`, `opportunites.competitor_choisi_id` | ⭐⭐ |
| **Prix moyen concurrent** | `AVG(prix_concurrent) FROM opportunites_competitor` | `opportunites_competitor.prix_concurrent` | ⭐⭐ |

---

## 📅 Indicateurs Activités CRM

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
| **Activités annulées** | `COUNT(*) WHERE statut = 'ANNULE'` | `activite_crm.statut` | ⭐⭐ |

#### 2. Indicateurs de Performance Activités

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Taux activités réalisées** | `(COUNT(statut = 'TERMINE') / COUNT(*)) * 100` | `activite_crm.statut` | ⭐⭐⭐ |
| **Taux activités en retard** | `(COUNT(statut IN ('PLANIFIE', 'EN_COURS') AND date_echeance < NOW()) / COUNT(*)) * 100` | `activite_crm.statut`, `activite_crm.date_echeance` | ⭐⭐⭐ |
| **Délai moyen réalisation** | `AVG(DATEDIFF(date_realisation, date_debut)) WHERE statut = 'TERMINE'` | `activite_crm.date_realisation`, `activite_crm.date_debut` | ⭐⭐ |
| **Durée moyenne activité** | `AVG(DATEDIFF(date_fin, date_debut)) WHERE statut = 'TERMINE'` | `activite_crm.date_fin`, `activite_crm.date_debut` | ⭐⭐ |

#### 3. Indicateurs par Entité

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Activités par lead** | `GROUP BY lead_id, COUNT(*)` | `activite_crm.lead_id` | ⭐⭐⭐ |
| **Activités par opportunité** | `GROUP BY opportunite_id, COUNT(*)` | `activite_crm.opportunite_id` | ⭐⭐⭐ |
| **Activités par tiers** | `GROUP BY tiers_id, COUNT(*)` | `activite_crm.tiers_id` | ⭐⭐⭐ |
| **Taux réalisation par lead** | `GROUP BY lead_id: (COUNT(TERMINE) / COUNT(*)) * 100` | `activite_crm.lead_id`, `activite_crm.statut` | ⭐⭐ |
| **Taux réalisation par opportunité** | `GROUP BY opportunite_id: (COUNT(TERMINE) / COUNT(*)) * 100` | `activite_crm.opportunite_id`, `activite_crm.statut` | ⭐⭐ |

---

## 📞 Indicateurs Relances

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
| **Relances reportées** | `COUNT(*) WHERE statut = 'REPORTE'` | `suivi_relances_tiers.statut` | ⭐⭐ |
| **Relances annulées** | `COUNT(*) WHERE statut = 'ANNULE'` | `suivi_relances_tiers.statut` | ⭐⭐ |

#### 2. Indicateurs de Performance Relances

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Taux relances réalisées** | `(COUNT(statut = 'REALISE') / COUNT(*)) * 100` | `suivi_relances_tiers.statut` | ⭐⭐⭐ |
| **Taux relances en retard** | `(COUNT(statut = 'PLANIFIE' AND date_prevue < NOW()) / COUNT(*)) * 100` | `suivi_relances_tiers.statut`, `suivi_relances_tiers.date_prevue` | ⭐⭐⭐ |
| **Délai moyen réalisation** | `AVG(DATEDIFF(date_realisee, date_prevue)) WHERE statut = 'REALISE'` | `suivi_relances_tiers.date_realisee`, `suivi_relances_tiers.date_prevue` | ⭐⭐ |
| **Fréquence moyenne relances** | `AVG(DATEDIFF(prochaine_relance, date_realisee)) WHERE statut = 'REALISE'` | `suivi_relances_tiers.prochaine_relance`, `suivi_relances_tiers.date_realisee` | ⭐⭐ |

#### 3. Indicateurs par Tiers

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Relances par tiers** | `GROUP BY tiers_id, COUNT(*)` | `suivi_relances_tiers.tiers_id` | ⭐⭐⭐ |
| **Tiers avec relances en retard** | `COUNT(DISTINCT tiers_id) WHERE statut = 'PLANIFIE' AND date_prevue < NOW()` | `suivi_relances_tiers.tiers_id`, `suivi_relances_tiers.date_prevue` | ⭐⭐⭐ |
| **Taux réalisation par tiers** | `GROUP BY tiers_id: (COUNT(REALISE) / COUNT(*)) * 100` | `suivi_relances_tiers.tiers_id`, `suivi_relances_tiers.statut` | ⭐⭐ |

---

## 🔗 Indicateurs Croisés

### 🆕 Indicateurs Proposés (Relations entre entités)

#### 1. Lead → Opportunité → Devis → Facture

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Taux lead → opportunité** | `(COUNT(opportunites depuis lead) / COUNT(leads)) * 100` | `opportunites.lead_id`, `leads.id` | ⭐⭐⭐ |
| **Taux opportunité → devis** | `(COUNT(devis depuis opportunite) / COUNT(opportunites)) * 100` | `factures.opportunite_id`, `opportunites.id` | ⭐⭐⭐ |
| **Taux devis → facture** | `(COUNT(factures depuis devis) / COUNT(devis)) * 100` | `factures.type`, `factures.status` | ⭐⭐⭐ |
| **Taux conversion complet** | `(COUNT(factures depuis lead) / COUNT(leads)) * 100` | Relations croisées | ⭐⭐⭐ |
| **Valeur moyenne par conversion** | `AVG(factures.montant_total) pour leads convertis` | Relations croisées | ⭐⭐ |

#### 2. Performance par Équipe

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Conversion par équipe (leads)** | `GROUP BY equipe_id: (COUNT(GAGNE) / COUNT(*)) * 100` | `leads.equipe_id`, `leads.etat_lead` | ⭐⭐⭐ |
| **Conversion par équipe (opportunités)** | `GROUP BY equipe_id: (COUNT(GAGNE) / COUNT(*)) * 100` | `opportunites.equipe_id`, `opportunites.etape_pipeline` | ⭐⭐⭐ |
| **Valeur moyenne par équipe** | `GROUP BY equipe_id: AVG(budget_valide) WHERE GAGNE` | `leads.equipe_id`, `leads.budget_valide` | ⭐⭐ |

#### 3. Performance par Agent

| Indicateur | Mode de Calcul | Champs Utilisés | Priorité |
|------------|----------------|-----------------|----------|
| **Conversion par agent** | Via table pivot `leads_agents`: `GROUP BY agent_id: (COUNT(GAGNE) / COUNT(*)) * 100` | `leads_agents.agent_id`, `leads.etat_lead` | ⭐⭐⭐ |
| **Nombre leads par agent** | `GROUP BY agent_id, COUNT(*) FROM leads_agents` | `leads_agents.agent_id` | ⭐⭐⭐ |
| **Valeur moyenne par agent** | Via relations: `GROUP BY agent_id: AVG(budget_valide)` | Relations croisées | ⭐⭐ |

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
- Relations avec `tiers_id`, `lead_id`, `opportunite_id`

#### Table `suivi_relances_tiers`
- `statut` : PLANIFIE, REALISE, REPORTE, ANNULE
- `priorite` : BASSE, NORMALE, HAUTE, URGENTE
- `canal_communication` : TEL, EMAIL, SMS, COURRIER, VISITE
- `date_prevue`, `date_realisee`, `prochaine_relance`

#### Table `competitors`
- `niveau_menace` : Faible, Moyen, Élevé, Très élevé
- `victoires_total`, `defaites_total`, `taux_victoire`
- `montant_perdu_total` : CA total perdu face à ce concurrent

#### Table `opportunites_competitor` (Pivot)
- `phase_identification` : Qualification, Proposition, Négociation
- `niveau_menace` : Faible, Moyen, Élevé
- `statut` : En compétition, Éliminé, Vainqueur, Inconnu
- `prix_concurrent` : Prix proposé par le concurrent

### Recommandations

1. **Créer un service `OpportuniteStatistiqueService`** similaire à `LeadStatistiqueService`
2. **Créer un service `DevisStatistiqueService`** pour les indicateurs devis
3. **Créer un service `TiersStatistiqueService`** pour les indicateurs tiers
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

