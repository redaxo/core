<?php

use Redaxo\Core\ApiFunction\ApiFunction;
use Redaxo\Core\Backend\Form\User as UserData;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Exception\LogicException;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Form\FieldRow;
use Redaxo\Core\Form\Form;
use Redaxo\Core\Form\SubmitButton;
use Redaxo\Core\Form\Widget\CheckboxInput;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Response;
use Redaxo\Core\Security\ApiFunction\UserImpersonate;
use Redaxo\Core\Security\BackendLogin;
use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\Security\ExtensionPoint\UserAdded;
use Redaxo\Core\Security\ExtensionPoint\UserDeleted;
use Redaxo\Core\Security\ExtensionPoint\UserPasswordUpdated;
use Redaxo\Core\Security\ExtensionPoint\UserUpdated;
use Redaxo\Core\Security\User;
use Redaxo\Core\Security\UserRole;
use Redaxo\Core\Security\UserSession;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\Util\Formatter;
use Redaxo\Core\View\Component\Action;
use Redaxo\Core\View\Component\Actions;
use Redaxo\Core\View\Component\Badge;
use Redaxo\Core\View\Component\BadgeVariant;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonVariant;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\Component\StatusToggle;
use Redaxo\Core\View\Component\TableColumnType;
use Redaxo\Core\View\DataList;
use Redaxo\Core\View\Fragment;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Message;
use Redaxo\Core\View\Renderable;

use function Redaxo\Core\View\escape;

$currentUser = Core::requireUser();

$func = Request::request('func', 'string');
$userId = Request::request('user_id', 'int');

// non-admins must not edit or delete admins
$user = $userId ? User::get($userId) : null;
if ($user && $user->admin && !$currentUser->admin) {
    $user = null;
}

// the form submits to the current url, so the message of the previous save must not appear again
$message = 'get' !== Request::requestMethod() ? '' : match (Request::get('saved', 'string')) {
    'added' => Message::info(I18n::msg('user_added')),
    'updated' => Message::info(I18n::msg('user_data_updated')),
    default => '',
};

if ('delete' === $func) {
    if (!$user) {
        // nothing to delete
    } elseif ($currentUser->id === $user->id) {
        $message = Message::warning(I18n::msg('user_notdeleteself'));
    } elseif (!CsrfToken::factory('user_delete')->isValid()) {
        $message = Message::warning(I18n::msg('csrf_token_invalid'));
    } else {
        Sql::factory()->setQuery('DELETE FROM rex_user WHERE id = ? LIMIT 1', [$user->id]);
        User::clearInstance($user->id);
        $message = Message::info(I18n::msg('user_deleted'));

        Extension::dispatch(new UserDeleted($user));
    }

    $func = '';
    $user = null;
}

echo ApiFunction::getMessage();

if ('add' === $func || $user) {
    $data = new UserData();
    // whether the user is editing their own account
    $self = $user && $currentUser->id === $user->id;
    $loginTries = 0;

    if ($user) {
        $sql = Sql::factory()->setQuery('SELECT * FROM rex_user WHERE id = ?', [$user->id]);
        $data->login = $user->login;
        $data->passwordChangeRequired = $sql->getBoolValue('password_change_required');
        $data->name = $user->name;
        $data->description = $sql->getNullableStringValue('description');
        $data->email = $user->email;
        $data->admin = $user->admin;
        $data->status = $sql->getBoolValue('status');
        $data->roles = UserRole::getIdsForUser($user->id);
        $data->startPage = $user->startPage;
        $data->language = $user->language;
        $loginTries = $sql->getIntValue('login_tries');
    }

    $fields = ['password', 'passwordChangeRequired', 'name', 'description', 'email', 'status', 'roles', 'startPage', 'language'];
    if (!$user) {
        $fields[] = 'login';
    }
    if ($currentUser->admin) {
        $fields[] = 'admin';
    }
    if ($loginTries > 0) {
        $fields[] = 'resetLoginTries';
    }

    // users can neither lock themselves out nor change their own admin status
    $disabled = [];
    if ($self) {
        $disabled = ['passwordChangeRequired', 'status', ...$currentUser->admin ? ['admin', 'roles'] : []];
    }

    $form = new Form(
        $data,
        title: new Translatable($user ? 'edit_user' : 'create_user'),
        only: $fields,
        disabled: $disabled,
        buttons: $user ? [SubmitButton::save(new Translatable('user_save')), new SubmitButton('apply', new Translatable('user_apply'), accesskey: 'apply')] : [SubmitButton::save(new Translatable('add_user'))],
        cancelUrl: Url::currentBackendPage(),
    );

    $form->handleRequest();
    $passwordPolicy = BackendLogin::getPasswordPolicy();

    // checked on the submitted raw values, so the errors appear together with those of the other fields
    if ($form->isSubmitted()) {
        $login = $user ? '' : $form->field('login')->raw;
        if (is_string($login) && '' !== $login && User::forLogin($login)) {
            $form->addError(new Translatable('user_login_exists'), 'login');
        }

        $password = $form->field('password')->raw;
        if ('' === $password) {
            if (!$user) {
                $form->addError(new Translatable('form_required'), 'password');
            }
        } elseif (is_string($password) && true !== $msg = $passwordPolicy->check($password, $user?->id)) {
            $form->addError($currentUser->admin ? $msg . ' ' . I18n::rawMsg('password_admin_notice') : $msg, 'password');
        }
    }

    if ($form->isValid()) {
        $sql = Sql::factory();
        $sql->setTable('rex_user');
        $sql->setValue('name', $data->name);
        $sql->setValue('description', $data->description);
        $sql->setValue('email', $data->email);
        $sql->setValue('startpage', $data->startPage);
        $sql->setValue('language', $data->language);
        $sql->setValue('password_change_required', (int) $data->passwordChangeRequired);
        $sql->setValue('status', (int) $data->status);
        if ($form->has('admin')) {
            $sql->setValue('admin', (int) $data->admin);
        }
        if ($data->resetLoginTries) {
            $sql->setValue('login_tries', 0);
        }

        $passwordHash = null;
        if (null !== $data->password) {
            $passwordHash = BackendLogin::passwordHash($data->password);
            $sql->setValue('password', $passwordHash);
            $sql->setDateTimeValue('password_changed', time());
            $sql->setArrayValue('previous_passwords', $passwordPolicy->updatePreviousPasswords($user, $passwordHash));
        }

        $sql->addGlobalUpdateFields();

        if ($user) {
            $sql->setWhere(['id' => $user->id]);
            $sql->update();
            $id = $user->id;
        } else {
            $sql->setValue('login', $data->login);
            $sql->addGlobalCreateFields();
            $sql->insert();
            $id = $sql->getLastId();
        }

        UserRole::setForUser($id, $data->roles);
        User::clearInstance($id);

        if ($user) {
            if (null !== $passwordHash) {
                if ($self) {
                    BackendLogin::requireCurrent()->changedPassword($passwordHash);
                }
                UserSession::getInstance()->removeSessionsExceptCurrent($id);
            }

            Extension::dispatch(new UserUpdated(User::require($id), $user));
            if (null !== $data->password) {
                Extension::dispatch(new UserPasswordUpdated(User::require($id), $data->password));
            }
        } else {
            Extension::dispatch(new UserAdded(User::require($id), $data->password ?? throw new LogicException('Password is required for new users.')));
        }

        $saved = $user ? 'updated' : 'added';
        Response::sendRedirect(Url::currentBackendPage($form->isSubmittedBy('apply') ? ['user_id' => $id, 'saved' => $saved] : ['saved' => $saved]));
    }

    echo $message;

    echo $form->capture(static function (Form $form) use ($user, $loginTries): void { ?>
        <section class="rex-section" data-variant="edit">
            <header class="rex-section-header"><div class="rex-section-title"><?= Html::from($form->title ?? '') ?></div></header>
            <div class="rex-section-body">
                <?php foreach ($form->getFormErrors() as $error): ?>
                    <?= Message::error((string) Html::from($error)) ?>
                <?php endforeach ?>
                <?php if ($user): ?>
                    <?= new FieldRow(Html::raw('<p class="rex-field-value">' . escape($user->login) . '</p>'), new Translatable('login_name'))->render() ?>
                <?php endif ?>
                <?php foreach (['login', 'password', 'passwordChangeRequired', 'name', 'description', 'email', 'admin', 'status'] as $name): ?>
                    <?php if ($form->has($name)): ?>
                        <?= $form->row($name) ?>
                    <?php endif ?>
                <?php endforeach ?>
                <?php if ($form->has('resetLoginTries')): ?>
                    <?php $field = $form->field('resetLoginTries') ?>
                    <?= new FieldRow(new CheckboxInput($field->inputName, new Translatable('user_reset_tries', $loginTries), '1' === $field->raw, id: $field->id))->render() ?>
                <?php endif ?>
                <?php foreach (['roles', 'startPage', 'language'] as $name): ?>
                    <?= $form->row($name) ?>
                <?php endforeach ?>
            </div>
            <footer class="rex-section-footer">
                <div class="rex-form-panel-footer">
                    <?= $form->buttons() ?>
                </div>
            </footer>
        </section>
    <?php });
    ?>
    <script nonce="<?= Response::getNonce() ?>">
        (() => {
            const admin = document.getElementById('user-admin');
            if (!admin) {
                return;
            }
            const update = () => document.getElementById('user-roles').disabled = admin.checked;
            admin.addEventListener('change', update);
            update();
        })();
    </script>
    <?php

    if ($user) {
        $userId = $user->id;
        require Path::core('pages/profile/auth_methods.php');
        require Path::core('pages/profile/sessions.php');
    }

    return;
}

// ---------------------------------- Userliste

$query = trim(Request::request('user_search', 'string', ''));
$fragment = new Fragment();
$fragment->setVar('id', 'rex-users-addon-search');
$fragment->setVar('name', 'user_search');
$fragment->setVar('autofocus', true);
$fragment->setVar('value', $query);
$searchForm = $fragment->parse('core/form/search.php');
$toolbar = '<form method="POST" action="">' . $searchForm . '</form>';

$where = '';
if ($query) {
    $sql = Sql::factory();
    $query = $sql->escape('%' . $sql->escapeLikeWildcards($query) . '%');
    $where = 'WHERE `name` LIKE ' . $query . ' OR `login` LIKE ' . $query;
}

// use string starting with "_" to have users without role at bottom when sorting by role ASC
$noRole = '_no_role';
$separator = "\0,\0";
$list = new DataList('
    SELECT
        id,
        IF(name <> "", name, login) as name,
        login,
        `admin`,
        IF(`admin`, "Admin", IFNULL((
            SELECT GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR "' . $separator . '")
            FROM rex_user_role_assignment a
            JOIN rex_user_role r ON r.id = a.role_id
            WHERE a.user_id = u.id
        ), "' . $noRole . '")) as role,
        status,
        lastlogin
    FROM rex_user u
    ' . $where . '
', defaultSort: ['name' => 'asc']);
$list->attributes = new HtmlAttributes(['data-hover' => true]);

// only admins edit admins
$editUrl = static fn (array $row): ?string => !$row['admin'] || $currentUser->admin ? $list->getUrl(['user_id' => (int) $row['id']]) : null;

$list->column('id', 'Id', type: TableColumnType::Id, sortable: true);
$list->column('name', new Translatable('name'), sortable: true, link: $editUrl);
$list->column('login', new Translatable('login'), static fn (array $row): string|Html => $row['status']
    ? (string) $row['login']
    : Html::raw('<span class="rex-u-text-muted">' . escape((string) $row['login']) . '</span>'), sortable: true);
$list->column('role', new Translatable('user_role'), static function (array $row) use ($noRole, $separator): Renderable {
    if ($noRole === $row['role']) {
        return new Badge(I18n::rawMsg('user_no_role'), BadgeVariant::Warning);
    }
    if ($row['admin']) {
        return new Badge(I18n::rawMsg('user_admin'), BadgeVariant::Success);
    }

    return Html::raw('<div class="rex-docs"><ul class="rex-u-small"><li>' . implode('</li><li>', explode($separator, escape((string) $row['role']))) . '</li></ul></div>');
}, sortable: true);
$list->column('status', new Translatable('status'), static fn (array $row): StatusToggle => new StatusToggle(
    new Translatable($row['status'] ? 'status_active' : 'status_inactive'),
    (bool) $row['status'],
), sortable: true);
$list->column('lastlogin', new Translatable('last_login'), static fn (array $row): string => Formatter::intlDateTime(null === $row['lastlogin'] ? null : (string) $row['lastlogin']), sortable: 'desc');

$canDelete = static fn (array $row): bool => $row['id'] != $currentUser->id
    && ($currentUser->admin || !$row['admin'])
    && (!($impersonator = Core::getImpersonator()) || $row['id'] != $impersonator->id);
$list->column('functions', new Translatable('user_functions'), static function (array $row) use ($list, $editUrl, $canDelete, $currentUser): Actions {
    $edit = $editUrl($row);
    $menu = [];
    if ($currentUser->admin) {
        $canImpersonate = !Core::getImpersonator() && $row['id'] != $currentUser->id;
        $menu[] = new Action(
            new Translatable('login_impersonate'),
            $canImpersonate ? Url::currentBackendPage(['_impersonate' => (int) $row['id']] + UserImpersonate::getUrlParams()) : null,
            IconName::SignIn,
            disabled: !$canImpersonate,
        );
    }
    $menu[] = new Action(
        new Translatable('user_delete'),
        $canDelete($row) ? $list->getUrl(['func' => 'delete', 'user_id' => (int) $row['id']] + CsrfToken::factory('user_delete')->getUrlParams()) : null,
        IconName::Delete,
        danger: true,
        confirm: I18n::rawMsg('delete') . ' ?',
        disabled: !$canDelete($row),
    );

    return new Actions([new Action(new Translatable('edit'), $edit, IconName::Edit, disabled: null === $edit)], $menu);
}, type: TableColumnType::Action);

$list->add = new Button(new Translatable('create_user'), Url::currentBackendPage(['func' => 'add']), IconName::AddUser, ButtonVariant::Insert, accesskey: 'add');
$content = (string) $list->render();

$fragment = new Fragment();
$fragment->setVar('title', I18n::msg('user_caption'));
$fragment->setVar('options', $toolbar, false);
$fragment->setVar('content', $content, false);
$content = $fragment->parse('core/page/section.php');

echo $message;
echo $content;
