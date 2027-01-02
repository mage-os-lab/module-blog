<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Post;

use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Storefront link that shows a post whatever its status.
 *
 * The link is signed with the installation's encryption key and names the post, the store view and
 * the moment it expires, so nothing has to be stored and a leaked link stops working by itself.
 */
class PreviewLink
{
    public const LIFETIME_SECONDS = 3600;

    private const ROUTE = 'blog/post/preview';

    /**
     * @param UrlInterface $urlBuilder The storefront URL builder; see etc/di.xml.
     */
    public function __construct(
        private readonly EncryptorInterface $encryptor,
        private readonly DateTime $dateTime,
        private readonly UrlInterface $urlBuilder
    ) {
    }

    public function create(int $postId, StoreInterface $store): string
    {
        $storeId = (int) $store->getId();
        $expires = $this->now() + self::LIFETIME_SECONDS;

        return $this->urlBuilder->setScope($storeId)->getUrl(self::ROUTE, [
            'id' => $postId,
            'expires' => $expires,
            'token' => $this->sign($postId, $storeId, $expires),
            '_nosid' => true,
            '_query' => [StoreManagerInterface::PARAM_NAME => $store->getCode()],
        ]);
    }

    public function isValid(int $postId, int $storeId, int $expires, string $token): bool
    {
        return $postId > 0
            && $expires >= $this->now()
            && hash_equals($this->sign($postId, $storeId, $expires), $token);
    }

    private function sign(int $postId, int $storeId, int $expires): string
    {
        return $this->encryptor->hash(implode('|', ['mageos_blog_post_preview', $postId, $storeId, $expires]));
    }

    private function now(): int
    {
        return (int) $this->dateTime->gmtTimestamp();
    }
}
