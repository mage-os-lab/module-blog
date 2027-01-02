<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Post;

use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\StoreInterface;
use MageOS\Blog\Model\Post\PreviewLink;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PreviewLinkTest extends TestCase
{
    private const NOW = 1_800_000_000;

    #[Test]
    public function a_new_link_is_valid_for_its_whole_lifetime_only(): void
    {
        $params = $this->createLink(7, 2);

        self::assertSame(7, $params['id']);
        self::assertSame(self::NOW + PreviewLink::LIFETIME_SECONDS, $params['expires']);
        self::assertSame(['___store' => 'second'], $params['_query']);

        $lastSecond = $this->previewLink($params['expires']);
        self::assertTrue($lastSecond->isValid(7, 2, $params['expires'], $params['token']));

        $tooLate = $this->previewLink($params['expires'] + 1);
        self::assertFalse($tooLate->isValid(7, 2, $params['expires'], $params['token']));
    }

    #[Test]
    #[DataProvider('alteredLinks')]
    public function an_altered_link_is_refused(int $postId, int $storeId, int $addedSeconds, ?string $token): void
    {
        $params = $this->createLink(7, 2);

        self::assertFalse($this->previewLink(self::NOW)->isValid(
            $postId,
            $storeId,
            $params['expires'] + $addedSeconds,
            $token ?? $params['token']
        ));
    }

    /**
     * @return array<string, array{int, int, int, ?string}>
     */
    public static function alteredLinks(): array
    {
        return [
            'another post' => [8, 2, 0, null],
            'another store view' => [7, 1, 0, null],
            'a longer lifetime' => [7, 2, 60, null],
            'another token' => [7, 2, 0, 'guess'],
            'no token' => [7, 2, 0, ''],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function createLink(int $postId, int $storeId): array
    {
        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn($storeId);
        $store->method('getCode')->willReturn('second');

        $params = [];
        $urlBuilder = $this->createStub(UrlInterface::class);
        $urlBuilder->method('setScope')->willReturnSelf();
        $urlBuilder->method('getUrl')->willReturnCallback(
            static function (string $route, array $given) use (&$params): string {
                $params = $given;

                return $route;
            }
        );

        self::assertSame('blog/post/preview', $this->previewLink(self::NOW, $urlBuilder)->create($postId, $store));

        return $params;
    }

    private function previewLink(int $now, ?UrlInterface $urlBuilder = null): PreviewLink
    {
        $encryptor = $this->createStub(EncryptorInterface::class);
        $encryptor->method('hash')->willReturnCallback(
            static fn (string $data): string => hash_hmac('sha256', $data, 'key')
        );
        $dateTime = $this->createStub(DateTime::class);
        $dateTime->method('gmtTimestamp')->willReturn($now);

        return new PreviewLink($encryptor, $dateTime, $urlBuilder ?? $this->createStub(UrlInterface::class));
    }
}
