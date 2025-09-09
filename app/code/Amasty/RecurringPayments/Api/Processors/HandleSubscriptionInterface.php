<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Api\Processors;

use Amasty\RecurringPayments\Api\Subscription\SubscriptionInterface;

interface HandleSubscriptionInterface
{
    /**
     * @param SubscriptionInterface $subscription
     * @return void
     */
    public function process(SubscriptionInterface $subscription);
}
