<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Setup\Patch\Data;

use Magento\Catalog\Model\Product\Visibility;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Fills the "What's New" (newest products that have a picture) and "Sale" categories the home page tabs read, and keeps the
 * QA fixture products (SKU prefix TEST-) out of the catalog and search. A category that does not exist
 * (an install without the demo catalog) is skipped.
 * Run `bin/magento indexer:reindex` afterwards when indexers are on schedule.
 */
class CurateHomeCatalog implements DataPatchInterface
{
    private const WHATS_NEW_CATEGORY = 38;

    private const SALE_CATEGORY = 37;

    private const NEW_PRODUCTS = 24;

    private const QA_SKU_PREFIX = 'TEST-';

    public function __construct(
        private readonly ModuleDataSetupInterface $setup,
        private readonly EavConfig $eavConfig,
        private readonly Filesystem $filesystem
    ) {
    }

    public function apply(): self
    {
        $this->hideQaProducts();
        $this->assign(self::WHATS_NEW_CATEGORY, $this->newestVisibleProductIds());
        $this->assign(self::SALE_CATEGORY, $this->specialPriceProductIds());

        return $this;
    }

    private function hideQaProducts(): void
    {
        $connection = $this->setup->getConnection();
        $ids = $connection->fetchCol(
            $connection->select()
                ->from($this->setup->getTable('catalog_product_entity'), 'entity_id')
                ->where('sku LIKE ?', self::QA_SKU_PREFIX . '%')
        );
        if ($ids === []) {
            return;
        }
        $connection->update(
            $this->setup->getTable('catalog_product_entity_int'),
            ['value' => Visibility::VISIBILITY_NOT_VISIBLE],
            ['attribute_id = ?' => $this->attributeId('visibility'), 'entity_id IN (?)' => $ids]
        );
    }

    /**
     * Newest catalog-visible products whose main image file is present in pub/media.
     *
     * @return int[]
     */
    private function newestVisibleProductIds(): array
    {
        $connection = $this->setup->getConnection();
        $rows = $connection->fetchPairs(
            $connection->select()
                ->from(['e' => $this->setup->getTable('catalog_product_entity')], ['entity_id'])
                ->join(
                    ['v' => $this->setup->getTable('catalog_product_entity_int')],
                    'v.entity_id = e.entity_id AND v.store_id = 0 AND v.attribute_id = ' . $this->attributeId('visibility'),
                    []
                )
                ->join(
                    ['i' => $this->setup->getTable('catalog_product_entity_varchar')],
                    'i.entity_id = e.entity_id AND i.store_id = 0 AND i.attribute_id = ' . $this->attributeId('image'),
                    ['image' => 'i.value']
                )
                ->where('v.value IN (?)', [Visibility::VISIBILITY_IN_CATALOG, Visibility::VISIBILITY_BOTH])
                ->where('e.sku NOT LIKE ?', self::QA_SKU_PREFIX . '%')
                ->where("i.value IS NOT NULL AND i.value <> 'no_selection'")
                ->order('e.created_at DESC')
                ->order('e.entity_id DESC')
        );

        $media = $this->filesystem->getDirectoryRead(DirectoryList::MEDIA);
        $ids = [];
        foreach ($rows as $id => $image) {
            if ($media->isFile('catalog/product' . $image)) {
                $ids[] = (int) $id;
            }
            if (count($ids) === self::NEW_PRODUCTS) {
                break;
            }
        }

        return $ids;
    }

    /**
     * Products with a special price, a sold variant replaced by its parent.
     *
     * @return int[]
     */
    private function specialPriceProductIds(): array
    {
        $connection = $this->setup->getConnection();
        $ids = $connection->fetchCol(
            $connection->select()
                ->from($this->setup->getTable('catalog_product_entity_decimal'), 'entity_id')
                ->where('attribute_id = ?', $this->attributeId('special_price'))
                ->where('value IS NOT NULL')
        );
        if ($ids === []) {
            return [];
        }
        $parents = $connection->fetchPairs(
            $connection->select()
                ->from($this->setup->getTable('catalog_product_super_link'), ['product_id', 'parent_id'])
                ->where('product_id IN (?)', $ids)
        );

        return array_values(array_unique(array_map(fn ($id) => (int) ($parents[$id] ?? $id), $ids)));
    }

    /**
     * @param int[] $productIds
     */
    private function assign(int $categoryId, array $productIds): void
    {
        if ($productIds === [] || !$this->categoryExists($categoryId)) {
            return;
        }
        $rows = [];
        foreach (array_values($productIds) as $position => $productId) {
            $rows[] = ['category_id' => $categoryId, 'product_id' => $productId, 'position' => $position];
        }
        $this->setup->getConnection()->insertOnDuplicate(
            $this->setup->getTable('catalog_category_product'),
            $rows,
            ['position']
        );
    }

    private function categoryExists(int $categoryId): bool
    {
        $connection = $this->setup->getConnection();

        return (bool) $connection->fetchOne(
            $connection->select()
                ->from($this->setup->getTable('catalog_category_entity'), 'entity_id')
                ->where('entity_id = ?', $categoryId)
        );
    }

    private function attributeId(string $code): int
    {
        return (int) $this->eavConfig->getAttribute('catalog_product', $code)->getId();
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
