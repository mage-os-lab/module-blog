<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Block\Product;

use Magento\Framework\View\Element\Template\Context;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Block\Product\RelatedPosts;
use MageOS\Blog\ViewModel\Product\RelatedPosts as RelatedPostsViewModel;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Cache identities are the difference between a product page that updates when
 * a linked post changes and one that serves stale content until something else
 * flushes it, so the mapping is worth pinning down.
 */
final class RelatedPostsTest extends TestCase
{
    #[Test]
    public function a_product_page_carries_its_own_tag_and_those_of_its_posts(): void
    {
        $viewModel = $this->createStub(RelatedPostsViewModel::class);
        $viewModel->method('getProductId')->willReturn(45);
        $viewModel->method('getPosts')->willReturn([$this->post(7, 3), $this->post(8, null)]);

        $block = $this->block($viewModel);

        self::assertSame(
            ['mageos_blog_product_45', 'mageos_blog_post_7', 'mageos_blog_author_3', 'mageos_blog_post_8'],
            $block->getIdentities()
        );
    }

    #[Test]
    public function a_product_without_posts_still_carries_its_own_tag(): void
    {
        $viewModel = $this->createStub(RelatedPostsViewModel::class);
        $viewModel->method('getProductId')->willReturn(45);
        $viewModel->method('getPosts')->willReturn([]);

        // The first post linked to the product has to clear this page.
        self::assertSame(['mageos_blog_product_45'], $this->block($viewModel)->getIdentities());
    }

    #[Test]
    public function has_no_identities_when_the_feature_is_off(): void
    {
        $viewModel = $this->createStub(RelatedPostsViewModel::class);
        $viewModel->method('getProductId')->willReturn(null);

        self::assertSame([], $this->block($viewModel)->getIdentities());
    }

    #[Test]
    public function has_no_identities_without_a_view_model(): void
    {
        self::assertSame([], $this->block(null)->getIdentities());
    }

    #[Test]
    public function ignores_a_foreign_view_model(): void
    {
        // Layout XML could be overridden to inject anything; the block must not
        // fatal on a view model that is not ours.
        self::assertSame([], $this->block(new \stdClass())->getIdentities());
    }

    private function post(int $id, ?int $authorId): PostInterface
    {
        $post = $this->createStub(PostInterface::class);
        $post->method('getPostId')->willReturn($id);
        $post->method('getAuthorId')->willReturn($authorId);

        return $post;
    }

    private function block(mixed $viewModel): RelatedPosts
    {
        $context = $this->createStub(Context::class);
        $block = new RelatedPosts($context, []);
        $block->setData('view_model', $viewModel);

        return $block;
    }
}
