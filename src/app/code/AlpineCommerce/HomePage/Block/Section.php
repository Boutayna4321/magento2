<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Block;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;

/**
 * Home page section: a template block that passes its view model's cache tags to the full-page cache.
 */
class Section extends Template implements IdentityInterface
{
    /**
     * @return string[]
     */
    public function getIdentities(): array
    {
        $viewModel = $this->getData('view_model');

        return $viewModel instanceof IdentityInterface ? $viewModel->getIdentities() : [];
    }
}
