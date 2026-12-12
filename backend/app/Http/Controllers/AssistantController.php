<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\AiRestaurantAssistant;
use App\Support\Db;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Rich Café & Restaurant assistant endpoint. Order of answers:
 *  1. a product whose exact name appears in the message           -> live price + link to the dish
 *  2. a question about the sections ("ايه الأقسام", "what sections") -> live list of active sections + link
 *  3. a section whose name appears in the message                  -> its available dishes with live prices
 *  4. a rule from AiRestaurantAssistant (identity, hours, complaints ...)
 *  5. a keyword search over real product names ("do you have kofta?") -> up to 3 products + link
 *  6. the fixed out-of-scope reply
 * Nothing is invented: sections, names and prices always come from the database at request time.
 * The reply uses the same language as the question (Arabic or English).
 */
class AssistantController extends Controller
{
    /** Words that carry no product meaning (Arabic + English). */
    private const STOP_WORDS = [
        'عندكم', 'عندك', 'فيه', 'هل', 'عايز', 'عايزه', 'اريد', 'ابغى', 'ابي', 'محتاج', 'محتاجه', 'ورني', 'وريني', 'اعرض', 'عرض', 'لو', 'سمحت', 'فضلك', 'ممكن', 'يوجد', 'متوفر', 'عندكو',
        'do', 'you', 'have', 'any', 'are', 'there', 'the', 'want', 'need', 'looking', 'for', 'show', 'find', 'search', 'your', 'some', 'with', 'please', 'got', 'can', 'get', 'buy', 'does', 'rich', 'ريتش', 'what', 'which', 'who', 'how', 'when', 'where', 'why', 'this', 'that', 'from', 'about', 'tell', 'give', 'ماذا', 'كيف', 'لماذا', 'متى', 'اين', 'هذا', 'هذه', 'عن',
    ];

    /** Normalized phrases that ask for the list of sections. */
    private const SECTION_QUESTIONS = [
        'الاقسام', 'اقسام', 'القسم', 'قسم', 'sections', 'section', 'categories', 'category',
        'ايه عندكم', 'إيه عندكم', 'اي عندكم', 'وش عندكم', 'ايش عندكم', 'عندكم ايه', 'عندكم ايش',
        'what do you have', 'what do you serve', 'what do you sell', 'what is on the menu', "what's on the menu",
    ];

    /** Phrases that ask for a recommendation (Arabic + English), matched after normalization. */
    private const RECOMMEND_QUESTIONS = [
        'اقترح', 'اقتراح', 'تنصح', 'تنصحني', 'بتنصح', 'توصي', 'توصيه', 'نصيحه', 'ينصح', 'ايش الافضل', 'وش الافضل', 'شو الافضل', 'الاكثر طلبا', 'الاكثر مبيعا', 'الاشهر',
        'recommend', 'suggest', 'suggestion', 'best seller', 'bestseller', 'most popular', 'popular', 'what is good', 'what should i', 'what is best',
    ];

    /** Phrases that ask to add a dish to the cart. */
    private const CART_ACTIONS = [
        'اضف للسله', 'اضيف للسله', 'ضيف للسله', 'ضيفه للسله', 'اضفه للسله', 'اضيفه للسله', 'اطلب', 'احجز',
        'add to cart', 'add it to', 'order it', 'add this',
    ];

    /** Follow-up questions about the dish we talked about before (e.g. "how much is it?"). */
    private const FOLLOW_UP = [
        'سعره', 'سعرها', 'بكام', 'بكم', 'كم سعر', 'كم سعره', 'كم سعرها', 'وصفه', 'وصفها', 'مكوناته', 'مكوناتها', 'ايش فيه', 'وش فيه', 'شو فيه',
        'how much', 'price', 'description', 'ingredients', 'what is in', 'what is it', 'tell me more',
    ];

    /** Insults and abuse (Arabic + English). Only used to answer politely, never repeated back. */
    private const ABUSE = [
        'غبي', 'حمار', 'كلب', 'تافه', 'زباله', 'قذر', 'حقير', 'اخرس', 'اسكت', 'عبيط', 'ملعون', 'يلعن',
        'stupid', 'idiot', 'dumb', 'shut up', 'fuck', 'fucking', 'bitch', 'asshole', 'bastard', 'damn you',
    ];

    public function reply(Request $request, AiRestaurantAssistant $assistant): JsonResponse
    {
        $message = $request->validate(['message' => 'required|string|max:1500'])['message'];
        $parts = preg_split('/[؟?؛;\n]+|\s+and\s+(?=(?:what|where|when|how|do|can)\b)|\s+و(?=(?:فين|وين|امتى|متى|ازاي|كيف|ايش|شو|هل)(?:\s|$))/iu', $message, 3, PREG_SPLIT_NO_EMPTY);
        $parts = array_values(array_filter(array_map('trim', $parts ?: [$message])));
        if (count($parts) > 1) {
            // Read-only answers only. Never split a message into multiple cart writes.
            $results = [];
            foreach ($parts as $part) {
                $results[] = $this->answer($part, $assistant, false)->getData(true);
            }
            $primary = collect($results)->first(fn ($result) => ! empty($result['link']));
            return $this->json(implode("\n\n", array_unique(array_column($results, 'reply'))), $primary['link'] ?? null);
        }
        return $this->answer($message, $assistant);
    }

    private function answer(string $message, AiRestaurantAssistant $assistant, bool $allowCart = true): JsonResponse
    {
        $arabic = AiRestaurantAssistant::isArabic($message);
        $text = $this->norm($message);
        // Conversation context: the dish or section the visitor asked about last (kept in the session).
        $context = session('assistant_context', []);

        if ($this->hasPhrase($text, self::ABUSE)) {
            return $this->json(
                $arabic
                    ? 'أعتذر إن لم تكن التجربة مرضية. أنا هنا لمساعدتك في قائمة ريتش والطلبات. إن كانت لديك شكوى حقيقية، يمكنك إرسالها من صفحة الشكاوى.'
                    : 'I am sorry you feel this way. I am here to help with the Rich menu and orders. If you have a real complaint, you can send it from our Complaints page.',
                route('complaints.index', [], false)
            );
        }

        if ($this->hasPhrase($text, self::RECOMMEND_QUESTIONS)) {
            return $this->recommendationReply($arabic);
        }

        $product = $this->mentionedProduct($message);

        if ($allowCart && ($this->hasPhrase($text, self::CART_ACTIONS) || preg_match('/\badd\b.{0,150}\bto (?:my )?cart\b/i', $text))) {
            $target = $product ?? $this->contextProduct($context);
            if ($target) {
                return $this->addToCartReply($target, $arabic);
            }

            return $this->json(
                $arabic ? 'أي صنف تريد إضافته؟ اكتب اسمه، أو اختر قسماً من القائمة.' : 'Which dish would you like to add? Type its name, or choose a section from the menu.',
                route('menu', [], false)
            );
        }

        if ($product) {
            session(['assistant_context' => ['product_id' => $product->id]]);

            return $this->json($this->productReply($product, $arabic), route('menu.item', $product, false));
        }

        if ($this->asksForSections($message)) {
            return $this->sectionsReply($arabic);
        }

        if ($category = $this->mentionedCategory($message)) {
            session(['assistant_context' => ['category_id' => $category->id]]);

            return $this->categoryReply($category, $arabic);
        }

        // A follow-up such as "how much is it?" refers to the dish from the previous answer.
        if ($this->hasPhrase($text, self::FOLLOW_UP) && ($previous = $this->contextProduct($context))) {
            return $this->json($this->productReply($previous, $arabic), route('menu.item', $previous, false));
        }

        $result = $assistant->reply($message);
        if ($result['matched'] ?? false) {
            return response()->json($result);
        }

        $found = $this->searchProducts($message);
        if ($found['products']->count() === 1) {
            $product = $found['products']->first();
            session(['assistant_context' => ['product_id' => $product->id]]);

            return $this->json($this->productReply($product, $arabic), route('menu.item', $product, false));
        }
        if ($found['products']->count() > 1) {
            $list = $found['products']->map(fn ($p) => $this->priceLine($p, $arabic))->implode($arabic ? '، ' : ', ');
            $reply = $arabic
                ? "وجدت هذه الأصناف في ريتش: {$list}. اضغط الرابط لعرض كل النتائج."
                : "I found these dishes at Rich: {$list}. Tap the link to see all results.";

            return $this->json($reply, route('menu', [], false) . '?q=' . urlencode($found['word']));
        }

        return response()->json($result);
    }

    /** The dish remembered from the previous answer, if it is still available. */
    private function contextProduct(array $context): ?Product
    {
        if (empty($context['product_id'])) {
            return null;
        }

        return Product::where('is_available', true)->find($context['product_id']);
    }

    /** Featured dishes from the database (falls back to the newest available dishes). */
    private function recommendationReply(bool $arabic): JsonResponse
    {
        $picks = Product::where('is_available', true)->with('category')
            ->orderByDesc('is_featured')->orderByDesc('id')->limit(3)->get();

        if ($picks->isEmpty()) {
            return $this->json(
                $arabic ? 'ستظهر اقتراحات الأصناف بعد إضافتها في القائمة.' : 'Dish suggestions will appear once dishes are added to the menu.',
                route('menu', [], false)
            );
        }

        $list = $picks->map(fn ($p) => $this->priceLine($p, $arabic))->implode($arabic ? '، ' : ', ');
        $reply = $arabic
            ? "أنصحك بتجربة: {$list}. اضغط الرابط لعرض القائمة كاملة."
            : "I recommend trying: {$list}. Tap the link to see the full menu.";

        return $this->json($reply, route('menu', [], false));
    }

    /** Tells the visitor how to add a dish: the order button is on the dish page. */
    private function addToCartReply(Product $product, bool $arabic): JsonResponse
    {
        $reply = $arabic
            ? "لإضافة «{$product->display_name}» إلى السلة، افتح صفحة الصنف واضغط زر «اطلب الآن». بعدها تراه في سلتك قبل إتمام الطلب."
            : "To add \"{$product->display_name}\" to your cart, open the dish page and press \"Order now\". You will see it in your cart before checkout.";

        return $this->json($reply, route('menu.item', $product, false));
    }

    /** True when the normalized text contains one of the phrases (whole words for Latin phrases). */
    private function hasPhrase(string $text, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            $phrase = $this->norm($phrase);
            if (preg_match('/^[a-z ]+$/i', $phrase)) {
                if (preg_match('/(?<![a-z])' . preg_quote($phrase, '/') . '(?![a-z])/i', $text)) return true;
            } elseif (str_contains($text, $phrase)) {
                return true;
            }
        }

        return false;
    }

    private function json(string $reply, ?string $link): JsonResponse
    {
        return response()->json(['reply' => $reply, 'link' => $link, 'local' => true, 'prompt_loaded' => true, 'matched' => true]);
    }

    /** Currency label matches the storefront for the visitor's country. */
    private function currency(bool $arabic): string
    {
        $info = \App\Support\Money::info();

        return $arabic ? $info['label_ar'] : $info['currency'];
    }

    private function priceLine(Product $p, bool $arabic): string
    {
        $price = \App\Support\Money::amount((float) $p->price);

        return $arabic ? "«{$p->display_name}» ({$price} {$this->currency(true)})" : "\"{$p->display_name}\" ({$price} {$this->currency(false)})";
    }

    private function productReply(Product $product, bool $arabic): string
    {
        $price = \App\Support\Money::amount((float) $product->price);
        $description = trim((string) $product->description);

        return $arabic
            ? "«{$product->display_name}» سعره {$price} {$this->currency(true)} حسب أسعار ريتش الحالية." . ($description !== '' ? " الوصف: {$description}" : '') . ' اضغط الرابط لعرض الصنف.'
            : "\"{$product->display_name}\" costs {$price} {$this->currency(false)} at Rich Café & Restaurant." . ($description !== '' ? " Description: {$description}" : '') . ' Tap the link to view the dish.';
    }

    /** Sections are read from the database on every question, so renamed, added or hidden sections show at once. */
    private function sectionsReply(bool $arabic): JsonResponse
    {
        $sections = Category::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(['slug', 'name', 'name_en']);

        if ($sections->isEmpty()) {
            return $this->json(
                $arabic ? 'ستظهر أقسام القائمة بعد إعدادها من المطعم.' : 'The menu sections will appear once the restaurant sets them up.',
                route('menu', [], false)
            );
        }

        $names = $sections->map(fn ($section) => $arabic ? $section->name : ($section->name_en ?: $section->slug))->implode($arabic ? '، ' : ', ');
        $reply = $arabic
            ? "أقسام ريتش: {$names}. اختر القسم لأعرض لك أصنافه وأسعارها الحالية."
            : "Rich sections: {$names}. Choose a section and I'll show you its dishes and current prices.";

        return $this->json($reply, route('menu', [], false));
    }

    /** Lists the available dishes of one section with their live prices. */
    private function categoryReply(Category $category, bool $arabic): JsonResponse
    {
        $link = route('menu', ['category' => $category->slug], false);
        $dishes = Product::where('is_available', true)
            ->where('category_id', $category->id)
            ->orderByDesc('is_featured')->orderBy('name')
            ->limit(9)->get(['id', 'name', 'name_en', 'price']);

        if ($dishes->isEmpty()) {
            return $this->json(
                $arabic ? "لا توجد أصناف متاحة في «{$category->display_name}» حالياً." : "There are no dishes available in \"{$category->display_name}\" right now.",
                $link
            );
        }

        $shown = $dishes->take(8);
        $list = $shown->map(fn ($p) => $this->priceLine($p, $arabic))->implode($arabic ? '، ' : ', ');
        $more = $dishes->count() > 8;

        $reply = $arabic
            ? "أصناف «{$category->display_name}» وأسعارها الحالية: {$list}." . ($more ? ' وغيرها كثير، اضغط الرابط لعرض الكل.' : '')
            : "Dishes in \"{$category->display_name}\" with current prices: {$list}." . ($more ? ' There are more, tap the link to see all.' : '');

        return $this->json($reply, $link);
    }

    /** Normalizes Arabic and English text for matching (case, diacritics, common letter variants). */
    private function norm(string $value): string
    {
        $value = mb_strtolower($value, 'UTF-8');
        $value = preg_replace('/[\x{064B}-\x{065F}\x{0670}ـ]/u', '', $value) ?? $value;
        $value = strtr($value, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه']);

        return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
    }

    private function asksForSections(string $message): bool
    {
        $text = $this->norm($message);
        foreach (self::SECTION_QUESTIONS as $phrase) {
            $phrase = $this->norm($phrase);
            if (preg_match('/^[a-z ]+$/i', $phrase)) {
                if (preg_match('/(?<![a-z])' . preg_quote($phrase, '/') . '(?![a-z])/i', $text)) return true;
            } elseif (str_contains($text, $phrase)) {
                return true;
            }
        }

        return false;
    }

    /** Finds an active section whose name appears in the message (the longest name wins). */
    private function mentionedCategory(string $message): ?Category
    {
        $text = $this->norm($message);
        $best = null;
        $bestLength = 0;
        foreach (Category::where('is_active', true)->get(['id', 'slug', 'name']) as $category) {
            // Match the Arabic/English name, or the URL slug as words ("hot-drinks" -> "hot drinks").
            $names = [$this->norm((string) $category->name), $this->norm(str_replace('-', ' ', (string) $category->slug))];
            foreach ($names as $name) {
                if (mb_strlen($name) < 3 || ! str_contains($text, $name)) continue;
                if ($best === null || mb_strlen($name) > $bestLength) {
                    $best = $category;
                    $bestLength = mb_strlen($name);
                }
            }
        }

        return $best;
    }

    /** Finds an available product whose real name appears in the message. */
    private function mentionedProduct(string $message): ?Product
    {
        $needle = mb_strtolower($message);
        $names = Cache::remember(
            Product::NAMES_CACHE_KEY,
            60,
            fn () => Product::where('is_available', true)->limit(500)->get(['id', 'name', 'name_en'])
                ->flatMap(fn ($p) => collect([$p->name, $p->name_en])->filter()
                    ->map(fn ($name) => ['id' => $p->id, 'name' => mb_strtolower(trim((string) $name))]))->values()->all()
        );

        // Arabic and English names both match, so an English question finds the dish too.
        foreach ($names as $n) {
            if (mb_strlen($n['name']) >= 3 && $this->mentions($needle, $n['name'])) {
                // The price is always read fresh from the database, never from the name cache.
                return Product::where('is_available', true)->find($n['id']);
            }
        }

        return null;
    }

    /** Latin names must match whole words ("tea" is not in "steak"); Arabic names are matched anywhere (prefixes like "بال" are common). */
    private function mentions(string $haystack, string $name): bool
    {
        if (preg_match('/^[\x20-\x7E]+$/', $name)) {
            return (bool) preg_match('/(?<![\p{L}\p{N}])' . preg_quote($name, '/') . '(?![\p{L}\p{N}])/u', $haystack);
        }

        return str_contains($haystack, $name);
    }

    /**
     * Keyword search ("do you have a kofta plate?"): up to 3 available products whose name
     * contains one of the meaningful words (names only, so off-topic questions never match descriptions). LIKE wildcards are escaped; the query is bounded (4 words, 3 rows).
     *
     * @return array{products: \Illuminate\Support\Collection<int, Product>, word: string}
     */
    private function searchProducts(string $message): array
    {
        $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', mb_strtolower($message)) ?? '';
        $words = collect(preg_split('/\s+/u', trim($clean)) ?: [])
            ->filter(fn ($w) => mb_strlen($w) >= 3 && ! in_array($w, self::STOP_WORDS, true))
            ->unique()->take(4)->values();

        if ($words->isEmpty()) {
            return ['products' => collect(), 'word' => ''];
        }

        $like = Db::like();
        $products = Product::where('is_available', true)
            ->where(function ($q) use ($words, $like) {
                foreach ($words as $w) {
                    $escaped = addcslashes($w, '%_\\');
                    $q->orWhere('name', $like, "%{$escaped}%")->orWhere('name_en', $like, "%{$escaped}%");
                }
            })
            ->orderByDesc('is_featured')->orderByDesc('id')
            ->limit(3)->get(['id', 'name', 'name_en', 'description', 'price']);

        return ['products' => $products, 'word' => (string) $words->first()];
    }
}
