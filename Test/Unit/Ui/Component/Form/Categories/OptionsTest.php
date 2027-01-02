<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Ui\Component\Form\Categories;

use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\CategoryInterface;
use MageOS\Blog\Api\Data\CategorySearchResultsInterface;
use MageOS\Blog\Ui\Component\Form\Categories\Options;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class OptionsTest extends TestCase
{
    #[Test]
    public function children_are_shown_below_their_parent(): void
    {
        $options = $this->options([$this->category(1, 'News', null), $this->category(2, 'Tech', 1)]);

        self::assertSame(
            [['value' => 1, 'label' => 'News', 'optgroup' => [['value' => 2, 'label' => 'Tech']]]],
            $options->toOptionArray()
        );
    }

    /**
     * The list holds active categories only, so the inactive parent 9 is not in it.
     */
    #[Test]
    public function a_category_below_an_inactive_parent_can_still_be_chosen(): void
    {
        $options = $this->options([$this->category(2, 'Tech', 9), $this->category(3, 'PHP', 2)]);

        self::assertSame(
            [['value' => 2, 'label' => 'Tech', 'optgroup' => [['value' => 3, 'label' => 'PHP']]]],
            $options->toOptionArray()
        );
    }

    /**
     * @param CategoryInterface[] $categories
     */
    private function options(array $categories): Options
    {
        $criteriaBuilder = $this->createMock(SearchCriteriaBuilder::class);
        $criteriaBuilder->method('addFilter')->willReturnSelf();
        $criteriaBuilder->method('create')->willReturn($this->createMock(SearchCriteria::class));
        $results = $this->createMock(CategorySearchResultsInterface::class);
        $results->method('getItems')->willReturn($categories);
        $repository = $this->createMock(CategoryRepositoryInterface::class);
        $repository->method('getList')->willReturn($results);

        return new Options($repository, $criteriaBuilder);
    }

    private function category(int $id, string $title, ?int $parentId): CategoryInterface
    {
        $category = $this->createMock(CategoryInterface::class);
        $category->method('getCategoryId')->willReturn($id);
        $category->method('getTitle')->willReturn($title);
        $category->method('getParentId')->willReturn($parentId);

        return $category;
    }
}
