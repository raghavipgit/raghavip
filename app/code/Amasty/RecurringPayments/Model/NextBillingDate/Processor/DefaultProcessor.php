<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\NextBillingDate\Processor;

use Amasty\RecurringPayments\Api\Subscription\SubscriptionInterface;
use Amasty\RecurringPayments\Model\DateTime\DateTimeComparer;
use Amasty\RecurringPayments\Model\Subscription\Scheduler\DateTimeInterval;
use Amasty\RecurringPayments\Model\Subscription\Storage\Get;

class DefaultProcessor implements ProcessorInterface
{
    /**
     * @var Get
     */
    private Get $subscriptionGetter;

    /**
     * @var DateTimeInterval
     */
    private DateTimeInterval $dateTimeInterval;

    /**
     * @var DateTimeComparer
     */
    private DateTimeComparer $dateTimeComparer;

    public function __construct(
        Get $subscriptionGetter,
        DateTimeInterval $dateTimeInterval,
        DateTimeComparer $dateTimeComparer
    ) {
        $this->subscriptionGetter = $subscriptionGetter;
        $this->dateTimeInterval = $dateTimeInterval;
        $this->dateTimeComparer = $dateTimeComparer;
    }

    public function getNextBillingDate(string $subscriptionId, string $paymentMethod): string
    {
        $subscription = $this->subscriptionGetter->execute($subscriptionId, $paymentMethod);
        if (!$subscription || $subscription->getStatus() !== SubscriptionInterface::STATUS_ACTIVE) {
            return '';
        }

        $lastPaymentDate = $subscription->getLastPaymentDate();
        // if startDate is > lastPaymentDate then delivery plan was changed end we need to ignore last payments
        if ($lastPaymentDate && $lastPaymentDate > $subscription->getStartDate()) {
            $nextBillingDate = $this->dateTimeInterval->getNextBillingDateLaterCurrent(
                $lastPaymentDate,
                $subscription->getFrequency(),
                $subscription->getFrequencyUnit()
            );
        } elseif ($subscription->getTrialDays()) {
            $nextBillingDate = $this->dateTimeInterval->getStartDateAfterTrial(
                $subscription->getStartDate(),
                $subscription->getTrialDays()
            );
        } elseif (!$this->dateTimeComparer->compareDates(
            $subscription->getCreatedAt(),
            $subscription->getStartDate()
        )) {
            $nextBillingDate = $subscription->getStartDate();
        } else {
            $nextBillingDate = $this->dateTimeInterval->getNextBillingDateLaterCurrent(
                $subscription->getStartDate(),
                $subscription->getFrequency(),
                $subscription->getFrequencyUnit()
            );
        }

        return $nextBillingDate;
    }
}
