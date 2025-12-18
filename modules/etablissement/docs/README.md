# Documentation Module Établissement

Bienvenue dans la documentation du module **Établissement** de l'ERP ASNEC.

## 📚 Documents disponibles

### [CALCUL_MOYENNES.md](./CALCUL_MOYENNES.md)
Documentation complète sur le système de calcul des moyennes scolaires.

**Contenu:**
- Vue d'ensemble du système
- Concepts de base (évaluations, notes, matières)
- Formules de calcul détaillées
- Gestion des absences (justifiées/non justifiées)
- Architecture technique
- Flux de données complet
- Exemples pratiques de calcul
- Workflow de génération des bulletins

**Public cible:** Développeurs, administrateurs système, équipe pédagogique

---

## 🗂️ Structure du module

```
modules/etablissement/
├── docs/                           # Documentation
│   ├── README.md                   # Ce fichier
│   └── CALCUL_MOYENNES.md         # Doc calcul moyennes
├── src/
│   └── App/
│       ├── Services/
│       │   └── BulletinService.php    # Service de calcul
│       ├── Http/Controllers/
│       │   └── BulletinController.php # API bulletins
│       ├── Models/
│       │   ├── Bulletin.php
│       │   ├── BulletinNote.php
│       │   ├── Evaluation.php
│       │   ├── Note.php
│       │   └── ...
│       └── Interfaces/
│           └── BulletinInterface.php
└── database/
    └── migrations/
        ├── create_bulletins_table.php
        └── create_bulletin_notes_table.php
```

---

## 🚀 Quick Start

### Générer un bulletin (preview)

```php
use Asnec\Etablissement\App\Services\BulletinService;

$bulletinService = app(BulletinService::class);

// Calcul temps réel (non sauvegardé)
$bulletin = $bulletinService->generateBulletin(
    eleveId: 1,
    periodeId: 1,
    anneeScolaireId: 2  // optionnel
);

// Résultat
[
    'eleve' => [...],
    'moyenne_generale' => 13.82,
    'rang' => 5,
    'effectif' => 30,
    'moyennes_par_matiere' => [...]
]
```

### Créer un bulletin officiel

```php
use Asnec\Etablissement\App\Models\Bulletin;
use Asnec\Etablissement\App\Models\BulletinNote;

// Via le controller
POST /api/etablissement/bulletins/generer
{
    "eleve_id": 1,
    "periode_id": 1,
    "annee_scolaire_id": 2,
    "appreciation": "Élève sérieux. Continue ainsi."
}

// Retour
{
    "success": true,
    "data": {
        "id": 15,
        "numero_bulletin": "BULL-2025-015",
        "eleve_nom": "NGOUARI",
        "moyenne_generale": "13.82",
        "rang": 5,
        "status": "brouillon",
        ...
    }
}
```

---

## 📖 Ressources complémentaires

### Liens utiles
- [Documentation Laravel](https://laravel.com/docs)
- [Migration database](../database/migrations/)
- [Tests unitaires](../tests/) *(à créer)*

### Conventions de code
- **PSR-12** : Standard de codage PHP
- **Eloquent** : ORM pour les modèles
- **Service Pattern** : Logique métier dans les services
- **Repository Pattern** : Abstraction de la couche données *(à implémenter)*

---

## 🔧 Maintenance

### Logs
Les erreurs du BulletinService sont loguées dans :
```
storage/logs/asnec-health.log
```

### Debugging
Activer les logs détaillés dans `BulletinService.php`:
```php
Log::channel('asnec-health')->info('Debug info', $data);
```

---

## 📝 Changelog

### Version 1.0.0 (2025-12-18)
- ✅ Implémentation calcul des moyennes
- ✅ Gestion des absences justifiées/non justifiées
- ✅ Génération bulletins officiels
- ✅ Preview temps réel
- ✅ Snapshot des données
- ✅ Numérotation automatique
- ✅ Hash de vérification (QR code)

---

## 🤝 Contribution

Pour contribuer à la documentation:

1. Créer un nouveau fichier `.md` dans `docs/`
2. Suivre le format Markdown
3. Ajouter le lien dans ce README
4. Mettre à jour le changelog

---

**Dernière mise à jour**: 18 décembre 2025
