<?php

declare(strict_types=1);

namespace MageOS\Blog\Controller\Adminhtml\Post;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\ImageUploader;
use MageOS\Blog\Ui\DataProvider\RefusedInput;

class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageOS_Blog::post';

    public function __construct(
        Context $context,
        private readonly PostRepositoryInterface $repository,
        private readonly PostInterfaceFactory $postFactory,
        private readonly ImageUploader $imageUploader,
        private readonly RefusedInput $refusedInput
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        /** @var Redirect $result */
        $result = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $request = $this->getRequest();
        $data = $request instanceof HttpRequest ? (array) $request->getPostValue() : [];

        if ($data === []) {
            return $result->setPath('*/*/');
        }

        $post = null;
        $postId = isset($data['post_id']) ? (int) $data['post_id'] : 0;

        try {
            $post = $postId > 0
                ? $this->repository->getById($postId)
                : $this->postFactory->create();

            $this->hydrate($post, $data);
            $saved = $this->repository->save($post);

            $this->messageManager->addSuccessMessage((string) __('Post saved.'));

            if ($this->getRequest()->getParam('back')) {
                return $result->setPath('*/*/edit', ['post_id' => (int) $saved->getPostId()]);
            }
            return $result->setPath('*/*/');
        } catch (NoSuchEntityException) {
            $this->messageManager->addErrorMessage((string) __('This post no longer exists.'));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            $this->refusedInput->keep('post', $postId, $this->withStoredImages($data, $post));
            return $result->setPath('*/*/edit', ['post_id' => $postId]);
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage($e, (string) __('Could not save post: %1', $e->getMessage()));
            $this->refusedInput->keep('post', $postId, $this->withStoredImages($data, $post));
            return $result->setPath('*/*/edit', ['post_id' => $postId]);
        }

        return $result->setPath('*/*/');
    }

    /**
     * @param array<string, mixed> $data
     */
    private function hydrate(PostInterface $post, array $data): void
    {
        // url_key is absent on purpose: this loop maps '' to setUrlKey(null), a TypeError.
        $scalarFields = [
            'title', 'content', 'short_content',
            'featured_image_alt', 'meta_title', 'meta_description',
            'meta_keywords', 'meta_robots', 'og_title', 'og_description',
            'og_type', 'publish_date', 'unpublish_date',
        ];
        foreach ($scalarFields as $field) {
            if (\array_key_exists($field, $data)) {
                $setter = 'set' . str_replace(' ', '', ucwords(str_replace('_', ' ', $field)));
                $value = $data[$field];
                if ($value === '' || $value === null) {
                    $post->{$setter}(null);
                } else {
                    $post->{$setter}((string) $value);
                }
            }
        }

        if (\array_key_exists('url_key', $data)) {
            $post->setUrlKey((string) $data['url_key']);
        }

        if (isset($data['status'])) {
            $post->setStatus((int) $data['status']);
        }
        if (isset($data['is_featured'])) {
            $post->setIsFeatured((bool) $data['is_featured']);
        }
        if (\array_key_exists('author_id', $data)) {
            $post->setAuthorId((int) $data['author_id'] ?: null);
        }

        $post->setStoreIds($this->parseStoreIds($data['store_ids'] ?? []));
        $post->setCategoryIds($this->parseIdList($data['category_ids'] ?? []));
        $post->setTagIds($this->parseIdList($data['tag_ids'] ?? []));
        $post->setRelatedPostIds($this->parseIdList($data['related_post_ids'] ?? []));
        $post->setTranslationIds($this->parseIdList($data['translation_ids'] ?? []));
        $post->setRelatedProductIds($this->parseIdList($data['related_product_ids'] ?? []));

        foreach (['featured_image', 'og_image'] as $field) {
            $raw = $data[$field] ?? null;
            $fileName = $this->extractUploadedFileName($raw);
            $setter = 'set' . str_replace(' ', '', ucwords(str_replace('_', ' ', $field)));
            if ($fileName === null) {
                $post->{$setter}(null);
                continue;
            }
            // If still in tmp dir, move to permanent.
            if (\is_array($raw) && isset($raw[0]['tmp_name'])) {
                $fileName = $this->imageUploader->moveFileFromTmp($fileName);
            }
            $post->{$setter}($fileName);
        }
    }

    /**
     * @return int[]
     */
    private function parseIdList(mixed $raw): array
    {
        if (\is_string($raw)) {
            $raw = $raw === '' ? [] : explode(',', $raw);
        }
        if (!\is_array($raw)) {
            return [];
        }
        return array_values(array_filter(
            array_map('intval', $raw),
            static fn (int $id): bool => $id > 0
        ));
    }

    /**
     * Store 0 is "All Store Views" and must survive, unlike the entity IDs of parseIdList().
     *
     * @return int[]
     */
    private function parseStoreIds(mixed $raw): array
    {
        if (\is_string($raw)) {
            $raw = $raw === '' ? [] : explode(',', $raw);
        }
        if (!\is_array($raw)) {
            return [];
        }
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $raw),
            static fn (int $id): bool => $id >= 0
        )));

        return \in_array(0, $ids, true) ? [0] : $ids;
    }

    private function extractUploadedFileName(mixed $raw): ?string
    {
        if (\is_string($raw) && $raw !== '') {
            return $raw;
        }
        if (\is_array($raw) && isset($raw[0]['name'])) {
            return (string) $raw[0]['name'];
        }
        return null;
    }

    /**
     * An uploaded image is already moved to its final folder, so the form must not send it as a new upload again.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function withStoredImages(array $data, ?PostInterface $post): array
    {
        if ($post === null) {
            return $data;
        }
        $data['featured_image'] = $post->getFeaturedImage();
        $data['og_image'] = $post->getOgImage();

        return $data;
    }
}
