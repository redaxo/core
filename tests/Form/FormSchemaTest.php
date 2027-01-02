<?php

namespace Redaxo\Core\Tests\Form;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Form\Field\Email;
use Redaxo\Core\Form\Field\Text;
use Redaxo\Core\Form\Field\Url;
use Redaxo\Core\Form\FormSchema;
use Redaxo\Core\Tests\Form\Fixtures\AllFields;
use Redaxo\Core\Tests\Form\Fixtures\CollectionData;
use Redaxo\Core\Tests\Form\Fixtures\Color;
use Redaxo\Core\Translation\Translatable;

use const PHP_INT_MAX;

/** @internal */
final class FormSchemaTest extends TestCase
{
    public function testAssign(): void
    {
        $data = new AllFields();
        $schema = FormSchema::of(AllFields::class);
        $schema->hydrate($data, ['price' => 9.99]);

        $errors = $schema->assign($data, [
            'count' => 3,
            'date' => '2026-02-28',
            'date_time' => '2026-02-28 10:30:00',
            'tags' => ['a', 'c'],
            'days' => [1, 3],
            'color' => 'blue',
        ]);

        self::assertSame([], $errors);
        self::assertSame(3, $data->count);
        self::assertSame(9.99, $data->price, 'fields not given keep their value');
        self::assertEquals(new DateTimeImmutable('2026-02-28'), $data->date);
        self::assertSame('2026-02-28 10:30:00', $data->dateTime);
        self::assertSame(['a', 'c'], $data->tags);
        self::assertSame([1, 3], $data->days);
        self::assertSame(Color::Blue, $data->color);
    }

    /** @param array<string, mixed> $values */
    #[DataProvider('provideAssignInvalid')]
    public function testAssignInvalid(string $expectedPath, Translatable $expectedError, object $data, array $values): void
    {
        self::assertSame([$expectedPath => $expectedError->translate()], FormSchema::of($data::class)->assign($data, $values));
    }

    /** @return iterable<string, array{string, Translatable, object, array<string, mixed>}> */
    public static function provideAssignInvalid(): iterable
    {
        yield 'unknown key' => ['foo', new Translatable('form_unknown_field'), new AllFields(), ['foo' => 1]];
        yield 'property name instead of the key' => ['dateTime', new Translatable('form_unknown_field'), new AllFields(), ['dateTime' => null]];
        yield 'wrong type' => ['count', new Translatable('form_invalid_value'), new AllFields(), ['count' => 'many']];
        yield 'null for a type not nullable' => ['text', new Translatable('form_invalid_value'), new AllFields(), ['text' => null]];
        yield 'number out of range' => ['count', new Translatable('form_max', '10'), new AllFields(), ['count' => 11]];
        yield 'impossible date' => ['date', new Translatable('form_invalid_value'), new AllFields(), ['date' => '2026-02-31']];
        yield 'invalid choice' => ['color', new Translatable('form_invalid_choice'), new AllFields(), ['color' => 'green']];
        yield 'one of several choices invalid' => ['tags', new Translatable('form_invalid_choice'), new AllFields(), ['tags' => ['a', 'x']]];
        yield 'unknown article' => ['article', new Translatable('form_article_not_found'), new AllFields(), ['article' => PHP_INT_MAX]];
        yield 'unknown media' => ['media', new Translatable('form_media_not_found'), new AllFields(), ['media' => ['missing.jpg']]];

        $contact = new class {
            #[Text('Name', maxLength: 3)]
            public string $name = '';

            #[Email('E-mail')]
            public string $email = '';

            #[Url('Website')]
            public ?string $website = null;
        };
        yield 'text too long' => ['name', new Translatable('form_max_length', 3), clone $contact, ['name' => 'abcd']];
        yield 'invalid email' => ['email', new Translatable('form_invalid_email'), clone $contact, ['email' => 'info@example']];
        yield 'invalid url' => ['website', new Translatable('form_invalid_url', 'http, https'), clone $contact, ['website' => 'javascript://foo']];

        yield 'too few items' => ['items', new Translatable('form_collection_min', 2), new CollectionData(), ['items' => [['title' => 'A']]]];
        yield 'no list' => ['items', new Translatable('form_invalid_value'), new CollectionData(), ['items' => ['title' => 'A']]];
        yield 'item that is no array' => ['items.1', new Translatable('form_invalid_value'), new CollectionData(), ['items' => [['title' => 'A'], 'B']]];
        yield 'required field of an item missing' => ['items.1.title', new Translatable('form_required'), new CollectionData(), ['items' => [['title' => 'A'], []]]];
        yield 'invalid value of an item' => ['items.0.item_count', new Translatable('form_invalid_value'), new CollectionData(), ['items' => [['title' => 'A', 'item_count' => 'many'], ['title' => 'B']]]];
        yield 'unknown key of a nested item' => ['items.0.tags.0.foo', new Translatable('form_unknown_field'), new CollectionData(), ['items' => [['title' => 'A', 'tags' => [['foo' => 1]]], ['title' => 'B']]]];
    }

    public function testAssignChecksTheOtherFieldsToo(): void
    {
        $data = new AllFields();
        $data->count = 99;

        self::assertSame(['count'], array_keys(FormSchema::of(AllFields::class)->assign($data, ['text' => 'New'])));
    }
}
