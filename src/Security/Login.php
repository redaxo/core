<?php

namespace Redaxo\Core\Security;

use Redaxo\Core\Addon\ExtensionPoint\AddonsBooted;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Exception\LogicException;
use Redaxo\Core\Exception\RuntimeException;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\ExtensionPoint\ExtensionLevel;
use Redaxo\Core\Http\Session;
use Redaxo\Core\Security\ExtensionPoint\SessionRegenerated;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Util\Type;
use SensitiveParameter;
use Symfony\Component\HttpFoundation\Session\Attribute\AttributeBagInterface;

use function sprintf;

use const PASSWORD_DEFAULT;

class Login
{
    /** the timestamp when the session was initially started. */
    final public const string SESSION_START_TIME = 'starttime';
    /** a timestamp of the last activity of the http session. */
    final public const string SESSION_LAST_ACTIVITY = 'STAMP';
    /** the id of the user. */
    final public const string SESSION_USER_ID = 'UID';
    /** the encrypted user password. */
    final public const string SESSION_PASSWORD = 'password';
    /** the userid of the impersonator user. */
    final public const string SESSION_IMPERSONATOR = 'impersonator';

    /** @var positive-int */
    protected int $DB = 1;

    /** A Session will be closed when not activly used for this timespan (seconds). */
    protected int $sessionDuration = 0;
    /** A session cannot stay longer then this value, no matter its actively used once in a while (seconds). */
    /** Overridden by `BackendLogin` from its session policy, other logins set their own value. */
    protected int $sessionMaxOverallDuration = 2_419_200; // 4 weeks

    protected string $loginQuery;
    protected string $userQuery;
    protected ?string $impersonateQuery = null;

    protected string $systemId = 'default';

    protected ?string $userLogin = null;
    protected ?string $userPassword = null;
    protected bool $logout = false;

    protected string $idColumn = 'id';
    protected string $passwordColumn = 'password';

    protected bool $cache = false;
    protected int $loginStatus = 0; // 0 = noch checken, 1 = ok, -1 = not ok

    /** Message about the outcome of the current login attempt, rendered on the login page. */
    public string $message = '';

    protected Sql|User|null $user = null;
    protected Sql|User|null $impersonator = null;

    public function __construct()
    {
        Session::start();
    }

    /** Setzt den Login und das Password. */
    public function setLogin(#[SensitiveParameter] string $login, #[SensitiveParameter] string $password): void
    {
        $this->userLogin = $login;
        $this->userPassword = $password;
    }

    /** Markiert die aktuelle Session als ausgeloggt. */
    public function setLogout(bool $logout): void
    {
        $this->logout = $logout;
    }

    /** Prüft, ob die aktuelle Session ausgeloggt ist. */
    public function isLoggedOut(): bool
    {
        return $this->logout;
    }

    /**
     * Prüft die mit setLogin() und setPassword() gesetzten Werte
     * anhand des LoginQueries/UserQueries und gibt den Status zurück.
     *
     * Gibt true zurück bei erfolg, sonst false
     */
    public function checkLogin(): bool
    {
        // wenn logout dann header schreiben und auf error seite verweisen
        // message schreiben

        $ok = false;

        if (!$this->logout) {
            // LoginStatus: 0 = noch checken, 1 = ok, -1 = not ok

            // gecachte ausgabe erlaubt ? checkLogin schonmal ausgeführt ?
            if ($this->cache && 0 != $this->loginStatus) {
                return $this->loginStatus > 0;
            }

            if ('' != $this->userLogin) {
                // wenn login daten eingegeben dann checken
                // auf error seite verweisen und message schreiben

                $this->user = Sql::factory($this->DB);

                $this->user->setQuery($this->loginQuery, [':login' => $this->userLogin]);
                if (1 == $this->user->getRows() && static::passwordVerify($this->userPassword, $this->user->getNullableStringValue($this->passwordColumn) ?? '')) {
                    $ok = true;
                    static::regenerateSessionId();
                    $this->setSessionVar(self::SESSION_START_TIME, time());
                    $this->setSessionVar(self::SESSION_USER_ID, $this->user->getIntValue($this->idColumn));
                    $this->setSessionVar(self::SESSION_PASSWORD, $this->user->getNullableStringValue($this->passwordColumn));
                } else {
                    $this->message = I18n::msg('login_error');
                }
            } elseif ('' != $this->getSessionVar(self::SESSION_USER_ID)) {
                // wenn kein login und kein logout dann nach sessiontime checken
                // message schreiben und falls falsch auf error verweisen

                $ok = true;

                // add property if missing from the session.
                // not only on start, but everytime, to support migration of pre-existing sessions
                $sessionStartTime = $this->getSessionVar(self::SESSION_START_TIME, null);
                if (null === $sessionStartTime) {
                    $sessionStartTime = time();
                    $this->setSessionVar(self::SESSION_START_TIME, $sessionStartTime);
                }
                // check session max age
                if (($sessionStartTime + $this->sessionMaxOverallDuration) < time()) {
                    $ok = false;
                    $this->message = I18n::msg('login_session_expired');

                    CsrfToken::removeAll();
                }

                // check session last activity
                $sessionLastActivityStamp = (int) $this->getSessionVar(self::SESSION_LAST_ACTIVITY);
                if (($sessionLastActivityStamp + $this->sessionDuration) < time()) {
                    $ok = false;
                    $this->message = I18n::msg('login_session_expired');

                    CsrfToken::removeAll();
                }

                if ($ok && $impersonator = $this->getSessionVar(self::SESSION_IMPERSONATOR)) {
                    $this->impersonator = Sql::factory($this->DB);
                    $this->impersonator->setQuery($this->userQuery, [':id' => $impersonator]);

                    if (!$this->impersonator->getRows()) {
                        $ok = false;
                        $this->message = I18n::msg('login_user_not_found');
                    } elseif (
                        null !== ($sessionPassword = $this->getSessionVar(self::SESSION_PASSWORD, null))
                        && $this->impersonator->getNullableStringValue($this->passwordColumn) !== $sessionPassword
                    ) {
                        $ok = false;
                        $this->message = I18n::msg('login_session_expired');
                    }
                }

                if ($ok) {
                    $query = $this->impersonator && $this->impersonateQuery ? $this->impersonateQuery : $this->userQuery;
                    $this->user = Sql::factory($this->DB);
                    $this->user->setQuery($query, [':id' => $this->getSessionVar(self::SESSION_USER_ID)]);

                    if (!$this->user->getRows()) {
                        $ok = false;
                        $this->message = I18n::msg('login_user_not_found');
                    } elseif (
                        !$this->impersonator
                        && null !== ($sessionPassword = $this->getSessionVar(self::SESSION_PASSWORD, null))
                        && ($this->user->getNullableStringValue($this->passwordColumn) ?? '') !== $sessionPassword
                    ) {
                        $ok = false;
                        $this->message = I18n::msg('login_session_expired');
                    }
                }
            }
        } else {
            $this->message = I18n::msg('login_logged_out');

            CsrfToken::removeAll();
        }

        if ($ok) {
            // wenn alles ok dann REX[UID][system_id] schreiben
            $this->setSessionVar(self::SESSION_LAST_ACTIVITY, time());

            // each code-path which set $ok=true, must also set a UID
            $sessUid = $this->getSessionVar(self::SESSION_USER_ID);
            if (empty($sessUid)) {
                throw new LogicException('Login considered successfull but no UID found');
            }
        } else {
            // wenn nicht, dann UID loeschen und error seite
            $this->setSessionVar(self::SESSION_LAST_ACTIVITY, '');
            $this->setSessionVar(self::SESSION_USER_ID, '');
            $this->setSessionVar(self::SESSION_IMPERSONATOR, null);
            $this->setSessionVar(self::SESSION_PASSWORD, null);
        }

        $this->loginStatus = $ok ? 1 : -1;

        return $ok;
    }

    public function impersonate(int $id): void
    {
        if (!$this->user) {
            throw new RuntimeException('Can not impersonate a user without valid user session.');
        }
        if ($this->user->getValue($this->idColumn) == $id) {
            throw new RuntimeException('Can not impersonate the current user.');
        }

        $user = Sql::factory($this->DB);
        $user->setQuery($this->impersonateQuery ?: $this->userQuery, [':id' => $id]);

        if (!$user->getRows()) {
            throw new RuntimeException(sprintf('User with id "%d" not found.', $id));
        }

        $this->impersonator = $this->user;
        $this->user = $user;

        $this->setSessionVar(self::SESSION_USER_ID, $id);
        $this->setSessionVar(self::SESSION_IMPERSONATOR, $this->impersonator->getValue($this->idColumn));
    }

    public function depersonate(): void
    {
        if (!$this->impersonator) {
            return;
        }

        $this->user = $this->impersonator;
        $this->impersonator = null;

        $this->setSessionVar(self::SESSION_USER_ID, $this->user->getValue($this->idColumn));
        $this->setSessionVar(self::SESSION_IMPERSONATOR, null);
    }

    public function changedPassword(#[SensitiveParameter] ?string $passwordHash): void
    {
        $this->setSessionVar(self::SESSION_PASSWORD, $passwordHash);
    }

    public function getUser(): User|Sql|null
    {
        return $this->user;
    }

    public function getImpersonator(): User|Sql|null
    {
        return $this->impersonator;
    }

    /** Gibt einen Benutzer-Spezifischen Wert zurück. */
    public function getValue(string $key, mixed $default = null): mixed
    {
        if ($this->user) {
            return $this->user->getValue($key);
        }

        return $default;
    }

    /**
     * Setzte eine Session-Variable.
     *
     * @param scalar|array<array-key, scalar>|null $value
     *
     * @psalm-flow ($value) -> Login::$sessionVars[$varname]
     */
    public function setSessionVar(string $varname, mixed $value): void
    {
        $bag = static::getSessionAttributes();
        $data = Type::array($bag->get($this->systemId, []));
        $data[$varname] = $value;
        $bag->set($this->systemId, $data);
    }

    /**
     * Gibt den Wert einer Session-Variable zurück.
     *
     * @return (
     *     $varname is 'starttime' ? int|null :
     *     ($varname is 'STAMP' ? int|null :
     *     ($varname is 'UID' ? int|null :
     *     ($varname is 'password' ? string|null :
     *     ($varname is 'impersonator' ? int|null :
     *     ($varname is 'last_db_update' ? int|null :
     *     scalar|array<array-key, scalar>|null
     *     )))))
     * )
     *
     * @psalm-flow Login::$sessionVars[$varname] -> return
     * @psalm-flow ($default) -> return
     */
    public function getSessionVar(string $varname, mixed $default = ''): mixed
    {
        $data = Type::array(static::getSessionAttributes()->get($this->systemId, []));

        /** @psalm-suppress MixedReturnStatement */
        return $data[$varname] ?? $default;
    }

    /** refresh session on permission elevation for security reasons. */
    public static function regenerateSessionId(): void
    {
        /** @var bool $regenerated */
        static $regenerated = false;
        if ($regenerated) {
            return;
        }

        if ('' != $previous = session_id()) {
            $regenerated = true;

            Session::start()->migrate(true);

            CsrfToken::removeAll();

            $extensionPoint = new SessionRegenerated((string) $previous, (string) session_id(), static::class);

            // The addons may not have been booted yet, so the extensions of those are reached by the second dispatch
            Extension::dispatch($extensionPoint);
            Extension::register(AddonsBooted::class, static function () use ($extensionPoint) {
                Extension::dispatch($extensionPoint);
            }, ExtensionLevel::Early);
        }
    }

    public static function passwordHash(#[SensitiveParameter] string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function passwordVerify(#[SensitiveParameter] string $password, #[SensitiveParameter] string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public static function passwordNeedsRehash(#[SensitiveParameter] string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_DEFAULT);
    }

    /** Returns the session attributes this login stores its data in. */
    protected static function getSessionAttributes(): AttributeBagInterface
    {
        return Session::getAttributes();
    }
}
