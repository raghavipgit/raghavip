<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\Subscription;

use Amasty\RecurringPayments\Api\Subscription\SubscriptionInterface;
use Amasty\RecurringPayments\Model\Config;
use Amasty\RecurringPayments\Model\NextBillingDate\Get;
use Magento\Framework\Module\Manager;

class AllowToEditValidator
{
    public const SUBSCRIPTION_FUNCTIONALITY_MODULE = 'Amasty_RecurringPaymentsSubscriptionFunctionality';

    /**
     * @var string[]
     */
    private array $allowedPaymentMethods;

    /**
     * @var Config
     */
    private Config $config;

    /**
     * @var Manager
     */
    private Manager $moduleManager;

    /**
     * @var Get
     */
    private Get $nextBillingDateGetter;

    public function __construct(
        Config $config,
        Manager $moduleManager,
        Get $nextBillingDateGetter,
        array $allowedPaymentMethods = []
    ) {
        $this->config = $config;
        $this->moduleManager = $moduleManager;
        $this->allowedPaymentMethods = $allowedPaymentMethods;
        $this->nextBillingDateGetter = $nextBillingDateGetter;
    }

    public function isAllowedToPauseSubscription(SubscriptionInterface $subscription): bool
    {
        return in_array($subscription->getPaymentMethod(), $this->allowedPaymentMethods, true)
            && $subscription->getStatus() === SubscriptionInterface::STATUS_ACTIVE
            && $this->config->isAllowedToPauseSubscription()
            && $this->moduleManager->isEnabled(self::SUBSCRIPTION_FUNCTIONALITY_MODULE)
            && $this->isNextBillingDateExits($subscription);
    }

    public function isAllowedToUnpauseSubscription(SubscriptionInterface $subscription): bool
    {
        return in_array($subscription->getPaymentMethod(), $this->allowedPaymentMethods, true)
            && $subscription->getStatus() === SubscriptionInterface::STATUS_PAUSED
            && $this->moduleManager->isEnabled(self::SUBSCRIPTION_FUNCTIONALITY_MODULE);
    }

    public function isAllowedToEditShippingAddress(SubscriptionInterface $subscription): bool
    {
        return in_array($subscription->getPaymentMethod(), $this->allowedPaymentMethods, true)
            && $subscription->getStatus() === SubscriptionInterface::STATUS_ACTIVE
            && $subscription->getAddressId()
            && $this->config->isAllowedToChangeShippingAddress()
            && $this->moduleManager->isEnabled(self::SUBSCRIPTION_FUNCTIONALITY_MODULE)
            && $this->isNextBillingDateExits($subscription);
    }

    public function isAllowedToEditSubscriptionPlan(SubscriptionInterface $subscription): bool
    {
        return in_array($subscription->getPaymentMethod(), $this->allowedPaymentMethods, true)
            && $subscription->getStatus() === SubscriptionInterface::STATUS_ACTIVE
            && $this->config->isAllowedToSwitchPlan()
            && $this->moduleManager->isEnabled(self::SUBSCRIPTION_FUNCTIONALITY_MODULE)
            && $this->isNextBillingDateExits($subscription);
    }

    private function isNextBillingDateExits(SubscriptionInterface $subscription): bool
    {
        if ($subscriptionEndDate = $subscription->getEndDate()) {
            $nextBillingDate = $this->nextBillingDateGetter->execute(
                $subscription->getSubscriptionId(),
                $subscription->getPaymentMethod()
            );
            if (!$nextBillingDate) {
                return false;
            }
            $subscriptionEndDateObject = new \DateTime($subscriptionEndDate);
            $nextBillingDateObject = new \DateTime($nextBillingDate);
            if ($nextBillingDateObject > $subscriptionEndDateObject) {
                return false;
            }
        }

        return true;
    }
}
