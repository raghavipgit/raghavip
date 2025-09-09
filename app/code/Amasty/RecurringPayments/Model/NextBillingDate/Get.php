<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\NextBillingDate;

class Get
{
    /**
     * @var ProcessorPool
     */
    private ProcessorPool $processorPool;

    public function __construct(
        ProcessorPool $processorPool
    ) {
        $this->processorPool = $processorPool;
    }

    public function execute(string $subscriptionId, string $paymentMethod): string
    {
        return $this->processorPool->getProcessor($paymentMethod)->getNextBillingDate($subscriptionId, $paymentMethod);
    }
}
