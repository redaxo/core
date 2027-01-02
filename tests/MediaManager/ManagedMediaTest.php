<?php

namespace Redaxo\Core\Tests\MediaManager;

use Intervention\Image\Format;
use Override;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Exception\InvalidArgumentException;
use Redaxo\Core\Filesystem\Dir;
use Redaxo\Core\Filesystem\File;
use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\MediaManager\ImageManagerFactory;
use Redaxo\Core\MediaManager\MediaManager;

use function count;

/** @internal */
final class ManagedMediaTest extends TestCase
{
    private string $dir;
    private string $file;

    #[Override]
    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/rex-mm-managed-' . uniqid();
        $this->file = 'managed_media_test_' . uniqid();
        MediaManager::setCacheDirectory($this->dir);
    }

    #[Override]
    protected function tearDown(): void
    {
        Dir::delete($this->dir);
        foreach (glob(Path::media($this->file . '.*')) ?: [] as $file) {
            File::delete($file);
        }
    }

    public function testSizeIsReadFromTheGeneratedImage(): void
    {
        $file = $this->source();
        $image = MediaManager::get('rex_media_small', $file);

        self::assertStringContainsString($file, $image->url);
        self::assertSame(0, $this->countCachedFiles());

        self::assertSame(200, $image->width);
        self::assertSame(100, $image->height);
        self::assertSame(2, $this->countCachedFiles());

        // read from the cache: the changed size proves that nothing is generated again
        $meta = (glob($this->dir . '/rex_media_small/' . $file . '/*.meta') ?: [])[0];
        File::putCache($meta, ['size' => ['width' => 7, 'height' => 5]] + (array) File::getCache($meta));

        self::assertSame(200, $image->width);
        self::assertSame(7, MediaManager::get('rex_media_small', $file)->width);
    }

    public function testSizeOfMissingFile(): void
    {
        $image = MediaManager::get('rex_media_small', $this->file . '.jpg');

        self::assertNull($image->width);
        self::assertNull($image->height);
    }

    public function testUnknownType(): void
    {
        $this->expectException(InvalidArgumentException::class);

        MediaManager::get('unknown_type', 'file.jpg');
    }

    private function source(): string
    {
        $file = $this->file . '.jpg';
        File::put(Path::media($file), (string) ImageManagerFactory::create()->createImage(600, 300)->encodeUsingFormat(Format::JPEG));

        return $file;
    }

    private function countCachedFiles(): int
    {
        return count(glob($this->dir . '/*/*/*') ?: []);
    }
}
