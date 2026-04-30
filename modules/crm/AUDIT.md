# AUDIT — Module CRM (Backend Laravel)

> Date : 2026-04-30 | Auditeur : Claude Code | Scope : pré-production

---

## Légende

| Icône | Sévérité | Signification |
|-------|----------|---------------|
| 🔴 | **Critique** | Bloque la mise en prod ou expose une faille de sécurité |
| 🟠 | **Majeur** | Bug fonctionnel, régression possible ou mauvaise pratique impactante |
| 🟡 | **Mineur** | Amélioration de qualité, dette technique, cohérence |
| 🟢 | **Suggestion** | Optimisation ou bonne pratique recommandée sans urgence |

---

## 1. Sécurité — Critique

### 🔴 1.1 `TiersController::destroy()` utilise `auth()->id()` directement
```php
public function destroy($id): \Illuminate\Http\JsonResponse
{
    try {
        $tiers = Tiers::findOrFail($id);
        $tiers->deleted_by = auth()->id();  // ← VIOLATION règle projet
        $tiers->save();
        $tiers->delete();
        ...
    }
}
```
**Problème** : La règle documentée en MEMORY.md et dans `AGENTS.md` est : **NE JAMAIS utiliser `auth()->id()` directement dans un controller**. Utiliser `$this->getAuthenticatedUserId()` (AuthUserTrait) qui passe par le middleware `check.token.expiration` et `asnec_secure_user_tokens`. `auth()->id()` peut retourner null si l'utilisateur n'est pas correctement settée via Passport, causant un `deleted_by = null` silencieux.

**Correction** : Ajouter le trait `AuthUserTrait` et utiliser `$this->getAuthenticatedUserId()`.

---

### 🔴 1.2 `OpportuniteController` n'utilise pas de FormRequest pour `store()` et `update()`
```php
public function store(Request $request): JsonResponse
{
    try {
        $validated = $request->validate([
            'nom_opportunite' => 'required|string|max:255',
            ...
        ]);
```
**Problème** : La validation est inline dans le contrôleur avec `$request->validate()`. Cela :
1. Mélange validation et contrôle de flux
2. Ne permet pas de réutiliser les règles de validation
3. Ne centralise pas les messages d'erreur
4. Si une `ValidationException` n'est pas catchée correctement, Laravel peut renvoyer une réponse HTML au lieu de JSON

LeadController utilise correctement `StoreLeadRequest` / `UpdateLeadRequest`. OpportuniteController doit faire de même.

---

### 🔴 1.3 Logique métier critique dans `OpportuniteController::changerEtape()` — violation SRP
```php
public function changerEtape(Request $request, $id): JsonResponse
{
    // ... validation ...
    $opportunite = $this->opportuniteService->changerEtapePipeline(...);

    if ($validated['etape_pipeline'] === 'GAGNE') {
        $opportunite = $opportunite->fresh(['lead']);
        // 50 lignes de logique : recherche/création de Tiers, mise à jour...
        Tiers::create([...]);
        $tiers->save();
    }

    return $this->sendSuccessResponse(...);
}
```
**Problème** : Le contrôleur contient ~70 lignes de logique métier (création automatique de Tiers, mise à jour du tiers existant, logique de recherche par email/téléphone/raison sociale). Ce code devrait être dans `OpportuniteService` ou un service dédié `LeadConversionService`. Les problèmes :
- Pas de transaction DB → si `Tiers::create()` échoue après `changerEtapePipeline()`, l'opportunité est marquée GAGNE mais le tiers n'est pas créé
- Impossible à tester unitairement sans passer par le contrôleur
- Logique de recherche Tiers fragmentée (5 fallbacks successifs sans ordre de priorité clair)

**Correction** : Envelopper dans `DB::transaction()` et déplacer la logique dans le service.

---

### 🔴 1.4 Aucune transaction DB sur les opérations multi-tables
```php
// changerEtape() : 2 opérations sans transaction
$opportunite = $this->opportuniteService->changerEtapePipeline($id, $etape, $data);
// Si crash ici ↓
Tiers::create([...]); // ← jamais exécuté → incohérence DB
```
**Problème** : Les opérations qui modifient plusieurs tables (`changerEtape` GAGNE : update opportunité + create/update tiers) ne sont pas dans une transaction. Un crash partiel laisse la base dans un état incohérent.

**Correction** :
```php
DB::transaction(function () use ($request, $id, $validated) {
    $opportunite = $this->opportuniteService->changerEtapePipeline(...);
    if ($validated['etape_pipeline'] === 'GAGNE') {
        // ... création tiers ...
    }
});
```

---

### 🔴 1.5 `FormRequest::authorize()` retourne `true` partout — pas de contrôle d'accès
```php
// StoreLeadRequest.php
public function authorize(): bool
{
    return true;  // ← n'importe qui peut créer un lead
}
```
**Problème** : Toutes les FormRequests du module CRM ont `authorize() { return true; }`. Cela signifie qu'un utilisateur connecté (quel que soit son rôle) peut exécuter n'importe quelle action CRM. La protection repose uniquement sur les menus frontend (facilement contournable avec un client HTTP direct).

**Recommandation minimale** :
```php
public function authorize(): bool
{
    return $this->user() !== null; // au moins connecté
    // ou : return $this->user()?->hasPermissionTo('create-lead');
}
```

---

## 2. Modèles — Majeur

### 🟠 2.1 `Crm.php` — modèle vide avec `$guarded = []`
```php
class Crm extends Model
{
    protected $guarded = [];  // ← aucune protection mass assignment
    // Relations commentées, casts minimaux
}
```
**Problème** : Le modèle `Crm` semble être un modèle générique non utilisé (ou utilisé comme point d'entrée). `$guarded = []` signifie que tous les champs sont mass-assignables. Si ce modèle est encore actif, c'est une faille de sécurité (mass assignment).

**Action** : Soit définir `$fillable` explicitement, soit supprimer ce modèle s'il est inutilisé.

---

### 🟠 2.2 `Tiers.php` a `$guarded = []` — mass assignment non protégé
```php
class Tiers extends Model
{
    protected $guarded = [];
```
**Problème** : Tous les champs Tiers sont mass-assignables. Un attaquant qui passe par un endpoint non validé (ex: `index()` avec `$request->only([...])` incomplet) peut modifier des champs sensibles comme `compte_client_id`, `compte_fournisseur_id` ou `entreprise_id`.

**Correction** : Définir `$fillable` explicitement avec la liste des champs autorisés.

---

### 🟠 2.3 `Tiers::generateCode()` — risque de race condition et doublon
```php
public static function generateCode($type)
{
    $lastTiers = self::withTrashed()
        ->where('type', $type)
        ->orderBy('id', 'desc')
        ->first();

    $nextNumber = $lastTiers ? $lastTiers->id + 1 : 1;
    return $prefix . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
}
```
**Problème** : En concurrence (2 créations simultanées), les deux `generateCode()` peuvent lire le même `$lastTiers->id` et générer le même code. Si `code_tiers` a une contrainte UNIQUE en DB, l'un des deux échouera avec une erreur SQL non gérée proprement. Si pas de contrainte UNIQUE, les doublons passent silencieusement.

**Correction** : Utiliser une table de séquence ou un `DB::table('tiers')->lockForUpdate()` dans une transaction, ou utiliser un UUID/ULID.

---

### 🟡 2.4 `Tiers::boot()` n'est pas protégé par une transaction
```php
protected static function boot()
{
    parent::boot();
    static::creating(function ($model) {
        $model->code_tiers = self::generateCode($model->type);
    });
}
```
Si `generateCode` échoue (DB down, contrainte violée), le `creating` event lance une exception mais le `save()` parent n'est pas dans une transaction — comportement imprévisible.

---

## 3. Controllers — Majeur

### 🟠 3.1 `LeadController::getAllLeads()` — sans pagination en prod
```php
public function getAllLeads(): \Illuminate\Http\JsonResponse
{
    try {
        $leads = $this->leadService->getAllLeads();
        return $this->sendSuccessResponse('Liste des leads', $leads);
    }
}
```
**Problème** : Cette méthode charge tous les leads sans aucune limite. Avec 10 000 leads en production, cette route va :
- Charger des dizaines de Mo en mémoire PHP
- Renvoyer une réponse JSON massive (timeout navigateur possible)
- Potentiellement faire tomber le serveur

**Recommandation** : Déprécier cette route ou la limiter avec `->take(500)` et un message d'avertissement. Toujours utiliser `/filtered` avec pagination.

---

### 🟠 3.2 `TiersController::index()` — même problème sans pagination
```php
public function index(Request $request): \Illuminate\Http\JsonResponse
{
    $tiers = $this->tiersService->filterTiers($filters);
    return $this->sendSuccessResponse("Liste des tiers", $tiers);
}
```
Même risque que pour `getAllLeads()`. En production avec un grand nombre de tiers, cette route est dangereuse.

---

### 🟠 3.3 `OpportuniteController::getOpportunitesFiltered()` — pas de FormRequest, pas de limite per_page
```php
$perPage = $request->input('per_page', 20);
$opportunites = $this->opportuniteService->getOpportunitesWithFilters($filters, $perPage);
```
**Problème** : `per_page` n'est pas validé — un utilisateur peut passer `per_page=999999` et récupérer toute la base. Ajouter une limite :
```php
$perPage = min((int) $request->input('per_page', 20), 100);
```

---

### 🟠 3.4 `sendErrorResponse($e)` reçoit une Exception là où `$e->getMessage()` est attendu
```php
// Dans plusieurs controllers :
return $this->sendErrorResponse($e);
```
**Problème** : `sendErrorResponse` attend en général un message string ou un tableau d'erreurs, pas un objet Exception. Le comportement dépend de l'implémentation de `ApiResponse`. Si `sendErrorResponse` fait `$e->getMessage()` en interne, OK. Sinon, cela peut exposer la trace de l'exception dans la réponse JSON. Vérifier l'implémentation de `ApiResponse::sendErrorResponse()`.

---

### 🟠 3.5 `TiersController::convertProspectToClient()` — logique dans le controller
```php
public function convertProspectToClient($id): \Illuminate\Http\JsonResponse
{
    $tiers = Tiers::findOrFail($id);
    if ($tiers->type !== 'PROSPECT') {
        throw new Exception("Ce tiers n'est pas un prospect");
    }
    $tiers->update(['type' => 'CLIENT', ...]);
}
```
**Problème** : Accès direct au modèle Tiers depuis le contrôleur, bypass du service `TiersService`. Incohérent avec le reste du contrôleur qui utilise `$this->tiersService`. Si une logique supplémentaire est ajoutée à la conversion (historique, notification), il faudra modifier 2 endroits.

---

## 4. Routes — Majeur

### 🟠 4.1 Routes bulk email/SMS sans rate limiting
```php
Route::post('/send-bulk-email', [LeadEmailController::class, 'sendBulkToLeads']);
Route::post('/send-bulk-sms', [LeadSmsController::class, 'sendBulkToLeads']);
```
**Problème** : Ces routes permettent d'envoyer des emails/SMS en masse. Sans rate limiting, un utilisateur peut déclencher des milliers d'envois en quelques secondes, engendrant des coûts importants (SMS payants) ou un blacklistage IP (serveur mail).

**Correction** :
```php
Route::post('/send-bulk-email', ...)->middleware('throttle:5,1'); // 5/min
```

---

### 🟠 4.2 Conflit potentiel de routes dans `leads.php`
```php
Route::prefix('leads')->group(function () {
    Route::get('/', ...);
    Route::get('/filtered', ...);       // ← /leads/filtered
    Route::post('/send-bulk-email', ...); // ← /leads/send-bulk-email
    Route::get('/{id}', ...);           // ← /leads/{id} — "filtered" et "send-bulk-email" matchent ici ?
```
**Problème** : Laravel résout les routes dans l'ordre de déclaration. `/filtered` et `/send-bulk-email` sont déclarées AVANT `/{id}` → OK pour GET. Mais pour `POST /send-bulk-email`, vérifier qu'il n'y a pas d'ambiguïté avec `POST /{id}` (qui n'existe pas ici, donc OK). Cependant, `GET /{leadId}/contacts` APRÈS `GET /{id}` peut créer des ambiguïtés si les segments sont numériques. À tester en intégration.

---

### 🟡 4.3 Route dupliquée `/{leadId}/historique`
```php
Route::get('/{id}/historique', [LeadController::class, 'getHistorique']);
// ...
Route::get('/{leadId}/historique', [HistoriqueLeadController::class, 'getHistoriqueByLead']);
```
**Problème** : Ces deux routes sont identiques (même pattern, même verbe) et pointent vers deux controllers différents. Laravel utilisera la première et ignorera la deuxième. Si le comportement attendu diffère, c'est un bug silencieux.

---

### 🟡 4.4 Notes accessibles sans scope tiers
```php
Route::get('/', [NoteController::class, 'getAllNotes']);         // ← TOUTES les notes
Route::get('/{id}', [NoteController::class, 'getNote']);        // ← n'importe quelle note par ID
```
**Problème** : `getAllNotes()` retourne probablement toutes les notes de tous les tiers/leads de l'entreprise. Si la note contient des informations confidentielles, un utilisateur "Commercial" peut lire les notes créées par le comptable. Il devrait y avoir un filtre par `entreprise_id` au minimum, et idéalement par auteur ou par entité liée.

---

## 5. Tests — Critique

### 🔴 5.1 Absence totale de tests automatisés
```
modules/crm/src/  → aucun dossier /tests/ trouvé
```
**Problème** : Le module CRM est le cœur fonctionnel de l'ERP. Il n'y a aucun test unitaire ni fonctionnel. Les régressions ne sont détectées qu'en production. En particulier :
- La logique de conversion Lead → Opportunité → Tiers (workflow complexe) n'est pas testée
- Le scoring des leads, les règles de statut, les calculs de probabilité
- Les cas limites (lead déjà PERDU, opportunité déjà GAGNE, etc.)

**Plan minimum avant prod** :
1. Tests Feature pour les routes CRUD principales (Lead, Opportunité, Tiers)
2. Tests pour le workflow `changerEtape('GAGNE')` (création automatique Tiers)
3. Tests pour la validation des FormRequests

---

## 6. Performance — Majeur

### 🟠 6.1 N+1 query possible dans les relations Tiers
```php
// TiersController::show() → tiersService->getAllTiers($id) :
// Si le service charge le tiers avec toutes ses relations (contacts, relances, opportunites, factures...)
// → potentiellement 5-10 queries supplémentaires par tiers
```
**Recommandation** : Vérifier que `TiersService::getAllTiers()` utilise `with(['contacts', 'relances', 'opportunites'])` et non des appels lazy. Utiliser `debugbar` ou `telescope` pour profiler les requêtes.

---

### 🟠 6.2 `getOpportunitesWithFilters()` — pas de limite max per_page (répété ici en contexte service)
Le service reçoit `$perPage` sans validation de borne maximale. Si le contrôleur ne valide pas, le service peut exécuter une requête Eloquent sans limite réelle.

---

### 🟡 6.3 `LeadStatistiqueController` — calculs non mis en cache
```php
Route::get('/statistiques', [LeadStatistiqueController::class, 'getStatistiques']);
Route::get('/indicateurs-avances', [LeadStatistiqueController::class, 'getIndicateursAvances']);
```
**Problème** : Les statistiques agrégées (taux de conversion, indicateurs avancés) sont probablement calculées à la volée sur toute la table leads. En production avec des milliers de leads, ces routes peuvent être lentes.

**Recommandation** : Mettre en cache Redis avec `Cache::remember()` pour 5-15 minutes, invalidé lors des mutations.

---

## 7. Journalisation — Mineur

### 🟡 7.1 Logs incohérents — certains controllers loguent, d'autres non
```php
// LeadController::createLead() → Log::error() ✓
// OpportuniteController::store() → aucun Log::error()
// TiersController::destroy() → aucun Log::error()
```
**Recommandation** : Standardiser le logging. Au minimum, logger toutes les exceptions avec `Log::error()` en incluant l'ID de la ressource et le contexte utilisateur.

---

### 🟡 7.2 Pas de logging des accès à des ressources sensibles
**Recommandation** : Logger les consultations de fiches Tiers, les suppressions, et les changements d'étape GAGNE/PERDU dans un journal d'audit (table `audit_logs`). Critique pour la conformité RGPD et les litiges commerciaux.

---

## 8. Documentation

### 🟡 8.1 Fichiers `.md` de recommandations existants mais pas à jour
```
modules/crm/RECOMMANDATIONS-PROD.md   ← existe déjà
modules/crm/MIGRATION_SUMMARY.md      ← état des migrations
modules/crm/CONTACTS_IMPLEMENTATION.md
```
**Action** : Vérifier que `RECOMMANDATIONS-PROD.md` est à jour avec les points de cet audit. Ne pas laisser deux documents contradictoires.

---

## Résumé des priorités — CRM Backend

| # | Problème | Sévérité | Effort |
|---|----------|----------|--------|
| 1.3 + 1.4 | Logique dans contrôleur sans transaction DB (changerEtape GAGNE) | 🔴 | 3h |
| 1.2 | OpportuniteController sans FormRequest | 🔴 | 2h |
| 1.1 | `auth()->id()` au lieu de AuthUserTrait dans TiersController | 🔴 | 15 min |
| 1.5 | FormRequest::authorize() = true partout | 🔴 | 2h |
| 5.1 | Aucun test automatisé | 🔴 | 1-2 jours |
| 2.1 | Modèle Crm.php vide avec guarded=[] | 🟠 | 15 min |
| 2.2 | Tiers guarded=[] — mass assignment | 🟠 | 30 min |
| 2.3 | generateCode() race condition | 🟠 | 1h |
| 3.1 + 3.2 | getAllLeads() + index() sans pagination | 🟠 | 30 min |
| 3.3 | per_page sans borne max | 🟠 | 5 min |
| 4.1 | Bulk email/SMS sans rate limiting | 🟠 | 15 min |
| 3.4 | sendErrorResponse() reçoit Exception brute | 🟠 | Revue ApiResponse |
| 4.3 | Route /{leadId}/historique dupliquée | 🟡 | 5 min |
| 4.4 | Notes sans scope tiers | 🟡 | 30 min |
| 6.3 | Statistiques non mises en cache | 🟡 | 2h |
| 7.2 | Pas de journal d'audit | 🟡 | 1 jour |
