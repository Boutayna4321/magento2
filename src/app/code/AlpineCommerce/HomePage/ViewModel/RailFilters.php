<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\ViewModel;

use AlpineCommerce\HomePage\Model\ProductCategoryPaths;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Framework\Phrase;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Filter buttons of a product rail (Women, Men): a product belongs to a group when one of its
 * categories sits under the group's category. Groups come from the layout.
 */
class RailFilters implements ArgumentInterface
{
    /**
     * @param array<string, array{title: string, category_id: string|int}> $groups
     */
    public function __construct(
        private readonly ProductCategoryPaths $categoryPaths,
        private readonly array $groups = []
    ) {
    }

    /**
     * Filters that have products, and the groups of each product. No filters when fewer than two
     * groups have products: one button would filter nothing.
     *
     * @param ProductInterface[] $products
     * @return array{filters: list<array{code: string, title: Phrase}>, byProduct: array<int, list<string>>}
     */
    public function get(array $products): array
    {
        $ids = array_map(static fn (ProductInterface $product): int => (int) $product->getId(), $products);
        $paths = $this->categoryPaths->forProducts($ids);

        $byProduct = [];
        $used = [];
        foreach ($ids as $id) {
            $byProduct[$id] = [];
            foreach ($this->groups as $code => $group) {
                if ($this->isUnder($paths[$id] ?? [], (int) $group['category_id'])) {
                    $byProduct[$id][] = (string) $code;
                    $used[$code] = true;
                }
            }
        }

        $filters = [];
        foreach ($this->groups as $code => $group) {
            if (isset($used[$code])) {
                $filters[] = ['code' => (string) $code, 'title' => __($group['title'])];
            }
        }

        return ['filters' => count($filters) > 1 ? $filters : [], 'byProduct' => $byProduct];
    }

    /**
     * @param string[] $paths
     */
    private function isUnder(array $paths, int $categoryId): bool
    {
        foreach ($paths as $path) {
            if (in_array((string) $categoryId, explode('/', $path), true)) {
                return true;
            }
        }

        return false;
    }
}
