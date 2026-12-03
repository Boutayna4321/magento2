<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Model\ProductSource;

use Magento\ConfigurableProduct\Model\ResourceModel\Product\Type\Configurable;
use Magento\Framework\Phrase;
use Magento\Sales\Model\ResourceModel\Report\Bestsellers\CollectionFactory as BestsellersFactory;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Best-selling products of the store (yearly aggregate), sold variants counted for their parent.
 */
class Bestsellers implements ProductSourceInterface
{
    public function __construct(
        private readonly BestsellersFactory $bestsellersFactory,
        private readonly Configurable $configurable,
        private readonly ListingCollection $listingCollection,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    public function getCode(): string
    {
        return 'bestsellers';
    }

    public function getTitle(): Phrase
    {
        return __('Best sellers');
    }

    public function getUrl(): string
    {
        return '';
    }

    public function getProducts(int $limit): array
    {
        $ids = $this->rankedProductIds();
        if ($ids === []) {
            return [];
        }
        $products = $this->listingCollection->create()
            ->addIdFilter($ids)
            ->getItems();

        $ranked = [];
        foreach ($ids as $id) {
            if (isset($products[$id])) {
                $ranked[] = $products[$id];
            }
            if (count($ranked) === $limit) {
                break;
            }
        }

        return $ranked;
    }

    /**
     * @return int[] product IDs, best seller first, children replaced by their parent
     */
    private function rankedProductIds(): array
    {
        $rows = $this->bestsellersFactory->create()
            ->setPeriod('year')
            ->addStoreFilter((int) $this->storeManager->getStore()->getId())
            ->setOrder('qty_ordered', 'desc');

        $ids = [];
        foreach ($rows as $row) {
            $productId = (int) $row->getData('product_id');
            $parents = $this->configurable->getParentIdsByChild($productId);
            $ids[] = $parents !== [] ? (int) reset($parents) : $productId;
        }

        return array_values(array_unique($ids));
    }
}
