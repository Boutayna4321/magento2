<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\ViewModel;

use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use Magento\Framework\View\Asset\Repository as AssetRepository;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Category tiles of the home page. Titles and pictures come from the layout; the category gives the link.
 */
class CategoryTiles implements ArgumentInterface
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly AssetRepository $assetRepository
    ) {
    }

    /**
     * @param array<int|string, array{category_id: string|int, title: string, image: string}> $tiles
     * @return list<array{title: Phrase, url: string, image: string}>
     */
    public function getTiles(array $tiles): array
    {
        $result = [];
        foreach ($tiles as $tile) {
            try {
                /** @var Category $category */
                $category = $this->categoryRepository->get((int) $tile['category_id']);
            } catch (NoSuchEntityException) {
                continue;
            }
            if (!$category->getIsActive()) {
                continue;
            }
            $result[] = [
                'title' => __($tile['title']),
                'url' => (string) $category->getUrl(),
                'image' => $this->assetRepository->getUrl($tile['image']),
            ];
        }

        return $result;
    }
}
