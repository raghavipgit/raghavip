<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Subscriptions & Recurring Payments for Magento 2 (System)
 */

namespace Amasty\RecurringPayments\Model\Queue\Email;

use Amasty\RecurringPayments\Model\Queue\Email\Dto\EmailConfig;
use Magento\Framework\App\Area;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Serialize\Serializer\Json;
use Psr\Log\LoggerInterface;

class Consumer
{
    /**
     * @var TransportBuilder
     */
    private TransportBuilder $transportBuilder;

    /**
     * @var Json
     */
    private Json $jsonSerializer;

    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;

    public function __construct(
        TransportBuilder $transportBuilder,
        Json $jsonSerializer,
        LoggerInterface $logger
    ) {
        $this->transportBuilder = $transportBuilder;
        $this->jsonSerializer = $jsonSerializer;
        $this->logger = $logger;
    }

    public function process(EmailConfig $emailConfig): void
    {
        $template = $emailConfig->getTemplate();
        $sender = $emailConfig->getSender();
        $recipients = $emailConfig->getRecipients();
        if (!$sender || !$template || !$recipients) {
            return;
        }
        $storeId = $emailConfig->getStoreId();
        $data = $emailConfig->getJsonData()
            ? $this->jsonSerializer->unserialize($emailConfig->getJsonData())
            : [];

        try {
            foreach ($recipients as $recipient) {
                $transport = $this->transportBuilder->setTemplateIdentifier($template)
                    ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                    ->setTemplateVars($data)
                    ->setFromByScope($sender, $storeId)
                    ->addTo($recipient)
                    ->getTransport();
                $transport->sendMessage();
            }
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
        }
    }
}
