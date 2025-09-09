<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\Subscription\Storage;

use Amasty\RecurringPayments\Api\Subscription\SubscriptionInterface;

class Get
{
    /**
     * @var SubscriptionInterface[]
     */
    private array $subscriptions = [];

    /**
     * @var CollectorPool
     */
    private CollectorPool $collectorPool;

    public function __construct(
        CollectorPool $collectorPool
    ) {
        $this->collectorPool = $collectorPool;
    }

    public function execute(string $subscriptionId, string $paymentMethod): ?SubscriptionInterface
    {
        if (!isset($this->subscription[$subscriptionId])) {
            $collector = $this->collectorPool->getCollector($paymentMethod);
            $this->subscriptions[$subscriptionId] = $collector->getSubscription($subscriptionId);
        }

        return $this->subscriptions[$subscriptionId];
    }
}
