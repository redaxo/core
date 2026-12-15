<?php

use Redaxo\Core\Form\Form;
use Redaxo\Core\Form\Storage\ConfigStorage;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\Component\Breakpoint;
use Redaxo\Core\View\Component\Grid;
use Redaxo\Core\View\Component\GridColumn;
use Redaxo\Core\View\Component\GridColumnRule;
use Redaxo\Core\View\Component\GridLayoutSplit;
use Redaxo\Core\View\Component\Section;
use Redaxo\Core\View\Component\SectionVariant;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\Message;
use Redaxo\Test\FormFields;

$data = new FormFields();
$storage = new ConfigStorage('test_form');
$storage->load($data);

$form = new Form($data, title: 'Form fields');

if ($form->handleRequest()) {
    $storage->save($data);
    echo Message::success(I18n::msg('form_saved'));
}

echo $form->capture(static function (Form $form): void {
    // the fields side by side are rendered first, so that the rest leaves them out
    $split = new GridLayoutSplit(from: Breakpoint::Md);
    $sideBySide = Html::raw(implode('', [
        (string) new Grid([$form->row('firstName'), $form->row('lastName')], layout: $split)->render(),
        (string) new Grid([
            new GridColumn($form->row('zip'), [new GridColumnRule(Breakpoint::Md, width: 3)]),
            $form->row('city'),
        ], layout: $split)->render(),
        (string) new Grid([$form->row('from'), $form->row('size'), $form->row('quantity')], layout: $split)->render(),
        (string) new Grid([$form->row('nickname'), $form->row('showNickname')], layout: $split)->render(),
    ]));

    $fields = Html::capture(static function () use ($form): void {
        foreach ($form->getFormErrors() as $error) {
            echo Message::error((string) Html::from($error));
        }
        echo $form->rest();
    });

    echo new Section($form->title ?? '', $fields, variant: SectionVariant::Edit)->render();
    echo new Section(
        'Fields side by side',
        $sideBySide,
        footer: Html::raw('<div class="rex-form-panel-footer">' . (string) $form->buttons() . '</div>'),
        variant: SectionVariant::Edit,
    )->render();
});
