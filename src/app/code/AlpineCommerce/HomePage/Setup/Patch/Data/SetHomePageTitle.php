<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Browser title of the home page: the brand instead of Magento's default "Home Page". A title an admin
 * already changed is left alone.
 */
class SetHomePageTitle implements DataPatchInterface
{
    private const TITLE = 'Cordée — Mountain clothing and packs';

    public function __construct(private readonly ModuleDataSetupInterface $setup)
    {
    }

    public function apply(): self
    {
        $this->setup->getConnection()->update(
            $this->setup->getTable('cms_page'),
            ['title' => self::TITLE, 'meta_title' => self::TITLE],
            ['identifier = ?' => 'home', 'title = ?' => 'Home Page']
        );

        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
