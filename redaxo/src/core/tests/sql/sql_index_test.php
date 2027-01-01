<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** @internal */
final class rex_sql_index_test extends TestCase
{
    public function testOptionsAreNormalized(): void
    {
        $index = new rex_sql_index('i_embedding', ['embedding'], rex_sql_index::VECTOR, ['m' => 8, 'Distance' => 'Cosine']);

        self::assertSame(['DISTANCE' => 'cosine', 'M' => '8'], $index->getOptions());

        $index->setOptions(['DISTANCE' => 'euclidean']);

        self::assertSame(['DISTANCE' => 'euclidean'], $index->getOptions());
        self::assertTrue($index->isModified());
    }

    #[DataProvider('provideInvalidOptions')]
    public function testInvalidOptions(string $key, string $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        new rex_sql_index('i_embedding', ['embedding'], rex_sql_index::VECTOR, [$key => $value]);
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

        new rex_sql_index('i_title', ['title'], rex_sql_index::INDEX, ['M' => 8]);
    }

    public function testSetOptionsRequiresVectorIndex(): void
    {
        $index = new rex_sql_index('i_title', ['title']);

        $this->expectException(InvalidArgumentException::class);

        $index->setOptions(['M' => 8]);
    }

    public function testSetTypeWithUnsupportedOptions(): void
    {
        $index = new rex_sql_index('i_embedding', ['embedding'], rex_sql_index::VECTOR, ['M' => 8]);

        $this->expectException(InvalidArgumentException::class);

        $index->setType(rex_sql_index::INDEX);
    }

    #[DataProvider('provideEquals')]
    public function testEquals(bool $expected, rex_sql_index $index1, rex_sql_index $index2): void
    {
        self::assertSame($expected, $index1->equals($index2));
        self::assertSame($expected, $index2->equals($index1));
    }

    /** @return iterable<string, array{bool, rex_sql_index, rex_sql_index}> */
    public static function provideEquals(): iterable
    {
        yield 'same' => [
            true,
            new rex_sql_index('i_title', ['title', 'status'], rex_sql_index::UNIQUE),
            new rex_sql_index('i_title', ['title', 'status'], rex_sql_index::UNIQUE),
        ];
        yield 'different type' => [
            false,
            new rex_sql_index('i_title', ['title']),
            new rex_sql_index('i_title', ['title'], rex_sql_index::UNIQUE),
        ];
        yield 'different column order' => [
            false,
            new rex_sql_index('i_title', ['title', 'status']),
            new rex_sql_index('i_title', ['status', 'title']),
        ];
        yield 'same options in different spelling and order' => [
            true,
            new rex_sql_index('i_embedding', ['embedding'], rex_sql_index::VECTOR, ['M' => 8, 'DISTANCE' => 'cosine']),
            new rex_sql_index('i_embedding', ['embedding'], rex_sql_index::VECTOR, ['distance' => 'COSINE', 'm' => '8']),
        ];
        yield 'different options' => [
            false,
            new rex_sql_index('i_embedding', ['embedding'], rex_sql_index::VECTOR, ['DISTANCE' => 'cosine']),
            new rex_sql_index('i_embedding', ['embedding'], rex_sql_index::VECTOR, ['DISTANCE' => 'euclidean']),
        ];
        yield 'missing options' => [
            false,
            new rex_sql_index('i_embedding', ['embedding'], rex_sql_index::VECTOR, ['DISTANCE' => 'cosine']),
            new rex_sql_index('i_embedding', ['embedding'], rex_sql_index::VECTOR),
        ];
    }
}
