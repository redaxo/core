<?php

namespace Redaxo\Core\View\Component;

/** Size of a {@see Button}. */
enum ButtonSize: string
{
    case Regular = 'regular';
    /** For dense toolbars, e.g. the actions for the selected rows of a table */
    case Small = 'sm';
}
