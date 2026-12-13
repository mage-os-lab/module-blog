<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Resolver;

use Magento\Authorization\Model\UserContextInterface;
use Magento\GraphQl\Model\Query\ContextParameters;
use MageOS\Blog\Model\Resolver\AdminContextProcessor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AdminContextProcessorTest extends TestCase
{
    #[Test]
    public function the_admin_flag_is_local_to_blog_and_to_one_context(): void
    {
        $processor = new AdminContextProcessor();
        $processor->setUserContext($this->user(UserContextInterface::USER_TYPE_ADMIN, 7));
        $parameters = $processor->execute(new ContextParameters());

        self::assertSame(['is_blog_admin' => true], $parameters->getExtensionAttributesData());
        self::assertNull($parameters->getUserType());
        self::assertNull($parameters->getUserId());
        self::assertSame([], $processor->execute(new ContextParameters())->getExtensionAttributesData());
    }

    public static function otherCallers(): iterable
    {
        yield 'anonymous' => [null, null];
        yield 'guest' => [UserContextInterface::USER_TYPE_GUEST, 0];
        yield 'customer' => [UserContextInterface::USER_TYPE_CUSTOMER, 7];
        yield 'integration' => [UserContextInterface::USER_TYPE_INTEGRATION, 7];
        yield 'missing admin ID' => [UserContextInterface::USER_TYPE_ADMIN, null];
        yield 'invalid admin ID' => [UserContextInterface::USER_TYPE_ADMIN, 0];
    }

    #[Test]
    #[DataProvider('otherCallers')]
    public function only_an_identified_admin_gets_the_flag(?int $type, ?int $id): void
    {
        $processor = new AdminContextProcessor();
        $processor->setUserContext($this->user($type, $id));
        self::assertSame([], $processor->execute(new ContextParameters())->getExtensionAttributesData());
    }

    #[Test]
    public function an_existing_user_context_takes_precedence(): void
    {
        $parameters = new ContextParameters();
        $parameters->setUserType(UserContextInterface::USER_TYPE_CUSTOMER);
        $parameters->setUserId(8);
        $processor = new AdminContextProcessor();
        $processor->setUserContext($this->user(UserContextInterface::USER_TYPE_ADMIN, 7));
        $processor->execute($parameters);

        self::assertSame([], $parameters->getExtensionAttributesData());
        self::assertSame(UserContextInterface::USER_TYPE_CUSTOMER, $parameters->getUserType());
        self::assertSame(8, $parameters->getUserId());
    }

    private function user(?int $type, ?int $id): UserContextInterface
    {
        $user = $this->createStub(UserContextInterface::class);
        $user->method('getUserType')->willReturn($type);
        $user->method('getUserId')->willReturn($id);

        return $user;
    }
}
