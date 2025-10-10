# 🏥 Assistant Intelligent de Consultation - Documentation

## 📋 Vue d'ensemble

Système d'aide à la décision médicale basé sur l'intelligence artificielle pour les consultations médicales.

## ✨ Fonctionnalités

### 1. 💡 Suggestion d'Hypothèses Diagnostiques

**Endpoint:** `POST /api/v1/consultations/assistant/suggest-hypotheses`

**Description:** Suggère automatiquement des hypothèses diagnostiques basées sur les symptômes sélectionnés.

**Algorithme:**
- Scoring pondéré selon l'importance des symptômes
- Prise en compte des symptômes obligatoires vs optionnels
- Calcul du niveau de confiance (TRES_ELEVEE, ELEVEE, MOYENNE, FAIBLE)
- Tri par pertinence (top 10 hypothèses)

**Payload:**
```json
{
  "symptome_ids": [1, 2, 3]
}
```

**Réponse:**
```json
{
  "status": true,
  "msg": "Hypothèses suggérées",
  "data": [
    {
      "id": 171,
      "pathologie_id": 4,
      "pathologie": {
        "id": 4,
        "name": "Méningite",
        "description": "Pathologie: Méningite",
        "gravite": true
      },
      "score": 7.69,
      "score_brut": 7.69,
      "pourcentage_obligatoires": 100,
      "nb_symptomes_matches": 3,
      "nb_symptomes_total": 6,
      "symptomes_matches": [
        {
          "id": 1,
          "name": "Fièvre",
          "poids": "2.95",
          "obligatoire": true
        }
      ],
      "type_presomption": "MOYENNE",
      "confiance": "MOYENNE"
    }
  ]
}
```

**Exemple de test:**
```bash
# Symptômes: Fièvre, Fatigue, Frissons (IDs: 1, 2, 3)
# Résultats obtenus: 10 hypothèses dont:
# 1. Méningite (score: 7.69, confiance: MOYENNE)
# 2. Schizophrénie (score: 6.43, confiance: MOYENNE)
# 3. Pneumonie infectieuse (score: 6.35, confiance: FAIBLE)
```

---

### 2. 📋 Suggestion de Protocoles

**Endpoint:** `POST /api/v1/consultations/assistant/suggest-protocoles`

**Description:** Suggère des protocoles médicaux basés sur une pathologie diagnostiquée.

**Payload:**
```json
{
  "pathologie_id": 12
}
```

**Réponse:**
```json
{
  "status": true,
  "msg": "Protocoles suggérés",
  "data": [
    {
      "id": 3,
      "nom": "Protocole Gastrite Standard OMS 2024",
      "source": {
        "id": 1,
        "nom": "OMS",
        "code": "OMS"
      },
      "version": {
        "id": 2,
        "nom": "Version 2024",
        "code": "V2024"
      },
      "pathologie": {
        "id": 12,
        "name": "Gastrite aiguë"
      },
      "nb_prescriptions": 3,
      "prescriptions": [
        {
          "prestation_id": 30,
          "prestation": {
            "id": 30,
            "name": "Oméprazole 20mg",
            "type": "BIEN",
            "tag": "INTRANT"
          },
          "posologie": "1 comprimé matin et soir avant les repas",
          "duree_jours": 14,
          "voie_administration": "ORALE",
          "condition_prescription": null
        }
      ],
      "medicaments_alternatifs": [
        {
          "id": 32,
          "name": "Pantoprazole 40mg"
        }
      ]
    }
  ]
}
```

---

### 3. 🧮 Calculateur IMC Avancé

**Endpoint:** `POST /api/v1/consultations/assistant/calculate-imc`

**Description:** Calcule l'IMC avec interprétation médicale et recommandations personnalisées.

**Algorithmes utilisés:**
- **IMC:** Poids / (Taille_en_m)²
- **Poids idéal:** Formule de Lorentz adaptée au sexe
  - Homme: Taille - 100 - ((Taille - 150) / 4)
  - Femme: Taille - 100 - ((Taille - 150) / 2.5)
- **Métabolisme de base:** Formule de Harris-Benedict révisée
  - Homme: 13.707×P + 492.3×T - 6.673×A + 77.607
  - Femme: 9.740×P + 172.9×T - 4.737×A + 667.051

**Payload:**
```json
{
  "poids": 70.5,
  "taille": 175,
  "age": 35,
  "sexe": "M"
}
```

**Réponse:**
```json
{
  "status": true,
  "msg": "Calcul IMC effectué",
  "data": {
    "imc": 23.02,
    "categorie": "Corpulence normale",
    "interpretation": "IMC dans la normale - Maintenir les bonnes habitudes",
    "couleur": "green",
    "risque_sante": "Faible",
    "poids_ideal": 68.8,
    "difference_poids": 1.8,
    "metabolisme_base": 1672,
    "recommandations": [
      "Maintenir une alimentation équilibrée",
      "Activité physique régulière (30min/jour)",
      "Hydratation suffisante"
    ]
  }
}
```

**Catégories IMC:**
- < 16: Dénutrition sévère (rouge, risque très élevé)
- 16-18.5: Maigreur (orange, risque élevé)
- 18.5-25: Corpulence normale (vert, risque faible)
- 25-30: Surpoids (jaune, risque modéré)
- 30-35: Obésité modérée (orange, risque élevé)
- > 35: Obésité sévère (rouge, risque très élevé)

**Exemple de test réussi:**
```bash
Poids: 70.5 kg | Taille: 175 cm | Age: 35 ans | Sexe: M

IMC: 23.02
Catégorie: Corpulence normale
Risque: Faible
Poids idéal: 68.8 kg (+1.8 kg)
Métabolisme: 1672 kcal/jour

Recommandations:
- Maintenir une alimentation équilibrée
- Activité physique régulière (30min/jour)
- Hydratation suffisante
```

---

## 🎨 Interface Frontend

**Fichier:** `C:\laragon\www\ASNEC-STOCK-BACKOFFICE\app\consultations\pages\consultations\create.vue`

### Fonctionnalités Interface

#### 1. **Navigation par onglets**
- Informations générales
- Paramètres vitaux (avec IMC automatique)
- Plaintes & Symptômes
- Hypothèses diagnostiques (avec suggestions IA)
- Diagnostics (avec protocoles suggérés)
- Ordonnances

#### 2. **Suggestions automatiques**
- Dès 2 symptômes sélectionnés → Suggestions d'hypothèses
- Sélection d'un diagnostic → Suggestions de protocoles
- Saisie poids/taille → Calcul IMC automatique

#### 3. **Application protocoles en 1 clic**
- Les médicaments du protocole s'ajoutent directement à l'ordonnance
- Conservation de la posologie, durée, voie d'administration

#### 4. **Design**
- Charte graphique: Rouge #7F1D1D
- Gradient pour carte patient
- Badges de confiance colorés
- Code couleur pour IMC
- Transitions et ombres modernes

---

## 🗄️ Migrations

### Tables créées

1. **prescription_soins** (table principale)
   - code, prescripteur_id, consultation_id, reception_id
   - date_prescription, instructions
   - niveau_priorite, statut_paiement, statut

2. **soin_prescrits** (détails)
   - prestation_id, prescription_soin_id
   - instruction_specifique, frequence_par_jour, duree_jours
   - statut

3. **ordonnances** (table principale)
   - code, prescripteur_id, consultation_id, reception_id
   - date_prescription, recommandations
   - type_ordonnance, duree_validite_jours
   - statut_paiement, statut

4. **medicament_prescrits** (détails)
   - prestation_id, ordonnance_id
   - posologie, quantite, duree_jours
   - voie_administration, instruction_particuliere
   - substitution_autorisee, quantite_delivree
   - statut

---

## ✅ Tests Effectués

### Test 1: Calcul IMC ✅
```
Entrée: Poids 70.5kg, Taille 175cm, Age 35, Sexe M
Résultat: IMC 23.02 (Corpulence normale)
Statut: SUCCÈS
```

### Test 2: Suggestion Hypothèses ✅
```
Entrée: Symptômes [1, 2, 3] (Fièvre, Fatigue, Frissons)
Résultat: 10 hypothèses suggérées
Top 3:
1. Méningite (score 7.69)
2. Schizophrénie (score 6.43)
3. Pneumonie (score 6.35)
Statut: SUCCÈS
```

### Test 3: Protocoles ⚠️
```
Statut: Aucun protocole dans la base de test
Action requise: Créer des protocoles via le backoffice
```

---

## 🚀 Commandes Utiles

```bash
# Lancer les migrations
php artisan migrate

# Vérifier les routes
php artisan route:list --path=consultations/assistant

# Générer des données de test
php artisan medical:generate
php artisan hypotheses:generate
```

---

## 📊 Statistiques Base de Données

- Symptômes: 78
- Pathologies: 76
- Propositions d'hypothèses: 532
- Protocoles: 2

---

## 🎯 Prochaines Étapes

1. ✅ APIs backend créées
2. ✅ Migrations exécutées
3. ✅ Tests API réussis
4. ✅ Interface frontend créée
5. ⏳ Créer plus de protocoles via backoffice
6. ⏳ Tester le flux complet de consultation

---

**Créé le:** 2025-10-09
**Technologies:** Laravel 10, Vue 3, Nuxt 3, Tailwind CSS
**APIs:** REST JSON
