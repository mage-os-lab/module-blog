<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Resolver\Author;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use MageOS\Blog\Api\Management\AuthorManagementInterface;
use MageOS\Blog\Model\AuthorFactory;
use MageOS\Blog\Model\Resolver\AdminAuthorization;
use MageOS\Blog\Model\Resolver\Mapper\AuthorMapper;
use MageOS\Blog\Model\Resolver\MutationInput;
use MageOS\Blog\Model\Resolver\UidCodec;

class UpdateResolver implements ResolverInterface
{
    public function __construct(
        private readonly AuthorManagementInterface $management,
        private readonly AuthorMapper $authorMapper,
        private readonly AuthorFactory $factory,
        private readonly MutationInput $mutationInput,
        private readonly AdminAuthorization $adminAuthorization,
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
        $this->adminAuthorization->assertAuthorized($context, 'MageOS_Blog::author');

        $id = $this->uidCodec->requireId(UidCodec::AUTHOR, (string) ($args['id'] ?? ''));
        $input = $args['input'] ?? null;
        if (!\is_array($input)) {
            throw new GraphQlInputException(__('Missing "input" argument.'));
        }

        $entity = $this->factory->create(['data' => $this->mutationInput->map($input)]);
        try {
            $saved = $this->management->update($id, $entity);
        } catch (NoSuchEntityException $e) {
            throw new GraphQlNoSuchEntityException(__('The requested blog author was not found.'), $e);
        } catch (LocalizedException $e) {
            throw new GraphQlInputException(__($e->getMessage()), $e);
        }

        return $this->authorMapper->toArray($saved);
    }
}
