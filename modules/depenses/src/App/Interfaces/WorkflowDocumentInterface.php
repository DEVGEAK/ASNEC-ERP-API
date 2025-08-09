<?php

namespace Asnec\Depenses\App\Interfaces;

interface WorkflowDocumentInterface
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
     * Share a document with DLP department
     *
     * @param array $data
     * @return mixed
     */
    public function shareDocumentDLP(array $data): mixed;

    /**
     * Share a document with DEF department
     *
     * @param array $data
     * @return mixed
     */
    public function shareDocumentDEF(array $data): mixed;

    /**
     * Share a document with DCB department
     *
     * @param array $data
     * @return mixed
     */
    public function shareDocumentDCB(array $data): mixed;

    /**
     * Share a document with DG department
     *
     * @param array $data
     * @return mixed
     */
    public function shareDocumentDG(array $data): mixed;

    /**
     * Sign a document with DG department
     *
     * @param array $data
     * @return mixed
     */
    public function signDocumentDG(array $data): mixed;

    /**
     * Share a mandat with DCB department
     *
     * @param array $data
     * @return mixed
     */
    public function shareMandatToDCB(array $data): mixed;

    /**
     * Share a mandat with DG department
     *
     * @param array $data
     * @return mixed
     */
    public function shareMandatToDG(array $data): mixed;

    /**
     * Share a mandat with Agent Comptable department
     *
     * @param array $data
     * @return mixed
     */
    public function shareMandatToAgentComptable(array $data): mixed;

    /**
     * Share a mandat with Service Depenses department
     *
     * @param array $data
     * @return mixed
     */
    public function shareMandatToServiceDepenses(array $data): mixed;

    /**
     * Share a mandat with Service Fonds et Valeurs department
     *
     * @param array $data
     * @return mixed
     */
    public function shareMandatToServiceFondsEtValeurs(array $data): mixed;

    /**
     * Sign a mandat by DG
     *
     * @param array $data
     * @return mixed
     */
    public function signMandatDG(array $data): mixed;
}