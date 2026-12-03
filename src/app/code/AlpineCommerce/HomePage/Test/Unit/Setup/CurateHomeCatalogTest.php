<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Test\Unit\Setup;

use AlpineCommerce\HomePage\Setup\Patch\Data\CurateHomeCatalog;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Filesystem;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use PHPUnit\Framework\TestCase;

class CurateHomeCatalogTest extends TestCase
{
    /**
     * @param bool $categoriesExist whether categories 37 and 38 are in catalog_category_entity
     * @return array{CurateHomeCatalog, AdapterInterface&\PHPUnit\Framework\MockObject\MockObject}
     */
    private function patch(bool $categoriesExist): array
    {
        $select = $this->createMock(Select::class);
        foreach (['from', 'join', 'where', 'order'] as $method) {
            $select->method($method)->willReturnSelf();
        }
        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchCol')->willReturn(['5']);
        $connection->method('fetchPairs')->willReturn([]);
        $connection->method('fetchOne')->willReturn($categoriesExist ? '1' : false);

        $setup = $this->createMock(ModuleDataSetupInterface::class);
        $setup->method('getConnection')->willReturn($connection);
        $setup->method('getTable')->willReturnArgument(0);

        $attribute = $this->createMock(AbstractAttribute::class);
        $attribute->method('getId')->willReturn(1);
        $eav = $this->createMock(EavConfig::class);
        $eav->method('getAttribute')->willReturn($attribute);

        return [new CurateHomeCatalog($setup, $eav, $this->createMock(Filesystem::class)), $connection];
    }

    public function testMissingCategoriesAreSkippedInsteadOfBreakingTheInstall(): void
    {
        [$patch, $connection] = $this->patch(false);
        $connection->expects(self::never())->method('insertOnDuplicate');

        $patch->apply();
    }

    public function testExistingSaleCategoryReceivesSpecialPriceProducts(): void
    {
        [$patch, $connection] = $this->patch(true);
        $connection->expects(self::once())->method('insertOnDuplicate')
            ->with('catalog_category_product', [['category_id' => 37, 'product_id' => 5, 'position' => 0]], ['position']);

        $patch->apply();
    }
}
