<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Test\Unit\ViewModel;

use AlpineCommerce\HomePage\Model\CategoryProductCount;
use AlpineCommerce\HomePage\ViewModel\CategoryTiles;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Asset\Repository as AssetRepository;
use PHPUnit\Framework\TestCase;

class CategoryTilesTest extends TestCase
{
    private function tiles(array $categories): CategoryTiles
    {
        $repository = $this->createMock(CategoryRepositoryInterface::class);
        $repository->method('get')->willReturnCallback(function (int $id) use ($categories) {
            if (!isset($categories[$id])) {
                throw new NoSuchEntityException();
            }
            [$active, $url] = $categories[$id];
            $category = $this->createMock(Category::class);
            $category->method('getIsActive')->willReturn($active);
            $category->method('getUrl')->willReturn($url);
            return $category;
        });
        $assets = $this->createMock(AssetRepository::class);
        $assets->method('getUrl')->willReturnCallback(fn (string $file) => 'static/' . $file);
        $counter = $this->createMock(CategoryProductCount::class);
        $counter->method('count')->willReturnCallback(fn (Category $category) => strlen((string) $category->getUrl()));
        return new CategoryTiles($repository, $assets, $counter);
    }

    public function testTilesFollowGivenOrderAndSkipInactive(): void
    {
        $tiles = $this->tiles([4 => [true, '/bags'], 6 => [false, '/watches'], 23 => [true, '/jackets']])->getTiles([
            ['category_id' => '23', 'title' => 'Jackets', 'image' => 'images/category-jackets.webp'],
            ['category_id' => '6', 'title' => 'Watches', 'image' => 'images/category-watches.webp'],
            ['category_id' => '4', 'title' => 'Bags', 'image' => 'images/category-bags.webp'],
        ]);

        self::assertSame(['Jackets', 'Bags'], array_map('strval', array_column($tiles, 'title')));
        self::assertSame(['/jackets', '/bags'], array_column($tiles, 'url'));
        self::assertSame('static/images/category-jackets.webp', $tiles[0]['image']);
    }

    public function testATileCountsTheProductsOnSaleInItsCategory(): void
    {
        $tiles = $this->tiles([23 => [true, '/jackets']])->getTiles([
            ['category_id' => '23', 'title' => 'Jackets', 'image' => 'images/category-jackets.webp'],
        ]);

        self::assertSame(8, $tiles[0]['count']);
    }

    public function testMissingCategoryIsSkipped(): void
    {
        $tiles = $this->tiles([])->getTiles([['category_id' => '999', 'title' => 'Gone', 'image' => 'x.webp']]);
        self::assertSame([], $tiles);
    }
}
