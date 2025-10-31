# Ajout du champ Devise aux Entreprises

## 📋 Résumé des modifications

Un champ **devise** a été ajouté à la table `entreprises` pour permettre de gérer différentes devises par entreprise.

### Devises supportées :
- **XAF** - Franc CFA (par défaut)
- **USD** - Dollar américain
- **EUR** - Euro
- **GBP** - Livre sterling
- **CHF** - Franc suisse
- **CAD** - Dollar canadien

---

## 🔧 Modifications Backend (API)

### 1. Migration Base de données
**Fichier** : `modules/comptabilite/src/database/migrations/2025_10_30_000006_add_devise_to_entreprises_table.php`

- Ajout d'une colonne `devise` de type ENUM
- Valeur par défaut : `XAF`

### 2. Modèle Entreprise
**Fichier** : `modules/comptabilite/src/App/Models/Entreprise.php`

- Ajout de `'devise'` dans le tableau `$fillable`

### 3. Validation des requêtes
**Fichiers modifiés** :
- `modules/comptabilite/src/App/Http/Requests/StoreEntrepriseRequest.php`
- `modules/comptabilite/src/App/Http/Requests/UpdateEntrepriseRequest.php`

Règle de validation ajoutée :
```php
'devise' => 'required|string|in:XAF,USD,EUR,GBP,CHF,CAD'
```

---

## 🎨 Modifications Frontend (Backoffice)

### 1. Type TypeScript
**Fichier** : `app/comptabilite/utils/models/entreprise.ts`

- Interface `Entreprise` mise à jour avec le champ `devise`
- Type : `'XAF' | 'USD' | 'EUR' | 'GBP' | 'CHF' | 'CAD'`
- Valeur par défaut dans `defaultEntreprise` : `'XAF'`

### 2. Formulaire de création
**Fichier** : `app/comptabilite/pages/comptabilite/entreprises/create.vue`

- Ajout d'un sélecteur de devise dans la section "Informations juridiques et fiscales"
- Options de devises avec libellés complets

### 3. Formulaire d'édition
**Fichier** : `app/comptabilite/pages/comptabilite/entreprises/edit/[id].vue`

- Ajout du champ devise dans le formulaire
- Chargement de la devise existante depuis la base de données

### 4. Liste des entreprises
**Fichier** : `app/comptabilite/pages/comptabilite/entreprises/index.vue`

- Nouvelle colonne "Devise" dans le tableau
- Badge bleu pour afficher la devise
- Devise incluse dans la recherche

---

## 🚀 Installation

### 1. Exécuter la migration

```bash
cd ASNEC-ERP-API
php artisan migrate
```

ou pour le module spécifique :

```bash
php artisan module:migrate Comptabilite
```

### 2. Mettre à jour les entreprises existantes (optionnel)

Si vous avez des entreprises existantes, elles auront automatiquement la devise `XAF` par défaut.

Si vous souhaitez modifier la devise d'une entreprise existante :

```sql
-- Via SQL
UPDATE entreprises 
SET devise = 'EUR' 
WHERE id = 1;
```

ou via l'interface graphique en éditant l'entreprise.

---

## ✅ Tests

### Tests à effectuer :

1. **Création d'entreprise**
   - ✅ Vérifier que le champ devise apparaît
   - ✅ Vérifier que XAF est sélectionné par défaut
   - ✅ Tester la création avec différentes devises

2. **Édition d'entreprise**
   - ✅ Vérifier que la devise se charge correctement
   - ✅ Tester la modification de la devise
   - ✅ Vérifier la sauvegarde

3. **Liste des entreprises**
   - ✅ Vérifier l'affichage de la colonne devise
   - ✅ Tester la recherche par devise
   - ✅ Vérifier le skeleton loader avec la nouvelle colonne

4. **Validation**
   - ✅ Tester l'envoi d'une devise invalide (doit échouer)
   - ✅ Tester l'envoi sans devise (doit échouer)

---

## 📊 Exemple de données

```json
{
  "nom_commercial": "ASNEC Sarl",
  "raison_sociale": "ASNEC Société à Responsabilité Limitée",
  "capital_social": 10000000,
  "devise": "XAF",
  "debut_exercice_fiscal": "01-01",
  "fin_exercice_fiscal": "12-31",
  "duree_exercice_mois": 12,
  "assujetti_tva": true,
  "actif": true
}
```

---

## 🔄 Rollback (si nécessaire)

Si vous devez annuler cette modification :

```bash
cd ASNEC-ERP-API
php artisan migrate:rollback --step=1
```

---

## 📝 Notes

- Le champ devise est **obligatoire** lors de la création/modification d'une entreprise
- La valeur par défaut `XAF` convient pour les entreprises en zone CEMAC
- Les devises additionnelles peuvent être ajoutées en modifiant l'ENUM dans une nouvelle migration
- L'affichage dans la liste utilise un badge bleu avec police monospace pour une meilleure lisibilité

---

## 👤 Auteur

Modification effectuée le : 30 Octobre 2025


