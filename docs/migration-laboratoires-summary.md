# Migration des classes de logique vers le module Laboratoires

## Résumé des changements

Toutes les classes de logique métier ont été déplacées du module `consultations` vers le module `laboratoires`, en gardant uniquement les tables dans le module `consultations`.

## Fichiers déplacés

### ✅ Services
- `modules/consultations/src/App/Services/ReceptionLaboService.php` 
  → `modules/laboratoires/src/App/Services/ReceptionLaboService.php`

### ✅ Contrôleurs
- `modules/consultations/src/App/Http/Controllers/ReceptionLaboController.php`
  → `modules/laboratoires/src/App/Http/Controllers/ReceptionLaboController.php`

### ✅ Modèles
- `modules/consultations/src/App/Models/PrescriptionExamen.php`
  → `modules/laboratoires/src/App/Models/PrescriptionExamen.php`
- `modules/consultations/src/App/Models/ExamenPrescrit.php`
  → `modules/laboratoires/src/App/Models/ExamenPrescrit.php`

### ✅ Classes Request
- `modules/consultations/src/App/Http/Request/StoreReceptionLaboRequest.php`
  → `modules/laboratoires/src/App/Http/Request/StoreReceptionLaboRequest.php`
- `modules/consultations/src/App/Http/Request/UpdateReceptionLaboRequest.php`
  → `modules/laboratoires/src/App/Http/Request/UpdateReceptionLaboRequest.php`

## Fichiers conservés dans le module Consultations

### ✅ Tables uniquement
- `modules/consultations/src/database/migrations/2025_03_21_142629_create_prescription_examens_table.php`
- `modules/consultations/src/database/migrations/2025_10_02_210000_create_examen_prescrits_table.php`

## Mises à jour des références

### ✅ Service ASNEC
- Mise à jour de l'import : `Asnec\Laboratoires\App\Models\PrescriptionExamen`

### ✅ Modèle Reception
- Mise à jour de la relation : `Asnec\Laboratoires\App\Models\PrescriptionExamen`

### ✅ Routes
- **Module Consultations** : Suppression des routes `receptions-labo`
- **Module Laboratoires** : Ajout des routes `receptions-labo`

### ✅ Documentation
- Mise à jour de la documentation pour refléter la nouvelle architecture
- Mise à jour des endpoints API : `/api/v1/laboratoires/receptions-labo/`

### ✅ Exemples
- Mise à jour de l'exemple d'utilisation avec le nouveau namespace

## Nouveaux endpoints API

```
POST   /api/v1/laboratoires/receptions-labo/
PUT    /api/v1/laboratoires/receptions-labo/prescription/{prescriptionId}/status
PUT    /api/v1/laboratoires/receptions-labo/examen-prescrit/{examenPrescritId}/status
```

## Architecture finale

### Module Consultations
- **Responsabilité** : Définition des tables de données
- **Contenu** : Migrations uniquement
- **Tables** : `prescription_examens`, `examen_prescrits`

### Module Laboratoires
- **Responsabilité** : Logique métier complète
- **Contenu** : Services, contrôleurs, modèles, requests, routes
- **Fonctionnalités** : Gestion des réceptions, prescriptions, examens, facturation

## Avantages de cette architecture

1. **Séparation des responsabilités** : Les tables restent dans le module métier approprié
2. **Logique centralisée** : Toute la logique de laboratoire est dans un seul module
3. **Maintenabilité** : Plus facile de maintenir et faire évoluer le système
4. **Cohérence** : Les endpoints API sont logiquement groupés par module métier

## Tests recommandés

1. Tester la création d'une réception avec prescription
2. Tester la mise à jour des statuts
3. Vérifier la génération des factures selon le type de patient
4. Valider les relations Eloquent entre les modèles
5. Tester les endpoints API avec les nouveaux chemins
