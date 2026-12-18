<?php

declare(strict_types=1);

namespace Mailtrap;

/**
 * The Mailtrap data region of the account a config belongs to. A token from one region is rejected by the other
 * region's hosts.
 *
 * Kept apart from ConfigInterface so that adding the region is not a breaking change for its own implementations.
 * In the next major release ConfigInterface is to extend this interface, so getRegion() becomes required for every
 * config, and code that uses these constants keeps working.
 *
 * A custom config that implements only ConfigInterface (a wrapper around Config, for example) stays in the global
 * region: implement this interface too to use the EU region.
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
