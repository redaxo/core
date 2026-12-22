<?php

use Redaxo\Core\Form\FieldRow;
use Redaxo\Core\Form\Form;
use Redaxo\Core\Form\Storage\ConfigStorage;
use Redaxo\Core\Form\Widget\CheckboxInput;
use Redaxo\Core\Form\Widget\ChoiceList;
use Redaxo\Core\Form\Widget\FileInput;
use Redaxo\Core\Form\Widget\Input;
use Redaxo\Core\Form\Widget\SelectInput;
use Redaxo\Core\Form\Widget\Textarea;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\Component\Breakpoint;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonSize;
use Redaxo\Core\View\Component\Grid;
use Redaxo\Core\View\Component\GridColumn;
use Redaxo\Core\View\Component\GridColumnRule;
use Redaxo\Core\View\Component\GridLayoutSplit;
use Redaxo\Core\View\Component\Icon;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\Component\InputGroup;
use Redaxo\Core\View\Component\Section;
use Redaxo\Core\View\Component\SectionVariant;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Message;
use Redaxo\Test\FormFields;

// filled with example values, the saved values replace them
$data = FormFields::example();
$storage = new ConfigStorage('test_form');
$storage->load($data);

$disabled = ['disabledText', 'disabledSelect', 'disabledCheckbox', 'disabledSwitch', 'disabledArticle'];
$form = new Form($data, title: 'Form fields', disabled: $disabled);

if ($form->handleRequest()) {
    $storage->save($data);
    echo Message::success(I18n::msg('form_saved'));
}

echo $form->capture(static function (Form $form) use ($disabled): void {
    // the disabled fields and the fields side by side are rendered first, so that the rest leaves them out
    $disabledFields = Html::raw(implode('', array_map(static fn (string $name): string => (string) $form->row($name), $disabled)));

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
    echo new Section('Disabled fields', $disabledFields, variant: SectionVariant::Edit)->render();
    echo new Section(
        'Fields side by side',
        $sideBySide,
        footer: Html::raw('<div class="rex-form-panel-footer">' . (string) $form->buttons() . '</div>'),
        variant: SectionVariant::Edit,
    )->render();
});

// controls without a field type of their own, shown standalone and not saved

$choices = ['red' => 'Red', 'green' => 'Green', 'blue' => 'Blue'];
$row = static fn (string $label, Input|FileInput|SelectInput|Textarea|ChoiceList|CheckboxInput|InputGroup $widget, ?string $note = null, ?string $error = null, ?string $labelFor = null): string => (string) new FieldRow($widget, $label, labelFor: $labelFor, note: $note, error: $error)->render();

$controls = Html::raw(implode('', [
    $row('File', new Input('file', id: 'test-file', type: 'file')),
    $row('Files', new Input('files[]', id: 'test-files', type: 'file', attributes: new HtmlAttributes(['multiple' => true, 'accept' => 'image/*'])), 'Several images'),
    $row('File drop zone', new FileInput('dropzone', 'test-dropzone')),
    $row('Files drop zone', new FileInput('dropzones[]', 'test-dropzones', multiple: true, attributes: new HtmlAttributes(['accept' => 'image/*'])), 'Several images'),
    $row('Password', new Input('password', id: 'test-password', type: 'password', attributes: new HtmlAttributes(['autocomplete' => 'new-password']))),
    $row('Search', new Input('search', id: 'test-search', type: 'search', attributes: new HtmlAttributes(['placeholder' => 'Search …']))),
    $row('Phone', new Input('phone', id: 'test-phone', type: 'tel', attributes: new HtmlAttributes(['placeholder' => '+49 …']))),
    $row('Color', new Input('color', '#e0321a', 'test-color', type: 'color')),
    $row('Range', new Input('range', '40', 'test-range', type: 'range', attributes: new HtmlAttributes(['min' => 0, 'max' => 100]))),
    $row('Month', new Input('month', id: 'test-month', type: 'month')),
    $row('Placeholder', new Input('placeholder', id: 'test-placeholder', attributes: new HtmlAttributes(['placeholder' => 'Placeholder text']))),
    $row('Read-only', new Input('readonly', 'Read-only value', 'test-readonly', attributes: new HtmlAttributes(['readonly' => true]))),
    $row('Read-only textarea', new Textarea('readonlyTextarea', "First line\nSecond line", 'test-readonly-textarea', rows: 2, attributes: new HtmlAttributes(['readonly' => true]))),
    $row('Invalid', new Input('invalid', 'not an e-mail', 'test-invalid', type: 'email', attributes: new HtmlAttributes(['aria-invalid' => 'true'])), error: 'Please enter a valid e-mail address.'),
    $row('Small', new Input('small', id: 'test-small', attributes: new HtmlAttributes(['data-size' => 'sm']))),
    $row('Extra small', new Input('extraSmall', id: 'test-extra-small', attributes: new HtmlAttributes(['data-size' => 'xs']))),
    $row('Select with search', new SelectInput('selectSearch', $choices, 'green', 'test-select-search', search: true)),
    $row('Disabled select with search', new SelectInput('selectSearchDisabled', $choices, 'green', 'test-select-search-disabled', disabled: true, search: true)),
    $row('Inline radio buttons', new ChoiceList('inlineRadios', $choices, 'red', 'test-inline-radios', inline: true)),
    $row('Inline checkboxes', new ChoiceList('inlineCheckboxes', $choices, ['red', 'blue'], 'test-inline-checkboxes', multiple: true, inline: true)),
    $row('Disabled radio buttons', new ChoiceList('disabledRadios', $choices, 'green', 'test-disabled-radios', inline: true, disabled: true)),
    (string) new FieldRow(new CheckboxInput('disabledUnchecked', 'Disabled, unchecked', id: 'test-disabled-unchecked', disabled: true))->render(),
]));

$groups = Html::raw(implode('', [
    $row('Icon before', new InputGroup([
        new Icon(IconName::User),
        new Input('groupIcon', id: 'test-group-icon'),
    ]), labelFor: 'test-group-icon'),
    $row('Text before and after', new InputGroup([
        'https://',
        new Input('groupText', id: 'test-group-text'),
        '.example.org',
    ]), labelFor: 'test-group-text'),
    $row('Button after', new InputGroup([
        new Input('groupButton', id: 'test-group-button'),
        new Button('Duplicate', icon: IconName::Duplicate),
    ]), labelFor: 'test-group-button'),
    $row('Several buttons', new InputGroup([
        new Input('groupButtons', id: 'test-group-buttons'),
        new Button('Open the link map', icon: IconName::OpenLinkmap, hiddenLabel: true),
        new Button('Remove', icon: IconName::Delete, hiddenLabel: true),
    ]), labelFor: 'test-group-buttons'),
    $row('Select and search', new InputGroup([
        new SelectInput('groupSelect', $choices, 'red', 'test-group-select', search: true),
        new Input('groupSearch', id: 'test-group-search', type: 'search', attributes: new HtmlAttributes(['aria-label' => 'Search'])),
        new Button('Search', icon: IconName::Search, hiddenLabel: true, type: 'submit'),
    ], search: true), labelFor: 'test-group-select'),
    $row('Small', new InputGroup([
        new Icon(IconName::Search),
        new Input('groupSmall', id: 'test-group-small', type: 'search'),
    ], size: ButtonSize::Small), labelFor: 'test-group-small'),
    $row('Extra small', new InputGroup([
        new Icon(IconName::Search),
        new Input('groupExtraSmall', id: 'test-group-extra-small', type: 'search'),
    ], size: ButtonSize::ExtraSmall), labelFor: 'test-group-extra-small'),
]));

echo new Section('More controls', $controls, variant: SectionVariant::Edit)->render();
echo new Section('Input groups', $groups, variant: SectionVariant::Edit)->render();
