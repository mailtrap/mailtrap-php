<?php

declare(strict_types=1);

namespace Mailtrap\Bridge\Transport;

use Mailtrap\Api\EmailsSendApiInterface;
use Mailtrap\Api\Sandbox\Emails as SandboxEmails;
use Mailtrap\Config;
use Mailtrap\EmailHeader\CategoryHeader;
use Mailtrap\EmailHeader\CustomVariableHeader;
use Mailtrap\Helper\ResponseHelper;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\RuntimeException;
use Symfony\Component\Mailer\Header\MetadataHeader;
use Symfony\Component\Mailer\Header\TagHeader;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

/**
 * Class MailtrapSdkTransport
 */
class MailtrapSdkTransport extends AbstractTransport
{
    public function __construct(
        private EmailsSendApiInterface $emailsSendApiLayer,
        private Config $config,
        ?EventDispatcherInterface $dispatcher = null,
        ?LoggerInterface $logger = null
    ) {
        parent::__construct($dispatcher, $logger);
    }

    public function __toString(): string
    {
        return sprintf('mailtrap+sdk://%s', $this->getEndpoint());
    }

    protected function doSend(SentMessage $message): void
    {
        try {
            // a copy: event listeners and the profiler hold the original message
            $email = clone MessageConverter::toEmail($message->getOriginalMessage());
            $envelope = $message->getEnvelope();
            $this->convertTagAndMetadataHeaders($email);

            // overrides from the envelope
            $email->from($envelope->getSender());
            $this->applyEnvelopeRecipients($email, $envelope);

            $response = $this->emailsSendApiLayer->send($email);

            $body = ResponseHelper::toArray($response);
            $message->setMessageId(implode(',', $body['message_ids']));
        } catch (\Exception $e) {
            throw new RuntimeException(
                sprintf('Unable to send a message with the "%s" transport: ', __CLASS__) . $e->getMessage(), 0, $e
            );
        }
    }

    private function getEndpoint(): string
    {
        $sandboxId = null;
        if ($this->emailsSendApiLayer instanceof SandboxEmails) {
            $sandboxId = $this->emailsSendApiLayer->getSandboxId();
        }

        return $this->config->getHost() . (null === $sandboxId ? '' : '?sandboxId=' . $sandboxId);
    }

    private function applyEnvelopeRecipients(Email $email, Envelope $envelope): void
    {
        $envelopeRecipients = $envelope->getRecipients();
        $allowed = [];
        foreach ($envelopeRecipients as $recipient) {
            $allowed[strtolower($recipient->getAddress())] = true;
        }

        $inEnvelope = static fn (Address $address): bool => isset($allowed[strtolower($address->getAddress())]);

        $to = array_values(array_filter($email->getTo(), $inEnvelope));
        $cc = array_values(array_filter($email->getCc(), $inEnvelope));
        $bcc = array_values(array_filter($email->getBcc(), $inEnvelope));

        $assigned = [];
        foreach (array_merge($to, $cc, $bcc) as $address) {
            $assigned[strtolower($address->getAddress())] = true;
        }

        foreach ($envelopeRecipients as $recipient) {
            $key = strtolower($recipient->getAddress());
            if (!isset($assigned[$key])) {
                $to[] = $recipient;
                $assigned[$key] = true;
            }
        }

        $email->to(...$to);
        $email->cc(...$cc);
        $email->bcc(...$bcc);
    }

    /**
     * Turns Symfony's TagHeader and MetadataHeader into the Mailtrap category and custom variables,
     * as Symfony's own Mailtrap bridge does. Left alone they go out as plain X-Tag and X-Metadata-* headers.
     */
    private function convertTagAndMetadataHeaders(Email $email): void
    {
        $headers = $email->getHeaders();

        // iterate a snapshot: the loop removes and adds headers
        foreach (iterator_to_array($headers->all(), false) as $header) {
            $converted = match (true) {
                $header instanceof TagHeader => new CategoryHeader($header->getValue()),
                $header instanceof MetadataHeader => new CustomVariableHeader($header->getKey(), $header->getValue()),
                default => null,
            };

            if (null !== $converted) {
                $headers->remove($header->getName());
                $headers->add($converted);
            }
        }
    }
}
