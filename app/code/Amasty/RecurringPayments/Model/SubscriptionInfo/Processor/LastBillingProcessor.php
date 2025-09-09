<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\SubscriptionInfo\Processor;

use Amasty\RecurringPayments\Api\Subscription\SubscriptionInfoInterface;
use Amasty\RecurringPayments\Api\TransactionRepositoryInterface;
use Amasty\RecurringPayments\Model\Date;
use Magento\Framework\Pricing\PriceCurrencyInterface;

class LastBillingProcessor implements ProcessorInterface
{
    /**
     * @var Date
     */
    protected Date $date;

    /**
     * @var PriceCurrencyInterface
     */
    protected PriceCurrencyInterface $priceCurrency;

    /**
     * @var TransactionRepositoryInterface
     */
    protected TransactionRepositoryInterface $transactionRepository;

    public function __construct(
        TransactionRepositoryInterface $transactionRepository,
        PriceCurrencyInterface $priceCurrency,
        Date $date
    ) {
        $this->date = $date;
        $this->priceCurrency = $priceCurrency;
        $this->transactionRepository = $transactionRepository;
    }
    public function process(SubscriptionInfoInterface $subscriptionInfo): void
    {
        $subscription = $subscriptionInfo->getSubscription();
        $subscriptionId = $subscription->getSubscriptionId();
        $lastTransactions = $this->transactionRepository->getLastRelatedTransactions([$subscriptionId]);
        $lastTransaction = $lastTransactions[$subscriptionId] ?? null;
        if ($lastTransaction && $subscription->getLastPaymentDate()) {
            $subscriptionInfo->setLastBilling($this->date->formatDate(strtotime($subscription->getLastPaymentDate())));
            $subscriptionInfo->setLastBillingAmount(
                $this->priceCurrency->convertAndFormat(
                    (float)$lastTransaction->getBillingAmount(),
                    false,
                    2,
                    null,
                    mb_strtoupper($lastTransaction->getBillingCurrencyCode())
                )
            );
        }
    }
}
