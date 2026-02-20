<?php

namespace App\Services;

use App\Models\Document;
use App\Traits\AuthUserTrait;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DocumentUploadService
{
    use AuthUserTrait;

    /**
     * Extensions autorisées
     */
    const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'jpeg', 'jpg', 'png', 'txt'];

    /**
     * MIME types autorisés
     */
    const ALLOWED_MIMES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'image/jpeg',
        'image/png',
        'text/plain',
    ];

    /**
     * Taille maximale en Ko (10 Mo)
     */
    const MAX_SIZE_KB = 10240;

    /**
     * Disque de stockage
     */
    const DISK = 'public';

    /**
     * Uploader un fichier et créer l'enregistrement Document.
     *
     * @param UploadedFile $file
     * @param array $context  Contexte polymorphique : opportunite_id, lead_id, tiers_id, etc.
     * @return Document
     */
    public function upload(UploadedFile $file, array $context = []): Document
    {
        $this->validate($file);

        $path = $this->store($file);

        return $this->createRecord($file, $path, $context);
    }

    /**
     * Uploader plusieurs fichiers en une seule fois.
     *
     * @param UploadedFile[] $files
     * @param array $context
     * @return Document[]
     */
    public function uploadMultiple(array $files, array $context = []): array
    {
        $documents = [];
        foreach ($files as $file) {
            $documents[] = $this->upload($file, $context);
        }
        return $documents;
    }

    /**
     * Supprimer un document (fichier + enregistrement BDD).
     *
     * @param Document $document
     * @return void
     */
    public function delete(Document $document): void
    {
        if ($document->url) {
            // Extraire le chemin relatif depuis l'URL complète ou partielle
            // ex: "http://localhost:8000/storage/documents/2024/01/file.pdf" → "documents/2024/01/file.pdf"
            $urlPath      = parse_url($document->url, PHP_URL_PATH);
            $relativePath = ltrim(preg_replace('#^/storage/#', '', $urlPath), '/');
            Storage::disk(self::DISK)->delete($relativePath);
        }

        $document->forceDelete();
    }

    /**
     * Valider le fichier (extension, MIME, taille).
     */
    private function validate(UploadedFile $file): void
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mime      = $file->getMimeType();
        $sizeKb    = $file->getSize() / 1024;

        if (!in_array($extension, self::ALLOWED_EXTENSIONS)) {
            throw ValidationException::withMessages([
                'file' => "Extension « {$extension} » non autorisée. Formats acceptés : " . implode(', ', self::ALLOWED_EXTENSIONS),
            ]);
        }

        if (!in_array($mime, self::ALLOWED_MIMES)) {
            throw ValidationException::withMessages([
                'file' => "Type de fichier non autorisé ({$mime}).",
            ]);
        }

        if ($sizeKb > self::MAX_SIZE_KB) {
            $maxMb = self::MAX_SIZE_KB / 1024;
            throw ValidationException::withMessages([
                'file' => "Le fichier dépasse la taille maximale autorisée ({$maxMb} Mo).",
            ]);
        }
    }

    /**
     * Stocker le fichier sur le disque dans documents/YYYY/MM/.
     */
    private function store(UploadedFile $file): string
    {
        $folder = 'documents/' . date('Y') . '/' . date('m');
        $path   = $file->store($folder, self::DISK);

        return Storage::disk(self::DISK)->url($path);
    }

    /**
     * Créer l'enregistrement en base de données.
     */
    private function createRecord(UploadedFile $file, string $url, array $context): Document
    {
        $extension   = strtolower($file->getClientOriginalExtension());
        $typeDocument = $this->resolveTypeDocument($extension);

        return Document::create(array_merge([
            'type_document' => $typeDocument,
            'url'           => $url,
            'date_document' => now()->toDateString(),
            'created_by'    => $this->getAuthenticatedUserId(),
        ], $this->filterContext($context)));
    }

    /**
     * Déterminer le type lisible depuis l'extension.
     */
    private function resolveTypeDocument(string $extension): string
    {
        return match ($extension) {
            'pdf'        => 'PDF',
            'doc', 'docx' => 'Word',
            'ppt', 'pptx' => 'PowerPoint',
            'jpg', 'jpeg' => 'Image JPEG',
            'png'        => 'Image PNG',
            'txt'        => 'Texte',
            default      => strtoupper($extension),
        };
    }

    /**
     * Filtrer le contexte pour ne garder que les colonnes autorisées.
     */
    private function filterContext(array $context): array
    {
        $allowed = ['opportunite_id', 'lead_id', 'tiers_id'];

        return array_intersect_key($context, array_flip($allowed));
    }
}
