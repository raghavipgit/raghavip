<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\SubscriptionInfo\Processor;

use Amasty\RecurringPayments\Api\Subscription\AddressInterface;
use Amasty\RecurringPayments\Api\Subscription\AddressRepositoryInterface;
use Amasty\RecurringPayments\Api\Subscription\SubscriptionInfoInterface;
use Magento\Directory\Model\CountryFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

class AddressProcessor implements ProcessorInterface
{
    /**
     * @var AddressRepositoryInterface
     */
    private AddressRepositoryInterface $addressRepository;

    /**
     * @var CountryFactory
     */
    private CountryFactory $countryFactory;

    public function __construct(
        CountryFactory $countryFactory,
        AddressRepositoryInterface $addressRepository
    ) {
        $this->addressRepository = $addressRepository;
        $this->countryFactory = $countryFactory;
    }

    public function process(SubscriptionInfoInterface $subscriptionInfo): void
    {
        $subscription = $subscriptionInfo->getSubscription();
        if ($addressId = $subscription->getAddressId()) {
            try {
                $address = $this->addressRepository->getById($addressId);
                $this->setStreet($address);
                $this->setCountry($address);
                $subscriptionInfo->setAddress($address);
            } catch (NoSuchEntityException $exception) {
                return;
            }
        }
    }

    private function setCountry(AddressInterface $address): void
    {
        try {
            $countryName = $this->countryFactory->create()->loadByCode($address->getCountryId())->getName();
        } catch (LocalizedException $exception) {
            $countryName = '';
        }

        $address->setCountry($countryName);
    }

    private function setStreet(AddressInterface $address): void
    {
        $street = $address->getStreet();

        if ($street && is_string($street)) {
            $address->setStreet(explode(PHP_EOL, $street));
        }
    }
}
