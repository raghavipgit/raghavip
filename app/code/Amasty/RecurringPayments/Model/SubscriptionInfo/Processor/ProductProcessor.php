<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\SubscriptionInfo\Processor;

use Amasty\RecurringPayments\Api\Subscription\SubscriptionInfoInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

class ProductProcessor implements ProcessorInterface
{
    /**
     * @var ProductRepositoryInterface
     */
    private ProductRepositoryInterface $productRepository;

    public function __construct(
        ProductRepositoryInterface $productRepository
    ) {
        $this->productRepository = $productRepository;
    }

    public function process(SubscriptionInfoInterface $subscriptionInfo): void
    {
        $subscription = $subscriptionInfo->getSubscription();
        try {
            $product = $this->productRepository->getById((int)$subscription->getProductId());
            $subscriptionInfo->setSubscriptionName($product->getName());
        } catch (NoSuchEntityException $exception) {
            return;
        }
    }
}
