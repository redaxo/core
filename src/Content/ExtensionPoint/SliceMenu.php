<?php

namespace Redaxo\Core\Content\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Http\Context;
use Redaxo\Core\View\Component\Action;
use Redaxo\Core\View\Component\StatusToggle;

/**
 * The actions in the header of a slice; listeners replace or remove them (`null`) and add their own.
 *
 * @extends ExtensionPoint<null>
 */
final class SliceMenu extends ExtensionPoint
{
    public const string NAME = 'SLICE_MENU';

    /** @var list<Action> further actions, shown after deleting; from four actions on in the menu of further actions */
    public array $additionalActions = [];

    public function __construct(
        public ?Action $editAction,
        public ?Action $deleteAction,
        public ?StatusToggle $status,
        public ?Action $moveUpAction,
        public ?Action $moveDownAction,
        public readonly Context $context,
        public readonly string $fragment,
        public readonly int $articleId,
        public readonly int $languageId,
        public readonly int $contentSectionId,
        public readonly string $moduleKey,
        public readonly int $sliceId,
        public readonly bool $hasPerm,
    ) {
        parent::__construct(self::NAME);
    }
}
