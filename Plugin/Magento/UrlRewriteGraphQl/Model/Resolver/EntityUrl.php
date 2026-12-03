<?php

declare(strict_types=1);

namespace MageOS\Blog\Plugin\Magento\UrlRewriteGraphQl\Model\Resolver;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\Resolver\ContextInterface;
use Magento\Framework\GraphQl\Query\Uid;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Store\Model\StoreManagerInterface;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;
use Magento\UrlRewriteGraphQl\Model\Resolver\EntityUrl as CoreEntityUrl;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Api\TagRepositoryInterface;
use MageOS\Blog\Model\Resolver\ReadPolicy;
use MageOS\Blog\Model\Url\UrlRewriteBuilder;

/**
 * Core's urlResolver answers from url_rewrite rows, and the blog writes those for every entity
 * whatever its status. Without this, a guessed draft slug returns its id and type to anyone.
 * A blog entity the caller may not read answers exactly like an unknown URL: null.
 *
 * The blog home and search pages have no entity, so their rows carry entity id 0. Core refuses a
 * served row like that with GraphQlNoSuchEntityException, and answers a redirect to one without a
 * type. This plugin answers both itself, as BLOG_INDEX and BLOG_SEARCH.
 */
class EntityUrl
{
    /**
     * url_rewrite entity types of the blog pages that have no entity.
     */
    private const PAGE_TYPES = [UrlRewriteBuilder::ENTITY_TYPE_INDEX, UrlRewriteBuilder::ENTITY_TYPE_SEARCH];

    public function __construct(
        private readonly PostRepositoryInterface $postRepository,
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly TagRepositoryInterface $tagRepository,
        private readonly AuthorRepositoryInterface $authorRepository,
        private readonly ReadPolicy $readPolicy,
        private readonly UrlFinderInterface $urlFinder,
        private readonly Uid $idEncoder,
        private readonly StoreManagerInterface $storeManager,
    ) {
    }

    /**
     * @param array<string, mixed>|null $value
     * @param array<string, mixed>|null $args
     *
     * @return array<string, mixed>|null
     * @throws GraphQlNoSuchEntityException for a URL core refuses that is not a blog page
     */
    public function aroundResolve(
        CoreEntityUrl $subject,
        callable $proceed,
        Field $field,
        mixed $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null,
    ): ?array {
        try {
            $result = $proceed($field, $context, $info, $value, $args);
        } catch (GraphQlNoSuchEntityException $e) {
            if (!$context instanceof ContextInterface) {
                throw $e;
            }
            [$path, $query] = $this->parseUrl((string) ($args['url'] ?? ''));
            $page = $this->findPage($path);
            if ($page === null || (int) $page->getRedirectType() !== 0) {
                throw $e;
            }

            // A hidden page answers like a URL without any rewrite.
            return $this->readPolicy->canReadBlogPage($context) ? $this->pageResult($page, $path, $query) : null;
        }

        return $this->filter($result, $context);
    }

    /**
     * The result core would give for a served blog page row, had it not refused entity id 0.
     *
     * @return array<string, mixed>
     */
    private function pageResult(UrlRewrite $page, string $path, string $query): array
    {
        $relativeUrl = $query !== '' ? $path . '?' . $query : $path;

        return [
            'id' => 0,
            'entity_uid' => $this->idEncoder->encode('0'),
            'canonical_url' => $relativeUrl,
            'relative_url' => $relativeUrl,
            'redirectCode' => 0,
            'redirect_code' => 0,
            'type' => strtoupper((string) $page->getEntityType()),
        ];
    }

    /**
     * Same parsing as core's AbstractEntityUrl::parseUrl().
     *
     * @return array{string, string} request path and query string
     */
    private function parseUrl(string $url): array
    {
        // phpcs:ignore Magento2.Functions.DiscouragedFunction.Discouraged -- same parsing as core
        $parts = parse_url($url);
        if (!\is_array($parts)) {
            $parts = ['path' => $url];
        }
        $path = (string) ($parts['path'] ?? '');
        if ($path !== '/') {
            $path = ltrim($path, '/');
        }

        return [$path, (string) ($parts['query'] ?? '')];
    }

    /**
     * @param array<string, mixed>|null $result
     *
     * @return array<string, mixed>|null
     */
    private function filter(?array $result, mixed $context): ?array
    {
        if ($result === null) {
            return null;
        }

        if (empty($result['type'])) {
            return $this->typeRedirectToBlogPage($result, $context);
        }

        $type = strtolower((string) $result['type']);
        if (\in_array($type, self::PAGE_TYPES, true)) {
            return $context instanceof ContextInterface && $this->readPolicy->canReadBlogPage($context)
                ? $result
                : null;
        }
        if (empty($result['id'])) {
            return $result;
        }

        return $this->isReadable($type, (int) $result['id'], $context)
            ? $result
            : null;
    }

    /**
     * Core answers a redirect to a row with entity id 0 without a type. When it lands on a blog
     * page, give it that page's type, and hide it from a caller who may not see the page.
     *
     * @param array<string, mixed> $result
     *
     * @return array<string, mixed>|null
     */
    private function typeRedirectToBlogPage(array $result, mixed $context): ?array
    {
        if ((int) ($result['redirect_code'] ?? 0) === 0 || !$context instanceof ContextInterface) {
            return $result;
        }

        $path = strtok((string) ($result['relative_url'] ?? ''), '?');
        $rewrite = \is_string($path) ? $this->findPage($path) : null;
        if ($rewrite === null) {
            return $result;
        }

        if (!$this->readPolicy->canReadBlogPage($context)) {
            return null;
        }

        return ['type' => strtoupper((string) $rewrite->getEntityType())] + $result;
    }

    /**
     * The blog home or search page row at $path on the caller's store view, if there is one.
     */
    private function findPage(string $path): ?UrlRewrite
    {
        $storeId = (int) $this->storeManager->getStore()->getId();
        $rewrite = $this->urlFinder->findOneByData([
            UrlRewrite::REQUEST_PATH => $path,
            UrlRewrite::STORE_ID => $storeId,
        ]);

        return $rewrite !== null && \in_array($rewrite->getEntityType(), self::PAGE_TYPES, true)
            ? $rewrite
            : null;
    }

    private function isReadable(string $type, int $id, mixed $context): bool
    {
        // Fail closed: a blog entity is only ever readable with a context the policy understands.
        if (!$context instanceof ContextInterface) {
            return !str_starts_with($type, 'blog_');
        }

        try {
            return match ($type) {
                UrlRewriteBuilder::ENTITY_TYPE_POST => $this->readPolicy->canReadPost(
                    $context,
                    $this->postRepository->getById($id)
                ),
                UrlRewriteBuilder::ENTITY_TYPE_CATEGORY => $this->readPolicy->canReadCategory(
                    $context,
                    $this->categoryRepository->getById($id)
                ),
                UrlRewriteBuilder::ENTITY_TYPE_TAG => $this->readPolicy->canReadTag(
                    $context,
                    $this->tagRepository->getById($id)
                ),
                UrlRewriteBuilder::ENTITY_TYPE_AUTHOR => $this->readPolicy->canReadAuthor(
                    $context,
                    $this->authorRepository->getById($id)
                ),
                default => true,
            };
        } catch (LocalizedException) {
            // Not found, or any other failure to load it: either way the entity is not shown.
            return false;
        }
    }
}
