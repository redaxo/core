<?php

namespace Redaxo\Core\MediaPool\ExtensionPoint;

use Redaxo\Core\Exception\LogicException;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\MediaPool\MediaHandler;

use function array_key_exists;
use function sprintf;

/**
 * Conditions of the media list ({@see MediaHandler::getList()} and `countKinds()`), so the list, its page count and
 * the counts per kind match. Extensions read their own keys of `$filter`, e.g. from `getList(['tag' => 'nature'])` or
 * from `media_filter[tag]=nature` in the media pool, and add a condition for them:
 *
 *     Extension::register(MediaListFilter::class, static function (MediaListFilter $ep): void {
 *         if (is_string($tag = $ep->filter['tag'] ?? null)) {
 *             $ep->where('EXISTS (SELECT 1 FROM rex_media_tag t WHERE t.media_id = m.id AND t.tag = :tag)', ['tag' => $tag]);
 *         }
 *     });
 *
 * The conditions can use the columns of `rex_media AS m` and `rex_media_translation AS l` (current language); further
 * tables are best queried by `EXISTS`, so a medium is listed once.
 *
 * @extends ExtensionPoint<null>
 */
final class MediaListFilter extends ExtensionPoint
{
    /** @var list<string> */
    private array $conditions = [];

    /** @var array<string, scalar|null> */
    private array $params = [];

    public function __construct(
        /** @var array<string, mixed> the filter of the list, the values of further keys are `int|string|list<int|string>|null` */
        public readonly array $filter,
    ) {
        parent::__construct(self::class, null, readonly: true);
    }

    /**
     * Adds a condition the media of the list have to meet.
     *
     * @param string $condition SQL condition, values only as named parameters
     * @param array<string, scalar|null> $params the named parameters of the condition, best prefixed with the name of the addon
     */
    public function where(string $condition, array $params = []): void
    {
        foreach ($params as $name => $value) {
            if (array_key_exists($name, $this->params)) {
                throw new LogicException(sprintf('The parameter "%s" of the media list is already used.', $name));
            }
            $this->params[$name] = $value;
        }
        $this->conditions[] = '(' . $condition . ')';
    }

    /**
     * @internal
     *
     * @return list<string>
     */
    public function getConditions(): array
    {
        return $this->conditions;
    }

    /**
     * @internal
     *
     * @return array<string, scalar|null>
     */
    public function getQueryParams(): array
    {
        return $this->params;
    }
}
