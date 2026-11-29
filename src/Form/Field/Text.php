<?php

namespace Redaxo\Core\Form\Field;

use Attribute;
use Override;
use Redaxo\Core\Content\Link;
use Redaxo\Core\Form\Action\FieldAction;
use Redaxo\Core\Form\Action\FieldActions;
use Redaxo\Core\Form\BoundField;
use Redaxo\Core\Form\InvalidValueException;
use Redaxo\Core\Form\Reference;
use Redaxo\Core\Form\ValueType;
use Redaxo\Core\Form\Widget\Input;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\Util\Type;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Renderable;

use function is_string;
use function mb_strlen;

/**
 * Single-line text input.
 *
 * `actions` add buttons to the input, e.g. to pick an article or a medium, see {@see FieldAction}. Values with the
 * scheme of an action (`redaxo://5`) are validated by it and reported as references.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
class Text extends Field implements ReferencesItems
{
    public function __construct(
        string|Renderable $label,
        string|Renderable|null $note = null,
        bool $required = false,
        ?string $key = null,
        /** @var int<1, 65535>|null */
        public readonly ?int $maxLength = null,
        /** @var list<FieldAction> */
        public readonly array $actions = [],
    ) {
        parent::__construct($label, $note, $required, $key);
    }

    #[Override]
    public function supports(ValueType $type): bool
    {
        return $type->isAnyOf('string');
    }

    #[Override]
    public function fromRaw(string|array|null $raw, ValueType $type): ?string
    {
        $value = parent::fromRaw($raw, $type);
        $value = null === $value ? null : Type::string($value);

        if (null !== $value && null !== $this->maxLength && mb_strlen($value) > $this->maxLength) {
            throw new InvalidValueException(new Translatable('form_max_length', $this->maxLength));
        }

        if (null !== $value && '' !== $value) {
            FieldActions::validate($this->actions, $value);
        }

        return $value;
    }

    #[Override]
    public function widget(BoundField $field): Input
    {
        $value = Type::string($field->raw);

        return new Input(
            $field->inputName,
            $value,
            $field->id,
            $this->inputType(),
            $this->required,
            $field->disabled,
            new HtmlAttributes(['maxlength' => $this->maxLength]),
            FieldActions::buttons($this->actions, $value, $field->disabled),
            FieldActions::describe($this->actions, $value),
        );
    }

    /** @return list<Reference> */
    #[Override]
    public function references(mixed $value): array
    {
        $reference = is_string($value) ? Link::parse($value)?->reference() : null;

        return null === $reference ? [] : [$reference];
    }

    /** The `type` of the input element. */
    protected function inputType(): string
    {
        return 'text';
    }
}
