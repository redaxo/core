<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** @internal */
final class rex_api_content_copy_test extends TestCase
{
    private const int SOURCE_CLANG = 1;

    private int $targetClang;
    private int $articleId;
    private int $roleId;
    /** @var array{allowed: int, forbidden: int} */
    private array $moduleIds;
    private ?rex_user $user;
    /** @var array<mixed> */
    private array $request;

    protected function setUp(): void
    {
        $this->user = rex::getUser();
        $this->request = $_REQUEST;

        $code = 'test_' . uniqid();
        rex_clang_service::addCLang($code, 'test', 99);
        $this->targetClang = $this->fetchId('clang', 'code', $code);

        $name = 'rex_api_content_copy_test ' . uniqid();
        rex_article_service::addArticle(['name' => $name, 'category_id' => 0, 'priority' => 1, 'template_id' => 0]);
        $this->articleId = $this->fetchId('article', 'name', $name);

        $this->moduleIds = [
            'allowed' => $this->addModule('Allowed module'),
            'forbidden' => $this->addModule('Forbidden <module>'),
        ];

        $this->roleId = (int) rex_sql::factory()
            ->setTable(rex::getTable('user_role'))
            ->setValue('name', 'test')
            ->setArrayValue('perms', [
                rex_perm::GENERAL => null,
                rex_perm::OPTIONS => '|copyContent[]|version[live_version]|',
                rex_perm::EXTRAS => null,
                'clang' => rex_complex_perm::ALL,
                'structure' => rex_complex_perm::ALL,
                'modules' => '|' . $this->moduleIds['allowed'] . '|',
            ])
            ->addGlobalCreateFields()
            ->addGlobalUpdateFields()
            ->insert()
            ->getLastId();
    }

    protected function tearDown(): void
    {
        $_REQUEST = $this->request;
        rex::setProperty('user', $this->user);

        foreach (['article_slice' => 'article_id', 'article' => 'id'] as $table => $column) {
            rex_sql::factory()->setTable(rex::getTable($table))->setWhere([$column => $this->articleId])->delete();
        }
        rex_article_cache::delete($this->articleId);

        foreach ($this->moduleIds as $moduleId) {
            rex_sql::factory()->setTable(rex::getTable('module'))->setWhere(['id' => $moduleId])->delete();
        }
        rex_sql::factory()->setTable(rex::getTable('user_role'))->setWhere(['id' => $this->roleId])->delete();

        rex_clang_service::deleteCLang($this->targetClang);
    }

    /**
     * @param list<'allowed'|'forbidden'> $source
     * @param list<'allowed'|'forbidden'> $target
     * @param list<'allowed'|'forbidden'> $expected
     */
    #[DataProvider('provideCopy')]
    public function testCopy(array $source, array $target, bool $overwrite, bool $admin, array $expected): void
    {
        $this->addSlices(self::SOURCE_CLANG, $source);
        $this->addSlices($this->targetClang, $target);

        self::assertTrue($this->copy($overwrite, $admin)->isSuccessfull());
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
        $this->addSlices(self::SOURCE_CLANG, $source);
        $this->addSlices($this->targetClang, $target);

        try {
            $this->copy($overwrite, false);
            self::fail('Expected exception was not thrown');
        } catch (rex_api_exception $exception) {
            self::assertStringContainsString('Forbidden &lt;module&gt;', $exception->getMessage());
            self::assertStringNotContainsString('Allowed module', $exception->getMessage());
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

    private function copy(bool $overwrite, bool $admin): rex_api_result
    {
        rex::setProperty('user', new rex_user(rex_sql::factory()->setQuery(
            "SELECT 1 AS id, 'test' AS login, ? AS admin, ? AS role",
            [(int) $admin, $this->roleId],
        )));

        $_REQUEST = [
            'article_id' => $this->articleId,
            'clang_a' => self::SOURCE_CLANG,
            'clang_b' => $this->targetClang,
            'overwrite' => $overwrite,
        ];

        $api = new class extends rex_api_content_copy {
            public function __construct()
            {
                parent::__construct();
            }
        };

        return $api->execute();
    }

    private function addModule(string $name): int
    {
        return (int) rex_sql::factory()
            ->setTable(rex::getTable('module'))
            ->setValues(['name' => $name, 'input' => '', 'output' => ''])
            ->addGlobalCreateFields()
            ->addGlobalUpdateFields()
            ->insert()
            ->getLastId();
    }

    /** @param list<'allowed'|'forbidden'> $modules */
    private function addSlices(int $clangId, array $modules): void
    {
        foreach ($modules as $module) {
            rex_content_service::addSlice($this->articleId, $clangId, 1, $this->moduleIds[$module]);
        }
    }

    /** @return list<string> */
    private function getTargetModules(): array
    {
        $rows = rex_sql::factory()->getArray(
            'SELECT module_id FROM ' . rex::getTable('article_slice') . ' WHERE article_id = ? AND clang_id = ? ORDER BY priority',
            [$this->articleId, $this->targetClang],
        );

        return array_map(fn (array $row) => (string) array_search((int) $row['module_id'], $this->moduleIds, true), $rows);
    }

    /** @param non-empty-string $table */
    private function fetchId(string $table, string $column, string $value): int
    {
        $sql = rex_sql::factory()->setQuery('SELECT id FROM ' . rex::getTable($table) . ' WHERE ' . $column . ' = ?', [$value]);

        return (int) $sql->getValue('id');
    }
}
