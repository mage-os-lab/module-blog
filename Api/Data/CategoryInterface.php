<?php

declare(strict_types=1);

namespace MageOS\Blog\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

interface CategoryInterface extends ExtensibleDataInterface
{
    public const CATEGORY_ID = 'category_id';
    public const URL_KEY = 'url_key';
    public const TITLE = 'title';
    public const DESCRIPTION = 'description';
    public const PARENT_ID = 'parent_id';
    public const POSITION = 'position';
    public const META_TITLE = 'meta_title';
    public const META_DESCRIPTION = 'meta_description';
    public const META_KEYWORDS = 'meta_keywords';
    public const INCLUDE_IN_MENU = 'include_in_menu';
    public const INCLUDE_IN_SIDEBAR = 'include_in_sidebar';
    public const IS_ACTIVE = 'is_active';
    public const STORE_IDS = 'store_ids';

    /** @return int|null */
    public function getCategoryId(): ?int;

    /**
     * @param int $id
     * @return \MageOS\Blog\Api\Data\CategoryInterface
     */
    public function setCategoryId(int $id): self;

    /** @return string */
    public function getUrlKey(): string;

    /**
     * @param string $urlKey
     * @return \MageOS\Blog\Api\Data\CategoryInterface
     */
    public function setUrlKey(string $urlKey): self;

    /** @return string */
    public function getTitle(): string;

    /**
     * @param string $title
     * @return \MageOS\Blog\Api\Data\CategoryInterface
     */
    public function setTitle(string $title): self;

    /** @return string|null */
    public function getDescription(): ?string;

    /**
     * @param string|null $description
     * @return \MageOS\Blog\Api\Data\CategoryInterface
     */
    public function setDescription(?string $description): self;

    /** @return int|null */
    public function getParentId(): ?int;

    /**
     * @param int|null $id
     * @return \MageOS\Blog\Api\Data\CategoryInterface
     */
    public function setParentId(?int $id): self;

    /** @return int */
    public function getPosition(): int;

    /**
     * @param int $position
     * @return \MageOS\Blog\Api\Data\CategoryInterface
     */
    public function setPosition(int $position): self;

    /** @return string|null */
    public function getMetaTitle(): ?string;

    /**
     * @param string|null $title
     * @return \MageOS\Blog\Api\Data\CategoryInterface
     */
    public function setMetaTitle(?string $title): self;

    /** @return string|null */
    public function getMetaDescription(): ?string;

    /**
     * @param string|null $desc
     * @return \MageOS\Blog\Api\Data\CategoryInterface
     */
    public function setMetaDescription(?string $desc): self;

    /** @return string|null */
    public function getMetaKeywords(): ?string;

    /**
     * @param string|null $keywords
     * @return \MageOS\Blog\Api\Data\CategoryInterface
     */
    public function setMetaKeywords(?string $keywords): self;

    /** @return bool */
    public function getIncludeInMenu(): bool;

    /**
     * @param bool $flag
     * @return \MageOS\Blog\Api\Data\CategoryInterface
     */
    public function setIncludeInMenu(bool $flag): self;

    /** @return bool */
    public function getIncludeInSidebar(): bool;

    /**
     * @param bool $flag
     * @return \MageOS\Blog\Api\Data\CategoryInterface
     */
    public function setIncludeInSidebar(bool $flag): self;

    /** @return bool */
    public function getIsActive(): bool;

    /**
     * @param bool $flag
     * @return \MageOS\Blog\Api\Data\CategoryInterface
     */
    public function setIsActive(bool $flag): self;

    /** @return int[] */
    public function getStoreIds(): array;

    /**
     * @param int[] $storeIds
     * @return \MageOS\Blog\Api\Data\CategoryInterface
     */
    public function setStoreIds(array $storeIds): self;

    /** @return \MageOS\Blog\Api\Data\CategoryExtensionInterface|null */
    public function getExtensionAttributes(): ?CategoryExtensionInterface;

    /**
     * @param \MageOS\Blog\Api\Data\CategoryExtensionInterface $extensionAttributes
     * @return \MageOS\Blog\Api\Data\CategoryInterface
     */
    public function setExtensionAttributes(CategoryExtensionInterface $extensionAttributes): self;
}
