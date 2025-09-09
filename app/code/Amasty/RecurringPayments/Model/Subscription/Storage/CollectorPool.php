<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\Subscription\Storage;

use Amasty\RecurringPayments\Model\Subscription\Storage\Collector\CollectorInterface;
use Amasty\RecurringPayments\Model\Subscription\Storage\Collector\DefaultCollector;

class CollectorPool
{
    /**
     * @var CollectorInterface[]
     */
    private array $collectors;

    /**
     * @var DefaultCollector
     */
    private DefaultCollector $defaultCollector;

    public function __construct(
        DefaultCollector $defaultCollector,
        array $collectors = []
    ) {
        $this->defaultCollector = $defaultCollector;
        $this->initCollectors($collectors);
    }

    public function getCollector(string $paymentMethod): CollectorInterface
    {
        return $this->collectors[$paymentMethod] ?? $this->defaultCollector;
    }

    private function initCollectors(array $collectors): void
    {
        foreach ($collectors as $paymentMethod => $collector) {
            if (!$collector instanceof CollectorInterface) {
                throw new \InvalidArgumentException(
                    sprintf('Collector must implement %s', CollectorInterface::class)
                );
            }
            $this->collectors[$paymentMethod] = $collector;
        }
    }
}
