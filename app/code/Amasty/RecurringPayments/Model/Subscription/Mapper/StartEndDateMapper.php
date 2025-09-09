<?php
/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\Subscription\Mapper;

use Amasty\RecurringPayments\Model\Config;
use Amasty\RecurringPayments\Model\Product;
use Amasty\RecurringPayments\Model\Quote\ItemDataRetriever;
use Amasty\RecurringPayments\Model\Subscription\Scheduler\DateTimeInterval;
use Magento\Quote\Api\Data\CartItemInterface;

class StartEndDateMapper
{
    /**
     * @var Config
     */
    private $configProvider;

    /**
     * @var DateTimeInterval
     */
    private $dateTimeInterval;

    /**
     * @var ItemDataRetriever
     */
    private $itemDataRetriever;

    public function __construct(
        Config $configProvider,
        DateTimeInterval $dateTimeInterval,
        ItemDataRetriever $itemDataRetriever
    ) {
        $this->configProvider = $configProvider;
        $this->dateTimeInterval = $dateTimeInterval;
        $this->itemDataRetriever = $itemDataRetriever;
    }

    /**
     * Get start and end dates for subscription
     * @param CartItemInterface $item
     * @return string[]
     */
    public function getStartEndDate(CartItemInterface $item)
    {
        list($startDate, $endDate) = $this->getSpecifiedStartEndDates($item);

        $utcTimezone = new \DateTimeZone('UTC');

        // if start date doesn't specified, just set now.
        if (!$startDate) {
            $startDate = new \DateTime('now', $utcTimezone);
        }

        // convert to UTC and format ot string
        $startDate->setTimezone($utcTimezone);
        $startDateString = $startDate->format('Y-m-d H:i:s');
        if ($endDate) {
            $endDate->setTimezone($utcTimezone);
            // it is important to set time equals or greater than start date
            $endDate = $endDate->format('Y-m-d') . ' ' . $startDate->format('H:i:s');
        }

        return [$startDateString, $endDate];
    }

    /**
     * @param CartItemInterface $item
     * @return \DateTime[]|array
     */
    public function getSpecifiedStartEndDates(CartItemInterface $item)
    {
        if (!$this->configProvider->isAllowSpecifyStartEndDate()) {
            return [null, null];
        }
        $startDate = $this->getSpecifiedStartDate($item);
        $requestOptions = $item->getBuyRequest()->getData();
        if (!empty($requestOptions[Product::COUNT_CYCLES]) && $requestOptions[Product::COUNT_CYCLES] > 1) {
            $plan = $this->itemDataRetriever->getPlan($item);
            if (!$plan) {
                return [null, null];
            }
            $trialDays = $plan->getEnableTrial() && $plan->getTrialDays()
                ? $plan->getTrialDays()
                : 0;

            if (!$startDate) {
                $startDate = $this->getDateTimeObject('now', $this->getSpecifiedTimezoneOrUTC($item));
                $excludeStartDate = true;
            } else {
                $currentDateObject = $this->getDateTimeObject('now', $this->getSpecifiedTimezoneOrUTC($item));
                if (!$currentDateObject) {
                    $excludeStartDate = true;
                } else {
                    $excludeStartDate = !($startDate->format('Y-m-d') > $currentDateObject->format('Y-m-d'));
                }
            }
            $startDateForCount = $this->dateTimeInterval->getStartDateAfterTrial(
                $startDate->format('Y-m-d H:i:s'),
                $trialDays
            );
            $endDate = $this->dateTimeInterval->getLastDateOfInterval(
                $startDateForCount,
                $plan->getFrequency(),
                $plan->getFrequencyUnit(),
                (int)($requestOptions[Product::COUNT_CYCLES] -1),
                $excludeStartDate
            );
            $endDate = $this->validateAndFormatDate(
                $endDate,
                $this->getSpecifiedTimezoneOrUTC($item)
            );
        } else {
            $endDate = $this->getSpecifiedEndDate($item);
        }

        return [$startDate, $endDate];
    }

    /**
     * @param CartItemInterface $item
     * @return \DateTime|null
     */
    public function getSpecifiedStartDate(CartItemInterface $item)
    {
        $requestOptions = $item->getBuyRequest()->getData();

        return $this->validateAndFormatDate(
            $requestOptions[Product::START_DATE] ?? null,
            $this->getSpecifiedTimezoneOrUTC($item)
        );
    }

    /**
     * @param CartItemInterface $item
     * @return \DateTimeZone
     */
    public function getSpecifiedTimezoneOrUTC(CartItemInterface $item): \DateTimeZone
    {
        $timezone = $this->getSpecifiedTimezone($item);
        if ($timezone === null) {
            $timezone = 'UTC';
        }

        return $this->getTimezoneObject($timezone);
    }

    /**
     * @param CartItemInterface $item
     * @return string|null
     */
    public function getSpecifiedTimezone(CartItemInterface $item)
    {
        $requestOptions = $item->getBuyRequest()->getData();

        if (!isset($requestOptions[Product::TIMEZONE])) {
            return null;
        }

        $isNegative = false;
        $minutesOffsetFromUtc = $requestOptions[Product::TIMEZONE];
        if ($minutesOffsetFromUtc < 0) {
            $isNegative = true;
            $minutesOffsetFromUtc *= -1;
        }
        $minutes = $minutesOffsetFromUtc % 60;
        $hours = ($minutesOffsetFromUtc - $minutes) / 60;

        $hours = str_pad($hours, 2, "0", STR_PAD_LEFT);
        $minutes = str_pad($minutes, 2, "0", STR_PAD_LEFT);

        $timezoneOffset = ($isNegative ? '-' : '+') . $hours . ':' . $minutes;

        $timezone = $this->getTimezoneObject(
            $timezoneOffset
        );

        if ($timezone !== null) {
            $timezone = $timezone->getName();
        }

        return $timezone;
    }

    /**
     * @param CartItemInterface $item
     * @return \DateTime|null
     */
    public function getSpecifiedEndDate(CartItemInterface $item)
    {
        $requestOptions = $item->getBuyRequest()->getData();

        return $this->validateAndFormatDate(
            $requestOptions[Product::END_DATE] ?? null,
            $this->getSpecifiedTimezoneOrUTC($item)
        );
    }

    /**
     * @param string|null $value
     * @param \DateTimeZone $timezone
     * @return \DateTime|null
     */
    private function validateAndFormatDate($value, $timezone)
    {
        if (empty($value)) {
            return null;
        }

        $date = $this->getDateTimeObject($value, $timezone);

        if (!$date) {
            return null;
        }

        if ($date->format('H:i:s') == '00:00:00') {
            $now = $this->getDateTimeObject('now', $timezone);
            $value .= $now->format(' H:i:s');
            $date = $this->getDateTimeObject($value, $timezone);
        }

        return $date;
    }

    /**
     * @param string|null $timezone
     * @return \DateTimeZone
     */
    private function getTimezoneObject($timezone)
    {
        try {
            $timezoneObject = new \DateTimeZone($timezone);
        } catch (\Throwable $e) {
            return null;
        }

        return $timezoneObject;
    }

    /**
     * @param string $date
     * @param null $timezone
     * @return \DateTime|null
     */
    private function getDateTimeObject($date, $timezone = null)
    {
        try {
            $date = new \DateTime($date, $timezone);
        } catch (\Throwable $e) {
            return null;
        }

        return $date;
    }
}
