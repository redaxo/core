<?php

use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\Category;
use Redaxo\Core\Core;
use Redaxo\Core\Form\Widget\ActionButton;
use Redaxo\Core\Form\Widget\ArticleInput;
use Redaxo\Core\Language\Language;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\HtmlAttributes;

use function Redaxo\Core\View\escape;

return static function (ArticleInput $input): void {
    $article = null === $input->articleId ? null : Article::get($input->articleId);
    $allowed = !$input->disabled && Core::requireUser()->getComplexPerm('structure')->hasStructurePerm();

    $button = static fn (string $action, string $title, string $icon): ActionButton => new ActionButton($action, I18n::rawMsg($title), $icon, disabled: !$allowed) ?>
    <div <?= new HtmlAttributes([
        'class' => ['rex-input-group'],
        'data-rex-widget' => 'article',
        'data-rex-widget-options' => json_encode([
            'category' => $article->categoryId ?? $input->categoryId ?? Category::getCurrent()->id ?? 0,
            'language' => Language::getCurrentId(),
        ], JSON_THROW_ON_ERROR),
    ]) ?>>
        <input <?= $input->attributes->with([
            'class' => ['rex-input'],
            'type' => 'text',
            'id' => $input->id,
            'value' => null === $article ? '' : $article->name . ' [' . $article->id . ']',
            'readonly' => true,
            'disabled' => $input->disabled,
            'data-rex-widget-label' => true,
        ]) ?>>
        <input type="hidden" name="<?= escape($input->name) ?>" value="<?= escape((string) $input->articleId) ?>" data-rex-widget-value>
        <span class="rex-input-group-actions">
            <?= $button('open', 'form_article_open', 'rex-icon-open-linkmap')->render() ?>
            <?= $button('remove', 'form_article_delete', 'rex-icon-delete-link')->render() ?>
        </span>
    </div>
<?php };
