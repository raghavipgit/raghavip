<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\Subscription\Storage\Collector;

use Amasty\RecurringPayments\Api\Subscription\SubscriptionInterface;

interface CollectorInterface
{
    public function getSubscription(string $subscriptionId): ?SubscriptionInterface;
}
