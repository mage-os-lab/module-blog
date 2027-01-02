<?php

declare(strict_types=1);

namespace MageOS\Blog\Ui\Component\Form\RelatedPosts;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Data\OptionSourceInterface;
use MageOS\Blog\Model\BlogPostStatus;

/**
 * Options for the post-edit form's `related_post_ids` picker. Excludes the
 * currently-edited post so a post can't relate to itself.
 *
 * Reads id and title only, so the whole list fits without a cap. Values are strings
 * because the form data holds strings and ui-select compares strictly.
 */
class Options implements OptionSourceInterface
{
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly RequestInterface $request,
    ) {
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $connection = $this->resource->getConnection();
        $titles = $connection->fetchPairs(
            $connection->select()
                ->from($this->resource->getTableName('mageos_blog_post'), ['post_id', 'title'])
                ->where('status = ?', BlogPostStatus::Published->value)
                ->where('post_id <> ?', (int) $this->request->getParam('post_id'))
                ->order('post_id DESC')
        );

        $options = [];
        foreach ($titles as $postId => $title) {
            $options[] = ['value' => (string) $postId, 'label' => (string) $title];
        }

        return $options;
    }
}
