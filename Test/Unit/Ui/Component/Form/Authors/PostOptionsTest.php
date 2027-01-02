<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Ui\Component\Form\Authors;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Api\Data\AuthorInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Ui\Component\Form\Authors\Options;
use MageOS\Blog\Ui\Component\Form\Authors\PostOptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PostOptionsTest extends TestCase
{
    private const ACTIVE = [['value' => 1, 'label' => 'Ann']];

    /**
     * @param array<int, array<string, mixed>> $added
     */
    #[DataProvider('posts')]
    public function test_only_the_inactive_author_of_the_post_is_added(?int $authorId, array $added): void
    {
        $post = $this->createStub(PostInterface::class);
        $post->method('getAuthorId')->willReturn($authorId);
        $posts = $this->createStub(PostRepositoryInterface::class);
        $posts->method('getById')->willReturn($post);

        self::assertEquals([...self::ACTIVE, ...$added], $this->options('7', $posts)->toOptionArray());
    }

    /**
     * @return array<string, array{?int, array<int, array<string, mixed>>}>
     */
    public static function posts(): array
    {
        return [
            'no author' => [null, []],
            'an active author' => [1, []],
            'an inactive author' => [2, [['value' => 2, 'label' => 'Bob (inactive)']]],
        ];
    }

    public function test_a_new_post_offers_the_active_authors(): void
    {
        $posts = $this->createMock(PostRepositoryInterface::class);
        $posts->expects(self::never())->method('getById');

        self::assertSame(self::ACTIVE, $this->options(null, $posts)->toOptionArray());
    }

    public function test_an_unknown_post_offers_the_active_authors(): void
    {
        $posts = $this->createStub(PostRepositoryInterface::class);
        $posts->method('getById')->willThrowException(new NoSuchEntityException());

        self::assertSame(self::ACTIVE, $this->options('7', $posts)->toOptionArray());
    }

    private function options(?string $postId, PostRepositoryInterface $posts): PostOptions
    {
        $active = $this->createStub(Options::class);
        $active->method('toOptionArray')->willReturn(self::ACTIVE);
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturn($postId);
        $author = $this->createStub(AuthorInterface::class);
        $author->method('getName')->willReturn('Bob');
        $authors = $this->createStub(AuthorRepositoryInterface::class);
        $authors->method('getById')->willReturn($author);

        return new PostOptions($active, $request, $posts, $authors);
    }
}
