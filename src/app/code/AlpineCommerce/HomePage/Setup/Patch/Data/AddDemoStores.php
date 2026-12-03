<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Demo shops for the Store Locator, so the home page store finder has something to show.
 * Skips any shop whose name already exists.
 */
class AddDemoStores implements DataPatchInterface
{
    private const TABLE = 'alphacommerce_store_locator_store';

    private const HOURS = 'Mon–Sat 10:00–19:00, Sun closed';

    private const STORES = [
        ['Paris Bastille', '12 Rue de la Roquette', 'Paris', 'Île-de-France', '75011', 'FR', '+33 1 43 55 20 10', 48.853900, 2.372100],
        ['Lyon Part-Dieu', '17 Rue du Docteur Bouchut', 'Lyon', 'Auvergne-Rhône-Alpes', '69003', 'FR', '+33 4 72 60 30 20', 45.760900, 4.856000],
        ['Annecy Vieille Ville', '4 Rue Sainte-Claire', 'Annecy', 'Auvergne-Rhône-Alpes', '74000', 'FR', '+33 4 50 45 12 30', 45.898800, 6.124400],
        ['Bruxelles Louise', '81 Avenue Louise', 'Bruxelles', 'Bruxelles-Capitale', '1050', 'BE', '+32 2 538 40 50', 50.833600, 4.357000],
        ['Genève Rive', '8 Rue du Rhône', 'Genève', 'Genève', '1204', 'CH', '+41 22 310 60 70', 46.203700, 6.148500],
        ['Lausanne Flon', '6 Voie du Chariot', 'Lausanne', 'Vaud', '1003', 'CH', '+41 21 320 80 90', 46.520900, 6.630300],
    ];

    public function __construct(private readonly ModuleDataSetupInterface $setup)
    {
    }

    public function apply(): self
    {
        $connection = $this->setup->getConnection();
        $table = $this->setup->getTable(self::TABLE);
        $existing = $connection->fetchCol($connection->select()->from($table, 'name'));

        $rows = [];
        foreach (self::STORES as [$name, $street, $city, $region, $postcode, $country, $phone, $lat, $lng]) {
            if (in_array($name, $existing, true)) {
                continue;
            }
            $rows[] = [
                'name' => $name,
                'street' => $street,
                'city' => $city,
                'region' => $region,
                'postcode' => $postcode,
                'country_id' => $country,
                'phone' => $phone,
                'latitude' => $lat,
                'longitude' => $lng,
                'opening_hours' => self::HOURS,
                'is_active' => 1,
            ];
        }
        if ($rows !== []) {
            $connection->insertMultiple($table, $rows);
        }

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
