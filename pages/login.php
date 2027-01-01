<?php

use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Form\Widget\Input;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Response;
use Redaxo\Core\Security\BackendLogin;
use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\Security\WebAuthn;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonToolbar;
use Redaxo\Core\View\Component\ButtonVariant;
use Redaxo\Core\View\Component\Icon;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\Component\InputGroup;
use Redaxo\Core\View\Component\Section;
use Redaxo\Core\View\Fragment;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Message;
use Redaxo\Core\View\View;

use function Redaxo\Core\View\escape;

$loginMessage = BackendLogin::requireCurrent()->message;
$rexUserLogin = Request::post('rex_user_login', 'string');

echo View::title(I18n::msg('login'));

$content = '';

$fragment = new Fragment();
$content .= $fragment->parse('core/login_branding.php');

$js = '';
if ('' != $loginMessage) {
    $content .= '<div class="rex-js-login-message">' . Message::error($loginMessage) . '</div>';
    // the login stays disabled until the countdown of a blocked login has run out
    $js = '
        const output = document.querySelector(".rex-js-login-message strong[data-time]");
        if (output) {
            const fields = document.querySelectorAll("#rex-form-login :is(input, select, textarea, button):not([type=hidden])");
            const countdown = () => {
                const time = Number(output.dataset.time);
                output.dataset.time = String(time - 1);
                const hours = Math.floor(time / 3600);
                const mins = Math.floor((time - hours * 3600) / 60);
                const secs = time % 60;
                output.textContent = (hours ? hours + "h " : "") + (hours || mins ? mins + "min " : "") + secs + "s";
                if (time > 0) {
                    setTimeout(countdown, 1000);
                } else {
                    const message = document.querySelector(".rex-js-login-message .rex-alert");
                    if (message) {
                        message.textContent = "' . escape(I18n::rawMsg('login_welcome'), 'js') . '";
                    }
                    fields.forEach(field => field.disabled = false);
                    document.getElementById("rex-id-login-user").focus();
                }
            };
            fields.forEach(field => field.disabled = true);
            setTimeout(countdown, 1000);
        }';
}

$content .= '
    <fieldset>
';

$formElements = [];

$n = [];
$n['label'] = '<label for="rex-id-login-user">' . I18n::msg('login_name') . ':</label>';
$n['field'] = (string) new InputGroup([
    new Icon(IconName::User),
    new Input('rex_user_login', $rexUserLogin, 'rex-id-login-user', attributes: new HtmlAttributes([
        'autocomplete' => 'username webauthn',
        'inputmode' => 'email',
        'autocorrect' => 'off',
        'autocapitalize' => 'off',
        'autofocus' => true,
    ])),
])->render();
$formElements[] = $n;

$n = [];
$n['label'] = '<label for="rex-id-login-password">' . I18n::msg('password') . ':</label>';
$n['field'] = (string) new InputGroup([
    new Icon(IconName::Password),
    new Input('rex_user_psw', id: 'rex-id-login-password', type: 'password', attributes: new HtmlAttributes([
        'autocomplete' => 'current-password',
        'autocorrect' => 'off',
        'autocapitalize' => 'off',
    ])),
])->render();
$formElements[] = $n;

$fragment = new Fragment();
$fragment->setVar('elements', $formElements, false);
$content .= $fragment->parse('core/form/form.php');

$formElements = [];
if (BackendLogin::getLoginPolicy()->stayLoggedInEnabled) {
    $n = [];
    $n['label'] = '<label for="rex-id-login-stay-logged-in">' . I18n::msg('stay_logged_in') . '</label>';
    $n['field'] = '<input type="checkbox" name="rex_user_stay_logged_in" id="rex-id-login-stay-logged-in" value="1" />';
    $formElements[] = $n;
}

$fragment = new Fragment();
$fragment->setVar('elements', $formElements, false);
$content .= $fragment->parse('core/form/checkbox.php');

$content .= '</fieldset>';

$content = (string) new Section(
    body: Html::raw($content),
    footer: new ButtonToolbar([
        new Button(new Translatable('login'), icon: IconName::SignIn, variant: ButtonVariant::Primary, type: 'submit', attributes: new HtmlAttributes(['data-width' => 'full'])),
        // shown by webauthn.js if the browser supports passkeys
        new Button(new Translatable('login_passkey'), icon: IconName::Passkey, attributes: new HtmlAttributes([
            'class' => ['rex-u-hidden'],
            'data-width' => 'full',
            'data-auth-passkey-login' => true,
        ])),
    ]),
)->render();

$webauthn = new WebAuthn();

$content = '
<form id="rex-form-login" action="' . Url::backendController() . '" method="post" data-auth-login>
    ' . $content . '
    ' . CsrfToken::factory('backend_login')->getHiddenField() . '
    <input type="hidden" name="rex_user_passkey" data-auth-passkey="' . escape($webauthn->getGetArgs()) . '"/>
</form>
<script nonce="' . Response::getNonce() . '">
    {' . $js . '}
</script>';

$fragment = new Fragment();
$content .= $fragment->parse('core/login_background.php');

echo $content;
