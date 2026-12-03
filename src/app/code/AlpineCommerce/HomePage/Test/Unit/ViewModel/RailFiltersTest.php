<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Test\Unit\ViewModel;

use AlpineCommerce\HomePage\Model\ProductCategoryPaths;
use AlpineCommerce\HomePage\ViewModel\RailFilters;
use Magento\Catalog\Api\Data\ProductInterface;
use PHPUnit\Framework\TestCase;

class RailFiltersTest extends TestCase
{
    private const GROUPS = [
        'women' => ['title' => 'Women', 'category_id' => '20'],
        'men' => ['title' => 'Men', 'category_id' => '11'],
    ];

    /**
     * @param array<int, list<string>> $paths category paths of each product
     */
    private function filters(array $paths, array $groups = self::GROUPS): RailFilters
    {
        $categoryPaths = $this->createMock(ProductCategoryPaths::class);
        $categoryPaths->method('forProducts')->willReturn($paths);

        return new RailFilters($categoryPaths, $groups);
    }

    /**
     * @return ProductInterface[]
     */
    private function products(int ...$ids): array
    {
        return array_map(fn (int $id) => $this->createConfiguredMock(ProductInterface::class, ['getId' => $id]), $ids);
    }

    public function testEachProductBelongsToTheGroupsWhoseCategoryContainsIt(): void
    {
        $result = $this->filters([
            1 => ['1/2/20/21/23'],
            2 => ['1/2/11/12/14', '1/2/38'],
            3 => ['1/2/3/4'],
        ])->get($this->products(1, 2, 3));

        self::assertSame(['women', 'men'], array_column($result['filters'], 'code'));
        self::assertSame('Women', (string) $result['filters'][0]['title']);
        self::assertSame([1 => ['women'], 2 => ['men'], 3 => []], $result['byProduct']);
    }

    public function testACategoryIdIsMatchedAsAWholePathSegment(): void
    {
        // Category 120 is not a child of category 20.
        $result = $this->filters([1 => ['1/2/120'], 2 => ['1/2/11'], 3 => ['1/2/20']])->get($this->products(1, 2, 3));

        self::assertSame([1 => [], 2 => ['men'], 3 => ['women']], $result['byProduct']);
    }

    public function testNoFiltersWhenFewerThanTwoGroupsHaveProducts(): void
    {
        $result = $this->filters([1 => ['1/2/20/21'], 2 => ['1/2/3']])->get($this->products(1, 2));

        self::assertSame([], $result['filters']);
    }
}
