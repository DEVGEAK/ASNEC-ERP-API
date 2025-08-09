<?php

namespace Asnec\Depenses\App\Interfaces;

interface WorkflowComptabiliteInterface extends BaseWorkflowInterface
{
    /**
     * Validate accounting document
     *
     * @param int $id
     * @param array $data
     * @return mixed
     */
    public function validateAccounting(int $id, array $data): mixed;

    /**
     * Record accounting entry
     *
     * @param int $id
     * @param array $data
     * @return mixed
     */
    public function recordAccountingEntry(int $id, array $data): mixed;

    /**
     * Generate accounting report
     *
     * @param int $id
     * @param array $data
     * @return mixed
     */
    public function generateAccountingReport(int $id, array $data): mixed;
} 