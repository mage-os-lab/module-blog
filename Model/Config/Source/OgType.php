<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * The global types of ogp.me.
 */
class OgType implements OptionSourceInterface
{
    private const TYPES = [
        'article',
        'website',
        'book',
        'profile',
        'music.song',
        'music.album',
        'music.playlist',
        'music.radio_station',
        'video.movie',
        'video.episode',
        'video.tv_show',
        'video.other',
    ];

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        return array_map(static fn (string $type): array => ['value' => $type, 'label' => $type], self::TYPES);
    }
}
