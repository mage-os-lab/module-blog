<?php

declare(strict_types=1);

namespace MageOS\Blog\ViewModel\Sidebar;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\Data\TagInterface;
use MageOS\Blog\Api\TagRepositoryInterface;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Post;
use MageOS\Blog\Model\Post\PostsByAssignmentProvider;
use MageOS\Blog\Model\Tag;
use MageOS\Blog\Model\Url\Permalink;

/**
 * The most used tags in alphabetical order, each with a size from 1 to 5.
 */
class TagCloud implements ArgumentInterface, IdentityInterface
{
    private const LIMIT = 30;
    private const SIZES = 5;

    public function __construct(
        private readonly TagRepositoryInterface $repository,
        private readonly SearchCriteriaBuilder $criteriaBuilder,
        private readonly PostsByAssignmentProvider $postsProvider,
        private readonly StoreManagerInterface $storeManager,
        private readonly UrlInterface $urlBuilder,
        private readonly Permalink $permalink,
        private readonly Config $config
    ) {
    }

    /**
     * @return list<array{title: string, url: string, count: int, size: int}>
     */
    public function getTags(): array
    {
        $storeId = (int) $this->storeManager->getStore()->getId();
        $counts = $this->postsProvider->countsByTag($storeId);
        $tags = $counts === [] ? [] : $this->load($storeId, array_keys($counts));
        if ($tags === []) {
            return [];
        }

        $count = static fn (TagInterface $tag): int => $counts[(int) $tag->getTagId()] ?? 0;
        // The title settles equal counts, so the same tags are shown every time.
        usort($tags, static fn (TagInterface $a, TagInterface $b): int => [$count($b), $a->getTitle()]
            <=> [$count($a), $b->getTitle()]);
        $tags = \array_slice($tags, 0, self::LIMIT);

        $most = $count($tags[0]);
        $least = $count($tags[\count($tags) - 1]);
        $collator = new \Collator($this->config->getLocale($storeId) ?: 'en_US');
        usort(
            $tags,
            static fn (TagInterface $a, TagInterface $b): int =>
                (int) $collator->compare($a->getTitle(), $b->getTitle())
        );

        return array_map(fn (TagInterface $tag): array => [
            'title' => $tag->getTitle(),
            'url' => $this->urlBuilder->getUrl(
                '',
                ['_direct' => $this->permalink->getTagPath($tag->getUrlKey())]
            ),
            'count' => $count($tag),
            'size' => $this->size($count($tag), $least, $most),
        ], $tags);
    }

    /**
     * @return string[]
     */
    public function getIdentities(): array
    {
        return [Tag::LIST_CACHE_TAG, Post::LIST_CACHE_TAG];
    }

    private function size(int $count, int $least, int $most): int
    {
        return $most === $least ? 1 : 1 + (int) round((self::SIZES - 1) * ($count - $least) / ($most - $least));
    }

    /**
     * @param int[] $tagIds
     * @return TagInterface[]
     */
    private function load(int $storeId, array $tagIds): array
    {
        return array_values($this->repository->getList(
            $this->criteriaBuilder
                ->addFilter(TagInterface::TAG_ID, $tagIds, 'in')
                ->addFilter(TagInterface::IS_ACTIVE, 1)
                ->addFilter(TagInterface::STORE_IDS, [$storeId, 0], 'in')
                ->create()
        )->getItems());
    }
}
