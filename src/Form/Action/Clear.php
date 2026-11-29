<?php

namespace Redaxo\Core\Form\Action;

use Redaxo\Core\Translation\Translatable;

/** Empties the field. */
class Clear extends FieldAction
{
    public function __construct()
    {
        parent::__construct('clear', new Translatable('form_clear'), 'rex-icon-clear');
    }
}
