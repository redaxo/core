<?php

namespace Redaxo\Core\Tests\Content\ApiFunction;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\ApiFunction\Exception\ApiFunctionException;
use Redaxo\Core\ApiFunction\Result;
use Redaxo\Core\Content\ApiFunction\ContentCopy;
use Redaxo\Core\Content\ArticleCache;
use Redaxo\Core\Content\ArticleHandler;
use Redaxo\Core\Content\ContentHandler;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Fixtures\TestModule1;
use Redaxo\Core\Language\Language;
use Redaxo\Core\Language\LanguageHandler;
use Redaxo\Core\Security\ComplexPermission;
use Redaxo\Core\Security\Permission;
use Redaxo\Core\Security\User;
use Redaxo\Core\Security\UserRole;
use Redaxo\Core\Tests\Content\Fixtures\TestFieldsModule;
use ReflectionClass;

use function array_search;
use function uniqid;

/** @internal */
final class ContentCopyTest extends TestCase
{
    private const int SOURCE_LANGUAGE = 1;
    private const array MODULES = ['allowed' => 'testmodule1', 'forbidden' => 'test_fields'];

    private int $targetLanguageId;
    private int $articleId;
    private int $roleId;
    private int $userId;
    private ?User $user;
    /** @var array<mixed> */
    private array $request;

    #[Override]
    protected function setUp(): void
    {
        $this->user = Core::getUser();
        $this->request = $_REQUEST;

        // inserted directly, since LanguageHandler clears the instance pools, which are filled by data providers of other tests
        $this->targetLanguageId = Sql::factory()
            ->setTable('rex_language')
            ->setValues(['code' => 'test', 'name' => 'test', 'priority' => 99, 'status' => 1])
            ->insert()
            ->getLastId();
        $this->reloadLanguages();

        $this->articleId = ArticleHandler::add(['name' => 'content copy test', 'category_id' => null])->id;

        $this->roleId = Sql::factory()
            ->setTable('rex_user_role')
            ->setValue('name', 'test')
            ->setArrayValue('perms', [
                Permission::GENERAL => null,
                Permission::OPTIONS => '|copyContent[]|',
                Permission::EXTRAS => null,
                'language' => ComplexPermission::ALL,
                'structure' => ComplexPermission::ALL,
                'modules' => '|' . self::MODULES['allowed'] . '|',
            ])
            ->addGlobalCreateFields()
            ->addGlobalUpdateFields()
            ->insert()
            ->getLastId();

        $this->userId = Sql::factory()
            ->setTable('rex_user')
            ->setValues(['login' => 'test_' . uniqid(), 'status' => 1])
            ->addGlobalCreateFields()
            ->addGlobalUpdateFields()
            ->insert()
            ->getLastId();
        UserRole::setForUser($this->userId, [$this->roleId]);
    }

    #[Override]
    protected function tearDown(): void
    {
        $_REQUEST = $this->request;
        Core::setUser($this->user);

        // the translations, slices and role assignments are removed by the foreign keys
        foreach (['rex_article' => $this->articleId, 'rex_user' => $this->userId, 'rex_user_role' => $this->roleId] as $table => $id) {
            Sql::factory()->setTable($table)->setWhere(['id' => $id])->delete();
        }
        ArticleCache::delete($this->articleId);

        User::clearInstance($this->userId);

        Sql::factory()->setTable('rex_language')->setWhere(['id' => $this->targetLanguageId])->delete();
        $this->reloadLanguages();
    }

    /**
     * @param list<'allowed'|'forbidden'> $source
     * @param list<'allowed'|'forbidden'> $target
     * @param list<'allowed'|'forbidden'> $expected
     */
    #[DataProvider('provideCopy')]
    public function testCopy(array $source, array $target, bool $overwrite, bool $admin, array $expected): void
    {
        $this->addSlices(self::SOURCE_LANGUAGE, $source);
        $this->addSlices($this->targetLanguageId, $target);

        self::assertTrue($this->copy($overwrite, $admin)->succeeded);
        self::assertSame($expected, $this->getTargetModules());
    }

    /** @return iterable<string, array{list<'allowed'|'forbidden'>, list<'allowed'|'forbidden'>, bool, bool, list<'allowed'|'forbidden'>}> */
    public static function provideCopy(): iterable
    {
        yield 'allowed modules only' => [['allowed'], ['allowed'], false, false, ['allowed', 'allowed']];
        yield 'allowed modules only, overwrite' => [['allowed'], ['allowed'], true, false, ['allowed']];
        yield 'forbidden module in target is kept' => [['allowed'], ['forbidden'], false, false, ['forbidden', 'allowed']];
        yield 'admin' => [['forbidden'], ['forbidden', 'allowed'], true, true, ['forbidden']];
    }

    /**
     * @param list<'allowed'|'forbidden'> $source
     * @param list<'allowed'|'forbidden'> $target
     */
    #[DataProvider('provideCopyWithMissingModulePerm')]
    public function testCopyWithMissingModulePerm(array $source, array $target, bool $overwrite): void
    {
        $this->addSlices(self::SOURCE_LANGUAGE, $source);
        $this->addSlices($this->targetLanguageId, $target);

        try {
            $this->copy($overwrite, false);
            self::fail('Expected exception was not thrown');
        } catch (ApiFunctionException $exception) {
            self::assertStringContainsString(TestFieldsModule::name(), $exception->getMessage());
            self::assertStringNotContainsString(TestModule1::name(), $exception->getMessage());
        }

        self::assertSame($target, $this->getTargetModules());
    }

    /** @return iterable<string, array{list<'allowed'|'forbidden'>, list<'allowed'|'forbidden'>, bool}> */
    public static function provideCopyWithMissingModulePerm(): iterable
    {
        yield 'forbidden module in source' => [['allowed', 'forbidden'], ['allowed'], false];
        yield 'forbidden module in source, overwrite' => [['allowed', 'forbidden'], ['allowed'], true];
        yield 'forbidden module in target, overwrite' => [['allowed'], ['allowed', 'forbidden'], true];
    }

    private function copy(bool $overwrite, bool $admin): Result
    {
        Sql::factory()->setTable('rex_user')->setWhere(['id' => $this->userId])->setValue('admin', (int) $admin)->update();
        Core::setUser(User::fromSql(Sql::factory()->setQuery(
            'SELECT * FROM rex_user WHERE id = ?',
            [$this->userId],
        )));

        $_REQUEST = [
            'article_id' => $this->articleId,
            'language_a' => self::SOURCE_LANGUAGE,
            'language_b' => $this->targetLanguageId,
            'overwrite' => $overwrite,
        ];

        return new ReflectionClass(ContentCopy::class)->newInstanceWithoutConstructor()->execute();
    }

    /** @param list<'allowed'|'forbidden'> $modules */
    private function addSlices(int $languageId, array $modules): void
    {
        foreach ($modules as $module) {
            ContentHandler::addSlice($this->articleId, $languageId, 1, self::MODULES[$module], ['headline' => 'foo']);
        }
    }

    private function reloadLanguages(): void
    {
        LanguageHandler::generateCache();
        Language::reset();
    }

    /** @return list<string> */
    private function getTargetModules(): array
    {
        $rows = Sql::factory()->getArray(
            'SELECT module FROM rex_article_slice WHERE article_id = ? AND language_id = ? ORDER BY priority',
            [$this->articleId, $this->targetLanguageId],
        );

        return array_map(static fn (array $row) => (string) array_search($row['module'], self::MODULES, true), $rows);
    }
}
