<?php

declare(strict_types=1);

namespace MageOS\Blog\Model;

use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\PostSearchResultsInterface;
use MageOS\Blog\Api\Data\PostSearchResultsInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\Post\Link\CategoryLinkManager;
use MageOS\Blog\Model\Post\Link\RelatedPostLinkManager;
use MageOS\Blog\Model\Post\Link\RelatedProductLinkManager;
use MageOS\Blog\Model\Post\Link\StoreLinkManager;
use MageOS\Blog\Model\Post\Link\TagLinkManager;
use MageOS\Blog\Model\Post\Link\TranslationLinkManager;
use MageOS\Blog\Model\Post\LinkValidator;
use MageOS\Blog\Model\Post\ProductPageCache;
use MageOS\Blog\Model\Post\StoreHandover;
use MageOS\Blog\Model\Post\TranslationPageCache;
use MageOS\Blog\Model\Post\UnpublishDate;
use MageOS\Blog\Model\ResourceModel\Post as PostResource;
use MageOS\Blog\Model\ResourceModel\Post\CollectionFactory as PostCollectionFactory;
use MageOS\Blog\Model\Url\RewriteHandover;

class PostRepository implements PostRepositoryInterface
{
    public function __construct(
        private readonly PostResource $resource,
        private readonly PostFactory $postFactory,
        private readonly PostCollectionFactory $collectionFactory,
        private readonly PostSearchResultsInterfaceFactory $searchResultsFactory,
        private readonly CollectionProcessorInterface $collectionProcessor,
        private readonly StoreLinkManager $storeLinks,
        private readonly CategoryLinkManager $categoryLinks,
        private readonly TagLinkManager $tagLinks,
        private readonly RelatedPostLinkManager $relatedPostLinks,
        private readonly RelatedProductLinkManager $relatedProductLinks,
        private readonly LinkValidator $linkValidator,
        private readonly ProductPageCache $productPageCache,
        private readonly TranslationLinkManager $translationLinks,
        private readonly TranslationPageCache $translationPageCache,
        private readonly StoreHandover $storeHandover,
        private readonly RewriteHandover $rewriteHandover,
        private readonly DateTime $dateTime,
        private readonly UnpublishDate $unpublishDate,
    ) {
    }

    public function save(PostInterface $post): PostInterface
    {
        if (!$post instanceof Post) {
            throw new CouldNotSaveException(__('Unsupported post entity: %1', $post::class));
        }

        $this->linkValidator->validate($post);
        $changesStorefront = $post->changesStorefront();
        $published = BlogPostStatus::Published->value;
        $isNewlyPublished = $post->getStatus() === $published && (int) $post->getOrigData('status') !== $published;
        if ($isNewlyPublished && $post->getPublishDate() === null) {
            // The lists sort by this date: without it a new post would come last.
            $post->setPublishDate($this->dateTime->gmtDate());
        }
        $post->setUnpublishDate($this->unpublishDate->resolve(
            $post->getUnpublishDate(),
            $post->getPublishDate(),
            $isNewlyPublished
        ));
        try {
            $this->resource->save($post);
        } catch (LocalizedException $e) {
            // Slug errors from _beforeSave: surface verbatim, not wrapped in a save error.
            throw $e;
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('Could not save the blog post: %1', $e->getMessage()), $e);
        }

        $postId = (int) $post->getPostId();
        $this->storeLinks->sync($postId, $post->getStoreIds());
        $this->categoryLinks->sync($postId, $post->getCategoryIds());
        $this->tagLinks->sync($postId, $post->getTagIds());
        $this->relatedPostLinks->sync($postId, $post->getRelatedPostIds());
        $previousProductIds = $this->relatedProductLinks->getLinkedIds($postId);
        $this->relatedProductLinks->sync($postId, $post->getRelatedProductIds());
        if ($changesStorefront) {
            // After the links are stored, or a page could be cached again with the old ones.
            $this->productPageCache->clean(
                array_values(array_unique([...$previousProductIds, ...$post->getRelatedProductIds()]))
            );
        }
        $linksChanged = $this->saveTranslations($postId, $post->getTranslationIds());
        if ($linksChanged || $isNewlyPublished) {
            $this->handOverStoreViews($postId);
        }

        return $this->getById($postId);
    }

    /**
     * @param int[] $translationIds
     */
    private function saveTranslations(int $postId, array $translationIds): bool
    {
        $translationIds = array_diff($translationIds, [$postId]);
        $previousIds = $this->translationLinks->getLinkedIds($postId);
        if (array_diff($previousIds, $translationIds) === [] && array_diff($translationIds, $previousIds) === []) {
            return false;
        }

        $this->translationLinks->sync($postId, $translationIds);
        $this->translationPageCache->clean(
            array_values(array_unique([$postId, ...$previousIds, ...$translationIds]))
        );

        return true;
    }

    /**
     * A store view shows one post of a translation group: the most specific one that is published.
     */
    private function handOverStoreViews(int $postId): void
    {
        $posts = [];
        foreach ([$postId, ...$this->translationLinks->getLinkedIds($postId)] as $id) {
            $posts[$id] = $this->getById($id);
        }

        foreach ($this->storeHandover->resolve($posts) as $id => $newPostIds) {
            foreach ($newPostIds as $storeId => $newPostId) {
                $this->rewriteHandover->execute($id, $posts[$newPostId], $storeId);
            }
            $posts[$id]->setStoreIds(
                $this->storeHandover->remaining($posts[$id]->getStoreIds(), array_keys($newPostIds))
            );
            $this->save($posts[$id]);
        }
    }

    public function getById(int $id): PostInterface
    {
        $post = $this->postFactory->create();
        $this->resource->load($post, $id);
        if (!$post->getPostId()) {
            throw NoSuchEntityException::singleField('postId', $id);
        }
        $this->hydrateLinks($post);

        return $post;
    }

    public function getByUrlKey(string $urlKey, int $storeId): PostInterface
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter(PostInterface::URL_KEY, $urlKey);
        $collection->addStoreFilter($storeId);

        $post = $collection->getFirstItem();
        if (!$post->getPostId()) {
            throw NoSuchEntityException::doubleField('urlKey', $urlKey, 'storeId', $storeId);
        }
        if (!$post instanceof Post) {
            throw new \LogicException('Collection returned unexpected entity class.');
        }
        $this->hydrateLinks($post);

        return $post;
    }

    public function getList(SearchCriteriaInterface $criteria): PostSearchResultsInterface
    {
        $collection = $this->collectionFactory->create();
        $this->collectionProcessor->process($criteria, $collection);

        $results = $this->searchResultsFactory->create();
        $results->setSearchCriteria($criteria);
        /** @var PostInterface[] $items */
        $items = $collection->getItems();
        $results->setItems($items);
        $results->setTotalCount($collection->getSize());

        return $results;
    }

    public function delete(PostInterface $post): bool
    {
        if (!$post instanceof Post) {
            throw new CouldNotDeleteException(__('Unsupported post entity: %1', $post::class));
        }
        try {
            $this->resource->delete($post);
        } catch (\Exception $e) {
            throw new CouldNotDeleteException(__('Could not delete the blog post: %1', $e->getMessage()), $e);
        }

        return true;
    }

    public function deleteById(int $id): bool
    {
        return $this->delete($this->getById($id));
    }

    private function hydrateLinks(PostInterface $post): void
    {
        $id = (int) $post->getPostId();
        $post->setStoreIds($this->storeLinks->getLinkedIds($id));
        $post->setCategoryIds($this->categoryLinks->getLinkedIds($id));
        $post->setTagIds($this->tagLinks->getLinkedIds($id));
        $post->setRelatedPostIds($this->relatedPostLinks->getLinkedIds($id));
        $post->setTranslationIds($this->translationLinks->getLinkedIds($id));
        $post->setRelatedProductIds($this->relatedProductLinks->getLinkedIds($id));
    }
}
