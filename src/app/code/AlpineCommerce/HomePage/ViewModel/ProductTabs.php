<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\ViewModel;

use AlpineCommerce\HomePage\Model\ProductSource\ProductSourceInterface;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Phrase;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Product tabs of the home page (new, best sellers, on sale). Sources are configured in di.xml.
 */
class ProductTabs implements ArgumentInterface, IdentityInterface
{
    /** @var array<int, list<array{code: string, title: Phrase, url: string, products: ProductInterface[]}>> */
    private array $tabs = [];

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
        if (isset($this->tabs[$limit])) {
            return $this->tabs[$limit];
        }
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

        return $this->tabs[$limit] = $tabs;
    }

    /**
     * Full-page cache tags of every product shown, so saving one of them refreshes the home page.
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        $tags = [];
        foreach ($this->getTabs() as $tab) {
            foreach ($tab['products'] as $product) {
                $tags[Product::CACHE_TAG . '_' . $product->getId()] = true;
            }
        }

        return array_keys($tags);
    }
}
