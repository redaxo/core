<?php

namespace Redaxo\Core\Util;

use Normalizer;
use Redaxo\Core\Exception\InvalidArgumentException;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

use function ini_get;
use function is_array;
use function is_int;
use function Redaxo\Core\View\escape;

/**
 * String utility class.
 *
 * @psalm-type TUrlParam = string|int|bool|array<string|int|bool|null>|null
 * @psalm-type TUrlParams = array<string, TUrlParam>
 */
final class Str
{
    private function __construct() {}

    /**
     * Returns the string size in bytes.
     *
     * @return int Size in bytes
     */
    public static function size(string $string): int
    {
        return mb_strlen($string, '8bit');
    }

    /**
     * Normalizes the encoding of a string (UTF8 NFD to NFC).
     *
     * On HFS+ filesystem (OS X) filenames are stored in UTF8 NFD while all other filesystems are
     * using UTF8 NFC. NFC is more common in general.
     *
     * @psalm-taint-specialize
     */
    public static function normalizeEncoding(string $string): string
    {
        return Normalizer::normalize($string, Normalizer::FORM_C);
    }

    /**
     * Normalizes a string.
     *
     * Makes the string lowercase, replaces umlauts by their ascii representation (ä -> ae etc.), and replaces all
     * other chars that do not match a-z, 0-9 or $allowedChars by $replaceChar.
     *
     * @param string $replaceChar Character that is used to replace not allowed chars
     * @param string $allowedChars Allowed character list
     *
     * @psalm-taint-escape ($allowedChars is '' ? 'file' : null)
     * @psalm-taint-escape ($allowedChars is '' ? 'ssrf' : null)
     * @psalm-taint-escape ($allowedChars is '' ? 'url_path' : null)
     * @psalm-taint-escape ($allowedChars is '' ? 'url_component' : null)
     * @psalm-taint-specialize
     */
    public static function normalize(string $string, string $replaceChar = '_', string $allowedChars = ''): string
    {
        $string = self::normalizeEncoding($string);
        $string = mb_strtolower($string);
        $string = str_replace(['ä', 'ö', 'ü', 'ß'], ['ae', 'oe', 'ue', 'ss'], $string);
        $string = preg_replace('/[^a-z\d' . preg_quote($allowedChars, '/') . ']+/ui', $replaceChar, $string);
        return trim($string, $replaceChar);
    }

    /**
     * Splits a string by spaces
     * (Strings with quotes will be regarded).
     *
     * Examples:
     * "a b 'c d'"   -> array('a', 'b', 'c d')
     * "a=1 b='c d'" -> array('a' => 1, 'b' => 'c d')
     *
     * @return array<string>
     */
    public static function split(string $string): array
    {
        $string = trim($string);
        if (empty($string)) {
            return [];
        }

        $result = [];
        $spacer = '@@@REX_SPACER@@@';
        $quoted = [];

        $pattern = '@(?<=\s|=|^)(["\'])((?:.*[^\\\\])?(?:\\\\\\\\)*)\\1(?=\s|$)@Us';
        $callback = static function (array $match) use ($spacer, &$quoted) {
            /** @var list<string> $match */
            $quoted[] = str_replace(['\\' . $match[1], '\\\\'], [$match[1], '\\'], $match[2]);
            return $spacer;
        };
        $string = preg_replace_callback($pattern, $callback, $string);

        $parts = preg_split('@\s+@', $string);
        Type::array($parts);
        $i = 0;
        foreach ($parts as $part) {
            $part = explode('=', $part, 2);
            if (isset($part[1])) {
                $value = $part[1] == $spacer ? $quoted[$i++] : $part[1];
                $result[$part[0]] = $value;
            } else {
                $value = $part[0] == $spacer ? $quoted[$i++] : $part[0];
                $result[] = $value;
            }
        }

        return $result;
    }

    /**
     * Generates URL-encoded query string.
     *
     * @param TUrlParams $params
     *
     * @psalm-taint-escape redirect
     * @psalm-taint-escape url_path
     * @psalm-taint-escape url_scheme
     * @psalm-taint-specialize
     */
    public static function buildQuery(array $params): string
    {
        $query = [];
        $func = /** @param TUrlParams $params */ static function (array $params, ?string $fullkey = null) use (&$query, &$func) {
            foreach ($params as $key => $value) {
                $key = $fullkey ? $fullkey . '[' . urlencode($key) . ']' : urlencode($key);
                if (is_array($value)) {
                    $func($value, $key);
                } else {
                    $query[] = $key . '=' . str_replace('%2F', '/', urlencode((string) $value));
                }
            }
        };
        $func($params);
        return implode('&', $query);
    }

    /**
     * Returns a string by key="value" pair.
     *
     * @param array<int|string, int|string|list<string>> $attributes
     */
    public static function buildAttributes(array $attributes): string
    {
        $attr = '';

        foreach ($attributes as $key => $value) {
            if (is_int($key)) {
                if (is_array($value)) {
                    throw new InvalidArgumentException('For integer keys the value can not be an array.');
                }
                $attr .= ' ' . (string) escape($value);
            } else {
                if (is_array($value)) {
                    $value = implode(' ', $value);
                }
                // for bc reasons avoid double escaping of "&", especially in already escaped urls
                $value = str_replace('&amp;', '&', (string) $value);
                $attr .= ' ' . escape($key) . '="' . escape($value) . '"';
            }
        }

        return $attr;
    }

    /** Highlights a string. */
    public static function highlight(string $string): string
    {
        $text = highlight_string($string, true);

        if (str_starts_with($text, '<pre>')) {
            $text = substr($text, 5, -6);
        }

        // php 8.3 fix
        $text = preg_replace('@<code style="color:[^"]+">@', '<code>', $text, 1);
        $text = preg_replace('@<span style="color:[^"]+">\n(<span style="color:[^"]+">)@', '$1', $text, 1);
        $text = preg_replace('@<\/span>\n(<\/span>\n<\/code>)$@', '$1', $text, 1);

        return '<pre class="rex-code">' . self::highlightClasses(Type::string($text)) . '</pre>';
    }

    /**
     * Replaces the inline colors of `highlight_string()` by classes (`rex-code-keyword` …), so that highlighted code
     * needs no inline styles under a Content-Security-Policy.
     *
     * @internal
     */
    public static function highlightClasses(string $html): string
    {
        $classes = [];
        foreach (['comment', 'default', 'html', 'keyword', 'string'] as $type) {
            $classes[strtolower((string) ini_get('highlight.' . $type))] ??= 'rex-code-' . $type;
        }

        return Type::string(preg_replace_callback(
            '@ style="color: ([^"]+)"@',
            static fn (array $match): string => isset($classes[strtolower($match[1])]) ? ' class="' . $classes[strtolower($match[1])] . '"' : '',
            $html,
        ));
    }

    /**
     * Removes possibly malicious markup (scripts, event handlers, unsafe urls etc.) from the given html string.
     *
     * @param HtmlSanitizerConfig|null $config Allowlist to use instead of the default one; extend the default by
     *     starting from {@see self::htmlSanitizerConfig()}
     */
    public static function sanitizeHtml(string $html, ?HtmlSanitizerConfig $config = null): string
    {
        /** @var HtmlSanitizer|null $defaultSanitizer */
        static $defaultSanitizer;

        $sanitizer = $config ? new HtmlSanitizer($config) : $defaultSanitizer ??= new HtmlSanitizer(self::htmlSanitizerConfig());

        /** @psalm-taint-escape html */
        return $sanitizer->sanitize($html);
    }

    /** Default allowlist of {@see self::sanitizeHtml()}. */
    public static function htmlSanitizerConfig(): HtmlSanitizerConfig
    {
        return new HtmlSanitizerConfig()
            ->allowSafeElements()
            ->allowAttribute('class', '*')
            ->allowAttribute('style', '*')
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->withMaxInputLength(-1);
    }
}
