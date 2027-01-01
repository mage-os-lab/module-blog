<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Post;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Exception\InputException;
use MageOS\Blog\Api\Data\CategoryInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\TagInterface;
use MageOS\Blog\Model\Post\LinkValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class LinkValidatorTest extends TestCase
{
    #[Test]
    public function existing_ids_are_accepted(): void
    {
        $this->expectNotToPerformAssertions();

        $this->validator(['7', '8'])->validate($this->post([8, 7]));
    }

    #[Test]
    public function the_error_names_the_field_and_the_unknown_ids(): void
    {
        $this->expectException(InputException::class);
        $this->expectExceptionMessage('Unknown ID in "tag_ids": 8, 9');

        $this->validator(['7'])->validate($this->post([7, 8, 9]));
    }

    #[Test]
    public function an_unknown_author_is_refused(): void
    {
        $post = $this->createMock(PostInterface::class);
        $post->method('getAuthorId')->willReturn(5);

        $this->expectException(InputException::class);
        $this->expectExceptionMessage('Unknown ID in "author_id": 5');

        $this->validator([])->validate($post);
    }

    #[Test]
    public function an_unknown_parent_category_is_refused(): void
    {
        $category = $this->createMock(CategoryInterface::class);
        $category->method('getParentId')->willReturn(5);

        $this->expectException(InputException::class);
        $this->expectExceptionMessage('Unknown ID in "parent_id": 5');

        $this->validator([])->validateCategory($category);
    }

    #[Test]
    public function unknown_store_views_of_a_category_are_refused(): void
    {
        $category = $this->createMock(CategoryInterface::class);
        $category->method('getStoreIds')->willReturn([0, 9]);

        $this->expectException(InputException::class);
        $this->expectExceptionMessage('Unknown ID in "store_ids": 9');

        $this->validator(['0'])->validateCategory($category);
    }

    #[Test]
    public function unknown_store_views_of_a_tag_are_refused(): void
    {
        $tag = $this->createMock(TagInterface::class);
        $tag->method('getStoreIds')->willReturn([0, 9]);

        $this->expectException(InputException::class);
        $this->expectExceptionMessage('Unknown ID in "store_ids": 9');

        $this->validator(['0'])->validateTag($tag);
    }

    #[Test]
    public function a_post_without_links_needs_no_query(): void
    {
        $resource = $this->createMock(ResourceConnection::class);
        $resource->expects(self::never())->method('getConnection');

        (new LinkValidator($resource))->validate($this->post([]));
    }

    /**
     * @param string[] $found
     */
    private function validator(array $found): LinkValidator
    {
        $select = $this->createMock(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();
        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchCol')->willReturn($found);
        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);

        return new LinkValidator($resource);
    }

    /**
     * @param int[] $tagIds
     */
    private function post(array $tagIds): PostInterface
    {
        $post = $this->createMock(PostInterface::class);
        $post->method('getTagIds')->willReturn($tagIds);

        return $post;
    }
}
