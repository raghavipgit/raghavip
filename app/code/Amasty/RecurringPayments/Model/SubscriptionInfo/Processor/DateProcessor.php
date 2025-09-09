<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\SubscriptionInfo\Processor;

use Amasty\RecurringPayments\Api\Subscription\SubscriptionInfoInterface;
use Amasty\RecurringPayments\Api\Subscription\SubscriptionInterface;
use Amasty\RecurringPayments\Model\Date;
use Amasty\RecurringPayments\Model\NextBillingDate\Get;
use Amasty\RecurringPayments\Model\Subscription\Scheduler\DateTimeInterval;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

class DateProcessor implements ProcessorInterface
{
    /**
     * @var Date
     */
    private Date $date;

    /**
     * @var DateTimeInterval
     */
    private DateTimeInterval $dateTimeInterval;

    /**
     * @var OrderRepositoryInterface
     */
    private OrderRepositoryInterface $orderRepository;

    /**
     * @var PriceCurrencyInterface
     */
    private PriceCurrencyInterface $priceCurrency;

    /**
     * @var Get
     */
    private Get $nextBillingDateGetter;

    public function __construct(
        Date $date,
        DateTimeInterval $dateTimeInterval,
        PriceCurrencyInterface $priceCurrency,
        OrderRepositoryInterface $orderRepository,
        Get $nextBillingDateGetter
    ) {
        $this->date = $date;
        $this->dateTimeInterval = $dateTimeInterval;
        $this->orderRepository = $orderRepository;
        $this->priceCurrency = $priceCurrency;
        $this->nextBillingDateGetter = $nextBillingDateGetter;
    }

    public function process(SubscriptionInfoInterface $subscriptionInfo): void
    {
        $subscription = $subscriptionInfo->getSubscription();
        $subscriptionInfo->setStartDate($this->date->formatDate(strtotime($subscription->getStartDate())));
        if ($subscription->getStatus() === SubscriptionInterface::STATUS_ACTIVE) {
            $nextBillingDate = $this->nextBillingDateGetter->execute(
                $subscription->getSubscriptionId(),
                $subscription->getPaymentMethod()
            );
            $isNextDateExists = $this->isNextDateExist($subscription->getEndDate(), $nextBillingDate);
            if ($isNextDateExists) {
                $subscriptionInfo->setNextBilling($this->date->formatDate(strtotime($nextBillingDate)));
                $subscriptionInfo->setNextBillingAmount($this->resolveNextBillingAmount($subscription));
                $subscriptionInfo->setStatus(__('Active')->render());
                $subscriptionInfo->setIsActive(true);
            } else {
                $subscriptionInfo->setStatus(__('Canceled')->render());
                $subscriptionInfo->setIsActive(false);
            }
            $this->setTrial($subscriptionInfo, $subscription);
        } else {
            $subscriptionInfo->setIsActive(false);
            $subscriptionInfo->setStatus(
                $subscription->getStatus() === SubscriptionInterface::STATUS_PAUSED
                    ? __('Paused')->render()
                    : __('Canceled')->render()
            );
        }
    }

    private function isNextDateExist(?string $subscriptionEndDate, string $nextBillingDate): bool
    {
        if ($subscriptionEndDate) {
            $subscriptionEndDateObject = new \DateTime($subscriptionEndDate);
            $nextBillingDateObject = new \DateTime($nextBillingDate);
            if ($nextBillingDateObject > $subscriptionEndDateObject) {
                return false;
            }
        }

        return true;
    }

    private function resolveNextBillingAmount(SubscriptionInterface $subscription): string
    {
        $baseNextBillingAmount = (float)$subscription->getBaseGrandTotalWithDiscount();
        if ($subscription->getRemainingDiscountCycles() !== null
            && $subscription->getRemainingDiscountCycles() < 1
        ) {
            $baseNextBillingAmount = (float)$subscription->getBaseGrandTotal();
        }
        try {
            $order = $this->orderRepository->get((int)$subscription->getOrderId());
            return $this->priceCurrency->convertAndFormat(
                $baseNextBillingAmount,
                false,
                2,
                null,
                mb_strtoupper($order->getOrderCurrencyCode())
            );
            //phpcs:ignore Magento2.CodeAnalysis.EmptyBlock.DetectedCatch
        } catch (NoSuchEntityException $exception) {
            return '';
        }
    }

    private function setTrial(SubscriptionInfoInterface $subscriptionInfo, SubscriptionInterface $subscription): void
    {
        if (!$this->dateTimeInterval->isTrialPeriodActive(
            $subscription->getStartDate(),
            $subscription->getTrialDays()
        )) {
            return;
        }

        $subscriptionInfo->setTrialStartDate($subscriptionInfo->getStartDate());
        $trialEndDate = $this->dateTimeInterval->getStartDateAfterTrial(
            $subscription->getStartDate(),
            $subscription->getTrialDays()
        );
        $endDate = $this->date->formatDate(strtotime($trialEndDate));
        $subscriptionInfo->setTrialEndDate($endDate);
    }
}
