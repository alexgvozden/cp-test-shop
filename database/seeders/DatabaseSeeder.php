<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\DiscountCode;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\MailTemplate;
use App\Support\Pricing;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (User::query()->exists()) {
            return; // already seeded
        }

        $now = Carbon::now();
        $passwordHash = Hash::make((string) env('SEED_PASSWORD', 'letmein-please'));

        User::create([
            'name' => 'Maya Okafor',
            'email' => 'staff@alderandember.example',
            'password' => $passwordHash,
            'is_staff' => true,
        ]);

        $customerNames = [
            'Claire Bennett', 'James Whitfield', 'Priya Nair', 'Tom Hargreaves', 'Sophie Marsden',
            'Daniel Okafor', 'Hannah Lloyd', 'Marcus Reid', 'Aisha Rahman', 'Oliver Grant',
            'Emily Turner', 'Callum Fraser', 'Mei Lin', 'Sam Whitaker', 'Natalie Rodrigues',
            'Ben Ashworth', 'Freya Lindqvist', 'Kwame Mensah', 'Rachel Cornish', 'Liam Doherty',
            'Zara Hussain', 'Peter Kowalski', 'Grace Adeyemi', 'Jordan Blake', 'Rosa Delgado',
        ];

        $customers = [];
        foreach ($customerNames as $name) {
            $slug = Str::slug($name, '.');
            $customers[] = User::create([
                'name' => $name,
                'email' => $slug.'@example.com',
                'password' => $passwordHash,
                'is_staff' => false,
            ]);
        }

        $categories = $this->seedCategories();
        $products = $this->seedProducts($categories);
        $this->seedReviews($products, $customers, $now);
        $this->seedOrders($products, $customers, $now);
    }

    /**
     * @return array<string, Category>
     */
    private function seedCategories(): array
    {
        $rows = [
            ['name' => 'Coffee', 'slug' => 'coffee', 'image' => 'cat-coffee.svg', 'sort_order' => 1,
                'description' => 'Single origins and easy-drinking blends, roasted in small batches every Monday and dated on the bag.'],
            ['name' => 'Tea', 'slug' => 'tea', 'image' => 'cat-tea.svg', 'sort_order' => 2,
                'description' => 'Whole-leaf black, green and herbal teas from a family-run tea house in Devon.'],
            ['name' => 'Brewing Gear', 'slug' => 'brewing-gear', 'image' => 'cat-gear.svg', 'sort_order' => 3,
                'description' => 'Drippers, presses, kettles and grinders for a better cup, tested on our own counter.'],
            ['name' => 'Cups & Mugs', 'slug' => 'cups-mugs', 'image' => 'cat-cups.svg', 'sort_order' => 4,
                'description' => 'Stoneware mugs, espresso cups and tasting glasses made by small UK potteries.'],
            ['name' => 'Accessories', 'slug' => 'accessories', 'image' => 'cat-accessories.svg', 'sort_order' => 5,
                'description' => 'Filters, scales, scoops and storage to keep the coffee shelf tidy.'],
        ];

        $categories = [];
        foreach ($rows as $row) {
            $categories[$row['slug']] = Category::create($row);
        }

        return $categories;
    }

    /**
     * 36 products with variants, drawn from the five categories.
     *
     * @param  array<string, Category>  $categories
     * @return array<int, array{product: Product, variants: array<int, ProductVariant>, grind_count: int}>
     */
    private function seedProducts(array $categories): array
    {
        $grindAll = ['Whole bean', 'Filter', 'Cafetière', 'Espresso'];
        $grindFilter = ['Whole bean', 'Filter', 'Cafetière'];

        $definitions = [
            // Coffee
            ['coffee', 'Ethiopia Yirgacheffe', 'ethiopia-yirgacheffe', 'bag-green.svg', 'Single origin', 'Size', $grindAll, true,
                'Light, jasmine and bergamot notes with a tea-like finish.',
                'Washed heirloom beans from the Yirgacheffe highlands, roasted light to keep the floral aromatics and bright lemon acidity. One of our most loved coffees for filter and cafetière.',
                [['250g', 950, 24], ['500g', 1750, 18], ['1kg', 3200, 7]]],
            ['coffee', 'Colombia Huila', 'colombia-huila', 'bag-red.svg', 'Single origin', 'Size', $grindAll, false,
                'Caramel, red apple and a gentle cocoa finish.',
                'Grown by smallholders in the Huila hills and washed at the central mill. Sweet and balanced, it works just as well as an espresso or a morning filter.',
                [['250g', 875, 12], ['500g', 1600, 8], ['1kg', 2950, 0]]],
            ['coffee', 'Kenya Nyeri AA', 'kenya-nyeri-aa', 'bag-blue.svg', 'Single origin', 'Size', $grindAll, true,
                'Blackcurrant, grapefruit and a sparkling, juicy acidity.',
                'AA-grade SL28 beans from the Nyeri highlands, fully washed and dried on raised beds. Roasted a shade lighter for a vivid, fruit-forward cup.',
                [['250g', 1050, 4], ['500g', 1950, 10], ['1kg', 3600, 6]]],
            ['coffee', 'Brazil Cerrado', 'brazil-cerrado', 'bag-orange.svg', 'Single origin', 'Size', $grindAll, false,
                'Hazelnut, milk chocolate and a soft, nutty sweetness.',
                'Natural-processed beans from the Cerrado plateau, roasted to a medium level for a rich, gentle coffee that takes milk well.',
                [['250g', 795, 30], ['500g', 1450, 22], ['1kg', 2700, 11]]],
            ['coffee', 'House Blend', 'house-blend', 'bag-cream.svg', 'Blend', 'Size', $grindAll, true,
                'Our everyday blend: chocolate, toffee and a rounded finish.',
                'A blend of Brazilian and Colombian beans, roasted to a medium-dark level so it is comfortable in any brewer, from a French press to a filter machine.',
                [['250g', 850, 40], ['500g', 1550, 30], ['1kg', 2800, 12]]],
            ['coffee', 'Morning Post Espresso', 'morning-post-espresso', 'bag-charcoal.svg', 'Blend', 'Size', $grindAll, true,
                'Dark chocolate, toasted almond and a syrupy body.',
                'A robust blend built for espresso and milk drinks, with a slow-roasted sweetness that cuts through any milk.',
                [['250g', 895, 26], ['500g', 1650, 15], ['1kg', 3000, 9]]],
            ['coffee', 'Decaf Colombia', 'decaf-colombia', 'bag-teal.svg', 'Decaf', 'Size', $grindAll, false,
                'Caramel, orange peel and a clean, sweet finish without the caffeine.',
                'Sugarcane decaf from the Cauca valley, naturally processed to keep the body and sweetness of the original bean.',
                [['250g', 875, 10], ['500g', 1600, 6], ['1kg', 2950, 3]]],
            ['coffee', 'Guatemala Antigua', 'guatemala-antigua', 'bag-olive.svg', 'Single origin', 'Size', $grindAll, false,
                'Cocoa, red plum and a creamy, velvety body.',
                'Bourbon beans from high-altitude plots in the Antigua valley, shade-grown and sun-dried. Full-bodied and sweet, with just enough acidity.',
                [['250g', 925, 8], ['500g', 1700, 5], ['1kg', 3100, 0]]],
            ['coffee', 'Sumatra Mandheling', 'sumatra-mandheling', 'bag-brown.svg', 'Single origin', 'Size', $grindAll, false,
                'Earthy cedar, dark cocoa and a heavy, syrupy body.',
                'Wet-hulled beans from the Gayo highlands of Sumatra, roasted darker for a deep, savoury-sweet cup.',
                [['250g', 900, 3], ['500g', 1650, 4], ['1kg', 3000, 2]]],
            ['coffee', 'Coffee Tasting Set', 'coffee-tasting-set', 'trio.svg', 'Gift', 'Set', null, true,
                'Three 100g bags: House Blend, Ethiopia and Colombia.',
                'A small taster set of three of our favourite coffees, packed in a gift box with a card explaining the roast and tasting notes. A nice way to find your favourite.',
                [['3 x 100g', 1450, 15]]],

            // Tea
            ['tea', 'English Breakfast', 'english-breakfast', 'tin-red.svg', 'Black tea', 'Pack', null, true,
                'Bright, malty and made for the first cup of the morning.',
                'A blend of Assam and Ceylon leaves that brews a strong, golden cup. Try it with or without milk.',
                [['20 bags', 450, 60], ['100g loose', 550, 40], ['250g loose', 1150, 25]]],
            ['tea', 'Earl Grey', 'earl-grey', 'tin-blue.svg', 'Black tea', 'Pack', null, false,
                'Bergamot, citrus and a smooth Ceylon base.',
                'Whole Ceylon leaves scented with real bergamot oil, with a touch of blue cornflower petals for a classic afternoon cup.',
                [['20 bags', 475, 50], ['100g loose', 575, 30], ['250g loose', 1200, 18]]],
            ['tea', 'Assam Golden Tip', 'assam-golden-tip', 'tin-amber.svg', 'Black tea', 'Pack', null, false,
                'Malt, honey and a rich, deep amber colour.',
                'A single-estate Assam from the Brahmaputra valley with plenty of golden tips. It is strong and comforting in the morning.',
                [['100g loose', 600, 16], ['250g loose', 1250, 9]]],
            ['tea', 'Sencha Green', 'sencha-green', 'tin-green.svg', 'Green tea', 'Pack', null, true,
                'Fresh, grassy and lightly sweet with a clean finish.',
                'Steamed Japanese green tea leaves for a bright, vegetal cup. Brew with water just below boiling for 60 seconds.',
                [['100g loose', 650, 14], ['250g loose', 1350, 6]]],
            ['tea', 'Peppermint', 'peppermint', 'tin-mint.svg', 'Herbal', 'Pack', null, false,
                'Cool, clean and naturally caffeine-free.',
                'Pure peppermint leaves dried slowly to keep their natural sweetness. Lovely after dinner.',
                [['20 bags', 450, 35], ['100g loose', 525, 20]]],
            ['tea', 'Chamomile', 'chamomile', 'tin-yellow.svg', 'Herbal', 'Pack', null, false,
                'Soft, honeyed and soothing.',
                'Whole chamomile flowers from a small co-operative in the Nile delta. Perfect for the evening.',
                [['20 bags', 425, 28], ['100g loose', 500, 12]]],
            ['tea', 'Rooibos', 'rooibos', 'tin-rust.svg', 'Herbal', 'Pack', null, false,
                'Warm, vanilla and woody, with no caffeine.',
                'Fermented red bush from the Cederberg mountains, naturally sweet and full of flavour.',
                [['100g loose', 550, 20], ['250g loose', 1100, 8]]],
            ['tea', 'Chai Spice', 'chai-spice', 'tin-brown.svg', 'Black tea', 'Pack', null, false,
                'Cinnamon, cardamom, clove and a malty Assam base.',
                'A warming blend of whole spices and Assam leaves, made for simmering with milk and honey.',
                [['100g loose', 595, 22], ['250g loose', 1225, 10]]],

            // Brewing gear
            ['brewing-gear', 'Ceramic V60 Dripper', 'ceramic-v60-dripper', 'dripper.svg', 'Dripper', 'Size', null, true,
                'Glazed ceramic pour-over dripper for a clean, bright cup.',
                'Our best-selling pour-over dripper. The spiral ribs keep the filter paper away from the walls, so water flows evenly and the coffee brews evenly too. Uses 01 or 02 paper filters.',
                [['01 (one cup)', 1800, 12], ['02 (two to three cups)', 2200, 8]]],
            ['brewing-gear', 'Glass Cafetière', 'glass-cafetiere', 'press.svg', 'Press', 'Size', null, true,
                'Classic borosilicate glass French press with a stainless steel frame.',
                'A sturdy glass press with a fine mesh filter and a heat-resistant handle. Makes a rich, full-bodied coffee for one or the whole table.',
                [['3 cup (350ml)', 2400, 9], ['8 cup (1L)', 3200, 6]]],
            ['brewing-gear', 'Gooseneck Kettle', 'gooseneck-kettle', 'kettle.svg', 'Kettle', 'Size', null, true,
                'Precision gooseneck spout for a steady, controlled pour.',
                'A stainless steel kettle with a slim gooseneck spout and a cool-touch handle. Works on the hob and takes about a minute to boil.',
                [['600ml', 3800, 7], ['1 litre', 4600, 4]]],
            ['brewing-gear', 'Hand Grinder', 'hand-grinder', 'grinder.svg', 'Grinder', 'Colour', null, true,
                'Stainless steel burrs and a smooth walnut handle.',
                'A compact hand grinder with conical steel burrs that click between settings, so you can switch from filter to espresso. The bottom chamber catches the grounds.',
                [['Stainless steel', 4200, 11]]],
            ['brewing-gear', 'Electric Burr Grinder', 'electric-burr-grinder', 'electric-grinder.svg', 'Grinder', 'Model', null, false,
                'Sixteen grind settings and a quiet, steady motor.',
                'A counter-sized electric grinder with flat burrs and a removable hopper. Digital display and a timer for consistent doses.',
                [['Matte black', 11900, 3]]],
            ['brewing-gear', 'AeroPress', 'aeropress', 'aeropress.svg', 'Brewer', 'Model', null, false,
                'Fast, forgiving immersion brewer that travels well.',
                'A lightweight chamber and plunger that makes a clean, smooth cup, or a concentrated shot for milk drinks. Nothing to plug in.',
                [['Original', 3400, 14]]],
            ['brewing-gear', 'Moka Pot', 'moka-pot', 'moka.svg', 'Brewer', 'Size', null, false,
                'Stovetop espresso maker with a classic angular design.',
                'A solid aluminium moka pot with a heat-resistant handle. Brews a strong, stovetop coffee for the base of a latte.',
                [['3 cup', 2600, 8], ['6 cup', 3200, 5]]],
            ['brewing-gear', 'Pour-Over Server', 'pour-over-server', 'server.svg', 'Server', 'Size', null, false,
                'Glass carafe with a simple handle and measuring marks.',
                'A glass server that sits under the dripper and lets you swirl the coffee before pouring. 400ml makes one big mug, 600ml makes two.',
                [['400ml', 1600, 10], ['600ml', 1900, 7]]],

            // Cups & mugs
            ['cups-mugs', 'Stoneware Mug — Oat', 'stoneware-mug-oat', 'mug-oat.svg', 'Mug', 'Size', null, true,
                'Hand-thrown speckled stoneware in a warm oat glaze.',
                'A generous 350ml stoneware mug made by a small pottery in Stoke-on-Trent. Dishwasher and microwave safe.',
                [['350ml', 1400, 20]]],
            ['cups-mugs', 'Stoneware Mug — Sage', 'stoneware-mug-sage', 'mug-sage.svg', 'Mug', 'Size', null, false,
                'Hand-thrown speckled stoneware in a soft sage green glaze.',
                'Our most popular mug, glazed in a muted sage that deepens at the rim. Holds 350ml.',
                [['350ml', 1400, 14]]],
            ['cups-mugs', 'Stoneware Mug — Charcoal', 'stoneware-mug-charcoal', 'mug-charcoal.svg', 'Mug', 'Size', null, false,
                'Hand-thrown speckled stoneware in a deep charcoal glaze.',
                'The same generous mug in a matte charcoal glaze. Look at the cup and you will see the natural speckles of the clay.',
                [['350ml', 1400, 9]]],
            ['cups-mugs', 'Espresso Cup', 'espresso-cup', 'cup.svg', 'Cup', 'Set', null, false,
                'Small glazed cup that keeps a shot warm.',
                'A thick-walled stoneware espresso cup with a rolled rim. Buy a single or save a little on a pair.',
                [['Single', 950, 18], ['Set of 2', 1700, 8]]],
            ['cups-mugs', 'Tasting Glass', 'tasting-glass', 'glass.svg', 'Glass', 'Set', null, false,
                'Thin, tulip-shaped glass for cupping and tasting.',
                'A pair of small tasting glasses that suit filter coffee and tea. Let the aroma bloom in the wide bowl.',
                [['Set of 2', 1200, 12]]],

            // Accessories
            ['accessories', 'Paper Filters', 'paper-filters', 'filters.svg', 'Filter', 'Size', null, false,
                'Unbleached paper filters for V60 drippers.',
                'Thick, unbleached paper filters that rinse clean and let the coffee drain evenly. 100 filters per packet.',
                [['01 (100)', 500, 60], ['02 (100)', 550, 45]]],
            ['accessories', 'Coffee Scale', 'coffee-scale', 'scale.svg', 'Scale', 'Model', null, false,
                'A slim digital scale that reads down to 0.1g.',
                'A slim, rechargeable scale with a built-in timer, 0.1g precision and a wipe-clean surface. Good for pour-over and espresso.',
                [['0.1g', 2900, 9]]],
            ['accessories', 'Stacking Canister', 'stacking-canister', 'canister.svg', 'Canister', 'Size', null, false,
                'Airtight steel canister with a valve and a date window.',
                'A square canister that stacks neatly on the shelf, with a hinged lid and a small window to show how much is left.',
                [['250g', 1300, 15], ['500g', 1600, 10]]],
            ['accessories', 'Coffee Scoop', 'coffee-scoop', 'scoop.svg', 'Scoop', 'Colour', null, false,
                'A brushed stainless steel scoop with a flat bottom.',
                'The scoop that sits on the shelf: 12 grams of whole beans, or a flat level for a neat 10.',
                [['Stainless', 650, 40]]],
            ['accessories', 'French Press Filters', 'french-press-filters', 'press-filter.svg', 'Filter', 'Pack', null, false,
                'Spare stainless steel mesh filters for the glass cafetière.',
                'Three replacement filters for our 3-cup and 8-cup French presses. Each one is fitted with a spring and a fine mesh.',
                [['Set of 3', 700, 22]]],
        ];

        $prefixes = [
            'coffee' => 'COF',
            'tea' => 'TEA',
            'brewing-gear' => 'BRW',
            'cups-mugs' => 'CUP',
            'accessories' => 'ACC',
        ];

        $products = [];
        foreach ($definitions as $index => $definition) {
            [$categorySlug, $name, $slug, $image, $type, $optionName, $grind, $featured, $short, $description, $variants] = $definition;

            $product = Product::create([
                'category_id' => $categories[$categorySlug]->id,
                'name' => $name,
                'slug' => $slug,
                'short_description' => $short,
                'description' => $description,
                'image' => $image,
                'type' => $type,
                'option_name' => $optionName,
                'grind_options' => $grind,
                'price_cents' => min(array_column($variants, 1)),
                'featured' => $featured,
                'is_active' => true,
            ]);

            $createdVariants = [];
            foreach ($variants as $variantIndex => [$label, $priceCents, $stock]) {
                $suffix = chr(65 + $variantIndex);
                $sku = sprintf('AE-%s-%02d-%s', $prefixes[$categorySlug], $index + 1, $suffix);
                $createdVariants[] = ProductVariant::create([
                    'product_id' => $product->id,
                    'label' => $label,
                    'sku' => $sku,
                    'price_cents' => $priceCents,
                    'stock' => $stock,
                    'sort_order' => $variantIndex,
                ]);
            }

            $products[] = [
                'product' => $product,
                'variants' => $createdVariants,
                'grind_count' => $grind ? count($grind) : 0,
            ];
        }

        return $products;
    }

    /**
     * @param  array<int, array{product: Product, variants: array<int, ProductVariant>, grind_count: int}>  $products
     * @param  array<int, User>  $customers
     */
    private function seedReviews(array $products, array $customers, Carbon $now): void
    {
        $templates = [
            [5, 'My new favourite', 'Ordered on a Tuesday and brewing by Thursday. The smell when I opened the bag was wonderful and it tastes even better than it smells.'],
            [5, 'Really lovely', 'Exactly as described: fresh, well packed and ready to brew straight away. Will order again.'],
            [4, 'Very good', 'A really nice everyday choice. Arrived quickly and the packaging kept everything fresh.'],
            [5, 'Second bag already', 'Came back for another one within the month. Lovely depth of flavour and no bitterness.'],
            [4, 'Great value', 'Good quality for the price and a generous size. I would happily recommend it to a friend.'],
            [5, 'Perfect morning cup', 'This has become part of my morning routine. Balanced, smooth and consistently good.'],
            [5, 'Bought as a gift', 'Gave this to my sister and she loved it. The card with tasting notes was a lovely touch.'],
            [3, 'Good, not quite for me', 'Nice quality and quick delivery, but the flavour was a little different to what I expected. Worth trying a smaller size first.'],
            [5, 'Exactly what I wanted', 'Well made and does the job beautifully. The shop packed it with care and it arrived in perfect condition.'],
            [4, 'Solid choice', 'Does exactly what it says. Sturdy, simple and nicer than the one I replaced.'],
            [5, 'Beautiful quality', 'Feels special without being fussy. I use it every single day and it still looks new.'],
            [4, 'Quick delivery', 'Ordered on the weekend and it was with me by Tuesday. Nice quality and carefully wrapped.'],
            [5, 'Worth every penny', 'I had been looking for something like this for ages. Really pleased with it.'],
            [4, 'Lovely and simple', 'Straightforward to use and looks good on the shelf. Would buy again.'],
            [5, 'A proper treat', 'Treat myself to this for the weekend and it did not disappoint. Rich, clean and delicious.'],
            [3, 'Fine', 'Good enough and arrived on time. I will probably try a different option next time.'],
            [5, 'Highly recommend', 'Friendly service, lovely product and a hand-written note in the parcel. Cannot fault it.'],
            [4, 'Really pleased', 'Better than I expected for the price. It has earned a permanent spot in my kitchen.'],
            [5, 'Repeat customer', 'Third order from Alder & Ember and always consistent. Fresh stock and fast delivery.'],
            [4, 'Good but go slowly', 'Works well once you get the hang of the measurements. The shop notes helped a lot.'],
        ];

        $productIds = array_map(fn ($entry) => $entry['product']->id, $products);
        $customerIds = array_map(fn ($user) => $user->id, $customers);

        $pairs = [];
        $rows = [];
        $count = 0;

        // Make sure the most popular products get a few reviews each.
        $weighted = [];
        foreach ($productIds as $i => $id) {
            $repeats = $i < 12 ? 3 : 1;
            for ($r = 0; $r < $repeats; $r++) {
                $weighted[] = $id;
            }
        }

        while ($count < 60) {
            $productId = $weighted[array_rand($weighted)];
            $userId = $customerIds[array_rand($customerIds)];
            $pairKey = $productId.':'.$userId;
            if (isset($pairs[$pairKey])) {
                continue;
            }
            $pairs[$pairKey] = true;

            [$rating, $title, $body] = $templates[array_rand($templates)];
            $author = User::find($userId);
            $date = $now->copy()->subDays(rand(1, 88))->subMinutes(rand(0, 600));

            $rows[] = [
                'product_id' => $productId,
                'user_id' => $userId,
                'author_name' => $author?->name ?? 'A customer',
                'rating' => $rating,
                'title' => $title,
                'body' => $body,
                'created_at' => $date,
                'updated_at' => $date,
            ];
            $count++;
        }

        DB::table('reviews')->insert($rows);
    }

    /**
     * Seed 80 orders over the last three months, with their items and sent mails.
     *
     * @param  array<int, array{product: Product, variants: array<int, ProductVariant>, grind_count: int}>  $products
     * @param  array<int, User>  $customers
     */
    private function seedOrders(array $products, array $customers, Carbon $now): void
    {
        $expires = [
            'WELCOME10' => $now->copy()->addDays(60),
            'SAVE5' => $now->copy()->addDays(30),
            'SUMMER5' => $now->copy()->subDays(20),
        ];

        $codes = [];
        $codes['WELCOME10'] = DiscountCode::create([
            'code' => 'WELCOME10', 'type' => 'percent', 'value' => 10,
            'min_order_cents' => 2000, 'expires_at' => $expires['WELCOME10'], 'is_active' => true, 'used_count' => 0,
        ]);
        $codes['SAVE5'] = DiscountCode::create([
            'code' => 'SAVE5', 'type' => 'fixed', 'value' => 500,
            'min_order_cents' => 4000, 'expires_at' => $expires['SAVE5'], 'is_active' => true, 'used_count' => 0,
        ]);
        $codes['SUMMER5'] = DiscountCode::create([
            'code' => 'SUMMER5', 'type' => 'fixed', 'value' => 500,
            'min_order_cents' => 2500, 'expires_at' => $expires['SUMMER5'], 'is_active' => true, 'used_count' => 0,
        ]);

        $allVariants = [];
        foreach ($products as $entry) {
            foreach ($entry['variants'] as $variant) {
                $allVariants[] = [
                    'product' => $entry['product'],
                    'variant' => $variant,
                    'grind' => $entry['product']->hasGrindChoice() ? $entry['product']->grindChoices() : null,
                ];
            }
        }

        $cities = [
            ['Bristol', 'BS1 4QA'], ['Bath', 'BA1 2HP'], ['Cardiff', 'CF10 2AA'], ['Manchester', 'M1 3AA'],
            ['Leeds', 'LS1 4AP'], ['Edinburgh', 'EH1 2AB'], ['Glasgow', 'G1 1AA'], ['Norwich', 'NR1 1AA'],
            ['Exeter', 'EX1 1AA'], ['Sheffield', 'S1 2AA'], ['Oxford', 'OX1 2AA'], ['Brighton', 'BN1 1AA'],
            ['Nottingham', 'NG1 1AA'], ['York', 'YO1 1AA'], ['Newcastle', 'NE1 1AA'], ['Birmingham', 'B1 1AA'],
        ];
        $streets = ['Market Lane', 'Corn Street', 'Park Road', 'Mill Street', 'High Street', 'Station Road', 'Church Lane', 'Queen Street', 'Victoria Road', 'The Green'];
        $secondLines = [null, null, null, 'Flat 2', 'Flat 4', 'Unit 3', 'The Old Dairy'];

        // Build the list of statuses, then place each around today.
        $statusPlan = array_merge(
            array_fill(0, 5, 'pending'),
            array_fill(0, 10, 'paid'),
            array_fill(0, 18, 'shipped'),
            array_fill(0, 41, 'delivered'),
            array_fill(0, 6, 'cancelled'),
        );
        shuffle($statusPlan);

        $orders = [];
        foreach ($statusPlan as $status) {
            $placedAt = match ($status) {
                'pending' => $now->copy()->subMinutes(rand(20, 2800)),
                'paid' => $now->copy()->subMinutes(rand(40, 5 * 24 * 60)),
                'shipped' => $now->copy()->subDays(2)->subMinutes(rand(60, 12 * 24 * 60)),
                'delivered' => $now->copy()->subDays(9)->subMinutes(rand(60, 79 * 24 * 60)),
                'cancelled' => $now->copy()->subDays(2)->subMinutes(rand(60, 70 * 24 * 60)),
                default => $now->copy()->subDays(rand(1, 80)),
            };
            if ($placedAt->greaterThan($now)) {
                $placedAt = $now->copy()->subMinutes(rand(10, 120));
            }
            $orders[] = ['status' => $status, 'placed_at' => $placedAt];
        }

        usort($orders, fn ($a, $b) => $a['placed_at'] <=> $b['placed_at']);

        $usedCounts = array_fill_keys(array_keys($codes), 0);
        $mails = [];

        foreach ($orders as $index => $entry) {
            $status = $entry['status'];
            $placedAt = $entry['placed_at'];
            $orderNumber = 'AE-'.(10001 + $index);

            $isGuest = random_int(1, 100) <= 25;
            $customer = $customers[array_rand($customers)];
            [$city, $postcode] = $cities[array_rand($cities)];

            // 1 to 3 different variants.
            $itemCount = random_int(1, 3);
            $chosen = [];
            while (count($chosen) < $itemCount) {
                $chosen[array_rand($allVariants)] = true;
            }

            $subtotal = 0;
            $items = [];
            foreach (array_keys($chosen) as $variantIndex) {
                $entryVariant = $allVariants[$variantIndex];
                $qty = random_int(1, 2);
                $lineTotal = $entryVariant['variant']->price_cents * $qty;
                $subtotal += $lineTotal;
                $grind = $entryVariant['grind']
                    ? $entryVariant['grind'][array_rand($entryVariant['grind'])]
                    : null;
                // Most whole-bean orders stay whole bean; keep the choice simple and believable.
                if ($grind === 'Whole bean' && random_int(1, 100) <= 55) {
                    $grind = $entryVariant['grind'][array_rand($entryVariant['grind'])];
                }

                $items[] = [
                    'product_id' => $entryVariant['product']->id,
                    'variant_id' => $entryVariant['variant']->id,
                    'product_name' => $entryVariant['product']->name,
                    'variant_label' => $entryVariant['variant']->label,
                    'grind' => $grind,
                    'sku' => $entryVariant['variant']->sku,
                    'image' => $entryVariant['product']->image,
                    'unit_price_cents' => $entryVariant['variant']->price_cents,
                    'quantity' => $qty,
                    'line_total_cents' => $lineTotal,
                ];
            }

            // About one order in five uses a discount code that was valid on the day.
            $discount = null;
            $discountCents = 0;
            if (random_int(1, 100) <= 22) {
                $available = [];
                foreach ($codes as $code => $model) {
                    if ($subtotal >= $model->min_order_cents && $placedAt->lessThanOrEqualTo($model->expires_at)) {
                        $available[] = $model;
                    }
                }
                if ($available !== []) {
                    $discount = $available[array_rand($available)];
                    $discountCents = $discount->discountFor($subtotal);
                    $usedCounts[$discount->code]++;
                }
            }

            $method = random_int(1, 100) <= 80 ? 'standard' : 'express';
            $discounted = max(0, $subtotal - $discountCents);
            $deliveryCents = Pricing::deliveryCents($method, $discounted);
            $totalCents = $discounted + $deliveryCents;
            $vatCents = Pricing::vatIncluded($totalCents);

            $paidAt = null;
            $shippedAt = null;
            $deliveredAt = null;
            $cancelledAt = null;

            if (in_array($status, ['paid', 'shipped', 'delivered'], true)) {
                $paidAt = $placedAt->copy()->addMinutes(random_int(10, 900));
                if ($paidAt->greaterThan($now)) {
                    $paidAt = $now->copy()->subMinutes(5);
                }
            }
            if (in_array($status, ['shipped', 'delivered'], true)) {
                $shippedAt = $paidAt->copy()->addHours(random_int(6, 40));
                if ($shippedAt->greaterThan($now)) {
                    $shippedAt = $now->copy()->subMinutes(5);
                }
            }
            if ($status === 'delivered') {
                $deliveredAt = $shippedAt->copy()->addHours(random_int(30, 90));
                if ($deliveredAt->greaterThan($now)) {
                    $deliveredAt = $now->copy()->subMinutes(2);
                }
            }
            if ($status === 'cancelled') {
                $cancelledAt = $placedAt->copy()->addHours(random_int(1, 20));
                if ($cancelledAt->greaterThan($now)) {
                    $cancelledAt = $now->copy()->subMinutes(2);
                }
            }

            $order = Order::create([
                'order_number' => $orderNumber,
                'user_id' => $isGuest ? null : $customer->id,
                'email' => $customer->email,
                'customer_name' => $customer->name,
                'phone' => random_int(1, 100) <= 70 ? '07'.random_int(100000000, 999999999) : null,
                'shipping_line1' => random_int(1, 120).' '.$streets[array_rand($streets)],
                'shipping_line2' => $secondLines[array_rand($secondLines)],
                'shipping_city' => $city,
                'shipping_postcode' => $postcode,
                'shipping_country' => 'United Kingdom',
                'delivery_method' => $method,
                'delivery_label' => Pricing::deliveryLabel($method),
                'subtotal_cents' => $subtotal,
                'discount_cents' => $discountCents,
                'delivery_cents' => $deliveryCents,
                'total_cents' => $totalCents,
                'vat_cents' => $vatCents,
                'discount_code' => $discount?->code,
                'status' => $status,
                'placed_at' => $placedAt,
                'paid_at' => $paidAt,
                'shipped_at' => $shippedAt,
                'delivered_at' => $deliveredAt,
                'cancelled_at' => $cancelledAt,
            ]);

            $order->items()->createMany($items);

            DB::table('orders')->where('id', $order->id)->update([
                'created_at' => $placedAt,
                'updated_at' => $deliveredAt ?? $cancelledAt ?? $shippedAt ?? $paidAt ?? $placedAt,
            ]);

            // Historical mails, as the worker would have written them.
            if (in_array($status, ['paid', 'shipped', 'delivered'], true)) {
                $order->load('items');
                $mail = MailTemplate::orderConfirmation($order);
                $mails[] = [
                    'type' => 'order_confirmation',
                    'to_email' => $order->email,
                    'to_name' => $order->customer_name,
                    'subject' => $mail['subject'],
                    'body' => $mail['body'],
                    'order_id' => $order->id,
                    'sent_at' => $placedAt->copy()->addMinute(),
                    'created_at' => $placedAt->copy()->addMinute(),
                    'updated_at' => $placedAt->copy()->addMinute(),
                ];
            }

            if (in_array($status, ['shipped', 'delivered'], true) && $shippedAt) {
                $order->load('items');
                $mail = MailTemplate::orderShipped($order);
                $mails[] = [
                    'type' => 'order_shipped',
                    'to_email' => $order->email,
                    'to_name' => $order->customer_name,
                    'subject' => $mail['subject'],
                    'body' => $mail['body'],
                    'order_id' => $order->id,
                    'sent_at' => $shippedAt->copy()->addMinute(),
                    'created_at' => $shippedAt->copy()->addMinute(),
                    'updated_at' => $shippedAt->copy()->addMinute(),
                ];
            }
        }

        foreach ($usedCounts as $code => $count) {
            DiscountCode::where('code', $code)->update(['used_count' => $count]);
        }

        // One stock warning from last night, as the nightly job would have written it.
        $threshold = (int) config('shop.low_stock_threshold', 5);
        $lowStock = ProductVariant::with('product')
            ->whereHas('product', fn ($query) => $query->where('is_active', true))
            ->where('stock', '<=', $threshold)
            ->orderBy('stock')
            ->orderBy('id')
            ->get();

        if ($lowStock->isNotEmpty()) {
            $mail = MailTemplate::stockWarning($lowStock);
            $yesterday = $now->copy()->subDay()->setTime(2, 0);
            $mails[] = [
                'type' => 'stock_warning',
                'to_email' => config('shop.staff_email'),
                'to_name' => config('shop.staff_name'),
                'subject' => $mail['subject'],
                'body' => $mail['body'],
                'order_id' => null,
                'sent_at' => $yesterday,
                'created_at' => $yesterday,
                'updated_at' => $yesterday,
            ];
        }

        foreach (array_chunk($mails, 50) as $chunk) {
            DB::table('sent_mails')->insert($chunk);
        }
    }
}
