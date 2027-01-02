<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Model\Post;

use Magento\Framework\Exception\InputException;
use Magento\TestFramework\Helper\Bootstrap;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\CategoryInterfaceFactory;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\Data\TagInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Api\TagRepositoryInterface;
use MageOS\Blog\Model\ResourceModel\Post\CollectionFactory;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
final class LinkValidatorTest extends TestCase
{
    #[TestWith(['author_id'])]
    #[TestWith(['store_ids'])]
    #[TestWith(['category_ids'])]
    #[TestWith(['tag_ids'])]
    #[TestWith(['related_post_ids'])]
    #[TestWith(['related_product_ids'])]
    #[TestWith(['translation_ids'])]
    public function test_a_post_with_an_unknown_link_is_not_saved(string $field): void
    {
        $post = Bootstrap::getObjectManager()->create(PostInterfaceFactory::class)->create()
            ->setTitle('Unknown link')
            ->setUrlKey('unknown-link')
            ->setStoreIds([1]);
        $post->setData($field, $field === 'author_id' ? 999999 : [999999]);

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

    #[TestWith(['parent_id', 999999])]
    #[TestWith(['store_ids', [999999]])]
    public function test_a_category_with_an_unknown_link_is_not_saved(string $field, int|array $value): void
    {
        $category = Bootstrap::getObjectManager()->create(CategoryInterfaceFactory::class)->create()
            ->setTitle('Unknown link')
            ->setUrlKey('unknown-link');
        $category->setData($field, $value);

        $this->expectException(InputException::class);
        $this->expectExceptionMessage('Unknown ID in "' . $field . '": 999999');

        Bootstrap::getObjectManager()->get(CategoryRepositoryInterface::class)->save($category);
    }

    public function test_a_tag_with_an_unknown_store_view_is_not_saved(): void
    {
        $tag = Bootstrap::getObjectManager()->create(TagInterfaceFactory::class)->create()
            ->setTitle('Unknown link')
            ->setUrlKey('unknown-link')
            ->setStoreIds([999999]);

        $this->expectException(InputException::class);
        $this->expectExceptionMessage('Unknown ID in "store_ids": 999999');

        Bootstrap::getObjectManager()->get(TagRepositoryInterface::class)->save($tag);
    }
}
