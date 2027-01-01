<?php

namespace Redaxo\Core\Security;

use Redaxo\Core\Log\Logger;
use SensitiveParameter;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

use function sprintf;

use const E_WARNING;

/**
 * Looks up passwords in the known data breaches of "Have I Been Pwned".
 *
 * Only the first 5 characters of the SHA-1 hash are sent, the matching hashes are compared locally.
 *
 * @see https://haveibeenpwned.com/API/v3#PwnedPasswords
 *
 * @internal
 */
final readonly class CompromisedPasswords
{
    private const int PREFIX_LENGTH = 5;

    public function __construct(
        private HttpClientInterface $httpClient,
    ) {}

    /** Returns `false` also if the service is not available, so that an outage doesn't prevent password changes. */
    public function contains(#[SensitiveParameter] string $password): bool
    {
        /** @psalm-suppress WeakHash The API is based on SHA-1 */
        $hash = strtoupper(sha1($password));
        $prefix = substr($hash, 0, self::PREFIX_LENGTH);
        $suffix = substr($hash, self::PREFIX_LENGTH);

        try {
            $content = $this->httpClient->request('GET', 'https://api.pwnedpasswords.com/range/' . $prefix, [
                // Pads the response, so that its size doesn't reveal the prefix
                'headers' => ['Add-Padding' => 'true'],
                'timeout' => 3,
                'max_duration' => 5,
            ])->getContent();
        } catch (ExceptionInterface $exception) {
            $message = str_replace('/range/' . $prefix, '/range/…', $exception->getMessage());
            Logger::logError(E_WARNING, sprintf('The password could not be checked for known data breaches: %s', $message), __FILE__, __LINE__);

            return false;
        }

        // Padding entries have a count of 0
        return 1 === preg_match('/^' . $suffix . ':[1-9]/m', $content);
    }
}
