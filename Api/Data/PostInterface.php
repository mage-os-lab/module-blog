<?php

declare(strict_types=1);

namespace MageOS\Blog\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

interface PostInterface extends ExtensibleDataInterface
{
    public const POST_ID = 'post_id';
    public const URL_KEY = 'url_key';
    public const TITLE = 'title';
    public const CONTENT = 'content';
    public const SHORT_CONTENT = 'short_content';
    public const FEATURED_IMAGE = 'featured_image';
    public const FEATURED_IMAGE_ALT = 'featured_image_alt';
    public const AUTHOR_ID = 'author_id';
    public const PUBLISH_DATE = 'publish_date';
    public const UNPUBLISH_DATE = 'unpublish_date';
    public const IS_FEATURED = 'is_featured';
    public const READING_TIME = 'reading_time';
    public const VIEWS_COUNT = 'views_count';
    public const STATUS = 'status';
    public const META_TITLE = 'meta_title';
    public const META_DESCRIPTION = 'meta_description';
    public const META_KEYWORDS = 'meta_keywords';
    public const META_ROBOTS = 'meta_robots';
    public const OG_TITLE = 'og_title';
    public const OG_DESCRIPTION = 'og_description';
    public const OG_IMAGE = 'og_image';
    public const OG_TYPE = 'og_type';
    public const STORE_IDS = 'store_ids';
    public const CATEGORY_IDS = 'category_ids';
    public const TAG_IDS = 'tag_ids';
    public const RELATED_POST_IDS = 'related_post_ids';
    public const TRANSLATION_IDS = 'translation_ids';
    public const RELATED_PRODUCT_IDS = 'related_product_ids';

    /** @return int|null */
    public function getPostId(): ?int;

    /**
     * @param int $id
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setPostId(int $id): self;

    /** @return string */
    public function getUrlKey(): string;

    /**
     * @param string $urlKey
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setUrlKey(string $urlKey): self;

    /** @return string */
    public function getTitle(): string;

    /**
     * @param string $title
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setTitle(string $title): self;

    /** @return string|null */
    public function getContent(): ?string;

    /**
     * @param string|null $content
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setContent(?string $content): self;

    /** @return string|null */
    public function getShortContent(): ?string;

    /**
     * @param string|null $content
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setShortContent(?string $content): self;

    /** @return string|null */
    public function getFeaturedImage(): ?string;

    /**
     * @param string|null $path
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setFeaturedImage(?string $path): self;

    /** @return string|null */
    public function getFeaturedImageAlt(): ?string;

    /**
     * @param string|null $alt
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setFeaturedImageAlt(?string $alt): self;

    /** @return int|null */
    public function getAuthorId(): ?int;

    /**
     * @param int|null $id
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setAuthorId(?int $id): self;

    /** @return string|null */
    public function getPublishDate(): ?string;

    /**
     * @param string|null $date
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setPublishDate(?string $date): self;

    /** @return string|null */
    public function getUnpublishDate(): ?string;

    /**
     * @param string|null $date
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setUnpublishDate(?string $date): self;

    /** @return bool */
    public function getIsFeatured(): bool;

    /**
     * @param bool $flag
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setIsFeatured(bool $flag): self;

    /** @return int|null */
    public function getReadingTime(): ?int;

    /**
     * @param int|null $minutes
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setReadingTime(?int $minutes): self;

    /** @return int */
    public function getViewsCount(): int;

    /**
     * @param int $count
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setViewsCount(int $count): self;

    /** @return int */
    public function getStatus(): int;

    /**
     * @param int $status
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setStatus(int $status): self;

    /** @return string|null */
    public function getMetaTitle(): ?string;

    /**
     * @param string|null $title
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setMetaTitle(?string $title): self;

    /** @return string|null */
    public function getMetaDescription(): ?string;

    /**
     * @param string|null $desc
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setMetaDescription(?string $desc): self;

    /** @return string|null */
    public function getMetaKeywords(): ?string;

    /**
     * @param string|null $keywords
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setMetaKeywords(?string $keywords): self;

    /** @return string|null */
    public function getMetaRobots(): ?string;

    /**
     * @param string|null $robots
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setMetaRobots(?string $robots): self;

    /** @return string|null */
    public function getOgTitle(): ?string;

    /**
     * @param string|null $title
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setOgTitle(?string $title): self;

    /** @return string|null */
    public function getOgDescription(): ?string;

    /**
     * @param string|null $desc
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setOgDescription(?string $desc): self;

    /** @return string|null */
    public function getOgImage(): ?string;

    /**
     * @param string|null $path
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setOgImage(?string $path): self;

    /** @return string|null */
    public function getOgType(): ?string;

    /**
     * @param string|null $type
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setOgType(?string $type): self;

    /** @return int[] */
    public function getStoreIds(): array;

    /**
     * @param int[] $storeIds
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setStoreIds(array $storeIds): self;

    /** @return int[] */
    public function getCategoryIds(): array;

    /**
     * @param int[] $ids
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setCategoryIds(array $ids): self;

    /** @return int[] */
    public function getTagIds(): array;

    /**
     * @param int[] $ids
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setTagIds(array $ids): self;

    /** @return int[] */
    public function getRelatedPostIds(): array;

    /**
     * @param int[] $ids
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setRelatedPostIds(array $ids): self;

    /**
     * Posts that are this article in another language.
     *
     * @return int[]
     */
    public function getTranslationIds(): array;

    /**
     * @param int[] $ids
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setTranslationIds(array $ids): self;

    /** @return int[] */
    public function getRelatedProductIds(): array;

    /**
     * @param int[] $ids
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setRelatedProductIds(array $ids): self;

    /** @return \MageOS\Blog\Api\Data\PostExtensionInterface|null */
    public function getExtensionAttributes(): ?PostExtensionInterface;

    /**
     * @param \MageOS\Blog\Api\Data\PostExtensionInterface $extensionAttributes
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function setExtensionAttributes(PostExtensionInterface $extensionAttributes): self;
}
