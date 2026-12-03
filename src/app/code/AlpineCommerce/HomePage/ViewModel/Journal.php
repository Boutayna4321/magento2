<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\ViewModel;

use AlpineCommerce\Blog\Api\BlogPostRepositoryInterface;
use AlpineCommerce\Blog\Api\Data\BlogPostInterface;
use IntlDateFormatter;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Asset\Repository as AssetRepository;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Latest blog posts for the home page "Journal" block.
 */
class Journal implements ArgumentInterface
{
    private const WORDS_PER_MINUTE = 200;

    /** Blog posts carry no picture: the home page gives each card one of the theme's photos. */
    private const IMAGES = ['images/journal-1.webp', 'images/journal-2.webp', 'images/journal-3.webp'];

    public function __construct(
        private readonly BlogPostRepositoryInterface $postRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly SortOrderBuilder $sortOrderBuilder,
        private readonly UrlInterface $url,
        private readonly AssetRepository $assetRepository,
        private readonly TimezoneInterface $timezone
    ) {
    }

    /**
     * @return list<array{title: string, url: string, date: string, minutes: int, image: string}>
     */
    public function getLatestPosts(int $limit = 3): array
    {
        $newestFirst = $this->sortOrderBuilder
            ->setField(BlogPostInterface::CREATED_AT)
            ->setDirection(SortOrder::SORT_DESC)
            ->create();
        $criteria = $this->searchCriteriaBuilder
            ->addFilter(BlogPostInterface::IS_ACTIVE, 1)
            ->setSortOrders([$newestFirst])
            ->setPageSize($limit)
            ->setCurrentPage(1)
            ->create();

        $rows = [];
        foreach (array_values($this->postRepository->getList($criteria)->getItems()) as $position => $post) {
            $rows[] = [
                'title' => $post->getTitle(),
                'url' => $this->url->getUrl('blog/index/view', ['url_key' => $post->getUrlKey()]),
                'date' => $this->formatDate($post->getCreatedAt()),
                'minutes' => $this->readingMinutes((string) $post->getContent()),
                'image' => $this->assetRepository->getUrl(self::IMAGES[$position % count(self::IMAGES)]),
            ];
        }

        return $rows;
    }

    public function getBlogUrl(): string
    {
        return $this->url->getUrl('blog');
    }

    private function readingMinutes(string $content): int
    {
        $words = str_word_count(strip_tags($content));

        return max(1, (int) ceil($words / self::WORDS_PER_MINUTE));
    }

    private function formatDate(?string $date): string
    {
        return $date === null || $date === '' ? '' : $this->timezone->formatDate($date, IntlDateFormatter::MEDIUM);
    }
}
