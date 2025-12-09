# Implémentation - Table `historique_factures`

## ✅ Fichiers Créés/Modifiés

### 1. Migration ✅
- **Fichier:** `src/database/migrations/2025_12_17_100000_create_historique_factures_table.php`
- **Statut:** ✅ Créé

### 2. Modèle ✅
- **Fichier:** `src/App/Models/HistoriqueFacture.php`
- **Statut:** ✅ Créé
- **Relations:** 
  - `belongsTo(Facture::class)` - Relation vers la facture
  - `belongsTo(User::class)` - Relation vers l'utilisateur

### 3. Service ✅
- **Fichier:** `src/App/Services/Facture/FactureHistoriqueService.php`
- **Statut:** ✅ Mis à jour
- **Changements:**
  - Utilise maintenant la table `historique_factures`
  - Enregistre l'IP et le user agent automatiquement
  - Maintient la compatibilité avec les historiques CRM (opportunités/leads)

### 4. Modèle Facture ✅
- **Fichier:** `src/App/Models/Facture.php`
- **Statut:** ✅ Mis à jour
- **Ajout:** 
  - Relation `historique()` vers `HistoriqueFacture`
  - Champ `numero_devis` dans `$fillable`

## 📊 Structure de la Table

```sql
CREATE TABLE historique_factures (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    facture_id BIGINT NOT NULL,
    action VARCHAR(50) NOT NULL,
    description TEXT NULL,
    user_id BIGINT NULL,
    donnees JSON NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    created_at TIMESTAMP NOT NULL,
    
    FOREIGN KEY (facture_id) REFERENCES factures(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    
    INDEX idx_facture_id (facture_id),
    INDEX idx_action (action),
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at),
    INDEX idx_facture_created (facture_id, created_at)
);
```

## 🎯 Types d'Actions Supportées

Le service enregistre automatiquement les descriptions pour ces actions :

1. `created` → "Document créé"
2. `updated` → "Document modifié"
3. `deleted` → "Document supprimé"
4. `validation_interne` → "Document validé par la hiérarchie"
5. `validation_externe` → "Document validé/refusé par le client"
6. `annulation` → "Document annulé"
7. `archivage` → "Document archivé"
8. `devis_envoye` → "Devis envoyé au client"
9. `facture_envoyee` → "Facture envoyée au client"
10. `converted_to_facture` → "Devis converti en facture"
11. `created_from_devis` → "Facture créée à partir du devis"

## 🔧 Utilisation

### Dans un Service

```php
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureHistoriqueService;

// Dans le constructeur
public function __construct(
    protected IFactureHistoriqueService $historiqueService
) {}

// Logger une action
$this->historiqueService->log($factureId, 'created', [
    'description' => 'Facture créée avec succès',
    'type' => 'facture',
    'montant_total' => 15000.00
]);

// Récupérer l'historique
$historique = $this->historiqueService->getHistorique($factureId);
```

### Dans un Modèle (via relation)

```php
$facture = Facture::with('historique.user')->find($id);
foreach ($facture->historique as $entree) {
    echo $entree->description . " par " . $entree->user->name;
}
```

## 📝 Exemples de Données Stockées

### Action: `created`
```json
{
  "type": "facture",
  "tiers_id": 123,
  "montant_total": 15000.00
}
```

### Action: `validation_interne`
```json
{
  "validated_by": 5,
  "date_validation": "2024-12-15T14:30:00"
}
```

### Action: `facture_envoyee`
```json
{
  "email": "client@example.com",
  "envoye_par": 5,
  "date_envoi": "2024-12-15T14:30:00"
}
```

## 🔄 Compatibilité

Le service maintient la compatibilité avec les modules CRM :
- Continue à logger dans `historique_opportunites` si la facture est liée à une opportunité
- Continue à logger dans `historique_leads` si la facture est liée à un lead

Cela permet de garder une traçabilité complète même si la facture est supprimée.

## ✅ Prochaines Étapes

1. ✅ Migration créée
2. ✅ Modèle créé
3. ✅ Service mis à jour
4. ✅ Relation ajoutée dans Facture
5. ⏳ **À FAIRE:** Exécuter la migration (`php artisan migrate`)
6. ⏳ **OPTIONNEL:** Créer un endpoint API pour récupérer l'historique d'une facture
7. ⏳ **OPTIONNEL:** Créer une vue frontend pour afficher l'historique dans `show.vue`

## 🚀 Pour Exécuter

```bash
cd ASNEC-ERP-API
php artisan migrate --path=modules/comptabilite/src/database/migrations
```

---

*Implémenté le: Décembre 2024*
