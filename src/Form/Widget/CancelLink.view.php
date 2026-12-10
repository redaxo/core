<?php

use Redaxo\Core\Form\Widget\CancelLink;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonVariant;
use Redaxo\Core\View\HtmlAttributes;

return static function (CancelLink $link): void { ?>
    <?= new Button(new Translatable('form_abort')->translate(), $link->url, variant: ButtonVariant::Quiet, attributes: new HtmlAttributes(['data-align' => 'end']))->render() ?>
<?php };
