<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Management;

use Magento\Framework\Api\SearchCriteriaInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\PostSearchResultsInterface;
use MageOS\Blog\Api\Management\PostManagementInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\Link\LinkHydrator;
use MageOS\Blog\Model\PostFactory;

class PostManagement implements PostManagementInterface
{
    private const WRITABLE_FIELDS = [
        PostInterface::URL_KEY,
        PostInterface::TITLE,
        PostInterface::CONTENT,
        PostInterface::SHORT_CONTENT,
        PostInterface::FEATURED_IMAGE,
        PostInterface::FEATURED_IMAGE_ALT,
        PostInterface::AUTHOR_ID,
        PostInterface::PUBLISH_DATE,
        PostInterface::UNPUBLISH_DATE,
        PostInterface::IS_FEATURED,
        PostInterface::STATUS,
        PostInterface::META_TITLE,
        PostInterface::META_DESCRIPTION,
        PostInterface::META_KEYWORDS,
        PostInterface::META_ROBOTS,
        PostInterface::OG_TITLE,
        PostInterface::OG_DESCRIPTION,
        PostInterface::OG_IMAGE,
        PostInterface::OG_TYPE,
        PostInterface::STORE_IDS,
        PostInterface::CATEGORY_IDS,
        PostInterface::TAG_IDS,
        PostInterface::RELATED_POST_IDS,
        PostInterface::TRANSLATION_IDS,
        PostInterface::RELATED_PRODUCT_IDS,
    ];

    public function __construct(
        private readonly PostRepositoryInterface $repository,
        private readonly PostFactory $factory,
        private readonly EntityWriter $writer,
        private readonly LinkHydrator $links,
    ) {
    }

    public function getList(SearchCriteriaInterface $searchCriteria): PostSearchResultsInterface
    {
        $result = $this->repository->getList($searchCriteria);
        $this->links->hydratePosts($result->getItems());

        return $result;
    }

    public function getById(int $id): PostInterface
    {
        return $this->repository->getById($id);
    }

    public function create(PostInterface $post): PostInterface
    {
        return $this->save($this->factory->create(), $post);
    }

    public function update(int $id, PostInterface $post): PostInterface
    {
        return $this->save($this->getById($id), $post);
    }

    public function deleteById(int $id): bool
    {
        return $this->repository->deleteById($id);
    }

    private function save(PostInterface $target, PostInterface $input): PostInterface
    {
        $this->writer->apply($target, $input, self::WRITABLE_FIELDS);

        return $this->writer->save(fn () => $this->repository->save($target));
    }
}
