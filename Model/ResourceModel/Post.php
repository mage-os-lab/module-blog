<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\ResourceModel;

use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use Magento\Framework\Model\ResourceModel\Db\Context;
use MageOS\Blog\Model\Post\ReadingTime;
use MageOS\Blog\Model\UrlKeyGenerator\SlugEntity;
use MageOS\Blog\Model\UrlKeyGenerator\UrlKeySaveGuard;

class Post extends AbstractDb
{
    public function __construct(
        Context $context,
        private readonly UrlKeySaveGuard $urlKeySaveGuard,
        private readonly ReadingTime $readingTime,
        ?string $connectionName = null
    ) {
        parent::__construct($context, $connectionName);
    }

    protected function _construct(): void
    {
        $this->_init('mageos_blog_post', 'post_id');
    }

    protected function _beforeSave(AbstractModel $object)
    {
        $this->urlKeySaveGuard->apply($object, SlugEntity::Post);
        $this->applyReadingTime($object);

        return parent::_beforeSave($object);
    }

    /**
     * Follows the content, unless the caller sets a reading time of its own.
     */
    private function applyReadingTime(AbstractModel $object): void
    {
        $current = (int) $object->getData('reading_time');
        if ($current > 0 && ($object->dataHasChangedFor('reading_time') || !$object->dataHasChangedFor('content'))) {
            return;
        }

        $object->setData('reading_time', $this->readingTime->minutes((string) $object->getData('content')));
    }
}
