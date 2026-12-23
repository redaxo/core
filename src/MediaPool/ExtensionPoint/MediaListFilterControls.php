<?php

namespace Redaxo\Core\MediaPool\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * Controls for further filters of the media list ({@see MediaListFilter}), placed in the search form next to the sort
 * order. A control sends its value as `media_filter[<key>]`, one string per key; the media pool keeps the values of
 * `media_filter` in its links and forms, and the controls follow these in the form, so their values replace the kept
 * ones. An empty value removes the filter.
 *
 *     Extension::register(MediaListFilterControls::class, static function (MediaListFilterControls $ep): string {
 *         return $ep->subject . (string) new SelectInput('media_filter[tag]', $tags, $ep->values['tag'] ?? '',
 *             attributes: new HtmlAttributes(['data-rex-autosubmit' => true, 'aria-label' => 'Tag']))->render();
 *     });
 *
 * @extends ExtensionPoint<string>
 */
final class MediaListFilterControls extends ExtensionPoint
{
    public function __construct(
        /** @var array<string, string> the current values of `media_filter`, keyed by filter */
        public readonly array $values,
        string $controls = '',
    ) {
        parent::__construct(self::class, $controls);
    }
}
