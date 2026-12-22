<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\TestCase;

/** @internal */
final class rex_navigation_test extends TestCase
{
    /** @var list<int> */
    private array $createdCategories = [];

    protected function tearDown(): void
    {
        // On an empty database the first created category gets id 1, which is the default start/notfound article
        $structure = rex_addon::get('structure');
        $startArticleId = rex_article::getSiteStartArticleId();
        $notfoundArticleId = rex_article::getNotfoundArticleId();
        $structure->setProperty('start_article_id', 0);
        $structure->setProperty('notfound_article_id', 0);

        try {
            foreach (array_reverse($this->createdCategories) as $id) {
                rex_category_service::deleteCategory($id);
            }
        } finally {
            $this->createdCategories = [];
            $structure->setProperty('start_article_id', $startArticleId);
            $structure->setProperty('notfound_article_id', $notfoundArticleId);
        }
    }

    public function testContruct(): void
    {
        $this->expectException(rex_exception::class);
        $this->expectExceptionMessageMatches('/^Base class rex_navigation must be instantiated via rex_navigation::factory\(\)\.$/');

        new rex_navigation();
    }

    public function testFactory(): void
    {
        $nav = rex_navigation::factory();

        self::assertInstanceOf(rex_navigation::class, $nav);
    }

    #[DoesNotPerformAssertions]
    public function testConstructAnonymousClass(): void
    {
        // no exception
        new class extends rex_navigation {};
    }

    /** @param callable(array<string, mixed>&, array<string, mixed>&): void $modify */
    #[DataProvider('provideCallbackClass')]
    public function testCallbackClass(string $liClass, string $aClass, callable $modify): void
    {
        $categoryId = $this->addCategory(0);
        $childId = $this->addCategory($categoryId);

        $nav = rex_navigation::factory();
        $nav->setLinkClasses(['link']);
        $nav->addCallback(static function (rex_category $category, int $depth, array &$li, array &$a) use ($modify): bool {
            $modify($li, $a);
            return true;
        });
        $html = $nav->get($categoryId, 1);

        self::assertStringContainsString('<li class="' . $liClass . 'rex-article-' . $childId . ' rex-normal">', $html);
        self::assertStringContainsString(' class="' . $aClass . 'link"', $html);
    }

    /** @return iterable<string, array{string, string, callable}> */
    public static function provideCallbackClass(): iterable
    {
        yield 'array' => ['foo ', 'bar ', static function (array &$li, array &$a): void {
            $li['class'][] = 'foo';
            $a['class'][] = 'bar';
        }];
        yield 'string' => ['foo ', 'bar ', static function (array &$li, array &$a): void {
            $li['class'] = 'foo';
            $a['class'] = 'bar';
        }];
        yield 'removed' => ['', '', static function (array &$li, array &$a): void {
            unset($li['class'], $a['class']);
        }];
    }

    private function addCategory(int $parentId): int
    {
        $name = 'rex_navigation_test ' . uniqid();
        rex_category_service::addCategory($parentId, ['catname' => $name, 'catpriority' => 1]);

        $sql = rex_sql::factory()->setQuery('SELECT id FROM ' . rex::getTable('article') . ' WHERE name = ? AND clang_id = 1', [$name]);
        $id = (int) $sql->getValue('id');
        $this->createdCategories[] = $id;

        return $id;
    }
}
