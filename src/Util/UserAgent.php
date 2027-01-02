<?php

namespace Redaxo\Core\Util;

/**
 * Detects browser and operating system names for display purposes.
 *
 * Versions are left out on purpose: browsers report frozen or reduced os versions.
 *
 * @internal
 */
final readonly class UserAgent
{
    /** Most browsers also contain the tokens of the browsers they derive from, so the order matters. */
    private const array BROWSERS = [
        'Edge' => '~\bEdg(?:e|A|iOS)?/~',
        'Opera' => '~\b(?:OPR|Opera|OPiOS|OPT)/~',
        'Samsung Internet' => '~\bSamsungBrowser/~',
        'Vivaldi' => '~\bVivaldi/~',
        'Firefox' => '~\b(?:Firefox|FxiOS)/~',
        'Chromium' => '~\bChromium/~',
        'Chrome' => '~(?:Chrome|\bCriOS)/~',
        'Safari' => '~^(?!.*\bAndroid\b).*\bVersion/.*\bSafari/~',
    ];

    /** Android and ChromeOS also report Linux/X11, iOS also reports "like Mac OS X". */
    private const array OPERATING_SYSTEMS = [
        'iPadOS' => '~\biPad\b~',
        'iOS' => '~\b(?:iPhone|iPod)\b~',
        'Android' => '~\bAndroid\b~',
        'ChromeOS' => '~\bCrOS\b~',
        'Windows' => '~\bWindows\b~',
        'macOS' => '~\bMacintosh\b~',
        'Linux' => '~\bLinux\b~',
    ];

    public ?string $browser;
    public ?string $os;

    public function __construct(string $userAgent)
    {
        $this->browser = self::detect(self::BROWSERS, $userAgent);
        $this->os = self::detect(self::OPERATING_SYSTEMS, $userAgent);
    }

    /** @param array<string, non-empty-string> $patterns */
    private static function detect(array $patterns, string $userAgent): ?string
    {
        foreach ($patterns as $name => $pattern) {
            if (1 === preg_match($pattern, $userAgent)) {
                return $name;
            }
        }

        return null;
    }
}
