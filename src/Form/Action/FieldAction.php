<?php

namespace Redaxo\Core\Form\Action;

use Redaxo\Core\Form\Field\Url;
use Redaxo\Core\Form\InvalidValueException;
use Redaxo\Core\Form\Widget\ActionButton;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\View\Renderable;

/**
 * A button next to an input field, e.g. to pick a value in an overlay (`#[Url('Link', actions: [new PickArticle()])]`).
 *
 * The button calls the JS action of the same name, registered in `rex.widgetActions.field`. It is called with the
 * widget element, the {@see self::options()} and gets the input via `[data-rex-widget-value]`:
 *
 * ```js
 * rex.widgetActions.field['my-action'] = (widget, options) => {
 *     rex.setWidgetValue(widget, 'value', 'label shown below the field');
 * };
 * ```
 *
 * ```php
 * new FieldAction('my-action', new Translatable('my_action_label'), 'fa-solid fa-star', ['foo' => 'bar'])
 * ```
 *
 * Subclasses may adapt the options to the current value, check permissions, describe or validate values.
 */
class FieldAction
{
    /** @param array<string, mixed> $options passed to the JS action */
    public function __construct(
        /** Name of the JS action. */
        public readonly string $action,
        public readonly string|Translatable $label,
        /** Icon classes, e.g. `rex-icon-open-linkmap` or `fa-solid fa-star`. */
        public readonly string $icon,
        public readonly array $options = [],
    ) {}

    /**
     * Schemes of the values the action sets, e.g. `redaxo`; a {@see Url} accepts them in
     * addition to its own.
     *
     * @return list<lowercase-string>
     */
    public function schemes(): array
    {
        return [];
    }

    /**
     * Label of the action in the type switch of a {@see Url} with `toggle`, e.g.
     * "Article"; only actions with {@see self::schemes()} get one.
     */
    public function modeLabel(): string|Translatable|null
    {
        return null;
    }

    /** Whether the current user may use the action; the button is disabled otherwise. */
    public function isAllowed(): bool
    {
        return true;
    }

    /**
     * Options passed to the JS action, depending on the current raw value.
     *
     * @return array<string, mixed>
     */
    public function options(string $value): array
    {
        return $this->options;
    }

    /** Text shown below the field for a value of this action, e.g. the name of the picked article. */
    public function describe(string $value): string|Renderable|null
    {
        return null;
    }

    /**
     * Checks a submitted value having one of the {@see self::schemes()}.
     *
     * @throws InvalidValueException
     */
    public function validate(string $value): void {}

    /** @internal */
    public function button(string $value, bool $disabled = false): ActionButton
    {
        return new ActionButton(
            $this->action,
            Translatable::text($this->label),
            $this->icon,
            $this->options($value),
            $disabled || !$this->isAllowed(),
            $this->schemes()[0] ?? null,
        );
    }
}
