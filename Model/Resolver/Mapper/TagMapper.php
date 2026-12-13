<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Resolver\Mapper;

use MageOS\Blog\Api\Data\TagInterface;
use MageOS\Blog\Model\Resolver\UidCodec;

class TagMapper
{
    public function __construct(private readonly UidCodec $uidCodec)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(TagInterface $tag): array
    {
        return [
            'entity_id' => $tag->getTagId(),
            'id' => $this->uidCodec->encode(UidCodec::TAG, (int) $tag->getTagId()),
            'url_key' => $tag->getUrlKey(),
            'title' => $tag->getTitle(),
            'description' => $tag->getDescription(),
            'meta_title' => $tag->getMetaTitle(),
            'meta_description' => $tag->getMetaDescription(),
            'is_active' => $tag->getIsActive(),
        ];
    }
}
