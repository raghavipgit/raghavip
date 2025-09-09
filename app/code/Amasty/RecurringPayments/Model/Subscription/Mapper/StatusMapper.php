<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\Subscription\Mapper;

class StatusMapper
{
    /**
     * @var string[]
     */
    private array $statuses;

    public function __construct(
        array $statuses
    ) {
        $this->statuses = $statuses;
    }

    public function getStatus(string $status): string
    {
        return (string)($this->statuses[$status] ?? $status);
    }
}
