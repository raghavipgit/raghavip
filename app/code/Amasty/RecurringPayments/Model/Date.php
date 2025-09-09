<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model;

use Magento\Framework\Stdlib\DateTime;

class Date
{
    public const DAY = 86400;

    /**
     * @var Config
     */
    private $config;

    /**
     * @var DateTime
     */
    private $dateTime;

    /**
     * @var DateTime\DateTime
     */
    private $date;

    /**
     * @var DateTime\Timezone
     */
    private $timezone;

    public function __construct(
        Config $config,
        DateTime $dateTime,
        DateTime\DateTime $date,
        DateTime\Timezone $timezone
    ) {
        $this->dateTime = $dateTime;
        $this->date = $date;
        $this->timezone = $timezone;
        $this->config = $config;
    }

    /**
     * Return date with $days offset
     *
     * @param int $days
     *
     * @return string
     */
    public function getDateWithOffsetByDays(int $days): string
    {
        $offset = $days * self::DAY;

        return $this->dateTime->formatDate($this->date->gmtTimestamp() + $offset, false);
    }

    /**
     * @param string $date
     * @param string|int $store
     * @param int $dateType
     * @param int $timeType
     * @param null $timeZone
     *
     * @return string
     */
    public function convertDate(
        string $date,
        $store = null,
        int $dateType = \IntlDateFormatter::SHORT,
        int $timeType = \IntlDateFormatter::NONE,
        $timeZone = null
    ) {
        $storeLocale = $store ? $this->config->getStoreLocale((string)$store) : null;

        return $this->timezone->formatDateTime(
            $date,
            $dateType,
            $timeType,
            $storeLocale,
            $timeZone
        );
    }

    /**
     * @param string $format
     * @param int|string $input date in GMT timezone
     *
     * @return string
     */
    public function date(string $format = null, $input = null): string
    {
        return $this->date->date($format, $input);
    }

    /**
     * @param int $date
     *
     * @return string
     */
    public function convertFromUnix($date)
    {
        return $this->dateTime->formatDate($date, true);
    }

    public function formatDate(int $timestamp): string
    {
        return $this->convertDate(
            $this->convertFromUnix($timestamp),
            null,
            \IntlDateFormatter::MEDIUM,
            \IntlDateFormatter::MEDIUM
        );
    }
}
