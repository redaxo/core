<?php

namespace Redaxo\Core\Tests\Http;

use PHPUnit\Framework\TestCase;
use Redaxo\Core\Http\Context;

/** @internal */
final class ContextTest extends TestCase
{
    public function testGetUrl(): void
    {
        $globalParams = ['int' => '25', 'str' => '<a b$c&?>'];
        $context = new Context($globalParams);

        self::assertSame('index.php?int=25&str=%3Ca+b%24c%26%3F%3E', $context->getUrl(), 'parameters get properly encoded');
        self::assertSame('index.php?int=25&str=xyz', $context->getUrl(['str' => 'xyz']), 'local params override global params');
        self::assertSame('index.php?int=25&str=%3Ca+b%24c%26%3F%3E&str2=xyz', $context->getUrl(['str2' => 'xyz']), 'new params are appended');
        self::assertSame('index.php?int=25&str=%3Ca+b%24c%26%3F%3E&myarr[0]=xyz&myarr[1]=123', $context->getUrl(['myarr' => ['xyz', 123]]), 'numeric arrays are handled');
        self::assertSame('index.php?int=25&str=%3Ca+b%24c%26%3F%3E&myarr[a]=xyz&myarr[b]=123', $context->getUrl(['myarr' => ['a' => 'xyz', 'b' => 123]]), 'assoc arrays are handled');
    }

    public function testGetHiddenInputFields(): void
    {
        $globalParams = ['int' => '25', 'str' => '<a b$c&?>'];
        $context = new Context($globalParams);

        self::assertSame(
            '<input type="hidden" name="int" value="25" /><input type="hidden" name="str" value="&lt;a b$c&amp;?&gt;" />',
            $context->getHiddenInputFields(),
            'parameters get properly encoded',
        );

        self::assertSame(
            '<input type="hidden" name="int" value="25" /><input type="hidden" name="str" value="&lt;a b$c&amp;?&gt;" /><input type="hidden" name="&lt;mystr&gt;" value="abc" />',
            $context->getHiddenInputFields(['<mystr>' => 'abc']),
            'names get properly encoded',
        );

        self::assertSame(
            '<input type="hidden" name="int" value="25" /><input type="hidden" name="str" value="xyz" />',
            $context->getHiddenInputFields(['str' => 'xyz']),
            'local params override global params',
        );

        self::assertSame(
            '<input type="hidden" name="int" value="25" /><input type="hidden" name="str" value="&lt;a b$c&amp;?&gt;" /><input type="hidden" name="str2" value="xyz" />',
            $context->getHiddenInputFields(['str2' => 'xyz']),
            'new params are appended',
        );

        self::assertSame(
            '<input type="hidden" name="int" value="25" /><input type="hidden" name="str" value="&lt;a b$c&amp;?&gt;" /><input type="hidden" name="myarr[0]" value="xyz" /><input type="hidden" name="myarr[1]" value="123" />',
            $context->getHiddenInputFields(['myarr' => ['xyz', 123]]),
            'numeric arrays are handled',
        );

        self::assertSame(
            '<input type="hidden" name="int" value="25" /><input type="hidden" name="str" value="&lt;a b$c&amp;?&gt;" /><input type="hidden" name="myarr[a]" value="xyz" /><input type="hidden" name="myarr[b]" value="123" />',
            $context->getHiddenInputFields(['myarr' => ['a' => 'xyz', 'b' => 123]]),
            'assoc arrays are handled',
        );
    }

    public function testFromGet(): void
    {
        $key = 'context_test_get';
        $_GET[$key] = 1;

        $context = Context::fromGet();

        self::assertSame($_GET[$key], $context->getParam($key));
    }

    public function testFromPost(): void
    {
        $key = 'context_test_post';
        $_POST[$key] = 'foo';

        $context = Context::fromPost();

        self::assertSame($_POST[$key], $context->getParam($key));
    }

    public function testRestore(): void
    {
        $keyGet = 'context_test_restore_1';
        $keyPost = 'context_test_restore_2';
        $_GET[$keyGet] = 'foo';
        $_POST[$keyPost] = 'bar';

        $context = Context::restore();

        self::assertSame($_GET[$keyGet], $context->getParam($keyGet));
        self::assertSame($_POST[$keyPost], $context->getParam($keyPost));
    }
}
