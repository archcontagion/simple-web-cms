<?php

namespace Tests\Unit\Support;

use App\Support\HtmlSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
    public function test_keeps_images_with_responsive_attributes(): void
    {
        $imageHtml = '<p>Text</p><img src="/storage/1/a.jpg" srcset="/storage/1/a-600.jpg 600w" sizes="100vw" alt="A" width="600" height="400" loading="lazy" class="image-float-right">';

        $this->assertSame($imageHtml, HtmlSanitizer::sanitize($imageHtml));
    }

    public function test_keeps_layout_classes_and_media_library_marker_of_editor_images(): void
    {
        $imageHtml = '<img src="/storage/5/conversions/a-content.avif" alt="Harbour" class="image-align-left image-size-medium" data-library-image="12">';

        $this->assertSame($imageHtml, HtmlSanitizer::sanitize($imageHtml));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function dangerousMarkup(): array
    {
        return [
            'script tag' => ['<p>Hi</p><script>alert(1)</script>', '<p>Hi</p>alert(1)'],
            'event handler on image' => ['<img src="/a.jpg" onerror="alert(1)">', '<img src="/a.jpg">'],
            'javascript image source' => ['<img src="javascript:alert(1)">', '<img>'],
            'data image source' => ['<img src="data:text/html;base64,PHNjcmlwdD4=">', '<img>'],
            'javascript srcset' => ['<img srcset="javascript:alert(1) 1x">', '<img>'],
            'javascript link' => ['<a href="javascript:alert(1)">x</a>', '<a>x</a>'],
        ];
    }

    #[DataProvider('dangerousMarkup')]
    public function test_removes_script_from_content(string $unsafeHtml, string $expectedHtml): void
    {
        $this->assertSame($expectedHtml, HtmlSanitizer::sanitize($unsafeHtml));
    }
}
