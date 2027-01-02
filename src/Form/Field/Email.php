<?php

namespace Redaxo\Core\Form\Field;

use Attribute;
use Override;
use Redaxo\Core\Form\InvalidValueException;
use Redaxo\Core\Translation\Translatable;

use function filter_var;

use const FILTER_FLAG_EMAIL_UNICODE;
use const FILTER_VALIDATE_EMAIL;

/** E-mail address input. */
#[Attribute(Attribute::TARGET_PROPERTY)]
class Email extends Text
{
    #[Override]
    public function validate(mixed $value): void
    {
        parent::validate($value);

        if ('' !== $value && false === filter_var($value, FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE)) {
            throw new InvalidValueException(new Translatable('form_invalid_email'));
        }
    }

    #[Override]
    protected function inputType(): string
    {
        return 'email';
    }
}
