# DocumentUploadService

**Chemin :** `app/Services/DocumentUploadService.php`
**Namespace :** `App\Services`

---

## Description

Service réutilisable pour l'upload de fichiers dans le projet. Il gère la validation, le stockage physique et la création de l'enregistrement en base de données (`documents`). Il peut être lié à n'importe quelle entité via un contexte (opportunité, lead, tiers…).

---

## Formats acceptés

| Extension | Type |
|-----------|------|
| `.pdf` | PDF |
| `.doc`, `.docx` | Word |
| `.ppt`, `.pptx` | PowerPoint |
| `.jpg`, `.jpeg` | Image JPEG |
| `.png` | Image PNG |
| `.txt` | Texte |

**Taille maximale :** 10 Mo

---

## Stockage

Les fichiers sont stockés sur le disque `public` dans le dossier :

```
storage/app/public/documents/YYYY/MM/
```

L'URL publique est générée automatiquement via `Storage::url()`.

---

## Méthodes

### `upload(UploadedFile $file, array $context = []): Document`

Upload un fichier unique, le valide, le stocke et crée l'enregistrement en BDD.

**Paramètres :**
- `$file` — fichier issu de la requête (`$request->file('...')`)
- `$context` — tableau optionnel pour lier le document à une entité

**Clés de contexte disponibles :**

| Clé | Description |
|-----|-------------|
| `opportunite_id` | ID de l'opportunité liée |
| `lead_id` | ID du lead lié |
| `tiers_id` | ID du tiers lié |

**Retourne :** instance `Document` créée.

**Lance :** `ValidationException` si le fichier est invalide.

---

### `uploadMultiple(array $files, array $context = []): Document[]`

Upload plusieurs fichiers en une seule fois avec le même contexte.

**Paramètres :**
- `$files` — tableau de `UploadedFile`
- `$context` — même contexte que `upload()`

**Retourne :** tableau d'instances `Document`.

---

### `delete(Document $document): void`

Supprime le fichier physique du disque ET l'enregistrement en base de données (soft delete).

**Paramètres :**
- `$document` — instance `Document` à supprimer

---

## Utilisation

### Injection dans un contrôleur

```php
use App\Services\DocumentUploadService;

class MonController extends ApiResponse
{
    public function __construct(private DocumentUploadService $documentService) {}
}
```

### Upload pour un lead

```php
$document = $this->documentService->upload(
    $request->file('document'),
    ['lead_id' => $leadId]
);
```

### Upload pour une opportunité

```php
$document = $this->documentService->upload(
    $request->file('document'),
    ['opportunite_id' => $opportuniteId]
);
```

### Upload pour un tiers

```php
$document = $this->documentService->upload(
    $request->file('document'),
    ['tiers_id' => $tiersId]
);
```

### Upload multiple pour une opportunité

```php
$documents = $this->documentService->uploadMultiple(
    $request->file('documents'), // input type="file" multiple
    ['opportunite_id' => $opportuniteId]
);
```

### Suppression d'un document

```php
$document = Document::findOrFail($id);
$this->documentService->delete($document);
```

### Validation du fichier côté Request (recommandé)

```php
$request->validate([
    'document'   => 'required|file|max:10240|mimes:pdf,doc,docx,ppt,pptx,jpg,jpeg,png,txt',
    'documents'  => 'nullable|array',
    'documents.*'=> 'file|max:10240|mimes:pdf,doc,docx,ppt,pptx,jpg,jpeg,png,txt',
]);
```

---

## Structure de l'enregistrement créé

| Colonne | Valeur |
|---------|--------|
| `type_document` | Type résolu depuis l'extension (ex: `Word`, `PDF`) |
| `url` | URL publique du fichier |
| `date_document` | Date du jour |
| `created_by` | ID de l'utilisateur authentifié |
| `opportunite_id` | Si fourni dans le contexte |
| `lead_id` | Si fourni dans le contexte |
| `tiers_id` | Si fourni dans le contexte |

---

## Gestion des erreurs

Le service lève une `ValidationException` dans les cas suivants :

- Extension non autorisée
- MIME type non autorisé
- Fichier dépassant 10 Mo

Ces exceptions sont automatiquement converties en réponse HTTP 422 par Laravel.
