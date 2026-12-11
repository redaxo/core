<?php

use Redaxo\Core\Form\Widget\ButtonToolbar;

return static function (ButtonToolbar $toolbar): void { ?>
    <div class="rex-button-toolbar">
        <?php foreach ($toolbar->buttons as $button): ?>
            <?= $button->render() ?>
        <?php endforeach ?>
        <?= $toolbar->cancelLink?->render() ?>
    </div>
<?php };
