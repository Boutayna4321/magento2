<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Test\Unit\Setup;

use AlpineCommerce\HomePage\Setup\Patch\Data\ShowWinterEditProducts;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use PHPUnit\Framework\TestCase;

class ShowWinterEditProductsTest extends TestCase
{
    public function testTheCategoryListsItsProductsWithFiltersUnderTheRailTitle(): void
    {
        $attributes = ['display_mode' => 61, 'name' => 45, 'is_anchor' => 54];
        $eavConfig = $this->createMock(EavConfig::class);
        $eavConfig->method('getAttribute')->willReturnCallback(function (string $type, string $code) use ($attributes) {
            $attribute = $this->createMock(AbstractAttribute::class);
            $attribute->method('getId')->willReturn($attributes[$code]);
            return $attribute;
        });
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects(self::exactly(2))->method('update')->willReturnCallback(
            function (string $table, array $values, array $where): int {
                self::assertSame('catalog_category_entity_varchar', $table);
                if ($where['attribute_id = ?'] === 61) {
                    self::assertSame(['value' => 'PRODUCTS'], $values);
                    self::assertSame(['attribute_id = ?' => 61, 'entity_id = ?' => 38], $where);
                } else {
                    self::assertSame(['value' => 'New this winter'], $values);
                    self::assertSame(
                        ['attribute_id = ?' => 45, 'entity_id = ?' => 38, 'store_id = ?' => 0, 'value = ?' => "What's New"],
                        $where
                    );
                }
                return 1;
            }
        );
        // Anchor: the layered navigation (size, colour, price) appears beside the products.
        $connection->expects(self::once())->method('insertOnDuplicate')->with(
            'catalog_category_entity_int',
            [['attribute_id' => 54, 'store_id' => 0, 'entity_id' => 38, 'value' => 1]],
            ['value']
        );
        $setup = $this->createMock(ModuleDataSetupInterface::class);
        $setup->method('getConnection')->willReturn($connection);
        $setup->method('getTable')->willReturnArgument(0);

        (new ShowWinterEditProducts($setup, $eavConfig))->apply();
    }
}
