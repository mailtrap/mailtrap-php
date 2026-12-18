<?php

declare(strict_types=1);

namespace Mailtrap\Tests\Api;

use Mailtrap\Api\AbstractApi;
use Mailtrap\Api\BulkSending\Emails as BulkSendingEmails;
use Mailtrap\Api\General\Account;
use Mailtrap\Api\Sandbox\Emails as SandboxEmails;
use Mailtrap\Api\Sandbox\Project;
use Mailtrap\Api\Sending\Emails as SendingEmails;
use Mailtrap\Config;
use Mailtrap\ConfigInterface;
use Mailtrap\Exception\LogicException;
use Mailtrap\Exception\UnsupportedRegionException;
use Mailtrap\HttpClient\HttpClientBuilderInterface;
use Mailtrap\RegionAwareConfigInterface;
use Mailtrap\Tests\MailtrapTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClassConstant;

/**
 * @covers AbstractApi
 *
 * Class RegionHostTest
 */
class RegionHostTest extends MailtrapTestCase
{
    private const EXPLICIT_HOST = 'proxy.local';

    /**
     * @dataProvider hostProvider
     */
    #[DataProvider('hostProvider')]
    public function testHostResolution(
        string $apiClass,
        array $arguments,
        ?string $host,
        ?string $region,
        string $expectedHost
    ): void {
        $config = (new Config(self::DEFAULT_API_KEY))
            ->setHttpClientBuilder($this->getHttpClientBuilderMock())
            ->setHost($host);
        if (null !== $region) {
            $config->setRegion($region);
        }

        $this->assertSame($expectedHost, $this->resolveHost(new $apiClass($config, ...$arguments)));
    }

    public static function hostProvider(): iterable
    {
        // General API, and every other layer class that keeps AbstractApi::REGION_HOSTS
        yield 'general: nothing set' => [Account::class, [], null, null, AbstractApi::DEFAULT_HOST];
        yield 'general: global region' => [Account::class, [], null, RegionAwareConfigInterface::REGION_GLOBAL, AbstractApi::DEFAULT_HOST];
        yield 'general: EU region' => [Account::class, [], null, RegionAwareConfigInterface::REGION_EU, AbstractApi::DEFAULT_HOST_EU];
        yield 'general: explicit host' => [Account::class, [], self::EXPLICIT_HOST, null, self::EXPLICIT_HOST];
        yield 'general: explicit host wins over EU region' => [Account::class, [], self::EXPLICIT_HOST, RegionAwareConfigInterface::REGION_EU, self::EXPLICIT_HOST];

        // Sandbox management lives on the general host, not on the sandbox sending host
        yield 'sandbox management: nothing set' => [Project::class, [self::FAKE_ACCOUNT_ID], null, null, AbstractApi::DEFAULT_HOST];
        yield 'sandbox management: EU region' => [Project::class, [self::FAKE_ACCOUNT_ID], null, RegionAwareConfigInterface::REGION_EU, AbstractApi::DEFAULT_HOST_EU];

        yield 'transactional: nothing set' => [SendingEmails::class, [], null, null, AbstractApi::SENDMAIL_TRANSACTIONAL_HOST];
        yield 'transactional: EU region' => [SendingEmails::class, [], null, RegionAwareConfigInterface::REGION_EU, AbstractApi::SENDMAIL_TRANSACTIONAL_HOST_EU];
        yield 'transactional: explicit host' => [SendingEmails::class, [], self::EXPLICIT_HOST, null, self::EXPLICIT_HOST];
        yield 'transactional: explicit host wins over EU region' => [SendingEmails::class, [], self::EXPLICIT_HOST, RegionAwareConfigInterface::REGION_EU, self::EXPLICIT_HOST];

        yield 'bulk: nothing set' => [BulkSendingEmails::class, [], null, null, AbstractApi::SENDMAIL_BULK_HOST];
        yield 'bulk: EU region' => [BulkSendingEmails::class, [], null, RegionAwareConfigInterface::REGION_EU, AbstractApi::SENDMAIL_BULK_HOST_EU];
        yield 'bulk: explicit host wins over EU region' => [BulkSendingEmails::class, [], self::EXPLICIT_HOST, RegionAwareConfigInterface::REGION_EU, self::EXPLICIT_HOST];

        yield 'sandbox sending: nothing set' => [SandboxEmails::class, [self::FAKE_SANDBOX_ID], null, null, AbstractApi::SENDMAIL_SANDBOX_HOST];
        yield 'sandbox sending: EU region' => [SandboxEmails::class, [self::FAKE_SANDBOX_ID], null, RegionAwareConfigInterface::REGION_EU, AbstractApi::SENDMAIL_SANDBOX_HOST_EU];
        yield 'sandbox sending: explicit host wins over EU region' => [SandboxEmails::class, [self::FAKE_SANDBOX_ID], self::EXPLICIT_HOST, RegionAwareConfigInterface::REGION_EU, self::EXPLICIT_HOST];
    }

    /**
     * @dataProvider regionHostsMapProvider
     */
    #[DataProvider('regionHostsMapProvider')]
    public function testRegionHostsMapCoversEveryRegion(string $apiClass): void
    {
        $regionHosts = (new ReflectionClassConstant($apiClass, 'REGION_HOSTS'))->getValue();

        $this->assertEqualsCanonicalizing(RegionAwareConfigInterface::REGIONS, array_keys($regionHosts));
    }

    public static function regionHostsMapProvider(): iterable
    {
        // Every API layer, with the map it actually uses: its own REGION_HOSTS or the inherited one
        foreach (self::apiLayerClasses() as $apiClass) {
            yield $apiClass => [$apiClass];
        }
    }

    public function testEuHostsMatchTheEuApiReference(): void
    {
        // The EU servers of the Mailtrap API reference (mailtrap-openapi specs-eu), written out so a typo shows up
        $this->assertSame('eu.mailtrap.io', AbstractApi::DEFAULT_HOST_EU);
        $this->assertSame('send.api.eu.mailtrap.io', AbstractApi::SENDMAIL_TRANSACTIONAL_HOST_EU);
        $this->assertSame('bulk.api.eu.mailtrap.io', AbstractApi::SENDMAIL_BULK_HOST_EU);
        $this->assertSame('sandbox.api.eu.mailtrap.io', AbstractApi::SENDMAIL_SANDBOX_HOST_EU);
    }

    public function testLayerWithoutHostForTheRegionIsRejected(): void
    {
        // A layer map that misses a region is a bug in the SDK: a clear LogicException, not an undefined key and a TypeError
        $config = (new Config(self::DEFAULT_API_KEY))
            ->setHttpClientBuilder($this->getHttpClientBuilderMock())
            ->setRegion(RegionAwareConfigInterface::REGION_EU);
        $api = new class ($config) extends SendingEmails {
            protected const REGION_HOSTS = [
                RegionAwareConfigInterface::REGION_GLOBAL => AbstractApi::SENDMAIL_TRANSACTIONAL_HOST,
            ];
        };

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('::REGION_HOSTS has no host for the "eu" region');

        $this->resolveHost($api);
    }

    public function testUnsupportedRegionOfCustomConfigIsRejected(): void
    {
        // A custom config must not send an EU account's mail to the global region by returning an unexpected value
        $config = new class ($this->getHttpClientBuilderMock()) implements ConfigInterface, RegionAwareConfigInterface {
            public function __construct(private HttpClientBuilderInterface $httpClientBuilder)
            {
            }

            public function getApiToken(): string
            {
                return 'some_api_key';
            }

            public function getHost(): ?string
            {
                return null;
            }

            public function getHttpClientBuilder(): HttpClientBuilderInterface
            {
                return $this->httpClientBuilder;
            }

            public function isResponseThrowOnError(): bool
            {
                return true;
            }

            public function getRegion(): string
            {
                return 'EU';
            }
        };

        $this->expectExceptionObject(new UnsupportedRegionException('"region" must be one of "global", "eu"; "EU" given'));

        $this->resolveHost(new SendingEmails($config));
    }

    public function testConfigTestDoubleStaysGlobal(): void
    {
        // A user's test double of the concrete Config keeps working as before the region existed
        $config = $this->createMock(Config::class);
        $config->method('getHttpClientBuilder')->willReturn($this->getHttpClientBuilderMock());

        $this->assertSame(AbstractApi::DEFAULT_HOST, $this->resolveHost(new Account($config)));
        $this->assertSame(AbstractApi::SENDMAIL_TRANSACTIONAL_HOST, $this->resolveHost(new SendingEmails($config)));
    }

    public function testConfigWithoutRegionStaysGlobal(): void
    {
        // getConfigMock() implements ConfigInterface only, as a custom config of a library user would
        $config = $this->getConfigMock();

        $this->assertSame(AbstractApi::DEFAULT_HOST, $this->resolveHost(new Account($config)));
        $this->assertSame(AbstractApi::SENDMAIL_TRANSACTIONAL_HOST, $this->resolveHost(new SendingEmails($config)));
    }
}
