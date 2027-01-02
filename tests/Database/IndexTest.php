<?php

namespace Redaxo\Core\Tests\Database;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Database\Index;
use Redaxo\Core\Exception\InvalidArgumentException;

/** @internal */
final class IndexTest extends TestCase
{
    public function testOptionsAreNormalized(): void
    {
        $index = new Index('i_embedding', ['embedding'], Index::VECTOR, ['m' => 8, 'Distance' => 'Cosine']);

        self::assertSame(['DISTANCE' => 'cosine', 'M' => '8'], $index->options);
    }

    public function testWithNameKeepsOptions(): void
    {
        $index = new Index('i_embedding', ['embedding'], Index::VECTOR, ['M' => 8])->withName('i_new');

        self::assertSame('i_new', $index->name);
        self::assertSame(['M' => '8'], $index->options);
    }

    #[DataProvider('provideInvalidOptions')]
    public function testInvalidOptions(string $key, string $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Index('i_embedding', ['embedding'], Index::VECTOR, [$key => $value]);
    }

    /** @return iterable<string, array{string, string}> */
    public static function provideInvalidOptions(): iterable
    {
        yield 'empty key' => ['', 'cosine'];
        yield 'key with space' => ['DIS TANCE', 'cosine'];
        yield 'key with backtick' => ['DIS`TANCE', 'cosine'];
        yield 'empty value' => ['DISTANCE', ''];
        yield 'value with space' => ['DISTANCE', 'co sine'];
        yield 'value with trailing newline' => ['DISTANCE', "cosine\n"];
        yield 'value with quote' => ['DISTANCE', "'cosine'"];
    }

    public function testOptionsRequireVectorIndex(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Index('i_title', ['title'], Index::INDEX, ['M' => 8]);
    }

    #[DataProvider('provideEquals')]
    public function testEquals(bool $expected, Index $index1, Index $index2): void
    {
        self::assertSame($expected, $index1->equals($index2));
        self::assertSame($expected, $index2->equals($index1));
    }

    /** @return iterable<string, array{bool, Index, Index}> */
    public static function provideEquals(): iterable
    {
        yield 'same' => [
            true,
            new Index('i_title', ['title', 'status'], Index::UNIQUE),
            new Index('i_title', ['title', 'status'], Index::UNIQUE),
        ];
        yield 'different type' => [
            false,
            new Index('i_title', ['title']),
            new Index('i_title', ['title'], Index::UNIQUE),
        ];
        yield 'different column order' => [
            false,
            new Index('i_title', ['title', 'status']),
            new Index('i_title', ['status', 'title']),
        ];
        yield 'same options in different spelling and order' => [
            true,
            new Index('i_embedding', ['embedding'], Index::VECTOR, ['M' => 8, 'DISTANCE' => 'cosine']),
            new Index('i_embedding', ['embedding'], Index::VECTOR, ['distance' => 'COSINE', 'm' => '8']),
        ];
        yield 'different options' => [
            false,
            new Index('i_embedding', ['embedding'], Index::VECTOR, ['DISTANCE' => 'cosine']),
            new Index('i_embedding', ['embedding'], Index::VECTOR, ['DISTANCE' => 'euclidean']),
        ];
        yield 'missing options' => [
            false,
            new Index('i_embedding', ['embedding'], Index::VECTOR, ['DISTANCE' => 'cosine']),
            new Index('i_embedding', ['embedding'], Index::VECTOR),
        ];
    }
}
