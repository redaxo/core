<?php

/**
 * Benutzt den Konsolen convert oder ffmpeg Befehl.
 *
 * @author jan
 *
 * @package redaxo\media-manager
 */

class rex_effect_convert2img extends rex_effect_abstract
{
    private const CONVERT_TYPES = [
        'pdf',
        'ps',
        'psd',
        'tif',
        'tiff',
        'bmp',
        'eps',
        'ico',
        'svg',
    ];

    private const VIDEO_TO_IMAGE_TYPES = [
        'mp4',
        'm4v',
        'avi',
        'mov',
    ];

    private const CONVERT_TO = [
        'jpg' => [
            'ext' => 'jpg',
            'content-type' => 'image/jpeg',
        ],
        'png' => [
            'ext' => 'png',
            'content-type' => 'image/png',
        ],
    ];

    private const DENSITIES = [100, 150, 200, 300, 600];
    private const DENSITY_DEFAULT = 150;
    private const CONVERT_TOS = ['jpg', 'png'];
    private const CONVERT_TO_DEFAULT = 'jpg';

    public function execute()
    {
        if (!isset(self::CONVERT_TO[(string) $this->params['convert_to']])) {
            $convertTo = self::CONVERT_TO[self::CONVERT_TO_DEFAULT];
        } else {
            $convertTo = self::CONVERT_TO[(string) $this->params['convert_to']];
        }

        if ($this->isVideoToImageConversionSupported()) {
            $inputFile = rex_type::notNull($this->media->getMediaPath());

            // Try to get the duration of the video using ffprobe
            $ffprobeCmd = 'ffprobe -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 ' . escapeshellarg($inputFile);
            $duration = exec($ffprobeCmd);

            if ($duration) {
                $timestamp = gmdate('H:i:s', (int) floor((float) $duration / 2));
            } else {
                $timestamp = '00:00:01';
            }

            $outputFile = rex_path::addonCache('media_manager', 'media_manager__convert2img_' . md5($inputFile) . '.' . $convertTo['ext']);

            $cmd = 'ffmpeg -y -i ' . escapeshellarg($inputFile) . ' -ss ' . escapeshellarg($timestamp) . ' -vframes 1 ' . escapeshellarg($outputFile);
            exec($cmd, $out, $ret);

            if (0 !== $ret) {
                throw new rex_exception('Unable to exec command ' . $cmd);
            }

            $this->media->setSourcePath($outputFile);
            $this->media->refreshImageDimensions();
            $this->media->setFormat($convertTo['ext']);
            $this->media->setHeader('Content-Type', $convertTo['content-type']);
            $filename = $this->media->getMediaFilename();
            $this->media->setMediaFilename($filename);
            register_shutdown_function(static function () use ($outputFile) {
                rex_file::delete($outputFile);
            });
            return;
        }

        $density = (int) $this->params['density'];

        $color = $this->params['color'] ?? '';

        if (!in_array($density, self::DENSITIES)) {
            $density = self::DENSITY_DEFAULT;
        }

        $fromPath = realpath($this->media->getMediaPath());
        $ext = rex_file::extension($fromPath);

        if (!$ext) {
            return;
        }

        if (!in_array(strtolower($ext), self::CONVERT_TYPES)) {
            return;
        }

        // PDF: Poppler first – faster and without the Ghostscript delegate that ImageMagick policies often block
        if ('pdf' === strtolower($ext) && false !== $fromPath && $this->convertPdfWithPoppler($fromPath, $density, (string) $color, $convertTo)) {
            return;
        }

        if (class_exists(Imagick::class)) {
            $imagick = new Imagick();
            $imagick->setResolution($density, $density);
            $imagick->readImage($fromPath . '[0]');

            if ('' != $color) {
                $imagick->setImageBackgroundColor($color);
                $imagick->setImageAlphaChannel(Imagick::ALPHACHANNEL_REMOVE);
                $imagick->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);
            }

            $imagick->transformImageColorspace(Imagick::COLORSPACE_RGB);
            $imagick->setImageFormat($convertTo['ext']);

            $gd = imagecreatefromstring($imagick->getImageBlob());

            $this->media->setImage($gd);
            $this->media->setFormat($convertTo['ext']);
            $this->media->setHeader('Content-Type', $convertTo['content-type']);
            $this->media->refreshImageDimensions();

            return;
        }

        $convertPath = self::getConvertPath();

        if ('' == $convertPath) {
            return;
        }

        $filename = $this->media->getMediaFilename();
        $filenameWoExt = substr($filename, 0, strlen($filename) - strlen($ext));

        $toPath = rex_path::addonCache('media_manager', 'media_manager__convert2img_' . md5($this->media->getMediaPath()) . '_' . $filenameWoExt . $convertTo['ext']);

        $addColor = '' != $color ? ' -background ' . escapeshellarg($color) . ' -flatten' : '';

        $cmd = $convertPath . ' -density ' . $density . ' ' . escapeshellarg($fromPath . '[0]') . '  ' . $addColor . ' -colorspace RGB ' . escapeshellarg($toPath);
        exec($cmd, $out, $ret);

        if (0 != $ret) {
            if ($error = error_get_last()) {
                throw new rex_exception('Unable to exec command ' . $cmd . ': ' . $error['message']);
            }
            throw new rex_exception('Unable to exec command ' . $cmd);
        }

        $this->media->setSourcePath($toPath);
        $this->media->refreshImageDimensions();
        $this->media->setFormat($convertTo['ext']);
        $this->media->setMediaFilename($filename);
        $this->media->setHeader('Content-Type', $convertTo['content-type']);

        register_shutdown_function(static function () use ($toPath) {
            rex_file::delete($toPath);
        });
    }

    public function getName()
    {
        return rex_i18n::msg('media_manager_effect_convert2img');
    }

    public function getParams()
    {
        $notSupported = [];
        if (!class_exists(Imagick::class) && '' == self::getConvertPath()) {
            $notSupported[] = '<strong>' . rex_i18n::msg('media_manager_effect_convert2img_noimagemagick') . '</strong> ';
        }

        if (!$this->isFfmpegAvailable()) {
            $notSupported[] = '<strong>' . rex_i18n::msg('media_manager_effect_convert2img_videoconverternotfound') . '</strong> ';
        }

        return [
            [
                'label' => rex_i18n::msg('media_manager_effect_convert2img_convertto'),
                'name' => 'convert_to',
                'type' => 'select',
                'options' => self::CONVERT_TOS,
                'default' => self::CONVERT_TO_DEFAULT,
                'prefix' => implode('<br>', $notSupported),
                'notice' => rex_i18n::msg('media_manager_effect_convert2img_convertto_notice'),
            ],
            [
                'label' => rex_i18n::msg('media_manager_effect_convert2img_density'),
                'name' => 'density',
                'type' => 'select',
                'options' => self::DENSITIES,
                'default' => self::DENSITY_DEFAULT,
                'notice' => rex_i18n::msg('media_manager_effect_convert2img_density_notice'),
            ],
            [
                'label' => rex_i18n::msg('media_manager_effect_convert2img_color'),
                'name' => 'color',
                'type' => 'int',
                'notice' => rex_i18n::msg('media_manager_effect_convert2img_color_notice'),
            ],
        ];
    }

    /**
     * Renders the first page of a PDF with Poppler (pdftocairo). Returns false if Poppler is not available or fails,
     * so that the ImageMagick based conversion is used instead.
     *
     * @param array{ext: string, content-type: string} $convertTo
     */
    private function convertPdfWithPoppler(string $fromPath, int $density, string $color, array $convertTo): bool
    {
        $pdftocairo = self::getPdftocairoPath();
        if ('' === $pdftocairo) {
            return false;
        }

        $rgb = self::parseColor($color);
        $transparent = null === $rgb && 'png' === $convertTo['ext'];

        $toBase = rex_path::addonCache('media_manager', 'media_manager__convert2img_' . md5($fromPath) . '_poppler');
        $toPath = $toBase . '.png';
        rex_dir::create(dirname($toBase));

        $cmd = escapeshellarg($pdftocairo) . ' -png -singlefile -f 1 -l 1 -r ' . $density . ($transparent ? ' -transp' : '')
            . ' ' . escapeshellarg($fromPath) . ' ' . escapeshellarg($toBase) . ' 2>&1';
        exec($cmd, $out, $ret);

        $gd = 0 === $ret && is_file($toPath) ? @imagecreatefrompng($toPath) : false;
        rex_file::delete($toPath);
        if (false === $gd) {
            return false;
        }

        $flat = null !== $rgb ? imagecreatetruecolor(imagesx($gd), imagesy($gd)) : false;
        if (null !== $rgb && false !== $flat) {
            imagefill($flat, 0, 0, (int) imagecolorallocate($flat, $rgb[0], $rgb[1], $rgb[2]));
            imagecopy($flat, $gd, 0, 0, 0, 0, imagesx($gd), imagesy($gd));
            $gd = $flat;
        }

        $this->media->setImage($gd);
        $this->media->setFormat($convertTo['ext']);
        $this->media->setHeader('Content-Type', $convertTo['content-type']);
        $this->media->refreshImageDimensions();

        return true;
    }

    /** @return array{int, int, int}|null */
    private static function parseColor(string $color): ?array
    {
        $hex = ltrim(trim($color), '#');
        if (3 === strlen($hex)) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (1 !== preg_match('/^[0-9a-f]{6}$/i', $hex)) {
            return null;
        }

        return [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];
    }

    private static function getPdftocairoPath(): string
    {
        if (!function_exists('exec')) {
            return '';
        }

        $out = [];
        exec('command -v pdftocairo || which pdftocairo', $out, $ret);

        return 0 === $ret && isset($out[0]) ? (string) $out[0] : '';
    }

    /** @return string */
    private function getConvertPath()
    {
        $path = '';

        if (function_exists('exec')) {
            $out = [];
            $cmd = 'command -v convert || which convert';
            exec($cmd, $out, $ret);

            if (0 === $ret) {
                $path = (string) $out[0];
            }
        }
        return $path;
    }

    private function isVideoToImageConversionSupported(): bool
    {
        $inputFile = $this->media->getMediaPath();

        if (null === $inputFile) {
            return false;
        }

        $inputExt = pathinfo($inputFile, PATHINFO_EXTENSION);

        if ($this->isFfmpegAvailable()) {
            return in_array($inputExt, self::VIDEO_TO_IMAGE_TYPES);
        }
        return false;
    }

    private function isFfmpegAvailable(): bool
    {
        if (!function_exists('exec')) {
            return false;
        }
        $ffmpegPath = 'ffmpeg'; // change to full path if necessary
        $output = [];
        $returnVar = -1;

        exec($ffmpegPath . ' -version', $output, $returnVar);
        return 0 === $returnVar;
    }
}
