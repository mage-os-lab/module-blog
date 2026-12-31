<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Url;

use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Model\UrlPersistInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;
use MageOS\Blog\Api\Data\PostInterface;

/**
 * Redirects the URLs a post has on a store view to the post that takes its place there.
 */
class RewriteHandover
{
    public function __construct(
        private readonly UrlFinderInterface $urlFinder,
        private readonly UrlPersistInterface $urlPersist,
        private readonly UrlRewriteBuilder $urlRewriteBuilder,
        private readonly RedirectBuilder $redirectBuilder,
    ) {
    }

    /**
     * Call it before the old post is saved without the store view: that deletes its URLs.
     */
    public function execute(int $fromPostId, PostInterface $toPost, int $storeId): void
    {
        $type = UrlRewriteBuilder::ENTITY_TYPE_POST;
        $toPostId = (int) $toPost->getPostId();
        $oldRows = $this->urlFinder->findAllByData([
            UrlRewrite::ENTITY_TYPE => $type,
            UrlRewrite::ENTITY_ID => $fromPostId,
            UrlRewrite::STORE_ID => $storeId,
        ]);
        $newRows = $this->urlRewriteBuilder->buildForPost($toPost, [$storeId]);
        if ($oldRows === [] || $newRows === []) {
            return;
        }

        $newPath = (string) $newRows[0]->getRequestPath();
        $redirects = $this->redirectBuilder->build($type, $toPostId, $newRows);
        foreach ($oldRows as $row) {
            $oldPath = (string) $row->getRequestPath();
            if ($oldPath !== $newPath) {
                $redirects[] = $this->redirectBuilder->redirect($type, $toPostId, $storeId, $oldPath, $newPath);
            }
        }

        $this->urlPersist->deleteByData([
            UrlRewrite::ENTITY_TYPE => $type,
            UrlRewrite::ENTITY_ID => $fromPostId,
            UrlRewrite::STORE_ID => $storeId,
        ]);
        $this->redirectBuilder->releasePathsHeldByRedirects($type, $toPostId, $newRows);
        $this->urlPersist->replace([...$newRows, ...$redirects]);
    }
}
