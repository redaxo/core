<?php

/**
 * @package redaxo\mediapool
 */
final class rex_mediapool
{
    /**
     * Erstellt einen Filename der eindeutig ist für den Medienpool.
     *
     * @param string $mediaName Dateiname
     * @param bool $doSubindexing
     *
     * @psalm-taint-escape file
     * @psalm-taint-escape ssrf
     * @psalm-taint-escape url_path
     * @psalm-taint-escape url_component
     * @psalm-taint-specialize
     */
    public static function filename(string $mediaName, $doSubindexing = true): string
    {
        // ----- neuer filename und extension holen
        $newMediaName = rex_string::normalize(mb_scrub($mediaName, 'UTF-8'), '_', '.-@');

        $pos = strrpos($newMediaName, '.');
        if (false !== $pos) {
            $newMediaBaseName = substr($newMediaName, 0, strlen($newMediaName) - (strlen($newMediaName) - $pos));
            $newMediaExtension = substr($newMediaName, $pos, strlen($newMediaName) - $pos);
        } else {
            $newMediaBaseName = $newMediaName;
            $newMediaExtension = '';
        }

        // ---- ext checken - alle scriptendungen rausfiltern
        if (!self::isAllowedExtension($newMediaName)) {
            // make sure we dont add a 2nd file-extension to the file,
            // because some webspaces execute files like file.php.txt as a php script
            $newMediaBaseName .= str_replace('.', '_', $newMediaExtension);
            $newMediaExtension = '.txt';
        }

        // no base name left, e.g. because it consisted of non-latin characters only
        if ('' === $newMediaBaseName || str_starts_with($newMediaBaseName, '.')) {
            $newMediaBaseName = '_' . $newMediaBaseName;
        }

        $newMediaName = $newMediaBaseName . $newMediaExtension;

        if ($doSubindexing || $mediaName != $newMediaName) {
            // ----- datei schon vorhanden -> namen aendern -> _1 ..
            $cnt = 0;
            while (is_file(rex_path::media($newMediaName)) || rex_media::get($newMediaName)) {
                ++$cnt;
                $newMediaName = $newMediaBaseName . '_' . $cnt . $newMediaExtension;
            }
        }

        return $newMediaName;
    }

    /** @return bool|string */
    public static function mediaIsInUse(string $filename)
    {
        $sql = rex_sql::factory();

        // FIXME move structure stuff into structure addon
        $values = [];
        for ($i = 1; $i < 21; ++$i) {
            $values[] = 'value' . $i . ' REGEXP ' . $sql->escape('(^|[^[:alnum:]+_-])' . $filename);
        }

        $files = [];
        $filelists = [];
        $escapedFilename = $sql->escape($filename);
        for ($i = 1; $i < 11; ++$i) {
            $files[] = 'media' . $i . ' = ' . $escapedFilename;
            $filelists[] = 'FIND_IN_SET(' . $escapedFilename . ', medialist' . $i . ')';
        }

        $where = '';
        $where .= implode(' OR ', $files) . ' OR ';
        $where .= implode(' OR ', $filelists) . ' OR ';
        $where .= implode(' OR ', $values);
        $query = 'SELECT DISTINCT article_id, clang_id FROM ' . rex::getTablePrefix() . 'article_slice WHERE ' . $where;

        $warning = [];
        $res = $sql->getArray($query);
        if ($sql->getRows() > 0) {
            $warning[0] = rex_i18n::msg('pool_file_in_use_articles') . '<ul>';
            foreach ($res as $artArr) {
                $aid = (int) $artArr['article_id'];
                $clang = (int) $artArr['clang_id'];
                $ooa = rex_article::get($aid, $clang);
                $name = ($ooa) ? rex_escape($ooa->getName()) : '';
                $warning[0] .= '<li><a href="javascript:openPage(\'' . rex_url::backendPage('content', ['article_id' => $aid, 'mode' => 'edit', 'clang' => $clang]) . '\')">' . $name . '</a></li>';
            }
            $warning[0] .= '</ul>';
        }

        // ----- EXTENSION POINT
        $warning = rex_extension::registerPoint(new rex_extension_point('MEDIA_IS_IN_USE', $warning, [
            'filename' => $filename,
        ]));

        if (!empty($warning)) {
            return '<br /><br />' . implode('', $warning);
        }

        return false;
    }

    /** check if mediatpye(extension) is allowed for upload. */
    public static function isAllowedExtension(string $filename, array $args = []): bool
    {
        $fileExt = mb_strtolower(rex_file::extension($filename));

        if ('' === $filename || str_contains($fileExt, ' ') || '' === $fileExt) {
            return false;
        }

        if (str_starts_with($fileExt, 'php')) {
            return false;
        }

        // A blocked extension must not appear as a dot-separated segment anywhere in the filename,
        // to prevent double/multi extension vulnerabilities: some webspaces execute a file named
        // e.g. `foo.php.txt` or `foo.php.any.jpg` as php. Matching whole segments (instead of a
        // substring) avoids false positives like `foo.json` (contains `.js`) or `js_datei.txt`.
        $blockedExtensions = self::getBlockedExtensions();
        foreach (explode('.', mb_strtolower($filename)) as $segment) {
            if (in_array($segment, $blockedExtensions, true)) {
                return false;
            }
        }

        $allowedExtensions = self::getAllowedExtensions($args);
        return !count($allowedExtensions) || in_array($fileExt, $allowedExtensions);
    }

    /**
     * Checks file against optional property `allowed_mime_types`.
     *
     * @param string $path Path to the physical file
     * @param string|null $filename Optional filename, will be used for extracting the file extension.
     *                              If not given, the extension is extracted from `$path`.
     */
    public static function isAllowedMimeType(string $path, ?string $filename = null): bool
    {
        $allowedMimetypes = self::getAllowedMimeTypes();

        if (!$allowedMimetypes) {
            return true;
        }

        $extension = mb_strtolower(rex_file::extension($filename ?: $path));

        if (!isset($allowedMimetypes[$extension])) {
            return false;
        }

        $mimeType = rex_file::mimeType($path, $filename);

        return in_array($mimeType, $allowedMimetypes[$extension]);
    }

    /**
     * Get allowed mediatype extensions given via media widget "types" param.
     *
     * @param array $args widget params
     *
     * @return array allowedExtensions
     */
    public static function getAllowedExtensions(array $args = []): array
    {
        $blockedExtensions = self::getBlockedExtensions();

        $allowedExtensions = [];
        if (isset($args['types'])) {
            foreach (explode(',', $args['types']) as $ext) {
                $ext = ltrim($ext, '.');
                $ext = mb_strtolower($ext);
                if (!in_array($ext, $blockedExtensions)) { // allowedExtensions cannot override any blockedExtensions entry from master
                    $allowedExtensions[] = $ext;
                }
            }
        }
        return $allowedExtensions;
    }

    /**
     * Get global blocked mediatype extensions.
     *
     * @return array blocked mediatype extensions
     */
    public static function getBlockedExtensions(): array
    {
        return rex_addon::get('mediapool')->getProperty('blocked_extensions');
    }

    /**
     * Get global list of allowed mime types.
     *
     * @return array<string, list<string>> Mapping of file extensions to corresponding list of allowed mime types
     */
    public static function getAllowedMimeTypes(): array
    {
        return rex_addon::get('mediapool')->getProperty('allowed_mime_types', []);
    }

    /**
     * Set global list of allowed mime types.
     *
     * @param array<string, list<string>> $mimeTypes Mapping of file extensions to corresponding list of allowed mime types
     */
    public static function setAllowedMimeTypes(array $mimeTypes): void
    {
        rex_addon::get('mediapool')->setProperty('allowed_mime_types', $mimeTypes);
    }
}
