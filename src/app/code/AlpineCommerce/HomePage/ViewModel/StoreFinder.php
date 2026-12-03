<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\ViewModel;

use AlpineCommerce\StoreLocator\Api\Data\StoreInterface;
use AlpineCommerce\StoreLocator\Api\StoreRepositoryInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Normalizer;

/**
 * Active stores for the home page store finder, shaped for display and client-side search.
 */
class StoreFinder implements ArgumentInterface
{
    public function __construct(
        private readonly StoreRepositoryInterface $storeRepository,
        private readonly UrlInterface $url
    ) {
    }

    /**
     * @param int $limit 0 keeps every store
     * @return list<array{name: string, address: string, hours: string, search: string}>
     */
    public function getStores(int $limit = 0): array
    {
        $stores = array_values($this->storeRepository->getActiveStores());
        // Stores with opening hours first, so the finder leads with complete information; order kept otherwise.
        $complete = array_filter($stores, fn (StoreInterface $store): bool => (string) $store->getOpeningHours() !== '');
        $stores = array_merge($complete, array_diff_key($stores, $complete));
        if ($limit > 0) {
            $stores = array_slice($stores, 0, $limit);
        }

        return array_map(fn (StoreInterface $store): array => $this->toRow($store), $stores);
    }

    public function getAllStoresUrl(): string
    {
        return $this->url->getUrl('store-locator');
    }

    /**
     * @return array{name: string, address: string, hours: string, search: string}
     */
    private function toRow(StoreInterface $store): array
    {
        $name = $store->getName();
        $city = (string) $store->getCity();
        $postcode = (string) $store->getPostcode();
        $locality = trim($postcode . ' ' . $city);
        $address = implode(', ', array_filter([(string) $store->getStreet(), $locality], 'strlen'));

        return [
            'name' => $name,
            'address' => $address,
            'hours' => (string) $store->getOpeningHours(),
            'search' => $this->fold(implode(' ', array_filter([$name, $city, $postcode], 'strlen'))),
        ];
    }

    /**
     * Lower case without accents, so "geneve" finds "Genève". Mirrored in the finder's JavaScript.
     */
    private function fold(string $text): string
    {
        $decomposed = Normalizer::normalize($text, Normalizer::FORM_D);
        $withoutMarks = preg_replace('/\p{Mn}+/u', '', $decomposed === false ? $text : $decomposed);

        return mb_strtolower((string) $withoutMarks);
    }
}
