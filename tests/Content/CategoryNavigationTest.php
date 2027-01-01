<?php

namespace Redaxo\Core\Tests\Content;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\Category;
use Redaxo\Core\Content\CategoryHandler;
use Redaxo\Core\Content\CategoryNavigation;
use Redaxo\Core\Exception\LogicException;

/** @internal */
final class CategoryNavigationTest extends TestCase
{
    /** @var list<int> */
    private array $createdCategories = [];

    #[Override]
    protected function tearDown(): void
    {
        // On an empty database the first created category gets id 1, which is the default start/notfound article
        $startArticleId = Article::getSiteStartArticleId();
        $notfoundArticleId = Article::getNotfoundArticleId();
        Article::setSiteStartArticleId(0);
        Article::setNotfoundArticleId(0);

        try {
            foreach (array_reverse($this->createdCategories) as $id) {
                CategoryHandler::delete($id);
            }
        } finally {
            $this->createdCategories = [];
            Article::setSiteStartArticleId($startArticleId);
            Article::setNotfoundArticleId($notfoundArticleId);
        }
    }

    public function testContruct(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIsOrContains('Base class ' . CategoryNavigation::class . ' must be instantiated via ' . CategoryNavigation::class . '::factory().');

        new CategoryNavigation();
    }

    public function testFactory(): void
    {
        $nav = CategoryNavigation::factory();

        self::assertInstanceOf(CategoryNavigation::class, $nav); // @phpstan-ignore-line
    }

    #[DoesNotPerformAssertions]
    public function testConstructAnonymousClass(): void
    {
        // no exception
        new class extends CategoryNavigation {};
    }

    #[DataProvider('provideCallbackClass')]
    public function testCallbackClass(string $liClass, string $aClass, callable $modify): void
    {
        $categoryId = $this->addCategory(null);
        $childId = $this->addCategory($categoryId);

        Article::setCurrentId($categoryId);

        $nav = CategoryNavigation::factory();
        $nav->setLinkClasses(['link']);
        $nav->addCallback(static function (Category $category, int $depth, array &$li, array &$a) use ($modify): bool {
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
            $li['class'] = ['foo'];
            $a['class'] = ['bar'];
        }];
        yield 'string' => ['foo ', 'bar ', static function (array &$li, array &$a): void {
            $li['class'] = 'foo';
            $a['class'] = 'bar';
        }];
        yield 'removed' => ['', '', static function (array &$li, array &$a): void {
            unset($li['class'], $a['class']);
        }];
    }

    private function addCategory(?int $parentId): int
    {
        $id = CategoryHandler::add(['parent_id' => $parentId, 'name' => 'navigation test ' . uniqid()])->id;
        $this->createdCategories[] = $id;

        return $id;
    }
}
