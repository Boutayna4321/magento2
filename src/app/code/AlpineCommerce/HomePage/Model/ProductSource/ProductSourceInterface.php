<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Model\ProductSource;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Framework\Phrase;

/**
 * One tab of the home page product tabs.
 */
interface ProductSourceInterface
{
    public function getCode(): string;

    public function getTitle(): Phrase;

    /** Listing page that shows the whole selection, or '' when there is none. */
    public function getUrl(): string;

    /**
     * @return ProductInterface[]
     */
    public function getProducts(int $limit): array;
}
