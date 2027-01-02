<?php

namespace Redaxo\Core\Tests\Content\Fixtures;

use Override;
use Redaxo\Core\Content\AsModule;
use Redaxo\Core\Content\Module;
use Redaxo\Core\Form\Field\Text;

#[AsModule('test_hooks', 'Test Hooks')]
final class TestHooksModule extends Module
{
    /** @var list<array{int, string}> slice id and slug of the saved slices */
    public static array $saved = [];

    #[Text('Title')]
    public string $title = '';

    #[Text('Slug')]
    public string $slug = '';

    /** @return list<array{int, string}> */
    public static function savedSlices(): array
    {
        return self::$saved;
    }

    #[Override]
    public function output(): string
    {
        return '';
    }

    #[Override]
    public function beforeSave(): void
    {
        $this->slug = strtolower($this->title);
    }

    #[Override]
    public function afterSave(): void
    {
        self::$saved[] = [$this->slice->id, $this->slug];
    }
}
