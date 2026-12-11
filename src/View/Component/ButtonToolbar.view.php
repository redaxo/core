<?php

use Redaxo\Core\View\Component\ButtonToolbar;

return static function (ButtonToolbar $toolbar): void { ?>
    <div class="rex-button-toolbar">
        <?php foreach ($toolbar->buttons as $button): ?>
            <?= $button->render() ?>
        <?php endforeach ?>
    </div>
<?php };
