<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Resolver;

use Magento\Authorization\Model\UserContextInterface;
use Magento\GraphQl\Model\Query\ContextParametersInterface;
use Magento\GraphQl\Model\Query\UserContextParametersProcessorInterface;

/**
 * Without CustomerGraphQl the GraphQL context has no user type. Keep the fallback local to Blog.
 */
class AdminContextProcessor implements UserContextParametersProcessorInterface
{
    private ?UserContextInterface $userContext = null;

    public function setUserContext(UserContextInterface $userContext): void
    {
        $this->userContext = $userContext;
    }

    public function execute(ContextParametersInterface $contextParameters): ContextParametersInterface
    {
        $user = $this->userContext;
        $this->userContext = null;

        if ($contextParameters->getUserType() === null
            && $user?->getUserType() === UserContextInterface::USER_TYPE_ADMIN
            && (int) $user->getUserId() > 0
        ) {
            $contextParameters->addExtensionAttribute('is_blog_admin', true);
        }

        return $contextParameters;
    }
}
