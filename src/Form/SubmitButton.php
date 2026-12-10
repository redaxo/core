<?php

namespace Redaxo\Core\Form;

use Redaxo\Core\Backend\Accesskey;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\View\Component\ButtonVariant;

/**
 * A submit button of a {@see Form}.
 *
 * Which button submitted the form is checked by {@see Form::isSubmittedBy()}, e.g. to stay on the form after saving
 * ("apply"), to trigger an additional action, or to do something else instead of saving.
 */
final readonly class SubmitButton
{
    public function __construct(
        public string $name,
        public string|Translatable $label,
        public ButtonVariant $variant = ButtonVariant::Primary,
        /** Key of {@see Accesskey::$keys}. */
        public ?string $accesskey = null,
    ) {}

    public static function save(string|Translatable $label = new Translatable('form_save')): self
    {
        return new self('save', $label, accesskey: 'save');
    }

    /** The button for saving without leaving the form. */
    public static function apply(): self
    {
        return new self('apply', new Translatable('form_apply'), ButtonVariant::Secondary, accesskey: 'apply');
    }
}
