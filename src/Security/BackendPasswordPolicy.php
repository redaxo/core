<?php

namespace Redaxo\Core\Security;

use DateInterval;
use DateTimeImmutable;
use Override;
use Redaxo\Core\Core;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Util\Type;
use SensitiveParameter;

use function count;

class BackendPasswordPolicy extends PasswordPolicy
{
    /**
     * @param array<string, array{min?: int, max?: int}> $rules Rules for the password itself, see `PasswordPolicy`
     * @param int|null $noReuseOfLast Forbid to reuse the last X previous passwords
     * @param DateInterval|null $noReuseWithin Forbid to reuse the previous passwords used in the given interval
     * @param DateInterval|null $forceRenewAfter Force to renew the password after the given interval
     * @param DateInterval|null $blockAccountAfter Block account if the password wasn't changed in the given interval
     * @param bool $rejectCompromised Reject passwords known from data breaches, sends the first 5 characters of the
     *     SHA-1 hash to the external service haveibeenpwned.com
     */
    public function __construct(
        array $rules = ['length' => ['min' => 8, 'max' => 4096]],
        public readonly ?int $noReuseOfLast = null,
        public readonly ?DateInterval $noReuseWithin = null,
        public readonly ?DateInterval $forceRenewAfter = null,
        public readonly ?DateInterval $blockAccountAfter = null,
        public readonly bool $rejectCompromised = false,
    ) {
        parent::__construct($rules);
    }

    #[Override]
    public function check(#[SensitiveParameter] string $password, ?int $id = null): true|string
    {
        if (true !== $msg = parent::check($password, $id)) {
            return $msg;
        }

        if (null !== $id && $this->isAlreadyUsed($password, $id)) {
            return I18n::rawMsg('password_already_used');
        }

        if ($this->rejectCompromised && new CompromisedPasswords(Core::getHttpClient())->contains($password)) {
            return I18n::rawMsg('password_compromised');
        }

        return true;
    }

    private function isAlreadyUsed(#[SensitiveParameter] string $password, int $id): bool
    {
        if (!isset($this->noReuseOfLast) && !isset($this->noReuseWithin)) {
            return false;
        }

        $user = User::require($id);
        $previousPasswords = $user->getValue('previous_passwords');

        if (!$previousPasswords) {
            return false;
        }

        $previousPasswords = Type::array(json_decode((string) $previousPasswords, true));
        $previousPasswords = $this->cleanUpPreviousPasswords($previousPasswords);

        foreach ($previousPasswords as $previousPassword) {
            if (BackendLogin::passwordVerify($password, $previousPassword[0])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @internal
     *
     * @return list<array{string, int}>
     */
    public function updatePreviousPasswords(?User $user, #[SensitiveParameter] string $password): array
    {
        if (!isset($this->noReuseOfLast) && !isset($this->noReuseWithin)) {
            return [];
        }

        if ($user) {
            $previousPasswords = $user->getValue('previous_passwords');
            $previousPasswords = $previousPasswords ? json_decode((string) $previousPasswords, true) : [];
        } else {
            $previousPasswords = [];
        }
        $previousPasswords[] = [$password, time()];

        return $this->cleanUpPreviousPasswords($previousPasswords);
    }

    /**
     * @param list<array{string, int}> $previousPasswords
     * @return list<array{string, int}>
     */
    private function cleanUpPreviousPasswords(#[SensitiveParameter] array $previousPasswords): array
    {
        if (!isset($this->noReuseOfLast) && !isset($this->noReuseWithin)) {
            return [];
        }

        $minI = count($previousPasswords) - ($this->noReuseOfLast ?? 0);

        if (isset($this->noReuseWithin)) {
            $minTimestamp = new DateTimeImmutable()->sub($this->noReuseWithin)->getTimestamp();
        } else {
            $minTimestamp = time() + 1;
        }

        $return = [];

        $i = 0;
        foreach ($previousPasswords as $previousPassword) {
            if ($i >= $minI || $previousPassword[1] >= $minTimestamp) {
                $return[] = $previousPassword;
            }
            ++$i;
        }

        return $return;
    }
}
