<?php

use Redaxo\Core\Form\Widget\Widget;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonSize;
use Redaxo\Core\View\Component\ButtonVariant;
use Redaxo\Core\View\Component\InputGroup;
use Redaxo\Core\View\Html;

return static function (InputGroup $group): void {
    $tag = $group->search ? 'search' : 'div';

    // consecutive buttons share one actions element
    $parts = [];
    foreach ($group->items as $item) {
        if ($item instanceof Button) {
            $item = clone $item;
            $item->variant = ButtonVariant::Field;
            $last = array_key_last($parts);
            if (null !== $last && is_array($parts[$last])) {
                $parts[$last][] = $item;
            } else {
                $parts[] = [$item];
            }
        } else {
            $parts[] = $item;
        }
    }
    ?>
    <<?= $tag ?> <?= $group->attributes->with(['class' => ['rex-input-group'], 'data-size' => ButtonSize::Regular === $group->size ? null : $group->size->value]) ?>>
        <?php foreach ($parts as $part): ?>
            <?php if (is_array($part)): ?>
                <span class="rex-input-group-actions">
                    <?php foreach ($part as $button): ?>
                        <?= $button->render() ?>
                    <?php endforeach ?>
                </span>
            <?php elseif ($part instanceof Widget): ?>
                <?= $part->render() ?>
            <?php else: ?>
                <span class="rex-input-group-text"><?= Html::from($part) ?></span>
            <?php endif ?>
        <?php endforeach ?>
    </<?= $tag ?>>
<?php };
