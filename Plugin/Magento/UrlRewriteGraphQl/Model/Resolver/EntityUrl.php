<?php

declare(strict_types=1);

namespace MageOS\Blog\Plugin\Magento\UrlRewriteGraphQl\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\Resolver\ContextInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\UrlRewriteGraphQl\Model\Resolver\EntityUrl as CoreEntityUrl;
use MageOS\Blog\Model\Resolver\ReadPolicy;
use MageOS\Blog\Model\Resolver\UidCodec;
use MageOS\Blog\Model\Resolver\UrlResolver\BlogPageLocator;
use MageOS\Blog\Model\Resolver\UrlResolver\UrlEntityReadability;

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
    public function __construct(
        private readonly UrlEntityReadability $readability,
        private readonly ReadPolicy $readPolicy,
        private readonly BlogPageLocator $pages,
        private readonly UidCodec $uidCodec,
    ) {
    }

    /**
     * @param array<string, mixed>|null $value
     * @param array<string, mixed>|null $args
     *
     * @throws GraphQlNoSuchEntityException for a URL core refuses that is not a blog page
     * @return array<string, mixed>|null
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
            $served = $this->pages->findServedPage((string) ($args['url'] ?? ''));
            if ($served === null) {
                throw $e;
            }

            // A hidden page answers like a URL without any rewrite.
            return $this->readPolicy->canReadBlogPage($context) ? $this->pageResult(...$served) : null;
        }

        if ($result === null) {
            $page = $this->pages->findNativePage((string) ($args['url'] ?? ''));

            if ($page === null || !$context instanceof ContextInterface) {
                return null;
            }

            return $this->readPolicy->canReadBlogPage($context) ? $this->pageResult(...$page) : null;
        }

        return $this->filter($result, $context);
    }

    /**
     * The result core would give for a served blog page row, had it not refused entity id 0.
     *
     * @return array<string, mixed>
     */
    private function pageResult(string $entityType, string $relativeUrl): array
    {
        return [
            'id' => 0,
            'entity_uid' => null,
            'canonical_url' => $relativeUrl,
            'relative_url' => $relativeUrl,
            'redirectCode' => 0,
            'redirect_code' => 0,
            'type' => strtoupper($entityType),
        ];
    }

    /**
     * @param array<string, mixed> $result
     *
     * @return array<string, mixed>|null
     */
    private function filter(array $result, mixed $context): ?array
    {
        if (empty($result['type'])) {
            return $this->typeRedirectToBlogPage($result, $context);
        }

        $type = strtolower((string) $result['type']);
        if (\in_array($type, BlogPageLocator::PAGE_TYPES, true)) {
            return $context instanceof ContextInterface && $this->readPolicy->canReadBlogPage($context)
                ? $result
                : null;
        }
        if (empty($result['id'])) {
            return $result;
        }

        if (!$this->readability->canRead($type, (int) $result['id'], $context)) {
            return null;
        }

        // Core's deprecated EntityUrl.id is a nullable Int. Use entity_uid for blog entities.
        if (isset(UidCodec::REWRITE_TYPES[$type])) {
            $result['entity_uid'] = $this->uidCodec->encode(UidCodec::REWRITE_TYPES[$type], (int) $result['id']);
            $result['id'] = null;
        }

        return $result;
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
        if (!$context instanceof ContextInterface) {
            return $result;
        }

        $page = $this->pages->findRedirectTarget($result);
        if ($page === null) {
            return $result;
        }

        if (!$this->readPolicy->canReadBlogPage($context)) {
            return null;
        }

        return ['type' => strtoupper((string) $page->getEntityType())] + $result;
    }
}
