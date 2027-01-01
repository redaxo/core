<?php

namespace Redaxo\Core\Security;

use DateTimeImmutable;
use Override;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Exception\LogicException;
use Redaxo\Core\ExtensionPoint\AsExtension;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Response;
use Redaxo\Core\Http\Session;
use Redaxo\Core\Security\ExtensionPoint\SessionRegenerated;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Util\Type;
use SensitiveParameter;
use Symfony\Component\HttpFoundation\Session\Attribute\AttributeBagInterface;

use function assert;

use const PHP_SESSION_ACTIVE;

/**
 * @method User|null getUser()
 * @method User|null getImpersonator()
 *
 * @final
 */
class BackendLogin extends Login
{
    public const string SYSTEM_ID = 'backend_login';
    public const string SESSION_STAY_LOGGED_IN = 'stay_logged_in';

    private const string SESSION_PASSWORD_CHANGE_REQUIRED = 'password_change_required';

    /** Policy for the login itself, e.g. how many tries are allowed. */
    public static ?LoginPolicy $loginPolicy = null;

    /** Policy for the passwords of backend users. */
    public static ?BackendPasswordPolicy $passwordPolicy = null;

    /** Policy for the lifetime of a backend session. */
    public static ?SessionPolicy $sessionPolicy = null;

    private static ?string $legacySha1Hash = null;

    private static ?self $current = null;

    private readonly string $tableName;
    private ?string $passkey = null;
    private bool $stayLoggedIn = false;

    public function __construct()
    {
        parent::__construct();

        $tableName = 'rex_user';
        $this->systemId = self::SYSTEM_ID;
        $sessionPolicy = self::getSessionPolicy();
        $this->sessionDuration = $sessionPolicy->duration;
        $this->sessionMaxOverallDuration = $sessionPolicy->maxOverallDuration;
        $qry = 'SELECT * FROM ' . $tableName;
        $this->userQuery = $qry . ' WHERE id = :id AND status = 1';
        $this->impersonateQuery = $qry . ' WHERE id = :id';

        $loginPolicy = self::getLoginPolicy();

        // XXX because with concat the time into the sql query, users of this class should use checkLogin() immediately after creating the object.
        $qry .= ' WHERE
            status = 1
            AND login = :login
            AND login_tries < ' . $loginPolicy->maxTriesUntilBlock . '
            AND (
                login_tries < ' . $loginPolicy->maxTriesUntilDelay . '
                OR
                login_tries >= ' . $loginPolicy->maxTriesUntilDelay . ' AND lasttrydate < "' . Sql::datetime(time() - $loginPolicy->reloginDelay) . '"
            )';

        if ($blockAccountAfter = self::getPasswordPolicy()->blockAccountAfter) {
            $datetime = new DateTimeImmutable()->sub($blockAccountAfter);
            // A password_changed of NULL fails this comparison, so an account whose password change was
            // never recorded stays blocked.
            $qry .= ' AND password_changed > "' . $datetime->format(Sql::FORMAT_DATETIME) . '"';
        }

        $this->loginQuery = $qry;

        $this->tableName = $tableName;
    }

    public function setPasskey(?string $data): void
    {
        $this->passkey = $data;
    }

    public function setStayLoggedIn(bool $stayLoggedIn = false): void
    {
        if (!self::getLoginPolicy()->stayLoggedInEnabled) {
            $stayLoggedIn = false;
        }

        $this->stayLoggedIn = $stayLoggedIn;
    }

    #[Override]
    public function checkLogin(): bool
    {
        $sql = Sql::factory();
        $userId = $this->getSessionVar(Login::SESSION_USER_ID);
        $cookiename = self::getStayLoggedInCookieName();
        $loggedInViaCookie = false;

        if ($cookiekey = Request::cookie($cookiename, 'string', null)) {
            if (!$userId) {
                $sql->setQuery('
                    SELECT id, password
                    FROM rex_user user
                    JOIN rex_user_session ON user.id = user_id
                    WHERE cookie_key = ?
                    LIMIT 1
                ', [$cookiekey]);
                if (1 == $sql->getRows()) {
                    $this->setSessionVar(Login::SESSION_USER_ID, $sql->getIntValue('id'));
                    $this->setSessionVar(Login::SESSION_PASSWORD, $sql->getNullableStringValue('password'));
                    self::setStayLoggedInCookie($cookiekey);
                    $loggedInViaCookie = true;
                } else {
                    self::deleteStayLoggedInCookie();
                    $cookiekey = null;
                }
            }
            $this->setSessionVar(Login::SESSION_LAST_ACTIVITY, time());
        }

        if ($this->passkey) {
            $webauthn = new WebAuthn();
            $result = $webauthn->processGet($this->passkey);

            if ($result) {
                [$this->passkey, $user] = $result;
                $this->setSessionVar(self::SESSION_USER_ID, $user->id);
                $this->setSessionVar(self::SESSION_PASSWORD, null);
                $this->setSessionVar(self::SESSION_START_TIME, time());
                $this->setSessionVar(self::SESSION_LAST_ACTIVITY, time());
                $this->userLogin = null;
            } else {
                $this->message = I18n::msg('login_error');
                $this->passkey = null;
            }
        }

        $check = parent::checkLogin();

        if ($check) {
            // gelungenen versuch speichern | login_tries = 0
            if ('' != $this->userLogin || !$userId) {
                self::regenerateSessionId();
                $params = [];
                $add = '';
                $password = $this->user->getValue('password');
                if ($password && $this->userLogin && $this->userPassword && self::passwordNeedsRehash($password)) {
                    $add .= 'password = ?, ';
                    $params[] = $password = self::passwordHash($this->userPassword);
                }
                if ($this->userLogin) {
                    $add .= 'password_last_used = ?, ';
                    $params[] = Sql::datetime();
                }
                array_push($params, Sql::datetime(), Sql::datetime(), $this->getSessionVar(self::SESSION_USER_ID));
                $sql->setQuery('UPDATE ' . $this->tableName . ' SET ' . $add . 'login_tries=0, lasttrydate=?, lastlogin=? WHERE id=? LIMIT 1', $params);

                $this->setSessionVar(self::SESSION_PASSWORD, $password);

                if ($this->stayLoggedIn || $loggedInViaCookie) {
                    if (!$cookiekey || !$loggedInViaCookie) {
                        $cookiekey = base64_encode(random_bytes(64));
                    }
                    self::setStayLoggedInCookie($cookiekey);
                    $this->setSessionVar(self::SESSION_STAY_LOGGED_IN, true);
                } else {
                    $cookiekey = null;
                    $this->setSessionVar(self::SESSION_STAY_LOGGED_IN, false);
                }

                UserSession::getInstance()->storeCurrentSession($this, $cookiekey, $this->passkey);
                UserSession::clearExpiredSessions();
            }

            assert($this->user instanceof Sql);
            $this->user = User::fromSql($this->user);

            if ($this->impersonator instanceof Sql) {
                $this->impersonator = User::fromSql($this->impersonator);
            }

            if ($loggedInViaCookie || $this->userLogin) {
                if ($this->user->getValue('password_change_required')) {
                    $this->setSessionVar(self::SESSION_PASSWORD_CHANGE_REQUIRED, true);
                } elseif ($forceRenewAfter = self::getPasswordPolicy()->forceRenewAfter) {
                    $datetime = new DateTimeImmutable()->sub($forceRenewAfter);
                    $passwordChanged = $this->user->getValue('password_changed');
                    if (null === $passwordChanged || strtotime((string) $passwordChanged) < $datetime->getTimestamp()) {
                        $this->setSessionVar(self::SESSION_PASSWORD_CHANGE_REQUIRED, true);
                    }
                }
            }
            UserSession::getInstance()->updateLastActivity($this);
        } else {
            // fehlversuch speichern | login_tries++
            if ('' != $this->userLogin) {
                $sql->setQuery('SELECT login_tries FROM ' . $this->tableName . ' WHERE login=? LIMIT 1', [$this->userLogin]);
                if ($sql->getRows() > 0) {
                    $loginPolicy = self::getLoginPolicy();

                    $loginTries = $sql->getIntValue('login_tries');
                    $this->increaseLoginTries();
                    if ($loginTries >= $loginPolicy->maxTriesUntilDelay - 1) {
                        $time = $loginPolicy->reloginDelay;
                        $hours = floor($time / 3600);
                        $mins = floor(($time - ($hours * 3600)) / 60);
                        $secs = $time % 60;
                        $formatted = ($hours ? $hours . 'h ' : '') . ($hours || $mins ? $mins . 'min ' : '') . $secs . 's';
                        $this->message .= ' ' . I18n::rawMsg('login_wait', '<strong data-time="' . $time . '">' . $formatted . '</strong>');
                    }
                }
            }
        }

        // check if session was killed only if the user is logged in
        if ($check) {
            $sql->setQuery('SELECT passkey_id FROM rex_user_session where session_id = ?', [session_id()]);
            if (0 === $sql->getRows()) {
                $check = false;
                $this->message = I18n::msg('login_session_expired');
                CsrfToken::removeAll();
            } else {
                $this->passkey = $sql->getNullableStringValue('passkey_id');
                if ($this->passkey) {
                    $this->setSessionVar(self::SESSION_PASSWORD_CHANGE_REQUIRED, false);
                }
            }
        }

        if ($this->isLoggedOut() && '' != $userId) {
            self::deleteStayLoggedInCookie();
            UserSession::getInstance()->clearCurrentSession();
        }

        return $check;
    }

    public function increaseLoginTries(): void
    {
        $sql = Sql::factory();
        // Capped at the threshold that blocks the account: every try beyond it carries no information,
        // and an uncapped counter eventually runs out of the column's range.
        $sql->setQuery(
            'UPDATE ' . $this->tableName . ' SET login_tries=LEAST(login_tries+1, ?), lasttrydate=? WHERE login=? LIMIT 1',
            [self::getLoginPolicy()->maxTriesUntilBlock, Sql::datetime(), $this->userLogin],
        );
    }

    public function requiresPasswordChange(): bool
    {
        return (bool) $this->getSessionVar(self::SESSION_PASSWORD_CHANGE_REQUIRED, false);
    }

    #[Override]
    public function changedPassword(#[SensitiveParameter] ?string $passwordHash = null): void
    {
        $this->setSessionVar(self::SESSION_PASSWORD_CHANGE_REQUIRED, false);

        parent::changedPassword($passwordHash);

        $user = $this->getUser();
        if (null === $user) {
            return;
        }

        // the current session id and stay-logged-in key could be compromised as well, so they are renewed
        $previousSessionId = (string) session_id();
        self::regenerateSessionId();
        UserSession::updateSessionId($previousSessionId, (string) session_id());

        if ($this->getSessionVar(self::SESSION_STAY_LOGGED_IN, false)) {
            $cookieKey = base64_encode(random_bytes(64));
            UserSession::updateCookieKey((string) session_id(), $cookieKey);
            self::setStayLoggedInCookie($cookieKey);
        }

        UserSession::getInstance()->removeSessionsExceptCurrent($user->id);
    }

    public function getPasskey(): ?string
    {
        return $this->passkey;
    }

    public static function deleteSession(): void
    {
        self::getSessionAttributes()->remove(self::SYSTEM_ID);
        self::deleteStayLoggedInCookie();

        CsrfToken::removeAll();
    }

    private static function setStayLoggedInCookie(string $cookiekey): void
    {
        // the cookie replaces the session cookie, so it follows its settings
        $cookieParams = Session::getCookieParams();

        Response::sendCookie(self::getStayLoggedInCookieName(), $cookiekey, [
            'expires' => new DateTimeImmutable('+' . UserSession::STAY_LOGGED_IN_DURATION . ' months'),
            'secure' => $cookieParams['secure'] ?? false,
            'samesite' => $cookieParams['samesite'] ?? 'lax',
        ]);
    }

    private static function deleteStayLoggedInCookie(): void
    {
        Response::sendCookie(self::getStayLoggedInCookieName(), '');
    }

    /** Returns the login of the current backend request (or of the backend session checked in the frontend). */
    public static function getCurrent(): ?self
    {
        return self::$current;
    }

    /**
     * Returns the current login.
     *
     * In contrast to `getCurrent`, this method throws an exception if there is no login.
     */
    public static function requireCurrent(): self
    {
        return self::$current ?? throw new LogicException('Login object does not exist');
    }

    /** @internal */
    public static function setCurrent(?self $login): void
    {
        self::$current = $login;
    }

    public static function getStayLoggedInCookieName(): string
    {
        return 'rex_user_' . hash('xxh128', Core::getProject()->instanceId);
    }

    public static function hasSession(): bool
    {
        // try to fast-fail, so we dont need to start a session in all cases (which would require a session lock...)
        if (!isset($_COOKIE[session_name()])) {
            return false;
        }

        // it is not possible to start a session if headers are already sent
        if (PHP_SESSION_ACTIVE !== session_status() && headers_sent()) {
            return false;
        }

        $data = Type::array(self::getSessionAttributes()->get(self::SYSTEM_ID, []));

        return ($data[Login::SESSION_USER_ID] ?? 0) > 0;
    }

    /**
     * Creates the user object if it does not already exist.
     *
     * Helpful if you want to check permissions of the backend user in frontend.
     * If you only want to know if there is any backend session, use {@link BackendLogin::hasSession()}.
     */
    public static function createUser(): ?User
    {
        if (!self::hasSession()) {
            return null;
        }
        if ($user = Core::getUser()) {
            return $user;
        }

        $login = new self();
        self::setCurrent($login);
        if ($login->checkLogin()) {
            $user = $login->getUser();
            Core::setUser($user);
            return $user;
        }
        return null;
    }

    #[Override]
    public static function passwordVerify(#[SensitiveParameter] string $password, #[SensitiveParameter] string $hash): bool
    {
        if (parent::passwordVerify($password, $hash)) {
            return true;
        }

        // Fallback for legacy passwords from REDAXO 5.x which were sha1-prehashed
        /** @psalm-suppress WeakHash */
        if (password_verify(sha1($password), $hash)) {
            self::$legacySha1Hash = $hash;
            return true;
        }

        return false;
    }

    #[Override]
    public static function passwordNeedsRehash(#[SensitiveParameter] string $hash): bool
    {
        if ($hash === self::$legacySha1Hash) {
            return true;
        }

        return parent::passwordNeedsRehash($hash);
    }

    /** The backend login uses the backend attributes also in the frontend, to detect a logged in backend user. */
    #[Override]
    protected static function getSessionAttributes(): AttributeBagInterface
    {
        return Session::getBackendAttributes();
    }

    public static function getLoginPolicy(): LoginPolicy
    {
        return self::$loginPolicy ??= new LoginPolicy();
    }

    public static function getPasswordPolicy(): BackendPasswordPolicy
    {
        return self::$passwordPolicy ??= new BackendPasswordPolicy();
    }

    public static function getSessionPolicy(): SessionPolicy
    {
        return self::$sessionPolicy ??= new SessionPolicy();
    }

    /** @internal */
    #[AsExtension]
    public static function sessionRegenerated(SessionRegenerated $ep): void
    {
        if (self::class === $ep->loginClass) {
            return;
        }

        UserSession::updateSessionId($ep->previousId, $ep->newId);
    }
}
