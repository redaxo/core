<?php

namespace Redaxo\Core\View\Component;

/** Size of a {@see Button}, {@see ButtonGroup} or {@see InputGroup}. */
enum ButtonSize: string
{
    case Regular = 'regular';
    /** For dense toolbars, e.g. the actions for the selected rows of a table */
    case Small = 'sm';
    /** For the actions of a row, e.g. {@see Action} */
    case ExtraSmall = 'xs';
}
