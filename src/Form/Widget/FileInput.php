<?php

namespace Redaxo\Core\Form\Widget;

use Override;
use Redaxo\Core\Http\Request;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\RendersView;

use function ini_get;

/**
 * File input inside a drop zone: files are chosen or dropped onto it, the chosen ones are listed and checked against
 * the upload limits of PHP before the form is sent.
 *
 * With `multiple` the name needs the suffix `[]` (e.g. `files[]`), so that PHP receives all files. Further attributes
 * of the input (e.g. `accept`) are passed via `attributes`.
 */
final class FileInput implements Widget
{
    use RendersView;

    public function __construct(
        public string $name,
        public ?string $id = null,
        public bool $multiple = false,
        public bool $required = false,
        public bool $disabled = false,
        #[Override]
        public HtmlAttributes $attributes = new HtmlAttributes(),
    ) {}

    #[Override]
    public function labelTarget(): ?string
    {
        return $this->id;
    }

    /** Maximum size of a single file in bytes. */
    public function maxSize(): int
    {
        return Request::getMaxUploadSize();
    }

    /** Maximum size of all files together in bytes (`post_max_size`), `0` without a limit. */
    public function maxTotal(): int
    {
        return ini_parse_quantity(ini_get('post_max_size') ?: '0');
    }

    /** Maximum number of files of one request (`max_file_uploads`), `0` without a limit. */
    public function maxFiles(): int
    {
        return (int) ini_get('max_file_uploads');
    }
}
