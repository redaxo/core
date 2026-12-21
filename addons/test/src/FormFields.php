<?php

namespace Redaxo\Test;

use DateTimeImmutable;
use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\CategoryChoices;
use Redaxo\Core\Content\Template;
use Redaxo\Core\Form\Field\ArticlePicker;
use Redaxo\Core\Form\Field\Checkbox;
use Redaxo\Core\Form\Field\Choice;
use Redaxo\Core\Form\Field\Collection;
use Redaxo\Core\Form\Field\DatePicker;
use Redaxo\Core\Form\Field\DateTimePicker;
use Redaxo\Core\Form\Field\Email;
use Redaxo\Core\Form\Field\MediaPicker;
use Redaxo\Core\Form\Field\Number;
use Redaxo\Core\Form\Field\Text;
use Redaxo\Core\Form\Field\Textarea;
use Redaxo\Core\Form\Field\TimePicker;
use Redaxo\Core\Form\Field\Url;
use Redaxo\Core\Language\Language;
use Redaxo\Core\MediaPool\Media;
use Redaxo\Core\MediaPool\MediaCategoryChoices;

/** All form field types, shown on the form page of the test addon; {@see self::example()} fills them. */
final class FormFields
{
    private const array CHOICES = ['red' => 'Red', 'green' => 'Green', 'Dark' => ['black' => 'Black', 'navy' => 'Navy']];

    #[Text(
        'Text',
        note: 'With a note',
        required: true,
        maxLength: 50,
    )]
    public string $text = '';

    #[Email('E-mail')]
    public string $email = '';

    #[Url('URL')]
    public ?string $url = null;

    #[Textarea(
        'Textarea',
        rows: 3,
        maxLength: 200,
    )]
    public string $textarea = '';

    #[Number(
        'Number',
        min: 1,
        max: 99,
    )]
    public int $number = 1;

    #[Number(
        'Decimal',
        step: 0.01,
    )]
    public ?float $decimal = null;

    #[Checkbox('Checkbox')]
    public bool $checkbox = false;

    #[Choice(
        'Select',
        choices: self::CHOICES,
    )]
    public ?string $select = null;

    /** @var list<string> */
    #[Choice(
        'Multi-select',
        choices: self::CHOICES,
        multiple: true,
    )]
    public array $multiSelect = [];

    #[Choice(
        'Radio buttons',
        choices: self::CHOICES,
        expanded: true,
    )]
    public ?string $radios = null;

    /** @var list<string> */
    #[Choice(
        'Checkboxes',
        choices: self::CHOICES,
        multiple: true,
        expanded: true,
    )]
    public array $checkboxes = [];

    #[Choice(
        'Select with placeholder',
        choices: self::CHOICES,
        placeholder: 'Please choose',
    )]
    public ?string $selectPlaceholder = null;

    #[Choice(
        'Template',
        choices: self::templates(...),
    )]
    public ?string $template = null;

    #[Choice(
        'Category',
        choices: new CategoryChoices(root: true),
    )]
    public ?int $category = null;

    #[Choice(
        'Media category',
        choices: new MediaCategoryChoices(root: true),
    )]
    public ?int $mediaCategory = null;

    #[Choice(
        'Language',
        choices: self::languages(...),
    )]
    public ?int $language = null;

    #[DatePicker(
        'Date',
        min: 'today',
    )]
    public ?DateTimeImmutable $date = null;

    #[DateTimePicker('Date and time')]
    public ?DateTimeImmutable $dateTime = null;

    #[TimePicker(
        'Time',
        min: '08:00',
        max: '18:00',
    )]
    public ?string $time = null;

    #[ArticlePicker('Article')]
    public ?Article $article = null;

    /** @var list<Article> */
    #[ArticlePicker(
        'Articles',
        multiple: true,
    )]
    public array $articles = [];

    #[MediaPicker(
        'Medium',
        preview: true,
    )]
    public ?Media $medium = null;

    /** @var list<Media> */
    #[MediaPicker(
        'Media',
        multiple: true,
        types: ['jpg', 'png'],
    )]
    public array $media = [];

    /** @var list<FormFieldsLink> */
    #[Collection(
        'Links',
        item: FormFieldsLink::class,
        max: 5,
    )]
    public array $links = [];

    // disabled fields, the form page passes them as disabled

    #[Text('Disabled text')]
    public string $disabledText = 'Not editable';

    #[Choice(
        'Disabled select',
        choices: self::CHOICES,
    )]
    public ?string $disabledSelect = 'green';

    #[Checkbox('Disabled checkbox')]
    public bool $disabledCheckbox = true;

    #[Checkbox(
        'Disabled switch',
        switch: true,
    )]
    public bool $disabledSwitch = true;

    #[ArticlePicker('Disabled article')]
    public ?Article $disabledArticle = null;

    // fields side by side, arranged in a grid by the form page

    #[Text(
        'First name',
        required: true,
    )]
    public string $firstName = '';

    #[Text('Last name')]
    public string $lastName = '';

    #[Text(
        'Zip code',
        maxLength: 10,
    )]
    public string $zip = '';

    #[Text('City')]
    public string $city = '';

    #[DatePicker('From')]
    public ?DateTimeImmutable $from = null;

    #[Choice(
        'Size',
        choices: ['s' => 'Small', 'm' => 'Medium', 'l' => 'Large'],
    )]
    public ?string $size = null;

    #[Number(
        'Quantity',
        note: 'Between 1 and 10',
        min: 1,
        max: 10,
    )]
    public int $quantity = 1;

    #[Text('Nickname')]
    public string $nickname = '';

    #[Checkbox(
        'Show the nickname',
        switch: true,
    )]
    public bool $showNickname = false;

    /** @return array<string, string> */
    public static function templates(): array
    {
        return array_map(static fn (Template $template): string => $template->name, Template::getAll());
    }

    /** @return array<int, string> */
    public static function languages(): array
    {
        return array_map(static fn (Language $language): string => $language->name, Language::getAll());
    }

    /**
     * All fields filled, so the form page shows how the fields look with values; the placeholder select stays empty to
     * show its placeholder. Articles and media come from the fixtures of the visual tests.
     */
    public static function example(): self
    {
        $data = new self();
        $data->text = 'Hello world';
        $data->email = 'info@example.org';
        $data->url = 'https://redaxo.org';
        $data->textarea = "First line\nSecond line";
        $data->number = 42;
        $data->decimal = 3.14;
        $data->checkbox = true;
        $data->select = 'green';
        $data->multiSelect = ['red', 'navy'];
        $data->radios = 'black';
        $data->checkboxes = ['green', 'navy'];
        $data->template = 'default';
        $data->category = 1;
        $data->language = 1;
        $data->date = new DateTimeImmutable('2030-06-15');
        $data->dateTime = new DateTimeImmutable('2030-06-15 14:30');
        $data->time = '09:30:00';
        $data->article = Article::get(2);
        $data->articles = array_values(array_filter([Article::get(1), Article::get(2)]));
        $data->medium = Media::get('redaxo_2018_berlin_sticker.jpg');
        $data->media = array_filter([$data->medium]);

        $first = new FormFieldsLink();
        $first->title = 'REDAXO';
        $first->url = 'https://redaxo.org';
        $second = new FormFieldsLink();
        $second->title = 'Documentation';
        $data->links = [$first, $second];

        $data->disabledArticle = Article::get(1);

        $data->firstName = 'Jane';
        $data->lastName = 'Doe';
        $data->zip = '10115';
        $data->city = 'Berlin';
        $data->from = new DateTimeImmutable('2030-07-01');
        $data->size = 'm';
        $data->quantity = 3;
        $data->nickname = 'jd';
        $data->showNickname = true;

        return $data;
    }
}
