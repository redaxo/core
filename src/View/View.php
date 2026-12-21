<?php

namespace Redaxo\Core\View;

use Redaxo\Core\Backend\Controller;
use Redaxo\Core\Backend\Navigation;
use Redaxo\Core\Backend\Page;
use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\Category;
use Redaxo\Core\Core;
use Redaxo\Core\Exception\InvalidArgumentException;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Form\Widget\SelectInput;
use Redaxo\Core\Http\Context;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Language\Language;
use Redaxo\Core\MediaPool\ExtensionPoint\MediaFormAdd;
use Redaxo\Core\MediaPool\MediaCategoryChoices;
use Redaxo\Core\MetaInfo\MetaForm;
use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\Util\Formatter;
use Redaxo\Core\View\Component\Breadcrumb;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonToolbar;
use Redaxo\Core\View\Component\ButtonVariant;
use Redaxo\Core\View\Component\Dropdown;
use Redaxo\Core\View\Component\Icon;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\Component\PageHeader;
use Redaxo\Core\View\Component\Section;
use Redaxo\Core\View\Component\SectionVariant;
use Redaxo\Core\View\Component\SegmentedControl;
use Redaxo\Core\View\Component\SegmentedControlItem;
use Redaxo\Core\View\Component\Tabs;
use Redaxo\Core\View\Component\TabsItem;
use Redaxo\Core\View\Component\Toolbar;

use function count;
use function ini_get;
use function is_array;
use function is_string;

final class View
{
    private function __construct() {}

    /** Returns a toolbar. */
    public static function toolbar(string $content, ?string $brand = null, ?string $cssClass = null, bool $inverse = false): string
    {
        return (string) new Toolbar(Html::raw($content), Html::raw($brand ?? ''), $inverse, new HtmlAttributes(['class' => array_values(array_filter(explode(' ', $cssClass ?? '')))]))->render();
    }

    /** Returns a content block. */
    public static function content(string $content, string $title = ''): string
    {
        return (string) new Section(Html::raw($title), Html::raw($content))->render();
    }

    /**
     * Returns the formatted title.
     *
     * @param string|array<Page>|null $subtitle
     *
     * @psalm-taint-sink html $head
     * @psalm-taint-sink html $subtitle
     */
    public static function title(string $head, string|array|null $subtitle = null): string
    {
        if (null === $subtitle) {
            $subtitle = Controller::getPageObject(Controller::getCurrentPagePart(1))->getSubpages();
        }

        if (is_array($subtitle) && count($subtitle) > 0) {
            $nav = Navigation::factory();
            $nav->setHeadline('default', I18n::msg('subnavigation', $head));
            foreach ($subtitle as $pageObj) {
                if (!$pageObj instanceof Page) {
                    throw new InvalidArgumentException('Expecting $subtitle to be a string or an array of ' . Page::class . ' objects.');
                }

                $nav->addPage($pageObj);
            }
            $blocks = $nav->getNavigation();
            $navigation = [];
            if (1 == count($blocks)) {
                $navigation = current($blocks);
                $navigation = $navigation['navigation'];
            }

            if (!empty($navigation)) {
                $subtitle = (string) new Tabs(array_map(TabsItem::fromNavigation(...), array_values($navigation)))->render();
            } else {
                $subtitle = '';
            }
        } elseif (!is_string($subtitle)) {
            $subtitle = '';
        }

        $title = Extension::dispatch(new ExtensionPoint('PAGE_TITLE', $head));

        return (string) new PageHeader(Html::raw($title), navigation: Html::raw($subtitle))->render() . Extension::dispatch(new ExtensionPoint('PAGE_TITLE_SHOWN', ''));
    }

    /**
     * Returns the language switch: a segmented control with the online state of each language, a dropdown from four
     * languages on.
     */
    public static function languageSwitch(Context $context, bool $asDropDown = true): string
    {
        if (1 == Language::count()) {
            return '';
        }

        if ($asDropDown && Language::count() >= 4) {
            return self::languageSwitchAsDropdown($context);
        }

        $items = [];
        foreach (Language::getAll() as $id => $language) {
            if (Core::requireUser()->getComplexPerm('language')->hasPerm($id)) {
                $items[] = new SegmentedControlItem(
                    I18n::translate($language->name, false),
                    $context->getUrl(['language' => $id]),
                    $id === $context->getParam('language'),
                    $language->isOnline(),
                );
            }
        }

        return (string) new SegmentedControl(I18n::rawMsg('language'), $items, new HtmlAttributes(['class' => ['rex-language']]))->render();
    }

    /** Returns a language switch. */
    public static function languageSwitchAsDropdown(Context $context): string
    {
        if (1 == Language::count()) {
            return '';
        }

        $user = Core::requireUser();

        $buttonLabel = '';
        $items = [];
        foreach (Language::getAll() as $id => $language) {
            if ($user->getComplexPerm('language')->hasPerm($id)) {
                $item = [];
                $item['title'] = I18n::translate($language->name, false);
                $item['href'] = $context->getUrl(['language' => $id]);
                if ($id === $context->getParam('language')) {
                    $item['active'] = true;
                    $buttonLabel = I18n::translate($language->name, false);
                }
                $items[] = $item;
            }
        }

        return (string) new Dropdown(
            $items,
            label: $buttonLabel,
            prefix: I18n::rawMsg('language'),
            header: I18n::rawMsg('language_select'),
            footer: $user->admin ? Html::raw('<a href="' . Url::backendPage('system/lang') . '">' . (string) new Icon(IconName::Language)->render() . ' ' . I18n::msg('languages_edit') . '</a>') : '',
            attributes: new HtmlAttributes(['class' => ['rex-language']]),
        )->render();
    }

    /** @internal */
    public static function structureBreadcrumb(int $categoryId, int $articleId, int $languageId): string
    {
        $navigation = [];

        $objectId = $articleId > 0 ? $articleId : $categoryId;
        $object = Article::get($objectId, $languageId);
        if ($object) {
            $tree = $object->getParentTree();
            if (!$object->isStartArticle()) {
                $tree[] = $object;
            }
            foreach ($tree as $parent) {
                $id = $parent->id;
                if (Core::requireUser()->getComplexPerm('structure')->hasCategoryPerm($id)) {
                    $n = [];
                    $n['title'] = str_replace(' ', '&nbsp;', escape($parent->name));
                    if ($parent instanceof Category) {
                        $n['href'] = Url::backendPage('structure', ['category_id' => $id, 'language' => $languageId]);
                    }
                    $navigation[] = $n;
                }
            }
        }

        $title = '<a class="rex-u-link-expanded" href="' . Url::backendPage('structure', ['category_id' => 0, 'language' => $languageId]) . '"><i class="rex-icon rex-icon-structure-root-level" aria-hidden="true"></i> ' . I18n::msg('root_level') . '</a>';

        return (string) new Breadcrumb(
            array_map(static fn (array $item): array => ['title' => Html::raw($item['title']), 'href' => $item['href'] ?? ''], $navigation),
            Html::raw($title),
            'rex-js-structure-breadcrumb',
        )->render();
    }

    /**
     * Wraps a file input of the media pool into a drop zone (`assets/js/src/dropzone.js`): files are chosen or dropped
     * onto it, the chosen ones are listed.
     *
     * @internal
     */
    public static function mediaPoolDropzone(string $input, bool $multiple): string
    {
        $maxSize = Request::getMaxUploadSize();
        // all files are sent in one request: beyond these limits PHP drops the whole request or the surplus files
        $maxTotal = ini_parse_quantity(ini_get('post_max_size') ?: '0');
        $maxFiles = (int) ini_get('max_file_uploads');

        $limits = $multiple && $maxTotal > 0 && $maxFiles > 0
            ? I18n::msg('pool_dropzone_max_size_total', Formatter::bytes($maxSize), Formatter::bytes($maxTotal), $maxFiles)
            : I18n::msg('pool_dropzone_max_size', Formatter::bytes($maxSize));

        return '
            <div class="rex-dropzone" data-rex-dropzone ' . new HtmlAttributes([
            'data-rex-dropzone-max-size' => $maxSize,
            'data-rex-dropzone-max-total' => $maxTotal,
            'data-rex-dropzone-max-files' => $maxFiles,
            'data-rex-dropzone-too-large' => I18n::rawMsg('pool_dropzone_too_large', Formatter::bytes($maxSize)),
            'data-rex-dropzone-too-large-total' => I18n::rawMsg('pool_dropzone_too_large_total', Formatter::bytes($maxTotal)),
            'data-rex-dropzone-too-many' => I18n::rawMsg('pool_dropzone_too_many'),
            'data-rex-dropzone-too-many-files' => I18n::rawMsg('pool_dropzone_too_many_files', $maxFiles),
        ])->toString() . '>
                <p class="rex-dropzone-hint">' . (string) new Icon(IconName::AddMedia)->render() . ' ' . I18n::msg($multiple ? 'pool_dropzone_multiple' : 'pool_dropzone_single') . '<br><small>' . $limits . '</small></p>
                ' . $input . '
                <p class="rex-dropzone-error" role="alert" hidden></p>
                <ul class="rex-dropzone-files" hidden></ul>
            </div>';
    }

    /**
     * Ausgabe des Medienpool Formulars.
     *
     * @internal
     */
    public static function mediaPoolMediaForm(string $formTitle, string $buttonTitle, int $rexFileCategory, bool $fileChooser, bool $closeForm, MetaForm $meta): string
    {
        $s = '';

        $catsSel = new SelectInput(
            'rex_file_category',
            new MediaCategoryChoices(root: true)->choices(),
            (string) $rexFileCategory,
            'rex-mediapool-category',
            search: true,
            attributes: new HtmlAttributes(['data-rex-autosubmit' => true]),
        );

        $argFields = '';
        $types = Request::request('types', 'string');
        if ('' !== $types) {
            $argFields .= '<input type="hidden" name="types" value="' . escape($types) . '" />' . "\n";
        }

        $picker = Request::request('picker', 'string');
        if ('' !== $picker) {
            $argFields .= '<input type="hidden" name="picker" value="' . escape($picker) . '" />' . "\n";
        }

        if (Request::request('modal', 'boolean')) {
            $argFields .= '<input type="hidden" name="modal" value="1" />' . "\n";
        }

        $panel = '';
        $panel .= '<fieldset>';
        $formElements = [];

        $e = [];
        $e['label'] = '<label for="rex-mediapool-category">' . I18n::msg('pool_file_category') . '</label>';
        $e['field'] = $catsSel->render();
        $formElements[] = $e;

        $e = [];
        $e['label'] = '<label for="rex-mediapool-title">' . I18n::msg('pool_file_title') . '</label>';
        $e['field'] = '<input class="rex-input" type="text" id="rex-mediapool-title" name="ftitle" value="' . escape(Request::post('ftitle', 'string')) . '" maxlength="255" />';
        $formElements[] = $e;

        $fragment = new Fragment();
        $fragment->setVar('elements', $formElements, false);
        $panel .= $fragment->parse('core/form/form.php');

        $panel .= $meta->render();
        $panel .= Extension::dispatch(new MediaFormAdd());

        if ($fileChooser) {
            $e = [];
            // a picker for a single medium takes a single file, as only one can be picked
            $multiple = 'single' !== $picker;
            $e['label'] = '<label for="rex-mediapool-choose-file">' . I18n::msg($multiple ? 'pool_file_files' : 'pool_file_file') . '</label>';
            $e['field'] = self::mediaPoolDropzone('<input id="rex-mediapool-choose-file" type="file" name="file_new[]"' . ($multiple ? ' multiple' : '') . ' />', $multiple);
            $e['after'] = '<h3>' . I18n::msg('phpini_settings') . '</h3>
                        <dl class="rex-u-dl-horizontal rex-u-align-start">
                        ' . ((0 == ini_get('file_uploads')) ? '<dt><span class="rex-u-text-warning">' . I18n::msg('pool_upload') . '</span></dt><dd><span class="rex-u-text-warning">' . I18n::msg('pool_upload_disabled') . '</span></dd>' : '') . '
                            <dt>' . I18n::msg('pool_max_uploadsize') . ':</dt><dd>' . Formatter::bytes(Request::getMaxUploadSize()) . '</dd>
                            <dt>' . I18n::msg('pool_max_uploadtime') . ':</dt><dd>' . ini_get('max_input_time') . 's</dd>
                        </dl>';

            $fragment = new Fragment();
            $fragment->setVar('elements', [$e], false);
            $panel .= $fragment->parse('core/form/form.php');
        }
        $panel .= '</fieldset>';

        $buttons = [new Button(Html::raw($buttonTitle), variant: ButtonVariant::Primary, accesskey: 'save', type: 'submit', attributes: new HtmlAttributes([
            'name' => 'save',
            'value' => '1',
        ]))];
        if ($closeForm && '' !== $picker) {
            $buttons[] = new Button(new Translatable('pool_file_upload_get'), type: 'submit', attributes: new HtmlAttributes(['name' => 'saveandexit', 'value' => '1']));
        }

        $content = (string) new Section(Html::raw($formTitle), Html::raw($panel), footer: new ButtonToolbar($buttons), variant: SectionVariant::Edit)->render();

        $s .= ' <form action="' . Url::currentBackendPage() . '" method="post" enctype="multipart/form-data">
                ' . CsrfToken::factory('mediapool')->getHiddenField() . '
                <fieldset>
                    <input type="hidden" name="media_method" value="add_file" />
                    ' . $argFields . '
                    ' . $content . '
                </fieldset>
            ';

        if ($closeForm) {
            $s .= '</form>' . "\n";
        }

        return $s;
    }
}
