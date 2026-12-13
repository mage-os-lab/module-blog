<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Resolver;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\Resolver\ContextInterface;
use Magento\Framework\GraphQl\Query\Uid;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\AuthorInterface;
use MageOS\Blog\Api\Data\CategoryInterface;
use MageOS\Blog\Api\Data\TagInterface;
use MageOS\Blog\Api\TagRepositoryInterface;
use MageOS\Blog\Model\Resolver\Post\NestedEntityLoader;
use MageOS\Blog\Model\Resolver\ReadPolicy;
use MageOS\Blog\Model\Resolver\RelationFilterGuard;
use MageOS\Blog\Model\Resolver\StoreCodes;
use MageOS\Blog\Model\Resolver\UidCodec;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class RelationFilterGuardTest extends TestCase
{
    private const NO_MATCH = -1;

    private ContextInterface $context;
    private ReadPolicy $policy;
    private CategoryRepositoryInterface $categories;
    private TagRepositoryInterface $tags;
    private AuthorRepositoryInterface $authors;

    protected function setUp(): void
    {
        $this->context = $this->createStub(ContextInterface::class);
        $this->policy = $this->createStub(ReadPolicy::class);
        $this->categories = $this->createStub(CategoryRepositoryInterface::class);
        $this->tags = $this->createStub(TagRepositoryInterface::class);
        $this->authors = $this->createStub(AuthorRepositoryInterface::class);
    }

    #[Test]
    public function primary_ids_only_match_the_requested_entity_type(): void
    {
        $filter = ['id' => ['eq' => base64_encode('blogpost/7'), 'in' => [
            base64_encode('blogcategory/7'), '7', 'Nw==', base64_encode('blogpost/9'),
        ]]];

        self::assertSame(
            ['id' => ['in' => [9, 7]]],
            $this->guard()->restrict($this->context, $filter, UidCodec::POST),
        );
    }

    #[Test]
    public function repeated_nested_filters_share_the_load_and_recheck_visibility(): void
    {
        $category = $this->createStub(CategoryInterface::class);
        $this->categories = $this->createMock(CategoryRepositoryInterface::class);
        $this->categories->expects(self::once())->method('getById')->with(3)->willReturn($category);
        $this->policy = $this->createMock(ReadPolicy::class);
        $this->policy->expects(self::exactly(2))->method('canReadCategory')->willReturn(true, false);
        $guard = $this->guard();
        $id = base64_encode('blogcategory/3');
        $filter = ['category' => ['eq' => $id, 'in' => [$id, $id]]];

        self::assertSame([3], $guard->restrict($this->context, $filter, UidCodec::POST)['category']['in']);
        self::assertSame([-1], $guard->restrict($this->context, $filter, UidCodec::POST)['category']['in']);
    }

    #[Test]
    public function only_readable_relations_match(): void
    {
        $visible = $this->createStub(TagInterface::class);
        $hidden = $this->createStub(TagInterface::class);
        $this->tags->method('getById')->willReturnCallback(static fn (int $id) => match ($id) {
            1 => $visible,
            2 => $hidden,
            default => throw new NoSuchEntityException(__('missing')),
        });
        $this->policy->method('canReadTag')->willReturnCallback(fn ($c, $tag) => $tag === $visible);
        $this->authors->method('getById')->willReturn($this->createStub(AuthorInterface::class));
        $this->policy->method('canReadAuthor')->willReturn(false);
        $filter = [
            'tag' => ['in' => array_map('base64_encode', ['blogtag/1', 'blogtag/2', 'blogtag/3'])],
            'author' => ['eq' => base64_encode('blogauthor/5')],
            'category' => ['in' => []],
            'title' => ['match' => 'tea'],
        ];

        $result = $this->guard()->restrict($this->context, $filter, UidCodec::POST);

        self::assertSame([1], $result['tag']['in']);
        self::assertSame([self::NO_MATCH], $result['author']['in']);
        self::assertSame([self::NO_MATCH], $result['category']['in']);
        self::assertSame(['match' => 'tea'], $result['title']);
    }

    #[Test]
    public function invalid_ids_and_the_root_marker_do_not_trigger_entity_loads(): void
    {
        $this->categories = $this->createMock(CategoryRepositoryInterface::class);
        $this->categories->expects(self::never())->method('getById');
        $guard = $this->guard();
        $filter = ['parent' => ['in' => ['0', '3', 'Mw==', base64_encode('blogtag/3')]]];

        self::assertSame([-1], $guard->restrict($this->context, $filter, UidCodec::CATEGORY)['parent']['in']);
        $filter['parent']['include_root'] = true;
        self::assertSame([0], $guard->restrict($this->context, $filter, UidCodec::CATEGORY)['parent']['in']);
    }

    #[Test]
    public function store_filters_do_not_reveal_assignments_outside_the_callers_scope(): void
    {
        $codes = $this->createStub(StoreCodes::class);
        $codes->method('id')->willReturnMap([['de', 2], ['en', 1], ['bad', null]]);
        $guard = $this->guard($codes);
        $filter = ['store' => ['in' => ['de', 'bad']]];
        self::assertSame(
            ['id' => ['eq' => self::NO_MATCH]],
            $guard->restrict($this->context, $filter, UidCodec::POST, 1)
        );
        self::assertSame([2], $guard->restrict($this->context, $filter, UidCodec::POST)['store']['in']);
        $filter['store']['eq'] = 'en';
        self::assertSame([1], $guard->restrict($this->context, $filter, UidCodec::POST, 1)['store']['in']);
    }

    #[Test]
    public function an_oversized_in_list_is_rejected_before_any_load(): void
    {
        $this->tags = $this->createMock(TagRepositoryInterface::class);
        $this->tags->expects(self::never())->method('getById');
        $filter = ['tag' => ['in' => array_fill(0, RelationFilterGuard::MAX_IN_IDS + 1, base64_encode('blogtag/1'))]];

        $this->expectException(GraphQlInputException::class);
        $this->guard()->restrict($this->context, $filter, UidCodec::POST);
    }

    #[Test]
    public function a_list_at_the_cap_is_accepted(): void
    {
        $ids = array_map(fn (int $id): string => base64_encode('blogpost/' . $id), range(1, RelationFilterGuard::MAX_IN_IDS));

        $result = $this->guard()->restrict($this->context, ['id' => ['in' => $ids]], UidCodec::POST);

        self::assertCount(RelationFilterGuard::MAX_IN_IDS, $result['id']['in']);
    }

    private function guard(?StoreCodes $stores = null): RelationFilterGuard
    {
        return new RelationFilterGuard(
            $this->policy,
            new NestedEntityLoader($this->categories, $this->tags, $this->authors),
            new UidCodec(new Uid()),
            $stores ?? $this->createStub(StoreCodes::class),
        );
    }
}
