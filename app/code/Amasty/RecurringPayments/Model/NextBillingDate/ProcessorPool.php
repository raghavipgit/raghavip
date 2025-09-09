<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\NextBillingDate;

use Amasty\RecurringPayments\Model\NextBillingDate\Processor\DefaultProcessor;
use Amasty\RecurringPayments\Model\NextBillingDate\Processor\ProcessorInterface;

class ProcessorPool
{
    /**
     * @var ProcessorInterface[]
     */
    private array $processors;

    /**
     * @var DefaultProcessor
     */
    private DefaultProcessor $defaultProcessor;

    public function __construct(
        DefaultProcessor $defaultProcessor,
        array $processors = []
    ) {
        $this->defaultProcessor = $defaultProcessor;
        $this->initprocessors($processors);
    }

    public function getProcessor(string $processorName): ProcessorInterface
    {
        return $this->processors[$processorName] ?? $this->defaultProcessor;
    }

    private function initProcessors(array $processors): void
    {
        foreach ($processors as $processorName => $processor) {
            if (!$processor instanceof ProcessorInterface) {
                throw new \InvalidArgumentException(
                    sprintf('Processor must implement %s', ProcessorInterface::class)
                );
            }
            $this->processors[$processorName] = $processor;
        }
    }
}
