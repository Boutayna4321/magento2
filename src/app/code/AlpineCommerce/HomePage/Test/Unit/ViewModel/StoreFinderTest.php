<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Test\Unit\ViewModel;

use AlpineCommerce\HomePage\ViewModel\StoreFinder;
use AlpineCommerce\StoreLocator\Api\Data\StoreInterface;
use AlpineCommerce\StoreLocator\Api\StoreRepositoryInterface;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\TestCase;

class StoreFinderTest extends TestCase
{
    private function store(string $name, string $street, string $postcode, string $city, ?string $hours = null): StoreInterface
    {
        $store = $this->createMock(StoreInterface::class);
        $store->method('getName')->willReturn($name);
        $store->method('getStreet')->willReturn($street);
        $store->method('getPostcode')->willReturn($postcode);
        $store->method('getCity')->willReturn($city);
        $store->method('getOpeningHours')->willReturn($hours);
        return $store;
    }

    private function finder(array $stores): StoreFinder
    {
        $repository = $this->createMock(StoreRepositoryInterface::class);
        $repository->method('getActiveStores')->willReturn($stores);
        $url = $this->createMock(UrlInterface::class);
        $url->method('getUrl')->willReturnCallback(fn (string $path) => 'http://shop/' . $path);
        return new StoreFinder($repository, $url);
    }

    public function testStoresAreMappedForDisplay(): void
    {
        $stores = $this->finder([
            $this->store('Paris Bastille', '12 rue de la Roquette', '75011', 'Paris', 'Mon-Sat 10-19'),
        ])->getStores();

        self::assertSame('Paris Bastille', $stores[0]['name']);
        self::assertSame('12 rue de la Roquette, 75011 Paris', $stores[0]['address']);
        self::assertSame('Mon-Sat 10-19', $stores[0]['hours']);
    }

    public function testMissingHoursGiveEmptyString(): void
    {
        $stores = $this->finder([$this->store('A', 's', '1', 'c')])->getStores();
        self::assertSame('', $stores[0]['hours']);
    }

    public function testSearchTextIsAccentAndCaseFolded(): void
    {
        $stores = $this->finder([$this->store('Genève Rive', '8 rue du Rhône', '1204', 'Genève')])->getStores();
        self::assertSame('geneve rive geneve 1204', $stores[0]['search']);
    }

    public function testNoActiveStoresGivesEmptyList(): void
    {
        self::assertSame([], $this->finder([])->getStores());
    }

    public function testLimitKeepsFirstStores(): void
    {
        $stores = $this->finder([
            $this->store('A', 's', '1', 'c'),
            $this->store('B', 's', '1', 'c'),
            $this->store('C', 's', '1', 'c'),
        ])->getStores(2);
        self::assertSame(['A', 'B'], array_column($stores, 'name'));
    }

    public function testStoresWithOpeningHoursComeFirstInTheirOriginalOrder(): void
    {
        $rows = $this->finder([
            $this->store('Casablanca Main', '5 Rue Hassan II', '20000', 'Casablanca'),
            $this->store('Paris Bastille', '12 Rue de la Roquette', '75011', 'Paris', 'Mon–Sat 10:00–19:00'),
            $this->store('Lyon Part-Dieu', '17 Rue du Docteur Bouchut', '69003', 'Lyon', 'Mon–Sat 10:00–19:00'),
        ])->getStores(2);

        self::assertSame(['Paris Bastille', 'Lyon Part-Dieu'], array_column($rows, 'name'));
    }

    public function testAllStoresUrlPointsToStoreLocator(): void
    {
        self::assertSame('http://shop/store-locator', $this->finder([])->getAllStoresUrl());
    }
}
