<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Test\Unit\Setup;

use AlpineCommerce\HomePage\Setup\Patch\Data\ListMaterialOnProductCards;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use PHPUnit\Framework\TestCase;

class ListMaterialOnProductCardsTest extends TestCase
{
    private function patch(?int $attributeId, AdapterInterface $connection): ListMaterialOnProductCards
    {
        $attribute = $this->createMock(AbstractAttribute::class);
        $attribute->method('getId')->willReturn($attributeId);
        $eavConfig = $this->createMock(EavConfig::class);
        $eavConfig->method('getAttribute')->with('catalog_product', 'material')->willReturn($attribute);
        $setup = $this->createMock(ModuleDataSetupInterface::class);
        $setup->method('getConnection')->willReturn($connection);
        $setup->method('getTable')->willReturnArgument(0);

        return new ListMaterialOnProductCards($setup, $eavConfig);
    }

    public function testMaterialIsLoadedWithProductListings(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects(self::once())->method('update')->with(
            'catalog_eav_attribute',
            ['used_in_product_listing' => 1],
            ['attribute_id = ?' => 139]
        );

        $this->patch(139, $connection)->apply();
    }

    public function testACatalogWithoutTheAttributeIsLeftAlone(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects(self::never())->method('update');

        $this->patch(null, $connection)->apply();
    }
}
