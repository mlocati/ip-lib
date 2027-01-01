<?php

namespace IPLib\Test\Ranges;

use IPLib\Factory;
use IPLib\ParseStringFlag;
use IPLib\Range\Pattern;
use IPLib\Test\TestCase;

class PatternTest extends TestCase
{
    /**
     * @return array{string|mixed}[]
     */
    public function invalidProvider()
    {
        return array(
            array(null),
            array(false),
            array(''),
            array(array()),
            array('*'),
            array('0.0.0.0'),
            array('127.0.0.1'),
            array('10.20.30.40'),
            array('255.255.255.255'),
            array('255.255.255.**'),
            array('*::*'),
            array("127.0.0.*\n"),
            array("::*\n"),
            array(':*::'),
            // The asterisk is in the zone ID
            array('::1%*'),
            array('::1%:*'),
            array('::1%en0:*'),
            array('::1%en0:*:*'),
            // The asterisk is in place of the port
            array('[::1]:*'),
            array('[::1%en0]:*'),
            // Valid pattern syntax, but invalid address
            array('1.2.3.256.*'),
            array('1:2:3:4:5:6:7:8:*'),
            array('zz::*'),
        );
    }

    /**
     * @dataProvider invalidProvider
     *
     * @param string|mixed $range
     *
     * @return void
     */
    public function testInvalid($range)
    {
        static::assertNull(Pattern::fromString($range), json_encode($range) . " has been recognized as a pattern range, but it shouldn't");
    }

    /**
     * @return array{string, string, string}[]
     */
    public function validProvider()
    {
        return array(
            array('0.0.0.*', '0.0.0.*', '0.0.0.*'),
            array('127.0.0.*', '127.0.0.*', '127.0.0.*'),
            array('127.1.*', '127.1.*.*', '127.1.*.*'),
            array('127.*', '127.*.*.*', '127.*.*.*'),
            array('255.255.255.*', '255.255.255.*', '255.255.255.*'),
            array('0.0.*.*', '0.0.*.*', '0.0.*.*'),
            array('127.0.*.*', '127.0.*.*', '127.0.*.*'),
            array('255.255.*.*', '255.255.*.*', '255.255.*.*'),
            array('0.*.*.*', '0.*.*.*', '0.*.*.*'),
            array('127.*.*.*', '127.*.*.*', '127.*.*.*'),
            array('255.*.*.*', '255.*.*.*', '255.*.*.*'),
            array('*.*.*.*', '*.*.*.*', '*.*.*.*'),
            array('::*', '::*', '0000:0000:0000:0000:0000:0000:0000:*'),
            array('0:0::*', '::*', '0000:0000:0000:0000:0000:0000:0000:*'),
            array('1::*', '1::*', '0001:0000:0000:0000:0000:0000:0000:*'),
            array('FE80::aB:*', 'fe80::ab:*', 'fe80:0000:0000:0000:0000:0000:00ab:*'),
            array('::1:*', '::1:*', '0000:0000:0000:0000:0000:0000:0001:*'),
            array('::*:*', '::*:*', '0000:0000:0000:0000:0000:0000:*:*'),
            array('::ffff:*:*', '::ffff:*:*', '0000:0000:0000:0000:0000:ffff:*:*'),
            array('::ffff:0:*', '::ffff:0:*', '0000:0000:0000:0000:0000:ffff:0000:*'),
            array('::ffff:102:*', '::ffff:102:*', '0000:0000:0000:0000:0000:ffff:0102:*'),
            array('1:0:0:2:0:0:0:*', '1:0:0:2::*', '0001:0000:0000:0002:0000:0000:0000:*'),
            array('*:*:*:*:*:*:*:*', '*:*:*:*:*:*:*:*', '*:*:*:*:*:*:*:*'),
        );
    }

    /**
     * @dataProvider validProvider
     *
     * @param string $range
     * @param string $short
     * @param string $long
     *
     * @return void
     */
    public function testValid($range, $short, $long)
    {
        $ex = Factory::rangeFromString($range);
        static::assertNotNull($ex, "'{$range}' has not been recognized as a range, but it should");
        static::assertInstanceOf('IPLib\Range\Pattern', $ex, "'{$range}' has been recognized as a range, but not a Pattern range");
        static::assertSame($short, $ex->toString(false));
        static::assertSame($long, $ex->toString(true));
        $reparsed = Factory::parseRangeString($short);
        static::assertInstanceOf('IPLib\Range\Pattern', $reparsed, "'{$short}' has not been recognized as a Pattern range, but it should");
        static::assertSame($short, $reparsed->toString(false));
    }

    /**
     * @return array{string, int, string|null}[]
     */
    public function asteriskOutsideAddressProvider()
    {
        return array(
            array('::1%*', ParseStringFlag::MAY_INCLUDE_ZONEID, '::1'),
            array('::1%:*', ParseStringFlag::MAY_INCLUDE_ZONEID, '::1'),
            array('::1%en0:*', ParseStringFlag::MAY_INCLUDE_ZONEID, '::1'),
            array('fe80::1%en0:*:*', ParseStringFlag::MAY_INCLUDE_ZONEID, 'fe80::1'),
            array('::1%en0:*', ParseStringFlag::MAY_INCLUDE_ZONEID | ParseStringFlag::MAY_INCLUDE_PORT, '::1'),
            array('[::1%en0:*]:80', ParseStringFlag::MAY_INCLUDE_ZONEID | ParseStringFlag::MAY_INCLUDE_PORT, '::1'),
            array('::1%en0:*', 0, null),
            array('[::1]:*', ParseStringFlag::MAY_INCLUDE_PORT, null),
            array('[::1%en0]:*', ParseStringFlag::MAY_INCLUDE_ZONEID | ParseStringFlag::MAY_INCLUDE_PORT, null),
        );
    }

    /**
     * @dataProvider asteriskOutsideAddressProvider
     *
     * @param string $range
     * @param int $flags
     * @param string|null $expectedSingle
     *
     * @return void
     */
    public function testAsteriskOutsideAddress($range, $flags, $expectedSingle)
    {
        $parsed = Factory::parseRangeString($range, $flags);
        if ($expectedSingle === null) {
            static::assertNull($parsed, "'{$range}' has been recognized as a range, but it shouldn't");

            return;
        }
        static::assertInstanceOf('IPLib\Range\Single', $parsed, "'{$range}' has not been recognized as a Single range, but it should");
        static::assertSame($expectedSingle, (string) $parsed);
    }
}
