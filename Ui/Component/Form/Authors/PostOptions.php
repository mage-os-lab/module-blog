<?php

declare(strict_types=1);

namespace MageOS\Blog\Ui\Component\Form\Authors;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Api\PostRepositoryInterface;

/**
 * The active authors, plus the author the edited post has already. Without that one, saving a post of an
 * inactive author would remove the author.
 */
class PostOptions implements OptionSourceInterface
{
    public function __construct(
        private readonly Options $activeAuthors,
        private readonly RequestInterface $request,
        private readonly PostRepositoryInterface $postRepository,
        private readonly AuthorRepositoryInterface $authorRepository,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function toOptionArray(): array
    {
        $options = $this->activeAuthors->toOptionArray();
        $postId = (int) $this->request->getParam('post_id');
        if ($postId <= 0) {
            return $options;
        }

        try {
            $authorId = (int) $this->postRepository->getById($postId)->getAuthorId();
            if ($authorId <= 0 || \in_array($authorId, array_column($options, 'value'), true)) {
                return $options;
            }
            $author = $this->authorRepository->getById($authorId);
        } catch (NoSuchEntityException) {
            return $options;
        }

        $options[] = ['value' => $authorId, 'label' => (string) __('%1 (inactive)', $author->getName())];

        return $options;
    }
}
