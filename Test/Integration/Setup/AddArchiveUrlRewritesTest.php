<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Setup;

use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Helper\Bootstrap;
use MageOS\Blog\Model\Url\UrlRewriteBuilder;
use MageOS\Blog\Setup\Patch\Data\AddArchiveUrlRewrites;
use PHPUnit\Framework\TestCase;

/**
 * @magentoDbIsolation enabled
 */
final class AddArchiveUrlRewritesTest extends TestCase
{
    public function test_a_shop_with_rewrites_for_the_blog_pages_gets_the_archive_too(): void
    {
        $this->connection()->insert($this->table(), [
            'entity_type' => UrlRewriteBuilder::ENTITY_TYPE_INDEX,
            'entity_id' => 0,
            'request_path' => 'blog',
            'target_path' => UrlRewriteBuilder::TARGET_PATH_INDEX,
            'store_id' => 1,
        ]);

        $this->patch()->apply();

        self::assertSame(['blog/archive'], $this->archivePaths());
    }

    public function test_a_shop_without_them_stays_as_it_is(): void
    {
        $this->patch()->apply();

        self::assertSame([], $this->archivePaths());
    }

    /**
     * @return string[]
     */
    private function archivePaths(): array
    {
        return $this->connection()->fetchCol(
            $this->connection()->select()
                ->from($this->table(), ['request_path'])
                ->where('entity_type = ?', UrlRewriteBuilder::ENTITY_TYPE_ARCHIVE)
                ->where('store_id = ?', 1)
        );
    }

    private function patch(): AddArchiveUrlRewrites
    {
        return Bootstrap::getObjectManager()->create(AddArchiveUrlRewrites::class);
    }

    private function connection(): \Magento\Framework\DB\Adapter\AdapterInterface
    {
        return Bootstrap::getObjectManager()->get(ResourceConnection::class)->getConnection();
    }

    private function table(): string
    {
        return Bootstrap::getObjectManager()->get(ResourceConnection::class)->getTableName('url_rewrite');
    }
}
