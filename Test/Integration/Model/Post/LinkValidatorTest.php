<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Model\Post;

use Magento\Framework\Exception\InputException;
use Magento\TestFramework\Helper\Bootstrap;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\ResourceModel\Post\CollectionFactory;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
final class LinkValidatorTest extends TestCase
{
    #[TestWith(['store_ids'])]
    #[TestWith(['category_ids'])]
    #[TestWith(['tag_ids'])]
    #[TestWith(['related_post_ids'])]
    #[TestWith(['related_product_ids'])]
    public function test_a_post_with_an_unknown_link_is_not_saved(string $field): void
    {
        $post = Bootstrap::getObjectManager()->create(PostInterfaceFactory::class)->create()
            ->setTitle('Unknown link')
            ->setUrlKey('unknown-link')
            ->setStoreIds([1]);
        $post->setData($field, [999999]);

        try {
            Bootstrap::getObjectManager()->get(PostRepositoryInterface::class)->save($post);
            self::fail('The post was saved.');
        } catch (InputException $e) {
            self::assertSame('Unknown ID in "' . $field . '": 999999', $e->getMessage());
        }

        $posts = Bootstrap::getObjectManager()->get(CollectionFactory::class)->create()
            ->addFieldToFilter('url_key', 'unknown-link');
        self::assertSame(0, $posts->getSize());
    }
}
