<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\SubscriptionInfo;

use Amasty\RecurringPayments\Api\Subscription\SubscriptionInfoInterface;

class Get
{
    /**
     * @var array
     */
    private array $subscriptionInfo = [];

    /**
     * @var CollectorPool
     */
    private CollectorPool $collectorPool;

    public function __construct(
        CollectorPool $collectorPool
    ) {
        $this->collectorPool = $collectorPool;
    }

    public function execute(string $subscriptionId, string $subscriptionPayment): SubscriptionInfoInterface
    {
        if (!isset($this->subscriptionInfo[$subscriptionId])) {
            $collector = $this->collectorPool->getCollector($subscriptionPayment);
            $this->subscriptionInfo[$subscriptionId] = $collector->getSubscriptionInfo($subscriptionId);
        }

        return $this->subscriptionInfo[$subscriptionId];
    }

    public function _resetState(): void
    {
        $this->subscriptionInfo = [];
    }
}
