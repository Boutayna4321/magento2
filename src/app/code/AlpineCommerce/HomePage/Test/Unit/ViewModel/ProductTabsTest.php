<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Test\Unit\ViewModel;

use AlpineCommerce\HomePage\Model\ProductSource\ProductSourceInterface;
use AlpineCommerce\HomePage\ViewModel\ProductTabs;
use Magento\Catalog\Api\Data\ProductInterface;
use PHPUnit\Framework\TestCase;

class ProductTabsTest extends TestCase
{
    /** @var array<string, int> */
    private array $requestedLimits = [];

    private function source(string $code, int $count): ProductSourceInterface
    {
        $source = $this->createMock(ProductSourceInterface::class);
        $source->method('getCode')->willReturn($code);
        $source->method('getTitle')->willReturn(__(ucfirst($code)));
        $source->method('getUrl')->willReturn('/' . $code);
        $source->method('getProducts')->willReturnCallback(function (int $limit) use ($code, $count) {
            $this->requestedLimits[$code] = $limit;
            return array_fill(0, min($count, $limit), $this->createMock(ProductInterface::class));
        });
        return $source;
    }

    public function testEmptyTabsAreDropped(): void
    {
        $tabs = (new ProductTabs([
            'new' => $this->source('new', 8),
            'bestsellers' => $this->source('bestsellers', 5),
            'sale' => $this->source('sale', 0),
        ]))->getTabs();

        self::assertSame(['new', 'bestsellers'], array_column($tabs, 'code'));
        self::assertSame('/new', $tabs[0]['url']);
        self::assertCount(8, $tabs[0]['products']);
    }

    public function testTabsUseLimit(): void
    {
        (new ProductTabs(['new' => $this->source('new', 20)]))->getTabs(4);
        self::assertSame(['new' => 4], $this->requestedLimits);
    }

    public function testIdentitiesTagEveryProductShownSoSavingOneRefreshesThePage(): void
    {
        $product = fn (int $id) => $this->createConfiguredMock(ProductInterface::class, ['getId' => $id]);
        $source = function (string $code, array $products): ProductSourceInterface {
            $source = $this->createMock(ProductSourceInterface::class);
            $source->method('getCode')->willReturn($code);
            $source->method('getProducts')->willReturn($products);
            return $source;
        };
        $tabs = new ProductTabs([
            'new' => $source('new', [$product(7), $product(9)]),
            'sale' => $source('sale', [$product(9), $product(12)]),
        ]);

        self::assertSame(['cat_p_7', 'cat_p_9', 'cat_p_12'], $tabs->getIdentities());
    }

    public function testHomeBlockExposesItsViewModelIdentities(): void
    {
        $viewModel = $this->createMock(ProductTabs::class);
        $viewModel->method('getIdentities')->willReturn(['cat_p_7']);
        $block = (new \Magento\Framework\TestFramework\Unit\Helper\ObjectManager($this))
            ->getObject(\AlpineCommerce\HomePage\Block\Section::class, ['data' => ['view_model' => $viewModel]]);

        self::assertSame(['cat_p_7'], $block->getIdentities());
    }
}
