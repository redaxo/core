<?php

use PHPUnit\Framework\TestCase;

/** @internal */
final class rex_extension_test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }

    public function testIsRegistered(): void
    {
        $EP = 'TEST_IS_REGISTERED';

        self::assertFalse(rex_extension::isRegistered($EP), 'isRegistered() returns false for non-registered extension points');

        rex_extension::register($EP, static function () {});

        self::assertTrue(rex_extension::isRegistered($EP), 'isRegistered() returns true for registered extension points');
    }

    public function testRegisterPoint(): void
    {
        $EP = 'TEST_EP';

        $EPParam = null;
        rex_extension::register($EP, static function (rex_extension_point $ep) use (&$EPParam) {
            $EPParam = $ep->getName();
            return $ep->getSubject() . ' test2';
        });

        rex_extension::register($EP, static function () {});

        rex_extension::register($EP, static function (rex_extension_point $ep) {
            return $ep->getSubject() . ' test3';
        });

        $result = rex_extension::registerPoint(new rex_extension_point($EP, 'test'));

        self::assertEquals($EP, $EPParam, '$params["extension_point"] contains the extension point name');
        self::assertSame('test test2 test3', $result, 'registerPoint() returns the returned value of last extension');
    }

    public function testRegisterPointReadOnly(): void
    {
        $EP = 'TEST_EP_READ_ONLY';

        rex_extension::register($EP, static function () {
            return 'test2';
        });

        $subjectActual = null;
        rex_extension::register($EP, static function (rex_extension_point $ep) use (&$subjectActual) {
            $subjectActual = $ep->getSubject();
        });

        $subject = 'test';
        rex_extension::registerPoint(new rex_extension_point($EP, $subject, [], true));

        self::assertEquals($subject, $subjectActual, "read-only extention points don't change subject param");
    }

    public function testRegisterPointWithParams(): void
    {
        $EP = 'TEST_EP_WITH_PARAMS';

        $myparamActual = null;
        rex_extension::register($EP, static function (rex_extension_point $ep) use (&$myparamActual) {
            $myparamActual = $ep->getParam('myparam');
        });

        $myparam = 'myparam';
        rex_extension::registerPoint(new rex_extension_point($EP, null, ['myparam' => $myparam]));

        self::assertEquals($myparam, $myparamActual, 'additional params will be available in extentions');
    }

    public function testRegister(): void
    {
        $EP = 'TEST_EP_LEVELS';

        $callback = static function ($str) {
            return static function (rex_extension_point $ep) use ($str) {
                return $ep->getSubject() . $str . ' ';
            };
        };

        rex_extension::register($EP, $callback('late1'), rex_extension::LATE);
        rex_extension::register($EP, $callback('normal1'));
        rex_extension::register($EP, $callback('early1'), rex_extension::EARLY);
        rex_extension::register($EP, $callback('late2'), rex_extension::LATE);
        rex_extension::register($EP, $callback('normal2'), rex_extension::NORMAL);
        rex_extension::register($EP, $callback('early2'), rex_extension::EARLY);

        $expected = 'early1 early2 normal1 normal2 late1 late2 ';
        $actual = rex_extension::registerPoint(new rex_extension_point($EP, ''));

        self::assertSame($expected, $actual);
    }

    public function testRegisterMultiple(): void
    {
        $EP1 = 'TEST_EP_MULTIPLE_1';
        $EP2 = 'TEST_EP_MULTIPLE_2';

        rex_extension::register([$EP1, $EP2], static function () {
            return 'foo';
        });

        /** @var string|null $subject */
        $subject = null;

        self::assertSame('foo', rex_extension::registerPoint(new rex_extension_point($EP1, $subject)));
        self::assertSame('foo', rex_extension::registerPoint(new rex_extension_point($EP2, $subject)));
    }
}
