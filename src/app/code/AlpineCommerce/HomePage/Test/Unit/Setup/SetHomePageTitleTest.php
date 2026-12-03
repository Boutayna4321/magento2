<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Test\Unit\Setup;

use AlpineCommerce\HomePage\Setup\Patch\Data\SetHomePageTitle;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use PHPUnit\Framework\TestCase;

class SetHomePageTitleTest extends TestCase
{
    public function testHomeCmsPageGetsTheBrandTitleInsteadOfMagentosDefault(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects(self::once())->method('update')->with(
            'cms_page',
            ['title' => 'Cordée — Mountain clothing and packs', 'meta_title' => 'Cordée — Mountain clothing and packs'],
            ['identifier = ?' => 'home', 'title = ?' => 'Home Page']
        );
        $setup = $this->createMock(ModuleDataSetupInterface::class);
        $setup->method('getConnection')->willReturn($connection);
        $setup->method('getTable')->willReturnArgument(0);

        (new SetHomePageTitle($setup))->apply();
    }
}
