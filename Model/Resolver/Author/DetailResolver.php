<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Resolver\Author;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Model\Resolver\Mapper\AuthorMapper;
use MageOS\Blog\Model\Resolver\ReadPolicy;
use MageOS\Blog\Model\Resolver\UidCodec;

class DetailResolver implements ResolverInterface
{
    public function __construct(
        private readonly AuthorRepositoryInterface $authorRepository,
        private readonly AuthorMapper $authorMapper,
        private readonly ReadPolicy $readPolicy,
        private readonly UidCodec $uidCodec,
    ) {
    }

    /**
     * @param array<string, mixed>|null $value
     * @param array<string, mixed>|null $args
     * @return array<string, mixed>
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null,
    ): array {
        $hasId = isset($args['id']) && $args['id'] !== '';
        $hasLookup = isset($args['slug']) && $args['slug'] !== '';
        if ($hasId === $hasLookup) {
            throw new GraphQlInputException(__('Exactly one of "id" or "slug" must be specified.'));
        }

        try {
            if ($hasId) {
                $id = $this->uidCodec->decode(UidCodec::AUTHOR, (string) $args['id']);
                $author = $id === null ? null : $this->authorRepository->getById($id);
            } else {
                $author = $this->authorRepository->getBySlug((string) $args['slug']);
            }
        } catch (NoSuchEntityException) {
            $author = null;
        }

        // Give malformed, missing and unreadable entities the same response.
        if ($author === null || !$this->readPolicy->canReadAuthor($context, $author)) {
            throw new GraphQlNoSuchEntityException(__('The requested blog author was not found.'));
        }

        return $this->authorMapper->toArray($author);
    }
}
