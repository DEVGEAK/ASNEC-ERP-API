# Ajout du champ telephone_prescripteur dans prescription_examens

## Résumé des modifications

Le champ `telephone_prescripteur` a été ajouté à la table `prescription_examens` pour permettre de saisir le numéro de téléphone du prescripteur.

## Modifications apportées

### ✅ Migration
- **Fichier** : `modules/consultations/src/database/migrations/2025_03_21_142629_create_prescription_examens_table.php`
- **Ajout** : `$table->string('telephone_prescripteur')->nullable();`
- **Position** : Après `prescripteur`

### ✅ Modèle PrescriptionExamen
- **Fichier** : `modules/laboratoires/src/App/Models/PrescriptionExamen.php`
- **Ajout** : `'telephone_prescripteur'` dans le tableau `$fillable`

### ✅ Classes Request
- **StoreReceptionLaboRequest** : 
  - Règle de validation : `'prescription.telephone_prescripteur' => 'nullable|string|max:20'`
  - Messages d'erreur personnalisés
- **UpdateReceptionLaboRequest** :
  - Règle de validation : `'prescription.telephone_prescripteur' => 'nullable|string|max:20'`
  - Messages d'erreur personnalisés

### ✅ Service ReceptionLaboService
- **Fichier** : `modules/laboratoires/src/App/Services/ReceptionLaboService.php`
- **Ajout** : `$prescription->telephone_prescripteur = $prescriptionData['telephone_prescripteur'] ?? null;`

### ✅ Documentation
- **Fichier** : `docs/reception-prelevement-workflow.md`
- **Mise à jour** : Structure de la table avec le nouveau champ
- **Mise à jour** : Exemples d'utilisation avec le champ `telephone_prescripteur`

### ✅ Exemples
- **Fichier** : `examples/ReceptionLaboExample.php`
- **Ajout** : `'telephone_prescripteur' => '+237 123 456 789'` dans l'exemple

## Structure finale de la table

```sql
prescription_examens:
- id
- code (unique, généré automatiquement)
- prescripteur_id (référence agents, nullable)
- prescripteur (nom du prescripteur, nullable)
- telephone_prescripteur (téléphone du prescripteur, nullable) ← NOUVEAU
- consultation_id (nullable)
- reception_id (optionnel)
- date_prescription
- renseignements_cliniques (nullable)
- diagnostic_provisoire (nullable)
- traitement_en_cours (nullable)
- niveau_priorite ENUM('NORMAL', 'URGENT', 'TRES_URGENT') DEFAULT 'NORMAL'
- statut_paiement ENUM('NON_PAYE', 'PARTIEL', 'PAYE', 'GRATUIT','PREFERENCE_EXTERIEUR') DEFAULT 'NON_PAYE'
- statut ENUM('ENREGISTREE', 'VALIDEE', 'EN_ATTENTE_PRELEVEMENT', 'PRELEVEMENT_EFFECTUE', 'EN_COURS_ANALYSE', 'TERMINEE', 'ANNULEE') DEFAULT 'ENREGISTREE'
```

## Utilisation

### Cas d'usage 1 : Prescripteur dans la base
```json
{
    "prescription": {
        "prescripteur_id": 1,
        "prescripteur": null,
        "telephone_prescripteur": null
    }
}
```

### Cas d'usage 2 : Prescripteur externe avec téléphone
```json
{
    "prescription": {
        "prescripteur_id": null,
        "prescripteur": "Dr. Martin Dupont",
        "telephone_prescripteur": "+237 123 456 789"
    }
}
```

### Cas d'usage 3 : Les trois champs (pour traçabilité complète)
```json
{
    "prescription": {
        "prescripteur_id": 1,
        "prescripteur": "Dr. Martin Dupont",
        "telephone_prescripteur": "+237 123 456 789"
    }
}
```

## Validation

- **Type** : String
- **Longueur maximale** : 20 caractères
- **Obligatoire** : Non (nullable)
- **Format** : Accepte tous les formats de téléphone (international, national, etc.)

## Avantages

1. **Contact** : Permet de contacter le prescripteur si nécessaire
2. **Traçabilité** : Conserve le numéro même si l'agent est supprimé
3. **Flexibilité** : Supporte tous les formats de numéros de téléphone
4. **Complétude** : Informations complètes sur le prescripteur (nom + téléphone)

## Exemples de formats supportés

- `+237 123 456 789` (format international)
- `0123456789` (format national)
- `123-456-789` (format avec tirets)
- `(123) 456-789` (format avec parenthèses)
- `123.456.789` (format avec points)
