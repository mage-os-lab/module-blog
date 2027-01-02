<?php

declare(strict_types=1);

namespace MageOS\Blog\Plugin\Magento\UrlRewriteGraphQl\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\Resolver\ContextInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\UrlRewriteGraphQl\Model\Resolver\Route as CoreRoute;
use MageOS\Blog\Model\Resolver\ReadPolicy;
use MageOS\Blog\Model\Resolver\UrlResolver\BlogPageLocator;
use MageOS\Blog\Model\Resolver\UrlResolver\RouteNotSupportedException;
use MageOS\Blog\Model\Resolver\UrlResolver\UrlEntityReadability;

/**
 * A blog URL the caller may not read and an unknown URL must answer the route query the same way (null),
 * otherwise the difference tells a visitor which blog URLs exist, drafts included.
 *
 * Core's route query loads the entity through BlogEntityDataProvider, which cannot see the GraphQL context.
 * So the check happens here, on the way out: anything ReadPolicy denies is dropped and null returned, and
 * an entity the provider cannot load (RouteNotSupportedException) ends in the same null.
 *
 * The blog home, search and archive pages have no entity, so their rows carry entity id 0. Core refuses a served
 * row like that with GraphQlNoSuchEntityException, and answers a redirect to one as a RoutableUrl without
 * a type. This plugin answers them itself, as BlogIndexPage, BlogSearchPage and BlogArchivePage.
 */
class Route
{
    public function __construct(
        private readonly UrlEntityReadability $readability,
        private readonly ReadPolicy $readPolicy,
        private readonly BlogPageLocator $pages,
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
        CoreRoute $subject,
        callable $proceed,
        Field $field,
        mixed $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null,
    ): ?array {
        try {
            $result = $proceed($field, $context, $info, $value, $args);
        } catch (RouteNotSupportedException) {
            return null;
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

        if (!isset($result['type'])) {
            return $this->typeRedirectToBlogPage($result, $context);
        }

        $type = (string) $result['type'];
        if (!str_starts_with(strtolower($type), 'blog_')) {
            return $result;
        }

        return $this->readability->canRead($type, (int) ($result['entity_id'] ?? 0), $context) ? $result : null;
    }

    /**
     * The route query's answer for a blog home, search or archive page. RoutableTypeResolver turns its type_id
     * into one of them.
     *
     * @return array<string, mixed>
     */
    private function pageResult(string $entityType, string $relativeUrl, int $redirectCode = 0): array
    {
        return [
            'type_id' => $entityType,
            'type' => strtoupper($entityType),
            'relative_url' => $relativeUrl,
            'redirect_code' => $redirectCode,
        ];
    }

    /**
     * Core answers a redirect to a blog home or search page as a RoutableUrl without a type. Answer it as
     * that page instead, and like an unknown URL to a caller who may not see the page.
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

        return $this->pageResult(
            (string) $page->getEntityType(),
            (string) $result['relative_url'],
            (int) $result['redirect_code'],
        );
    }
}
