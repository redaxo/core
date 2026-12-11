<?php

use Redaxo\Core\View\Component\PageHeader;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\Renderable;

return static function (PageHeader $header): void {
    $filled = static fn (string|Renderable $value): bool => $value instanceof Html ? '' !== (string) $value : $value instanceof Renderable || '' !== $value ?>
    <header class="rex-pageheader">
        <h1 class="rex-pageheader-title">
            <?php foreach ($header->path as $page): ?><span class="rex-pageheader-parent"><?= Html::from($page) ?></span><span class="rex-pageheader-separator" aria-hidden="true"></span><?php endforeach ?><?= Html::from($header->heading) ?>
            <?php if ($filled($header->subheading)): ?>
                <small><?= Html::from($header->subheading) ?></small>
            <?php endif ?>
        </h1>
        <?= $filled($header->navigation) ? Html::from($header->navigation) : '' ?>
    </header>
<?php };
