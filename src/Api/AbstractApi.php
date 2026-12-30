<?php

declare(strict_types=1);

namespace Mailtrap\Api;

use Mailtrap\ConfigInterface;
use Mailtrap\Exception\HttpClientException;
use Mailtrap\Exception\HttpException;
use Mailtrap\Exception\HttpServerException;
use Mailtrap\Exception\InvalidArgumentException;
use Mailtrap\Exception\LogicException;
use Mailtrap\Exception\UnsupportedRegionException;
use Mailtrap\Helper\ResponseHelper;
use Mailtrap\RegionAwareConfigInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Class AbstractApi
 */
abstract class AbstractApi
{
    public const DEFAULT_HOST = 'mailtrap.io';
    public const SENDMAIL_TRANSACTIONAL_HOST = 'send.api.mailtrap.io';
    public const SENDMAIL_SANDBOX_HOST = 'sandbox.api.mailtrap.io';
    public const SENDMAIL_BULK_HOST = 'bulk.api.mailtrap.io';

    // EU data region (RegionAwareConfigInterface::REGION_EU)
    public const DEFAULT_HOST_EU = 'eu.mailtrap.io';
    public const SENDMAIL_TRANSACTIONAL_HOST_EU = 'send.api.eu.mailtrap.io';
    public const SENDMAIL_SANDBOX_HOST_EU = 'sandbox.api.eu.mailtrap.io';
    public const SENDMAIL_BULK_HOST_EU = 'bulk.api.eu.mailtrap.io';

    /**
     * The host of each data region, used when the config sets no host. An API layer with its own hosts
     * (e.g. sending) overrides it with a host for every RegionAwareConfigInterface::REGIONS value.
     *
     * @internal
     */
    protected const REGION_HOSTS = [
        RegionAwareConfigInterface::REGION_GLOBAL => self::DEFAULT_HOST,
        RegionAwareConfigInterface::REGION_EU => self::DEFAULT_HOST_EU,
    ];

    protected ConfigInterface $config;
    protected ClientInterface $httpClient;

    public function __construct(ConfigInterface $config)
    {
        $this->config = $config;
        $this->httpClient = $this->config->getHttpClientBuilder()->getHttpClient();
    }

    protected function httpGet(string $path, array $parameters = [], array $requestHeaders = []): ResponseInterface
    {
        if (count($parameters) > 0) {
            $path .= '?' . $this->normalizeArrayParams($parameters);
        }

        return $this->httpClient->get($this->addDefaultScheme($path), $requestHeaders);
    }

    protected function httpPost(string $path, array $requestHeaders = [], ?array $body = null): ResponseInterface
    {
        return $this->httpClient->post(
            $this->addDefaultScheme($path),
            $requestHeaders,
            !empty($body) ? $this->jsonEncode($body) : null
        );
    }

    protected function httpPut(string $path, array $requestHeaders = [], ?array $body = null): ResponseInterface
    {
        return $this->httpClient->put(
            $this->addDefaultScheme($path),
            $requestHeaders,
            !empty($body) ? $this->jsonEncode($body) : null
        );
    }

    protected function httpPatch(string $path, array $requestHeaders = [], ?array $body = null): ResponseInterface
    {
        return $this->httpClient->patch(
            $this->addDefaultScheme($path),
            $requestHeaders,
            !empty($body) ? $this->jsonEncode($body) : null
        );
    }

    protected function httpDelete(string $path, array $requestHeaders = [], ?array $body = null): ResponseInterface
    {
        return $this->httpClient->delete(
            $this->addDefaultScheme($path),
            $requestHeaders,
            !empty($body) ? $this->jsonEncode($body) : null
        );
    }

    /**
     * The host set on the config, otherwise this layer's host for the config's data region.
     */
    protected function getHost(): string
    {
        return $this->config->getHost() ?: $this->getRegionHost($this->resolveRegion());
    }

    protected function handleResponse(ResponseInterface $response): ResponseInterface
    {
        if (!$this->config->isResponseThrowOnError()) {
            return $response;
        }

        return $this->checkResponseStatus($response);
    }

    /**
     * Walks a paginated list and yields its items one by one. $fetchPage gets null for the first
     * page and then each `pagination.next_token`, until the token is null. A page is only fetched
     * when the loop reaches it. A failed page throws even with throw-on-error turned off, so the
     * loop can't end early without notice.
     *
     * @param callable(int|string|null): ResponseInterface $fetchPage
     *
     * @return \Generator<int, array>
     */
    protected function iteratePages(callable $fetchPage): \Generator
    {
        $token = null;

        do {
            $page = ResponseHelper::toArray($this->checkResponseStatus($fetchPage($token)));

            foreach ($page['data'] as $item) {
                yield $item;
            }

            $token = $page['pagination']['next_token'] ?? null;
        } while ($token !== null);
    }

    private function checkResponseStatus(ResponseInterface $response): ResponseInterface
    {
        $statusCode = $response->getStatusCode();
        switch (true) {
            case $statusCode >= 200 && $statusCode < 300:
                // Everything fine
                break;
            case $statusCode >= 400 && $statusCode < 500:
                throw HttpClientException::createFromResponse($response);
            case $statusCode >= 500:
                throw HttpServerException::createFromResponse($response);
            default:
                throw new HttpException(
                    sprintf('An unexpected error occurred. HTTP response code ("%d") received.', $statusCode),
                    $statusCode
                );

        }

        return $response;
    }

    /**
     * The config's data region. A config without a region (a custom ConfigInterface implementation) stays global.
     *
     * @throws UnsupportedRegionException when a custom RegionAwareConfigInterface returns an unknown region
     */
    private function resolveRegion(): string
    {
        if (!$this->config instanceof RegionAwareConfigInterface) {
            return RegionAwareConfigInterface::REGION_GLOBAL;
        }

        $region = $this->config->getRegion();
        if (!in_array($region, RegionAwareConfigInterface::REGIONS, true)) {
            throw UnsupportedRegionException::createFromRegion($region);
        }

        return $region;
    }

    /**
     * This layer's host for a supported region.
     *
     * @throws LogicException when the layer's REGION_HOSTS misses the region (a bug in the SDK, not bad input)
     */
    private function getRegionHost(string $region): string
    {
        if (!array_key_exists($region, static::REGION_HOSTS)) {
            throw new LogicException(sprintf('%s::REGION_HOSTS has no host for the "%s" region', static::class, $region));
        }

        return static::REGION_HOSTS[$region];
    }

    /**
     * @param mixed    $value
     * @param int|null $flags
     * @param int      $maxDepth
     *
     * @return string
     */
    private function jsonEncode(mixed $value, ?int $flags = null, int $maxDepth = 512): string
    {
        $flags ??= \JSON_HEX_TAG | \JSON_HEX_APOS | \JSON_HEX_AMP | \JSON_HEX_QUOT | \JSON_PRESERVE_ZERO_FRACTION;

        try {
            $value = json_encode($value, $flags | \JSON_THROW_ON_ERROR, $maxDepth);
        } catch (\JsonException $e) {
            throw new InvalidArgumentException('Invalid value for "json" option: ' . $e->getMessage());
        }

        return $value;
    }

    private function addDefaultScheme(string $path): string
    {
        return empty(parse_url($path, PHP_URL_SCHEME)) ? 'https://' . $path : $path;
    }

    /**
     * Mailtrap API doesn't support array numeric values in GET params like that - inbox_ids[0]=1001&inbox_ids[1]=2002
     * that's why we need to do some normalization to use without numbers inbox_ids[]=1001&inbox_ids[]=2002
     *
     * @param array $parameters
     *
     * @return string
     */
    private function normalizeArrayParams(array $parameters): string
    {
        // The lookahead limits the replacement to parameter names, values can contain bracketed numbers too
        return preg_replace('/%5B\d+%5D(?=[^=&]*=)/imU', '%5B%5D', http_build_query($parameters, '', '&'));
    }
}
