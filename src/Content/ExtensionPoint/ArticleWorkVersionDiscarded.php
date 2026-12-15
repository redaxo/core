<?php

namespace Redaxo\Core\Content\ExtensionPoint;

use Redaxo\Core\Content\Article;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * Dispatched after the changes of the working version of an article have been discarded, so after it has taken over
 * the content of the live revision again.
 *
 * @extends ExtensionPoint<null>
 */
final class ArticleWorkVersionDiscarded extends ExtensionPoint
{
    public function __construct(
        public readonly Article $article,
    ) {
        parent::__construct(self::class, null, readonly: true);
    }
}
