<?php

namespace Redaxo\Core\MediaManager\DryRun;

use Redaxo\Core\Exception\RuntimeException;

/**
 * The size can only be determined by really generating the image.
 *
 * It intentionally isn't an Intervention exception, as those are converted into a "not found" while decoding.
 *
 * @internal
 */
final class DryRunUnsupportedException extends RuntimeException {}
