<?php

namespace Redaxo\Core\Tests\View\Component;

use PHPUnit\Framework\TestCase;
use Redaxo\Core\View\Component\PageHeader;
use Redaxo\Core\View\Html;

/** @internal */
final class PageHeaderTest extends TestCase
{
    public function testPath(): void
    {
        $html = (string) new PageHeader('Mail log', path: [Html::raw('<i></i> System'), 'Log <files>'])->render();

        preg_match('/<h1 class="rex-pageheader-title">\s*(.*?)\s*<\/h1>/s', $html, $match);
        self::assertSame(
            '<span class="rex-pageheader-parent"><i></i> System</span><span class="rex-pageheader-separator" aria-hidden="true"></span>'
            . '<span class="rex-pageheader-parent">Log &lt;files&gt;</span><span class="rex-pageheader-separator" aria-hidden="true"></span>Mail log',
            $match[1] ?? '',
        );
    }
}
