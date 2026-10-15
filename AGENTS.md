# AGENTS — ASNEC-ERP-API

Guide de travail pour tout agent ou développeur intervenant sur ce projet Laravel.
Ce fichier décrit l'architecture, les conventions à respecter, les classes à utiliser et les optimisations prévues.

---

## 1. Vue d'ensemble du projet

- **Framework** : Laravel (PHP 8+)
- **Type** : API REST JSON
- **Architecture** : Modulaire — 23 modules métier indépendants
- **Authentification** : Laravel Passport (`auth:api`) + middleware `check.token.expiration`
- **Log channel** : `asnec-health` (utiliser ce channel pour tous les logs métier)

---

## 2. Structure du projet

```
ASNEC-HEALTH-API/
├── app/                        # Classes partagées transversales
│   ├── Http/Controllers/       # Controllers partagés + ApiResponse (classe de base)
│   ├── Http/Requests/          # (vide - toutes les validations sont dans les modules)
│   ├── Models/                 # Aliases backward-compatible uniquement (Personne, Agent)
│   ├── Services/               # Services partagés (AI, Notifications, Documents)
│   └── Traits/                 # AuthUserTrait (trait transversal)
├── asnec/                      # Utilitaires internes ASNEC
│   ├── Facades/ASNEC.php
│   └── Service/ASNEC.php       # Génération de codes (NEP, Ticket, Prescription...)
├── modules/                    # Modules métier (un dossier = un domaine)
│   └── raa/                    # Module principal : Réception, Admissions, Assurances
│       └── src/
│           ├── App/
│           │   ├── Http/Controllers/
│           │   ├── Http/Request/
│           │   ├── Interfaces/
│           │   ├── Models/
│           │   ├── Services/
│           │   └── Providers/
│           ├── database/
│           │   ├── migrations/
│           │   ├── factories/
│           │   └── seeders/
│           ├── routes/
│           │   └── api.php
│           └── Nip/            # Génération du NIP patient
└── routes/
    └── api.php                 # Point d'entrée global des routes
```

---

## 3. Pattern architectural — À respecter impérativement

### 3.1 Chaîne de responsabilité

```
Route → Controller → Service → Model → DB
```

Chaque couche a un rôle unique. Ne pas mélanger la logique métier dans les controllers.

### 3.2 Rôle de chaque couche

| Couche | Responsabilité |
|---|---|
| **Route** | Déclarer l'URL, le middleware, le controller |
| **Controller** | Recevoir la requête, appeler le service, retourner la réponse |
| **Service** | Toute la logique métier (transactions, vérifications, création en cascade) |
| **Interface** | Contrat du service — toujours créer une interface pour chaque service |
| **Model** | Définir les relations Eloquent, les casts, les fillable |
| **Request** | Valider les données entrantes — ne jamais valider dans le controller |

### 3.3 FormRequest — Obligatoire pour tout endpoint d'écriture

**Toute route POST, PUT ou DELETE doit utiliser une classe FormRequest dédiée.** Il est interdit d'utiliser `Validator::make()` dans un controller ou `$request->validate()` inline.

Chaque FormRequest doit :
- Étendre `Illuminate\Foundation\Http\FormRequest`
- Avoir `authorize(): bool` retournant `true`
- Déclarer `rules(): array` avec toutes les règles
- Déclarer `messages(): array` avec tous les messages en français
- Exposer des méthodes de transformation si les données doivent être scindées (ex: `personneData()`, `agentData()`)

```php
// modules/{module}/src/App/Http/Request/StoreMonEntiteRequest.php
class StoreMonEntiteRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'nom'  => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'unique:ma_table,code'],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required'  => 'Le nom est obligatoire.',
            'code.required' => 'Le code est obligatoire.',
            'code.unique'   => 'Ce code est déjà utilisé.',
        ];
    }
}
```

> **Nommage** : `Store{Entite}Request` pour création, `Update{Entite}Request` pour mise à jour.
> **Emplacement** : `modules/{module}/src/App/Http/Request/`

### 3.4 ApiResource — Obligatoire pour toute réponse de données

**Tout controller doit passer ses données par une `JsonResource` avant de les envoyer via `sendSuccessResponse()`.** Il est interdit de retourner un modèle Eloquent ou une collection brute directement.

Les ApiResources servent à :
- Contrôler précisément ce qui est exposé (ne jamais tout exposer)
- Filtrer les champs sensibles (`created_by`, `updated_by`, clés internes)
- Exposer les relations conditionnellement avec `whenLoaded()`
- Avoir deux niveaux d'exposition : **liste** (léger) et **détail** (complet)

**Convention de nommage et d'emplacement :**
```
modules/{module}/src/App/Http/Resources/
├── MonEntiteResource.php         → détail complet (show, store, update)
└── MonEntiteListResource.php     → liste allégée (index, search, toDays)
```

**Structure type :**
```php
class MonEntiteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'    => $this->id,
            'nom'   => $this->nom,

            // Relation toujours affichée — le service doit l'avoir chargée en amont
            'relation' => new AutreResource($this->relation),

            // Collection de relation — toujours exposée
            'items' => $this->items->map(fn($i) => [
                'id'  => $i->id,
                'nom' => $i->nom,
            ]),

            // Relation nullable — vérifier avant d'accéder
            'optionnel' => $this->optionnel ? ['id' => $this->optionnel->id] : null,

            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
```

**Usage dans le controller :**
```php
// Objet unique
return $this->sendSuccessResponse('Trouvé', new MonEntiteResource($entity));

// Collection
return $this->sendSuccessResponse('Liste', MonEntiteResource::collection($entities));

// Liste allégée
return $this->sendSuccessResponse('Liste', MonEntiteListResource::collection($entities));
```

**Règles :**
- Ne jamais exposer : `created_by` (ID brut), `updated_by` (ID brut), `deleted_at`, `personne_id`, `*_id` internes
- Toujours utiliser `whenLoaded()` pour les relations — jamais accéder à une relation non chargée dans une Resource
- Si une relation doit être exposée dans la liste, l'inclure dans `$relationsListe` du service
- `MonEntiteListResource` doit être significativement plus léger que `MonEntiteResource`

### 3.5 Controller type

```php
class MonController extends ApiResponse  // Toujours étendre ApiResponse
{
    public function __construct(private MonService $monService) {}

    public function index(): JsonResponse
    {
        try {
            $data = $this->monService->getAll();
            return $this->sendSuccessResponse("Liste récupérée", $data);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StoreMonEntiteRequest $request): JsonResponse
    {
        try {
            $result = $this->monService->create($request->validated());
            return $this->sendSuccessResponse("Créé avec succès", $result, 201);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
```

### 3.4 Service type

```php
class MonService implements MonInterface
{
    use AuthUserTrait;  // Pour accéder à l'utilisateur connecté

    public function create(array $data): Model
    {
        DB::beginTransaction();
        try {
            // logique métier
            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage());
            throw $e;
        }
    }
}
```

---

## 4. Classes partagées — Toujours utiliser ces classes

### 4.1 `ApiResponse` — Classe de base des controllers
**Chemin** : `app/Http/Controllers/ApiResponse.php`
**Namespace** : `App\Http\Controllers\ApiResponse`

Méthodes disponibles :
```php
$this->sendSuccessResponse(string $message, $data = [], int $status = 200): JsonResponse
$this->sendErrorResponse(string $message, $data = [], int $status = 400): JsonResponse
$this->sendExceptionResponse(\Exception $e): JsonResponse  // Log automatique + 500
$this->checkPermission(string $ability): JsonResponse|null  // Vérif Gate
$this->permissionDeniedResponse(): JsonResponse             // 401
$this->departmentDeniedResponse(): JsonResponse             // 403
```

> Tous les controllers doivent étendre `ApiResponse`, jamais `Controller` directement.

---

### 4.2 `AuthUserTrait` — Accès à l'utilisateur connecté
**Chemin** : `app/Traits/AuthUserTrait.php`
**Namespace** : `App\Traits\AuthUserTrait`

Méthodes disponibles :
```php
$this->getAuthenticatedUserId(): int|string|null  // ID de l'utilisateur connecté
$this->getDepartmentId()                          // ID du département de l'agent
$this->getAgentId()                               // ID de l'agent connecté
$this->getServiceUrgence()                        // service_urgence du département
```

> Utiliser `use AuthUserTrait;` dans chaque service qui a besoin du contexte utilisateur.
> Ne jamais appeler `Auth::id()` directement dans un service — passer par ce trait.

---

### 4.3 `ASNEC` — Utilitaires de génération de codes
**Chemin** : `asnec/Service/ASNEC.php`
**Facade** : `asnec/Facades/ASNEC.php`

Méthodes disponibles :
```php
ASNEC::generateUniqueCode(Model $model, string $column, string $prefix, int $length = 8): string
ASNEC::generateNEP(): string          // Format : HGL-YYYY-MM-DD-XXXX (séquentiel/jour)
ASNEC::generateTicketNumber(): string // Format : RCP-AAAAMMJJ-XXXXX (séquentiel/jour)
ASNEC::generatePrescriptionCode(): string // Format : PRS-AAAAMMJJ-XXXXX
```

> Ces méthodes utilisent `DB::transaction` avec `lockForUpdate` pour éviter les doublons concurrents.

---

### 4.4 `Personne` — Modèle de base pour toute entité humaine
**Chemin** : `app/Models/Personne.php`

Toute personne (Patient, Agent, Utilisateur) est d'abord une `Personne`.
La relation est toujours : `Personne hasOne Patient`, `Personne hasOne Agent`, etc.

> Ne jamais stocker nom/prénom/date_naissance/sexe directement sur Patient ou Agent.
> Ces données appartiennent à `Personne`.

---

### 4.5 `Nip` — Génération du NIP patient
**Chemin** : `modules/raa/src/Nip/`
**Facade** : `Asnec\Raa\Nip\Facades\Nip`

```php
Nip::generate("BZV"): string  // Génère un NIP unique pour la ville BZV (Brazzaville)
```

> Toujours utiliser cette facade pour le NIP. Ne jamais générer de NIP manuellement.

---

## 5. Convention de nommage des routes

Toutes les routes API suivent ce format :
```
/api/v1/{module}/{ressource}/{action}
```

Exemples :
```
GET  /api/v1/raa/patients
POST /api/v1/raa/patients/create
GET  /api/v1/raa/patients/show/{id}
PUT  /api/v1/raa/patients/update/{id}
DELETE /api/v1/raa/patients/delete/{id}
POST /api/v1/raa/patients/search
```

Chaque groupe de routes doit avoir au minimum les middlewares :
```php
Route::middleware(['cors', 'auth:api', 'check.token.expiration'])
```

---

## 6. Convention de réponse JSON

Toutes les réponses suivent ce format strict :

**Succès :**
```json
{ "status": true, "msg": "Message", "data": {} }
```

**Erreur :**
```json
{ "status": false, "msg": "Message d'erreur", "data": {} }
```

**Exception (500) :**
```json
{ "status": false, "msg": "Une erreur s'est produite", "errors": "détail de l'exception" }
```

---

## 7. Gestion des transactions

Toute opération d'écriture impliquant plusieurs modèles doit utiliser une transaction :

```php
DB::beginTransaction();
try {
    // opérations
    DB::commit();
} catch (\Exception $e) {
    DB::rollBack();
    Log::channel('asnec-health')->error($e->getMessage(), ['trace' => $e->getTraceAsString()]);
    throw $e;
}
```

> Ne jamais laisser une opération multi-modèles sans transaction.

---

## 8. Création d'un nouveau module

Pour ajouter un nouveau module, reproduire exactement cette structure :

```
modules/{nom}/
└── src/
    ├── App/
    │   ├── Http/
    │   │   ├── Controllers/
    │   │   └── Request/
    │   ├── Interfaces/
    │   ├── Models/
    │   ├── Services/
    │   └── Providers/
    │       └── {Nom}ServiceProvider.php
    ├── database/
    │   ├── migrations/
    │   ├── factories/              ← {Entite}Factory.php
    │   └── seeders/
    │       ├── {Nom}Seeder.php    ← agrégateur (seul appelé par DatabaseSeeder)
    │       └── {Entite}Seeder.php ← seeders individuels
    └── routes/
        └── api.php
```

Le `ServiceProvider` doit être enregistré dans `config/app.php`.

> Pour les conventions détaillées sur les seeders et factories, voir **section 9**.

---

## 9. Seeders & Factories — Convention par module

> **Cette convention s'applique à tous les modules, présents et futurs.**
> Tout nouveau module qui introduit des seeders ou des factories doit respecter ce pattern sans exception.

### Règle : un seeder agrégateur par module

Chaque module qui a des seeders expose **un seeder d'entrée unique** nommé `{Nom}Seeder` (ex: `IdentificationSeeder`, `ReferentielsSeeder`).
Ce seeder agrégateur appelle en interne tous les seeders du module.

`DatabaseSeeder` n'appelle **jamais** directement les seeders individuels d'un module — il appelle uniquement le seeder agrégateur.

```php
// ✅ Correct dans DatabaseSeeder.php
IdentificationSeeder::class,

// ❌ Interdit dans DatabaseSeeder.php
PersonneSeeder::class,   // seeder interne — passe par IdentificationSeeder
AgentSeeder::class,      // idem
```

### Structure attendue

```
modules/{nom}/src/database/
├── migrations/
├── factories/
│   └── {Entite}Factory.php   ← namespace Asnec\{Nom}\Database\Factories
└── seeders/
    ├── {Nom}Seeder.php       ← agrégateur, appelé par DatabaseSeeder
    └── {Entite}Seeder.php    ← seeders individuels, appelés par {Nom}Seeder
```

### Namespaces

```
Asnec\{Nom}\Database\Factories\{Entite}Factory
Asnec\{Nom}\Database\Seeders\{Nom}Seeder       ← agrégateur
Asnec\{Nom}\Database\Seeders\{Entite}Seeder    ← individuel
```

### Factories et modèles

Chaque modèle déclare `newFactory()` pointant vers sa factory dans le module :

```php
protected static function newFactory()
{
    return \Asnec\{Nom}\Database\Factories\{Entite}Factory::new();
}
```

> Ne jamais laisser `newFactory()` pointer vers `Database\Factories\*` (namespace global) pour un modèle appartenant à un module.

---

## 10. Module Identification — Points clés

Le module identification (`modules/identification`) est le module de base du système. Il gère toutes les **entités humaines** : Personne, Agent, Patient.

**Namespace** : `Asnec\Identification\App\...`

**Ce qu'il contient :**
- `Personne` — Entité de base pour toute personne physique (nom, prénom, sexe, date de naissance, pièce d'identité, etc.)
- `Agent` — Membre du personnel (hérite de Personne via relation)
- `Patient` — Patient de l'établissement (hérite de Personne via relation)

**Routes** : `/api/v1/identification/`
- `GET/POST/PUT/DELETE /personnes/*`
- `GET/POST/PUT/DELETE /agents/*`
- `GET/POST/PUT/DELETE /patients/*`

**Aliases backward-compatible :**
- `App\Models\Personne` → alias de `Asnec\Identification\App\Models\Personne`
- `App\Models\Agent` → alias de `Asnec\Identification\App\Models\Agent`
- `Asnec\Raa\App\Models\Patient` → alias de `Asnec\Identification\App\Models\Patient`

Ces aliases permettent aux 23+ autres modules de continuer à fonctionner sans modification.

**Règle importante :**
> Ne jamais stocker nom/prénom/date_naissance/sexe directement sur Patient ou Agent. Ces données appartiennent à `Personne`. La relation est toujours : `Personne hasOne Patient`, `Personne hasOne Agent`.

---

## 11. Module RAA — Points clés

Le module RAA (`modules/raa`) est le module central du système.

**Domaines couverts :**
- Patients (création, recherche, urgence, duplication)
- Réceptions (check-in patient, NEP, tickets)
- Rendez-vous (créneaux, disponibilités, rappels SMS)
- Admissions (hospitalisation par département)
- Facturation (factures, prestations, statuts de paiement)
- Paiements (encaissements, accomptes)
- Réductions (workflow approbation/rejet)
- Assurances (liaison patient-assureur, prestations couvertes)
- Antécédents médicaux (informations sanitaires, vaccinations, habitudes de vie, mobilité, sensoriel)

**Namespace du module :**
```php
namespace Asnec\Raa\App\...;
```

**Relations importantes à connaître :**
```
Personne → Patient → TypePatient → Assurance → AssurancePrestation
Patient → Reception → Admission
Patient → InformationSanitaire → [Antecedent, AntVaccination, HabitudeVie, PbMobilite, PbSensoriel]
Reception → Facture → FacturePrestation
Facture → Paiement → PaiementPrestation
Facture → Reduction → ReductionPrestation
```

---

## 12. Optimisations futures

Ces points sont identifiés comme à améliorer. Toute intervention sur le code doit tenir compte de ces orientations.

### 10.1 N+1 — Eager loading à optimiser
Le `PatientService` charge 20+ relations d'un coup avec `Patient::with($this->relations)`.
Cela fonctionne mais charge beaucoup de données inutilement sur les listings.
- **À faire** : Créer deux niveaux de relations — `$relationsListe` (léger, pour index) et `$relationsDetail` (complet, pour show).

### 10.2 Pagination manquante
La plupart des méthodes `getAll*()` retournent `->get()` sans pagination.
Sur de gros volumes (patients, receptions, factures), cela peut provoquer des timeouts.
- **À faire** : Remplacer `->get()` par `->paginate(50)` sur tous les endpoints de liste.

### 10.3 Génération de codes séquentiels — Scalabilité
`generateNEP()` et `generateTicketNumber()` utilisent `LIKE 'HGL-..-%'` + `lockForUpdate` + PHP max.
Ce pattern est correct pour un volume modéré mais peut créer des contentions à fort trafic.
- **À faire** : Migrer vers une table de séquences dédiée (`sequences`) avec une seule ligne par type de code, incrémentée par transaction.

### 10.4 Code commenté dans `updatePatient`
La logique de mise à jour de l'assurance dans `PatientService::updatePatient()` est entièrement commentée (lignes 321-391).
- **À faire** : Clarifier avec le métier et soit supprimer ce bloc, soit le réactiver et le tester.

### 10.5 Routes antécédents — Noms de méthodes incorrects
Dans `routes/api.php` du module RAA, les routes des antécédents (habitude-vies, vaccinations, pb-mobilites, pb-sensoriels) appellent des méthodes nommées `getAllRendezVous`, `getRendezVousById`, etc. qui sont des copier-coller erronés.
- **À faire** : Renommer les méthodes des contrôleurs d'antécédents avec les bons noms (`getAll`, `getById`, etc.) et aligner les routes.

### 10.6 Interfaces — Liaison par injection de dépendance
Les interfaces existent mais les services ne sont pas liés via le Service Container Laravel (pas de `bind` dans les providers).
- **À faire** : Dans chaque `ServiceProvider` de module, lier l'interface à son implémentation :
```php
$this->app->bind(PatientInterface::class, PatientService::class);
```
Puis injecter l'interface dans les controllers au lieu des classes concrètes.

### 10.7 Validation — `StorePersonneRequest` partagée
`StorePersonneRequest` est dans `app/Http/Requests/` et utilisée à travers plusieurs modules.
Si les règles changent pour un module spécifique, cela peut casser d'autres modules.
- **À faire** : Évaluer si chaque module doit avoir sa propre `StorePersonneRequest` étendue.

### 10.8 Tests — Aucun test existant
Le dossier `tests/` est vide. Le module RAA est critique (patients, paiements, assurances).
- **À faire** : Ajouter des tests Feature (pas de mocks DB) pour les flux critiques :
  - Création patient standard et assuré
  - Création réception + génération NEP
  - Création facture + paiement
  - Workflow réduction (création → approbation → rejet)

### 10.9 Logging structuré
Les logs utilisent `Log::channel('asnec-health')` mais le contenu est souvent un simple message string.
- **À faire** : Structurer les logs avec contexte systématique :
```php
Log::channel('asnec-health')->info('Patient créé', [
    'patient_id' => $patient->id,
    'user_id' => $this->getAuthenticatedUserId(),
    'nip' => $patient->nip
]);
```

---

## 12b. Architecture Multi-Tenant — SaaS Database-per-Tenant

L'ERP est multi-tenant : chaque client a sa propre base de données MySQL isolée. Un seul projet est déployé, la connexion DB est basculée dynamiquement à chaque requête.

> Documentation complète : `modules/tenants/AGENTS.md`

### Principe de fonctionnement

```
DB MASTER (erp_api) — connexion 'master'
  └── tenants, jobs, job_batches, failed_jobs, cache (tables système)

DB Tenant A (erp_tenant_clienta) — connexion 'tenant' dynamique
  └── toutes les tables ERP du client A

DB Tenant B (erp_tenant_clientb) — connexion 'tenant' dynamique
  └── toutes les tables ERP du client B
```

### Composants (module `tenants`)

| Composant | Fichier | Rôle |
|---|---|---|
| `Tenant` model | `modules/tenants/src/App/Models/Tenant.php` | `$connection = 'master'` — lit toujours la master DB |
| `TenantManager` | `modules/tenants/src/App/Services/TenantManager.php` | Singleton — bascule la connexion DB |
| `ResolveTenant` | `modules/tenants/src/App/Http/Middleware/ResolveTenant.php` | Résout le tenant en 1er sur chaque requête |
| `TenantAwareJob` | `modules/tenants/src/App/Traits/TenantAwareJob.php` | Trait pour les jobs en queue |

### Ordre d'exécution des middlewares

```
cors → resolve.tenant → auth:api → check.token.expiration
```

`resolve.tenant` doit toujours être **avant** `auth:api`.

### Identification du tenant

- **Production** : sous-domaine → `clientA.erp.com` → slug `clientA`
- **Développement local** : header HTTP → `X-Tenant: clientA`

### Jobs en queue — règle obligatoire

Tout job `ShouldQueue` qui interroge la DB tenant doit utiliser `TenantAwareJob` :

```php
use Asnec\Tenants\App\Traits\TenantAwareJob;

class MonJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, TenantAwareJob;

    public function __construct() { $this->captureTenant(); } // en dernier
    public function handle()      { $this->bootTenant();     } // en premier
}
```

- `captureTenant()` capture le slug pendant la requête HTTP et le stocke dans le payload
- `bootTenant()` recharge la connexion côté worker avant tout accès DB
- Utiliser `Mail::send()` — jamais `Mail::queue()` à l'intérieur d'un job

### Queue — Configuration

Les tables `jobs`, `job_batches`, `failed_jobs` sont dans la master DB.
```
# config/queue.php  →  'connection' => env('DB_QUEUE_CONNECTION', 'master')
# .env              →  DB_QUEUE_CONNECTION=master
```

### Broadcasting auth

`routes/channels.php` déclare `Broadcast::routes(['middleware' => ['api', 'resolve.tenant', 'check.token.expiration']])` pour que `/broadcasting/auth` ait accès à la DB tenant.

### Règles obligatoires

- **Ne jamais** ajouter `$connection` à un modèle métier
- **Exception unique** : `Tenant::$connection = 'master'` — NE PAS MODIFIER
- Ne jamais hardcoder `DB::connection('mysql')` dans le code métier
- Toute route doit avoir `resolve.tenant` dans son middleware
- Tout job touchant la DB tenant doit utiliser `TenantAwareJob`

### Commandes Artisan

```bash
php artisan tenant:create "Client A" clienta --db=erp_tenant_clienta
php artisan tenant:migrate clienta
php artisan tenant:migrate-all
php artisan tenant:setup clienta --name="Client A SARL" --seed
php artisan migrate --database=master   # première installation
```

### Scheduler communication

```bash
# Dispatche un ProcessScheduledJob par tenant actif — déclenché toutes les minutes
php artisan communication:process-scheduled
php artisan communication:process-scheduled --tenant=clienta  # un seul tenant
```

---

## 13. Patterns CRUD ERP — Règles obligatoires

### 13.1 Middleware — Règle absolue

```php
// ✅ SEUL pattern autorisé
Route::prefix('api/v1/mon-module')->middleware(['cors', 'resolve.tenant'])->group(function () {
    Route::middleware(['check.token.expiration'])->group(function () {
        // routes protégées
    });
});

// ❌ INTERDIT — auth:api (Passport) cause des 401 aléatoires
Route::middleware(['auth:api'])
```

### 13.2 User model — Namespace obligatoire

```php
// ✅ CORRECT
use Asnec\Users\App\Models\User;

// ❌ INTERDIT — App\Models\User n'existe pas dans les modules
use App\Models\User;
```

La table `users` utilise la colonne `username`, pas `name`. Dans les eager loads et Resources :
```php
// Eager load
'createur:id,username'

// Resource
'name' => $this->createur->username,  // ← mapper username → name pour le frontend
```

### 13.3 Controller type

```php
class MonController extends ApiResponse
{
    use AuthUserTrait;

    public function __construct(protected IMonService $service) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $paginator = $this->service->lister($request->only([...]));
            return $this->sendSuccessResponse('Liste.', [
                'data'          => MonResource::collection($paginator->items()),
                'current_page'  => $paginator->currentPage(),
                'last_page'     => $paginator->lastPage(),
                'per_page'      => $paginator->perPage(),
                'total'         => $paginator->total(),
                'next_page_url' => $paginator->nextPageUrl(),
            ]);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $item = $this->service->getDetail($id);
            if (!$item) return $this->sendErrorResponse('Introuvable.', [], 404);
            return $this->sendSuccessResponse('Détail.', new MonDetailResource($item));
        } catch (\Exception $e) { return $this->sendExceptionResponse($e); }
    }

    public function store(StoreMonRequest $request): JsonResponse
    {
        try {
            $item = $this->service->creer($request->validated(), $this->getAuthenticatedUserId());
            return $this->sendSuccessResponse('Créé.', new MonDetailResource($item), 201);
        } catch (\Exception $e) { return $this->sendExceptionResponse($e); }
    }

    public function update(UpdateMonRequest $request, int $id): JsonResponse
    {
        try {
            $item = $this->service->modifier($id, $request->validated(), $this->getAuthenticatedUserId());
            // ← TOUJOURS retourner DetailResource après update, pas ListResource
            return $this->sendSuccessResponse('Mis à jour.', new MonDetailResource($item));
        } catch (\Exception $e) { return $this->sendExceptionResponse($e); }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->service->supprimer($id);
            return $this->sendSuccessResponse('Supprimé.');
        } catch (\Exception $e) { return $this->sendExceptionResponse($e); }
    }
}
```

### 13.4 Service type

```php
class MonService implements IMonService
{
    public function lister(array $filtres): LengthAwarePaginator
    {
        $perPage = min((int) ($filtres['per_page'] ?? 50), 200);  // ← JAMAIS ->get() seul
        return MonEntite::with([...])
            ->when(!empty($filtres['search']), fn($q) => $q->where('nom', 'like', "%{$filtres['search']}%"))
            ->paginate($perPage);
    }

    public function getDetail(int $id): ?MonEntite
    {
        return MonEntite::with([/* toutes les relations */])->find($id);
    }

    public function creer(array $data, int $userId): MonEntite
    {
        return DB::transaction(function () use ($data, $userId) {
            $data['cree_par'] = $userId;
            $data['ref']      = $this->genererRef();  // lockForUpdate obligatoire
            return MonEntite::create($data);
        });
    }

    public function modifier(int $id, array $data, int $userId): MonEntite
    {
        return DB::transaction(function () use ($id, $data, $userId) {
            $item = MonEntite::findOrFail($id);
            $item->update($data);
            // ← eager load complet avant retour — cohérence avec DetailResource
            return $item->fresh([/* toutes les relations */]);
        });
    }

    private function genererRef(): string
    {
        // lockForUpdate dans une transaction DB::transaction — obligatoire
        $count = MonEntite::withTrashed()
            ->whereYear('created_at', now()->year)
            ->lockForUpdate()
            ->count();
        return 'MON-' . now()->year . '-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }
}
```

### 13.5 Resources — deux niveaux obligatoires

```
modules/{module}/src/App/Http/Resources/
├── MonEntiteResource.php        → liste allégée (index)
└── MonEntiteDetailResource.php  → détail complet (show, store, update)
```

- **`MonEntiteResource`** : id, ref, champs scalaires, relations minimal (id+nom)
- **`MonEntiteDetailResource`** : tout + commentaires, historique, documents, relations complètes
- `update` controller retourne **toujours** `DetailResource` (pas `ListResource`)
- Toutes les relations passent par `whenLoaded()` — jamais accéder à une relation non chargée

### 13.6 Realtime — Observer obligatoire

Tout modèle muté via l'API doit avoir un Observer dans le module `realtime` :

```php
// modules/realtime/src/Observers/MonEntiteObserver.php
class MonEntiteObserver extends BaseModelObserver {
    public function created(MonEntite $m): void { $this->broadcastMutation('mon-entite'); }
    public function updated(MonEntite $m): void { $this->broadcastMutation('mon-entite'); }
    public function deleted(MonEntite $m): void { $this->broadcastMutation('mon-entite'); }
}
```

Enregistrement dans `RealtimeServiceProvider::boot()` :
```php
MonEntite::observe(MonEntiteObserver::class);
```

La clé `'mon-entite'` doit correspondre exactement au `case` dans `echo.client.ts` (frontend).

---

## 14. Ce qu'il ne faut pas faire

**Middleware & Auth**
- ❌ Ne jamais utiliser `auth:api` (Passport) dans les routes — utiliser `check.token.expiration`
- ❌ Ne jamais appeler `auth()->id()` ou `Auth::id()` dans un controller/service — utiliser `$this->getAuthenticatedUserId()` (AuthUserTrait)
- ❌ Ne pas créer de route sans `resolve.tenant` dans son middleware

**User model**
- ❌ Ne jamais `use App\Models\User` dans un module — utiliser `use Asnec\Users\App\Models\User`
- ❌ Ne jamais eager-loader `users:id,name` — la colonne est `username`, pas `name`

**CRUD**
- ❌ Ne jamais `->get()` sans pagination sur un endpoint liste — toujours `->paginate()`
- ❌ Ne jamais retourner `ListResource` après un `update` — toujours `DetailResource`
- ❌ Ne jamais `$ticket->fresh()` sans passer les relations en argument — le détail serait incomplet
- ❌ Ne jamais générer une référence séquentielle sans `lockForUpdate()` dans une transaction — race condition garantie
- ❌ Ne pas écrire de logique métier dans les controllers — tout dans les services
- ❌ Ne pas utiliser `Validator::make()` ou `$request->validate()` inline — toujours une FormRequest
- ❌ Ne pas faire plusieurs écritures sans `DB::transaction`
- ❌ Ne pas retourner un modèle Eloquent brut — toujours une JsonResource

**Realtime**
- ❌ Ne pas créer un modèle muté sans son Observer dans `modules/realtime`
- ❌ Ne pas oublier d'enregistrer l'Observer dans `RealtimeServiceProvider`
- ❌ Ne pas utiliser une clé différente entre `broadcastMutation('clé')` et le `case 'clé'` frontend

**Multi-tenant**
- ❌ Ne pas ajouter `$connection` à un modèle métier — connexion gérée par `TenantManager`
- ❌ Ne pas hardcoder `DB::connection('mysql')` dans le code métier
- ❌ Tout job `ShouldQueue` touchant la DB tenant doit utiliser `TenantAwareJob`
