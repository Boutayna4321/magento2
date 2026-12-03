<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * "What's New" becomes the winter edit shown on the home page: outdoor jackets, fleeces and packs from the
 * demo catalog, in a muted palette and in this order. Unknown SKUs are skipped; without the category or any
 * of the products nothing changes. Run `bin/magento indexer:reindex` afterwards when indexers are on schedule.
 */
class CurateWinterEdit implements DataPatchInterface
{
    private const WHATS_NEW_CATEGORY = 38;

    private const EDIT = [
        'MJ03', // Montana Wind Jacket
        'WJ05', // Riona Full Zip Jacket
        'MH08', // Oslo Trek Hoodie
        '24-MB03', // Crown Summit Backpack
        'MJ11', // Typhon Performance Fleece-lined Jacket
        'WH12', // Circe Hooded Ice Fleece
        'MJ04', // Kenobi Trail Jacket
        '24-WB07', // Overnight Duffle
        'WH10', // Helena Hooded Fleece
        'MH02', // Teton Pullover Hoodie
        'WJ08', // Adrienne Trek Jacket
        '24-MB02', // Fusion Backpack
    ];

    public function __construct(private readonly ModuleDataSetupInterface $setup)
    {
    }

    public function apply(): self
    {
        $connection = $this->setup->getConnection();
        $table = $this->setup->getTable('catalog_category_product');
        $categoryExists = $connection->fetchOne(
            $connection->select()
                ->from($this->setup->getTable('catalog_category_entity'), 'entity_id')
                ->where('entity_id = ?', self::WHATS_NEW_CATEGORY)
        );
        $idsBySku = $connection->fetchPairs(
            $connection->select()
                ->from($this->setup->getTable('catalog_product_entity'), ['sku', 'entity_id'])
                ->where('sku IN (?)', self::EDIT)
        );
        if (!$categoryExists || $idsBySku === []) {
            return $this;
        }

        $rows = [];
        foreach (self::EDIT as $sku) {
            if (isset($idsBySku[$sku])) {
                $rows[] = [
                    'category_id' => self::WHATS_NEW_CATEGORY,
                    'product_id' => (int) $idsBySku[$sku],
                    'position' => count($rows),
                ];
            }
        }
        $connection->delete($table, ['category_id = ?' => self::WHATS_NEW_CATEGORY]);
        $connection->insertMultiple($table, $rows);

        return $this;
    }

    public static function getDependencies(): array
    {
        return [CurateHomeCatalog::class];
    }

    public function getAliases(): array
    {
        return [];
    }
}
