<?php

declare(strict_types=1);

namespace MageOS\Blog\Ui\DataProvider;

use Magento\Framework\App\Request\DataPersistorInterface;

/**
 * Carries what was typed in an admin form over the redirect after a refused save, back into the same form.
 */
class RefusedInput
{
    private const ID = 'id';
    private const DATA = 'data';

    public function __construct(
        private readonly DataPersistorInterface $dataPersistor
    ) {
    }

    /**
     * @param int $id Zero for a new entry.
     * @param array<string, mixed> $data
     */
    public function keep(string $entity, int $id, array $data): void
    {
        unset($data['form_key']);
        $this->dataPersistor->set($this->key($entity), [self::ID => $id, self::DATA => $data]);
    }

    /**
     * The input is given back once, and only to the entry it was typed for.
     *
     * It replaces the saved data and is not merged with it: a list that was emptied is missing from the request.
     *
     * @return array<string, mixed>|null
     */
    public function take(string $entity, int $id): ?array
    {
        $kept = $this->dataPersistor->get($this->key($entity));
        if (!\is_array($kept)) {
            return null;
        }
        $this->dataPersistor->clear($this->key($entity));

        return $kept[self::ID] === $id ? $kept[self::DATA] : null;
    }

    private function key(string $entity): string
    {
        return 'mageos_blog_' . $entity;
    }
}
