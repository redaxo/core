<?php

namespace Redaxo\Core\MediaManager\DryRun;

use Intervention\Image\Analyzers\HeightAnalyzer;
use Intervention\Image\Analyzers\WidthAnalyzer;
use Intervention\Image\Interfaces\AnalyzerInterface;
use Intervention\Image\Interfaces\ImageInterface;
use Override;

use function sprintf;

/** @internal */
final readonly class DryRunSizeAnalyzer implements AnalyzerInterface
{
    public function __construct(
        private AnalyzerInterface $analyzer,
    ) {}

    #[Override]
    public function analyze(ImageInterface $image): int
    {
        $core = $image->core();
        if (!$core instanceof DryRunCore) {
            throw new DryRunUnsupportedException('The image was not created by the dry run.');
        }

        return match ($this->analyzer::class) {
            WidthAnalyzer::class => $core->size->width(),
            HeightAnalyzer::class => $core->size->height(),
            default => throw new DryRunUnsupportedException(sprintf('"%s" needs the image data.', $this->analyzer::class)),
        };
    }
}
