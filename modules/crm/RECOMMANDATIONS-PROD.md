# Recommandations de mise en production — Module CRM
**Audit réalisé le :** 22 février 2026
**Périmètre :** Backend Laravel (`modules/crm/`) + Frontend Nuxt (`app/crm/`)
**Objectif :** Identifier les blocages, lenteurs et risques avant passage en production

---

## Table des matières
1. [Problèmes critiques (bloquants prod)](#1-problèmes-critiques--bloquants-production)
2. [Performance et requêtes](#2-performance-et-requêtes)
3. [Base de données — indexes manquants](#3-base-de-données--indexes-manquants)
4. [Sécurité](#4-sécurité)
5. [Service OpenAI](#5-service-openai)
6. [Redondances et qualité de code](#6-redondances-et-qualité-de-code)
7. [Frontend — lenteurs et UX](#7-frontend--lenteurs-et-ux)
8. [Plan d'action priorisé](#8-plan-daction-priorisé)

---

## 1. Problèmes critiques — Bloquants production

### 1.1 `APP_DEBUG=true` dans `.env`
**Fichier :** `.env:4`
**Impact :** En production, affiche les stack traces complètes avec chemins serveur, variables d'environnement et structure de la base. Exploitable par un attaquant.
**Correction :** `APP_DEBUG=false` en production, avec un handler d'erreur centralisé.

---

### 1.2 Credentials exposés dans `.env`
**Fichier :** `.env`
```
DB_PASSWORD=asnec-erp-api      # Mot de passe faible et prévisible
WIREPICK_PASSWORD=WirePlkou++@U # Credential SMS en clair
```
**Impact :** Credential SMS opérationnel dans le fichier. Si le `.env` fuite (logs, S3 mal configuré, repo git), accès au service SMS.
**Correction :** Changer les mots de passe avant prod. Ne jamais committer `.env`.

---

### 1.3 Race condition sur les codes générés
**Fichiers :**
- `src/App/Models/Opportunite.php` — `generateCodeOpportunite()`
- `src/App/Models/Tiers.php:40-56` — `generateCode()`

**Problème :** Deux utilisateurs créant simultanément → même code généré.
```php
// Tiers.php:48-53 — Lecture PUIS écriture sans verrou
$lastTiers = self::withTrashed()->orderBy('id', 'desc')->first();
$nextNumber = $lastTiers ? $lastTiers->id + 1 : 1; // Race condition
```
**Correction :** Utiliser `DB::statement('LOCK TABLES ... WRITE')`, une séquence dédiée, ou `uniqueIds()` avec UUID.

---

### 1.4 UNIQUE NULLABLE sur `code_lead_sys`
**Fichier :** `src/Database/Migrations/2025_08_01_103507_create_leads_table.php`
**Problème :** Contrainte `UNIQUE` sur colonne `nullable`. MySQL autorise plusieurs valeurs `NULL` dans une colonne UNIQUE → incohérence données.
**Correction :** Rendre `code_lead_sys` NOT NULL ou retirer la contrainte UNIQUE.

---

### 1.5 `$guarded = []` sur 5 modèles critiques (mass assignment)
**Fichiers :** `Lead.php:16`, `Tiers.php:18`, `ActiviteCrm.php:16`, `Crm.php:20`, `Note.php:14`
**Problème :** Toutes les colonnes sont assignables en masse. Un champ injecté dans une requête HTTP peut modifier n'importe quelle colonne de la base.
```php
// Exemple d'exploit
POST /crm/leads { "score": 100, "created_by": 1, "deleted_at": null }
```
**Correction :** Remplacer `$guarded = []` par `protected $fillable = [...]` avec les colonnes autorisées explicites.

---

### 1.6 `CrmGlobalAssistantController` — charge toute la base en mémoire
**Fichier :** `src/App/Http/Controllers/CrmGlobalAssistantController.php:92,105,120`
```php
Lead::with([7 relations])->where('etat_lead', '!=', 'PERDU')->get(); // TOUS les leads
Opportunite::with([5 relations])->get(); // TOUTES les opportunités
Tiers::with([4 relations])->get(); // TOUS les tiers
```
**Impact :** À 5 000 leads : timeout serveur probable. À 50 000 : crash OOM.
**Correction :** Charger uniquement les champs nécessaires avec `->select([...])`, puis agréger côté SQL :
```php
// Au lieu de ->get() puis ->groupBy()->count() côté PHP :
Lead::select('etat_lead', DB::raw('count(*) as total'))->groupBy('etat_lead')->get();
```

---

## 2. Performance et requêtes

### 2.1 Eager loading automatique sur Lead — toujours actif
**Fichier :** `src/App/Models/Lead.php:33`
```php
protected $with = ['sourceLead', 'secteurActivite'];
```
**Impact :** Chaque requête Lead (même un simple `Lead::count()`) lance 2 requêtes supplémentaires.
**Correction :** Retirer `$with` et charger explicitement avec `->with(...)` uniquement là où c'est nécessaire.

---

### 2.2 N+1 dans ActiviteCrmController
**Fichier :** `src/App/Http/Controllers/ActiviteCrmController.php:147-202`
**Problème :** Code identique répété 3 fois — transformation manuelle avec accès relation dans une boucle :
```php
$activites->map(function ($activite) {
    $arr = $activite->toArray();
    if ($activite->typeActivite) {           // ← Requête SQL par activité
        $arr['typeActivite'] = $activite->typeActivite->toArray();
    }
});
```
**Correction :** Charger `typeActivite` avec `->with('typeActivite')` dès la requête initiale et laisser Eloquent sérialiser.

---

### 2.3 Requêtes multiples au lieu d'un GROUP BY — LeadStatistiqueService
**Fichier :** `src/App/Services/LeadStatistiqueService.php:73-79`
```php
$total     = $query->count();               // Requête 1
$nouveaux  = (clone $query)->where('etat_lead', 'NOUVEAU')->count();   // Requête 2
$qualifies = (clone $query)->where('etat_lead', 'QUALIFIE')->count();  // Requête 3
// + 3 autres clones
```
**Correction :**
```php
$stats = $query->select('etat_lead', DB::raw('count(*) as total'))
               ->groupBy('etat_lead')
               ->pluck('total', 'etat_lead');
```

---

### 2.4 `Lead::count()` redondant dans handleEmailGeneration
**Fichier :** `src/App/Http/Controllers/LeadController.php:544`
```php
Lead::count(), // Requête SQL séparée à chaque génération d'email
```
**Impact :** Requête inutile envoyée à chaque chat email.
**Correction :** Passer le total dans le DTO depuis un cache ou retirer si non nécessaire.

---

### 2.5 getAllActivites() sans pagination
**Fichier :** `src/App/Services/ActiviteCrmService.php:18-25`
```php
return ActiviteCrm::with([...6 relations...])->orderBy('date_debut', 'desc')->get();
```
**Impact :** 10 000+ activités → charge tout en mémoire, timeout.
**Correction :** Ajouter `->paginate(50)` ou `->limit(200)`.

---

### 2.6 RaisonPerte/TypeActivite/SourceLead — lookup tables sans cache
**Fichiers :** `RaisonPerteService.php`, `TypeActiviteTiersService.php`, `SourceLeadService.php`, `VilleService.php`
**Problème :** Données quasi-statiques rechargées depuis la DB à chaque requête.
**Correction :**
```php
// Dans chaque service de lookup :
return Cache::remember('raisons_perte_actives', 3600, fn() =>
    RaisonPerte::where('actif', true)->get()
);
// Invalider le cache lors d'un update/create.
```

---

### 2.7 ContactTiersController — 3 COUNT() séparés
**Fichier :** `src/App/Http/Controllers/ContactTiersController.php:260-268`
```php
'total_contacts'  => ContactTiers::where('tiers_id', $tiersId)->count(),  // Requête 1
'contacts_actifs' => ContactTiers::where('tiers_id', $tiersId)->where('actif', true)->count(), // Requête 2
'contacts_email'  => ContactTiers::where('tiers_id', $tiersId)->whereNotNull('email')->count(), // Requête 3
```
**Correction :** Une seule requête avec `select` conditionnel ou `DB::raw`.

---

## 3. Base de données — indexes manquants

### 3.1 Table `notes` — aucun index sur FK
**Fichier :** `Database/Migrations/2025_10_24_200000_create_notes_table.php`
**CRITIQUE** : La table notes n'a aucun index sur ses clés étrangères.
```sql
-- Manquent :
CREATE INDEX idx_notes_lead_id ON notes(lead_id);
CREATE INDEX idx_notes_tiers_id ON notes(tiers_id);
CREATE INDEX idx_notes_opportunite_id ON notes(opportunite_id);
CREATE INDEX idx_notes_created_at ON notes(created_at);
CREATE INDEX idx_notes_lead_created ON notes(lead_id, created_at); -- composite
```

---

### 3.2 Table `tiers` — 10+ indexes manquants
**Fichier :** `Database/Migrations/2025_08_14_100000_create_tiers_table.php`
```sql
-- Manquent (filtres et tris fréquents) :
CREATE INDEX idx_tiers_type ON tiers(type);
CREATE INDEX idx_tiers_actif ON tiers(actif);
CREATE INDEX idx_tiers_type_tiers ON tiers(type_tiers);
CREATE INDEX idx_tiers_secteur_activite_id ON tiers(secteur_activite_id);
CREATE INDEX idx_tiers_source_leads_id ON tiers(source_leads_id);
CREATE INDEX idx_tiers_ville_id ON tiers(ville_id);
CREATE INDEX idx_tiers_email ON tiers(email);
CREATE INDEX idx_tiers_date_derniere_action ON tiers(date_derniere_action);
CREATE INDEX idx_tiers_type_actif ON tiers(type, actif); -- composite fréquent
```

---

### 3.3 Table `leads` — FK non indexées
**Fichier :** `Database/Migrations/2025_08_01_103507_create_leads_table.php`
```sql
-- Manquent :
CREATE INDEX idx_leads_raison_perte_id ON leads(raison_perte_id);
CREATE INDEX idx_leads_raison_gagne_id ON leads(raison_gagne_id);
CREATE INDEX idx_leads_budget_estimatif ON leads(budget_estimatif); -- souvent trié
CREATE INDEX idx_leads_interet ON leads(interet);
```

---

### 3.4 Tables `raison_perte` et `raison_gagne` — sans index
**Fichiers :** `2024_11_02_155312_create_raison_perte_table.php`, `2025_08_01_103499_create_raison_gagne_table.php`
```sql
CREATE INDEX idx_raison_perte_actif ON raison_perte(actif);
CREATE INDEX idx_raison_gagne_actif ON raison_gagne(actif);
```

---

### 3.5 Table `leads_agents` — agent_id non indexé isolément
**Fichier :** `2025_08_01_103508_create_leads_agents_table.php`
L'index UNIQUE couvre `[lead_id, agent_id]` mais pas `agent_id` seul → requêtes "leads d'un agent" font un full scan.
```sql
CREATE INDEX idx_leads_agents_agent_id ON leads_agents(agent_id);
```

---

### 3.6 Téléphone VARCHAR(20) trop court
**Fichiers :** `contact_tiers`, `opportunite_contacts`
Certains pays ont des numéros de 24 caractères avec l'indicatif. VARCHAR(20) peut tronquer.
**Correction :** `VARCHAR(30)` — modification légère, pas de migration destructive.

---

### 3.7 Soft-deletes manquants sur tables critiques
Données supprimées = perdues définitivement sur :
- `activite_crm` — activités commerciales non récupérables
- `lead_contacts` — contacts supprimés sans trace
- `contact_tiers` — contacts tiers supprimés sans trace
- `opportunite_contacts` — contacts opportunité supprimés sans trace

**Correction :** Ajouter `$table->softDeletes()` + `use SoftDeletes` sur ces modèles.

---

### 3.8 `type_tiers` doublon de `type` dans la table tiers
**Fichier :** `2025_08_14_100000_create_tiers_table.php:76-78`
Les colonnes `type` et `type_tiers` semblent stocker la même valeur (CLIENT/FOURNISSEUR).
**Vérifier** si `type_tiers` est réellement utilisé différemment ou si l'une peut être supprimée.

---

## 4. Sécurité

### 4.1 Validation authorize() toujours `true`
**Fichiers :** La majorité des `FormRequest` du module (`ChatLeadRequest`, `StorePropositionCommercialeRequest`, etc.)
```php
public function authorize(): bool { return true; }
```
En production, `authorize()` doit vérifier les permissions réelles.
**Correction :** Au minimum `return Auth::check()`. Idéalement : vérification de rôle (`$request->user()->can('create-leads')`).

---

### 4.2 Import inutilisé dans Tiers.php
**Fichier :** `src/App/Models/Tiers.php:12`
```php
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
```
Cette classe est utilisée mais via string dans d'autres lignes — à vérifier si `$model->compteClient` est bien protégé par FillablePolicy.

---

### 4.3 Middleware CORS hors du groupe auth
**Fichier :** `src/Routes/api.php`
```php
Route::prefix("api/v1/crm")->middleware(['cors'])->group(function(){
    Route::middleware(["auth:api", ...])->group(function(){
```
CORS est appliqué avant l'auth. Des requêtes pré-flight OPTIONS passent sans authentification — comportement attendu, mais vérifier que les OPTIONS ne retournent pas de données.

---

### 4.4 `.env.example` incomplet
**Manquent :**
```env
OPENAI_API_KEY=sk-prod-...
OPENAI_API_KEY_DEV=sk-dev-...
```
Sans ces entrées dans `.env.example`, un développeur ne sait pas que ces variables sont nécessaires → erreur silencieuse en prod si absent.

---

## 5. Service OpenAI

**Fichier :** `app/Services/OpenAIService.php`

### 5.1 Pas de retry sur rate limit (429)
```php
// Ligne ~340 : En cas de 429, le service remonte une exception.
// Aucun retry avec backoff exponentiel.
```
**Impact :** En charge, les appels OpenAI échouent définitivement sans retenter.
**Correction :**
```php
// Implémenter un retry avec backoff :
$retries = 0;
while ($retries < 3) {
    $response = Http::withHeaders([...])->post(...);
    if ($response->status() === 429) {
        sleep(pow(2, $retries));
        $retries++;
        continue;
    }
    break;
}
```

### 5.2 Pas de cache des réponses
Deux utilisateurs posant la même question déclenchent deux appels API distincts.
**Correction :** Cache avec TTL sur les analyses non sensibles au temps :
```php
$cacheKey = 'openai_' . md5($task->value . $userMessage . $systemPrompt);
return Cache::remember($cacheKey, 1800, fn() => $this->callApi(...));
```

### 5.3 Timeout 60s insuffisant pour GPT-4o vision
**Fichier :** `app/Services/OpenAIService.php:49`
GPT-4o avec analyse d'image peut prendre 90-120 secondes. Augmenter à 120s pour les tâches vision.

### 5.4 Pas de validation de la clé API au boot
```php
// Le service accepte silencieusement une clé vide.
// Si OPENAI_API_KEY n'est pas dans .env, les appels échoueront avec une erreur 401 non explicite.
```
**Correction :**
```php
public function __construct() {
    $this->apiKey = ...;
    if (empty($this->apiKey)) {
        throw new \RuntimeException('OpenAI API key not configured. Check OPENAI_API_KEY in .env.');
    }
}
```

### 5.5 Limite max_tokens artificiellement basse
**Fichier :** `app/Services/OpenAIService.php:106`
Validation `<= 4096` mais GPT-4o supporte 128k tokens. Les tâches `ACCOUNTING_ANALYSIS` (4000 tokens) passent, mais l'erreur en cas de dépassement ne sera pas explicite.

---

## 6. Redondances et qualité de code

### 6.1 Code logique dupliqué — ActiviteCrmController
**Fichier :** `src/App/Http/Controllers/ActiviteCrmController.php`
Blocs de validation et de transformation `toArray()` répétés à l'identique aux lignes 43-82 et 87-126 (create vs update).
**Correction :** Extraire la validation commune dans un `FormRequest` partagé et la transformation dans une méthode privée.

---

### 6.2 Logique `setPrincipal` dans le contrôleur (3x)
**Fichier :** `src/App/Http/Controllers/LeadContactController.php:66-69, 109-113, 177-179`
La désactivation des autres contacts principaux est répétée dans `create`, `update` et `setPrincipal`.
**Correction :** Méthode sur le modèle :
```php
// LeadContact.php
public static function setPrincipalForLead(int $leadId, int $contactId): void {
    self::where('lead_id', $leadId)->update(['principal' => false]);
    self::where('id', $contactId)->update(['principal' => true]);
}
```

---

### 6.3 Dead code — CrmService
**Fichier :** `src/App/Services/CrmService.php`
```php
public function validateBusinessRules(array $data): bool {
    // Ajouter ici les règles de validation métier
    return true; // Ne fait rien
}
```
**Correction :** Supprimer.

---

### 6.4 Naming incohérent sur les méthodes de relations
- `Lead.php` : `created_by()`, `updated_by()` (snake_case)
- `Opportunite.php` : `createdBy()`, `updatedBy()` (camelCase)
- `RaisonPerte.php` : `createdBy()`, `updatedBy()` (camelCase)

**Correction :** Choisir une convention (camelCase recommandé pour Eloquent) et unifier.

---

### 6.5 `getAllLeads()` jamais appelée
**Fichier :** `src/App/Services/LeadService.php:24-31`
La méthode `getAllLeads()` charge 7 relations sur tous les leads sans filtres. Elle n'est appelée nulle part dans le code analysé.
**Correction :** Supprimer ou documenter explicitement son usage.

---

### 6.6 Logging dupliqué : Observer ET Service
L'historique des leads est loggé à la fois dans les Observers (`ActiviteCrmObserver`, `LeadContactObserver`) ET dans `HistoriqueLeadService`.
**Impact :** Risque de doublons en base de données sur certaines actions.
**Correction :** Choisir une seule approche — Observer recommandé pour les automatismes.

---

## 7. Frontend — lenteurs et UX

### 7.1 Stores référentiels rechargés à chaque navigation
**Fichiers :** `pages/crm/leads/index.vue:155-162`, `pages/crm/opportunites/index.vue:127-134`
`sourceLeadStore.all()`, `secteurActiviteStore.all()` sont appelés à chaque montage de page.
**Correction :** Charger une seule fois dans le layout CRM ou un middleware Nuxt, avec flag `isLoaded`.

---

### 7.2 `filteredRowsForKanban` + tri redondant dans `kanbanColumns`
**Fichier :** `pages/crm/leads/index.vue`
Deux computed enchaînés : `filteredRowsForKanban` filtre, puis `kanbanColumns` retrie. Si `q` change, les deux se recalculent en cascade.
**Correction :** Fusionner en un seul `computed` ou mémoïser le tri avec `watchEffect`.

---

### 7.3 Création tiers — double requête HTTP
**Fichier :** `stores/tiers.ts:369-449`
Après un `POST`, le store fait un `GET` immédiat pour récupérer l'objet complet.
**Correction :** Le backend doit retourner le tiers complet dans la réponse du `POST`. Évite 1 aller-retour réseau par création.

---

### 7.4 `v-for` avec `:key="index"` dans 6 fichiers
**Fichiers :** `pages/crm/tiers/create.vue`, `pages/crm/opportunites/[id]/proposition/create.vue`, `pages/crm/devis/[id]/edit.vue`, et 3 autres.
Utiliser l'index comme clé empêche Vue d'optimiser les re-renders lors de réordonnancement.
**Correction :** Utiliser `:key="item.id"` ou `:key="item.uuid"`.

---

### 7.5 Fonctions `getEtatLabel/Color` dupliquées dans 4+ fichiers
**Fichiers :** `pages/crm/leads/index.vue`, `pages/crm/leads/[id]/show.vue`, `pages/crm/opportunites/index.vue`
**Correction :** Créer `app/crm/utils/constants/states.ts` :
```ts
export const LEAD_STATES: Record<string, { label: string; color: string }> = {
  NOUVEAU:     { label: 'Nouveau',     color: 'blue'  },
  QUALIFIE:    { label: 'Qualifié',    color: 'cyan'  },
  PROPOSITION: { label: 'Proposition', color: 'yellow'},
  GAGNE:       { label: 'Gagné',       color: 'green' },
  PERDU:       { label: 'Perdu',       color: 'red'   },
  STANDBY:     { label: 'Standby',     color: 'gray'  },
}
```

---

### 7.6 Pattern `changeEtat/changeEtape` dupliqué (index + show)
**Fichiers :** `pages/crm/leads/index.vue:699-903`, `pages/crm/leads/[id]/show.vue:489-638`
Si un bug existe dans la validation raison_perte, il faut le corriger en 2 endroits.
**Correction :** Extraire dans `composables/useStateTransition.ts`.

---

### 7.7 `confirm()` natif pour suppressions
**Fichier :** `pages/crm/leads/index.vue:368`, `pages/crm/opportunites/index.vue:333`
```ts
const confirmed = confirm(`Supprimer le lead "${row.nom_complet}" ?`)
```
**Impact :** `confirm()` est bloquant, non stylé, et ne s'intègre pas dans le design Nuxt UI.
**Correction :** Utiliser `UModal` avec bouton "Confirmer" stylé.

---

### 7.8 `console.error/log` en production
**Fichiers :** 30+ fichiers — présent dans presque chaque `catch`.
**Impact :** Expose des données internes dans la console du navigateur.
**Correction :** Conditionner avec `if (import.meta.dev)` ou utiliser un logger centralisé désactivé en prod.

---

### 7.9 Types `any` massifs dans les stores
**Fichiers :** `stores/lead.ts:19-29`, `stores/opportunite.ts:43-50`, `stores/tiers.ts`
```ts
agents?: any[];      // Devrait être Agent[]
created_by?: any;    // Devrait être User
tiers?: any;         // Devrait être Tiers
```
**Impact :** Perte d'autocomplétion, de type-safety et d'erreurs détectées au build.
**Correction :** Définir des interfaces TypeScript pour chaque relation.

---

### 7.10 Pages géantes (>1 500 lignes)
- `pages/crm/leads/index.vue` — ~1 588 lignes
- `pages/crm/leads/[id]/show.vue` — ~1 954 lignes

**Impact :** Maintenabilité réduite, chargement initial plus lourd.
**Correction :** Extraire :
- `KanbanBoard.vue` (vue kanban des leads)
- `LeadListView.vue` (vue liste)
- Les onglets de show.vue en composants `LeadAgentsTab.vue`, `LeadRelancesTab.vue`, etc.

---

## 8. Plan d'action priorisé

### Priorité 1 — CRITIQUE (avant tout passage en production)

| # | Action | Fichier(s) |
|---|--------|-----------|
| P1.1 | `APP_DEBUG=false` en production | `.env` |
| P1.2 | Changer les mots de passe DB et SMS | `.env` |
| P1.3 | Remplacer `$guarded = []` par `$fillable` sur 5 modèles | `Lead.php`, `Tiers.php`, `ActiviteCrm.php`, `Crm.php`, `Note.php` |
| P1.4 | Corriger la race condition sur les codes générés | `Opportunite.php`, `Tiers.php` |
| P1.5 | Ajouter index sur table `notes` (4 index FK manquants) | Migration `create_notes_table` |
| P1.6 | Ajouter index sur table `tiers` (9 index manquants) | Migration `create_tiers_table` |
| P1.7 | Rendre `code_lead_sys` NOT NULL ou retirer UNIQUE | Migration leads |
| P1.8 | Refactoriser `CrmGlobalAssistantController` — SQL agrégé | `CrmGlobalAssistantController.php` |
| P1.9 | Valider la clé OpenAI au boot du service | `OpenAIService.php` |
| P1.10 | Ajouter `OPENAI_API_KEY` et `OPENAI_API_KEY_DEV` dans `.env.example` | `.env.example` |

---

### Priorité 2 — HAUTE (sprint de stabilisation)

| # | Action | Fichier(s) |
|---|--------|-----------|
| P2.1 | Retirer `protected $with` sur `Lead.php` | `Lead.php:33` |
| P2.2 | Ajouter cache sur les lookup tables (RaisonPerte, TypeActivite, etc.) | Services concernés |
| P2.3 | Corriger N+1 dans `ActiviteCrmController` | `ActiviteCrmController.php:147-202` |
| P2.4 | Remplacer 6 COUNT() séparés par GROUP BY | `LeadStatistiqueService.php`, `ContactTiersController.php` |
| P2.5 | Paginer `getAllActivites()` | `ActiviteCrmService.php` |
| P2.6 | Implémenter retry OpenAI (backoff exponentiel sur 429) | `OpenAIService.php` |
| P2.7 | Ajouter soft-deletes sur `activite_crm`, `lead_contacts`, `contact_tiers` | Migrations + Modèles |
| P2.8 | Remplacer `confirm()` natif par UModal | `leads/index.vue`, `opportunites/index.vue` |
| P2.9 | Index FK manquants sur `leads` (raison_perte_id, raison_gagne_id) | Migration |
| P2.10 | Augmenter timeout OpenAI à 120s pour tâches vision | `OpenAIService.php:49` |

---

### Priorité 3 — AMÉLIORATION (dette technique)

| # | Action | Impact |
|---|--------|--------|
| P3.1 | Extraire `LEAD_STATES` / `OPP_STATES` dans constants partagées | Supprime 4 duplications |
| P3.2 | Unifier naming des relations Eloquent (camelCase) | Cohérence codebase |
| P3.3 | Supprimer dead code (`CrmService.validateBusinessRules`, `getAllLeads()`) | Clarté |
| P3.4 | Extraire `useStateTransition.ts` (frontend) | Supprime duplication index+show |
| P3.5 | Typer `any` dans les stores TypeScript | Type safety |
| P3.6 | Retirer `console.error` ou conditionner à `import.meta.dev` | Sécurité console |
| P3.7 | Corriger `:key="index"` dans 6 fichiers Vue | Performance rendu |
| P3.8 | Cache des réponses OpenAI (TTL 30min) | Coût API réduit |
| P3.9 | Stores référentiels chargés une seule fois (layout CRM) | -4 requêtes par navigation |
| P3.10 | VARCHAR(30) pour champs téléphone | Compatibilité internationale |
| P3.11 | Décomposer les pages >1500 lignes en sous-composants | Maintenabilité |
| P3.12 | `authorize()` réel dans tous les FormRequest | Sécurité fine |

---

## Résumé chiffré

| Catégorie | Problèmes identifiés | Critiques | Bloquants prod |
|-----------|---------------------|-----------|---------------|
| Sécurité  | 6  | 3 | **OUI** |
| Performance SQL | 8 | 2 | Non |
| Indexes manquants | 15+ | 5 | Non |
| OpenAI Service | 5 | 2 | Non |
| Race conditions | 2 | 2 | **OUI** |
| Redondances backend | 6 | 0 | Non |
| Frontend perf | 5 | 0 | Non |
| Frontend qualité | 5 | 0 | Non |
| **TOTAL** | **~52** | **14** | **3 bloquants** |

> **Les 3 bloquants réels avant prod :** `APP_DEBUG=true`, `$guarded = []` sur modèles critiques, et le risque de collision de codes (race condition).
> Tout le reste peut être déployé progressivement après la mise en production initiale.
