<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\Queue\Email;

use Amasty\RecurringPayments\Model\Queue\Email\Dto\EmailConfig;
use Magento\Framework\MessageQueue\PublisherInterface;

class Publisher
{
    public const TOPIC_NAME = 'amasty_recurring_email.send';

    /**
     * @var PublisherInterface
     */
    private PublisherInterface $publisher;

    public function __construct(
        PublisherInterface $publisher
    ) {
        $this->publisher = $publisher;
    }

    public function publish(EmailConfig $emailConfig): void
    {
        $this->publisher->publish(self::TOPIC_NAME, $emailConfig);
    }
}
