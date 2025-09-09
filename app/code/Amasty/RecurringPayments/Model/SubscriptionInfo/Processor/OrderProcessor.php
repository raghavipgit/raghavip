<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\SubscriptionInfo\Processor;

use Amasty\RecurringPayments\Api\Subscription\SubscriptionInfoInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

class OrderProcessor implements ProcessorInterface
{
    /**
     * @var OrderRepositoryInterface
     */
    private OrderRepositoryInterface $orderRepository;

    /**
     * @var UrlInterface
     */
    private UrlInterface $urlBuilder;

    public function __construct(
        UrlInterface $urlBuilder,
        OrderRepositoryInterface $orderRepository
    ) {
        $this->orderRepository = $orderRepository;
        $this->urlBuilder = $urlBuilder;
    }

    public function process(SubscriptionInfoInterface $subscriptionInfo): void
    {
        $subscription = $subscriptionInfo->getSubscription();
        try {
            $order = $this->orderRepository->get((int)$subscription->getOrderId());
            $subscriptionInfo->setOrderIncrementId($order->getIncrementId());
            $subscriptionInfo->setOrderLink(
                $this->urlBuilder->getUrl('sales/order/view', ['order_id' => $order->getId()])
            );
        } catch (NoSuchEntityException $exception) {
            $subscriptionInfo->setOrderIncrementId(__('Order was not found')->render());
        }
    }
}
