<?php

namespace App\Services;

/**
 * Rich Café & Restaurant local scripted assistant.
 * Kept local and dependency-light so existing controllers and response contracts remain unchanged.
 */
class AiRestaurantAssistant
{
    private const LINKS = [
        'home' => '/', 'menu' => '/menu', 'about' => '/about',
        'grills' => '/menu/grills', 'salads' => '/menu/salads',
        'hot' => '/menu/hot-drinks', 'cold' => '/menu/cold-drinks',
        'meals' => '/menu/meals', 'sandwiches' => '/menu/sandwiches', 'cart' => '/cart',
        'checkout' => '/checkout', 'orders' => '/profile/orders',
        'complaints' => '/complaints', 'contact' => '/contact', 'profile' => '/profile',
        'register' => '/register',
    ];

    public function reply(string $message): array
    {
        $message = trim($message);
        // The reply language is the site language the visitor chose, not the language of the question.
        $arabic = self::isArabic($message);
        $promptExists = is_file(resource_path('ai-prompts/rich-assistant.txt'));
        if ($message === '') {
            return $this->result('من فضلك اكتب سؤالك عن ريتش.', 'Please type your question about Rich.');
        }

        $text = $this->normalize($message);
        $reply = null;
        $link = null;
        $matched = false;
        $rules = [
            ['identity', ['من انت','مين انت','who are you','what are you'], 'أنا مساعد ريتش كافيه ومطعم، وأقدر أساعدك في استكشاف قائمة الطعام والطلبات والتواصل معنا.', "I'm the Rich Café & Restaurant assistant. I can help you explore the menu, orders and contact information.", null],
            ['greeting', ['اهلا','مرحبا','السلام عليكم','hello','hi','hey','good morning','good evening'], 'أهلاً بك في ريتش كافيه ومطعم! كيف أقدر أساعدك؟', 'Welcome to Rich Café & Restaurant! How can I help you?', null],
            ['grills', ['مشاوي','مشويات','كباب','شيش طاووق','ريش','grills','grilled food','kebab','shish tawook'], 'تفضل قسم المشاوي في قائمة ريتش.', 'Here is the Rich grills menu.', 'grills'],
            ['salads', ['سلطه','سلطات','فتوش','تبوله','حمص','salad','salads','appetisers','appetizers'], 'تفضل قسم السلطات والمقبلات.', 'Here are our salads and appetisers.', 'salads'],
            ['hot', ['قهوه','قهوة','كابتشينو','لاتيه','اسبريسو','شاي','مشروبات ساخنه','hot drinks','coffee','cappuccino','latte','espresso','tea'], 'تفضل قسم القهوة والمشروبات الساخنة.', 'Here are our coffee and hot drinks.', 'hot'],
            ['cold', ['مشروبات بارده','عصير','موهيتو','ليمون بالنعناع','ايس لاتيه','cold drinks','juice','mojito','iced latte','lemon mint'], 'تفضل قسم المشروبات الباردة والعصائر.', 'Here are our cold drinks and juices.', 'cold'],
            ['meals', ['وجبات','وجبه','meal','meals'], 'تفضل قسم الوجبات.', 'Here are our meals.', 'meals'],
            ['sandwiches', ['سندوتشات','سندويتشات','سندوتش','سندويتش','ساندوتش','sandwich','sandwiches'], 'تفضل قسم السندوتشات.', 'Here are our sandwiches.', 'sandwiches'],
            ['about', ['من نحن','عن ريتش','about us','about rich'], 'ريتش كافيه ومطعم يقدم المشاوي والوجبات والسندوتشات والسلطات والمشروبات الباردة والساخنة.', 'Rich Café & Restaurant serves grills, meals, sandwiches, salads, cold and hot drinks.', 'about'],
            ['contact', ['تواصل','رقم الهاتف','واتساب','العنوان','contact','phone number','whatsapp','address'], 'يمكنك التواصل مع فريق ريتش من صفحة التواصل.', 'You can contact the Rich team from our Contact page.', 'contact'],
            ['hours', ['مواعيد العمل','مواعيد','مفتوح','امتي تفتحوا','متى تفتحون','امتى بتفتحوا','opening hours','working hours','open now'], 'مواعيد العمل تظهر في صفحة التواصل عند إضافتها من الإدارة.', 'Opening hours are shown on the Contact page when configured by the restaurant.', 'contact'],
            ['price', ['السعر','بكام','بكم','الاسعار','price','prices','how much','cost'], 'الأسعار المعتمدة هي الأسعار الظاهرة بجوار كل صنف في القائمة.', 'The current menu prices are displayed beside each item.', 'menu'],
            ['availability', ['متاح','متوفر','نفد','available','availability','in stock'], 'التوفر المعروض في القائمة وقت الطلب هو المرجع.', 'The availability shown on the menu at the time of ordering is the reference.', 'menu'],
            ['menu', ['منيو','قائمه الطعام','قائمة الطعام','المنيو','المتجر','المنتجات','الاصناف','menu','shop','store','products','catalogue','catalog'], 'تفضل قائمة ريتش، يمكنك استعراض الأصناف والأسعار وإضافتها إلى السلة.', 'Here is the Rich menu. Browse dishes and prices, then add your choices to the cart.', 'menu'],
            ['cart', ['السله','عربة التسوق','cart','basket'], 'افتح السلة لمراجعة اختياراتك والإجمالي قبل إتمام الطلب.', 'Open your cart to review your choices and total before checkout.', 'cart'],
            ['checkout', ['اتمام الطلب','الدفع','checkout','payment','pay'], 'تفضل صفحة إتمام الطلب. ستظهر طرق الدفع المتاحة هناك.', 'Continue to checkout to see the available payment methods.', 'checkout'],
            ['orders', ['طلباتي','تتبع الطلب','حاله الطلب','وين طلبي','فين طلبي','طلبي وين','طلبي فين','my orders','track my order','track an order','track order','order status'], 'لمتابعة طلباتك، افتح صفحة طلباتي بعد تسجيل الدخول.', 'Sign in and open My Orders to track your orders.', 'orders'],
            ['register', ['انشاء حساب','حساب جديد','register','sign up','create account'], 'يمكنك إنشاء حساب جديد من صفحة التسجيل.', 'You can create an account from the registration page.', 'register'],
            ['complaints', ['شكوى','مشكله','استرجاع','استبدال','فلوسي ترجع','استرد فلوسي','الغاء الطلب','complaint','problem','return','refund','exchange','cancel'], 'للمساعدة بخصوص طلب أو شكوى، أرسل التفاصيل من صفحة الشكاوى.', 'For order support or complaints, send the details through the Complaints page.', 'complaints'],
            ['profile', ['حسابي','الملف الشخصي','profile','my account'], 'يمكنك مراجعة بيانات حسابك من صفحة الملف الشخصي.', 'You can review your account details from your profile.', 'profile'],
        ];

        foreach ($rules as [$id, $phrases, $ar, $en, $target]) {
            if ($this->matches($text, $phrases)) {
                $reply = $arabic ? $ar : $en;
                $matched = true;
                $link = $target ? self::LINKS[$target] : null;
                break;
            }
        }

        if ($reply === null) {
            $reply = $arabic
                ? 'عذراً، أنا مساعد مطعم ريتش فقط. أستطيع مساعدتك في الأقسام والأصناف والأسعار والطلبات والتواصل والشكاوى. ماذا تود أن تعرف؟'
                : 'Sorry, I can only help with Rich Café & Restaurant: the Rich menu, dishes, prices, orders, contact and complaints. What would you like to know?';
        }

        return ['reply' => $reply, 'link' => $link, 'local' => true, 'prompt_loaded' => $promptExists, 'matched' => $matched];
    }

    public static function isArabic(string $message): bool
    {
        return (bool) preg_match('/[\x{0600}-\x{06FF}]/u', $message);
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower($value, 'UTF-8');
        $value = preg_replace('/[\x{064B}-\x{065F}\x{0670}ـ]/u', '', $value) ?? $value;
        $value = strtr($value, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه']);
        return preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);
    }

    private function matches(string $text, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            $phrase = $this->normalize($phrase);
            if (preg_match('/^[a-z0-9 ]+$/i', $phrase)) {
                if (preg_match('/(?<![a-z0-9])' . preg_quote($phrase, '/') . '(?![a-z0-9])/i', $text)) return true;
            } elseif (mb_strpos($text, $phrase) !== false) {
                return true;
            }
        }
        return false;
    }

    private function result(string $ar, string $en): array
    {
        return ['reply' => app()->getLocale() === 'ar' ? $ar : $en, 'link' => null, 'local' => true, 'prompt_loaded' => true, 'matched' => false];
    }
}
