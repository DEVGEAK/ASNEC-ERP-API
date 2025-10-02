# Ajout du champ prescripteur dans prescription_examens

## Résumé des modifications

Le champ `prescripteur` a été ajouté à la table `prescription_examens` pour permettre de saisir le nom du prescripteur même s'il n'est pas dans la base de données.

## Modifications apportées

### ✅ Migration
- **Fichier** : `modules/consultations/src/database/migrations/2025_03_21_142629_create_prescription_examens_table.php`
- **Ajout** : `$table->string('prescripteur')->nullable();`
- **Position** : Après `prescripteur_id`

### ✅ Modèle PrescriptionExamen
- **Fichier** : `modules/laboratoires/src/App/Models/PrescriptionExamen.php`
- **Ajout** : `'prescripteur'` dans le tableau `$fillable`

### ✅ Classes Request
- **StoreReceptionLaboRequest** : 
  - Règle de validation : `'prescription.prescripteur' => 'nullable|string|max:255'`
  - Messages d'erreur personnalisés
- **UpdateReceptionLaboRequest** :
  - Règle de validation : `'prescription.prescripteur' => 'nullable|string|max:255'`
  - Messages d'erreur personnalisés

### ✅ Service ReceptionLaboService
- **Fichier** : `modules/laboratoires/src/App/Services/ReceptionLaboService.php`
- **Ajout** : `$prescription->prescripteur = $prescriptionData['prescripteur'] ?? null;`

### ✅ Documentation
- **Fichier** : `docs/reception-prelevement-workflow.md`
- **Mise à jour** : Structure de la table avec le nouveau champ
- **Mise à jour** : Exemples d'utilisation avec le champ `prescripteur`

### ✅ Exemples
- **Fichier** : `examples/ReceptionLaboExample.php`
- **Ajout** : `'prescripteur' => 'Dr. Martin'` dans l'exemple

## Structure finale de la table

```sql
prescription_examens:
- id
- code (unique, généré automatiquement)
- prescripteur_id (référence agents, nullable)
- prescripteur (nom du prescripteur, nullable) ← NOUVEAU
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
        "prescripteur": null
    }
}
```

### Cas d'usage 2 : Prescripteur externe
```json
{
    "prescription": {
        "prescripteur_id": null,
        "prescripteur": "Dr. Martin Dupont"
    }
}
```

### Cas d'usage 3 : Les deux (pour traçabilité)
```json
{
    "prescription": {
        "prescripteur_id": 1,
        "prescripteur": "Dr. Martin Dupont"
    }
}
```

## Validation

- **Type** : String
- **Longueur maximale** : 255 caractères
- **Obligatoire** : Non (nullable)
- **Cohérence** : Au moins un des deux champs (`prescripteur_id` ou `prescripteur`) doit être renseigné

## Avantages

1. **Flexibilité** : Permet de gérer les prescripteurs externes
2. **Traçabilité** : Conserve le nom même si l'agent est supprimé
3. **Compatibilité** : Maintient la relation avec la table agents
4. **Facilité d'utilisation** : Pas besoin de créer un agent pour chaque prescripteur externe
