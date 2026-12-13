<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Resolver\Tag;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\TagRepositoryInterface;
use MageOS\Blog\Model\Resolver\Mapper\TagMapper;
use MageOS\Blog\Model\Resolver\ReadPolicy;
use MageOS\Blog\Model\Resolver\UidCodec;

class DetailResolver implements ResolverInterface
{
    public function __construct(
        private readonly TagRepositoryInterface $tagRepository,
        private readonly StoreManagerInterface $storeManager,
        private readonly TagMapper $tagMapper,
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
        $hasLookup = isset($args['url_key']) && $args['url_key'] !== '';
        if ($hasId === $hasLookup) {
            throw new GraphQlInputException(__('Exactly one of "id" or "url_key" must be specified.'));
        }

        try {
            if ($hasId) {
                $id = $this->uidCodec->decode(UidCodec::TAG, (string) $args['id']);
                $tag = $id === null ? null : $this->tagRepository->getById($id);
            } else {
                $tag = $this->tagRepository->getByUrlKey(
                    (string) $args['url_key'],
                    (int) $this->storeManager->getStore()->getId(),
                );
            }
        } catch (NoSuchEntityException) {
            $tag = null;
        }

        // Give malformed, missing and unreadable entities the same response.
        if ($tag === null || !$this->readPolicy->canReadTag($context, $tag)) {
            throw new GraphQlNoSuchEntityException(__('The requested blog tag was not found.'));
        }

        return $this->tagMapper->toArray($tag);
    }
}
