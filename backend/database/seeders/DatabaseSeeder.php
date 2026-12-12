<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Menu sections and demo dishes for Rich Café & Restaurant.
 *
 * Safe to re-run on a live database: it only CREATES what is missing. Anything the restaurant team has already
 * edited in the admin panel (names, prices, images, availability, sort order, visibility) is never overwritten;
 * for rows that already exist it only fills in English text that is still empty.
 * Sections that are not part of the demo menu are left alone, unless RICH_SEED_RETIRE_UNLISTED=true is set
 * (one-off clean-up of the old shop sections: they are hidden, never deleted).
 * The whole seeder runs in one transaction, so a failure cannot leave half a menu behind.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(fn () => $this->seed());

        \App\Support\CatalogCache::flush();
    }

    private function seed(): void
    {
        // English text for the demo menu (shown when the site is in English). Keys are the Arabic names above.
        $sectionsEn = [
            'grills' => ['Grills', 'Fresh charcoal grill selection.'],
            'meals' => ['Meals', 'Complete, filling meals.'],
            'sandwiches' => ['Sandwiches', 'Fresh sandwiches with carefully chosen ingredients.'],
            'salads' => ['Salads', 'Fresh salads and daily starters.'],
            'cold-drinks' => ['Cold drinks', 'Fresh juices and refreshing drinks.'],
            'hot-drinks' => ['Hot drinks', 'Specialty coffee and hot drinks.'],
        ];
        $bannersEn = [
            'مشاوي ريتش' => ['title_en' => 'Rich Grills', 'subtitle_en' => 'The taste of charcoal, and quality worth trying'],
            'طازجة من كل يوم' => ['title_en' => 'Fresh every day', 'subtitle_en' => 'Salads and starters with bold colours and flavours'],
            'مشروبات ريتش' => ['title_en' => 'Rich Drinks', 'subtitle_en' => 'Refreshing cold drinks, coffee and hot drinks'],
        ];
        $productsEn = [
            'مشاوي مشكلة ريتش' => ['Rich Mixed Grill', 'A selection of kebab, shish tawook and charcoal-grilled lamb chops, served with bread and sauces.'],
            'كباب لحم مشوي' => ['Grilled Lamb Kebab', 'Lamb kebab skewers marinated in special spices and grilled over charcoal.'],
            'شيش طاووق' => ['Shish Tawook', 'Marinated grilled chicken cubes, served with garlic sauce and potatoes.'],
            'ريش ضأن مشوية' => ['Grilled Lamb Chops', 'Tender lamb chops marinated and carefully grilled over charcoal.'],
            'نصف دجاجة مشوية' => ['Half Grilled Chicken', 'Half a chicken marinated in the Rich blend and grilled to perfection.'],
            'أجنحة دجاج باربكيو' => ['BBQ Chicken Wings', 'Grilled chicken wings with our signature BBQ sauce.'],
            'سلطة ريتش' => ['Rich Salad', 'Fresh vegetables with cheese and our house dressing.'],
            'فتوش' => ['Fattoush', 'Crispy vegetables with toasted bread and pomegranate molasses.'],
            'تبولة' => ['Tabbouleh', 'Fresh parsley, bulgur, tomato, lemon and olive oil.'],
            'حمص بالطحينة' => ['Hummus with Tahini', 'Creamy hummus with tahini and olive oil.'],
            'إسبريسو' => ['Espresso', 'A rich espresso with a balanced crema.'],
            'كابتشينو' => ['Cappuccino', 'Espresso with steamed milk and a smooth foam.'],
            'لاتيه' => ['Latte', 'Espresso mixed with hot milk.'],
            'شاي كرك' => ['Karak Tea', 'Black tea with milk, cardamom and saffron.'],
            'هوت شوكليت' => ['Hot Chocolate', 'Rich hot chocolate made with milk.'],
            'آيس لاتيه' => ['Iced Latte', 'Cold espresso with milk and ice cubes.'],
            'آيس أمريكانو' => ['Iced Americano', 'Espresso diluted with cold water and ice.'],
            'ليمون بالنعناع' => ['Lemon Mint', 'Fresh lemon and mint with ice.'],
            'عصير برتقال طازج' => ['Fresh Orange Juice', 'Natural oranges, pressed to order.'],
            'موهيتو فراولة' => ['Strawberry Mojito', 'Strawberry, mint and lemon with sparkling water.'],
            'وجبة كباب ريتش' => ['Rich Kebab Meal', 'Lamb kebab served with oriental rice, salad and bread.'],
            'وجبة دجاج مشوي' => ['Grilled Chicken Meal', 'Marinated grilled chicken served with potatoes, rice and garlic sauce.'],
            'وجبة شيش طاووق' => ['Shish Tawook Meal', 'Charcoal-grilled chicken cubes with rice and grilled vegetables.'],
            'وجبة برجر لحم' => ['Beef Burger Meal', 'Beef burger with cheese, vegetables and potatoes.'],
            'ساندوتش شيش طاووق' => ['Shish Tawook Sandwich', 'Grilled chicken with garlic sauce and fresh vegetables.'],
            'ساندوتش كباب' => ['Kebab Sandwich', 'Lamb kebab in fresh bread with tahini and parsley.'],
            'ساندوتش برجر ريتش' => ['Rich Burger Sandwich', 'Beef patty with cheese, lettuce, tomato and Rich sauce.'],
            'ساندوتش دجاج كريسبي' => ['Crispy Chicken Sandwich', 'Crispy chicken with lettuce and mayonnaise in soft bread.'],
            'سلطة سيزر بالدجاج' => ['Chicken Caesar Salad', 'Fresh lettuce, grilled chicken, parmesan and Caesar dressing.'],
            'عصير مانجو طازج' => ['Fresh Mango Juice', 'Natural mango blended and served cold.'],
            'قهوة تركية' => ['Turkish Coffee', 'Rich Turkish coffee served hot with a light foam.'],
        ];

        // The restaurant's sections, in menu order. Renames and additions are made from the admin panel afterwards.
        $sections = [
            'grills' => ['المشاوي', 'تشكيلة مشاوي طازجة على الفحم.', 1],
            'meals' => ['الوجبات', 'وجبات متكاملة ومشبعة.', 2],
            'sandwiches' => ['السندوتشات', 'سندوتشات طازجة بمكوناتها المختارة.', 3],
            'salads' => ['السلطات', 'سلطات طازجة ومقبلات يومية.', 4],
            'cold-drinks' => ['المشروبات الباردة', 'عصائر طازجة ومشروبات منعشة.', 5],
            'hot-drinks' => ['المشروبات الساخنة', 'قهوة مختصة ومشروبات ساخنة.', 6],
        ];
        foreach ($sections as $slug => [$name, $description, $order]) {
            $category = Category::firstOrCreate(['slug' => $slug], [
                'name' => $name, 'name_en' => $sectionsEn[$slug][0], 'description' => $description, 'description_en' => $sectionsEn[$slug][1],
                'sort_order' => $order, 'is_active' => true,
            ]);
            $this->fillEmpty($category, ['name_en' => $sectionsEn[$slug][0], 'description_en' => $sectionsEn[$slug][1]]);
        }

        // Sections that are no longer on the menu are hidden, not deleted: their dishes stay in the database
        // but are unavailable, and the banners that point to them are switched off.
        $retired = config('rich.seed_retire_unlisted')
            ? Category::whereNotIn('slug', array_keys($sections))->get()
            : Category::whereRaw('1 = 0')->get();
        foreach ($retired as $old) {
            Product::where('category_id', $old->id)->update(['is_available' => false]);
            $old->update(['is_active' => false]);
        }
        $retiredSlugs = $retired->pluck('slug');
        if ($retiredSlugs->isNotEmpty()) {
            Banner::where(function ($q) use ($retiredSlugs) {
                foreach ($retiredSlugs as $slug) {
                    $q->orWhere('link_url', 'like', '%/' . $slug);
                }
            })->update(['is_active' => false]);
        }

        $banners = [
            ['title'=>'مشاوي ريتش','subtitle'=>'طعم الفحم.. وجودة تستحق التجربة','image_path'=>'/media/catalog/photo-1544025162-d76694265947.webp','link_url'=>'/menu/grills','sort_order'=>1],
            ['title'=>'طازجة من كل يوم','subtitle'=>'سلطات ومقبلات بألوان ونكهات مميزة','image_path'=>'/media/catalog/photo-1512621776951-a57141f2eefd.webp','link_url'=>'/menu/salads','sort_order'=>2],
            ['title'=>'مشروبات ريتش','subtitle'=>'مشروبات باردة منعشة وقهوة ومشروبات ساخنة','image_path'=>'/media/catalog/photo-1513558161293-cdae765c4b86.webp','link_url'=>'/menu/cold-drinks','sort_order'=>3],
        ];
        // Rename the previous coffee-only third slide instead of leaving a duplicate active banner.
        Banner::where('title', 'قهوتك على مزاجك')->update([
            'title' => 'مشروبات ريتش',
            'subtitle' => 'مشروبات باردة منعشة وقهوة ومشروبات ساخنة',
            'image_path' => '/media/catalog/photo-1513558161293-cdae765c4b86.webp',
            'link_url' => '/menu/cold-drinks',
            'sort_order' => 3,
            'is_active' => true,
        ]);
        foreach ($banners as $banner) {
            $model = Banner::firstOrCreate(['title' => $banner['title']], $banner + ['is_active' => true] + ($bannersEn[$banner['title']] ?? []));
            $this->fillEmpty($model, $bannersEn[$banner['title']] ?? []);
        }

        // [category slug, name, description, price (AED), photo id, featured]
        $items = [
            ['grills','مشاوي مشكلة ريتش','تشكيلة من الكباب والشيش طاووق والريش المشوية على الفحم، تقدم مع الخبز والصوص.','68.00','photo-1544025162-d76694265947',true],
            ['grills','كباب لحم مشوي','أسياخ كباب لحم متبلة بتوابل خاصة ومشوية على الفحم.','48.00','photo-1558030006-450675393462',true],
            ['grills','شيش طاووق','قطع دجاج متبلة ومشوية، تقدم مع الثومية والبطاطس.','42.00','photo-1532550907401-a500c9a57435',false],
            ['grills','ريش ضأن مشوية','ريش ضأن طرية متبلة ومشوية بعناية على الفحم.','76.00','photo-1544025162-d76694265947',true],
            ['grills','نصف دجاجة مشوية','نصف دجاجة متبلة بتتبيلة ريتش ومشوية حتى الكمال.','39.00','photo-1598103442097-8b74394b95c6',false],
            ['grills','أجنحة دجاج باربكيو','أجنحة دجاج مشوية بصوص الباربكيو المميز.','32.00','photo-1527477396000-e27163b481c2',false],
            ['salads','سلطة ريتش','خضروات طازجة مع الجبن والصلصة الخاصة.','24.00','photo-1512621776951-a57141f2eefd',true],
            ['salads','فتوش','خضروات مقرمشة مع الخبز المحمص ودبس الرمان.','19.00','photo-1512621776951-a57141f2eefd',false],
            ['salads','تبولة','بقدونس طازج وبرغل وطماطم وليمون وزيت زيتون.','18.00','photo-1540420773420-3366772f4999',false],
            ['salads','حمص بالطحينة','حمص كريمي بالطحينة وزيت الزيتون.','17.00','photo-1577805947697-89e18249d767',false],
            ['hot-drinks','إسبريسو','قهوة إسبريسو غنية بطبقة كريما متوازنة.','14.00','photo-1510707577719-ae7c14805e3a',true],
            ['hot-drinks','كابتشينو','إسبريسو مع الحليب المبخر ورغوة ناعمة.','19.00','photo-1570968915860-54d5c301fa9f',true],
            ['hot-drinks','لاتيه','قهوة إسبريسو ممزوجة بالحليب الساخن.','20.00','photo-1461023058943-07fcbe16d735',false],
            ['hot-drinks','شاي كرك','شاي أسود بالحليب والهيل والزعفران.','12.00','photo-1571934811356-5cc061b6821f',false],
            ['hot-drinks','هوت شوكليت','شوكولاتة ساخنة غنية بالحليب.','18.00','photo-1542990253-0b8be8f6b1e7',false],
            ['cold-drinks','آيس لاتيه','إسبريسو بارد مع الحليب ومكعبات الثلج.','21.00','photo-1461023058943-07fcbe16d735',true],
            ['cold-drinks','آيس أمريكانو','إسبريسو مخفف بالماء البارد والثلج.','17.00','photo-1517701604599-bb29b565090c',false],
            ['cold-drinks','ليمون بالنعناع','ليمون طازج ونعناع مع الثلج.','18.00','photo-1513558161293-cdae765c4b86',true],
            ['cold-drinks','عصير برتقال طازج','برتقال طبيعي يعصر عند الطلب.','20.00','photo-1613478223719-2ab802602423',false],
            ['cold-drinks','موهيتو فراولة','فراولة ونعناع وليمون ومياه فوارة.','23.00','photo-1513558161293-cdae765c4b86',false],
            // Complete meals and sandwiches sections with photographed menu items.
            ['meals','وجبة كباب ريتش','كباب لحم مشوي يقدم مع الأرز الشرقي والسلطة والخبز.','59.00','photo-1544025162-d76694265947',true],
            ['meals','وجبة دجاج مشوي','دجاج متبل ومشوي يقدم مع البطاطس والأرز والثومية.','49.00','photo-1598103442097-8b74394b95c6',true],
            ['meals','وجبة شيش طاووق','قطع شيش طاووق على الفحم مع أرز وخضروات مشوية.','46.00','photo-1532550907401-a500c9a57435',false],
            ['meals','وجبة برجر لحم','برجر لحم بقري مع الجبن والخضروات والبطاطس.','45.00','photo-1568901346375-23c9450c58cd',false],
            ['sandwiches','ساندوتش شيش طاووق','دجاج شيش طاووق مشوي مع الثومية والخضروات الطازجة.','29.00','photo-1606755962773-d324e0a13086',true],
            ['sandwiches','ساندوتش كباب','كباب لحم مشوي داخل خبز طازج مع الطحينة والبقدونس.','32.00','photo-1553909489-cd47e0ef937f',true],
            ['sandwiches','ساندوتش برجر ريتش','برجر لحم مع الجبن والخس والطماطم وصوص ريتش.','34.00','photo-1568901346375-23c9450c58cd',false],
            ['sandwiches','ساندوتش دجاج كريسبي','دجاج مقرمش مع الخس والمايونيز داخل خبز طري.','30.00','photo-1606755962773-d324e0a13086',false],
            ['salads','سلطة سيزر بالدجاج','خس طازج وقطع دجاج مشوية وبارميزان وصوص سيزر.','29.00','photo-1546793665-c74683d3f0c1',false],
            ['cold-drinks','عصير مانجو طازج','مانجو طبيعية مخفوقة وتقدم باردة.','22.00','photo-1622597467836-f3285f2131b8',false],
            ['hot-drinks','قهوة تركية','قهوة تركية غنية تقدم ساخنة برغوة خفيفة.','15.00','photo-1495474472287-4d71bcdd2085',false],
        ];
        foreach ($items as [$slug, $name, $description, $price, $photo, $featured]) {
            $category = Category::where('slug', $slug)->firstOrFail();
            $product = Product::firstOrCreate(['name'=>$name, 'category_id'=>$category->id], [
                'description'=>$description, 'description_en'=>$productsEn[$name][1] ?? null, 'name_en'=>$productsEn[$name][0] ?? null, 'price'=>$price,
                'image_path'=>'/media/catalog/' . $photo . '.webp',
                'is_available'=>true, 'is_featured'=>$featured, 'stock_quantity'=>null,
            ]);
            $this->fillEmpty($product, ['name_en' => $productsEn[$name][0] ?? null, 'description_en' => $productsEn[$name][1] ?? null]);
        }
    }

    /** Writes the given values only into attributes that are still empty on an existing row. */
    private function fillEmpty(\Illuminate\Database\Eloquent\Model $model, array $values): void
    {
        $missing = [];
        foreach ($values as $attribute => $value) {
            if ($value !== null && blank($model->{$attribute})) {
                $missing[$attribute] = $value;
            }
        }
        if ($missing !== []) {
            $model->forceFill($missing)->save();
        }
    }
}
