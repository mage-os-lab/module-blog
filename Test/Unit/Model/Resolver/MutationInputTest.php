<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Resolver;

use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\Uid;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Resolver\MutationInput;
use MageOS\Blog\Model\Resolver\StoreCodes;
use MageOS\Blog\Model\Resolver\UidCodec;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MutationInputTest extends TestCase
{
    #[Test]
    public function typed_references_and_store_codes_are_mapped_before_writing(): void
    {
        $input = $this->mapper()->map([
            'author' => base64_encode('blogauthor/5'),
            'categories' => [base64_encode('blogcategory/5')],
            'tags' => [base64_encode('blogtag/9')],
            'stores' => ['english', 'english'],
            'status' => 'SCHEDULED',
        ]);

        self::assertSame(5, $input['author_id']);
        self::assertSame([5], $input['category_ids']);
        self::assertSame([9], $input['tag_ids']);
        self::assertSame([3], $input['store_ids']);
        self::assertSame(BlogPostStatus::Scheduled->value, $input['status']);
        self::assertSame(['parent_id' => 5], $this->mapper()->map(['parent' => base64_encode('blogcategory/5')]));
    }

    #[Test]
    public function omitted_and_cleared_links_remain_distinct(): void
    {
        self::assertSame([], $this->mapper()->map(['categories' => null, 'stores' => null]));
        self::assertSame(['parent_id' => null], $this->mapper()->map(['parent' => null]));
        self::assertSame([], $this->mapper()->map(['is_featured' => null]));
        self::assertSame(
            ['author_id' => null, 'category_ids' => [], 'tag_ids' => [], 'store_ids' => []],
            $this->mapper()->map(['author' => null, 'categories' => [], 'tags' => [], 'stores' => []]),
        );
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidReferences(): iterable
    {
        yield 'raw id' => [['author' => '5']];
        yield 'old uid' => [['parent' => 'NQ==']];
        yield 'other entity' => [['categories' => [base64_encode('blogtag/1')]]];
        yield 'invalid list member' => [['tags' => [base64_encode('blogtag/1'), 'bad']]];
        yield 'store id' => [['stores' => ['3']]];
        yield 'unknown store' => [['stores' => ['english', 'unknown']]];
    }

    #[Test]
    #[DataProvider('invalidReferences')]
    public function invalid_references_reject_the_entire_input(array $input): void
    {
        $this->expectException(GraphQlInputException::class);
        $this->mapper()->map($input);
    }

    private function mapper(): MutationInput
    {
        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn(3);
        $manager = $this->createStub(StoreManagerInterface::class);
        $manager->method('getStores')->willReturn(['english' => $store]);

        return new MutationInput(new UidCodec(new Uid()), new StoreCodes($manager));
    }
}
