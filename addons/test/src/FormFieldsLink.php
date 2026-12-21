<?php

namespace Redaxo\Test;

use Redaxo\Core\Form\Field\Text;
use Redaxo\Core\Form\Field\Url;

/** Item of the collection on the form page of the test addon. */
final class FormFieldsLink
{
    #[Text(
        'Title',
        required: true,
    )]
    public string $title = '';

    #[Url('URL')]
    public ?string $url = null;
}
