<?php

namespace Redaxo\Core\Tests\View\Component;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Form\Widget\Input;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonSize;
use Redaxo\Core\View\Component\ButtonVariant;
use Redaxo\Core\View\Component\Icon;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\Component\InputGroup;

/** @internal */
final class InputGroupTest extends TestCase
{
    /** @param list<string> $expected classes of the children, in order */
    #[DataProvider('provideParts')]
    public function testParts(array $expected, InputGroup $group): void
    {
        $html = (string) $group->render();

        preg_match_all('/class="(rex-input|rex-input-group-\w+)"/', $html, $parts);

        self::assertSame($expected, $parts[1]);
    }

    /** @return iterable<string, array{list<string>, InputGroup}> */
    public static function provideParts(): iterable
    {
        yield 'icon before the field' => [['rex-input-group-text', 'rex-input'], new InputGroup([
            new Icon(IconName::Search),
            new Input('q'),
        ])];
        yield 'text, field and buttons sharing one actions element' => [['rex-input-group-text', 'rex-input', 'rex-input-group-actions'], new InputGroup([
            'Move to',
            new Input('q'),
            new Button('Move', type: 'submit'),
            new Button('Cancel'),
        ])];
    }

    public function testButtonsLookLikeTheField(): void
    {
        $button = new Button('Search', variant: ButtonVariant::Primary, type: 'submit');
        $html = (string) new InputGroup([new Input('q'), $button])->render();

        self::assertStringContainsString('data-variant="field"', $html);
        self::assertSame(ButtonVariant::Primary, $button->variant, 'the passed button is left unchanged');
    }

    public function testSearch(): void
    {
        $html = (string) new InputGroup([new Input('q', '<b>')], search: true, size: ButtonSize::ExtraSmall)->render();

        self::assertMatchesRegularExpression('/^\s*<search class="rex-input-group" data-size="xs">/', $html);
        self::assertStringContainsString('value="&lt;b&gt;"', $html);
    }

    public function testTextIsEscaped(): void
    {
        $html = (string) new InputGroup(['<b>', new Input('q')])->render();

        self::assertStringContainsString('<span class="rex-input-group-text">&lt;b&gt;</span>', $html);
    }
}
