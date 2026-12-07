<?php

use Redaxo\Core\Backend\Form\Role;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Form\Form;
use Redaxo\Core\Form\Storage\DatabaseStorage;
use Redaxo\Core\Form\SubmitButton;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Response;
use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\View\Component\Action;
use Redaxo\Core\View\Component\Actions;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonVariant;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\Component\TableColumnType;
use Redaxo\Core\View\DataList;
use Redaxo\Core\View\Fragment;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Message;

$func = Request::request('func', 'string');
$id = Request::request('id', 'int');

// the form submits to the current url, so the message of the previous save must not appear again
$message = 'get' !== Request::requestMethod() ? '' : match (Request::get('saved', 'string')) {
    'added' => Message::info(I18n::msg('user_role_added')),
    'updated' => Message::info(I18n::msg('user_role_data_updated')),
    default => '',
};
$content = '';

if ('delete' == $func) {
    if (!CsrfToken::factory('user_role_delete')->isValid()) {
        $message = Message::error(I18n::msg('csrf_token_invalid'));
    } else {
        $sql = Sql::factory();
        $sql->setQuery('DELETE FROM rex_user_role WHERE id = ? LIMIT 1', [$id]);
        $message = Message::info(I18n::msg('user_role_deleted'));
    }

    $func = '';
}

if ('' == $func) {
    $title = I18n::msg('user_role_caption');

    $list = new DataList('SELECT id, name FROM rex_user_role ORDER BY name');
    $list->attributes = new HtmlAttributes(['data-hover' => true]);
    $editUrl = static fn (array $row): string => $list->getUrl(['func' => 'edit', 'id' => (int) $row['id']]);

    $list->column('id', new Translatable('id'), type: TableColumnType::Id);
    $list->column('name', new Translatable('name'), link: $editUrl);
    $list->column('functions', new Translatable('user_functions'), static fn (array $row): Actions => new Actions(
        [new Action(new Translatable('edit'), $editUrl($row), IconName::Edit)],
        [
            new Action(new Translatable('user_role_duplicate'), $list->getUrl(['func' => 'duplicate', 'id' => (int) $row['id']]), IconName::Duplicate),
            new Action(
                new Translatable('user_role_delete'),
                $list->getUrl(['func' => 'delete', 'id' => (int) $row['id']] + CsrfToken::factory('user_role_delete')->getUrlParams()),
                IconName::Delete,
                danger: true,
                confirm: I18n::rawMsg('delete') . ' ?',
            ),
        ],
    ), type: TableColumnType::Action);

    $list->add = new Button(new Translatable('create_user_role'), $list->getUrl(['func' => 'add']), IconName::AddUserrole, ButtonVariant::Insert, accesskey: 'add');
    $content .= (string) $list->render();

    $fragment = new Fragment();
    $fragment->setVar('title', $title);
    $fragment->setVar('content', $content, false);
    $content = $fragment->parse('core/page/section.php');
} else {
    $role = new Role();
    $source = new DatabaseStorage('rex_user_role', $id, globalFields: true);

    if ('add' === $func) {
        $role->grantAllItems();
    } elseif (!$source->load($role)) {
        Response::sendRedirect(Url::currentBackendPage());
    }

    // a duplicate is saved as new role
    $storage = 'edit' === $func ? $source : new DatabaseStorage('rex_user_role', globalFields: true);

    $form = new Form(
        $role,
        title: new Translatable('edit' === $func ? 'edit_user_role' : 'add_user_role'),
        buttons: [SubmitButton::save(), SubmitButton::apply()],
        cancelUrl: Url::currentBackendPage(),
    );

    if ($form->handleRequest()) {
        $storage->save($role);

        $saved = 'edit' === $func ? 'updated' : 'added';
        Response::sendRedirect(Url::currentBackendPage($form->isSubmittedBy('apply') ? ['func' => 'edit', 'id' => $storage->id, 'saved' => $saved] : ['saved' => $saved]));
    }

    $content = $form->render();
}

echo $message;
echo $content;
