<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Author;

use Magento\Framework\Exception\InputException;
use MageOS\Blog\Api\Data\AuthorInterface;
use MageOS\Blog\Model\Author;

/**
 * The profile links are printed as they are: a handle or an address without https:// would lead into the shop.
 */
class ProfileLinkValidator
{
    // Not FILTER_VALIDATE_URL: it refuses names such as müller.de.
    private const PATTERN = '~^https://[^\s/?#.]+(?:\.[^\s/?#.]+)+(?:[/?#]\S*)?$~iuD';

    /**
     * Checks the changed values only, so an author saved before this check can still be edited.
     *
     * @throws InputException
     */
    public function validate(Author $author): void
    {
        $labels = [
            AuthorInterface::TWITTER => __('Twitter'),
            AuthorInterface::LINKEDIN => __('LinkedIn'),
            AuthorInterface::WEBSITE => __('Website'),
        ];
        foreach ($labels as $field => $label) {
            $value = (string) $author->getData($field);
            if ($value !== ''
                && $value !== (string) $author->getOrigData($field)
                && preg_match(self::PATTERN, $value) !== 1
            ) {
                throw new InputException(__(
                    '"%1" must be a full address that starts with https://, for example https://example.com/jane.',
                    $label
                ));
            }
        }
    }
}
