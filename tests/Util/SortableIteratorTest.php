<?php

namespace Redaxo\Core\Tests\Util;

use ArrayIterator;
use Override;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Util\SortableIterator;

/** @internal */
final class SortableIteratorTest extends TestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
    }

    #[Override]
    protected function tearDown(): void
    {
        parent::tearDown();
    }

    public function testValuesMode(): void
    {
        $array = [2, 'a10', 'a2', 1, "a\xcc\x884", 'ä3', 'b'];
        $iterator = new SortableIterator(new ArrayIterator($array));
        self::assertSame(
            [3 => 1, 0 => 2, 2 => 'a2', 5 => 'ä3', 4 => "a\xcc\x884", 1 => 'a10', 6 => 'b'],
            iterator_to_array($iterator),
            'On default the iterator sorts by value',
        );
    }

    public function testKeysMode(): void
    {
        $array = [2 => 0, 'a' => 1, 1 => 2, 'b' => 3];
        $iterator = new SortableIterator(new ArrayIterator($array), SortableIterator::KEYS);
        self::assertSame([1 => 2, 2 => 0, 'a' => 1, 'b' => 3], iterator_to_array($iterator), 'In KEYS mode the iterator sorts by keys');
    }

    public function testCallbackMode(): void
    {
        $array = [2, 'a', 1, 'b'];
        $callback = static function (string $a, string $b) {
            return strcmp($b, $a);
        };
        $iterator = new SortableIterator(new ArrayIterator($array), $callback);
        self::assertSame([3 => 'b', 1 => 'a', 0 => 2, 2 => 1], iterator_to_array($iterator), 'If the secound parameter is a callback, the iterator sorts by using the function');
    }
}
