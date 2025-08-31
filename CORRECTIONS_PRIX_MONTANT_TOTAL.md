# 🔧 Corrections - Prix et Montant Total dans les Entrées

## ❌ Problèmes identifiés

### **1. Champs manquants dans `EntreeArticle`**
- Les champs `prix_achat`, `prix_vente`, `date_peremption`, `date_fabrication` n'étaient pas dans `$fillable`
- Les `$casts` pour ces champs étaient manquants
- **Impact :** Aucun prix n'était enregistré dans la table `entree_articles`

### **2. Montant total fixé à 0**
- Le calcul du montant total était défini en dur à `0` dans le service
- **Impact :** Le champ `montant_total` de la table `entrees` restait toujours à `0`

### **3. Gestion incomplète des prix pour articles périssables**
- Les prix des lots n'étaient pas répercutés dans `entree_articles`
- Pas de calcul de prix moyen pondéré pour les articles avec plusieurs lots

## ✅ Corrections apportées

### **1. Modèle `EntreeArticle` corrigé**
**Fichier :** `src/App/Models/EntreeArticle.php`

```php
// AVANT
protected $fillable = [
    'entree_id', 'article_id', 'quantite_recu', 'quantite_restant'
];

// APRÈS
protected $fillable = [
    'entree_id', 'article_id', 'quantite_recu', 'quantite_restant',
    'prix_achat', 'prix_vente', 'date_peremption', 'date_fabrication'  // ✅ AJOUTÉ
];

protected $casts = [
    'quantite_recu' => 'decimal:2',
    'quantite_restant' => 'decimal:2',
    'prix_achat' => 'decimal:2',      // ✅ AJOUTÉ
    'prix_vente' => 'decimal:2',      // ✅ AJOUTÉ
    'date_peremption' => 'date',      // ✅ AJOUTÉ
    'date_fabrication' => 'date',     // ✅ AJOUTÉ
];
```

### **2. Service `EntreeService` - Fonction `createEntree`**
**Fichier :** `src/App/Services/EntreeService.php`

#### **A. Enregistrement des prix dans `EntreeArticle`**
```php
// AVANT
$entreeArticle = EntreeArticle::create([
    'entree_id' => $entree->id,
    'article_id' => $articleData['article_id'],
    'quantite_recu' => $quantiteRecu,
    'quantite_restant' => 0,
]);

// APRÈS - avec récupération intelligente des prix
$prixAchat = $articleData['prix_achat'] ?? 0;
$prixVente = $articleData['prix_vente'] ?? 0;

// Si pas de prix et commande liée, récupérer depuis la commande
if (($prixAchat == 0 || $prixVente == 0) && $entree->commande_id) {
    $commandeArticle = CommandeArticle::where('commande_id', $entree->commande_id)
        ->where('article_id', $articleData['article_id'])
        ->first();
    
    if ($commandeArticle) {
        $prixAchat = $prixAchat ?: ($commandeArticle->prix_unitaire ?? 0);
        $prixVente = $prixVente ?: 0;
    }
}

$entreeArticle = EntreeArticle::create([
    'entree_id' => $entree->id,
    'article_id' => $articleData['article_id'],
    'quantite_recu' => $quantiteRecu,
    'quantite_restant' => 0,
    'prix_achat' => $prixAchat,                    // ✅ AJOUTÉ
    'prix_vente' => $prixVente,                    // ✅ AJOUTÉ
    'date_peremption' => $articleData['date_peremption'] ?? null,  // ✅ AJOUTÉ
    'date_fabrication' => $articleData['date_fabrication'] ?? null, // ✅ AJOUTÉ
]);
```

#### **B. Calcul du montant total**
```php
// AVANT
$entree->montant_total = 0;  // ❌ Valeur fixe

// APRÈS
$montantTotal = 0;
foreach ($entreeArticles as $entreeArticle) {
    $montantTotal += $entreeArticle->quantite_recu * $entreeArticle->prix_achat;
}
$entree->montant_total = $montantTotal;  // ✅ Calcul dynamique
```

#### **C. Gestion des prix pour articles périssables**
```php
// NOUVEAU - Fonction pour calculer prix moyen pondéré des lots
private function updateEntreeArticlePrixFromLots(EntreeArticle $entreeArticle, array $lotsData): void
{
    $totalQuantite = 0;
    $totalPrixAchat = 0;
    $totalPrixVente = 0;

    foreach ($lotsData as $lotData) {
        $quantite = $lotData['quantite'] ?? 0;
        $prixAchat = $lotData['prix_achat'] ?? 0;
        $prixVente = $lotData['prix_vente'] ?? 0;

        if ($quantite > 0) {
            $totalQuantite += $quantite;
            if ($prixAchat > 0) $totalPrixAchat += ($quantite * $prixAchat);
            if ($prixVente > 0) $totalPrixVente += ($quantite * $prixVente);
        }
    }

    // Mettre à jour avec prix moyens pondérés
    $updateData = [];
    if ($totalQuantite > 0) {
        if ($totalPrixAchat > 0) $updateData['prix_achat'] = $totalPrixAchat / $totalQuantite;
        if ($totalPrixVente > 0) $updateData['prix_vente'] = $totalPrixVente / $totalQuantite;
    }

    if (!empty($updateData)) {
        $entreeArticle->update($updateData);
    }
}
```

### **3. Corrections dans `updateEntree` et `validateEntree`**

**Même logique appliquée** pour maintenir la cohérence :
- Enregistrement des prix dans `entree_articles`
- Calcul dynamique du montant total
- Mise à jour des prix moyens pour articles périssables

## 🔄 Flux corrigé

### **Pour articles NON périssables :**
1. **Saisie** → Prix au niveau article (`prix_achat`, `prix_vente`)
2. **Enregistrement** → Prix stockés dans `entree_articles`
3. **Calcul** → `montant_total = Σ(quantite_recu × prix_achat)`

### **Pour articles PÉRISSABLES :**
1. **Saisie** → Prix au niveau lot pour chaque lot
2. **Calcul** → Prix moyen pondéré par quantité de chaque lot
3. **Enregistrement** → Prix moyens stockés dans `entree_articles`
4. **Calcul** → `montant_total = Σ(quantite_recu × prix_achat_moyen)`

### **Pour entrées MIXTES :**
1. **Articles non périssables** → Prix directs
2. **Articles périssables** → Prix moyens pondérés des lots
3. **Total global** → Somme des montants de tous les articles

## 📊 Résultat attendu

### **Table `entrees` :**
```sql
id | code_entree | montant_total | ...
1  | ENT000001   | 1250.00       | ... ✅ Calculé dynamiquement
```

### **Table `entree_articles` :**
```sql
id | entree_id | article_id | quantite_recu | prix_achat | prix_vente | ...
1  | 1         | 2          | 50.00         | 15.00      | 22.50      | ... ✅ Prix enregistrés
2  | 1         | 3          | 30.00         | 27.50      | 41.00      | ... ✅ Prix moyens pondérés (lots)
```

## 🧪 Tests de validation

### **Test 1 : Article non périssable**
```json
{
  "articles": [
    {
      "article_id": 2,
      "quantite_recu": 50,
      "prix_achat": 15.00,
      "prix_vente": 22.50
    }
  ]
}
```
**Attendu :** 
- `entree_articles.prix_achat = 15.00`
- `entrees.montant_total = 750.00` (50 × 15.00)

### **Test 2 : Article périssable avec lots**
```json
{
  "articles": [
    {
      "article_id": 3,
      "lots": [
        {"quantite": 20, "prix_achat": 25.00, "prix_vente": 40.00},
        {"quantite": 30, "prix_achat": 30.00, "prix_vente": 42.00}
      ]
    }
  ]
}
```
**Attendu :**
- Prix moyen achat = `(20×25 + 30×30) / 50 = 28.00`
- Prix moyen vente = `(20×40 + 30×42) / 50 = 41.20`
- `entrees.montant_total = 1400.00` (50 × 28.00)

### **Test 3 : Entrée mixte**
**Attendu :** Calcul correct pour chaque type d'article et total global cohérent.

---

## 🎉 Impact des corrections

### **✅ Avantages :**
- **Traçabilité complète** des prix par article
- **Calculs automatiques** et cohérents
- **Gestion intelligente** des prix moyens pondérés
- **Compatibilité** avec tous les types d'articles
- **Cohérence** entre création, modification et validation

### **🔧 Maintenance :**
- Code plus maintenable avec logique centralisée
- Calculs automatiques réduisent les erreurs manuelles
- Extensibilité pour futures fonctionnalités de pricing

**Les tables `entrees` et `entree_articles` sont maintenant correctement renseignées avec tous les champs de prix et montants !** 🚀