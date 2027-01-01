<?php

declare(strict_types=1);

namespace MageOS\Blog\ViewModel\Post;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\DataObject;
use Magento\Framework\Registry;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\TagInterface;
use MageOS\Blog\Api\RelatedPostsProviderInterface;
use MageOS\Blog\Api\TagRepositoryInterface;
use MageOS\Blog\Controller\Post\View as PostViewController;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Config\Source\OgType;
use MageOS\Blog\Model\Url\Permalink;

class Detail implements ArgumentInterface, PostPresenterInterface
{
    use PostPresenterTrait;

    public function __construct(
        private readonly Registry $registry,
        private readonly UrlInterface $urlBuilder,
        private readonly Config $config,
        private readonly StoreManagerInterface $storeManager,
        private readonly AuthorRepositoryInterface $authorRepository,
        private readonly TagRepositoryInterface $tagRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly RelatedPostsProviderInterface $relatedPostsProvider,
        private readonly Permalink $permalink,
        private readonly TimezoneInterface $localeDate,
    ) {
    }

    public function getPost(): ?PostInterface
    {
        $post = $this->registry->registry(PostViewController::REGISTRY_KEY);

        return $post instanceof PostInterface ? $post : null;
    }

    public function getTitle(): string
    {
        $post = $this->getPost();

        return $post !== null ? (string) $post->getTitle() : '';
    }

    public function getContent(): ?string
    {
        return $this->getPost()?->getContent();
    }

    public function getShortContent(): ?string
    {
        return $this->getPost()?->getShortContent();
    }

    private function urlBuilder(): UrlInterface
    {
        return $this->urlBuilder;
    }

    private function authorRepository(): AuthorRepositoryInterface
    {
        return $this->authorRepository;
    }

    private function config(): Config
    {
        return $this->config;
    }

    private function permalink(): Permalink
    {
        return $this->permalink;
    }

    private function localeDate(): TimezoneInterface
    {
        return $this->localeDate;
    }

    public function getFeaturedImageAlt(?PostInterface $post = null): string
    {
        $post ??= $this->getPost();

        return $post === null ? '' : (trim((string) $post->getFeaturedImageAlt()) ?: (string) $post->getTitle());
    }

    /**
     * Only the tags that have a page on this store view.
     *
     * @return array<int, array{title: string, url: string}>
     */
    public function getTags(): array
    {
        $post = $this->getPost();
        if ($post === null) {
            return [];
        }
        $tagIds = $post->getTagIds();
        if ($tagIds === []) {
            return [];
        }
        $criteria = $this->searchCriteriaBuilder
            ->addFilter(TagInterface::TAG_ID, $tagIds, 'in')
            ->addFilter(TagInterface::IS_ACTIVE, 1)
            ->addFilter(TagInterface::STORE_IDS, [(int) $this->storeManager->getStore()->getId(), 0], 'in')
            ->create();
        $tags = $this->tagRepository->getList($criteria)->getItems();
        $out = [];
        /** @var TagInterface $tag */
        foreach ($tags as $tag) {
            $out[] = [
                'title' => (string) $tag->getTitle(),
                'url' => $this->urlBuilder->getUrl(
                    '',
                    ['_direct' => $this->permalink->getTagPath($tag->getUrlKey())]
                ),
            ];
        }

        return $out;
    }

    /**
     * @return PostInterface[]
     */
    public function getRelatedPosts(int $limit = 3): array
    {
        $post = $this->getPost();
        if ($post === null) {
            return [];
        }

        return $this->relatedPostsProvider->forPost($post, $limit);
    }

    public function getCanonicalUrl(): string
    {
        $post = $this->getPost();

        return $post === null
            ? ''
            : (string) $this->urlBuilder->getUrl(
                '',
                ['_direct' => $this->permalink->getPostPath($post->getUrlKey())]
            );
    }

    /**
     * OpenGraph meta tag map (<meta property="X" content="Y" />).
     *
     * @return array<string, string>
     */
    public function getOgTags(): array
    {
        $post = $this->getPost();
        if ($post === null) {
            return [];
        }

        // REST and GraphQL take any text: an unknown type counts as not set.
        $type = 'article';
        foreach ([(string) $post->getOgType(), $this->config->getOgDefaultType()] as $candidate) {
            if (\in_array($candidate, OgType::TYPES, true)) {
                $type = $candidate;
                break;
            }
        }

        $tags = [
            'og:type' => $type,
            'og:title' => $this->resolveOg($post, 'title'),
            'og:description' => $this->resolveOg($post, 'description'),
            'og:url' => $this->getCanonicalUrl(),
        ];

        $ogImage = $this->getOgImageUrl();
        if ($ogImage !== null) {
            $tags['og:image'] = $ogImage;
        }

        $published = $this->formatIso($post->getPublishDate());
        if ($published !== '') {
            $tags['article:published_time'] = $published;
        }
        $updated = $this->formatIso($this->readTimestamp($post, 'update_time'));
        if ($updated !== '') {
            $tags['article:modified_time'] = $updated;
        }

        return array_filter($tags, static fn (string $v): bool => $v !== '');
    }

    /**
     * Twitter card meta tag map.
     *
     * @return array<string, string>
     */
    public function getTwitterTags(): array
    {
        $post = $this->getPost();
        if ($post === null) {
            return [];
        }

        $ogImage = $this->getOgImageUrl();
        $card = $ogImage !== null ? 'summary_large_image' : 'summary';

        $tags = [
            'twitter:card' => $card,
            'twitter:title' => $this->resolveOg($post, 'title'),
            'twitter:description' => $this->resolveOg($post, 'description'),
        ];

        if ($ogImage !== null) {
            $tags['twitter:image'] = $ogImage;
        }

        $site = $this->config->getTwitterSite();
        if ($site !== '') {
            $tags['twitter:site'] = $site;
        }

        return array_filter($tags, static fn (string $v): bool => $v !== '');
    }

    public function getJsonLd(): string
    {
        if (!$this->config->isJsonLdEnabled()) {
            return '';
        }
        $post = $this->getPost();
        if ($post === null) {
            return '';
        }

        $store = $this->storeManager->getStore();
        $publisher = [
            '@type' => 'Organization',
            'name' => (string) $store->getName(),
            'url' => $store->getBaseUrl(),
        ];

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $this->resolveOg($post, 'title'),
            'publisher' => $publisher,
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $this->getCanonicalUrl(),
            ],
        ];

        $authorName = $this->getAuthorName($post);
        if ($authorName !== null && $authorName !== '') {
            $data['author'] = ['@type' => 'Person', 'name' => $authorName];
            $authorUrl = $this->getAuthorUrl($post);
            if ($authorUrl !== null) {
                $data['author']['url'] = $authorUrl;
            }
        }

        $published = $this->formatIso($post->getPublishDate());
        if ($published !== '') {
            $data['datePublished'] = $published;
        }
        $updated = $this->formatIso($this->readTimestamp($post, 'update_time'));
        if ($updated !== '') {
            $data['dateModified'] = $updated;
        }

        $img = $this->getOgImageUrl() ?? $this->getFeaturedImageUrl($post);
        if ($img !== null) {
            $data['image'] = $img;
        }

        $description = $this->resolveOg($post, 'description');
        if ($description !== '') {
            $data['description'] = $description;
        }

        // HEX_TAG: a "</script>" in a title would otherwise close the JSON-LD element.
        $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);

        return $json !== false ? $json : '';
    }

    private function getOgImageUrl(): ?string
    {
        $post = $this->getPost();
        if ($post === null) {
            return null;
        }
        $ogImage = trim((string) $post->getOgImage());
        if ($ogImage !== '') {
            return $this->mediaUrl() . 'mageos_blog/' . ltrim($ogImage, '/');
        }

        return $this->getFeaturedImageUrl($post);
    }

    private function resolveOg(PostInterface $post, string $field): string
    {
        $ogValue = $this->readField($post, 'og_' . $field);
        if ($ogValue !== '') {
            return $ogValue;
        }
        $metaValue = $this->readField($post, 'meta_' . $field);
        if ($metaValue !== '') {
            return $metaValue;
        }

        return $field === 'title'
            ? (string) $post->getTitle()
            : $this->toPlainText((string) ($post->getShortContent() ?? ''));
    }

    /**
     * The excerpt is HTML; a meta tag shows markup as literal text.
     */
    private function toPlainText(string $html): string
    {
        $text = (string) preg_replace(
            ['#<(style|script)\b[^>]*>.*?</\1>#is', '#\{\{.*?\}\}#s', '#<[^>]+>#'],
            ' ',
            $html
        );

        // phpcs:ignore Magento2.Functions.DiscouragedFunction.Discouraged -- decodes to plain text; output is escaped
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    private function readField(PostInterface $post, string $field): string
    {
        $getter = 'get' . str_replace(' ', '', ucwords(str_replace('_', ' ', $field)));
        if (!method_exists($post, $getter)) {
            return '';
        }
        $value = $post->{$getter}();

        return trim((string) $value);
    }

    private function readTimestamp(PostInterface $post, string $key): ?string
    {
        if ($post instanceof DataObject) {
            $value = $post->getData($key);

            return $value === null ? null : (string) $value;
        }

        return null;
    }

    private function formatIso(?string $datetime): string
    {
        if ($datetime === null || $datetime === '') {
            return '';
        }

        try {
            return (new \DateTimeImmutable($datetime))->format(\DateTimeInterface::ATOM);
        } catch (\Throwable) {
            return '';
        }
    }
}
