<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Config\Backend;

use Magento\Backend\App\Area\FrontNameResolver as AdminFrontNameResolver;
use Magento\Framework\App\Area;
use Magento\Framework\App\AreaList;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\App\Route\ConfigInterface as RouteConfig;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Config\PermalinkOverrides;
use MageOS\Blog\Model\Url\Permalink;
use MageOS\Blog\Model\Url\SegmentUsage;
use MageOS\Blog\Model\Url\UrlRewriteBuilder;

/**
 * Normalises a permalink segment on save and refuses one the storefront cannot serve.
 *
 * Two page types sharing a segment would give a category and a tag with the same URL key the
 * same request path. So a segment must differ from the other segments saved with it, and from the
 * segments of every store view below the saved scope, as they resolve once this value applies.
 *
 * A segment is also refused on a store view where pages of another type are still served under
 * it: the rewrites are regenerated one type at a time, so the type moving in would collide with
 * rows that have not moved out yet. Two segments are therefore swapped one save at a time, through
 * a temporary segment.
 *
 * The route sits a level above the segments, so it may repeat one of them. It must not be the front
 * name of another storefront module or of another area (the admin, REST, SOAP, GraphQL), nor a path
 * the web server serves itself.
 *
 * The route and the search and archive segments each give a page its own request path: the blog home
 * at <route>, the search page at <route>/<search> and the archive page at <route>/<archive>, next to
 * the post URL keys. Each is refused on a store view
 * where another rewrite already holds that path, as the page could not be written there while the
 * links already point to it.
 */
class PermalinkSegment extends Value
{
    /**
     * First path segments the web server answers before Magento sees the request.
     */
    private const SERVER_PATHS = ['media', 'static', 'pub', 'errors', 'setup'];

    /**
     * Segment field => config path, for the fields that share the level below the route.
     */
    private const PATHS = [
        Permalink::SEGMENT_SEARCH => Config::XML_PATH_PERMALINK_SEARCH,
        Permalink::SEGMENT_ARCHIVE => Config::XML_PATH_PERMALINK_ARCHIVE,
        Permalink::SEGMENT_CATEGORY => Config::XML_PATH_PERMALINK_CATEGORY,
        Permalink::SEGMENT_TAG => Config::XML_PATH_PERMALINK_TAG,
        Permalink::SEGMENT_AUTHOR => Config::XML_PATH_PERMALINK_AUTHOR,
    ];

    /**
     * Segment field => url_rewrite entity type of the pages under it.
     */
    private const ENTITY_TYPES = [
        Permalink::SEGMENT_SEARCH => UrlRewriteBuilder::ENTITY_TYPE_SEARCH,
        Permalink::SEGMENT_ARCHIVE => UrlRewriteBuilder::ENTITY_TYPE_ARCHIVE,
        Permalink::SEGMENT_CATEGORY => UrlRewriteBuilder::ENTITY_TYPE_CATEGORY,
        Permalink::SEGMENT_TAG => UrlRewriteBuilder::ENTITY_TYPE_TAG,
        Permalink::SEGMENT_AUTHOR => UrlRewriteBuilder::ENTITY_TYPE_AUTHOR,
    ];

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly RouteConfig $routeConfig,
        private readonly StoreManagerInterface $storeManager,
        private readonly PermalinkOverrides $overrides,
        private readonly SegmentUsage $segmentUsage,
        private readonly AreaList $areaList,
        private readonly AdminFrontNameResolver $adminFrontNameResolver,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * @throws LocalizedException
     * @return $this
     */
    public function beforeSave()
    {
        $value = $this->normalize((string) $this->getValue());
        if (preg_match(Permalink::SEGMENT_PATTERN, $value) !== 1) {
            throw new LocalizedException(__(
                'The permalink segment "%1" is invalid. Use lowercase letters, digits, "-" and "_", without "/".',
                $value
            ));
        }

        if ($this->getField() === Permalink::SEGMENT_ROUTE) {
            $this->assertRouteIsFree($value);
            $this->setValue($value);
            $this->assertPathIsFree(
                $value,
                fn (array $storeIds): array => $this->segmentUsage->storesHoldingRoute($value, $storeIds),
                'blog home page'
            );

            return parent::beforeSave();
        }

        if (\in_array($value, $this->siblingValues(), true)) {
            throw new LocalizedException(__(
                'The permalink segment "%1" is already used by another blog page type.',
                $value
            ));
        }

        $this->setValue($value);
        $this->assertStoreViewsCanServe($value);
        if ($this->getField() === Permalink::SEGMENT_SEARCH) {
            $this->assertPathIsFree(
                $value,
                fn (array $storeIds): array => $this->segmentUsage->storesHoldingSearchPath($value, $storeIds),
                'blog search page'
            );
        }
        if ($this->getField() === Permalink::SEGMENT_ARCHIVE) {
            $this->assertPathIsFree(
                $value,
                fn (array $storeIds): array => $this->segmentUsage->storesHoldingArchivePath($value, $storeIds),
                'blog archive page'
            );
        }

        return parent::beforeSave();
    }

    /**
     * Refuse a route that another storefront module, another area or the web server answers.
     *
     * @throws LocalizedException
     */
    private function assertRouteIsFree(string $value): void
    {
        if ($value === Permalink::ROUTE) {
            return;
        }

        if ($this->routeConfig->getRouteByFrontName($value, Area::AREA_FRONTEND) !== false) {
            throw new LocalizedException(__(
                'The blog route "%1" is already the URL of another storefront module.',
                $value
            ));
        }

        // AreaList only knows the admin path on the admin host, so ask the admin for it directly.
        $isAdminPath = $value === strtolower((string) $this->adminFrontNameResolver->getFrontName());
        if ($isAdminPath || $this->areaList->getCodeByFrontName($value) !== Area::AREA_FRONTEND) {
            throw new LocalizedException(__(
                'The blog route "%1" is already the URL of the admin or of a web API.',
                $value
            ));
        }

        if (\in_array($value, self::SERVER_PATHS, true)) {
            throw new LocalizedException(__(
                'The blog route "%1" is a path the web server serves itself.',
                $value
            ));
        }
    }

    /**
     * Refuse the value on the store views it moves a page to, when another rewrite already holds the
     * page's new request path there.
     *
     * @param callable(int[]): int[] $storesHolding store ids among the given ones where the path is taken
     * @throws LocalizedException
     */
    private function assertPathIsFree(string $value, callable $storesHolding, string $page): void
    {
        $own = (string) $this->getField();
        $names = [];
        foreach ($this->storesBelowScope() as $store) {
            $storeId = (int) $store->getId();
            if (!$this->isSetBelowScope($own, $store) && $this->currentSegment($own, $storeId) !== $value) {
                $names[$storeId] = (string) $store->getName();
            }
        }

        $holding = $names === [] ? [] : $storesHolding(array_keys($names));
        if ($holding !== []) {
            throw new LocalizedException(__(
                'Another URL rewrite already uses the path the %1 would move to on store view "%2". '
                . 'Free that path first, or choose another value than "%3".',
                __($page),
                $names[$holding[0]] ?? (string) $holding[0],
                $value
            ));
        }
    }

    /**
     * Values of the other segment fields in the same save, as far as they are in the request.
     *
     * @return string[]
     */
    private function siblingValues(): array
    {
        $own = (string) $this->getField();
        $values = [];
        foreach (array_keys(self::PATHS) as $field) {
            if ($field === $own) {
                continue;
            }
            // Null when the field inherits ("Use Default"): compare with the value it inherits.
            $sibling = $this->getFieldsetDataValue($field) ?? $this->_config->getValue(
                self::PATHS[$field],
                $this->getScope() ?: ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
                $this->getScopeCode()
            );
            $values[] = $this->normalize((string) ($sibling ?? $field));
        }

        return $values;
    }

    /**
     * Refuse the value if a store view that takes it would end up with two page types on one
     * segment, or still serves pages of another type under it.
     *
     * @throws LocalizedException
     */
    private function assertStoreViewsCanServe(string $value): void
    {
        $own = (string) $this->getField();
        $changing = [];
        $names = [];
        foreach ($this->storesBelowScope() as $store) {
            $storeId = (int) $store->getId();
            $segments = $this->segmentsAfterSave($store);
            if (($segments[$own] ?? null) !== $value) {
                continue; // The store view sets this segment itself; this save does not reach it.
            }

            unset($segments[$own]);
            if (\in_array($value, $segments, true)) {
                throw new LocalizedException(__(
                    'Store view "%1" sets another blog permalink segment to "%2" itself, so it would '
                    . 'use "%2" for two page types. Change that store view first.',
                    $store->getName(),
                    $value
                ));
            }

            if ($this->currentSegment($own, $storeId) !== $value) {
                $changing[] = $storeId;
                $names[$storeId] = (string) $store->getName();
            }
        }

        $otherTypes = array_values(array_diff(UrlRewriteBuilder::ENTITY_TYPES, [self::ENTITY_TYPES[$own] ?? '']));
        $serving = $this->segmentUsage->storesServing($value, $otherTypes, $changing);
        if ($serving !== []) {
            throw new LocalizedException(__(
                'Pages of another blog page type are still served under "%1" on store view "%2". '
                . 'Give that page type another segment and save first, then use "%1" here.',
                $value,
                $names[$serving[0]] ?? (string) $serving[0]
            ));
        }
    }

    /**
     * Store views whose segments this save can change.
     *
     * @return StoreInterface[]
     */
    private function storesBelowScope(): array
    {
        $scope = $this->savedScope();
        $scopeId = (int) $this->getScopeId();

        return array_values(array_filter(
            $this->storeManager->getStores(),
            static fn (StoreInterface $store): bool => match ($scope) {
                ScopeInterface::SCOPE_WEBSITES => (int) $store->getWebsiteId() === $scopeId,
                ScopeInterface::SCOPE_STORES => (int) $store->getId() === $scopeId,
                default => true,
            }
        ));
    }

    /**
     * Segment field => the segment the store view resolves it to once this save applies.
     *
     * @return array<string, string>
     */
    private function segmentsAfterSave(StoreInterface $store): array
    {
        $own = (string) $this->getField();
        $segments = [];
        foreach (array_keys(self::PATHS) as $field) {
            $saved = $field === $own ? (string) $this->getValue() : $this->getFieldsetDataValue($field);
            $segments[$field] = $saved !== null && !$this->isSetBelowScope($field, $store)
                ? $this->resolve((string) $saved, $field)
                : $this->currentSegment($field, (int) $store->getId());
        }

        return $segments;
    }

    /**
     * Whether a scope between the saved one and the store view sets the field itself.
     */
    private function isSetBelowScope(string $field, StoreInterface $store): bool
    {
        $scope = $this->savedScope();
        if ($scope === ScopeInterface::SCOPE_STORES) {
            return false;
        }

        $path = $this->configPath($field);
        if ($this->overrides->isSet($path, ScopeInterface::SCOPE_STORES, (int) $store->getId())) {
            return true;
        }

        return $scope === ScopeConfigInterface::SCOPE_TYPE_DEFAULT
            && $this->overrides->isSet($path, ScopeInterface::SCOPE_WEBSITES, (int) $store->getWebsiteId());
    }

    private function currentSegment(string $field, int $storeId): string
    {
        return $this->resolve(
            (string) $this->_config->getValue($this->configPath($field), ScopeInterface::SCOPE_STORE, $storeId),
            $field
        );
    }

    /**
     * The segment a value resolves to on the storefront: the default one when it is not valid, as in Permalink.
     */
    private function resolve(string $value, string $field): string
    {
        $value = $this->normalize($value);

        if (preg_match(Permalink::SEGMENT_PATTERN, $value) === 1) {
            return $value;
        }

        return $field === Permalink::SEGMENT_ROUTE ? Permalink::ROUTE : $field;
    }

    private function configPath(string $field): string
    {
        return $field === Permalink::SEGMENT_ROUTE ? Config::XML_PATH_PERMALINK_ROUTE : self::PATHS[$field];
    }

    private function savedScope(): string
    {
        return (string) ($this->getScope() ?: ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
    }

    private function normalize(string $value): string
    {
        return strtolower(trim(trim($value), '/'));
    }
}
