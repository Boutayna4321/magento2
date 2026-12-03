<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Test\Unit\ViewModel;

use AlpineCommerce\Blog\Api\BlogPostRepositoryInterface;
use AlpineCommerce\Blog\Api\Data\BlogPostInterface;
use AlpineCommerce\Blog\Api\Data\BlogPostSearchResultsInterface;
use AlpineCommerce\HomePage\ViewModel\Journal;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Api\ObjectFactory;
use Magento\Framework\Api\Search\FilterGroupBuilder;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Asset\Repository as AssetRepository;
use PHPUnit\Framework\TestCase;

class JournalTest extends TestCase
{
    private ?SearchCriteriaInterface $criteria = null;

    private function post(string $title, string $urlKey, string $content = 'word', string $date = '2026-11-28 10:00:00'): BlogPostInterface
    {
        $post = $this->createMock(BlogPostInterface::class);
        $post->method('getTitle')->willReturn($title);
        $post->method('getUrlKey')->willReturn($urlKey);
        $post->method('getContent')->willReturn($content);
        $post->method('getCreatedAt')->willReturn($date);
        return $post;
    }

    private function journal(array $posts): Journal
    {
        $objectManager = $this->createMock(ObjectManagerInterface::class);
        $objectManager->method('create')->willReturnCallback(
            fn (string $type, array $arguments = []) => new $type($arguments['data'] ?? [])
        );
        $factory = new ObjectFactory($objectManager);
        $sortOrderBuilder = new SortOrderBuilder($factory);
        $filterBuilder = new FilterBuilder($factory);
        $criteriaBuilder = new SearchCriteriaBuilder(
            $factory,
            new FilterGroupBuilder($factory, $filterBuilder),
            $filterBuilder
        );
        $results = $this->createMock(BlogPostSearchResultsInterface::class);
        $results->method('getItems')->willReturn($posts);
        $repository = $this->createMock(BlogPostRepositoryInterface::class);
        $repository->method('getList')->willReturnCallback(function (SearchCriteriaInterface $c) use ($results) {
            $this->criteria = $c;
            return $results;
        });
        $url = $this->createMock(UrlInterface::class);
        $url->method('getUrl')->willReturnCallback(
            fn (string $path, ?array $params = []) => $path . '?' . http_build_query($params ?? [])
        );
        $assets = $this->createMock(AssetRepository::class);
        $assets->method('getUrl')->willReturnCallback(fn (string $file) => 'static/' . $file);
        $timezone = $this->createMock(TimezoneInterface::class);
        $timezone->method('formatDate')->willReturn('28 nov. 2026');

        return new Journal(
            $repository,
            $criteriaBuilder,
            $sortOrderBuilder,
            $url,
            $assets,
            $timezone
        );
    }

    public function testInactivePostsAreExcluded(): void
    {
        $this->journal([])->getLatestPosts();
        $filter = $this->criteria->getFilterGroups()[0]->getFilters()[0];
        self::assertSame('is_active', $filter->getField());
        self::assertSame(1, (int) $filter->getValue());
    }

    public function testNewestFirstAndLimited(): void
    {
        $this->journal([])->getLatestPosts();
        $sort = $this->criteria->getSortOrders()[0];
        self::assertSame('created_at', $sort->getField());
        self::assertSame(SortOrder::SORT_DESC, $sort->getDirection());
        self::assertSame(3, $this->criteria->getPageSize());
    }

    public function testUrlUsesUrlKey(): void
    {
        $posts = $this->journal([$this->post('T', 'choisir-sa-taille')])->getLatestPosts();
        self::assertSame('blog/index/view?url_key=choisir-sa-taille', $posts[0]['url']);
        self::assertSame('T', $posts[0]['title']);
        self::assertSame('28 nov. 2026', $posts[0]['date']);
    }

    public function testReadingTimeRoundsUpWithMinimumOne(): void
    {
        $long = '<p>' . str_repeat('mot ', 450) . '</p>';
        $posts = $this->journal([$this->post('A', 'a', $long), $this->post('B', 'b', 'dix mots seulement')])->getLatestPosts();
        self::assertSame(3, $posts[0]['minutes']);
        self::assertSame(1, $posts[1]['minutes']);
    }

    public function testImageCyclesThroughThemeImages(): void
    {
        $posts = $this->journal([$this->post('A', 'a'), $this->post('B', 'b'), $this->post('C', 'c')])->getLatestPosts();
        self::assertSame(
            ['static/images/journal-1.webp', 'static/images/journal-2.webp', 'static/images/journal-3.webp'],
            array_column($posts, 'image')
        );
    }

    public function testBlogUrl(): void
    {
        self::assertSame('blog?', $this->journal([])->getBlogUrl());
    }
}
