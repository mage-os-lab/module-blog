<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Resolver\Author;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use MageOS\Blog\Api\Management\AuthorManagementInterface;
use MageOS\Blog\Model\Resolver\AdminAuthorization;
use MageOS\Blog\Model\Resolver\UidCodec;

class DeleteResolver implements ResolverInterface
{
    public function __construct(
        private readonly AuthorManagementInterface $management,
        private readonly AdminAuthorization $adminAuthorization,
        private readonly UidCodec $uidCodec,
    ) {
    }

    /**
     * @param array<string, mixed>|null $value
     * @param array<string, mixed>|null $args
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null,
    ): bool {
        $this->adminAuthorization->assertAuthorized($context, 'MageOS_Blog::author');

        $id = $this->uidCodec->requireId(UidCodec::AUTHOR, (string) ($args['id'] ?? ''));

        try {
            return $this->management->deleteById($id);
        } catch (NoSuchEntityException $e) {
            throw new GraphQlNoSuchEntityException(__('The requested blog author was not found.'), $e);
        }
    }
}
