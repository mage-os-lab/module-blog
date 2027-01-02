<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Seo;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Page\Config as PageConfig;
use MageOS\Blog\Model\Config;

/**
 * Writes the entity's own SEO values into the page head.
 */
class PageHead
{
    private const ROBOTS_PERMISSIVE = 'INDEX,FOLLOW';
    private const ROBOTS_RULES = [
        'ALL', 'INDEX', 'FOLLOW', 'NONE', 'NOINDEX', 'NOFOLLOW', 'NOARCHIVE', 'NOCACHE', 'NOSNIPPET',
        'NOIMAGEINDEX', 'NOTRANSLATE', 'INDEXIFEMBEDDED', 'MAX-SNIPPET', 'MAX-IMAGE-PREVIEW', 'MAX-VIDEO-PREVIEW',
    ];

    public function __construct(
        private readonly UrlInterface $urlBuilder,
        private readonly RequestInterface $request,
        private readonly Config $config
    ) {
    }

    /**
     * The meta title, or the title of the entity when that is blank.
     */
    public function setTitle(PageConfig $pageConfig, ?string $metaTitle, string $title): void
    {
        $pageConfig->getTitle()->set(trim((string) $metaTitle) !== '' ? (string) $metaTitle : $title);
    }

    /**
     * Empty values leave the store's default in place.
     */
    public function setMeta(PageConfig $pageConfig, ?string $description, ?string $keywords = null): void
    {
        if ($description !== null && trim($description) !== '') {
            $pageConfig->setDescription($description);
        }
        if ($keywords !== null && trim($keywords) !== '') {
            $pageConfig->setKeywords($keywords);
        }
    }

    /**
     * The post's own value wins over the module default. REST and GraphQL take any text, so only the
     * rules search engines know count, and a value without one counts as not set.
     *
     * INDEX,FOLLOW is never written: it adds nothing on a public store, and on a
     * staging store closed by design/search_engine_robots it would open the blog
     * to search engines.
     */
    public function setRobots(PageConfig $pageConfig, ?string $robots): void
    {
        $value = $this->knownRules((string) $robots) ?: $this->knownRules($this->config->getDefaultRobots());
        if ($value !== '' && $value !== self::ROBOTS_PERMISSIVE) {
            $pageConfig->setRobots($value);
        }
    }

    private function knownRules(string $robots): string
    {
        $rules = array_map('trim', explode(',', strtoupper($robots)));

        return implode(',', array_filter(
            $rules,
            static fn (string $rule): bool => \in_array(explode(':', $rule)[0], self::ROBOTS_RULES, true)
        ));
    }

    /**
     * Each page of a paginated listing is canonical to itself: page 2 lists other posts than page 1.
     */
    public function setCanonical(PageConfig $pageConfig, string $path): void
    {
        $params = ['_direct' => $path];
        $page = (int) $this->request->getParam('p', 1);
        if ($page > 1) {
            $params['_query'] = ['p' => $page];
        }

        $pageConfig->addRemotePageAsset(
            $this->urlBuilder->getUrl('', $params),
            'canonical',
            ['attributes' => ['rel' => 'canonical']]
        );
    }
}
