<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Model\ProductSource;

use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use Magento\Framework\UrlInterface;

/**
 * Newest products of one category, linking to that category.
 */
class CategoryProducts implements ProductSourceInterface
{
    public function __construct(
        private readonly ListingCollection $listingCollection,
        private readonly UrlInterface $url,
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly string $code,
        private readonly string $title,
        private readonly int $categoryId
    ) {
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getTitle(): Phrase
    {
        return __($this->title);
    }

    /**
     * The category's address in the current store (its URL key), or the category route when it is missing.
     */
    public function getUrl(): string
    {
        try {
            $category = $this->categoryRepository->get($this->categoryId);
        } catch (NoSuchEntityException) {
            $category = null;
        }

        return $category instanceof Category
            ? (string) $category->getUrl()
            : $this->url->getUrl('catalog/category/view', ['id' => $this->categoryId]);
    }

    public function getProducts(int $limit): array
    {
        $collection = $this->listingCollection->create()
            ->addCategoriesFilter(['in' => [$this->categoryId]])
            ->setOrder('created_at', 'desc')
            ->setPageSize($limit)
            ->setCurPage(1);

        return array_values($collection->getItems());
    }
}
