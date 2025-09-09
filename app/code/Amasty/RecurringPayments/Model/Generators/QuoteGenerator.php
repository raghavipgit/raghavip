<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\Generators;

use Amasty\RecurringPayments\Api\Generators\QuoteGeneratorInterface;
use Amasty\RecurringPayments\Api\Subscription\AddressInterface as SubscriptionAddressInterface;
use Amasty\RecurringPayments\Api\Subscription\AddressRepositoryInterface;
use Amasty\RecurringPayments\Api\Subscription\SubscriptionInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\AddressInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Api\Data\CartItemInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\QuoteFactory;
use Magento\Store\Model\StoreManagerInterface;

class QuoteGenerator implements QuoteGeneratorInterface
{
    public const SUBSCRIPTION_FLAG = 'amasty_subscription_product';
    public const GENERATED_FLAG = 'amasty_subscription_is_generated';
    public const DISABLE_DISCOUNT_FLAG = 'amasty_subscription_disable_discount';

    /**
     * @var ProductRepositoryInterface
     */
    private $productRepository;

    /**
     * @var QuoteFactory
     */
    private $quoteFactory;

    /**
     * @var CustomerRepositoryInterface
     */
    private $customerRepository;

    /**
     * @var SerializerInterface
     */
    private $serializer;

    /**
     * @var CartRepositoryInterface
     */
    private $quoteRepository;

    /**
     * @var CustomerFromOrderAddressConverter
     */
    private $customerFromOrderAddressConverter;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var AddressRepositoryInterface
     */
    private $addressRepository;

    public function __construct(
        ProductRepositoryInterface $productRepository,
        CustomerRepositoryInterface $customerRepository,
        QuoteFactory $quoteFactory,
        SerializerInterface $serializer,
        CartRepositoryInterface $quoteRepository,
        CustomerFromOrderAddressConverter $customerFromOrderAddressConverter,
        StoreManagerInterface $storeManager = null,
        AddressRepositoryInterface $addressRepository = null
    ) {
        $this->productRepository = $productRepository;
        $this->customerRepository = $customerRepository;
        $this->quoteFactory = $quoteFactory;
        $this->serializer = $serializer;
        $this->quoteRepository = $quoteRepository;
        $this->customerFromOrderAddressConverter = $customerFromOrderAddressConverter;
        $this->storeManager = $storeManager ?? ObjectManager::getInstance()->get(StoreManagerInterface::class);
        $this->addressRepository = $addressRepository
            ?? ObjectManager::getInstance()->get(AddressRepositoryInterface::class);
    }

    public function generate(
        SubscriptionInterface $subscription,
        ?\Magento\Sales\Api\Data\OrderAddressInterface $orderShippingAddress = null,
        ?\Magento\Sales\Api\Data\OrderAddressInterface $orderBillingAddress = null
    ): CartInterface {
        /** @var \Magento\Catalog\Model\Product $product */
        $product = $this->productRepository->getById($subscription->getProductId());
        $product->setData(self::SUBSCRIPTION_FLAG, true);

        /** @var Quote $newQuote */
        $newQuote = $this->quoteFactory->create();
        $newQuote->setData(self::GENERATED_FLAG, true);
        $newQuote->setStoreId($subscription->getStoreId());
        /** @var \Magento\Customer\Model\Data\Customer $customer */
        $customer = $this->customerRepository->getById($subscription->getCustomerId());

        $data = [
            'subscription_product' => true,
            'base_discount_amount' => $this->getDiscount($subscription),
            'free_shipping' => (bool)$subscription->getFreeShipping(),
            'qty' => $subscription->getQty()
        ];

        if ($subscription->getProductOptions()) {
            $data += $this->serializer->unserialize($subscription->getProductOptions());
        }

        $request = new \Magento\Framework\DataObject($data);

        $newQuote->addProduct($product, $request);

        /** @var \Magento\Quote\Model\Quote\Address $shippingAddress */
        $shippingAddress = $newQuote->getShippingAddress();
        $shippingAddress->setAllItems($newQuote->getAllItems());
        $newQuote->getBillingAddress()->setAllItems($newQuote->getAllItems());
        $newQuote->setIsActive(true);

        $quoteShippingAddress = $quoteBillingAddress = null;
        if ($addressId = $subscription->getAddressId()) {
            $subscriptionAddress = $this->addressRepository->getById((int)$addressId);
            $quoteShippingAddress = $this->setQuoteAddressInformation($subscriptionAddress, $shippingAddress);
        } elseif ($orderShippingAddress) {
            $customerShippingAddress = $this->customerFromOrderAddressConverter->convert($orderShippingAddress);
            $quoteShippingAddress = $shippingAddress->importCustomerAddressData($customerShippingAddress);
        }

        if ($orderBillingAddress) {
            $customerBillingAddress = $this->customerFromOrderAddressConverter->convert($orderBillingAddress);
            $quoteBillingAddress = $newQuote->getBillingAddress()->importCustomerAddressData($customerBillingAddress);
        }
        $newQuote->assignCustomerWithAddressChange(
            $customer,
            $quoteBillingAddress,
            $quoteShippingAddress
        );
        $shippingAddress->setCollectShippingRates(true);
        $shippingAddress->setShippingMethod($subscription->getShippingMethod());
        $newQuote->setPaymentMethod($subscription->getPaymentMethod());

        //compatibility with Amasty_ShippingTableRates
        //it returns rates for default store when create order via webhook
        $defaultStore = $this->storeManager->getStore()->getId();
        $this->storeManager->setCurrentStore($subscription->getStoreId());
        // Compatibility with cash on delivery fee
        // because for invoices and creditmemos that fee working based on quote_id
        $this->quoteRepository->save($newQuote);
        $this->storeManager->setCurrentStore($defaultStore);
        $newQuote->setTotalsCollectedFlag(false);
        $newQuote->collectTotals();

        return $newQuote;
    }

    /**
     * @inheritDoc
     */
    public function generateFromItem(CartItemInterface $item, bool $disableDiscount = false): CartInterface
    {
        /** @var Quote $oldQuote */
        $oldQuote = $item->getQuote();
        /** @var Product $product */
        $product = $item->getProduct();
        $product->setData(self::SUBSCRIPTION_FLAG, true);

        /** @var Quote $newQuote */
        $newQuote = $this->quoteFactory->create();
        if ($disableDiscount) {
            $newQuote->setData(self::DISABLE_DISCOUNT_FLAG, true);
        }
        $newQuote->setData(self::GENERATED_FLAG, true);
        $newQuote->setStoreId($oldQuote->getStoreId());

        $paymentMethod = $oldQuote->getPaymentMethod();
        if ($oldQuote->getPayment() && $oldQuote->getPayment()->getMethod()) {
            $paymentMethod = $oldQuote->getPayment()->getMethod();
        }

        $newQuote->setPaymentMethod($paymentMethod);
        $customer = $oldQuote->getCustomer();
        $newQuote->addProduct($product, $item->getBuyRequest());
        $oldShipping = $oldQuote->getShippingAddress();
        /** @var \Magento\Quote\Model\Quote\Address $shippingAddress */
        $shippingAddress = $newQuote->getShippingAddress();
        $shippingAddress->setAllItems($newQuote->getAllItems());
        $newQuote->getBillingAddress()->setAllItems($newQuote->getAllItems());
        $newQuote->setIsActive(true);
        $newQuote->assignCustomer($customer);
        $shippingAddress->setCollectShippingRates(true);
        $shippingAddress->setShippingMethod($oldQuote->getShippingAddress()->getShippingMethod());
        $this->populateAddress($shippingAddress, $oldShipping);
        $this->populateAddress($newQuote->getBillingAddress(), $oldQuote->getBillingAddress());
        $newQuote->collectTotals();

        return $newQuote;
    }

    /**
     * @param AddressInterface $toAddress
     * @param AddressInterface $fromAddress
     */
    private function populateAddress(
        AddressInterface $toAddress,
        AddressInterface $fromAddress
    ): void {
        $toAddress->setEmail($fromAddress->getEmail());
        $toAddress->setCompany($fromAddress->getCompany());
        $toAddress->setStreet($fromAddress->getStreet());
        $toAddress->setCity($fromAddress->getCity());
        $toAddress->setCountryId($fromAddress->getCountryId());
        $toAddress->setRegion($fromAddress->getRegion());
        $toAddress->setRegionId($fromAddress->getRegionId());
        $toAddress->setRegionCode($fromAddress->getRegionCode());
        $toAddress->setFax($fromAddress->getFax());
        $toAddress->setFirstname($fromAddress->getFirstname());
        $toAddress->setLastname($fromAddress->getLastname());
        $toAddress->setMiddlename($fromAddress->getMiddlename());
        $toAddress->setTelephone($fromAddress->getTelephone());
    }

    /**
     * @param SubscriptionInterface $subscription
     * @return float
     */
    private function getDiscount(SubscriptionInterface $subscription): float
    {
        $baseDiscountAmount = (float)$subscription->getBaseDiscountAmount();
        $cycles = $subscription->getRemainingDiscountCycles();

        // unlimited discount
        if ($cycles === null) {
            return $baseDiscountAmount;
        }

        // discount is end
        if ($cycles <= 0) {
            return 0.0;
        }

        return $baseDiscountAmount;
    }

    private function setQuoteAddressInformation(
        SubscriptionAddressInterface $subscriptionAddress,
        AddressInterface $quoteAddress
    ): AddressInterface {
        $quoteAddress->setCountryId((string)$subscriptionAddress->getCountryId());
        $quoteAddress->setRegionId((int)$subscriptionAddress->getRegionId());
        $quoteAddress->setRegionCode((string)$subscriptionAddress->getRegionCode());
        $quoteAddress->setRegion((string)$subscriptionAddress->getRegion());
        $quoteAddress->setTelephone((string)$subscriptionAddress->getTelephone());
        $quoteAddress->setPostcode((string)$subscriptionAddress->getPostcode());
        $quoteAddress->setCity((string)$subscriptionAddress->getCity());
        $quoteAddress->setFirstname((string)$subscriptionAddress->getFirstname());
        $quoteAddress->setLastname((string)$subscriptionAddress->getLastname());
        $quoteAddress->setMiddlename((string)$subscriptionAddress->getMiddlename());
        $quoteAddress->setPrefix((string)$subscriptionAddress->getPrefix());
        $quoteAddress->setSuffix((string)$subscriptionAddress->getSuffix());
        $quoteAddress->setStreet($subscriptionAddress->getStreet());

        return $quoteAddress;
    }
}
