<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Test\Unit\Setup;

use AlpineCommerce\HomePage\Setup\Patch\Data\CurateWinterEdit;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CurateWinterEditTest extends TestCase
{
    /**
     * @param array<string, string> $idsBySku what catalog_product_entity returns
     * @return array{CurateWinterEdit, AdapterInterface&MockObject}
     */
    private function patch(array $idsBySku, bool $categoryExists = true): array
    {
        $select = $this->createMock(Select::class);
        foreach (['from', 'where'] as $method) {
            $select->method($method)->willReturnSelf();
        }
        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchPairs')->willReturn($idsBySku);
        $connection->method('fetchOne')->willReturn($categoryExists ? '38' : false);
        $setup = $this->createMock(ModuleDataSetupInterface::class);
        $setup->method('getConnection')->willReturn($connection);
        $setup->method('getTable')->willReturnArgument(0);

        return [new CurateWinterEdit($setup), $connection];
    }

    public function testWhatsNewIsReplacedByTheEditInItsOrder(): void
    {
        // Returned in database order; the edit keeps its own order and skips SKUs that do not exist.
        [$patch, $connection] = $this->patch(['MH08' => '174', 'MJ03' => '414', 'WJ05' => '1284']);
        $connection->expects(self::once())->method('delete')
            ->with('catalog_category_product', ['category_id = ?' => 38]);
        $connection->expects(self::once())->method('insertMultiple')->with('catalog_category_product', [
            ['category_id' => 38, 'product_id' => 414, 'position' => 0],
            ['category_id' => 38, 'product_id' => 1284, 'position' => 1],
            ['category_id' => 38, 'product_id' => 174, 'position' => 2],
        ]);

        $patch->apply();
    }

    public function testNothingChangesWithoutTheCategoryOrTheProducts(): void
    {
        foreach ([[['MJ03' => '414'], false], [[], true]] as [$ids, $categoryExists]) {
            [$patch, $connection] = $this->patch($ids, $categoryExists);
            $connection->expects(self::never())->method('delete');
            $connection->expects(self::never())->method('insertMultiple');
            $patch->apply();
        }
    }
}
