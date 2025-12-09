# Workflow de Validation des Factures et Devis

## 📋 Vue d'Ensemble

Le système de validation gère deux types de validation :
1. **Validation Interne** (par la hiérarchie/entreprise) - Pour les **factures ET devis**
2. **Validation Externe** (par le client) - **Uniquement pour les devis**

---

## 🎯 Types de Documents

### **Facture** (`type = 'facture'`)
- Validation interne : ✅ Oui
- Validation externe : ❌ Non (pas applicable)
- États possibles : `brouillon` → `valide_par_hierarchie` → (optionnel) `annule` / `archive`

### **Devis** (`type = 'proforma'`)
- Validation interne : ✅ Oui
- Validation externe : ✅ Oui (par le client)
- États possibles : `brouillon` → `valide_par_hierarchie` → `en_attente` (client) → `valide_par_client` ou `refuse`

---

## 📊 États et Transitions

### **1. État de Validation Interne** (`etat_validation_interne`)

| État | Description | Modifiable ? | Peut être validé ? |
|------|-------------|--------------|-------------------|
| `brouillon` | Document en cours de création/modification | ✅ Oui | ✅ Oui |
| `valide_par_hierarchie` | Validé par la hiérarchie | ❌ Non | ❌ Non (déjà validé) |
| `annule` | Document annulé | ❌ Non | ❌ Non |
| `archive` | Document archivé | ❌ Non | ❌ Non |

**Transitions autorisées :**
- `brouillon` → `valide_par_hierarchie` (via `validateInterne`)
- `brouillon` → `annule` (via `annuler`)
- `brouillon` → `archive` (via `archiver`)
- `valide_par_hierarchie` → `annule` (via `annuler`)
- `valide_par_hierarchie` → `archive` (via `archiver`)

### **2. État de Validation Externe** (`etat_validation_externe`)
**⚠️ Uniquement pour les DEVIS (`type = 'proforma'`)**

| État | Description | Modifiable ? |
|------|-------------|--------------|
| `en_attente` | En attente de réponse du client | ✅ Oui (peut changer) |
| `valide_par_client` | Devis accepté par le client | ❌ Non |
| `refuse` | Devis refusé par le client | ❌ Non |

**Transitions autorisées :**
- `en_attente` → `valide_par_client` (via `validateExterne`)
- `en_attente` → `refuse` (via `validateExterne`)

---

## 🔄 Workflow Complet

### **Workflow FACTURE**

```
1. CRÉATION
   └─> etat_validation_interne = 'brouillon'
       └─> Document modifiable ✅

2. VALIDATION INTERNE (validateInterne)
   └─> etat_validation_interne = 'valide_par_hierarchie'
       └─> date_validation_interne = maintenant
       └─> validated_by = user_id
       └─> date_facture = maintenant (si non définie)
       └─> Document NON modifiable ❌
       └─> Historique : action = 'validation_interne'

3. OPTIONNEL : ANNULATION (annuler)
   └─> etat_validation_interne = 'annule'
       └─> date_annulation = maintenant
       └─> annule_par = user_id
       └─> Document NON modifiable ❌
       └─> Historique : action = 'annulation'

4. OPTIONNEL : ARCHIVAGE (archiver)
   └─> etat_validation_interne = 'archive'
       └─> date_archivage = maintenant
       └─> archive_par = user_id
       └─> Document NON modifiable ❌
       └─> Historique : action = 'archivage'
```

### **Workflow DEVIS**

```
1. CRÉATION
   └─> etat_validation_interne = 'brouillon'
   └─> etat_validation_externe = 'en_attente'
       └─> Document modifiable ✅

2. VALIDATION INTERNE (validateInterne)
   └─> etat_validation_interne = 'valide_par_hierarchie'
       └─> date_validation_interne = maintenant
       └─> validated_by = user_id
       └─> Document NON modifiable ❌
       └─> Historique : action = 'validation_interne'
       
   └─> ENVOI AU CLIENT (envoyerDevis) - À IMPLÉMENTER
       └─> statut_envoie_devis = 'envoye'
       └─> date_envoi_devis = maintenant
       └─> envoye_devis_par = user_id
       └─> Historique : action = 'devis_envoye'

3. VALIDATION EXTERNE (validateExterne)
   └─> etat_validation_externe = 'valide_par_client' OU 'refuse'
       └─> date_validation_externe = maintenant
       └─> validation_externe_par = user_id
       └─> Document NON modifiable ❌
       └─> Historique : action = 'validation_externe'
       
   └─> SI VALIDÉ : Conversion possible en facture
       └─> convertToFacture() disponible

4. OPTIONNEL : ANNULATION (annuler)
   └─> etat_validation_interne = 'annule'
       └─> Document NON modifiable ❌

5. OPTIONNEL : ARCHIVAGE (archiver)
   └─> etat_validation_interne = 'archive'
       └─> Document NON modifiable ❌
```

---

## 🛡️ Règles Métier et Restrictions

### **1. Modification de Document**

**Condition :** Un document ne peut être modifié QUE si :
- **Facture** : `etat_validation_interne === 'brouillon'`
- **Devis** : `etat_validation_interne === 'brouillon'` OU `statut_envoie_devis === 'en_attente'`

**Vérification dans :** `FactureModificationService::update()`

```php
// Si document validé/annulé/archivé → Exception
if (!$canBeModified) {
    throw new \Exception('Document ne peut pas être modifié...');
}
```

### **2. Validation Interne**

**Conditions :**
- ✅ Document doit exister
- ✅ Document doit être en `brouillon` (logiquement, mais pas vérifié explicitement dans le code actuel)
- ✅ Utilisateur authentifié

**Actions effectuées :**
- Met à jour `etat_validation_interne` → `valide_par_hierarchie`
- Enregistre `date_validation_interne` = maintenant
- Enregistre `validated_by` = user_id
- **Pour factures uniquement** : Si `date_facture` est vide, la définit à aujourd'hui
- Log dans `historique_factures` avec action = `validation_interne`

**Endpoint :** `POST /comptabilite/factures/{id}/validate-interne`

### **3. Validation Externe**

**Conditions :**
- ✅ Document doit être de type `proforma` (devis)
- ✅ État doit être `'valide_par_client'` OU `'refuse'`
- ✅ Utilisateur authentifié

**Actions effectuées :**
- Met à jour `etat_validation_externe` → `valide_par_client` ou `refuse`
- Enregistre `date_validation_externe` = maintenant
- Enregistre `validation_externe_par` = user_id
- Log dans `historique_factures` avec action = `validation_externe`

**Endpoint :** `POST /comptabilite/factures/{id}/validate-externe`
**Body :**
```json
{
  "etat": "valide_par_client" // ou "refuse"
}
```

### **4. Annulation**

**Conditions :**
- ✅ Document doit exister
- ✅ Utilisateur authentifié

**Actions effectuées :**
- Met à jour `etat_validation_interne` → `annule`
- Enregistre `date_annulation` = maintenant
- Enregistre `annule_par` = user_id
- Log dans `historique_factures` avec action = `annulation`
- Raison optionnelle dans les données JSON

**Endpoint :** `POST /comptabilite/factures/{id}/annuler`
**Body (optionnel) :**
```json
{
  "raison": "Erreur de saisie"
}
```

### **5. Archivage**

**Conditions :**
- ✅ Document doit exister
- ✅ Utilisateur authentifié

**Actions effectuées :**
- Met à jour `etat_validation_interne` → `archive`
- Enregistre `date_archivage` = maintenant
- Enregistre `archive_par` = user_id
- Log dans `historique_factures` avec action = `archivage`

**Endpoint :** `POST /comptabilite/factures/{id}/archiver`

---

## 📝 Données Enregistrées dans l'Historique

### **Validation Interne**
```json
{
  "action": "validation_interne",
  "description": "Document validé par la hiérarchie",
  "validated_by": 5,
  "donnees": {
    "validated_by": 5
  }
}
```

### **Validation Externe**
```json
{
  "action": "validation_externe",
  "description": "Devis validé par le client", // ou "refusé"
  "etat": "valide_par_client", // ou "refuse"
  "validation_externe_par": 5,
  "donnees": {
    "etat": "valide_par_client",
    "validation_externe_par": 5
  }
}
```

### **Annulation**
```json
{
  "action": "annulation",
  "description": "Document annulé - Raison: Erreur de saisie",
  "raison": "Erreur de saisie",
  "annule_par": 5,
  "donnees": {
    "raison": "Erreur de saisie",
    "annule_par": 5
  }
}
```

### **Archivage**
```json
{
  "action": "archivage",
  "description": "Document archivé",
  "archive_par": 5,
  "donnees": {
    "archive_par": 5
  }
}
```

---

## 🎨 Implémentation Frontend (À FAIRE)

### **Actions à Ajouter dans `show.vue`**

#### **1. Bouton Validation Interne**
```vue
<UButton 
  v-if="facture.etat_validation_interne === 'brouillon'"
  @click="validateInterne"
  color="emerald"
>
  Valider par la hiérarchie
</UButton>
```

#### **2. Boutons Validation Externe (Devis uniquement)**
```vue
<template v-if="facture.type === 'proforma' && facture.etat_validation_interne === 'valide_par_hierarchie'">
  <UButton 
    v-if="facture.etat_validation_externe === 'en_attente'"
    @click="validateExterne('valide_par_client')"
    color="green"
  >
    Valider par le client
  </UButton>
  
  <UButton 
    v-if="facture.etat_validation_externe === 'en_attente'"
    @click="validateExterne('refuse')"
    color="red"
  >
    Refuser par le client
  </UButton>
</template>
```

#### **3. Bouton Annulation**
```vue
<UButton 
  v-if="facture.etat_validation_interne !== 'annule'"
  @click="showAnnulationDialog = true"
  color="red"
  variant="outline"
>
  Annuler
</UButton>
```

#### **4. Bouton Archivage**
```vue
<UButton 
  v-if="facture.etat_validation_interne === 'valide_par_hierarchie' && facture.etat_validation_interne !== 'archive'"
  @click="archiver"
  color="gray"
  variant="outline"
>
  Archiver
</UButton>
```

#### **5. Badges d'État**
```vue
<!-- Validation Interne -->
<UBadge 
  :color="getEtatValidationInterneColor(facture.etat_validation_interne)"
>
  {{ getEtatValidationInterneLabel(facture.etat_validation_interne) }}
</UBadge>

<!-- Validation Externe (Devis uniquement) -->
<UBadge 
  v-if="facture.type === 'proforma'"
  :color="getEtatValidationExterneColor(facture.etat_validation_externe)"
>
  {{ getEtatValidationExterneLabel(facture.etat_validation_externe) }}
</UBadge>
```

---

## 🔐 Contrôles d'Accès (À IMPLÉMENTER)

### **Questions à valider :**
1. Tous les utilisateurs peuvent-ils valider ? Ou seulement certains rôles ?
2. Qui peut annuler ? (Créateur uniquement ? Hiérarchie ?)
3. Qui peut archiver ? (Rôles spécifiques ?)

**Recommandation :**
- Validation interne : Rôle `manager` ou `admin`
- Validation externe : Rôle `client` (si interface client) ou `admin` (si simulée)
- Annulation : Créateur ou hiérarchie
- Archivage : Rôle `admin`

---

## 🚨 Points d'Attention

### **1. Vérifications Manquantes**
- ⚠️ **Validation Interne** : Ne vérifie pas si le document est déjà validé
- ⚠️ **Validation Externe** : Ne vérifie pas si la validation interne a été faite
- ⚠️ **Validation Externe** : Ne vérifie pas si le devis a été envoyé

**Recommandations :**
```php
// Dans validateInterne()
if ($facture->etat_validation_interne !== 'brouillon') {
    throw new \Exception('Document déjà validé ou dans un état non modifiable');
}

// Dans validateExterne()
if ($facture->etat_validation_interne !== 'valide_par_hierarchie') {
    throw new \Exception('La validation interne doit être effectuée avant la validation externe');
}

if ($facture->statut_envoie_devis !== 'envoye') {
    throw new \Exception('Le devis doit être envoyé avant validation externe');
}
```

### **2. Conversion Devis → Facture**
- Un devis peut être converti en facture si :
  - `etat_validation_externe === 'valide_par_client'`
  - OU `etat_validation_interne === 'valide_par_hierarchie'` (selon business rules)

### **3. Transaction Database**
- ✅ Toutes les actions utilisent `DB::transaction`
- ✅ Rollback en cas d'erreur
- ✅ Historique loggé après succès

---

## 📋 Checklist d'Implémentation Frontend

- [ ] Créer les méthodes dans le store (`facture.ts`)
  - [ ] `validateInterne(id)`
  - [ ] `validateExterne(id, etat)`
  - [ ] `annuler(id, raison?)`
  - [ ] `archiver(id)`

- [ ] Ajouter les boutons dans `show.vue`
  - [ ] Bouton validation interne (conditionnel)
  - [ ] Boutons validation externe (devis uniquement)
  - [ ] Bouton annulation
  - [ ] Bouton archivage

- [ ] Créer les dialogs/modals
  - [ ] Dialog de confirmation pour validation interne
  - [ ] Dialog de confirmation pour validation externe
  - [ ] Dialog d'annulation avec champ raison

- [ ] Afficher les badges d'état
  - [ ] Badge validation interne
  - [ ] Badge validation externe (devis)
  - [ ] Indicateurs visuels (couleurs)

- [ ] Afficher l'historique de validation
  - [ ] Liste des validations dans un onglet
  - [ ] Date, utilisateur, description

- [ ] Gérer les erreurs
  - [ ] Messages d'erreur explicites
  - [ ] Notifications de succès

- [ ] Tests
  - [ ] Test validation interne facture
  - [ ] Test validation interne devis
  - [ ] Test validation externe devis
  - [ ] Test annulation
  - [ ] Test archivage
  - [ ] Test restrictions (ne pas pouvoir modifier après validation)

---

## 🎯 Résumé Exécutif

**Workflow principal :**
1. **Création** → `brouillon` (modifiable)
2. **Validation Interne** → `valide_par_hierarchie` (non modifiable)
3. **Pour devis** : **Envoi au client** → `en_attente` (client)
4. **Pour devis** : **Validation Externe** → `valide_par_client` ou `refuse`
5. **Optionnel** : **Conversion en facture** (si devis validé)
6. **Optionnel** : **Annulation** ou **Archivage** à tout moment (après validation)

**Endpoints disponibles :**
- ✅ `POST /comptabilite/factures/{id}/validate-interne` (Backend prêt)
- ✅ `POST /comptabilite/factures/{id}/validate-externe` (Backend prêt)
- ✅ `POST /comptabilite/factures/{id}/annuler` (Backend prêt)
- ✅ `POST /comptabilite/factures/{id}/archiver` (Backend prêt)

**État actuel :**
- ✅ Backend complet et fonctionnel
- ✅ Historique implémenté
- ❌ Frontend non implémenté (endpoints non utilisés)
- ❌ Vérifications de workflow à renforcer (voir Points d'Attention)

---

*Document créé le: Décembre 2024*
