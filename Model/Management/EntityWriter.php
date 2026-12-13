<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Management;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Model\AbstractModel;
use MageOS\Blog\Api\Data\AuthorInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Model\BlogPostStatus;

/**
 * Apply only submitted fields to a fresh or fully loaded model. Repositories replace link sets
 * on save, so passing a partial request body straight to save() would erase omitted links.
 */
class EntityWriter
{
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @param string[] $fields
     */
    public function apply(object $target, object $input, array $fields): void
    {
        if (!$target instanceof AbstractModel || !$input instanceof AbstractModel) {
            throw new InputException(__('Unsupported blog entity.'));
        }
        if ($input->getId() !== null && (string) $input->getId() !== (string) $target->getId()) {
            throw new InputException(__('The entity ID cannot be set or changed in the request body.'));
        }

        $data = array_intersect_key($input->getData(), array_flip($fields));
        $target->addData($data);
        $title = $target instanceof AuthorInterface ? AuthorInterface::NAME : PostInterface::TITLE;
        if (trim((string) $target->getData($title)) === '') {
            throw new InputException(__('The "%1" field is required.', $title));
        }
        if ($target instanceof PostInterface && BlogPostStatus::tryFrom($target->getStatus()) === null) {
            throw new InputException(__('Invalid blog post status.'));
        }
    }

    /**
     * A failed link update must also roll back the entity and any earlier link changes.
     *
     * @template T of object
     * @param callable(): T $operation
     * @return T
     */
    public function save(callable $operation): object
    {
        $connection = $this->resource->getConnection();
        $connection->beginTransaction();
        try {
            $saved = $operation();
            $connection->commit();

            return $saved;
        } catch (\Throwable $e) {
            $connection->rollBack();
            // Resource models can put database details in a save exception's message.
            if ($e instanceof CouldNotSaveException
                || $e instanceof \Zend_Db_Exception
                || $e instanceof \PDOException
            ) {
                throw new InputException(__('Could not save the blog entity. Check the submitted data.'), $e);
            }

            throw $e;
        }
    }
}
