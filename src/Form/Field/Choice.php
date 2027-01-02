<?php

namespace Redaxo\Core\Form\Field;

use Attribute;
use BackedEnum;
use Closure;
use Override;
use Redaxo\Core\Form\BoundField;
use Redaxo\Core\Form\ChoiceProvider;
use Redaxo\Core\Form\InvalidValueException;
use Redaxo\Core\Form\ValueType;
use Redaxo\Core\Form\Widget\ChoiceList;
use Redaxo\Core\Form\Widget\SelectInput;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\View\Renderable;

use function array_key_exists;
use function array_key_first;
use function array_map;
use function array_values;
use function is_array;
use function is_string;

/**
 * One or (with `multiple`) several of a set of choices, rendered as a select box or (with `expanded`) as radio
 * buttons/checkboxes:
 *
 * | expanded | multiple | widget          |
 * |----------|----------|-----------------|
 * | false    | false    | select          |
 * | false    | true     | multi-select    |
 * | true     | false    | radio buttons   |
 * | true     | true     | checkboxes      |
 *
 * The choices are given as `value => label`, either directly, by a {@see ChoiceProvider} (`new CategoryChoices()`), or
 * by a closure returning them, as attribute arguments have to be constant expressions: a static closure for short code
 * (`choices: static function () { return …; }`; arrow functions are not allowed in constant expressions), a
 * first-class callable to a static method for more logic (`choices: self::choices(...)`). A nested array groups
 * choices, its key being the group label.
 *
 * A single value is cast into the property type, so `int` and backed enum properties work as well. With `multiple`
 * the property is an `array` holding the selected choice keys.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
class Choice extends Field
{
    /**
     * @param array<int|string, string|Translatable|array<int|string, string|Translatable>>|ChoiceProvider|Closure(): iterable<int|string, string|Translatable|array<int|string, string|Translatable>> $choices
     * @param string|Translatable|null $placeholder label of an empty option of a single select; nullable properties get
     *     an empty one by default
     */
    public function __construct(
        string|Renderable $label,
        private readonly array|ChoiceProvider|Closure $choices,
        public readonly bool $multiple = false,
        public readonly bool $expanded = false,
        public readonly string|Translatable|null $placeholder = null,
        string|Renderable|null $note = null,
        bool $required = false,
        ?string $key = null,
    ) {
        parent::__construct($label, $note, $required, $key);
    }

    /** @return array<int|string, string|Translatable|array<int|string, string|Translatable>> */
    public function choices(): array
    {
        if ($this->choices instanceof ChoiceProvider) {
            return $this->choices->choices();
        }

        if (!$this->choices instanceof Closure) {
            return $this->choices;
        }

        $choices = [];
        foreach (($this->choices)() as $value => $label) {
            $choices[$value] = $label;
        }

        return $choices;
    }

    #[Override]
    public function supports(ValueType $type): bool
    {
        return $this->multiple ? $type->isAnyOf('array') : parent::supports($type);
    }

    #[Override]
    public function widget(BoundField $field): SelectInput|ChoiceList
    {
        $selected = $this->multiple ? self::splitList($field->raw) : (is_string($field->raw) ? $field->raw : null);

        if ($this->expanded) {
            return new ChoiceList($field->inputName, $this->choices(), $selected, $field->id, $this->multiple, disabled: $field->disabled);
        }

        return new SelectInput(
            $field->inputName,
            $this->choices(),
            $selected,
            $field->id,
            $this->multiple,
            $this->placeholder ?? ($field->type->nullable ? '' : null),
            $this->required,
            $field->disabled,
        );
    }

    #[Override]
    public function toRaw(mixed $value): string|array
    {
        if (!$this->multiple) {
            return parent::toRaw($value);
        }

        if (!is_array($value)) {
            return [];
        }

        $raw = [];
        foreach (array_keys($value) as $key) {
            $raw[] = self::scalarToRaw($value[$key]);
        }

        return $raw;
    }

    /** @return string|int|float|bool|BackedEnum|list<int|string>|null */
    #[Override]
    public function fromRaw(string|array|null $raw, ValueType $type): string|int|float|bool|BackedEnum|array|null
    {
        if ($this->multiple) {
            $values = [];
            foreach (self::splitList($raw) as $item) {
                // restores the int type of numeric keys, as PHP does for the choices array itself
                $values[] = array_key_first([$item => true]);
            }

            return $values;
        }

        $raw ??= '';
        if (!is_string($raw)) {
            throw new InvalidValueException(new Translatable('form_invalid_value'));
        }

        if ('' === $raw && $type->nullable) {
            return null;
        }

        return self::castChoice($raw, $type);
    }

    #[Override]
    public function validate(mixed $value): void
    {
        $choices = $this->flatChoices();

        foreach ((array) ($this->multiple ? $this->toRaw($value) : self::scalarToRaw($value)) as $item) {
            if (!is_string($item) || !array_key_exists($item, $choices)) {
                throw new InvalidValueException(new Translatable('form_invalid_choice'));
            }
        }
    }

    /** @return string|int|float|bool|BackedEnum|list<int|string>|null */
    #[Override]
    public function decode(mixed $stored, ValueType $type): string|int|float|bool|BackedEnum|array|null
    {
        if (!$this->multiple) {
            return self::castChoice($stored, $type);
        }

        if (!is_array($stored)) {
            throw new InvalidValueException(new Translatable('form_invalid_value'));
        }

        $value = $this->fromRaw(array_map(self::scalarToRaw(...), array_values($stored)), $type);
        $this->validate($value);

        return $value;
    }

    private static function castChoice(mixed $value, ValueType $type): string|int|float|bool|BackedEnum|null
    {
        try {
            return $type->cast($value);
        } catch (InvalidValueException) {
            throw new InvalidValueException(new Translatable('form_invalid_choice'));
        }
    }

    /** @return array<int|string, string|Translatable> */
    private function flatChoices(): array
    {
        $flat = [];
        foreach ($this->choices() as $value => $label) {
            if (is_array($label)) {
                $flat += $label;
            } else {
                $flat[$value] = $label;
            }
        }

        return $flat;
    }
}
