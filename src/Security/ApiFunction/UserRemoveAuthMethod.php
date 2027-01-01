<?php

namespace Redaxo\Core\Security\ApiFunction;

use Override;
use Redaxo\Core\ApiFunction\ApiFunction;
use Redaxo\Core\ApiFunction\AsApiFunction;
use Redaxo\Core\ApiFunction\Exception\ApiFunctionException;
use Redaxo\Core\ApiFunction\Result;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Security\BackendLogin;
use Redaxo\Core\Security\ExtensionPoint\UserUpdated;
use Redaxo\Core\Security\User;
use Redaxo\Core\Security\UserSession;
use Redaxo\Core\Translation\I18n;

/**
 * @internal
 */
#[AsApiFunction('user_remove_auth_method')]
final class UserRemoveAuthMethod extends ApiFunction
{
    #[Override]
    public function execute(): Result
    {
        $userId = Request::get('user_id', 'int');
        $user = Core::requireUser();

        if ($userId !== $user->id && !$user->admin && (!$user->hasPerm('users[]') || User::require($userId)->admin)) {
            throw new ApiFunctionException('Permission denied');
        }

        if (Request::get('password', 'bool')) {
            return $this->removePassword($userId);
        }

        return $this->removePasskey($userId);
    }

    private function removePassword(int $userId): Result
    {
        $previous = User::get($userId);
        if (!$previous) {
            return new Result(false, I18n::msg('password_remove_error'));
        }

        $sql = Sql::factory()
            ->setTable('rex_user')
            ->setWhere(['id' => $userId])
            ->setValue('password', null)
            ->addGlobalUpdateFields()
            ->setValue('password_change_required', 0)
            ->setDateTimeValue('password_changed', time())
            ->update();

        if (!$sql->getRows()) {
            return new Result(false, I18n::msg('password_remove_error'));
        }

        User::clearInstance($userId);

        // the session holds the password hash of the logged-in user (of the impersonator while impersonating)
        $login = BackendLogin::requireCurrent();
        if ($userId === Core::requireUser()->id && !$login->getImpersonator()) {
            $login->changedPassword(null);
        } else {
            // like a password change on the users page: the user has to log in again
            UserSession::getInstance()->removeSessionsExceptCurrent($userId);
        }

        Extension::dispatch(new UserUpdated(User::require($userId), $previous));

        return new Result(true, I18n::msg('password_removed'));
    }

    private function removePasskey(int $userId): Result
    {
        $passkeyId = Request::get('passkey_id', 'string');

        $sql = Sql::factory()
            ->setTable('rex_user_passkey')
            ->setWhere(['id' => $passkeyId, 'user_id' => $userId])
            ->delete();

        if (!$sql->getRows()) {
            return new Result(false, I18n::msg('passkey_remove_error'));
        }

        return new Result(true, I18n::msg('passkey_removed'));
    }
}
