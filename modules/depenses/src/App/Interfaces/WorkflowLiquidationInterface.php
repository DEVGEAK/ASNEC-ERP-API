<?php

namespace Asnec\Depenses\App\Interfaces;

interface WorkflowLiquidationInterface extends BaseWorkflowInterface
{
    /**
     * Validate liquidation document
     *
     * @param int $id
     * @param array $data
     * @return mixed
     */
    public function validateLiquidation(int $id, array $data): mixed;

    /**
     * Process payment for liquidation
     *
     * @param int $id
     * @param array $data
     * @return mixed
     */
    public function processPayment(int $id, array $data): mixed;

    /**
     * Generate payment order
     *
     * @param int $id
     * @param array $data
     * @return mixed
     */
    public function generatePaymentOrder(int $id, array $data): mixed;
} 