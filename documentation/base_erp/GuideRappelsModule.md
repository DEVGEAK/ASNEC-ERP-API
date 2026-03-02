# Guide — Implémenter les rappels dans un nouveau module

**Référence :** `documentation_base_erp/SystemeNotifications.md`
**Exemple concret :** module CRM (`modules/crm/`)

Ce guide explique pas à pas comment ajouter un système de rappels automatiques (J et J-1) dans n'importe quel module de l'ERP, et comment monitorer son bon fonctionnement.

---

## Prérequis

Le système générique doit déjà être en place :
- Table `app_notifications` migrée
- `NotificationService`, `EnvoyerNotificationJob` disponibles dans `app/`
- Queue worker actif (`php artisan queue:work`)
- Crontab configuré (`php artisan schedule:run` toutes les minutes)

---

## Structure à créer dans le module

```
modules/xxx/src/
├── App/
│   ├── Services/
│   │   └── RappelXxxService.php          ← logique de rappel
│   └── Console/Commands/
│       └── EnvoyerRappelsXxxCommand.php  ← commande Artisan
└── database/migrations/
    └── YYYY_MM_DD_add_rappel_flags_to_xxx_table.php
```

Remplacer `Xxx` / `xxx` par le nom du module (ex: `Rdv`, `rdv`).

---

## Étape 1 — Migration : ajouter les flags anti-doublon

Créer la migration dans `modules/xxx/src/database/migrations/` :

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nom_de_la_table', function (Blueprint $table) {
            $table->boolean('rappel_j_moins_1_envoye')->default(false)->after('colonne_existante');
            $table->boolean('rappel_j_envoye')->default(false)->after('rappel_j_moins_1_envoye');

            // Index pour accélérer les requêtes du service de rappel
            $table->index(['statut', 'rappel_j_envoye',       'date_echeance']);
            $table->index(['statut', 'rappel_j_moins_1_envoye', 'date_echeance']);
        });
    }

    public function down(): void
    {
        Schema::table('nom_de_la_table', function (Blueprint $table) {
            $table->dropIndex(['statut', 'rappel_j_envoye',         'date_echeance']);
            $table->dropIndex(['statut', 'rappel_j_moins_1_envoye', 'date_echeance']);
            $table->dropColumn(['rappel_j_moins_1_envoye', 'rappel_j_envoye']);
        });
    }
};
```

> **Pourquoi ces flags ?** Ils garantissent qu'un rappel n'est jamais envoyé deux fois, même si la commande est relancée manuellement ou si le scheduler se déclenche plusieurs fois dans la même journée.

---

## Étape 2 — Service de rappel

Créer `modules/xxx/src/App/Services/RappelXxxService.php` :

```php
<?php

namespace Asnec\Xxx\App\Services;

use App\Services\NotificationService;
use Asnec\Xxx\App\Models\MonModele;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RappelXxxService
{
    /**
     * Point d'entrée principal — appelé par la commande Artisan.
     * Retourne un tableau de compteurs pour l'affichage.
     */
    public function traiterTousLesRappels(): array
    {
        return [
            'xxx_j'     => $this->envoyerRappels('J'),
            'xxx_j_m1'  => $this->envoyerRappels('J_MOINS_1'),
        ];
    }

    /**
     * @param string $delai  'J' = aujourd'hui, 'J_MOINS_1' = demain
     */
    private function envoyerRappels(string $delai): int
    {
        [$flagField, $date, $isJMoins1] = $this->resolveDelai($delai);

        // Adapter la requête à la logique métier du module
        $enregistrements = MonModele::where('statut', 'PLANIFIE')
            ->where($flagField, false)
            ->whereDate('date_echeance', $date)
            ->get()

        $count = 0;

        foreach ($enregistrements as $item) {
            try {
                NotificationService::envoyer(
                    userIds: $this->getUserIds($item),
                    module:  'xxx',                              // ← identifiant du module
                    type:    $isJMoins1 ? 'rappel_xxx_j_moins_1' : 'rappel_xxx_j',
                    titre:   $isJMoins1
                        ? "Rappel J-1 : {$item->titre}"
                        : "Rappel du jour : {$item->titre}",
                    message: $isJMoins1
                        ? "Prévu demain le {$date->format('d/m/Y')}."
                        : "Prévu aujourd'hui le {$date->format('d/m/Y')}.",
                    options: [
                        'action_url'    => $this->buildUrl($item),
                        'icon'          => 'i-heroicons-calendar-days',
                        'icon_color'    => $isJMoins1 ? 'orange' : 'red',
                        'reference_id'  => $item->id,
                        'envoyer_email' => true,
                        'envoyer_sms'   => true,
                    ],
                );

                $item->update([$flagField => true]);
                $count++;

            } catch (\Throwable $e) {
                Log::error("[RappelXxx] Erreur item #{$item->id} : {$e->getMessage()}");
            }
        }

        return $count;
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function resolveDelai(string $delai): array
    {
        if ($delai === 'J_MOINS_1') {
            return ['rappel_j_moins_1_envoye', Carbon::tomorrow(), true];
        }
        return ['rappel_j_envoye', Carbon::today(), false];
    }

    private function getUserIds(MonModele $item): array
    {
        // Adapter selon la logique du module
        // Exemple : créateur uniquement
        return array_filter([$item->created_by]);

        // Exemple : créateur + participants (si JSON array)
        // $participants = is_array($item->participants) ? $item->participants : [];
        // return array_unique(array_filter(array_merge([$item->created_by], $participants)));
    }

    private function buildUrl(MonModele $item): string
    {
        // Retourner l'URL frontend vers l'entité concernée
        return "/xxx/{$item->id}/show";
    }
}
```

---

## Étape 3 — Commande Artisan

Créer `modules/xxx/src/App/Console/Commands/EnvoyerRappelsXxxCommand.php` :

```php
<?php

namespace Asnec\Xxx\App\Console\Commands;

use Asnec\Xxx\App\Services\RappelXxxService;
use Illuminate\Console\Command;

class EnvoyerRappelsXxxCommand extends Command
{
    protected $signature   = 'xxx:envoyer-rappels {--dry-run : Simulation sans envoi}';
    protected $description = 'Envoie les rappels XXX (J et J-1) aux utilisateurs concernés';

    public function handle(RappelXxxService $service): int
    {
        $this->line('');
        $this->line('╔══════════════════════════════════════════╗');
        $this->line('║     Rappels XXX — ' . now()->format('d/m/Y H:i') . '    ║');
        $this->line('╚══════════════════════════════════════════╝');

        if ($this->option('dry-run')) {
            $this->warn('  Mode simulation — aucun rappel ne sera envoyé.');
            return self::SUCCESS;
        }

        $resultats = $service->traiterTousLesRappels();

        $this->table(
            ['Type', 'Délai', 'Rappels envoyés'],
            [
                ['XXX', "Aujourd'hui (J)",  $resultats['xxx_j']],
                ['XXX', 'Demain (J-1)',     $resultats['xxx_j_m1']],
            ]
        );

        $total = array_sum($resultats);
        $this->info("  ✓ Total : {$total} rappel(s) dispatché(s) en queue.");
        $this->line('');

        return self::SUCCESS;
    }
}
```

---

## Étape 4 — Enregistrer dans le ServiceProvider

Dans `modules/xxx/src/XxxServiceProvider.php`, ajouter dans `register()` et `boot()` :

```php
use Asnec\Xxx\App\Console\Commands\EnvoyerRappelsXxxCommand;
use Illuminate\Support\Facades\Schedule;

// Dans register() — enregistrement de la commande
protected array $commands = [
    EnvoyerRappelsXxxCommand::class,
    // ... autres commandes existantes
];

// Dans boot() — planification
public function boot(): void
{
    // ... code existant ...

    Schedule::command('xxx:envoyer-rappels')
        ->dailyAt('07:00')
        ->timezone('Africa/Brazzaville')
        ->withoutOverlapping()
        ->description('Rappels XXX — J et J-1');
}
```

---

## Étape 5 — Migrer

```bash
php artisan migrate
```

> En production, rien d'autre à faire — le worker et le crontab existants prennent en charge automatiquement les nouveaux jobs et la nouvelle commande planifiée.

---

## Monitorage

### Vérifier que la commande est enregistrée

```bash
php artisan list | grep rappels
```

Doit afficher `xxx:envoyer-rappels`.

### Simuler sans envoi

```bash
php artisan xxx:envoyer-rappels --dry-run
```

### Lancer manuellement

```bash
php artisan xxx:envoyer-rappels
```

### Vérifier les tâches planifiées

```bash
php artisan schedule:list
```

Doit afficher la commande avec l'heure `07:00` et la timezone `Africa/Brazzaville`.

### Vérifier les jobs en attente / échoués

```bash
# Jobs en attente dans la queue
php artisan queue:monitor default

# Jobs échoués
php artisan queue:failed

# Relancer un job échoué
php artisan queue:retry {id}

# Relancer tous les jobs échoués
php artisan queue:retry all
```

### Vérifier les notifications créées en base

```sql
SELECT module, type, COUNT(*) as total, SUM(lu = 0) as non_lues
FROM app_notifications
WHERE created_at >= CURDATE()
GROUP BY module, type
ORDER BY total DESC;
```

### Vérifier les logs Laravel

```bash
tail -f storage/logs/laravel.log | grep -i rappel
```

Les erreurs du service sont loguées avec le préfixe `[RappelXxx]`.

### Vérifier les flags anti-doublon

```sql
-- Vérifier que les rappels du jour ont bien été posés
SELECT id, titre, date_echeance, rappel_j_envoye, rappel_j_moins_1_envoye
FROM nom_de_la_table
WHERE DATE(date_echeance) BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 1 DAY)
ORDER BY date_echeance;
```

---

## Checklist de mise en production

- [ ] Migration exécutée (`php artisan migrate`)
- [ ] Commande visible (`php artisan list | grep rappels`)
- [ ] Tâche planifiée visible (`php artisan schedule:list`)
- [ ] Test dry-run sans erreur (`php artisan xxx:envoyer-rappels --dry-run`)
- [ ] Test réel sur données de recette (`php artisan xxx:envoyer-rappels`)
- [ ] Notification visible dans la cloche du backoffice
- [ ] Crontab actif (vérifier `crontab -l`)
- [ ] Queue worker actif dans screen (`php artisan queue:work`)

---

## Référence — Modules déjà implémentés

| Module | Commande | Tables concernées |
|---|---|---|
| CRM | `crm:envoyer-rappels` | `activite_crm`, `suivi_relances_tiers` |
