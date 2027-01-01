<?php

namespace Redaxo\Core\Tests\Security;

use Override;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Security\BackendLogin;
use Redaxo\Core\Security\Login;

/** @internal */
final class BackendLoginTest extends TestCase
{
    private const LOGIN = 'testusr';
    private const PASSWORD = 'test1234';

    #[Override]
    protected function setUp(): void
    {
        $adduser = Sql::factory();
        $adduser->setTable('rex_user');
        $adduser->setValue('name', 'test user');
        $adduser->setValue('login', self::LOGIN);
        $adduser->setValue('password', $psw = Login::passwordHash(self::PASSWORD));
        $adduser->setDateTimeValue('password_changed', time());
        $adduser->setArrayValue('previous_passwords', BackendLogin::getPasswordPolicy()->updatePreviousPasswords(null, $psw));
        $adduser->setValue('status', '1');
        $adduser->setValue('login_tries', '0');
        $adduser->addGlobalCreateFields();
        $adduser->addGlobalUpdateFields();
        $adduser->insert();
    }

    #[Override]
    protected function tearDown(): void
    {
        $deleteuser = Sql::factory();
        $deleteuser->setQuery("DELETE FROM rex_user WHERE login = '" . self::LOGIN . "' LIMIT 1");
    }

    public function testSuccessfullLogin(): void
    {
        $login = new BackendLogin();
        $login->setLogin(self::LOGIN, self::PASSWORD);
        self::assertTrue($login->checkLogin());
        self::assertNotNull($this->getPasswordLastUsed());
    }

    public function testFailedLogin(): void
    {
        $login = new BackendLogin();
        $login->setLogin(self::LOGIN, 'somethingwhichisnotcorrect');
        self::assertFalse($login->checkLogin());
        self::assertNull($this->getPasswordLastUsed());
    }

    /** Test if a login is allowed after one failure before. */
    public function testSuccessfullReLogin(): void
    {
        $login = new BackendLogin();

        $login->setLogin(self::LOGIN, 'somethingwhichisnotcorrect');
        self::assertFalse($login->checkLogin());

        $login->setLogin(self::LOGIN, self::PASSWORD);
        self::assertTrue($login->checkLogin());
    }

    /** After LOGIN_TRIES requests, the account should be not accessible for RELOGIN_DELAY seconds. */
    public function testSuccessfullReLoginAfterLoginTriesSeconds(): void
    {
        $login = new BackendLogin();
        $tries = BackendLogin::getLoginPolicy()->maxTriesUntilDelay;

        for ($i = 0; $i < $tries; ++$i) {
            $login->setLogin(self::LOGIN, 'somethingwhichisnotcorrect');
            self::assertFalse($login->checkLogin());
        }

        // we need to re-create login-objects because the time component is static in their sql queries
        $login = new BackendLogin();
        $login->setLogin(self::LOGIN, self::PASSWORD);
        self::assertFalse($login->checkLogin(), 'account locked after fast login attempts');

        sleep(1);

        $login = new BackendLogin();
        $login->setLogin(self::LOGIN, self::PASSWORD);
        self::assertFalse($login->checkLogin(), 'even seconds later account is locked');

        sleep(BackendLogin::getLoginPolicy()->reloginDelay + 1);

        $login = new BackendLogin();
        $login->setLogin(self::LOGIN, self::PASSWORD);
        self::assertTrue($login->checkLogin(), 'after waiting the account should be unlocked');
    }

    public function testLogout(): void
    {
        $login = new BackendLogin();
        $login->setLogin(self::LOGIN, self::PASSWORD);
        self::assertTrue($login->checkLogin());
        $login->setLogout(true);
        self::assertFalse($login->checkLogin());
    }

    private function getPasswordLastUsed(): ?string
    {
        $sql = Sql::factory();
        $sql->setQuery('SELECT password_last_used FROM rex_user WHERE login = ?', [self::LOGIN]);

        return $sql->getNullableStringValue('password_last_used');
    }
}
