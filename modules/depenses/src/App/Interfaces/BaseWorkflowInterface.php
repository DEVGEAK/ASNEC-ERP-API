<?php

namespace Asnec\Depenses\App\Interfaces;

interface BaseWorkflowInterface
{
    /**
     * Share a document with another department
     *
     * @param array $data
     * @return mixed
     */
    public function shareDocument(array $data): mixed;

    /**
     * Reject a document and send it back to the sender
     *
     * @param int $id
     * @param array $data
     * @return mixed
     */
    public function rejectDocument(int $id, array $data): mixed;

    /**
     * Process a received document
     *
     * @param int $id
     * @param array $data
     * @return mixed
     */
    public function processDocument(int $id, array $data): mixed;

    /**
     * Get document workflow history
     *
     * @param int $documentId
     * @return mixed
     */
    public function getDocumentHistory(int $documentId): mixed;
} 