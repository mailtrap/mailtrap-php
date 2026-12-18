<?php

declare(strict_types=1);

namespace Mailtrap\Exception;

use Mailtrap\RegionAwareConfigInterface;

/**
 * Class UnsupportedRegionException
 */
class UnsupportedRegionException extends InvalidArgumentException
{
    public static function createFromRegion(string $region): self
    {
        return new self(sprintf(
            '"region" must be one of "%s"; "%s" given',
            implode('", "', RegionAwareConfigInterface::REGIONS),
            $region
        ));
    }
}
