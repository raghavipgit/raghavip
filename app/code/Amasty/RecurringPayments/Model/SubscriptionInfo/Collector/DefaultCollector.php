<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\SubscriptionInfo\Collector;

use Amasty\RecurringPayments\Api\Subscription\RepositoryInterface;
use Amasty\RecurringPayments\Api\Subscription\SubscriptionInfoInterface;
use Amasty\RecurringPayments\Api\Subscription\SubscriptionInfoInterfaceFactory;
use Amasty\RecurringPayments\Model\SubscriptionInfo\Processor\ProcessorInterface;

class DefaultCollector implements CollectorInterface
{
    /**
     * @var SubscriptionInfoInterfaceFactory
     */
    protected SubscriptionInfoInterfaceFactory $subscriptionInfoFactory;

    /**
     * @var RepositoryInterface
     */
    private RepositoryInterface $subscriptionRepository;

    /**
     * @var ProcessorInterface[]
     */
    protected array $processors = [];

    public function __construct(
        SubscriptionInfoInterfaceFactory $subscriptionInfoFactory,
        RepositoryInterface $subscriptionRepository,
        array $processors = []
    ) {
        $this->subscriptionInfoFactory = $subscriptionInfoFactory;
        $this->subscriptionRepository = $subscriptionRepository;
        $this->initProcessors($processors);
    }

    public function getSubscriptionInfo(string $subscriptionId): SubscriptionInfoInterface
    {
        $subscriptionInfo = $this->subscriptionInfoFactory->create();
        $subscription = $this->subscriptionRepository->getBySubscriptionId($subscriptionId);
        $subscriptionInfo->setSubscription($subscription);

        foreach ($this->processors as $processor) {
            $processor->process($subscriptionInfo);
        }

        return $subscriptionInfo;
    }

    private function initProcessors(array $processors): void
    {
        foreach ($processors as $processor) {
            if (!($processor instanceof ProcessorInterface)) {
                throw new \InvalidArgumentException(
                    sprintf('Processor must implement %s', ProcessorInterface::class)
                );
            }
            $this->processors[] = $processor;
        }
    }

    public function _resetState(): void
    {
        $this->processors = [];
    }
}
