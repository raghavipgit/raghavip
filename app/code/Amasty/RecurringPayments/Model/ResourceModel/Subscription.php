<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\ResourceModel;

use Amasty\RecurringPayments\Api\Subscription\SubscriptionInterface;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Subscription extends AbstractDb
{
    public const TABLE_NAME = 'amasty_recurring_payments_subscription';

    protected function _construct()
    {
        $this->_init(self::TABLE_NAME, SubscriptionInterface::ID);
    }

    public function updateStatus(string $subscriptionId, string $status): void
    {
        $this->getConnection()->update(
            $this->getMainTable(),
            [SubscriptionInterface::STATUS => $status],
            [SubscriptionInterface::SUBSCRIPTION_ID . ' = ?' => $subscriptionId]
        );
    }
}
