<?php

namespace Asnec\Tickets\App\Interfaces;

interface IDocumentService
{
    public function uploadPourTicket(int $ticketId, \Illuminate\Http\UploadedFile $file, int $userId): \Asnec\Tickets\App\Models\Document;
    public function supprimer(int $documentId, int $userId): void;
}
