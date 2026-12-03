<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Model;

use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\CatalogInventory\Model\ResourceModel\Stock\Status as StockStatus;

/**
 * Number of products a shopper finds in a category of the current store: enabled, visible in the
 * catalog and in stock, the same rules as the category page.
 */
class CategoryProductCount
{
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly Visibility $visibility,
        private readonly StockStatus $stockStatus
    ) {
    }

    public function count(Category $category): int
    {
        $collection = $this->collectionFactory->create()
            ->addCategoryFilter($category)
            ->addAttributeToFilter('status', ['eq' => Status::STATUS_ENABLED])
            ->setVisibility($this->visibility->getVisibleInCatalogIds());
        $this->stockStatus->addIsInStockFilterToCollection($collection);

        return $collection->getSize();
    }
}
