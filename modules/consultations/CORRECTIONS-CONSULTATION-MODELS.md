# Corrections des Modèles de Consultation

## Date: 12 Octobre 2025

## Problèmes Identifiés et Résolus

### 1. ❌ Bug dans ConsultationService.php (Ligne 570)
**Problème:** Variable `$reception` non définie dans la méthode `updateConsultation`
```php
'parent_id' => $reception->admission->consultation_id ?? null,
```

**Solution:** Ajout de la récupération de la réception avant son utilisation
```php
// Récupérer la réception si un reception_id est fourni
$reception = null;
if (isset($data['reception_id'])) {
    $reception = Reception::find($data['reception_id']);
}
// ...
'parent_id' => $reception?->admission?->consultation_id ?? $consultation->parent_id,
```

### 2. ❌ Imports Incorrects dans les Modèles

**Fichiers affectés:**
- `Ordonnance.php`
- `PrescriptionExamen.php`
- `PrescriptionSoin.php`

**Problème:** Imports incorrects
```php
use Asnec\Referentiels\App\Models\Agent;  // ❌ Incorrect
use Asnec\Reception\App\Models\Reception;  // ❌ Incorrect
```

**Solution:** Correction des imports
```php
use App\Models\Agent;  // ✅ Correct
use Asnec\Raa\App\Models\Reception;  // ✅ Correct
```

### 3. ❌ Modèle Doublon: Consultations.php

**Problème:** Le modèle `Consultations.php` était un doublon inutile référençant une table `consultationss` (avec double 's') créée par erreur.

**Solution:** 
- ✅ Suppression du modèle `modules/consultations/src/App/Models/Consultations.php`
- ✅ Suppression du contrôleur `modules/consultations/src/App/Http/Controllers/ConsultationsController.php` qui utilisait ce modèle

**Note:** La migration `2025_09_20_091849_create_consultationss_table.php` existe toujours mais n'est plus utilisée. Elle peut être supprimée lors d'un nettoyage ultérieur si elle n'a pas été exécutée en production.

### 4. ❌ Modèle Obsolète: OrdonanceConsultation.php

**Problème:** Le modèle `OrdonanceConsultation.php` était obsolète. Il a été remplacé par la nouvelle structure `Ordonnances` → `MedicamentPrescrit`.

**Solution:**
- ✅ Suppression du modèle `modules/consultations/src/App/Models/OrdonanceConsultation.php`
- ✅ Mise à jour des relations dans `Prestation.php`:
  - Suppression de la relation `ordonance()` → `OrdonanceConsultation`
  - Suppression de la relation `prescription_soins()` → `PrescriptionSoin`
  - Ajout de `soinPrescrits()` → `SoinPrescrit`
  - Ajout de `medicamentPrescrits()` → `MedicamentPrescrit`
  - Ajout de `examenPrescrits()` → `ExamenPrescrit`

### 5. ✅ Mise à Jour du Modèle Prestation

**Anciennes relations:**
```php
public function prescription_soins()
{
    return $this->hasMany(PrescriptionSoin::class, "prestation_id");
}

public function ordonance()
{
    return $this->hasMany(OrdonanceConsultation::class, "prestation_id");
}
```

**Nouvelles relations:**
```php
public function soinPrescrits()
{
    return $this->hasMany(SoinPrescrit::class, "prestation_id");
}

public function medicamentPrescrits()
{
    return $this->hasMany(MedicamentPrescrit::class, "prestation_id");
}

public function examenPrescrits()
{
    return $this->hasMany(ExamenPrescrit::class, "prestation_id");
}
```

## Structure Actuelle des Relations

### Consultation (Modèle Parent)
- `parametreVitaux` (HasOne)
- `prescriptionSoins` (HasMany) → PrescriptionSoin
- `prescriptionExamens` (HasMany) → PrescriptionExamen
- `ordonnances` (HasMany) → Ordonnance
- `diagnostiques` (HasMany) → DiagnostiqueConsultation
- `hypotheses` (HasMany) → HypotheseConsultation
- `plaintes` (HasMany) → PlainteConsultation
- `symptomes` (HasMany) → SymptomeConsultation
- `references` (HasMany) → Reference
- `files` (BelongsToMany) → File
- `parent` (BelongsTo) → Consultation
- `children` (HasMany) → Consultation

### Structure Hiérarchique des Prescriptions

#### Prescriptions de Soins
```
PrescriptionSoin (Parent)
└── SoinPrescrit (Enfants)
    └── Prestation
```

#### Prescriptions d'Examens
```
PrescriptionExamen (Parent)
└── ExamenPrescrit (Enfants)
    └── Prestation
```

#### Ordonnances
```
Ordonnance (Parent)
└── MedicamentPrescrit (Enfants)
    └── Prestation
```

## Fichiers Modifiés

1. ✅ `modules/consultations/src/App/Services/ConsultationService.php`
2. ✅ `modules/consultations/src/App/Models/Ordonnance.php`
3. ✅ `modules/consultations/src/App/Models/PrescriptionExamen.php`
4. ✅ `modules/consultations/src/App/Models/PrescriptionSoin.php`
5. ✅ `modules/referentiels/src/App/Models/Prestation.php`

## Fichiers Supprimés

1. ❌ `modules/consultations/src/App/Models/Consultations.php`
2. ❌ `modules/consultations/src/App/Models/OrdonanceConsultation.php`
3. ❌ `modules/consultations/src/App/Http/Controllers/ConsultationsController.php`

## Vérifications Effectuées

- ✅ Aucune erreur de linting détectée
- ✅ Les routes sont correctes et utilisent le bon contrôleur
- ✅ Toutes les relations entre modèles sont cohérentes
- ✅ Les imports sont corrects dans tous les modèles

## Notes Importantes

1. **Migration `consultationss`**: La migration `2025_09_20_091849_create_consultationss_table.php` existe toujours mais n'est plus utilisée. Elle peut être supprimée lors d'un nettoyage futur.

2. **Migration `ordonance_consultation`**: La migration `2025_03_21_143224_create_ordonance_consultation_table.php` a été remplacée par `2025_10_09_000003_recreate_ordonnance_consultation_table.php` qui crée la nouvelle structure.

3. **Compatibilité**: Si du code existant utilise les anciennes relations (`ordonance()`, `prescription_soins()`), il devra être mis à jour pour utiliser les nouvelles relations.

### 6. ❌ Champ Manquant: niveau_priorite dans prescription_soins

**Problème:** Le service `ConsultationService` utilisait le champ `niveau_priorite` pour les prescriptions de soins, mais ce champ n'existait pas dans la migration de la table.

**Solution:**
- ✅ Création d'une nouvelle migration `2025_10_12_113046_add_niveau_priorite_to_prescription_soins_table.php`
- ✅ Ajout du champ `niveau_priorite` avec les valeurs possibles: 'NORMAL', 'URGENT', 'TRES_URGENT'
- ✅ Migration exécutée avec succès

```php
$table->enum('niveau_priorite', ['NORMAL', 'URGENT', 'TRES_URGENT'])
    ->default('NORMAL')
    ->after('instructions');
```

## Recommandations

1. **Tester la méthode `show`**: Vérifier que `getConsultationById()` fonctionne correctement avec toutes les relations imbriquées.

2. **Vérifier les performances**: Les relations imbriquées dans `$relations` sont nombreuses. Considérer l'utilisation de la pagination et du lazy loading si nécessaire.

3. **Nettoyer les migrations**: Lors d'un prochain déploiement, envisager de supprimer les migrations obsolètes qui ne sont plus utilisées.

4. **Documentation**: Mettre à jour la documentation API si les noms de relations ont changé.

## Conclusion

Tous les problèmes identifiés ont été corrigés. Le système de consultation devrait maintenant fonctionner correctement avec la méthode `show` et toutes les relations sont cohérentes entre les modèles.

