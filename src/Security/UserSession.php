<?php

namespace Redaxo\Core\Security;

use DateTimeImmutable;
use Redaxo\Core\Base\SingletonTrait;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Exception\RuntimeException;
use Redaxo\Core\Http\Request;

/**
 * @internal
 */
final class UserSession
{
    use SingletonTrait;

    public const int STAY_LOGGED_IN_DURATION = 3; // months
    private const string SESSION_VAR_LAST_DB_UPDATE = 'last_db_update';

    public function storeCurrentSession(BackendLogin $login, ?string $cookieKey = null, ?string $passkey = null): void
    {
        $sessionId = session_id();
        if (false === $sessionId || '' === $sessionId) {
            return;
        }

        $userId = $login->getSessionVar(Login::SESSION_IMPERSONATOR, null);
        if (null === $userId) {
            $userId = $login->getSessionVar(Login::SESSION_USER_ID);
        }
        $userId = (int) $userId;

        $updateByCookieKey = false;
        if (null !== $cookieKey) {
            $sql = Sql::factory()
                ->setTable('rex_user_session')
                ->setWhere(['cookie_key' => $cookieKey])
                ->select();
            if ($sql->getRows()) {
                if ($userId !== $sql->getIntValue('user_id')) {
                    throw new RuntimeException('Cookie key "' . $cookieKey . '" does not belong to current user "' . $userId . '", it belongs to user "' . $sql->getIntValue('user_id') . '"');
                }

                $updateByCookieKey = true;
            }
        }

        $sql = Sql::factory()
            ->setTable('rex_user_session')
            ->setValue('session_id', session_id())
            ->setValue('user_id', $userId)
            ->setValue('ip', Request::server('REMOTE_ADDR', 'string'))
            ->setValue('useragent', Request::server('HTTP_USER_AGENT', 'string'))
            ->setValue('last_activity', Sql::datetime($login->getSessionVar(Login::SESSION_LAST_ACTIVITY)))
        ;

        if ($updateByCookieKey) {
            $sql
                ->setWhere(['cookie_key' => $cookieKey])
                ->update();
        } else {
            if (null !== $cookieKey) {
                $sql->setValue('cookie_key', $cookieKey);
            }
            if (null !== $passkey) {
                $sql->setValue('passkey_id', $passkey);
            }

            $sql
                ->setValue('starttime', Sql::datetime($login->getSessionVar(Login::SESSION_START_TIME, time())))
                ->insertOrUpdate();
        }

        $login->setSessionVar(self::SESSION_VAR_LAST_DB_UPDATE, time());
    }

    public function clearCurrentSession(): void
    {
        $sessionId = session_id();
        if (false === $sessionId || '' === $sessionId) {
            return;
        }

        Sql::factory()
            ->setTable('rex_user_session')
            ->setWhere('session_id = ?', [session_id()])
            ->delete();
    }

    public function updateLastActivity(BackendLogin $login): void
    {
        $sessionId = session_id();
        if (false === $sessionId || '' === $sessionId) {
            return;
        }

        // only once a minute
        if ($login->getSessionVar(self::SESSION_VAR_LAST_DB_UPDATE, 0) > (time() - 60)) {
            return;
        }

        $this->storeCurrentSession($login);
    }

    public static function updateSessionId(string $previousId, string $newId): void
    {
        Sql::factory()
            ->setTable('rex_user_session')
            ->setWhere(['session_id' => $previousId])
            ->setValue('session_id', $newId)
            ->update();
    }

    public static function updateCookieKey(string $sessionId, string $cookieKey): void
    {
        Sql::factory()
            ->setTable('rex_user_session')
            ->setWhere(['session_id' => $sessionId])
            ->setValue('cookie_key', $cookieKey)
            ->update();
    }

    public static function clearExpiredSessions(): void
    {
        // split into one branch per cutoff instead of comparing against an `IF()` over `cookie_key`, so that
        // both halves stay a plain range over `last_activity`
        Sql::factory()
            ->setTable('rex_user_session')
            ->setWhere(
                '(cookie_key IS NULL AND last_activity < :session) OR (cookie_key IS NOT NULL AND last_activity < :stay_logged_in)',
                self::getExpiryCutoffs(),
            )
            ->delete();
    }

    /**
     * The points in time before which a session counts as expired, one per kind of session.
     *
     * @return array{session: string, stay_logged_in: string}
     */
    public static function getExpiryCutoffs(): array
    {
        return [
            'session' => Sql::datetime(time() - BackendLogin::getSessionPolicy()->duration),
            'stay_logged_in' => Sql::datetime(new DateTimeImmutable('-' . self::STAY_LOGGED_IN_DURATION . ' months')->getTimestamp()),
        ];
    }

    public function removeSession(string $sessionId, int $userId): bool
    {
        $sql = Sql::factory()
            ->setTable('rex_user_session')
            ->setWhere('session_id = ? and user_id = ?', [$sessionId, $userId])
            ->delete();

        return $sql->getRows() > 0;
    }

    /** Session ids must not be exposed (e.g. in the session list or in URLs), the hash is used to identify them instead. */
    public static function hashSessionId(string $sessionId): string
    {
        return hash('sha256', $sessionId);
    }

    public function removeSessionByHash(string $hash, int $userId): bool
    {
        $sessionIds = Sql::factory()->getArray('SELECT session_id FROM rex_user_session WHERE user_id = ?', [$userId]);

        foreach ($sessionIds as $row) {
            $sessionId = (string) $row['session_id'];
            if (hash_equals(self::hashSessionId($sessionId), $hash)) {
                return $this->removeSession($sessionId, $userId);
            }
        }

        return false;
    }

    /**
     * Removes the sessions of the user, including their stay-logged-in cookies, except the current session.
     *
     * Without a current session (e.g. in the console) all sessions of the user are removed.
     */
    public function removeSessionsExceptCurrent(int $userId): void
    {
        $sessionId = session_id();

        $sql = Sql::factory()->setTable('rex_user_session');
        if (false === $sessionId || '' === $sessionId) {
            $sql->setWhere(['user_id' => $userId]);
        } else {
            $sql->setWhere('session_id != ? and user_id = ?', [$sessionId, $userId]);
        }
        $sql->delete();
    }
}
