<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Setup\Patch\Data;

use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * The home page "Shop all" link opens the winter edit category. In the demo catalog that category is a
 * static landing page (display mode PAGE) with an empty block: it now lists its products with the layered
 * navigation (anchor), under the same title as the rail. A name an admin already changed is left alone.
 */
class ShowWinterEditProducts implements DataPatchInterface
{
    private const CATEGORY = 38;

    public function __construct(
        private readonly ModuleDataSetupInterface $setup,
        private readonly EavConfig $eavConfig
    ) {
    }

    public function apply(): self
    {
        $connection = $this->setup->getConnection();
        $table = $this->setup->getTable('catalog_category_entity_varchar');
        $connection->update(
            $table,
            ['value' => 'PRODUCTS'],
            ['attribute_id = ?' => $this->attributeId('display_mode'), 'entity_id = ?' => self::CATEGORY]
        );
        $connection->update(
            $table,
            ['value' => 'New this winter'],
            [
                'attribute_id = ?' => $this->attributeId('name'),
                'entity_id = ?' => self::CATEGORY,
                'store_id = ?' => 0,
                'value = ?' => "What's New",
            ]
        );
        $connection->insertOnDuplicate(
            $this->setup->getTable('catalog_category_entity_int'),
            [['attribute_id' => $this->attributeId('is_anchor'), 'store_id' => 0, 'entity_id' => self::CATEGORY, 'value' => 1]],
            ['value']
        );

        return $this;
    }

    private function attributeId(string $code): int
    {
        return (int) $this->eavConfig->getAttribute('catalog_category', $code)->getId();
    }

    public static function getDependencies(): array
    {
        return [CurateWinterEdit::class];
    }

    public function getAliases(): array
    {
        return [];
    }
}
