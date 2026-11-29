<?php

namespace Redaxo\Core\Form\Action;

use Override;
use Redaxo\Core\Content\Link;
use Redaxo\Core\Content\LinkType;
use Redaxo\Core\Core;
use Redaxo\Core\Form\InvalidValueException;
use Redaxo\Core\Translation\Translatable;

use function implode;
use function in_array;
use function strtolower;

/** Picks a medium in the media pool and sets `media://file.pdf`. */
class PickMedia extends FieldAction
{
    /** @param list<lowercase-string> $types allowed file extensions, e.g. `['pdf']`; empty allows all */
    public function __construct(
        /** Media category the media pool opens in. */
        public readonly ?int $categoryId = null,
        public readonly array $types = [],
    ) {
        parent::__construct('pick-media', new Translatable('form_media_open'), 'rex-icon-open-mediapool');
    }

    #[Override]
    public function schemes(): array
    {
        return ['media'];
    }

    #[Override]
    public function modeLabel(): Translatable
    {
        return new Translatable('form_link_media');
    }

    #[Override]
    public function isAllowed(): bool
    {
        $user = Core::getUser();

        return null !== $user && $user->getComplexPerm('media')->hasMediaPerm();
    }

    #[Override]
    public function options(string $value): array
    {
        return [
            'category' => $this->categoryId,
            'types' => $this->types,
        ];
    }

    #[Override]
    public function describe(string $value): ?string
    {
        $title = Link::parse($value)?->getMedia()->title ?? '';

        return '' === $title ? null : $title;
    }

    #[Override]
    public function validate(string $value): void
    {
        $link = Link::parse($value);

        if (null === $link || LinkType::Media !== $link->type) {
            throw new InvalidValueException(new Translatable('form_invalid_link'));
        }

        $media = $link->getMedia() ?? throw new InvalidValueException(new Translatable('form_media_not_found'));

        if ($this->types && !in_array(strtolower($media->getExtension()), $this->types, true)) {
            throw new InvalidValueException(new Translatable('form_media_invalid_type', implode(', ', $this->types)));
        }
    }
}
