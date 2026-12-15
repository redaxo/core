<?php

namespace Redaxo\Core\Content\ExtensionPoint;

use Redaxo\Core\Content\Article;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * Dispatched after the working version of an article has been published, so after the live revision has taken over
 * its content.
 *
 * @extends ExtensionPoint<null>
 */
final class ArticleWorkVersionPublished extends ExtensionPoint
{
    public function __construct(
        public readonly Article $article,
    ) {
        parent::__construct(self::class, null, readonly: true);
    }
}
