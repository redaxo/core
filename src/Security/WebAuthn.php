<?php

namespace Redaxo\Core\Security;

use lbuchs\WebAuthn\Binary\ByteBuffer;
use lbuchs\WebAuthn\WebAuthn as BaseWebAuthn;
use lbuchs\WebAuthn\WebAuthnException;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Http\Session;
use Redaxo\Core\Util\Type;
use stdClass;

/**
 * @internal
 */
final class WebAuthn
{
    private const string SESSION_CHALLENGE_CREATE = 'webauthn_challenge_create';
    private const string SESSION_CHALLENGE_GET = 'webauthn_challenge_get';

    /** Seconds, long enough to fetch a phone and scan the QR code */
    private const int TIMEOUT = 300;

    private const string EMPTY_AAGUID = '00000000-0000-0000-0000-000000000000';

    /** Common providers by AAGUID, further ones can be found in the FIDO metadata: https://c-mds.fidoalliance.org */
    private const array PROVIDERS = [
        'bada5566-a7aa-401f-bd96-45619a55120d' => '1Password',
        'a11a5faa-9f32-4b8c-8c5d-2f7d13e8c942' => 'AliasVault',
        'fbfc3007-154e-4ecc-8c0b-6e020557d7bd' => 'Apple Passwords',
        'a4a2d88e-9796-4356-9164-e2a5a8bd019c' => 'Avast Password Manager',
        'e7db2bd3-f2fe-4d71-ad78-7e7aa166cfd1' => 'Avira Password Manager',
        'd548826e-79b4-db40-a3d8-11116f7e8349' => 'Bitwarden',
        'adce0002-35bc-c60a-648b-0b25f1f05503' => 'Chrome on Mac',
        'b5397666-4885-aa6b-cebf-e52262a439a2' => 'Chromium Browser',
        '531126d6-e717-415c-9320-3d9aa6981239' => 'Dashlane',
        'de503f9c-21a4-4f76-b4b7-558eb55c6f89' => 'Devolutions',
        '771b48fd-d3d4-4f74-9232-fc157ab0507a' => 'Edge on Mac',
        'f3809540-7f14-49c1-a8b3-8f813b225541' => 'Enpass',
        'ea9b8d66-4d01-1d21-3ce4-b6b48cb575d4' => 'Google Password Manager',
        'dd4ec289-e01d-41c9-bb89-70fa845d4bf2' => 'iCloud Keychain (Managed)',
        'a10c6dd9-465e-4226-8198-c7c44b91c555' => 'Kaspersky Password Manager',
        'eaecdef2-1c31-5634-8639-f1cbd9c00a08' => 'KeePassDX',
        'fdb141b2-5d84-443e-8a35-4698c205a502' => 'KeePassXC',
        '0ea242b4-43c4-4a1b-8b17-dd6d0b6baec6' => 'Keeper',
        'b78a0a55-6ef8-d246-a042-ba0f6d55050c' => 'LastPass',
        'd3452668-01fd-4c12-926c-83a4204853aa' => 'Microsoft Password Manager',
        'b84e4048-15dc-4dd0-8640-f4f60813c8af' => 'NordPass',
        'fa37f553-f9b6-4adb-ac53-8bbb57ebdf0d' => 'Norton Password Manager',
        '53e7a7a5-e75f-4d3d-9483-12fc779cdf23' => 'Password Depot',
        '16a5a15d-7244-4563-856d-a5167d8b9783' => 'Pleasant Password Server',
        '50726f74-6f6e-5061-7373-50726f746f6e' => 'Proton Pass',
        '53414d53-554e-4700-0000-000000000000' => 'Samsung Pass',
        'd9be9d39-e6a6-4c28-a581-32b044d986e4' => 'Sticky Password Manager',
        '7c30bcef-f035-4e21-9175-5c985b4b239c' => 'TeamPass',
        '45e3057e-b2f9-48ed-912f-9b901e153b16' => 'Uniqkey',
        '08987058-cadc-4b81-b6e1-30de50dcbe96' => 'Windows Hello',
        '9ddd1817-af5a-4672-a2b9-3e3dd95000a9' => 'Windows Hello',
        '6028b017-b1d4-4c02-b4b3-afcdafc96bb2' => 'Windows Hello',
        'b35a26b2-8f6e-4697-ab1d-d44db4da28c6' => 'Zoho Vault',
    ];

    public function getCreateArgs(): string
    {
        $user = Core::requireUser();

        $webauthn = $this->createWebauthnBase();
        $args = $webauthn->getCreateArgs((string) $user->id, $user->login, $user->name ?? $user->login, timeout: self::TIMEOUT, requireResidentKey: true, requireUserVerification: true);

        Session::start()->set(self::SESSION_CHALLENGE_CREATE, $webauthn->getChallenge());

        return json_encode($args);
    }

    /** @return array{id: string, publicKey: string, aaguid: string|null} */
    public function processCreate(string $data): array
    {
        $data = Type::instanceOf(json_decode($data), stdClass::class);

        $clientDataJSON = base64_decode(Type::string($data->clientDataJSON));
        $attestationObject = base64_decode(Type::string($data->attestationObject));

        /** @var ByteBuffer $challenge */
        $challenge = Session::start()->get(self::SESSION_CHALLENGE_CREATE);

        $data = $this->createWebauthnBase()->processCreate($clientDataJSON, $attestationObject, $challenge, requireUserVerification: true);

        $credentialId = Type::string($data->credentialId);
        $credentialId = rtrim(strtr(base64_encode($credentialId), '+/', '-_'), '=');

        return [
            'id' => $credentialId,
            'publicKey' => Type::string($data->credentialPublicKey),
            'aaguid' => self::formatAaguid(Type::string($data->AAGUID)),
        ];
    }

    /**
     * Returns the name of the password manager or platform that created the passkey.
     *
     * The AAGUID is not verified, so the name must only be used for display purposes.
     */
    public static function getProviderName(string $aaguid): ?string
    {
        return self::PROVIDERS[$aaguid] ?? null;
    }

    /** Converts the binary AAGUID to the UUID notation, returns null if the authenticator does not reveal it. */
    public static function formatAaguid(string $binary): ?string
    {
        $aaguid = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($binary), 4));

        return self::EMPTY_AAGUID === $aaguid ? null : $aaguid;
    }

    public function getGetArgs(?string $id = null): string
    {
        $webauthn = $this->createWebauthnBase();
        $args = $webauthn->getGetArgs($id ? [ByteBuffer::fromBase64Url($id)] : [], timeout: self::TIMEOUT, requireUserVerification: true);

        Session::start()->set(self::SESSION_CHALLENGE_GET, $webauthn->getChallenge());

        return json_encode($args);
    }

    /** @return array{string, User}|null */
    public function processGet(string $data): ?array
    {
        $data = Type::instanceOf(json_decode($data), stdClass::class);

        $id = (int) base64_decode(Type::string($data->userHandle));

        $user = User::get($id);

        if (!$user) {
            return null;
        }

        $sql = Sql::factory();
        $sql->setQuery('SELECT public_key FROM rex_user_passkey WHERE id = ? AND user_id = ?', [$data->id, $id]);

        if (!$sql->getRows()) {
            return null;
        }

        $clientDataJSON = base64_decode(Type::string($data->clientDataJSON));
        $authenticatorData = base64_decode(Type::string($data->authenticatorData));
        $signature = base64_decode(Type::string($data->signature));

        /** @var ByteBuffer $challenge */
        $challenge = Session::start()->get(self::SESSION_CHALLENGE_GET);

        try {
            $this->createWebauthnBase()->processGet($clientDataJSON, $authenticatorData, $signature, $sql->getStringValue('public_key'), $challenge, requireUserVerification: true);
        } catch (WebAuthnException) {
            return null;
        }

        Sql::factory()
            ->setTable('rex_user_passkey')
            ->setWhere(['id' => Type::string($data->id)])
            ->setDateTimeValue('last_used', time())
            ->update();

        return [Type::string($data->id), $user];
    }

    private function createWebauthnBase(): BaseWebAuthn
    {
        return new BaseWebAuthn(Core::getProject()->instanceName, Core::getRequest()->getHost());
    }
}
