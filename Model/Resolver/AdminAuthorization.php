<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Resolver;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Query\Resolver\ContextInterface;

class AdminAuthorization
{
    public function __construct(
        private readonly AuthorizationInterface $authorization,
    ) {
    }

    /**
     * Whether the caller holds an admin token whose role grants the ACL resource.
     */
    public function isAuthorized(ContextInterface $context, string $resource): bool
    {
        return $this->isAdmin($context) && $this->authorization->isAllowed($resource);
    }

    public function assertAuthorized(ContextInterface $context, string $resource): void
    {
        if (!$this->isAdmin($context)) {
            throw new GraphQlAuthorizationException(__('Admin authentication required.'));
        }

        if (!$this->authorization->isAllowed($resource)) {
            throw new GraphQlAuthorizationException(__('Not authorized to access %1.', $resource));
        }
    }

    private function isAdmin(ContextInterface $context): bool
    {
        $type = method_exists($context, 'getUserType') ? $context->getUserType() : null;
        if ($type !== null) {
            return $type === UserContextInterface::USER_TYPE_ADMIN;
        }

        if (!method_exists($context, 'getExtensionAttributes')) {
            return false;
        }

        $attributes = $context->getExtensionAttributes();
        if (!\is_object($attributes)) {
            return false;
        }

        return (method_exists($attributes, 'getIsBlogAdmin') && $attributes->getIsBlogAdmin() === true)
            || (method_exists($attributes, 'getIsAdmin') && (bool) $attributes->getIsAdmin());
    }
}
