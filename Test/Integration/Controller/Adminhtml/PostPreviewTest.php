<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Controller\Adminhtml;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Data\Form\FormKey;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\TestCase\AbstractBackendController;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\Config;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class PostPreviewTest extends AbstractBackendController
{
    /** @var string */
    protected $resource = 'MageOS_Blog::post';

    /** @var string */
    protected $uri = 'backend/mageos_blog/post/preview';

    public function test_the_button_leads_to_a_signed_storefront_link(): void
    {
        $this->_objectManager->get(MutableScopeConfigInterface::class)
            ->setValue(Config::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default');
        $postId = $this->savePost();

        $this->dispatch('backend/mageos_blog/post/preview/post_id/' . $postId . '/store_id/1');

        $this->assertRedirect(self::matchesRegularExpression(
            '#/blog/post/preview/id/' . $postId . '/expires/\d+/token/[0-9a-f]{64}/#'
        ));
    }

    public function test_a_store_view_without_the_blog_leads_back_to_the_form(): void
    {
        $this->_objectManager->get(MutableScopeConfigInterface::class)
            ->setValue(Config::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default');
        $postId = $this->savePost();

        $this->dispatch('backend/mageos_blog/post/preview/post_id/' . $postId . '/store_id/1');

        $this->assertRedirect(self::stringContains('post/edit/post_id/' . $postId));
    }

    /**
     * Magento's form sends "back/edit" in the URL, not a number.
     */
    public function test_save_and_continue_stays_on_the_form(): void
    {
        $postId = $this->savePost();
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setPostValue([
            'post_id' => $postId,
            'title' => 'Draft',
            'url_key' => 'draft-to-preview',
            'form_key' => $this->_objectManager->get(FormKey::class)->getFormKey(),
        ]);

        $this->dispatch('backend/mageos_blog/post/save/back/edit');

        $this->assertRedirect(self::stringContains('post/edit/post_id/' . $postId));
    }

    private function savePost(): int
    {
        $post = $this->_objectManager->get(PostInterfaceFactory::class)->create();
        $post->setTitle('Draft')->setUrlKey('draft-to-preview')->setStoreIds([0]);

        return (int) $this->_objectManager->get(PostRepositoryInterface::class)->save($post)->getPostId();
    }
}
