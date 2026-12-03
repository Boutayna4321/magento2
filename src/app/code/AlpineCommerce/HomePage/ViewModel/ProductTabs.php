<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\ViewModel;

use AlpineCommerce\HomePage\Model\ProductSource\ProductSourceInterface;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Framework\Phrase;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Product tabs of the home page (new, best sellers, on sale). Sources are configured in di.xml.
 */
class ProductTabs implements ArgumentInterface
{
    /**
     * @param ProductSourceInterface[] $sources
     */
    public function __construct(private readonly array $sources = [])
    {
    }

    /**
     * Tabs in configured order; a tab without products is left out.
     *
     * @return list<array{code: string, title: Phrase, url: string, products: ProductInterface[]}>
     */
    public function getTabs(int $limit = 8): array
    {
        $tabs = [];
        foreach ($this->sources as $source) {
            $products = $source->getProducts($limit);
            if ($products === []) {
                continue;
            }
            $tabs[] = [
                'code' => $source->getCode(),
                'title' => $source->getTitle(),
                'url' => $source->getUrl(),
                'products' => $products,
            ];
        }

        return $tabs;
    }
}
