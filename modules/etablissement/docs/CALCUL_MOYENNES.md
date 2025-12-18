# Documentation - Système de Calcul des Moyennes

## Table des matières
1. [Vue d'ensemble](#vue-densemble)
2. [Concepts de base](#concepts-de-base)
3. [Formules de calcul](#formules-de-calcul)
4. [Gestion des absences](#gestion-des-absences)
5. [Architecture technique](#architecture-technique)
6. [Flux de données](#flux-de-données)
7. [Exemples de calcul](#exemples-de-calcul)

---

## Vue d'ensemble

Le système de calcul des moyennes implémente une **formule pédagogique stricte** sans pondération arbitraire. Chaque note (devoir ou composition) a un poids égal dans le calcul de la moyenne de la matière.

### Principes fondamentaux
- ✅ **Égalité des notes** : Devoirs et compositions ont le même poids
- ✅ **Transparence** : Formule simple et compréhensible
- ✅ **Traçabilité** : Données figées dans les bulletins officiels
- ✅ **Gestion des absences** : Distinction entre absences justifiées et non justifiées

---

## Concepts de base

### 1. Évaluations

Une **évaluation** représente un contrôle de connaissances. Elle possède les attributs suivants:

```php
// Table: evaluations
- id                   : Identifiant unique
- libelle              : Nom de l'évaluation (ex: "Devoir 1", "Composition 1er trimestre")
- type                 : 'devoir' ou 'composition'
- matiere_id           : Matière concernée
- classe_id            : Classe concernée
- periode_id           : Période (trimestre/semestre)
- annee_scolaire_id    : Année scolaire
- date_evaluation      : Date du contrôle
- note_sur             : Barème (ex: 20, 10, 5)
- actif                : true/false
```

**Types d'évaluation:**
- **Devoir** : Contrôle continu (plusieurs devoirs par période)
- **Composition** : Examen de fin de période (généralement un seul par matière)

### 2. Notes

Une **note** représente le résultat d'un élève à une évaluation.

```php
// Table: notes
- id              : Identifiant unique
- evaluation_id   : Lien vers l'évaluation
- eleve_id        : Élève concerné
- note            : Note obtenue (peut être null)
- absence         : true/false - L'élève était-il absent ?
- justifiee       : true/false - L'absence est-elle justifiée ?
```

**États possibles:**
1. **Note présente** : `note` remplie, `absence = false`
2. **Absence non justifiée** : `absence = true`, `justifiee = false` → Note = 0
3. **Absence justifiée** : `absence = true`, `justifiee = true` → Exclu du calcul

### 3. Matières et Coefficients

Chaque matière possède un coefficient qui varie selon le niveau scolaire.

```php
// Table: niveaux_matieres
- id           : Identifiant unique
- niveau_id    : Niveau scolaire (6ème, 5ème, etc.)
- matiere_id   : Matière (Maths, Français, etc.)
- coefficient  : Poids de la matière (ex: 2, 1.5, 1)
```

---

## Formules de calcul

### 1. Moyenne d'une matière

**Formule stricte (sans pondération):**

```
Moyenne_Matière = (Somme_Notes_Devoirs + Note_Composition) / (Nombre_Devoirs + 1)
```

**Cas particuliers:**

| Situation | Formule |
|-----------|---------|
| Devoirs + Composition | `(somme_devoirs + composition) / (nb_devoirs + 1)` |
| Composition uniquement | `composition` |
| Devoirs uniquement | `somme_devoirs / nb_devoirs` |
| Aucune note | Matière exclue du bulletin |

**Exemple:**
```
Mathématiques:
- Devoir 1: 15/20
- Devoir 2: 12/20
- Composition: 14/20

Moyenne = (15 + 12 + 14) / (2 + 1) = 41 / 3 = 13.67/20
```

### 2. Points de la matière

```
Points_Matière = Moyenne_Matière × Coefficient
```

**Exemple:**
```
Mathématiques:
- Moyenne: 13.67/20
- Coefficient: 2

Points = 13.67 × 2 = 27.34 points
```

### 3. Moyenne générale

```
Moyenne_Générale = Somme_Points / Somme_Coefficients
```

**Exemple complet:**

| Matière | Moyenne | Coefficient | Points |
|---------|---------|-------------|--------|
| Mathématiques | 13.67 | 2 | 27.34 |
| Français | 14.00 | 2 | 28.00 |
| Histoire-Géo | 15.00 | 1.5 | 22.50 |
| Anglais | 12.00 | 1 | 12.00 |
| **Total** | - | **6.5** | **89.84** |

```
Moyenne_Générale = 89.84 / 6.5 = 13.82/20
```

### 4. Rang dans la classe

```
Rang = Position de l'élève après tri décroissant des moyennes générales
Effectif = Nombre total d'élèves dans la classe
```

Le rang est calculé **après** avoir calculé la moyenne de tous les élèves de la classe.

### 5. Moyenne de classe par matière

```
Moyenne_Classe_Matière = Somme(Moyennes_Élèves_Matière) / Nombre_Élèves
```

Utilise la **même formule** que la moyenne individuelle pour chaque élève, puis fait la moyenne des résultats.

---

## Gestion des absences

### Règles de traitement

| Type | Absence Justifiée | Absence Non Justifiée |
|------|-------------------|----------------------|
| **Devoir** | ❌ Exclu du calcul | ✅ Note = 0 (inclus) |
| **Composition** | ❌ Exclu du calcul | ✅ Note = 0 (inclus) |

### Impact sur le calcul

**Exemple avec absence justifiée:**
```
Mathématiques:
- Devoir 1: 15/20
- Devoir 2: Absent justifié ❌ (exclu)
- Composition: 14/20

Moyenne = (15 + 14) / (1 + 1) = 29 / 2 = 14.50/20
```

**Exemple avec absence non justifiée:**
```
Mathématiques:
- Devoir 1: 15/20
- Devoir 2: Absent non justifié (note = 0) ✅
- Composition: 14/20

Moyenne = (15 + 0 + 14) / (2 + 1) = 29 / 3 = 9.67/20
```

### Code de détection

```php
// Dans BulletinService.php
if ($note->absence) {
    if ($note->justifiee) {
        // Absence justifiée → exclure du calcul
        continue;
    } else {
        // Absence non justifiée → note = 0
        $noteNormalisee = 0;
    }
}
```

---

## Architecture technique

### Fichiers principaux

```
modules/etablissement/src/
├── App/
│   ├── Services/
│   │   └── BulletinService.php           # Logique de calcul
│   ├── Http/Controllers/
│   │   └── BulletinController.php        # API endpoints
│   └── Models/
│       ├── Bulletin.php                   # Bulletin sauvegardé
│       ├── BulletinNote.php              # Notes figées du bulletin
│       ├── Evaluation.php                # Évaluations
│       ├── Note.php                      # Notes des élèves
│       ├── Inscription.php               # Inscriptions élèves
│       └── NiveauMatiere.php             # Coefficients par niveau
└── database/migrations/
    ├── create_bulletins_table.php
    └── create_bulletin_notes_table.php
```

### Classes et méthodes clés

#### BulletinService.php

**Méthode principale:**
```php
public function generateBulletin(
    int $eleveId,
    int $periodeId,
    ?int $anneeScolaireId = null
): array
```

Génère les données complètes d'un bulletin (calcul temps réel).

**Retourne:**
```php
[
    'eleve' => [...],              // Informations élève
    'classe' => [...],             // Informations classe
    'periode' => [...],            // Période
    'annee_scolaire' => [...],     // Année scolaire
    'moyennes_par_matiere' => [], // Moyennes par matière
    'moyenne_generale' => 13.82,  // Moyenne générale
    'rang' => 5,                   // Rang
    'effectif' => 30,              // Effectif classe
    'date_emission' => '2025-12-18'
]
```

**Méthodes de calcul:**

```php
// Calcul des moyennes par matière
public function calculateMoyennesByMatiere(
    int $eleveId,
    int $periodeId,
    ?int $anneeScolaireId = null
): array

// Calcul de la moyenne générale
public function calculateMoyenneGenerale(
    int $eleveId,
    int $periodeId,
    ?int $anneeScolaireId = null
): float

// Calcul du rang
public function calculateRang(
    int $eleveId,
    int $periodeId,
    ?int $anneeScolaireId = null
): array

// Calcul de la moyenne de classe par matière (privée)
private function calculateMoyenneClasseByMatiere(
    int $classeId,
    int $matiereId,
    int $periodeId,
    int $anneeScolaireId
): float
```

#### BulletinController.php

**Endpoints API:**

```php
// Preview (calcul temps réel sans sauvegarde)
GET /api/etablissement/bulletins/preview/eleve/{eleveId}/periode/{periodeId}
GET /api/etablissement/bulletins/preview/classe/{classeId}/periode/{periodeId}

// Génération (sauvegarde en BDD)
POST /api/etablissement/bulletins/generer
POST /api/etablissement/bulletins/generer/classe

// CRUD bulletins
GET    /api/etablissement/bulletins           # Liste
GET    /api/etablissement/bulletins/{id}      # Détails
PUT    /api/etablissement/bulletins/{id}/appreciation
POST   /api/etablissement/bulletins/{id}/valider
DELETE /api/etablissement/bulletins/{id}
```

---

## Flux de données

### 1. Calcul d'un bulletin (Preview)

```
┌─────────────┐
│   Frontend  │
│  (Vue.js)   │
└──────┬──────┘
       │ GET /preview/eleve/{id}/periode/{id}
       ↓
┌──────────────────────┐
│ BulletinController   │
│   preview()          │
└──────┬───────────────┘
       │ generateBulletin()
       ↓
┌────────────────────────────────────┐
│ BulletinService                    │
│                                    │
│ 1. Récupérer inscription élève     │
│ 2. calculateMoyennesByMatiere()    │
│    ├─ Récupérer notes              │
│    ├─ Normaliser sur /20           │
│    ├─ Séparer devoirs/composition  │
│    ├─ Exclure absences justifiées  │
│    ├─ Appliquer formule            │
│    └─ Calculer points              │
│ 3. calculateMoyenneGenerale()      │
│ 4. calculateRang()                 │
│    └─ Calculer moyenne de tous     │
│       les élèves de la classe      │
└────────┬───────────────────────────┘
         │ Retour JSON
         ↓
┌─────────────────┐
│ Frontend affiche│
│  le bulletin    │
└─────────────────┘
```

### 2. Génération officielle

```
┌─────────────┐
│   Frontend  │
└──────┬──────┘
       │ POST /generer
       ↓
┌──────────────────────┐
│ BulletinController   │
│   generer()          │
└──────┬───────────────┘
       │
       ├─ 1. Vérifier pas de bulletin existant
       ├─ 2. generateBulletin() (calcul)
       │
       ├─ 3. DB::transaction()
       │    ├─ Créer Bulletin (snapshot élève)
       │    ├─ Créer BulletinNote (une par matière)
       │    ├─ Auto-générer numero_bulletin
       │    └─ Auto-générer hash_verification
       │
       └─ 4. Retourner bulletin créé
```

### 3. Normalisation des notes

Toutes les notes sont **normalisées sur /20** avant calcul:

```php
// Exemple: Note de 8/10
$noteNormalisee = ($note->note / $note->evaluation->note_sur) * 20;
// = (8 / 10) * 20 = 16/20
```

---

## Exemples de calcul

### Exemple 1: Élève avec notes complètes

**Données:**
```
Mathématiques (coef: 2):
- Devoir 1: 15/20
- Devoir 2: 12/20
- Composition: 14/20

Français (coef: 2):
- Devoir 1: 13/20
- Devoir 2: 14/20
- Composition: 15/20
```

**Calculs:**
```
Mathématiques:
  Moyenne = (15 + 12 + 14) / 3 = 13.67/20
  Points = 13.67 × 2 = 27.34

Français:
  Moyenne = (13 + 14 + 15) / 3 = 14.00/20
  Points = 14.00 × 2 = 28.00

Moyenne générale = (27.34 + 28.00) / (2 + 2) = 13.84/20
```

### Exemple 2: Avec absence justifiée

**Données:**
```
Histoire (coef: 1.5):
- Devoir 1: 16/20
- Devoir 2: Absent justifié ❌
- Composition: 14/20
```

**Calcul:**
```
Histoire:
  Moyenne = (16 + 14) / 2 = 15.00/20  (devoir 2 exclu)
  Points = 15.00 × 1.5 = 22.50
```

### Exemple 3: Avec absence non justifiée

**Données:**
```
Anglais (coef: 1):
- Devoir 1: 14/20
- Devoir 2: Absent non justifié → 0/20
- Composition: 12/20
```

**Calcul:**
```
Anglais:
  Moyenne = (14 + 0 + 12) / 3 = 8.67/20
  Points = 8.67 × 1 = 8.67
```

### Exemple 4: Note sur barème différent

**Données:**
```
Sciences (coef: 1.5):
- Devoir 1: 7/10 (barème /10)
- Devoir 2: 8/10
- Composition: 28/40 (barème /40)
```

**Calcul avec normalisation:**
```
Sciences:
  Devoir 1 normalisé = (7/10) × 20 = 14/20
  Devoir 2 normalisé = (8/10) × 20 = 16/20
  Composition normalisée = (28/40) × 20 = 14/20

  Moyenne = (14 + 16 + 14) / 3 = 14.67/20
  Points = 14.67 × 1.5 = 22.00
```

---

## Workflow complet

### Phase 1: Saisie des évaluations et notes

```
1. Enseignant crée une évaluation
   → Table: evaluations (type, matiere_id, classe_id, periode_id, note_sur)

2. Enseignant saisit les notes des élèves
   → Table: notes (evaluation_id, eleve_id, note, absence, justifiee)

3. Notes visibles dans le module "Évaluations"
```

### Phase 2: Preview des bulletins

```
1. Direction/Enseignant accède à "Générer des bulletins"
2. Sélectionne classe + période
3. Clique sur "Prévisualiser"
   → API: GET /preview/classe/{id}/periode/{id}
   → Service calcule en temps réel pour tous les élèves
   → Retourne tableau trié par moyenne décroissante

4. Direction vérifie:
   - Moyennes correctes
   - Rangs cohérents
   - Pas d'erreurs
```

### Phase 3: Génération officielle

```
1. Direction clique sur "Générer les bulletins"
   → Confirmation obligatoire (irréversible)

2. API: POST /generer/classe
   → Pour chaque élève:
      a. Calcul des données (BulletinService)
      b. Création Bulletin (snapshot élève)
      c. Création BulletinNote (snapshot notes)
      d. Génération numero_bulletin (BULL-2025-001)
      e. Génération hash_verification (QR code)

3. Bulletins sauvegardés en BDD
   → Status: 'brouillon'
```

### Phase 4: Consultation et validation

```
1. Consultation dans "Bulletins - Liste"
   → Filtres: classe, période, statut

2. Ouverture bulletin individuel
   → Affichage formaté pour impression
   → QR code de vérification

3. Validation par directeur
   → PUT /bulletins/{id}/valider
   → Status: 'brouillon' → 'valide'
   → Date de validation enregistrée

4. Distribution
   → Impression PDF
   → Status: 'valide' → 'distribue'
   → Impossible de modifier après distribution
```

---

## Règles métier importantes

### ✅ À FAIRE
- Toujours normaliser les notes sur /20
- Exclure les absences justifiées du calcul
- Figer les données dans les bulletins officiels
- Générer un numéro unique pour chaque bulletin
- Calculer le rang après toutes les moyennes

### ❌ À NE PAS FAIRE
- Ne jamais pondérer différemment devoirs et compositions
- Ne pas modifier un bulletin "distribué"
- Ne pas recalculer un bulletin sauvegardé (données figées)
- Ne pas utiliser de coefficients arbitraires dans la formule

---

## Évolutions futures possibles

1. **Mentions automatiques**
   - Très Bien (≥16), Bien (≥14), Assez Bien (≥12), Passable (≥10)

2. **Observations par matière**
   - Commentaires des enseignants
   - Niveau de l'élève (excellent, bon, moyen, insuffisant)

3. **Export PDF**
   - Template personnalisé par établissement
   - Logo, en-tête, pied de page

4. **Statistiques de classe**
   - Moyenne de classe par matière
   - Graphiques de distribution

5. **Historique des bulletins**
   - Comparaison trimestre N vs N-1
   - Évolution sur l'année

---

## Support et contact

Pour toute question sur le système de calcul des moyennes:
- **Documentation technique**: Ce fichier
- **Code source**: `modules/etablissement/src/App/Services/BulletinService.php`
- **Tests**: À implémenter dans `tests/Feature/BulletinTest.php`

---

**Dernière mise à jour**: 18 décembre 2025
**Version**: 1.0.0
**Auteur**: Équipe ASNEC ERP
