<?php

namespace Redaxo\Core\Tests\MediaPool;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Exception\UserMessageException;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Filesystem\Dir;
use Redaxo\Core\Filesystem\File;
use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\Fixtures\TestMediaMetaSchema;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Language\Language;
use Redaxo\Core\MediaPool\ExtensionPoint\MediaAdding;
use Redaxo\Core\MediaPool\ExtensionPoint\MediaListQuery;
use Redaxo\Core\MediaPool\ExtensionPoint\MediaUpdated;
use Redaxo\Core\MediaPool\FocusPoint;
use Redaxo\Core\MediaPool\Media;
use Redaxo\Core\MediaPool\MediaHandler;
use Redaxo\Core\MediaPool\MediaKind;
use Redaxo\Core\MediaPool\MediaPool;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Util\Formatter;
use Redaxo\Core\Util\Pager;
use Redaxo\Core\Util\Type;
use ReflectionMethod;
use ReflectionProperty;
use Symfony\Component\HttpFoundation\File\File as SymfonyFile;
use Symfony\Component\HttpFoundation\File\UploadedFile;

use function array_slice;
use function count;
use function function_exists;
use function strlen;

use const UPLOAD_ERR_INI_SIZE;
use const UPLOAD_ERR_NO_FILE;
use const UPLOAD_ERR_PARTIAL;

/** @internal */
final class MediaHandlerTest extends TestCase
{
    private const EVIL_SVG = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><circle r="1" onclick="alert(2)"/></svg>';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Dir::create(self::getPath());
    }

    #[Override]
    protected function tearDown(): void
    {
        parent::tearDown();

        Dir::delete(self::getPath());
        Dir::delete(self::getTempPath());
    }

    private static function getPath(string $file = ''): string
    {
        return Path::coreData('tests/MediaHandlerTest/' . $file);
    }

    private static function getTempPath(): string
    {
        return Path::coreCache('mediapool/sanitize');
    }

    private static function moveMedia(string $srcFile, string $dstFile, ?string $type): void
    {
        new ReflectionMethod(MediaHandler::class, 'moveMedia')->invoke(null, $srcFile, $dstFile, $type);
    }

    private static function assertSanitized(string $file): void
    {
        $content = File::get($file);

        self::assertIsString($content);
        self::assertStringNotContainsString('<script', $content);
        self::assertStringNotContainsString('onclick', $content);
        self::assertStringContainsString('<circle', $content);
    }

    public function testMoveSanitizesSvg(): void
    {
        $srcFile = self::getPath('source.svg');
        $dstFile = self::getPath('target.svg');
        File::put($srcFile, self::EVIL_SVG);

        self::moveMedia($srcFile, $dstFile, 'image/svg+xml');

        self::assertSanitized($dstFile);
        self::assertFileDoesNotExist($srcFile);
    }

    /**
     * Uploads are sanitized before they are moved, so the source file is a php upload temp file without extension.
     * The svg must be detected via the mime type or via the extension of the target file.
     */
    public function testMoveSanitizesSvgWithoutSourceExtension(): void
    {
        $srcFile = self::getPath('phpUpl04d');
        $dstFile = self::getPath('target.svg');
        File::put($srcFile, self::EVIL_SVG);

        self::moveMedia($srcFile, $dstFile, null);

        self::assertSanitized($dstFile);
    }

    public function testMoveSanitizesSvgInPlace(): void
    {
        $file = self::getPath('inplace.svg');
        File::put($file, self::EVIL_SVG);

        self::moveMedia($file, $file, 'image/svg+xml');

        self::assertSanitized($file);
    }

    public function testMoveRejectsUnparsableSvg(): void
    {
        $srcFile = self::getPath('source.svg');
        $dstFile = self::getPath('target.svg');
        File::put($srcFile, '<svg><unclosed &&&');

        try {
            self::moveMedia($srcFile, $dstFile, 'image/svg+xml');
            self::fail('Expected a UserMessageException');
        } catch (UserMessageException) {
            // expected
        }

        self::assertFileDoesNotExist($dstFile);
    }

    public function testMoveKeepsOtherFilesUntouched(): void
    {
        $srcFile = self::getPath('source.txt');
        $dstFile = self::getPath('target.txt');
        File::put($srcFile, self::EVIL_SVG);

        self::moveMedia($srcFile, $dstFile, 'text/plain');

        self::assertSame(self::EVIL_SVG, File::get($dstFile));
        self::assertFileDoesNotExist($srcFile);
    }

    public function testMoveRemovesTempFile(): void
    {
        $srcFile = self::getPath('source.svg');
        $dstFile = self::getPath('target.svg');
        File::put($srcFile, self::EVIL_SVG);

        self::moveMedia($srcFile, $dstFile, 'image/svg+xml');

        self::assertSame([], glob(self::getTempPath() . '/*') ?: []);
    }

    public function testAddMediaClearsInstancePool(): void
    {
        $srcFile = self::getPath('media_handler_test.txt');
        File::put($srcFile, 'test');

        $filename = MediaPool::filename('media_handler_test.txt');

        // populate the instance pools, including a cached null for the not yet existing media
        $media = Media::get($filename);
        self::assertNull($media);
        $rootMedia = Media::getRootMedia();

        $addedMedia = MediaHandler::add([
            'category_id' => null,
            'title' => 'test',
            'file' => new SymfonyFile($srcFile),
        ], subindexing: false);

        try {
            self::assertSame($filename, $addedMedia->fileName);
            self::assertSame($filename, Media::get($filename)?->fileName);

            $rootMediaNames = array_map(static fn (Media $media) => $media->fileName, Media::getRootMedia());
            self::assertCount(count($rootMedia) + 1, $rootMediaNames);
            self::assertContains($filename, $rootMediaNames);
        } finally {
            MediaHandler::delete($filename);
        }
    }

    public function testAddMediaCanBeRejected(): void
    {
        $srcFile = self::getPath('media_handler_test.txt');
        File::put($srcFile, 'test');

        $filename = MediaPool::filename('media_handler_test.txt');

        $extensions = Type::array(new ReflectionProperty(Extension::class, 'extensions')->getValue());

        try {
            Extension::register(MediaAdding::class, static function (MediaAdding $ep) use ($filename, $srcFile): string {
                self::assertSame($filename, $ep->fileName);
                self::assertSame($srcFile, $ep->path);
                self::assertFalse($ep->isUpload);

                return 'rejected';
            });

            MediaHandler::add([
                'category_id' => null,
                'title' => 'test',
                'file' => new SymfonyFile($srcFile),
            ], subindexing: false);

            self::fail('Expected a UserMessageException');
        } catch (UserMessageException $e) {
            self::assertSame('rejected', $e->getMessage());
            self::assertNull(Media::get($filename));
            self::assertFileDoesNotExist(Path::media($filename));
        } finally {
            new ReflectionProperty(Extension::class, 'extensions')->setValue(null, $extensions);
        }
    }

    public function testMediaListQueryCanBeExtended(): void
    {
        $filenames = [];
        foreach (['a', 'b'] as $suffix) {
            $srcFile = self::getPath('media_list_query_' . $suffix . '.txt');
            File::put($srcFile, 'test');
            $filenames[] = MediaHandler::add([
                'category_id' => null,
                'title' => 'test',
                'file' => new SymfonyFile($srcFile),
            ], subindexing: false)->fileName;
        }

        $extensions = Type::array(new ReflectionProperty(Extension::class, 'extensions')->getValue());

        try {
            $counted = [];
            Extension::register(MediaListQuery::class, static function (MediaListQuery $ep) use ($filenames, &$counted): string {
                $counted[] = $ep->count;
                $ep->params['only'] = $filenames[0];

                // the data query already ends with ORDER BY and LIMIT, so the condition is added to the WHERE clause
                return str_replace(' WHERE ', ' WHERE m.filename = :only AND ', $ep->subject);
            });

            $pager = new Pager(10);
            $items = MediaHandler::getList(['term' => 'media_list_query'], pager: $pager);

            self::assertSame([true, false], $counted);
            self::assertSame(1, $pager->getRowCount());
            self::assertSame([$filenames[0]], array_map(static fn (Media $media) => $media->fileName, $items));
        } finally {
            new ReflectionProperty(Extension::class, 'extensions')->setValue(null, $extensions);
            foreach ($filenames as $filename) {
                MediaHandler::delete($filename);
            }
        }
    }

    public function testUpdateMediaDispatchesPreviousState(): void
    {
        $srcFile = self::getPath('media_handler_test.txt');
        File::put($srcFile, 'test');

        $filename = MediaHandler::add([
            'category_id' => null,
            'title' => 'old title',
            'file' => new SymfonyFile($srcFile),
        ], subindexing: false)->fileName;

        $extensions = Type::array(new ReflectionProperty(Extension::class, 'extensions')->getValue());

        try {
            $events = [];
            Extension::register(MediaUpdated::class, static function (MediaUpdated $ep) use (&$events): void {
                $events[] = $ep;
            });

            $media = MediaHandler::edit($filename, 1, ['title' => 'new title']);

            self::assertSame('new title', $media->title);
            self::assertCount(1, $events);
            self::assertSame($media, $events[0]->media);
            self::assertSame('old title', $events[0]->previous->title);
        } finally {
            new ReflectionProperty(Extension::class, 'extensions')->setValue(null, $extensions);
            MediaHandler::delete($filename);
        }
    }

    public function testSaveMetaValues(): void
    {
        $srcFile = self::getPath('media_handler_test.txt');
        File::put($srcFile, 'test');

        $filename = MediaHandler::add([
            'category_id' => null,
            'title' => 'test',
            'file' => new SymfonyFile($srcFile),
        ], ['ai_generated' => true, 'alt' => 'old alt'], subindexing: false)->fileName;

        try {
            $meta = TestMediaMetaSchema::of(Type::notNull(Media::get($filename)));
            self::assertTrue($meta->aiGenerated);
            self::assertSame('old alt', $meta->alt);

            // values missing in the array are kept
            $media = MediaHandler::edit($filename, 1, [], ['alt' => 'new alt']);

            $meta = TestMediaMetaSchema::of($media);
            self::assertTrue($meta->aiGenerated);
            self::assertSame('new alt', $meta->alt);
        } finally {
            MediaHandler::delete($filename);
        }
    }

    public function testAddUpload(): void
    {
        $srcFile = self::getPath('phpUpl04d');
        File::put($srcFile, 'test');

        $isUpload = null;
        $extensions = Type::array(new ReflectionProperty(Extension::class, 'extensions')->getValue());
        Extension::register(MediaAdding::class, static function (MediaAdding $ep) use (&$isUpload): void {
            $isUpload = $ep->isUpload;
        });

        try {
            $media = MediaHandler::add([
                'file' => new UploadedFile($srcFile, 'media_handler_test.txt', test: true),
                'category_id' => null,
            ], subindexing: false);
        } finally {
            new ReflectionProperty(Extension::class, 'extensions')->setValue(null, $extensions);
        }

        try {
            self::assertTrue($isUpload);
            self::assertSame('media_handler_test.txt', $media->fileName);
            self::assertSame('', $media->title);
            self::assertFileDoesNotExist($srcFile);
        } finally {
            MediaHandler::delete($media->fileName);
        }
    }

    #[DataProvider('provideAddRejectsFailedUpload')]
    public function testAddRejectsFailedUpload(string $expectedMessage, int $error): void
    {
        $this->expectException(UserMessageException::class);
        $this->expectExceptionMessageIsOrContains($expectedMessage);

        MediaHandler::add([
            'file' => new UploadedFile(self::getPath('phpUpl04d'), 'media_handler_test.txt', error: $error, test: true),
            'category_id' => null,
        ]);
    }

    /** @return iterable<int, array{string, int}> */
    public static function provideAddRejectsFailedUpload(): iterable
    {
        yield [I18n::msg('pool_file_upload_error_size', Formatter::bytes(Request::getMaxUploadSize())), UPLOAD_ERR_INI_SIZE];
        yield [I18n::msg('pool_file_not_found'), UPLOAD_ERR_NO_FILE];
        yield [I18n::msg('pool_file_upload_error'), UPLOAD_ERR_PARTIAL];
    }

    public function testAddRejectsNonUploadedFile(): void
    {
        $srcFile = self::getPath('phpUpl04d');
        File::put($srcFile, 'test');

        $this->expectException(UserMessageException::class);
        $this->expectExceptionMessageIsOrContains(I18n::msg('pool_file_upload_error'));

        // without test mode the file must have been uploaded via http
        MediaHandler::add(['file' => new UploadedFile($srcFile, 'media_handler_test.txt'), 'category_id' => null]);
    }

    public function testEditFocusPoint(): void
    {
        $srcFile = self::getPath('media_handler_test.txt');
        File::put($srcFile, 'content');

        $media = MediaHandler::add([
            'file' => new SymfonyFile($srcFile),
            'category_id' => null,
            'title' => 'title',
        ], subindexing: false);
        $filename = $media->fileName;

        try {
            self::assertNull($media->focusPoint);

            $media = MediaHandler::edit($filename, Language::getCurrentId(), ['focus_point' => new FocusPoint(20, 80.5)]);
            self::assertSame('20.0,80.5', (string) $media->focusPoint);

            // other edits keep the point
            $media = MediaHandler::edit($filename, Language::getCurrentId(), ['title' => 'other title']);
            self::assertSame('20.0,80.5', (string) $media->focusPoint);

            $media = MediaHandler::edit($filename, Language::getCurrentId(), ['focus_point' => null]);
            self::assertNull($media->focusPoint);
        } finally {
            MediaHandler::delete($filename);
        }
    }

    #[DataProvider('provideEditReplacingFileResetsFocusPoint')]
    public function testEditReplacingFileResetsFocusPoint(?string $expected, int $width, int $height): void
    {
        $srcFile = self::getPath('focus.gif');
        File::put($srcFile, self::gif(40, 30));

        $filename = MediaHandler::add([
            'file' => new SymfonyFile($srcFile),
            'category_id' => null,
            'title' => 'title',
        ], subindexing: false)->fileName;

        try {
            MediaHandler::edit($filename, 1, ['focus_point' => new FocusPoint(20, 80)]);

            $newFile = self::getPath('replacement.gif');
            File::put($newFile, self::gif($width, $height));

            // the picker sends the point it shows, which is the one of the previous image
            $media = MediaHandler::edit($filename, 1, ['file' => new SymfonyFile($newFile), 'focus_point' => new FocusPoint(20, 80)]);

            self::assertSame($expected, $media->focusPoint?->__toString());
        } finally {
            MediaHandler::delete($filename);
        }
    }

    /** @return iterable<string, array{?string, int, int}> */
    public static function provideEditReplacingFileResetsFocusPoint(): iterable
    {
        yield 'same size' => ['20.0,80.0', 40, 30];
        yield 'other size' => [null, 30, 40];
    }

    /** A GIF of the given size, reduced to what `getimagesize()` reads. */
    private static function gif(int $width, int $height): string
    {
        return 'GIF89a' . pack('vv', $width, $height) . "\x80\x00\x00\x00\x00\x00\xff\xff\xff" . ',' . pack('vvvv', 0, 0, $width, $height) . "\x00\x02\x02\x44\x01\x00;";
    }

    #[DataProvider('provideSizeRespectsExifOrientation')]
    public function testSizeRespectsExifOrientation(int $expectedWidth, int $expectedHeight, int $orientation): void
    {
        if (!function_exists('exif_read_data')) {
            self::markTestSkipped('The exif extension is required.');
        }

        $srcFile = self::getPath('orientation.jpg');
        File::put($srcFile, self::jpeg(40, 30, 1));

        $media = MediaHandler::add([
            'file' => new SymfonyFile($srcFile),
            'category_id' => null,
            'title' => 'title',
        ], subindexing: false);
        $filename = $media->fileName;

        try {
            self::assertSame([40, 30], [$media->width, $media->height]);

            $newFile = self::getPath('replacement.jpg');
            File::put($newFile, self::jpeg(40, 30, $orientation));
            $media = MediaHandler::edit($filename, 1, ['file' => new SymfonyFile($newFile)]);

            self::assertSame([$expectedWidth, $expectedHeight], [$media->width, $media->height]);
        } finally {
            MediaHandler::delete($filename);
        }

        File::put($srcFile, self::jpeg(40, 30, $orientation));
        $media = MediaHandler::add([
            'file' => new SymfonyFile($srcFile),
            'category_id' => null,
            'title' => 'title',
        ], subindexing: false);

        try {
            self::assertSame([$expectedWidth, $expectedHeight], [$media->width, $media->height]);
        } finally {
            MediaHandler::delete($media->fileName);
        }
    }

    /** @return iterable<string, array{int, int, int}> */
    public static function provideSizeRespectsExifOrientation(): iterable
    {
        yield 'upright' => [40, 30, 1];
        yield 'upside down' => [40, 30, 3];
        yield 'mirrored and rotated' => [30, 40, 5];
        yield 'rotated clockwise' => [30, 40, 6];
        yield 'rotated counterclockwise' => [30, 40, 8];
    }

    /** A JPEG of the given stored size and EXIF orientation, without image data. */
    private static function jpeg(int $width, int $height, int $orientation): string
    {
        $exif = "Exif\0\0II*\0" . pack('VvvvVvvV', 8, 1, 0x0112, 3, 1, $orientation, 0, 0);
        $frame = pack('CnnC', 8, $height, $width, 1) . "\x01\x11\x00";

        return "\xff\xd8"
            . "\xff\xe1" . pack('n', strlen($exif) + 2) . $exif
            . "\xff\xc0" . pack('n', strlen($frame) + 2) . $frame
            . "\xff\xda" . pack('n', 8) . "\x01\x01\x00\x00\x3f\x00"
            . "\xff\xd9";
    }

    public function testEditReplacesFile(): void
    {
        $srcFile = self::getPath('media_handler_test.txt');
        File::put($srcFile, 'old');

        $filename = MediaHandler::add([
            'file' => new SymfonyFile($srcFile),
            'category_id' => null,
            'title' => 'title',
        ], subindexing: false)->fileName;

        try {
            $newFile = self::getPath('replacement.txt');
            File::put($newFile, 'new content');

            $media = MediaHandler::edit($filename, 1, ['file' => new SymfonyFile($newFile)]);

            self::assertSame('new content', File::get(Path::media($filename)));
            self::assertSame('replacement.txt', $media->originalFileName);
            self::assertSame('title', $media->title);

            $pdf = self::getPath('replacement.pdf');
            File::put($pdf, 'pdf');

            $this->expectException(UserMessageException::class);
            MediaHandler::edit($filename, 1, ['file' => new SymfonyFile($pdf)]);
        } finally {
            MediaHandler::delete($filename);
        }
    }

    /**
     * @param list<array{string, 'ASC'|'DESC'}> $orderBy
     * @param list<string> $expected
     */
    #[DataProvider('provideGetListOrder')]
    public function testGetListOrder(array $orderBy, array $expected): void
    {
        // inserted in an order that matches none of the expected orders
        $media = [
            ['getlistorder-b.txt', 'Alpha', '2026-01-02 00:00:00', '2025-01-03 00:00:00', 300],
            ['getlistorder-c.txt', 'Charlie', '2026-01-01 00:00:00', '2025-01-01 00:00:00', 200],
            ['getlistorder-a.txt', 'Bravo', '2026-01-03 00:00:00', '2025-01-02 00:00:00', 100],
        ];
        $filenames = [];

        try {
            foreach ($media as [$filename, $title, $updatedate, $createdate, $filesize]) {
                $srcFile = self::getPath($filename);
                File::put($srcFile, 'test');
                $filenames[] = $filename = MediaHandler::add([
                    'category_id' => null,
                    'title' => $title,
                    'file' => new SymfonyFile($srcFile),
                ], subindexing: false)->fileName;

                Sql::factory()->setQuery('UPDATE rex_media SET updatedate = ?, createdate = ?, filesize = ? WHERE filename = ?', [$updatedate, $createdate, $filesize, $filename]);
            }

            $getFilenames = static fn (array $list) => array_map(static fn (Media $media) => $media->fileName, $list);

            $list = MediaHandler::getList(['term' => 'getlistorder'], $orderBy);
            self::assertSame($expected, $getFilenames($list));

            $pager = new Pager(2);
            $pager->setCursor(0);
            $list = MediaHandler::getList(['term' => 'getlistorder'], $orderBy, $pager);
            self::assertSame(3, $pager->getRowCount());
            self::assertSame(array_slice($expected, 0, 2), $getFilenames($list));
        } finally {
            foreach ($filenames as $filename) {
                MediaHandler::delete($filename);
            }
        }
    }

    /** @return iterable<string, array{list<array{string, 'ASC'|'DESC'}>, list<string>}> */
    public static function provideGetListOrder(): iterable
    {
        $a = 'getlistorder-a.txt';
        $b = 'getlistorder-b.txt';
        $c = 'getlistorder-c.txt';

        yield 'filename asc' => [[['filename', 'ASC']], [$a, $b, $c]];
        yield 'filename desc' => [[['filename', 'DESC']], [$c, $b, $a]];
        yield 'title asc' => [[['title', 'ASC']], [$b, $a, $c]];
        yield 'updatedate asc' => [[['updatedate', 'ASC']], [$c, $b, $a]];
        yield 'createdate desc' => [[['createdate', 'DESC']], [$b, $a, $c]];
        yield 'filesize desc' => [[['filesize', 'DESC']], [$b, $c, $a]];
        yield 'default: updatedate desc' => [[], [$a, $b, $c]];
    }

    /** @param list<string> $expected */
    #[DataProvider('provideGetListSearch')]
    public function testGetListSearch(string $term, array $expected): void
    {
        $media = [
            ['getlistsearch-a.txt', 'Sunrise', 'IMG_4711.txt', 'ridge at dawn'],
            ['getlistsearch-b.txt', 'Harbour', 'IMG_4712.txt', ''],
        ];
        $filenames = [];

        try {
            foreach ($media as [$filename, $title, $originalName, $alt]) {
                $srcFile = self::getPath($filename);
                File::put($srcFile, 'test');
                $filenames[] = $filename = MediaHandler::add([
                    'category_id' => null,
                    'title' => $title,
                    'file' => new SymfonyFile($srcFile),
                ], ['alt' => $alt], subindexing: false)->fileName;

                Sql::factory()->setQuery('UPDATE rex_media SET originalname = ? WHERE filename = ?', [$originalName, $filename]);
            }

            $list = MediaHandler::getList(['term' => $term], [['filename', 'ASC']]);

            self::assertSame($expected, array_map(static fn (Media $media) => $media->fileName, $list));
        } finally {
            foreach ($filenames as $filename) {
                MediaHandler::delete($filename);
            }
        }
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function provideGetListSearch(): iterable
    {
        $a = 'getlistsearch-a.txt';
        $b = 'getlistsearch-b.txt';

        yield 'file name' => ['getlistsearch-', [$a, $b]];
        yield 'title' => ['getlistsearch harbour', [$b]];
        yield 'original name' => ['IMG_4711', [$a]];
        yield 'text meta field' => ['getlistsearch "at dawn"', [$a]];
        yield 'all parts have to match' => ['getlistsearch-a harbour', []];
    }

    /** @param list<string> $expected */
    #[DataProvider('provideGetListKind')]
    public function testGetListKind(MediaKind $kind, array $expected): void
    {
        $media = [
            ['getlistkind-a.txt', 'image/png'],
            ['getlistkind-b.txt', 'video/mp4'],
            ['getlistkind-c.txt', 'audio/mpeg'],
            ['getlistkind-d.txt', 'application/pdf'],
            ['getlistkind-e.txt', null],
        ];
        $filenames = [];

        try {
            foreach ($media as [$filename, $mimeType]) {
                $srcFile = self::getPath($filename);
                File::put($srcFile, 'test');
                $filenames[] = $filename = MediaHandler::add([
                    'category_id' => null,
                    'title' => 'test',
                    'file' => new SymfonyFile($srcFile),
                ], subindexing: false)->fileName;

                Sql::factory()->setQuery('UPDATE rex_media SET filetype = ? WHERE filename = ?', [$mimeType, $filename]);
            }

            $list = MediaHandler::getList(['term' => 'getlistkind', 'kind' => $kind], [['filename', 'ASC']]);

            self::assertSame($expected, array_map(static fn (Media $media) => $media->fileName, $list));

            // the counts ignore the kind of the filter
            self::assertSame(
                ['image' => 1, 'video' => 1, 'audio' => 1, 'document' => 2],
                MediaHandler::countKinds(['term' => 'getlistkind', 'kind' => $kind]),
            );
            self::assertSame(
                ['image' => 0, 'video' => 0, 'audio' => 0, 'document' => 0],
                MediaHandler::countKinds(['term' => 'getlistkind-no-such-file']),
            );
        } finally {
            foreach ($filenames as $filename) {
                MediaHandler::delete($filename);
            }
        }
    }

    /** @return iterable<string, array{MediaKind, list<string>}> */
    public static function provideGetListKind(): iterable
    {
        yield 'image' => [MediaKind::Image, ['getlistkind-a.txt']];
        yield 'video' => [MediaKind::Video, ['getlistkind-b.txt']];
        yield 'audio' => [MediaKind::Audio, ['getlistkind-c.txt']];
        yield 'document' => [MediaKind::Document, ['getlistkind-d.txt', 'getlistkind-e.txt']];
    }
}
