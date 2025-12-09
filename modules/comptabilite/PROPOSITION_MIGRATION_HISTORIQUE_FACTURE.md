# Proposition de Migration - Table `historique_factures`

## 📋 Contexte

Cette migration créera une table dédiée pour logger toutes les actions effectuées sur les factures et devis. Cette table remplacera le système temporaire actuel qui utilise les historiques d'opportunités/leads.

## 📊 Types d'Actions à Logger

D'après l'analyse du code, voici les actions actuellement loggées :
1. `created` - Création d'une facture/devis
2. `updated` - Modification d'une facture/devis
3. `deleted` - Suppression d'une facture/devis
4. `validation_interne` - Validation par la hiérarchie
5. `validation_externe` - Validation/refus par le client
6. `annulation` - Annulation d'un document
7. `archivage` - Archivage d'un document
8. `devis_envoye` - Envoi d'un devis
9. `facture_envoyee` - Envoi d'une facture
10. `converted_to_facture` - Conversion d'un devis en facture
11. `created_from_devis` - Création d'une facture à partir d'un devis

## 📝 Proposition de Structure

```php
Schema::create('historique_factures', function (Blueprint $table) {
    $table->id();
    
    // Référence à la facture
    $table->foreignId('facture_id')->constrained('factures')->onDelete('cascade');
    
    // Type d'action effectuée
    $table->string('action', 50)->comment('Type d\'action: created, updated, deleted, validation_interne, etc.');
    
    // Description de l'action (lisible par l'utilisateur)
    $table->text('description')->nullable();
    
    // Utilisateur ayant effectué l'action
    $table->unsignedBigInteger('user_id')->nullable()->comment('ID de l\'utilisateur ayant effectué l\'action');
    $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
    
    // Données supplémentaires (JSON) pour stocker des informations contextuelles
    // Exemples:
    // - Pour "validation_externe": { "etat": "valide_par_client", "validation_externe_par": 123 }
    // - Pour "converted_to_facture": { "facture_id": 456, "devis_id": 789 }
    // - Pour "envoye": { "email": "client@example.com", "envoye_par": 123 }
    // - Pour "annulation": { "raison": "Erreur de saisie" }
    $table->json('donnees')->nullable()->comment('Données supplémentaires au format JSON');
    
    // Métadonnées
    $table->string('ip_address', 45)->nullable()->comment('Adresse IP de l\'utilisateur');
    $table->text('user_agent')->nullable()->comment('User agent du navigateur');
    
    // Timestamps
    $table->timestamp('created_at')->useCurrent();
    
    // Index pour optimiser les requêtes
    $table->index('facture_id');
    $table->index('action');
    $table->index('user_id');
    $table->index('created_at');
    $table->index(['facture_id', 'created_at']); // Pour récupérer l'historique chronologique
});
```

## 🎯 Champs Proposés (Détail)

| Champ | Type | Nullable | Description | Exemple |
|-------|------|----------|-------------|---------|
| `id` | `bigint` | ❌ | Clé primaire auto-incrémentée | 1, 2, 3... |
| `facture_id` | `foreignId` | ❌ | Référence à la facture concernée | 123 |
| `action` | `string(50)` | ❌ | Type d'action effectuée | "created", "updated", "validation_interne" |
| `description` | `text` | ✅ | Description lisible de l'action | "Facture créée", "Document validé par la hiérarchie" |
| `user_id` | `bigint` | ✅ | ID de l'utilisateur ayant effectué l'action | 5 |
| `donnees` | `json` | ✅ | Données contextuelles supplémentaires | `{"email": "client@ex.com", "raison": "..."}` |
| `ip_address` | `string(45)` | ✅ | Adresse IP de l'utilisateur | "192.168.1.1" |
| `user_agent` | `text` | ✅ | User agent du navigateur | "Mozilla/5.0..." |
| `created_at` | `timestamp` | ❌ | Date/heure de l'action | 2024-12-15 14:30:00 |

## 📌 Exemples de Données Stockées

### Action: `created`
```json
{
  "type": "facture",
  "tiers_id": 123,
  "montant_total": 15000.00
}
```

### Action: `updated`
```json
{
  "champs_modifies": ["montant_reduction", "date_echeance"],
  "anciennes_valeurs": {"montant_reduction": 0, "date_echeance": "2024-12-20"},
  "nouvelles_valeurs": {"montant_reduction": 500, "date_echeance": "2024-12-25"}
}
```

### Action: `validation_interne`
```json
{
  "validated_by": 5,
  "date_validation": "2024-12-15T14:30:00"
}
```

### Action: `validation_externe`
```json
{
  "etat": "valide_par_client",
  "validation_externe_par": 5
}
```

### Action: `converted_to_facture`
```json
{
  "devis_id": 789,
  "facture_id": 790,
  "numero_facture": "FAC-2024-120010"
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

### Action: `annulation`
```json
{
  "raison": "Erreur de saisie",
  "annule_par": 5
}
```

## 🔍 Questions pour Validation

1. **Faut-il stocker l'IP et le user_agent ?** 
   - ✅ Utile pour audit et sécurité
   - ❌ Peut augmenter la taille de la table

2. **Faut-il ajouter un champ `ancienne_valeur` / `nouvelle_valeur` séparé pour les modifications ?**
   - ✅ Plus structuré pour les modifications
   - ❌ Le JSON `donnees` peut suffire

3. **Faut-il un champ `type_facture` (facture/devis) ?**
   - ✅ Utile pour filtres rapides
   - ❌ Peut être récupéré via la relation `facture`

4. **Faut-il ajouter un champ `statut_avant` / `statut_apres` pour les changements d'état ?**
   - ✅ Utile pour tracer les transitions d'état
   - ❌ Le JSON `donnees` peut suffire

5. **Faut-il un champ `montant` pour tracer les changements de montant ?**
   - ✅ Utile pour audit financier
   - ❌ Peut être dans le JSON `donnees`

6. **Faut-il un soft delete (`deleted_at`) sur cette table ?**
   - ✅ Permet de ne jamais perdre l'historique
   - ❌ Les historiques ne devraient jamais être supprimés

## ✅ Recommandations

### Structure Recommandée (Version Complète)
- ✅ Tous les champs de base (id, facture_id, action, description, user_id, donnees, created_at)
- ✅ IP et user_agent pour audit/security
- ✅ Index optimisés pour les requêtes courantes
- ✅ Foreign key avec cascade delete (optionnel, selon besoin)

### Structure Minimale (Version Simplifiée)
- ✅ id, facture_id, action, description, user_id, donnees, created_at
- ❌ IP et user_agent (si pas nécessaire)

## 🎯 Prochaines Étapes

Une fois la structure validée :
1. Créer la migration Laravel
2. Créer le modèle `HistoriqueFacture`
3. Mettre à jour `FactureHistoriqueService` pour utiliser cette table
4. Créer les relations dans le modèle `Facture`

---

*Document créé le: Décembre 2024*
