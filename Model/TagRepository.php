<?php

declare(strict_types=1);

namespace MageOS\Blog\Model;

use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\Blog\Api\Data\TagInterface;
use MageOS\Blog\Api\Data\TagSearchResultsInterface;
use MageOS\Blog\Api\Data\TagSearchResultsInterfaceFactory;
use MageOS\Blog\Api\TagRepositoryInterface;
use MageOS\Blog\Model\Post\LinkValidator;
use MageOS\Blog\Model\ResourceModel\Tag as TagResource;
use MageOS\Blog\Model\ResourceModel\Tag\CollectionFactory as TagCollectionFactory;
use MageOS\Blog\Model\Tag\Link\StoreLinkManager;

class TagRepository implements TagRepositoryInterface
{
    public function __construct(
        private readonly TagResource $resource,
        private readonly TagFactory $tagFactory,
        private readonly TagCollectionFactory $collectionFactory,
        private readonly TagSearchResultsInterfaceFactory $searchResultsFactory,
        private readonly CollectionProcessorInterface $collectionProcessor,
        private readonly StoreLinkManager $storeLinks,
        private readonly LinkValidator $linkValidator,
    ) {
    }

    public function save(TagInterface $tag): TagInterface
    {
        if (!$tag instanceof Tag) {
            throw new CouldNotSaveException(__('Unsupported tag entity: %1', $tag::class));
        }

        $this->linkValidator->validateTag($tag);
        try {
            $this->resource->save($tag);
        } catch (LocalizedException $e) {
            // Slug errors from _beforeSave: surface verbatim, not wrapped in a save error.
            throw $e;
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('Could not save the blog tag: %1', $e->getMessage()), $e);
        }

        $tagId = (int) $tag->getTagId();
        $this->storeLinks->sync($tagId, $tag->getStoreIds());

        return $this->getById($tagId);
    }

    public function getById(int $id): TagInterface
    {
        $tag = $this->tagFactory->create();
        $this->resource->load($tag, $id);
        if (!$tag->getTagId()) {
            throw NoSuchEntityException::singleField('tagId', $id);
        }
        $this->hydrateLinks($tag);

        return $tag;
    }

    public function getByUrlKey(string $urlKey, int $storeId): TagInterface
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter(TagInterface::URL_KEY, $urlKey);
        $collection->addStoreFilter($storeId);

        $tag = $collection->getFirstItem();
        if (!$tag->getTagId()) {
            throw NoSuchEntityException::doubleField('urlKey', $urlKey, 'storeId', $storeId);
        }
        if (!$tag instanceof Tag) {
            throw new \LogicException('Collection returned unexpected entity class.');
        }
        $this->hydrateLinks($tag);

        return $tag;
    }

    public function getList(SearchCriteriaInterface $criteria): TagSearchResultsInterface
    {
        $collection = $this->collectionFactory->create();
        $this->collectionProcessor->process($criteria, $collection);

        $results = $this->searchResultsFactory->create();
        $results->setSearchCriteria($criteria);
        /** @var TagInterface[] $items */
        $items = $collection->getItems();
        $results->setItems($items);
        $results->setTotalCount($collection->getSize());

        return $results;
    }

    public function delete(TagInterface $tag): bool
    {
        if (!$tag instanceof Tag) {
            throw new CouldNotDeleteException(__('Unsupported tag entity: %1', $tag::class));
        }
        try {
            $this->resource->delete($tag);
        } catch (\Exception $e) {
            throw new CouldNotDeleteException(__('Could not delete the blog tag: %1', $e->getMessage()), $e);
        }

        return true;
    }

    public function deleteById(int $id): bool
    {
        return $this->delete($this->getById($id));
    }

    private function hydrateLinks(TagInterface $tag): void
    {
        $id = (int) $tag->getTagId();
        $tag->setStoreIds($this->storeLinks->getLinkedIds($id));
    }
}
