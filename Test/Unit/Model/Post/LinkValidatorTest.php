<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Post;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Exception\InputException;
use MageOS\Blog\Api\Data\PostInterface;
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
