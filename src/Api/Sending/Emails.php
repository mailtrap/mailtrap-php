<?php

declare(strict_types=1);

namespace Mailtrap\Api\Sending;

use Mailtrap\Api\AbstractEmails;
use Mailtrap\RegionAwareConfigInterface;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\Mime\Email;

/**
 * Class Emails
 */
class Emails extends AbstractEmails implements SendingInterface
{
    /**
     * @internal
     */
    protected const REGION_HOSTS = [
        RegionAwareConfigInterface::REGION_GLOBAL => self::SENDMAIL_TRANSACTIONAL_HOST,
        RegionAwareConfigInterface::REGION_EU => self::SENDMAIL_TRANSACTIONAL_HOST_EU,
    ];

    public function send(Email $email): ResponseInterface
    {
        return $this->handleResponse(
            $this->httpPost($this->getHost() . '/api/send', [], $this->getPayload($email))
        );
    }

    public function batchSend(array $recipientEmails, ?Email $baseEmail = null): ResponseInterface
    {
        return $this->handleResponse(
            $this->httpPost(
                sprintf('%s/api/batch', $this->getHost()),
                [],
                $this->getBatchBody($recipientEmails, $baseEmail),
            )
        );
    }
}
