<?php

namespace App\Services;

use App\Core\Database;

/**
 * ImageService — assigns real Unsplash images to products
 * based on product name keyword matching + category fallback.
 *
 * All photo IDs are stable permanent Unsplash asset IDs.
 * No API key required. URL format:
 *   https://images.unsplash.com/photo-{ID}?w=400&h=300&fit=crop&auto=format&q=80
 */
class ImageService
{
    private const BASE   = 'https://images.unsplash.com/photo-';
    private const PARAMS = '?w=400&h=300&fit=crop&auto=format&q=80';

    // ── Keyword → Unsplash photo ID ───────────────────────────────────────
    private const KEYWORDS = [
        'all purpose flour'    => '1574323347809-9df1e2c2b820',
        'whole wheat flour'    => '1574323347809-9df1e2c2b820',
        'baking powder'        => '1556909114-f6e7ad7d3136',
        'cocoa powder'         => '1511381939415-e44b7ef5d2d0',
        'vanilla essence'      => '1624953587687-ace2aebd10c9',
        'baking soda'          => '1556909114-f6e7ad7d3136',
        'castor sugar'         => '1558618666-fcd25c85cd64',
        'icing sugar'          => '1558618666-fcd25c85cd64',
        'cake mix'             => '1578985545062-69928b1d9587',
        'bread mix'            => '1509440159596-0249088772ff',
        'muffin mix'           => '1558401391-7d4e3e7a1faa',
        'pancake mix'          => '1567620905732-2d1ec7ab7445',
        'brownie mix'          => '1606313564200-e75d5e394746',
        'cookie mix'           => '1499636757239-c8a3d8e09561',
        'corn flour'           => '1574323347809-9df1e2c2b820',
        'rice flour'           => '1574323347809-9df1e2c2b820',
        'almond flour'         => '1508061253366-f7da158b6d46',
        'coconut flour'        => '1560184897-ae8462bc9bc2',
        'whole wheat bread'    => '1509440159596-0249088772ff',
        'white sandwich bread' => '1509440159596-0249088772ff',
        'multigrain bread'     => '1509440159596-0249088772ff',
        'brown bread'          => '1509440159596-0249088772ff',
        'sourdough'            => '1585478125049-9fa3f854b8ef',
        'burger buns'          => '1568901346375-23c9450c58cd',
        'garlic bread'         => '1504674900247-0877df9cc836',
        'bread sticks'         => '1509440159596-0249088772ff',
        'pita bread'           => '1509440159596-0249088772ff',
        'naan'                 => '1574653853027-5382a3d23a15',
        'tortilla'             => '1551782045-0b9c69c3e28b',
        'paratha'              => '1574653853027-5382a3d23a15',
        'roti'                 => '1574653853027-5382a3d23a15',
        'bread rusks'          => '1509440159596-0249088772ff',
        'tomato puree'         => '1546548970-71785318a17b',
        'chickpea'             => '1536304929831-ee1ca9d44906',
        'kidney beans'         => '1611731587546-360b2e35be87',
        'black beans'          => '1611731587546-360b2e35be87',
        'sweet corn'           => '1601593346740-461b21b85f7a',
        'tuna'                 => '1559847274-88b16f346f16',
        'sardines'             => '1559847274-88b16f346f16',
        'salmon'               => '1467003909585-2f8a72700288',
        'mushroom'             => '1504545102780-26b9add6e9e9',
        'pineapple'            => '1568702846914-96b305d2aaeb',
        'peaches'              => '1528975604071-b4dc52a2d18c',
        'jackfruit'            => '1584568694244-14fbdf83bd30',
        'coconut milk'         => '1560184897-ae8462bc9bc2',
        'tomato sauce'         => '1546548970-71785318a17b',
        'baked beans'          => '1536304929831-ee1ca9d44906',
        'chicken breast'       => '1604503468958-0c473f6a1696',
        'chicken thighs'       => '1604503468958-0c473f6a1696',
        'chicken wings'        => '1527477396000-e27163b481c2',
        'chicken drumsticks'   => '1527477396000-e27163b481c2',
        'chicken'              => '1604503468958-0c473f6a1696',
        'mutton'               => '1529692236671-f1f6cf9683ba',
        'lamb'                 => '1529692236671-f1f6cf9683ba',
        'pork'                 => '1529692236671-f1f6cf9683ba',
        'turkey'               => '1604503468958-0c473f6a1696',
        'sausage'              => '1529692236671-f1f6cf9683ba',
        'salami'               => '1529692236671-f1f6cf9683ba',
        'prawns'               => '1559847274-88b16f346f16',
        'fish fillet'          => '1559847274-88b16f346f16',
        'fish'                 => '1559847274-88b16f346f16',
        'crab'                 => '1559847274-88b16f346f16',
        'lobster'              => '1559847274-88b16f346f16',
        'squid'                => '1559847274-88b16f346f16',
        'dishwash'             => '1585771724684-38269d6639fd',
        'floor cleaner'        => '1585771724684-38269d6639fd',
        'toilet cleaner'       => '1585771724684-38269d6639fd',
        'glass cleaner'        => '1585771724684-38269d6639fd',
        'laundry detergent'    => '1610557892470-55d9cdc4c0f0',
        'fabric softener'      => '1610557892470-55d9cdc4c0f0',
        'stain remover'        => '1585771724684-38269d6639fd',
        'cleaner'              => '1585771724684-38269d6639fd',
        'cola'                 => '1527960669566-f882894a01da',
        'lemon soda'           => '1544145945-f90425340c7e',
        'mango juice'          => '1546173159-435e3d24047a',
        'apple juice'          => '1576673442511-7e39b6545c87',
        'coconut water'        => '1560184897-ae8462bc9bc2',
        'energy drink'         => '1527960669566-f882894a01da',
        'iced tea'             => '1544145945-f90425340c7e',
        'grape juice'          => '1528975604071-b4dc52a2d18c',
        'pomegranate juice'    => '1567306226416-28f0efdc88ce',
        'whisky'               => '1527960669566-f882894a01da',
        'rum'                  => '1527960669566-f882894a01da',
        'gin'                  => '1527960669566-f882894a01da',
        'vodka'                => '1527960669566-f882894a01da',
        'beer'                 => '1527960669566-f882894a01da',
        'wine'                 => '1474722883778-792e7fb88c70',
        'tequila'              => '1527960669566-f882894a01da',
        'milk'                 => '1550583724-b9c4ef07fd0e',
        'curd'                 => '1488477181723-8a87deb8a8e8',
        'yogurt'               => '1488477181723-8a87deb8a8e8',
        'paneer'               => '1631452180519-462f0a5c9049',
        'butter'               => '1558642452-9d2a7deb7f62',
        'ghee'                 => '1631452180519-462f0a5c9049',
        'cheese'               => '1486297678162-eb2a19b0a32d',
        'cream'                => '1550583724-b9c4ef07fd0e',
        'lassi'                => '1550583724-b9c4ef07fd0e',
        'cornflakes'           => '1539252554453-80ab65aced4a',
        'muesli'               => '1579722820308-86e96a1fa2f6',
        'oats'                 => '1489657780376-e0d8630c4bd3',
        'granola'              => '1579722820308-86e96a1fa2f6',
        'bran flakes'          => '1539252554453-80ab65aced4a',
        'cereal'               => '1539252554453-80ab65aced4a',
        'porridge'             => '1489657780376-e0d8630c4bd3',
        'basmati rice'         => '1536304929831-ee1ca9d44906',
        'brown rice'           => '1536304929831-ee1ca9d44906',
        'rice'                 => '1536304929831-ee1ca9d44906',
        'quinoa'               => '1574323347809-9df1e2c2b820',
        'couscous'             => '1556909114-f6e7ad7d3136',
        'pasta'                => '1556761175-4b46db7918ab',
        'spaghetti'            => '1556761175-4b46db7918ab',
        'noodles'              => '1569718212165-3a8278d5f624',
        'urad dal'             => '1536304929831-ee1ca9d44906',
        'moong dal'            => '1536304929831-ee1ca9d44906',
        'chana dal'            => '1536304929831-ee1ca9d44906',
        'toor dal'             => '1536304929831-ee1ca9d44906',
        'masoor dal'           => '1536304929831-ee1ca9d44906',
        'rajma'                => '1611731587546-360b2e35be87',
        'dal'                  => '1536304929831-ee1ca9d44906',
        'potato chips'         => '1568901346375-23c9450c58cd',
        'chips'                => '1568901346375-23c9450c58cd',
        'popcorn'              => '1578849278619-5f399f9f8e84',
        'crackers'             => '1499636757239-c8a3d8e09561',
        'nuts'                 => '1508061253366-f7da158b6d46',
        'peanuts'              => '1508061253366-f7da158b6d46',
        'almonds'              => '1508061253366-f7da158b6d46',
        'trail mix'            => '1508061253366-f7da158b6d46',
        'frozen'               => '1569718212165-3a8278d5f624',
        'ice cream'            => '1501443762994-f02741a2e1af',
        'pizza'                => '1513104890138-7c749659a591',
        'samosa'               => '1563245372-f21724e3856d',
        'momos'                => '1563245372-f21724e3856d',
        'tomato'               => '1546548970-71785318a17b',
        'banana'               => '1571771894821-ce9b6c11b08e',
        'mango'                => '1546173159-435e3d24047a',
        'orange'               => '1568702846914-96b305d2aaeb',
        'apple'                => '1576673442511-7e39b6545c87',
        'spinach'              => '1540420773420-3964c2e5a20e',
        'broccoli'             => '1628773822503-e94c0b5740fd',
        'carrot'               => '1540420773420-3964c2e5a20e',
        'vegetables'           => '1540420773420-3964c2e5a20e',
        'fruits'               => '1490474504059-bf2db5ab2348',
        'antiseptic'           => '1584308666744-b4c65a070a73',
        'sanitizer'            => '1584308666744-b4c65a070a73',
        'face wash'            => '1556909114-f6e7ad7d3136',
        'body lotion'          => '1556909114-f6e7ad7d3136',
        'shampoo'              => '1556909114-f6e7ad7d3136',
        'toothpaste'           => '1556909114-f6e7ad7d3136',
        'soap'                 => '1556909114-f6e7ad7d3136',
        'sunscreen'            => '1556909114-f6e7ad7d3136',
        'vitamin'              => '1584308666744-b4c65a070a73',
        'honey'                => '1558180015-1a78e48ee2e4',
        'jam'                  => '1558180015-1a78e48ee2e4',
        'peanut butter'        => '1558180015-1a78e48ee2e4',
        'chocolate'            => '1606313564200-e75d5e394746',
        'coffee'               => '1514228742587-6b1558fcca3d',
        'tea'                  => '1544145945-f90425340c7e',
        'green tea'            => '1544145945-f90425340c7e',
        'dry fruits'           => '1508061253366-f7da158b6d46',
    ];

    // ── Category fallback photo IDs ───────────────────────────────────────
    private const CATEGORY_FALLBACKS = [
        'Fruits & Vegetables'        => '1540420773420-3964c2e5a20e',
        'Dairy & Breakfast'          => '1550583724-b9c4ef07fd0e',
        'Snacks & Munchies'          => '1568901346375-23c9450c58cd',
        'Cold Drinks & Juices'       => '1527960669566-f882894a01da',
        'Instant & Frozen Food'      => '1569718212165-3a8278d5f624',
        'Baking & Cooking'           => '1574323347809-9df1e2c2b820',
        'Bakery & Breads'            => '1509440159596-0249088772ff',
        'Canned & Packaged Foods'    => '1611731587546-360b2e35be87',
        'Atta, Rice & Dal'           => '1536304929831-ee1ca9d44906',
        'Chicken, Meat & Fish'       => '1604503468958-0c473f6a1696',
        'Personal Care'              => '1556909114-f6e7ad7d3136',
        'Cleaning Essentials'        => '1585771724684-38269d6639fd',
        'Grocery Essentials'         => '1585771724684-38269d6639fd',
        'Tea, Coffee & Health Drinks'=> '1514228742587-6b1558fcca3d',
        'Sweet Cravings'             => '1606313564200-e75d5e394746',
        'Masala & Dry Fruits'        => '1508061253366-f7da158b6d46',
        'Sauces & Spreads'           => '1558180015-1a78e48ee2e4',
        'Organic & Premium'          => '1508061253366-f7da158b6d46',
        'Baby Care'                  => '1559827291-6f8c97e90a24',
        'Pet Care'                   => '1587300003388-59728895f201',
    ];

    // Generic fallback
    private const GENERIC_FALLBACK_ID = '1585771724684-38269d6639fd';

    // ── Public API ────────────────────────────────────────────────────────

    /**
     * Resolve the best image URL for a product.
     * Returns ['url' => ..., 'match' => 'exact'|'partial'|'category'|'generic']
     */
    public function resolveImage(string $productName, string $categoryName): array
    {
        $norm = $this->normalise($productName);

        // 1. Exact keyword match
        foreach (self::KEYWORDS as $kw => $pid) {
            if ($norm === $kw) {
                return ['url' => $this->url($pid), 'match' => 'exact'];
            }
        }

        // 2. Partial keyword match — longest wins
        $bestKw  = null;
        $bestLen = 0;
        foreach (self::KEYWORDS as $kw => $pid) {
            if (str_contains($norm, $kw) && strlen($kw) > $bestLen) {
                $bestKw  = $kw;
                $bestLen = strlen($kw);
            }
        }
        if ($bestKw !== null) {
            return ['url' => $this->url(self::KEYWORDS[$bestKw]), 'match' => 'partial'];
        }

        // 3. Category fallback
        if (isset(self::CATEGORY_FALLBACKS[$categoryName])) {
            return ['url' => $this->url(self::CATEGORY_FALLBACKS[$categoryName]), 'match' => 'category'];
        }

        // 4. Generic
        return ['url' => $this->url(self::GENERIC_FALLBACK_ID), 'match' => 'generic'];
    }

    /**
     * Bulk-assign images to all products missing one.
     * Returns stats array: ['scanned', 'exact', 'partial', 'category', 'generic', 'skipped']
     */
    public function bulkAssign(bool $overwritePlaceholders = true): array
    {
        $pdo = Database::connection();

        $where = $overwritePlaceholders
            ? "(p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%')"
            : "(p.image_url IS NULL OR p.image_url = '')";

        $stmt = $pdo->query(
            "SELECT p.id, p.name, c.name AS cat_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE {$where}"
        );
        $rows = $stmt->fetchAll();

        $stats = ['scanned' => count($rows), 'exact' => 0, 'partial' => 0,
                  'category' => 0, 'generic' => 0, 'skipped' => 0];

        if (!$rows) {
            return $stats;
        }

        $update = $pdo->prepare(
            'UPDATE products SET image_url = :url WHERE id = :id'
        );

        foreach ($rows as $row) {
            $result = $this->resolveImage($row['name'], $row['cat_name']);
            $update->execute(['url' => $result['url'], 'id' => $row['id']]);
            $stats[$result['match']]++;
        }

        return $stats;
    }

    /**
     * Assign image to a single product (called from admin edit page).
     * Only assigns if no image currently set.
     */
    public function assignIfMissing(int $productId): ?string
    {
        $pdo  = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT p.id, p.name, p.image_url, c.name AS cat_name
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.id = :id"
        );
        $stmt->execute(['id' => $productId]);
        $product = $stmt->fetch();

        if (!$product) {
            return null;
        }

        $existing = $product['image_url'] ?? '';
        if ($existing && !str_contains($existing, 'placehold.co')) {
            return $existing; // already has a real image
        }

        $result = $this->resolveImage($product['name'], $product['cat_name']);
        $pdo->prepare('UPDATE products SET image_url = :url WHERE id = :id')
            ->execute(['url' => $result['url'], 'id' => $productId]);

        return $result['url'];
    }

    // ── Private helpers ───────────────────────────────────────────────────

    private function url(string $photoId): string
    {
        return self::BASE . $photoId . self::PARAMS;
    }

    private function normalise(string $name): string
    {
        $n = mb_strtolower($name);
        // Strip common noise words and units
        $noise = [
            'low fat', 'regular', 'full cream', 'toned', 'double toned', 'skimmed',
            'fresh', 'premium', 'organic', 'classic', 'farm', 'instant', 'frozen',
            'packed', 'pack', 'pouch', 'jar', 'bottle', 'can', 'box', 'bag',
            'carton', 'sachet', 'whole', 'sliced', 'diced', 'boneless',
        ];
        foreach ($noise as $w) {
            $n = str_replace($w, ' ', $n);
        }
        // Strip sizes like 500g, 1kg, 1L, 2pk
        $n = preg_replace('/\b\d+(\.\d+)?\s*(g|kg|ml|l|gm|pk)\b/i', '', $n);
        $n = preg_replace('/\bpack of \d+\b/i', '', $n);
        // Strip trailing numbers used for dedup ("Bread 2")
        $n = preg_replace('/\s+\d+$/', '', $n);
        return trim(preg_replace('/\s+/', ' ', $n));
    }
}
