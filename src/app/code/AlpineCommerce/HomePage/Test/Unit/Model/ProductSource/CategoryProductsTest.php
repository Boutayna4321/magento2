<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Test\Unit\Model\ProductSource;

use AlpineCommerce\HomePage\Model\ProductSource\CategoryProducts;
use AlpineCommerce\HomePage\Model\ProductSource\ListingCollection;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\TestCase;

class CategoryProductsTest extends TestCase
{
    private function source(CategoryRepositoryInterface $categories): CategoryProducts
    {
        $url = $this->createMock(UrlInterface::class);
        $url->method('getUrl')->willReturn('http://shop.test/catalog/category/view/id/38/');

        return new CategoryProducts(
            $this->getMockBuilder(ListingCollection::class)->disableOriginalConstructor()->getMock(),
            $url,
            $categories,
            'winter',
            'New this winter',
            38
        );
    }

    public function testLinksToTheCategoryPageAddress(): void
    {
        $category = $this->createMock(Category::class);
        $category->method('getUrl')->willReturn('http://shop.test/what-is-new.html');
        $categories = $this->createMock(CategoryRepositoryInterface::class);
        $categories->method('get')->with(38)->willReturn($category);

        self::assertSame('http://shop.test/what-is-new.html', $this->source($categories)->getUrl());
    }

    public function testFallsBackToTheCategoryRouteWhenTheCategoryIsMissing(): void
    {
        $categories = $this->createMock(CategoryRepositoryInterface::class);
        $categories->method('get')->willThrowException(new NoSuchEntityException());

        self::assertSame('http://shop.test/catalog/category/view/id/38/', $this->source($categories)->getUrl());
    }
}
