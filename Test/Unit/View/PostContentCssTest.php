<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\View;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PostContentCssTest extends TestCase
{
    #[Test]
    public function post_content_wraps_long_unbroken_words(): void
    {
        $directory = __DIR__ . '/../../../view/frontend/web/css/';

        // Set once for every blog element; "anywhere" also keeps a grid or flex column from growing with the word.
        self::assertMatchesRegularExpression(
            '/^\.mageos-blog\s*\{[^}]*overflow-wrap:\s*anywhere;/m',
            (string) file_get_contents($directory . 'blog-cards.css')
        );
        self::assertDoesNotMatchRegularExpression(
            '/\.mageos-blog-post__content\s*\{[^}]*overflow-wrap:/',
            (string) file_get_contents($directory . 'blog.css')
        );
    }
}
