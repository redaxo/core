<?php

namespace Redaxo\Core\Tests\ExtensionPoint\Fixtures;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * @internal
 * @extends ExtensionPoint<string>
 */
final class NamedExtensionPointFixture extends ExtensionPoint
{
    public const string NAME = 'TEST_NAMED_EP';

    public function __construct(string $subject)
    {
        parent::__construct(self::NAME, $subject);
    }
}
