<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Management;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use MageOS\Blog\Model\Author;
use MageOS\Blog\Model\Management\EntityWriter;
use MageOS\Blog\Model\Post;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class EntityWriterTest extends TestCase
{
    #[Test]
    public function updates_apply_only_explicit_writable_fields(): void
    {
        $post = $this->post()->setPostId(5)->setTitle('Old')->setTagIds([3])->setAuthorId(7);
        $input = $this->post()->setPostId(5)->setTitle('New')->setAuthorId(null)->setViewsCount(8);

        $this->writer()->apply($post, $input, ['title', 'tag_ids', 'author_id']);

        self::assertSame('New', $post->getTitle());
        self::assertSame([3], $post->getTagIds());
        self::assertNull($post->getAuthorId());
        self::assertFalse($post->hasData('views_count'));
    }

    #[Test]
    public function an_author_requires_a_name(): void
    {
        $author = (new \ReflectionClass(Author::class))->newInstanceWithoutConstructor();
        $input = clone $author;
        $this->writer()->apply($author, $input->setName('Ada'), ['name']);
        self::assertSame('Ada', $author->getName());

        $this->expectException(InputException::class);
        $this->writer()->apply($author, $input->setName(' '), ['name']);
    }

    public static function invalidPosts(): iterable
    {
        yield 'id on create' => [null, ['post_id' => 3]];
        yield 'wrong id on update' => [5, ['post_id' => 3]];
        yield 'blank title' => [5, ['title' => ' ']];
        yield 'invalid status' => [5, ['status' => 4]];
    }

    #[Test]
    #[DataProvider('invalidPosts')]
    public function invalid_post_changes_are_rejected(?int $targetId, array $data): void
    {
        $post = $this->post()->setId($targetId)->setTitle('Example');
        $this->expectException(InputException::class);
        $this->writer()->apply($post, $this->post()->setData($data), ['title', 'status']);
    }

    #[Test]
    public function a_successful_write_commits_and_returns_the_saved_entity(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects(self::once())->method('beginTransaction');
        $connection->expects(self::once())->method('commit');
        $connection->expects(self::never())->method('rollBack');
        $post = $this->post();

        self::assertSame($post, $this->writer($connection)->save(static fn () => $post));
    }

    public static function failures(): iterable
    {
        yield 'repository' => [new CouldNotSaveException(__('SQLSTATE')), true];
        yield 'link table' => [new \PDOException('SQLSTATE'), true];
        yield 'validation' => [new LocalizedException(__('Invalid URL key')), false];
        yield 'unexpected error' => [new \Error('Unexpected'), false];
    }

    #[Test]
    #[DataProvider('failures')]
    public function a_failure_rolls_back_and_masks_database_errors(\Throwable $error, bool $mask): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects(self::once())->method('beginTransaction');
        $connection->expects(self::once())->method('rollBack');
        $connection->expects(self::never())->method('commit');

        try {
            $this->writer($connection)->save(static fn () => throw $error);
        } catch (\Throwable $e) {
            if ($mask) {
                self::assertInstanceOf(InputException::class, $e);
                self::assertSame($error, $e->getPrevious());
                self::assertStringNotContainsString('SQLSTATE', $e->getMessage());
            } else {
                self::assertSame($error, $e);
            }

            return;
        }

        self::fail('The failed write must throw.');
    }

    private function writer(?AdapterInterface $connection = null): EntityWriter
    {
        $resource = $this->createStub(ResourceConnection::class);
        if ($connection !== null) {
            $resource->method('getConnection')->willReturn($connection);
        }

        return new EntityWriter($resource);
    }

    private function post(): Post
    {
        $post = (new \ReflectionClass(Post::class))->newInstanceWithoutConstructor();
        $post->setIdFieldName(Post::POST_ID);

        return $post;
    }
}
