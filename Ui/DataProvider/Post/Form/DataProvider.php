<?php

declare(strict_types=1);

namespace MageOS\Blog\Ui\DataProvider\Post\Form;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Filesystem\Io\File as IoFile;
use Magento\Framework\UrlInterface;
use Magento\Ui\DataProvider\AbstractDataProvider;
use MageOS\Blog\Model\ImageUploader;
use MageOS\Blog\Model\Post\Link\CategoryLinkManager;
use MageOS\Blog\Model\Post\Link\RelatedPostLinkManager;
use MageOS\Blog\Model\Post\Link\RelatedProductLinkManager;
use MageOS\Blog\Model\Post\Link\StoreLinkManager;
use MageOS\Blog\Model\Post\Link\TagLinkManager;
use MageOS\Blog\Model\Post\Link\TranslationLinkManager;
use MageOS\Blog\Model\ResourceModel\Post\CollectionFactory;
use MageOS\Blog\Ui\DataProvider\RefusedInput;

class DataProvider extends AbstractDataProvider
{
    /**
     * @var array<int, array<string, mixed>>
     */
    protected $loadedData = [];

    /**
     * @param array<string, mixed> $meta
     * @param array<string, mixed> $data
     */
    public function __construct(
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        CollectionFactory $collectionFactory,
        private readonly RequestInterface $request,
        private readonly ImageUploader $imageUploader,
        private readonly UrlInterface $urlBuilder,
        private readonly StoreLinkManager $storeLinks,
        private readonly CategoryLinkManager $categoryLinks,
        private readonly TagLinkManager $tagLinks,
        private readonly RelatedPostLinkManager $relatedPostLinks,
        private readonly RelatedProductLinkManager $relatedProductLinks,
        private readonly IoFile $ioFile,
        private readonly RefusedInput $refusedInput,
        private readonly TranslationLinkManager $translationLinks,
        array $meta = [],
        array $data = [],
    ) {
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
        $this->collection = $collectionFactory->create();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getData(): array
    {
        if ($this->loadedData !== []) {
            return $this->loadedData;
        }

        $postId = (int) $this->request->getParam('post_id');
        $typed = $this->refusedInput->take('post', $postId);
        if ($typed !== null) {
            return $this->loadedData = [$postId => $this->decorateImages($typed)];
        }
        if ($postId <= 0) {
            return $this->loadedData;
        }

        $this->collection->addFieldToFilter('post_id', (string) $postId);

        foreach ($this->collection->getItems() as $post) {
            $id = (int) $post->getId();
            $data = $post->getData();
            $data = $this->decorateImages($data);
            $data['store_ids'] = array_map('strval', $this->storeLinks->getLinkedIds($id));
            $data['category_ids'] = array_map('strval', $this->categoryLinks->getLinkedIds($id));
            $data['tag_ids'] = array_map('strval', $this->tagLinks->getLinkedIds($id));
            $data['related_post_ids'] = array_map('strval', $this->relatedPostLinks->getLinkedIds($id));
            $data['translation_ids'] = array_map('strval', $this->translationLinks->getLinkedIds($id));
            $data['related_product_ids'] = array_map('strval', $this->relatedProductLinks->getLinkedIds($id));
            $this->loadedData[$id] = $data;
        }

        return $this->loadedData;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function decorateImages(array $data): array
    {
        foreach (['featured_image', 'og_image'] as $field) {
            if (empty($data[$field]) || !\is_string($data[$field])) {
                continue;
            }
            $storedLogoPath = $this->imageUploader->getBasePath() . '/' . $data[$field];
            $pathInfo = $this->ioFile->getPathInfo($storedLogoPath);
            $data[$field] = [[
                'name' => $data[$field],
                'url' => $this->urlBuilder->getBaseUrl(['_type' => UrlInterface::URL_TYPE_MEDIA])
                    . $this->imageUploader->getBasePath() . '/' . $data[$field],
                'type' => 'image/' . strtolower($pathInfo['extension'] ?? ''),
                'size'        => 0,
                'previewType' => 'image',
            ]];
        }
        return $data;
    }
}
