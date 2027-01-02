<?php

declare(strict_types=1);

namespace MageOS\Blog\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Sql\Expression;
use MageOS\Blog\Api\PostManagementInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\Post\ReadingTime;

class PostManagement implements PostManagementInterface
{
    public function __construct(
        private readonly PostRepositoryInterface $repository,
        private readonly ResourceConnection $resource,
        private readonly ReadingTime $readingTime
    ) {
    }

    public function publish(int $postId): void
    {
        $post = $this->repository->getById($postId);
        $post->setStatus(BlogPostStatus::Published->value);
        $this->repository->save($post);
    }

    public function incrementViews(int $postId): void
    {
        $connection = $this->resource->getConnection();
        $connection->update(
            $this->resource->getTableName('mageos_blog_post'),
            [
                'views_count' => new Expression('views_count + 1'),
                // The column updates itself; a visit is not an edit of the post.
                'update_time' => new Expression('update_time'),
            ],
            ['post_id = ?' => $postId]
        );
    }

    public function computeReadingTime(string $content): int
    {
        return $this->readingTime->minutes($content);
    }
}
