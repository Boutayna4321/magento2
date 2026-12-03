<?php
declare(strict_types=1);

namespace AlpineCommerce\HomePage\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Demo journal articles for the Blog module, shown in the home page "Journal" block.
 * Skips any article whose URL key already exists.
 */
class AddDemoBlogPosts implements DataPatchInterface
{
    private const TABLE = 'alphacommerce_blog_post';

    private const CATEGORY_TABLE = 'alphacommerce_blog_category';

    /** "Conseils" (advice) category of the existing blog data; null when it is missing. */
    private const CATEGORY_URL_KEY = 'conseils';

    public function __construct(private readonly ModuleDataSetupInterface $setup)
    {
    }

    public function apply(): self
    {
        $connection = $this->setup->getConnection();
        $table = $this->setup->getTable(self::TABLE);
        $existing = $connection->fetchCol($connection->select()->from($table, 'url_key'));
        $categoryId = $connection->fetchOne(
            $connection->select()
                ->from($this->setup->getTable(self::CATEGORY_TABLE), 'category_id')
                ->where('url_key = ?', self::CATEGORY_URL_KEY)
        );

        $rows = [];
        foreach ($this->posts() as $post) {
            if (in_array($post['url_key'], $existing, true)) {
                continue;
            }
            $rows[] = $post + [
                'category_id' => $categoryId === false ? null : (int) $categoryId,
                'author' => 'AlpineCommerce Team',
                'sort_order' => 0,
                'is_active' => 1,
            ];
        }
        if ($rows !== []) {
            $connection->insertMultiple($table, $rows);
        }

        return $this;
    }

    /**
     * @return list<array{title: string, url_key: string, content: string, created_at: string}>
     */
    private function posts(): array
    {
        return [
            [
                'title' => 'How to fit a backpack for a full day on the trail',
                'url_key' => 'fit-a-backpack-for-a-day-hike',
                'created_at' => '2026-11-28 09:00:00',
                'content' => <<<TEXT
A well-fitted pack disappears on your back. A badly fitted one turns the last hour of a walk into a negotiation with your shoulders. The good news is that almost every modern daypack can be adjusted in five minutes, at home, before you ever reach the trailhead.

Start with the torso length, not the shoulders. Measure from the bony bump at the base of your neck down to the line between the tops of your hip bones. Most packs list the torso range they fit; if yours has an adjustable back panel, set it to that measurement first.

Load the pack the way you will carry it. Heavy items such as water, food and a stove go close to your spine and between the shoulder blades. Light, bulky things like a down jacket go at the bottom. What you need during the day — map, snacks, sunscreen — goes in the lid or the hip-belt pockets.

Now put it on and tighten the straps in order. First the hip belt: it should sit on top of your hip bones and carry most of the weight. Then the shoulder straps, just enough that they wrap your shoulders without lifting the belt. Then the load lifters, the small straps above your shoulders, pulled to roughly forty-five degrees. Finish with the sternum strap, at the height of your armpits.

Walk around the house, climb some stairs, bend down to tie a shoe. If you feel pressure on the top of the shoulders, loosen them and tighten the hip belt. If the pack sways when you turn, pull the load lifters a little more.

On the trail, adjust as the day goes on. Loosen the hip belt slightly on long climbs so you can breathe, tighten it again on the descent. A pack that fits is not set once; it is tuned as you walk.

Not sure about the size? Bring the pack you are considering to one of our stores, fill it with what you usually carry, and our team will help you set it up.
TEXT,
            ],
            [
                'title' => 'Your first outing above 2,000 metres',
                'url_key' => 'first-outing-above-2000-metres',
                'created_at' => '2026-11-21 09:00:00',
                'content' => <<<TEXT
Above two thousand metres, the mountain changes its rules. The air is thinner, the weather turns faster and the nearest shelter can be hours away. None of this should keep you down in the valley, but it should change how you prepare.

Choose a route well within your limits. Pick a marked path with a clear objective — a lake, a pass, a refuge — and a total ascent you have already managed lower down. Check the time the guidebook gives, then add a third: you will walk slower at altitude, and that is normal.

Read the forecast the evening before and again in the morning. In summer, storms often build in the early afternoon. Plan to reach your high point before noon and be on your way down when the clouds start to stack up.

Pack for the weather you might get, not the weather you see at the car park. Even on a clear day, carry a waterproof jacket, a warm mid-layer, a hat and light gloves. The temperature drops by about six degrees for every thousand metres you climb, and the wind makes it feel colder still.

Drink before you are thirsty and eat a little every hour. Altitude dulls appetite and speeds up dehydration; a headache and a heavy feeling in the legs are often just a sign that you have not had enough water.

Tell someone where you are going and when you expect to be back. Keep your phone charged, download the map for offline use and save the local mountain rescue number.

Finally, give yourself permission to turn around. The mountain will still be there next weekend. Coming home tired, happy and in time for dinner is what makes the next outing possible.
TEXT,
            ],
            [
                'title' => 'Three winter walks around Annecy',
                'url_key' => 'three-winter-walks-around-annecy',
                'created_at' => '2026-11-14 09:00:00',
                'content' => <<<TEXT
Winter does not close the mountains around Annecy; it simply changes which paths are worth taking. These three walks stay below the snowline most of the season, need no special equipment beyond good boots, and each ends with a view worth the cold fingers.

The Semnoz balcony. From the Crêt de Châtillon car park, a broad track runs along the ridge with the lake on one side and the Mont Blanc range on the other. Allow two hours for the round trip. After a fresh snowfall, rent snowshoes in Annecy and you have one of the easiest winter outings in the region.

The Taillefer forest loop. Starting from Talloires, this loop climbs gently through beech and pine to a clearing above the lake. It is sheltered from the wind, which makes it a good choice on grey days. Count two and a half hours and around four hundred metres of ascent.

The Mont Veyrier viewpoint. Shorter but steeper, the path from the Col des Contrebandiers reaches the cross above Annecy-le-Vieux in about an hour and a half. Microspikes help on the last section in January. The reward is the whole lake at your feet and, on a clear day, the Aravis covered in snow.

Whichever you choose, start late enough for the frost to soften, finish before the light goes at around five, and keep a dry layer in your bag for the walk back to the car.

Our Annecy store, a few minutes from the old town, can lend you a map and tell you which of the three is in the best condition this week.
TEXT,
            ],
        ];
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
