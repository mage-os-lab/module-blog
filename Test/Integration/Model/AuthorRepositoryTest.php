<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Model;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\TestFramework\Helper\Bootstrap;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Api\Data\AuthorInterface;
use MageOS\Blog\Api\Data\AuthorInterfaceFactory;
use MageOS\Blog\Api\Management\AuthorManagementInterface;
use PHPUnit\Framework\TestCase;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
final class AuthorRepositoryTest extends TestCase
{
    public function test_save_and_load_roundtrip(): void
    {
        $author = $this->authorFactory()->create();
        $author->setName('Jane Doe')
            ->setSlug('jane-doe')
            ->setBio('Writer and editor')
            ->setAvatar('mageos_blog/avatar/jane.jpg')
            ->setEmail('jane@example.com')
            ->setTwitter('https://x.com/janedoe')
            ->setLinkedin('https://www.linkedin.com/in/jane-doe')
            ->setWebsite('https://janedoe.example.com')
            ->setIsActive(true);

        $saved = $this->repository()->save($author);
        self::assertNotNull($saved->getAuthorId());

        $loaded = $this->repository()->getById((int) $saved->getAuthorId());
        self::assertSame('Jane Doe', $loaded->getName());
        self::assertSame('jane-doe', $loaded->getSlug());
        self::assertSame('Writer and editor', $loaded->getBio());
        self::assertSame('mageos_blog/avatar/jane.jpg', $loaded->getAvatar());
        self::assertSame('jane@example.com', $loaded->getEmail());
        self::assertSame('https://x.com/janedoe', $loaded->getTwitter());
        self::assertSame('https://www.linkedin.com/in/jane-doe', $loaded->getLinkedin());
        self::assertSame('https://janedoe.example.com', $loaded->getWebsite());
        self::assertTrue($loaded->getIsActive());
    }

    public function test_get_by_slug_returns_author(): void
    {
        $author = $this->authorFactory()->create();
        $author->setName('John Smith')->setSlug('john-smith');
        $this->repository()->save($author);

        $found = $this->repository()->getBySlug('john-smith');
        self::assertSame('John Smith', $found->getName());
    }

    public function test_get_by_slug_throws_on_missing(): void
    {
        $this->expectException(NoSuchEntityException::class);
        $this->repository()->getBySlug('definitely-not-a-slug');
    }

    public function test_delete_removes_row(): void
    {
        $author = $this->authorFactory()->create();
        $author->setName('Gone')->setSlug('gone-author');
        $saved = $this->repository()->save($author);
        $authorId = (int) $saved->getAuthorId();

        self::assertTrue($this->repository()->deleteById($authorId));

        $connection = $this->resource()->getConnection();
        $count = $connection->fetchOne(
            $connection->select()
                ->from($this->resource()->getTableName('mageos_blog_author'), ['COUNT(*)'])
                ->where('author_id = ?', $authorId)
        );
        self::assertSame(0, (int) $count);
    }

    public function test_get_list_filters_by_slug(): void
    {
        foreach (['alpha', 'beta', 'gamma'] as $slug) {
            $author = $this->authorFactory()->create();
            $author->setName(ucfirst($slug))->setSlug('author-list-' . $slug);
            $this->repository()->save($author);
        }

        $criteria = $this->searchCriteriaBuilder()
            ->addFilter(AuthorInterface::SLUG, 'author-list-%', 'like')
            ->create();

        $results = $this->repository()->getList($criteria);
        self::assertGreaterThanOrEqual(3, $results->getTotalCount());
    }

    /**
     * REST and GraphQL save through this service.
     */
    public function test_the_services_refuse_a_link_that_is_not_a_full_address(): void
    {
        $management = Bootstrap::getObjectManager()->get(AuthorManagementInterface::class);
        $author = $management->create($this->authorFactory()->create()->setName('Jane')->setSlug('jane'));
        $change = $this->authorFactory()->create()->setTwitter('@jane');

        $this->expectException(InputException::class);
        $this->expectExceptionMessage('"Twitter" must be a full address');
        $management->update((int) $author->getAuthorId(), $change);
    }

    public function test_a_link_saved_before_the_check_stays_until_it_is_changed(): void
    {
        $author = $this->repository()->save($this->authorFactory()->create()->setName('Jane')->setSlug('jane'));
        $authorId = (int) $author->getAuthorId();
        $this->resource()->getConnection()->update(
            $this->resource()->getTableName('mageos_blog_author'),
            ['twitter' => '@jane'],
            ['author_id = ?' => $authorId]
        );

        $author = $this->repository()->save($this->repository()->getById($authorId)->setName('Jane Doe'));

        self::assertSame('Jane Doe', $author->getName());
        self::assertSame('@jane', $author->getTwitter());
        $this->expectException(InputException::class);
        $this->repository()->save($author->setTwitter('@janedoe'));
    }

    public function test_get_by_id_throws_on_missing(): void
    {
        $this->expectException(NoSuchEntityException::class);
        $this->repository()->getById(9999999);
    }

    private function repository(): AuthorRepositoryInterface
    {
        return Bootstrap::getObjectManager()->get(AuthorRepositoryInterface::class);
    }

    private function authorFactory(): AuthorInterfaceFactory
    {
        return Bootstrap::getObjectManager()->get(AuthorInterfaceFactory::class);
    }

    private function searchCriteriaBuilder(): SearchCriteriaBuilder
    {
        return Bootstrap::getObjectManager()->get(SearchCriteriaBuilder::class);
    }

    private function resource(): ResourceConnection
    {
        return Bootstrap::getObjectManager()->get(ResourceConnection::class);
    }
}
