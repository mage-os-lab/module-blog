<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Controller;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\TestCase\AbstractController;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Api\Data\AuthorInterfaceFactory;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\Data\TagInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Api\TagRepositoryInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Test\Integration\SecondStoreTrait;

/**
 * A post must not link to the page of a tag or author that answers 404.
 *
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 * @magentoDataFixture Magento/Store/_files/store.php
 */
class PostLinksTest extends AbstractController
{
    use SecondStoreTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $this->_objectManager->get(MutableScopeConfigInterface::class)
            ->setValue(Config::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE);
    }

    public function test_only_tags_with_a_page_on_this_store_view_are_shown(): void
    {
        $body = $this->openPost([
            $this->saveTag('everywhere', [0]),
            $this->saveTag('here', [1]),
            $this->saveTag('elsewhere', [$this->secondStoreId()]),
            $this->saveTag('switched-off', [0], false),
        ]);

        self::assertSame(1, preg_match('#<ul class="mageos-blog-tags">.*?</ul>#s', $body, $list));
        preg_match_all('#/blog/tag/([a-z-]+)#', $list[0], $shown);
        self::assertSame(['everywhere', 'here'], $shown[1]);
    }

    public function test_an_active_author_is_linked(): void
    {
        $body = $this->openPost([], $this->saveAuthor(true));

        self::assertStringContainsString('/blog/author/jane', $body);
        self::assertStringContainsString('Jane Writer', $body);
    }

    public function test_an_inactive_author_is_named_without_a_link(): void
    {
        $body = $this->openPost([], $this->saveAuthor(false));

        self::assertStringNotContainsString('/blog/author/jane', $body);
        self::assertStringContainsString('Jane Writer', $body);
    }

    /**
     * Uploaded images are stored with a slash in front, such as /a/b/ab.jpg.
     */
    public function test_the_address_of_the_sharing_image_has_no_double_slash(): void
    {
        $body = $this->openPost([], null, '/a/b/ab.jpg');

        self::assertMatchesRegularExpression('#property="og:image"\s+content="[^"]*mageos_blog/a/b/ab\.jpg#', html_entity_decode($body));
    }

    /**
     * @param int[] $tagIds
     */
    private function openPost(array $tagIds, ?int $authorId = null, ?string $ogImage = null): string
    {
        $post = $this->_objectManager->get(PostInterfaceFactory::class)->create();
        $post->setTitle('Linked')
            ->setUrlKey('linked')
            ->setStatus(BlogPostStatus::Published->value)
            ->setStoreIds([0])
            ->setTagIds($tagIds)
            ->setAuthorId($authorId)
            ->setOgImage($ogImage);
        $this->_objectManager->get(PostRepositoryInterface::class)->save($post);
        $this->dispatch('/blog/linked');
        self::assertSame(200, $this->getResponse()->getHttpResponseCode());

        return (string) $this->getResponse()->getBody();
    }

    /**
     * @param int[] $storeIds
     */
    private function saveTag(string $title, array $storeIds, bool $active = true): int
    {
        $tag = $this->_objectManager->get(TagInterfaceFactory::class)->create();
        $tag->setTitle($title)->setUrlKey($title)->setIsActive($active)->setStoreIds($storeIds);

        return (int) $this->_objectManager->get(TagRepositoryInterface::class)->save($tag)->getTagId();
    }

    private function saveAuthor(bool $active): int
    {
        $author = $this->_objectManager->get(AuthorInterfaceFactory::class)->create();
        $author->setName('Jane Writer')->setSlug('jane')->setIsActive($active);

        return (int) $this->_objectManager->get(AuthorRepositoryInterface::class)->save($author)->getAuthorId();
    }
}
