<?php

namespace Redaxo\Core\Form\Field;

use Attribute;
use Override;
use Redaxo\Core\Form\BoundField;
use Redaxo\Core\Form\InvalidValueException;
use Redaxo\Core\Form\ValueType;
use Redaxo\Core\Form\Widget\Input;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\Util\Type;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Renderable;

use function mb_strlen;

/** Single-line text input. */
#[Attribute(Attribute::TARGET_PROPERTY)]
class Text extends Field
{
    public function __construct(
        string|Renderable $label,
        string|Renderable|null $note = null,
        bool $required = false,
        ?string $key = null,
        /** @var int<1, 65535>|null */
        public readonly ?int $maxLength = null,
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

        return null === $value ? null : Type::string($value);
    }

    #[Override]
    public function validate(mixed $value): void
    {
        if (null !== $this->maxLength && mb_strlen(Type::string($value)) > $this->maxLength) {
            throw new InvalidValueException(new Translatable('form_max_length', $this->maxLength));
        }
    }

    #[Override]
    public function widget(BoundField $field): Input
    {
        return new Input(
            $field->inputName,
            Type::string($field->raw),
            $field->id,
            $this->inputType(),
            $this->required,
            $field->disabled,
            new HtmlAttributes(['maxlength' => $this->maxLength]),
        );
    }

    /** The `type` of the input element. */
    protected function inputType(): string
    {
        return 'text';
    }
}
