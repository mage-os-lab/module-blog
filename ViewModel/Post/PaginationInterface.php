<?php

declare(strict_types=1);

namespace MageOS\Blog\ViewModel\Post;

/**
 * What `MageOS_Blog::post/pagination.phtml` needs from a listing's ViewModel.
 */
interface PaginationInterface
{
    public function getCurrentPage(): int;

    public function getTotalPages(): int;

    public function getPageUrl(int $page): string;
}
