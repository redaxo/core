<?php

namespace Redaxo\Core\Form\Action;

use Override;
use Redaxo\Core\Content\Category;
use Redaxo\Core\Content\Link;
use Redaxo\Core\Content\LinkType;
use Redaxo\Core\Core;
use Redaxo\Core\Form\InvalidValueException;
use Redaxo\Core\Language\Language;
use Redaxo\Core\Translation\Translatable;

use function sprintf;

/** Picks an article in the linkmap and sets `redaxo://ID`; an anchor can be appended by hand (`redaxo://5#top`). */
class PickArticle extends FieldAction
{
    public function __construct(
        /** Category the linkmap opens in when no article is selected; defaults to the current category. */
        public readonly ?int $categoryId = null,
    ) {
        parent::__construct('pick-article', new Translatable('form_article_open'), 'rex-icon-open-linkmap');
    }

    #[Override]
    public function schemes(): array
    {
        return ['redaxo'];
    }

    #[Override]
    public function modeLabel(): Translatable
    {
        return new Translatable('form_link_article');
    }

    #[Override]
    public function isAllowed(): bool
    {
        $user = Core::getUser();

        return null !== $user && $user->getComplexPerm('structure')->hasStructurePerm();
    }

    #[Override]
    public function options(string $value): array
    {
        return [
            'category' => Link::parse($value)?->getArticle()->categoryId ?? $this->categoryId ?? Category::getCurrent()->id ?? 0,
            'language' => Language::getCurrentId(),
        ];
    }

    #[Override]
    public function describe(string $value): ?string
    {
        $link = Link::parse($value);
        $article = $link?->getArticle();

        if (null === $link || null === $article) {
            return null;
        }

        return sprintf('%s [%d]', $article->name, $article->id) . (null === $link->fragment ? '' : ' #' . $link->fragment);
    }

    #[Override]
    public function validate(string $value): void
    {
        $link = Link::parse($value);

        if (null === $link || LinkType::Article !== $link->type) {
            throw new InvalidValueException(new Translatable('form_invalid_link'));
        }
        if (null === $link->getArticle()) {
            throw new InvalidValueException(new Translatable('form_article_not_found'));
        }
    }
}
