<?php

declare(strict_types=1);

namespace Mailtrap;

/**
 * The Mailtrap data region of the account a config belongs to. A token from one region is rejected by the other
 * region's hosts.
 *
 * Kept apart from ConfigInterface so that adding the region is not a breaking change for its own implementations.
 * In the next major release getRegion() moves to ConfigInterface, and this interface stays as a deprecated alias,
 * so code that uses its constants keeps working.
 */
interface RegionAwareConfigInterface
{
    public const REGION_GLOBAL = 'global';
    public const REGION_EU = 'eu';

    public const REGIONS = [
        self::REGION_GLOBAL,
        self::REGION_EU,
    ];

    /**
     * @return string one of self::REGIONS
     */
    public function getRegion(): string;
}
