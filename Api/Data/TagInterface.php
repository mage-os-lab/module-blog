<?php

declare(strict_types=1);

namespace MageOS\Blog\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

interface TagInterface extends ExtensibleDataInterface
{
    public const TAG_ID = 'tag_id';
    public const URL_KEY = 'url_key';
    public const TITLE = 'title';
    public const DESCRIPTION = 'description';
    public const META_TITLE = 'meta_title';
    public const META_DESCRIPTION = 'meta_description';
    public const IS_ACTIVE = 'is_active';
    public const STORE_IDS = 'store_ids';

    /** @return int|null */
    public function getTagId(): ?int;

    /**
     * @param int $id
     * @return \MageOS\Blog\Api\Data\TagInterface
     */
    public function setTagId(int $id): self;

    /** @return string */
    public function getUrlKey(): string;

    /**
     * @param string $urlKey
     * @return \MageOS\Blog\Api\Data\TagInterface
     */
    public function setUrlKey(string $urlKey): self;

    /** @return string */
    public function getTitle(): string;

    /**
     * @param string $title
     * @return \MageOS\Blog\Api\Data\TagInterface
     */
    public function setTitle(string $title): self;

    /** @return string|null */
    public function getDescription(): ?string;

    /**
     * @param string|null $description
     * @return \MageOS\Blog\Api\Data\TagInterface
     */
    public function setDescription(?string $description): self;

    /** @return string|null */
    public function getMetaTitle(): ?string;

    /**
     * @param string|null $title
     * @return \MageOS\Blog\Api\Data\TagInterface
     */
    public function setMetaTitle(?string $title): self;

    /** @return string|null */
    public function getMetaDescription(): ?string;

    /**
     * @param string|null $desc
     * @return \MageOS\Blog\Api\Data\TagInterface
     */
    public function setMetaDescription(?string $desc): self;

    /** @return bool */
    public function getIsActive(): bool;

    /**
     * @param bool $flag
     * @return \MageOS\Blog\Api\Data\TagInterface
     */
    public function setIsActive(bool $flag): self;

    /** @return int[] */
    public function getStoreIds(): array;

    /**
     * @param int[] $storeIds
     * @return \MageOS\Blog\Api\Data\TagInterface
     */
    public function setStoreIds(array $storeIds): self;

    /** @return \MageOS\Blog\Api\Data\TagExtensionInterface|null */
    public function getExtensionAttributes(): ?TagExtensionInterface;

    /**
     * @param \MageOS\Blog\Api\Data\TagExtensionInterface $extensionAttributes
     * @return \MageOS\Blog\Api\Data\TagInterface
     */
    public function setExtensionAttributes(TagExtensionInterface $extensionAttributes): self;
}
