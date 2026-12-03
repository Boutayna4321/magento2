<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Setup\Patch\Data;

use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Product cards show the material under the name ("Nylon, Polyester"): the attribute is loaded with
 * every product listing. A catalog without the attribute (no demo data) is left alone.
 */
class ListMaterialOnProductCards implements DataPatchInterface
{
    public function __construct(
        private readonly ModuleDataSetupInterface $setup,
        private readonly EavConfig $eavConfig
    ) {
    }

    public function apply(): self
    {
        $attributeId = (int) $this->eavConfig->getAttribute('catalog_product', 'material')->getId();
        if ($attributeId === 0) {
            return $this;
        }
        $this->setup->getConnection()->update(
            $this->setup->getTable('catalog_eav_attribute'),
            ['used_in_product_listing' => 1],
            ['attribute_id = ?' => $attributeId]
        );

        return $this;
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
