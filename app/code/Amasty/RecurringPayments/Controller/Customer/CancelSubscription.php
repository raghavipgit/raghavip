<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Controller\Customer;

use Amasty\RecurringPayments\Api\Subscription\RepositoryInterface;
use Amasty\RecurringPayments\Model\Subscription\Operation\SubscriptionCancelOperation;
use Amasty\RecurringPayments\Model\SubscriptionManagement;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Cancel Subscription Customer Controller
 *
 * @TODO: no errors are handled now, always send customer subscriptons' list
 */
class CancelSubscription extends Action
{
    /**
     * @var Session
     */
    private $session;

    /**
     * @var RepositoryInterface
     */
    private $subscriptionRepository;

    /**
     * @var SubscriptionCancelOperation
     */
    private $subscriptionCancelOperation;

    public function __construct(
        Context $context,
        Session $session,
        ?SubscriptionManagement $subscriptionManagement, // @deprecated
        SubscriptionCancelOperation $subscriptionCancelOperation,
        RepositoryInterface $subscriptionRepository
    ) {
        parent::__construct($context);
        $this->session = $session;
        $this->subscriptionCancelOperation = $subscriptionCancelOperation;
        $this->subscriptionRepository = $subscriptionRepository;
    }

    public function execute()
    {
        $subscriptionId = $this->getRequest()->getParam('subscription_id');
        try {
            $subscription = $this->subscriptionRepository->getBySubscriptionId($subscriptionId);
        } catch (NoSuchEntityException $e) {
            $subscription = null;
        }

        $customerId = $this->session->getCustomerId();
        if ($subscription && $subscription->getCustomerId() == $customerId) {
            $this->subscriptionCancelOperation->execute($subscription);
        }

        return $this->_redirect(
            'amasty_recurring/customer/subscription',
            [
                'subscription_id' => $subscriptionId,
                'subscription_payment' => $this->getRequest()->getParam('subscription_payment')
            ]
        );
    }
}
