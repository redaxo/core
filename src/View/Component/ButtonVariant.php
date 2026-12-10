<?php

namespace Redaxo\Core\View\Component;

/** Look of a {@see Button}, by the weight and meaning of its action. */
enum ButtonVariant: string
{
    /** Further full actions next to the primary one, and standalone actions like clearing a cache */
    case Secondary = 'secondary';
    /** The one main action of a form or section, e.g. save; filled in the accent color, at most once per section */
    case Primary = 'primary';
    /** Deleting and other destructive actions */
    case Danger = 'danger';
    /** Without frame, e.g. abort next to the buttons of a form */
    case Quiet = 'quiet';
    /** Aligned with the input fields, e.g. the buttons of a picker */
    case Field = 'field';
    /** Dashed, for inserting an element in between, e.g. a block between the slices */
    case Insert = 'insert';
}
