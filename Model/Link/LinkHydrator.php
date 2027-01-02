<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Link;

use MageOS\Blog\Api\Data\CategoryInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\TagInterface;
use MageOS\Blog\Model\Category\Link\StoreLinkManager as CategoryStoreLinkManager;
use MageOS\Blog\Model\Post\Link\CategoryLinkManager;
use MageOS\Blog\Model\Post\Link\RelatedPostLinkManager;
use MageOS\Blog\Model\Post\Link\RelatedProductLinkManager;
use MageOS\Blog\Model\Post\Link\StoreLinkManager as PostStoreLinkManager;
use MageOS\Blog\Model\Post\Link\TagLinkManager;
use MageOS\Blog\Model\Post\Link\TranslationLinkManager;
use MageOS\Blog\Model\Tag\Link\StoreLinkManager as TagStoreLinkManager;

/**
 * Load links for an API page in batches. Other repository consumers use the lean collection.
 */
class LinkHydrator
{
    public function __construct(
        private readonly PostStoreLinkManager $postStores,
        private readonly CategoryLinkManager $postCategories,
        private readonly TagLinkManager $postTags,
        private readonly CategoryStoreLinkManager $categoryStores,
        private readonly TagStoreLinkManager $tagStores,
        private readonly RelatedPostLinkManager $relatedPosts,
        private readonly RelatedProductLinkManager $relatedProducts,
        private readonly TranslationLinkManager $translations,
    ) {
    }

    /**
     * @param PostInterface[] $posts
     */
    public function hydratePosts(array $posts): void
    {
        $ids = array_map(static fn (PostInterface $post): int => (int) $post->getPostId(), $posts);
        if ($ids === []) {
            return;
        }

        $this->hydratePostRelations($posts);
        $stores = $this->postStores->getLinkedIdsForMany($ids);
        $relatedPosts = $this->relatedPosts->getLinkedIdsForMany($ids);
        $relatedProducts = $this->relatedProducts->getLinkedIdsForMany($ids);
        $translations = $this->translations->getLinkedIdsForMany($ids);
        foreach ($posts as $post) {
            $id = (int) $post->getPostId();
            $post->setStoreIds($stores[$id] ?? []);
            $post->setRelatedPostIds($relatedPosts[$id] ?? []);
            $post->setRelatedProductIds($relatedProducts[$id] ?? []);
            $post->setTranslationIds($translations[$id] ?? []);
        }
    }

    /**
     * GraphQL only needs links to categories and tags.
     *
     * @param PostInterface[] $posts
     */
    public function hydratePostRelations(array $posts): void
    {
        $ids = array_map(static fn (PostInterface $post): int => (int) $post->getPostId(), $posts);
        if ($ids === []) {
            return;
        }

        $categories = $this->postCategories->getLinkedIdsForMany($ids);
        $tags = $this->postTags->getLinkedIdsForMany($ids);
        foreach ($posts as $post) {
            $id = (int) $post->getPostId();
            $post->setCategoryIds($categories[$id] ?? []);
            $post->setTagIds($tags[$id] ?? []);
        }
    }

    /**
     * @param CategoryInterface[] $categories
     */
    public function hydrateCategories(array $categories): void
    {
        $ids = array_map(static fn (CategoryInterface $category): int => (int) $category->getCategoryId(), $categories);
        if ($ids === []) {
            return;
        }

        $stores = $this->categoryStores->getLinkedIdsForMany($ids);
        foreach ($categories as $category) {
            $category->setStoreIds($stores[(int) $category->getCategoryId()] ?? []);
        }
    }

    /**
     * @param TagInterface[] $tags
     */
    public function hydrateTags(array $tags): void
    {
        $ids = array_map(static fn (TagInterface $tag): int => (int) $tag->getTagId(), $tags);
        if ($ids === []) {
            return;
        }

        $stores = $this->tagStores->getLinkedIdsForMany($ids);
        foreach ($tags as $tag) {
            $tag->setStoreIds($stores[(int) $tag->getTagId()] ?? []);
        }
    }
}
