<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Resolver;

use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use MageOS\Blog\Model\BlogPostStatus;

/**
 * Translate GraphQL inputs to the fields shared with the admin web API.
 * Omitted relations stay unchanged. A null single relation or an empty list removes links.
 */
class MutationInput
{
    public function __construct(
        private readonly UidCodec $uidCodec,
        private readonly StoreCodes $storeCodes,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function map(array $input): array
    {
        foreach (['parent' => UidCodec::CATEGORY, 'author' => UidCodec::AUTHOR] as $field => $type) {
            if (\array_key_exists($field, $input)) {
                $input[$field . '_id'] = $input[$field] === null
                    ? null
                    : $this->uidCodec->requireId($type, $input[$field]);
                unset($input[$field]);
            }
        }

        if (isset($input['categories'])) {
            $input['category_ids'] = $this->ids(UidCodec::CATEGORY, $input['categories']);
        }
        if (isset($input['tags'])) {
            $input['tag_ids'] = $this->ids(UidCodec::TAG, $input['tags']);
        }
        if (isset($input['stores'])) {
            $input['store_ids'] = $this->storeCodes->forWrite($input['stores']);
        }
        unset($input['categories'], $input['tags'], $input['stores']);

        if (isset($input['status'])) {
            $statuses = [];
            foreach (BlogPostStatus::cases() as $status) {
                $statuses[strtoupper($status->name)] = $status->value;
            }
            $input['status'] = $statuses[$input['status']]
                ?? throw new GraphQlInputException(__('Invalid blog post status.'));
        }

        foreach (['status', 'position', 'is_active', 'is_featured', 'include_in_menu', 'include_in_sidebar'] as $name) {
            if (!isset($input[$name])) {
                unset($input[$name]);
            }
        }

        return $input;
    }

    /**
     * @param string[] $ids
     * @return int[]
     */
    private function ids(string $type, array $ids): array
    {
        return array_map(fn (string $id): int => $this->uidCodec->requireId($type, $id), $ids);
    }
}
