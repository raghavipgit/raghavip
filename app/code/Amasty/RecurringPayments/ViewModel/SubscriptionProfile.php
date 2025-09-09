<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\ViewModel;

use Amasty\RecurringPayments\Api\Subscription\AddressInterface;
use Amasty\RecurringPayments\Api\Subscription\SubscriptionInfoInterface;
use Amasty\RecurringPayments\Model\Date;
use Amasty\RecurringPayments\Model\Subscription\AllowToEditValidator;
use Amasty\RecurringPayments\Model\SubscriptionInfo\Get;
use Magento\Customer\Model\Address\Config as AddressConfig;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Sales\Api\Data\OrderAddressInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\OrderFactory;

class SubscriptionProfile implements ArgumentInterface
{
    /**
     * @var Get
     */
    private Get $subscriptionInfoGetter;

    /**
     * @var AllowToEditValidator
     */
    private AllowToEditValidator $allowToEditValidator;

    /**
     * @var Date
     */
    private Date $date;

    /**
     * @var AddressConfig
     */
    private AddressConfig $addressConfig;

    /**
     * @var OrderFactory
     */
    private OrderFactory $orderFactory;

    /**
     * @var RequestInterface
     */
    private RequestInterface $request;

    /**
     * @var SubscriptionInfoInterface[]
     */
    private array $subscriptionInfo = [];

    public function __construct(
        Date $date,
        AllowToEditValidator $allowToEditValidator,
        AddressConfig $addressConfig,
        Get $subscriptionInfoGetter,
        OrderFactory $orderFactory,
        RequestInterface $request
    ) {
        $this->allowToEditValidator = $allowToEditValidator;
        $this->subscriptionInfoGetter = $subscriptionInfoGetter;
        $this->date = $date;
        $this->addressConfig = $addressConfig;
        $this->orderFactory = $orderFactory;
        $this->request = $request;
    }

    public function getSubscriptionId(): string
    {
        return (string)$this->request->getParam('subscription_id');
    }

    public function getSubscriptionPayment(): string
    {
        return (string)$this->request->getParam('subscription_payment');
    }

    public function isAllowedToPauseSubscription(): bool
    {
        $subscriptionInfo = $this->getSubscriptionInfo();
        $subscription = $subscriptionInfo->getSubscription();

        return $this->allowToEditValidator->isAllowedToPauseSubscription($subscription);
    }

    public function isAllowedToUnpauseSubscription(): bool
    {
        $subscriptionInfo = $this->getSubscriptionInfo();
        $subscription = $subscriptionInfo->getSubscription();

        return $this->allowToEditValidator->isAllowedToUnpauseSubscription($subscription);
    }

    public function isAllowedToCancelSubscription(): bool
    {
        $subscriptionInfo = $this->getSubscriptionInfo();

        return (bool)$subscriptionInfo->getData(SubscriptionInfoInterface::IS_ACTIVE);
    }

    public function isNeedToShowSippingAddress(): bool
    {
        return $this->getSubscriptionInfo()->hasData(SubscriptionInfoInterface::ADDRESS);
    }

    public function isAllowedToEditShippingAddress(): bool
    {
        $subscriptionInfo = $this->getSubscriptionInfo();
        $subscription = $subscriptionInfo->getSubscription();

        return $this->allowToEditValidator->isAllowedToEditShippingAddress($subscription);
    }

    public function isAllowedToChangeSubscriptionPlan(): bool
    {
        $subscriptionInfo = $this->getSubscriptionInfo();
        $subscription = $subscriptionInfo->getSubscription();

        return $this->allowToEditValidator->isAllowedToEditSubscriptionPlan($subscription);
    }

    public function getCteatedAt(): string
    {
        $subscriptionInfo = $this->getSubscriptionInfo();
        $subscription = $subscriptionInfo->getSubscription();

        return $subscription->getCreatedAt() ? $this->date->formatDate(strtotime($subscription->getCreatedAt())) : '';
    }

    public function getProductName(): string
    {
        $subscriptionInfo = $this->getSubscriptionInfo();

        return (string)$subscriptionInfo->getData(SubscriptionInfoInterface::SUBSCRIPTION_NAME);
    }

    public function getProductQty(): int
    {
        $subscriptionInfo = $this->getSubscriptionInfo();

        return (int)$subscriptionInfo->getSubscription()->getQty();
    }

    public function getStartDate(): string
    {
        $subscriptionInfo = $this->getSubscriptionInfo();

        return (string)$subscriptionInfo->getStartDate();
    }

    public function getOrderIncrementId(): string
    {
        $subscriptionInfo = $this->getSubscriptionInfo();

        return (string)$subscriptionInfo->getData(SubscriptionInfoInterface::ORDER_INCREMENT_ID);
    }

    public function getOrderUrl(): string
    {
        $subscriptionInfo = $this->getSubscriptionInfo();

        return (string)$subscriptionInfo->getData(SubscriptionInfoInterface::ORDER_LINK);
    }

    public function getDelivery(): string
    {
        $subscriptionInfo = $this->getSubscriptionInfo();
        $subscription = $subscriptionInfo->getSubscription();

        return (string)$subscription->getDelivery();
    }

    public function getShippingAddress(): string
    {
        $subscriptionInfo = $this->getSubscriptionInfo();
        $address = $subscriptionInfo->getData(SubscriptionInfoInterface::ADDRESS);
        if ($address) {
            return $this->formatAddress($address);
        }

        return '';
    }

    public function getBillingAddress(): string
    {
        $subscriptionInfo = $this->getSubscriptionInfo();
        try {
            $order = $this->orderFactory->create();
            $order->loadByIncrementId($subscriptionInfo->getData(SubscriptionInfoInterface::ORDER_INCREMENT_ID));
            return $this->formatAddress($order->getBillingAddress());
            //phpcs:ignore Magento2.CodeAnalysis.EmptyBlock.DetectedCatch
        } catch (NoSuchEntityException $exception) {
        }

        return '';
    }

    public function getLastBillingDate(): string
    {
        return $this->getSubscriptionInfo()->getLastBilling();
    }

    public function getAmountBilled(): string
    {
        $subscriptionInfo = $this->getSubscriptionInfo();

        return (string)$subscriptionInfo->getData(SubscriptionInfoInterface::LAST_BILLING_AMOUNT);
    }

    public function getNextBillingDate(): string
    {
        return $this->getSubscriptionInfo()->getNextBilling();
    }

    public function getAmountToBill(): string
    {
        $subscriptionInfo = $this->getSubscriptionInfo();

        return (string)$subscriptionInfo->getData(SubscriptionInfoInterface::NEXT_BILLING_AMOUNT);
    }

    public function getStatus(): string
    {
        $subscriptionInfo = $this->getSubscriptionInfo();

        return (string)$subscriptionInfo->getData(SubscriptionInfoInterface::STATUS);
    }

    public function getStatusClass(): string
    {
        return strtolower($this->getStatus());
    }

    private function getSubscriptionInfo(): SubscriptionInfoInterface
    {
        $subscriptionId = $this->getSubscriptionId();
        if (!isset($this->subscriptionInfo[$subscriptionId])) {
            $this->subscriptionInfo[$subscriptionId]
                = $this->subscriptionInfoGetter->execute($subscriptionId, $this->getSubscriptionPayment());
        }

        return $this->subscriptionInfo[$subscriptionId];
    }

    /**
     * @param AddressInterface|OrderAddressInterface $address
     * @return string
     */
    private function formatAddress($address): string
    {
        $renderer = $this->addressConfig->getFormatByCode('html')->getRenderer();

        return $renderer->renderArray($address->getData());
    }

    public function _resetState(): void
    {
        $this->subscriptionInfo = [];
    }
}
