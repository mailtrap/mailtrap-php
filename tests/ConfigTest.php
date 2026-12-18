<?php

declare(strict_types=1);

namespace Mailtrap\Tests;

use Mailtrap\Config;
use Mailtrap\Exception\UnsupportedRegionException;
use Mailtrap\RegionAwareConfigInterface;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @covers Config
 *
 * Class ConfigTest
 */
class ConfigTest extends MailtrapTestCase
{
    public function testRegionDefaultsToGlobal(): void
    {
        $this->assertSame(RegionAwareConfigInterface::REGION_GLOBAL, (new Config(self::DEFAULT_API_KEY))->getRegion());
    }

    public function testSetRegionEu(): void
    {
        $config = new Config(self::DEFAULT_API_KEY);

        $this->assertSame($config, $config->setRegion(RegionAwareConfigInterface::REGION_EU));
        $this->assertSame('eu', $config->getRegion());
    }

    /**
     * @dataProvider unsupportedRegionProvider
     */
    #[DataProvider('unsupportedRegionProvider')]
    public function testSetUnsupportedRegion(string $region): void
    {
        $this->expectExceptionObject(new UnsupportedRegionException(
            sprintf('"region" must be one of "global", "eu"; "%s" given', $region)
        ));

        (new Config(self::DEFAULT_API_KEY))->setRegion($region);
    }

    public static function unsupportedRegionProvider(): iterable
    {
        yield 'upper case' => ['EU'];
        yield 'padded' => [' eu'];
        yield 'us' => ['us'];
        yield 'empty' => [''];
    }
}
