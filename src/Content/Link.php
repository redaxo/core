<?php

namespace Redaxo\Core\Content;

use Redaxo\Core\Form\Field\Url;
use Redaxo\Core\Form\Reference;
use Redaxo\Core\MediaPool\Media;

use function explode;
use function filter_var;
use function preg_match;
use function preg_replace;
use function strlen;
use function strtolower;
use function substr;
use function trim;

use const FILTER_FLAG_EMAIL_UNICODE;
use const FILTER_VALIDATE_EMAIL;
use const FILTER_VALIDATE_URL;

/**
 * A link value as stored by a {@see Url} field with pick actions, split into its parts.
 *
 * Supported are `redaxo://5` (article, optionally with `#anchor`), `media://file.pdf`, `http(s)://…`, `/path`,
 * `mailto:…`, `tel:…` and `#anchor`; everything else, e.g. `javascript:`, is rejected.
 *
 * It does not build URLs: how a value is output is up to the project (its rewriter, own code …), e.g.
 *
 * ```php
 * $link = Link::parse($this->link);
 * $href = match ($link?->type) {
 *     LinkType::Article => $link->getArticle()?->getUrl(),
 *     LinkType::Media => $link->getMedia()?->getUrl(),
 *     null => null,
 *     default => $link->value,
 * };
 * ```
 */
final readonly class Link
{
    private function __construct(
        public LinkType $type,
        /** The normalized value, e.g. `redaxo://5#top` or `tel:+4930123456`. */
        public string $value,
        /** Article id of a {@see LinkType::Article} link. */
        public ?int $articleId = null,
        /** File name of a {@see LinkType::Media} link. */
        public ?string $fileName = null,
        /** Fragment without `#`, e.g. the anchor on the linked article. */
        public ?string $fragment = null,
    ) {}

    /** Returns the link of the given value, `null` if it is empty, malformed or uses an unsupported scheme. */
    public static function parse(?string $value): ?self
    {
        $value = trim($value ?? '');

        if ('' === $value) {
            return null;
        }

        $fragment = '(?:#(?<fragment>[^\s#]+))?';

        if (preg_match('@^redaxo://(?<id>[1-9]\d*)' . $fragment . '$@i', $value, $match)) {
            $fragment = $match['fragment'] ?? null;

            return new self(LinkType::Article, 'redaxo://' . $match['id'] . (null === $fragment ? '' : '#' . $fragment), articleId: (int) $match['id'], fragment: $fragment);
        }

        if (preg_match('@^media://(?<file>[^\s/\\\\?#]+)' . $fragment . '$@i', $value, $match)) {
            $fragment = $match['fragment'] ?? null;

            return new self(LinkType::Media, 'media://' . $match['file'] . (null === $fragment ? '' : '#' . $fragment), fileName: $match['file'], fragment: $fragment);
        }

        if (preg_match('@^#(?<fragment>[^\s#]+)$@', $value, $match)) {
            return new self(LinkType::Anchor, $value, fragment: $match['fragment']);
        }

        if (preg_match('@^mailto:(?<address>[^?]+)(?<query>\?.*)?$@is', $value, $match)) {
            foreach (explode(',', $match['address']) as $address) {
                if (false === filter_var(trim($address), FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE)) {
                    return null;
                }
            }

            return new self(LinkType::Email, 'mailto:' . $match['address'] . ($match['query'] ?? ''));
        }

        if (preg_match('@^tel:(?<number>.+)$@is', $value, $match)) {
            // spaces and slashes are common in written numbers, but no valid visual separators of tel URIs
            $number = (string) preg_replace('@[\s/]+@', '', $match['number']);

            return preg_match('@^\+?\d[\d\-.()]*$@', $number) ? new self(LinkType::Phone, 'tel:' . $number) : null;
        }

        if (preg_match('@^(?<scheme>https?)://@i', $value, $match)) {
            if (false === filter_var($value, FILTER_VALIDATE_URL)) {
                return null;
            }

            return new self(LinkType::Url, strtolower($match['scheme']) . substr($value, strlen($match['scheme'])));
        }

        if (preg_match('@^/(?!/)\S*$@', $value) && false !== filter_var('http://localhost' . $value, FILTER_VALIDATE_URL)) {
            return new self(LinkType::Path, $value);
        }

        return null;
    }

    public function getArticle(?int $languageId = null): ?Article
    {
        return null === $this->articleId ? null : Article::get($this->articleId, $languageId);
    }

    public function getMedia(): ?Media
    {
        return null === $this->fileName ? null : Media::get($this->fileName);
    }

    /**
     * The item the link refers to, for the usage list of articles and media.
     *
     * @internal
     */
    public function reference(): ?Reference
    {
        return match (true) {
            null !== $this->articleId => Reference::article($this->articleId),
            null !== $this->fileName => Reference::media($this->fileName),
            default => null,
        };
    }
}
