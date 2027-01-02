<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Config\Backend;

use Magento\Backend\App\Area\FrontNameResolver as AdminFrontNameResolver;
use Magento\Framework\App\AreaList;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Route\ConfigInterface as RouteConfig;
use Magento\Framework\Event\ManagerInterface as EventManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Model\Config\Backend\PermalinkSegment;
use MageOS\Blog\Model\Config\PermalinkOverrides;
use MageOS\Blog\Model\Url\SegmentUsage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PermalinkSegmentTest extends TestCase
{
    /** @var array<int, array<string, string>> store id => config path => value the store view resolves */
    private array $storeConfig = [];

    /** @var string[] "scope|scope_id|path" of the values stored in core_config_data */
    private array $storedRows = [];

    /** @var array<int, array{string, string, int}> [segment, entity type, store id] of served url_rewrite rows */
    private array $served = [];

    /** @var array<int, array{string, string, int}> [field, value, store id] of paths another rewrite already holds */
    private array $held = [];

    #[Test]
    public function a_segment_is_saved_lowercased_and_without_surrounding_slashes(): void
    {
        $model = $this->model('tag', ' /Onderwerp/ ');

        $model->beforeSave();

        self::assertSame('onderwerp', $model->getValue());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidSegments(): array
    {
        return [
            'empty' => [''],
            'nested' => ['blog/tag'],
            'space' => ['my tag'],
            'dot' => ['tag.html'],
            'trailing dash' => ['tag-'],
        ];
    }

    #[Test]
    #[DataProvider('invalidSegments')]
    public function an_unservable_segment_is_refused(string $value): void
    {
        $this->expectException(LocalizedException::class);

        $this->model('tag', $value)->beforeSave();
    }

    #[Test]
    public function a_segment_cannot_take_the_search_segment(): void
    {
        $this->expectException(LocalizedException::class);

        $this->model('author', 'search')->beforeSave();
    }

    #[Test]
    public function a_segment_cannot_equal_another_segment_saved_with_it(): void
    {
        $this->expectException(LocalizedException::class);

        $this->model('tag', 'onderwerp', ['category' => 'Onderwerp', 'author' => 'auteur'])->beforeSave();
    }

    #[Test]
    public function an_inherited_sibling_is_compared_by_the_value_it_inherits(): void
    {
        $this->expectException(LocalizedException::class);

        $this->model('tag', 'categorie', ['author' => 'auteur'], ['mageos_blog/permalink/category' => 'categorie'])
            ->beforeSave();
    }

    #[Test]
    public function a_segment_that_differs_from_its_siblings_is_saved(): void
    {
        $model = $this->model('category', 'categorie', ['tag' => 'tag', 'author' => 'auteur']);

        $model->beforeSave();

        self::assertSame('categorie', $model->getValue());
    }

    #[Test]
    public function the_route_cannot_take_the_front_name_of_another_module(): void
    {
        $this->expectException(LocalizedException::class);

        $this->model('route', 'checkout')->beforeSave();
    }

    #[Test]
    public function the_route_can_be_the_blog_front_name_itself(): void
    {
        $model = $this->model('route', 'Blog');

        $model->beforeSave();

        self::assertSame('blog', $model->getValue());
    }

    #[Test]
    public function the_route_may_repeat_a_segment_because_it_sits_a_level_above_them(): void
    {
        $model = $this->model('route', 'nieuws', ['category' => 'nieuws']);

        $model->beforeSave();

        self::assertSame('nieuws', $model->getValue());
    }

    #[Test]
    public function the_search_segment_cannot_equal_a_page_type_segment(): void
    {
        $this->expectException(LocalizedException::class);

        $this->model('search', 'zoeken', ['tag' => 'zoeken'])->beforeSave();
    }

    #[Test]
    public function a_default_segment_is_refused_when_a_store_view_moved_search_to_it(): void
    {
        $this->storeConfig = [2 => ['mageos_blog/permalink/search' => 'zoeken']];
        $this->storedRows = ['stores|2|mageos_blog/permalink/search'];

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Store view "Store 2"');

        $this->model('tag', 'zoeken', [], [], 'default', 0)->beforeSave();
    }

    #[Test]
    public function a_default_segment_is_refused_when_a_store_view_already_sets_another_segment_to_it(): void
    {
        // Store view NL sets category=onderwerp, so a default tag=onderwerp would give NL both on onderwerp.
        $this->storeConfig = [2 => ['mageos_blog/permalink/category' => 'onderwerp']];
        $this->storedRows = ['stores|2|mageos_blog/permalink/category'];

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Store view "Store 2"');

        $this->model('tag', 'onderwerp', [], [], 'default', 0)->beforeSave();
    }

    #[Test]
    public function a_website_segment_is_checked_against_the_store_views_of_that_website(): void
    {
        $this->storeConfig = [2 => ['mageos_blog/permalink/category' => 'onderwerp']];
        $this->storedRows = ['stores|2|mageos_blog/permalink/category'];

        $this->expectException(LocalizedException::class);

        $this->model('tag', 'onderwerp', [], [], 'websites', 1)->beforeSave();
    }

    #[Test]
    public function a_store_view_in_another_website_does_not_block_a_website_segment(): void
    {
        $this->storeConfig = [3 => ['mageos_blog/permalink/category' => 'onderwerp']];
        $this->storedRows = ['stores|3|mageos_blog/permalink/category'];

        $model = $this->model('tag', 'onderwerp', [], [], 'websites', 1);
        $model->beforeSave();

        self::assertSame('onderwerp', $model->getValue());
    }

    #[Test]
    public function a_store_view_that_sets_the_segment_itself_is_not_reached_by_a_default_save(): void
    {
        $this->storeConfig = [2 => [
            'mageos_blog/permalink/category' => 'onderwerp',
            'mageos_blog/permalink/tag' => 'label',
        ]];
        $this->storedRows = ['stores|2|mageos_blog/permalink/category', 'stores|2|mageos_blog/permalink/tag'];

        $model = $this->model('tag', 'onderwerp', [], [], 'default', 0);
        $model->beforeSave();

        self::assertSame('onderwerp', $model->getValue());
    }

    #[Test]
    public function a_website_override_shields_its_store_views_from_a_default_save(): void
    {
        $this->storeConfig = [3 => [
            'mageos_blog/permalink/category' => 'onderwerp',
            'mageos_blog/permalink/tag' => 'label',
        ]];
        $this->storedRows = ['stores|3|mageos_blog/permalink/category', 'websites|2|mageos_blog/permalink/tag'];

        $model = $this->model('tag', 'onderwerp', [], [], 'default', 0);
        $model->beforeSave();

        self::assertSame('onderwerp', $model->getValue());
    }

    #[Test]
    public function a_segment_is_refused_while_pages_of_another_type_are_still_served_under_it(): void
    {
        // Tags still live on blog/tag/* on store 1: a category moving there would collide with them.
        $this->served = [['tag', 'blog_tag', 1]];

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('still served under "tag" on store view "Store 1"');

        $this->model('category', 'tag', ['tag' => 'onderwerp'], [], 'default', 0)->beforeSave();
    }

    #[Test]
    public function swapping_two_segments_in_one_save_is_refused(): void
    {
        $this->served = [['tag', 'blog_tag', 1], ['category', 'blog_category', 1]];

        $this->expectException(LocalizedException::class);

        $this->model('category', 'tag', ['tag' => 'category'], [], 'default', 0)->beforeSave();
    }

    #[Test]
    public function only_redirects_left_under_a_segment_do_not_block_it(): void
    {
        // The tags moved to onderwerp: blog/tag/* only holds their redirects, which give way.
        $this->storeConfig = [1 => ['mageos_blog/permalink/tag' => 'onderwerp'], 2 => ['mageos_blog/permalink/tag' => 'onderwerp']];

        $model = $this->model('category', 'tag', [], ['mageos_blog/permalink/tag' => 'onderwerp'], 'default', 0);
        $model->beforeSave();

        self::assertSame('tag', $model->getValue());
    }

    #[Test]
    public function the_pages_of_its_own_type_do_not_block_a_segment(): void
    {
        $this->served = [['category', 'blog_category', 1], ['category', 'blog_category', 2]];

        $model = $this->model('category', 'category', [], [], 'default', 0);
        $model->beforeSave();

        self::assertSame('category', $model->getValue());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function areaFrontNames(): array
    {
        return [
            'rest' => ['rest'],
            'soap' => ['soap'],
            'graphql' => ['graphql'],
            'custom admin path' => ['Beheer'],
        ];
    }

    #[Test]
    #[DataProvider('areaFrontNames')]
    public function the_route_cannot_take_the_front_name_of_another_area(string $value): void
    {
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('the admin or of a web API');

        $this->model('route', $value)->beforeSave();
    }

    #[Test]
    public function the_default_admin_path_is_free_once_a_custom_admin_path_replaces_it(): void
    {
        // AreaList answers "frontend" for the admin path off the admin host; only the admin's own path counts.
        $model = $this->model('route', 'backend');
        $model->beforeSave();

        self::assertSame('backend', $model->getValue());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function serverPaths(): array
    {
        return ['media' => ['media'], 'static' => ['static']];
    }

    #[Test]
    #[DataProvider('serverPaths')]
    public function the_route_cannot_take_a_path_the_web_server_serves(string $value): void
    {
        $this->expectException(LocalizedException::class);

        $this->model('route', $value)->beforeSave();
    }

    #[Test]
    public function the_route_is_refused_where_another_rewrite_already_holds_it(): void
    {
        // A CMS page "aktuell" on store 2.
        $this->held = [['route', 'aktuell', 2]];

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('blog home page would move to on store view "Store 2"');

        $this->model('route', 'aktuell')->beforeSave();
    }

    #[Test]
    public function the_route_is_free_where_only_another_store_view_holds_it(): void
    {
        $this->held = [['route', 'aktuell', 3]];

        $model = $this->model('route', 'aktuell', [], [], 'websites', 1);
        $model->beforeSave();

        self::assertSame('aktuell', $model->getValue());
    }

    #[Test]
    public function a_default_route_skips_store_views_that_set_their_own(): void
    {
        $this->held = [['route', 'aktuell', 2]];
        $this->storedRows = ['stores|2|mageos_blog/permalink/route'];

        $model = $this->model('route', 'aktuell', [], [], 'default', 0);
        $model->beforeSave();

        self::assertSame('aktuell', $model->getValue());
    }

    #[Test]
    public function the_route_a_store_view_already_uses_is_not_checked_again(): void
    {
        // Its own home page row holds "nieuws": that is the page itself, not another rewrite.
        $this->storeConfig = [2 => ['mageos_blog/permalink/route' => 'nieuws']];
        $this->held = [['route', 'nieuws', 2]];

        $model = $this->model('route', 'nieuws');
        $model->beforeSave();

        self::assertSame('nieuws', $model->getValue());
    }

    #[Test]
    public function the_archive_segment_is_refused_where_a_post_already_holds_its_path(): void
    {
        $this->held = [['archive', 'archief', 2]];

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('blog archive page would move to on store view "Store 2"');

        $this->model('archive', 'archief')->beforeSave();
    }

    #[Test]
    public function no_segment_can_take_the_archive_segment(): void
    {
        $this->expectException(LocalizedException::class);

        $this->model('tag', 'archive')->beforeSave();
    }

    #[Test]
    public function the_search_segment_is_refused_where_a_post_already_holds_its_path(): void
    {
        // A post "lezen" serves <route>/lezen on store 2, where the search page would move to.
        $this->held = [['search', 'lezen', 2]];

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('blog search page would move to on store view "Store 2"');

        $this->model('search', 'lezen')->beforeSave();
    }

    #[Test]
    public function a_page_type_segment_is_not_checked_for_a_page_at_its_own_path(): void
    {
        // Categories have no page at <route>/<segment>: a post with that URL key does not collide.
        $this->held = [['search', 'lezen', 2]];

        $model = $this->model('category', 'lezen');
        $model->beforeSave();

        self::assertSame('lezen', $model->getValue());
    }

    /**
     * Stores 1 and 2 are in website 1, store 3 in website 2.
     *
     * @param array<string, string> $fieldset values of the other fields posted with this one
     * @param array<string, string> $config values the scope config returns for the saved scope and the default
     */
    private function model(
        string $field,
        string $value,
        array $fieldset = [],
        array $config = [],
        string $scope = 'stores',
        int $scopeId = 2
    ): PermalinkSegment {
        $storeConfig = $this->storeConfig;
        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(
            static function (string $path, string $scopeType = 'default', $code = null) use ($config, $storeConfig): ?string {
                if ($scopeType === 'store' && isset($storeConfig[(int) $code][$path])) {
                    return $storeConfig[(int) $code][$path];
                }

                return $config[$path] ?? null;
            }
        );

        $stores = [];
        foreach ([1 => 1, 2 => 1, 3 => 2] as $storeId => $websiteId) {
            $store = $this->createStub(StoreInterface::class);
            $store->method('getId')->willReturn($storeId);
            $store->method('getWebsiteId')->willReturn($websiteId);
            $store->method('getName')->willReturn('Store ' . $storeId);
            $stores[] = $store;
        }
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStores')->willReturn($stores);

        $storedRows = $this->storedRows;
        $overrides = $this->createStub(PermalinkOverrides::class);
        $overrides->method('isSet')->willReturnCallback(
            static fn (string $path, string $scope, int $id): bool => \in_array("$scope|$id|$path", $storedRows, true)
        );

        $served = $this->served;
        $usage = $this->createStub(SegmentUsage::class);
        $usage->method('storesServing')->willReturnCallback(
            static fn (string $segment, array $types, array $storeIds): array => array_values(array_unique(array_map(
                static fn (array $row): int => $row[2],
                array_filter(
                    $served,
                    static fn (array $row): bool => $row[0] === $segment
                        && \in_array($row[1], $types, true)
                        && \in_array($row[2], $storeIds, true)
                )
            )))
        );

        $held = $this->held;
        $holding = static fn (string $field): \Closure => static fn (string $value, array $storeIds): array => array_values(
            array_unique(array_map(
                static fn (array $row): int => $row[2],
                array_filter(
                    $held,
                    static fn (array $row): bool => $row[0] === $field
                        && $row[1] === $value
                        && \in_array($row[2], $storeIds, true)
                )
            ))
        );
        $usage->method('storesHoldingRoute')->willReturnCallback($holding('route'));
        $usage->method('storesHoldingSearchPath')->willReturnCallback($holding('search'));
        $usage->method('storesHoldingArchivePath')->willReturnCallback($holding('archive'));

        $areaList = $this->createStub(AreaList::class);
        $areaList->method('getCodeByFrontName')->willReturnCallback(
            static fn (string $frontName): string => match ($frontName) {
                'rest' => 'webapi_rest',
                'soap' => 'webapi_soap',
                'graphql' => 'graphql',
                default => 'frontend',
            }
        );
        $adminFrontName = $this->createStub(AdminFrontNameResolver::class);
        $adminFrontName->method('getFrontName')->willReturn('beheer');

        $routeConfig = $this->createStub(RouteConfig::class);
        $routeConfig->method('getRouteByFrontName')->willReturnCallback(
            static fn (string $frontName): string|false => match ($frontName) {
                'blog' => 'blog',
                'checkout' => 'checkout',
                default => false,
            }
        );

        $context = $this->createStub(Context::class);
        $context->method('getEventDispatcher')->willReturn($this->createStub(EventManagerInterface::class));

        $model = new PermalinkSegment(
            $context,
            $this->createStub(Registry::class),
            $scopeConfig,
            $this->createStub(TypeListInterface::class),
            $routeConfig,
            $storeManager,
            $overrides,
            $usage,
            $areaList,
            $adminFrontName,
        );
        $model->setField($field);
        $model->setValue($value);
        $model->setScope($scope);
        $model->setScopeId($scopeId);
        $model->setScopeCode((string) $scopeId);
        $model->setData('fieldset_data', [$field => $value] + $fieldset);

        return $model;
    }
}
