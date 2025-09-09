<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\NextBillingDate\Processor;

interface ProcessorInterface
{
    public function getNextBillingDate(string $subscriptionId, string $paymentMethod): string;
}
