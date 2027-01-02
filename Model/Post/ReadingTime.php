<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Post;

/**
 * Estimates reading time in minutes from post HTML.
 *
 * Words are matched as Unicode letter runs: str_word_count() only knows ASCII, so it
 * splits "città" and counts no Cyrillic or Greek at all.
 */
class ReadingTime
{
    private const WORDS_PER_MINUTE = 200;

    public function minutes(string $content): int
    {
        // Neither CSS/JS nor {{widget}} directives are read by anyone.
        $text = (string) preg_replace(
            ['#<(style|script)\b[^>]*>.*?</\1>#is', '#\{\{.*?\}\}#s', '#<[^>]+>#'],
            ' ',
            $content
        );
        // phpcs:ignore Magento2.Functions.DiscouragedFunction.Discouraged -- decodes to plain text; output is escaped
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $words = (int) preg_match_all('/[\p{L}\p{N}][\p{L}\p{M}\p{N}\'’\-]*/u', $text);

        return $words === 0 ? 0 : max(1, (int) ceil($words / self::WORDS_PER_MINUTE));
    }
}
