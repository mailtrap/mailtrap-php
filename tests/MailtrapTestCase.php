<?php

declare(strict_types=1);

namespace Mailtrap\Tests;

use Closure;
use FilesystemIterator;
use Mailtrap\Api\AbstractApi;
use Mailtrap\ConfigInterface;
use Mailtrap\HttpClient\HttpClientBuilderInterface;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;

/**
 * Class MailtrapTestCase
 */
abstract class MailtrapTestCase extends TestCase
{
    public const DEFAULT_API_KEY = 'some_api_key';
    public const FAKE_ACCOUNT_ID = 10001;
    public const FAKE_ORGANIZATION_ID = 7777;
    public const FAKE_ACCOUNT_ACCESS_ID = 1000001;
    public const FAKE_PROJECT_ID = 2436;
    public const FAKE_SANDBOX_ID = 4015;
    public const FAKE_INBOX_ID = 4015;
    public const FAKE_MESSAGE_ID = 457;
    public const FAKE_MESSAGE_ATTACHMENT_ID = 67;

    protected function getHttpClientMock(): ClientInterface
    {
        $client = $this->getMockBuilder(ClientInterface::class)
            ->onlyMethods(['sendRequest'])
            ->getMock();

        $client
            ->expects($this->any())
            ->method('sendRequest');

        return $client;
    }

    protected function getConfigMock(): ConfigInterface
    {
        $config = $this->getMockBuilder(ConfigInterface::class)
            ->onlyMethods(['getHttpClientBuilder', 'getApiToken', 'getHost', 'isResponseThrowOnError'])
            ->getMock();

        $config
            ->method('getHttpClientBuilder')
            ->willReturn($this->getHttpClientBuilderMock());

        $config
            ->method('getApiToken')
            ->willReturn(self::DEFAULT_API_KEY);

        $config
            ->method('isResponseThrowOnError')
            ->willReturn(true);

        return $config;
    }

    protected function getHttpClientBuilderMock(): HttpClientBuilderInterface
    {
        $builder = $this->getMockBuilder(HttpClientBuilderInterface::class)
            ->onlyMethods(['getHttpClient'])
            ->disableOriginalConstructor()
            ->getMock();

        $builder
            ->method('getHttpClient')
            ->willReturn($this->getHttpClientMock());

        return $builder;
    }

    /**
     * The host an API layer object sends its requests to (its protected getHost()).
     */
    protected function resolveHost(object $api): string
    {
        return Closure::bind(function (): string {
            return $this->getHost();
        }, $api, get_class($api))();
    }

    /**
     * Every concrete API layer class under src/Api, found by scanning the directory, so a new layer is covered
     * by the tests that use this list without being added to it by hand.
     *
     * @return list<class-string<AbstractApi>>
     */
    protected static function apiLayerClasses(): array
    {
        $srcDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src';
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($srcDir . DIRECTORY_SEPARATOR . 'Api', FilesystemIterator::SKIP_DOTS)
        );

        $classes = [];
        foreach ($files as $file) {
            if ('php' !== $file->getExtension()) {
                continue;
            }

            $relativePath = substr($file->getPathname(), strlen($srcDir) + 1, -strlen('.php'));
            $class = 'Mailtrap\\' . str_replace(DIRECTORY_SEPARATOR, '\\', $relativePath);
            if (class_exists($class) && is_subclass_of($class, AbstractApi::class) && !(new ReflectionClass($class))->isAbstract()) {
                $classes[] = $class;
            }
        }
        sort($classes);

        return $classes;
    }
}
