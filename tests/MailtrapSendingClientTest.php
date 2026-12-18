<?php

declare(strict_types=1);

namespace Mailtrap\Tests;

use Mailtrap\Api\AbstractApi;
use Mailtrap\Api\Sending\Emails as TransactionSendingEmails;
use Mailtrap\Api\Sending\SendingInterface;
use Mailtrap\Exception\UnsupportedRegionException;
use Mailtrap\MailtrapClient;
use Mailtrap\MailtrapSendingClient;
use Mailtrap\RegionAwareConfigInterface;

/**
 * @covers MailtrapSendingClient
 *
 * Class MailtrapSendingClientTest
 */
class MailtrapSendingClientTest extends MailtrapClientTestCase
{
    private const DOMAIN_ID = 12345;

    public function getMailtrapClientClassName(): string
    {
        return MailtrapSendingClient::class;
    }

    public function getLayerInterfaceClassName(): string
    {
        return SendingInterface::class;
    }

    public static function mapInstancesProvider(): iterable
    {
        foreach (MailtrapSendingClient::API_MAPPING as $key => $item) {
            yield match ($key) {
                'suppressions', 'domains', 'stats', 'emailLogs', 'webhooks' => [$item, [self::FAKE_ACCOUNT_ID]],
                'companyInfo' => [$item, [self::DOMAIN_ID]],
                default => [$item],
            };
        }
    }

    public function testValidInitTransactionSendingEmails(): void
    {
        $this->assertInstanceOf(
            TransactionSendingEmails::class,
            MailtrapClient::initSendingEmails(apiKey: self::DEFAULT_API_KEY)
        );
    }

    public function testInitTransactionSendingEmailsHostByRegion(): void
    {
        $this->assertSame(
            AbstractApi::SENDMAIL_TRANSACTIONAL_HOST,
            $this->resolveHost(MailtrapClient::initSendingEmails(apiKey: self::DEFAULT_API_KEY))
        );
        $this->assertSame(
            AbstractApi::SENDMAIL_TRANSACTIONAL_HOST_EU,
            $this->resolveHost(MailtrapClient::initSendingEmails(apiKey: self::DEFAULT_API_KEY, region: RegionAwareConfigInterface::REGION_EU))
        );
    }

    public function testInitSendingEmailsWithUnsupportedRegion(): void
    {
        $this->expectExceptionObject(new UnsupportedRegionException('"region" must be one of "global", "eu"; "us" given'));

        MailtrapClient::initSendingEmails(apiKey: self::DEFAULT_API_KEY, region: 'us');
    }
}
