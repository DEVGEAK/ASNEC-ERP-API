<?php

namespace Asnec\Tickets\App\Services;

use Asnec\Tickets\App\Interfaces\IDocumentService;
use Asnec\Tickets\App\Models\Document;
use Asnec\Tickets\App\Models\Ticket;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentService implements IDocumentService
{
    public function uploadPourTicket(int $ticketId, UploadedFile $file, int $userId): Document
    {
        $ticket = Ticket::findOrFail($ticketId);

        $nomStockage = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $chemin      = $file->storeAs('documents/tickets', $nomStockage, 'local');

        $document = Document::create([
            'titre'        => $file->getClientOriginalName(),
            'nom_original' => $file->getClientOriginalName(),
            'nom_stockage' => $nomStockage,
            'chemin'       => $chemin,
            'mime_type'    => $file->getMimeType(),
            'taille'       => $file->getSize(),
            'module'       => 'tickets',
            'source_type'  => 'ticket',
            'source_id'    => $ticketId,
            'tags'         => ['tickets'],
            'uploaded_by'  => $userId,
        ]);

        $ticket->documents()->attach($document->id);

        return $document;
    }

    public function supprimer(int $documentId, int $userId): void
    {
        $document = Document::findOrFail($documentId);

        Storage::disk('local')->delete($document->chemin);

        $document->delete();
    }
}
