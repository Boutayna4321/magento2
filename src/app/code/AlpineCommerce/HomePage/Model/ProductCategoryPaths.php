<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Model;

use Magento\Framework\App\ResourceConnection;

/**
 * Category paths ("1/2/20/21/23") of the categories each product is assigned to, read in one query.
 */
class ProductCategoryPaths
{
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @param int[] $productIds
     * @return array<int, list<string>> paths by product id
     */
    public function forProducts(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }
        $connection = $this->resource->getConnection();
        $rows = $connection->fetchAll(
            $connection->select()
                ->from(['cp' => $this->resource->getTableName('catalog_category_product')], ['product_id'])
                ->join(
                    ['c' => $this->resource->getTableName('catalog_category_entity')],
                    'c.entity_id = cp.category_id',
                    ['path']
                )
                ->where('cp.product_id IN (?)', $productIds)
        );
        $paths = [];
        foreach ($rows as $row) {
            $paths[(int) $row['product_id']][] = (string) $row['path'];
        }

        return $paths;
    }
}
