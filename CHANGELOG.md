# v7 — Frontend polish

- Banners: the three home banners change every 2 seconds (`RICH_BANNER_INTERVAL_MS`), with pause button, progress bar, swipe and keyboard support.
- Images: uploads are resized (banners 1800px, items 1100px) and compressed; new command `php artisan rich:localize-images [--dry-run]` copies pictures linked from other websites onto the site's own storage (same pictures, nothing deleted; failures keep their old link).
- Speed: Bootstrap and axios removed (~300 KB), first banner preloaded, images sized/lazy-loaded, theme applied before first paint.
- Cards, cart (+/- stepper, unavailable items flagged, subtotal/delivery), checkout (payment cards, receipt rules, file checks), add-to-cart without reload, toasts, loading states.
- Arabic/English: remaining texts translated, RTL arrows/phone fields fixed, own pagination, dark mode fixes, branded error pages.
- Admin: dark mode on load, dismissible messages, busy buttons, image size/type checks.

# Changelog

## 2026-12-12 (9) — دخول الأدمن على خطوتين
- صفحة الدخول فيها الاسم والهاتف وكلمة المرور فقط؛ بعد الضغط على «دخول» تظهر صفحة منفصلة لإدخال الرمز.
- وضع التجربة المحلي (بدون مفاتيح بريد، بيئة local، localhost فقط) يقبل أي رمز، ويتوقف تلقائياً بمجرد إضافة مفتاح الإرسال.
- `rich:create-admin` صار يقبل `--email` (أو يسأل عنه) ليصل الرمز إلى بريد الأدمن.

## 2026-12-11 (8) — إشعارات البريد للأدمن والعملاء + تقوية الأمان
- **صفحات التحقق:** حُذف سطر «وضع التجربة المحلي» من صفحة التحقق من البريد (العملاء والإدارة وتغيير البريد).
- **إشعارات الأدمن:** بمجرد إضافة مفتاح خدمة الإرسال (`RESEND_API_KEY` أو `BREVO_API_KEY` + `MAIL_FROM_ADDRESS`) تصل رسائل إلى كل حسابات الأدمن ذات البريد الموثّق وإلى `RICH_ADMIN_ALERT_EMAIL`: عميل جديد، دفع ببطاقة، توصيل طلب. بدون مفتاح لا يُرسل شيء.
- **رسائل العملاء:** كود إنشاء الحساب (يصل للعميل فقط، لا يُرسل أبداً للأدمن)، رسالة عند نجاح الدفع بالبطاقة، رسالة عند توصيل الطلب.
- **الأمان:** حدّ لعدد أكواد التحقق لكل بريد (5 كل 10 دقائق) ضد إغراق صناديق الآخرين؛ تنظيف اسم العميل في الرسائل (منع حقن أسطر مزيفة)؛ تحديث تعليقات `.env.example`.
- **اختبارات:** `AdminAlertsTest`.

## 2026-12-10 (7) — مراجعة قاعدة البيانات والطلبات والدفع والنسخ الاحتياطي
- **Migrations:** migration `2026_12_08` لم يعد يستدعي `App\Support\Phone` (ينسخ القاعدة داخله حتى لا ينكسر إن تغيّر الكلاس لاحقاً)؛ `down()` في `2026_02_01` يحذف الفهرس الفريد قبل العمود. جديد: `2026_12_13_000000` يضيف قيود CHECK على PostgreSQL (لا أسعار/مبالغ سالبة، لا كمية صفر في بنود الطلب، لا مخزون سالب؛ بصيغة `NOT VALID` فلا تفشل على بيانات قديمة) وفهرسين لمفتاحين أجنبيين (`activity_logs.user_id`, `order_status_histories.user_id`).
- **DatabaseSeeder:** لم يعد يكتب فوق ما عدّله المطعم من لوحة الإدارة (أسعار، صور، توفر، ترتيب، أسماء). ينشئ الناقص فقط ويملأ النص الإنجليزي الفارغ. لم يعد يُخفي الأقسام التي أضافها المطعم؛ الإخفاء القديم صار اختيارياً بـ `RICH_SEED_RETIRE_UNLISTED=true` لمرة واحدة. كل التشغيل داخل transaction واحدة.
- **الطلبات:** رقم الطلب يُتحقق من عدم تكراره؛ تعارض فريد غير مرتبط بمفتاح منع التكرار لم يعد يُعامل كـ«ضغطة مزدوجة» (كان يعطي 404) بل رسالة خطأ واضحة مع بقاء السلة وعدم خصم مخزون.
- **Paymob:** (1) Callback نجاح قديم صحيح التوقيع لم يعد يُحوّل طلباً **مستردّاً** إلى «مدفوع»؛ (2) يُتجاهل أي callback من integration غير المضبوط عندنا؛ (3) معاملة بوابة واحدة لا تسدّد إلا طلباً واحداً دون أن يعطي الـ webhook خطأ 500 (كان Paymob سيعيد المحاولة بلا نهاية)؛ (4) يُمسح `paymob_client_secret` بعد الدفع.
- **النسخ الاحتياطي:** `backup.sh` و`restore.sh` كانا يتوقفان بصمت إن لم يكن `DB_HOST` أو `DB_PORT` في `.env` (`set -e` + `pipefail`)؛ أُصلح. `restore.sh` يتحقق من سلامة الملفات قبل أي تغيير. `restore-drill.sh` يتحقق من جدول `migrations` وجداول أساسية.
- **اختبارات جديدة:** `DatabaseSchemaTest`, `DatabaseSeederTest`, `OrderIntegrityTest`, `PaymobHardeningTest`, `AdminAccessMatrixTest`, `ProductImageUploadTest`, `Unit/DeployScriptsTest`.
- **ما لم يُنفَّذ بعد:** `composer.lock` و`package-lock.json` (يلزم اتصال بالإنترنت: شغّل `scripts/generate-locks.sh` أو Workflow «Generate lock files»)، وتشغيل الاختبارات فعلياً على PostgreSQL، وتجربة استعادة حقيقية بـ `deploy/restore-drill.sh`.

## 2026-12-10 (6) — أقسام المطعم الجديدة
- الأقسام أصبحت: المشاوي، الوجبات، السندوتشات، السلطات، المشروبات الباردة، المشروبات الساخنة.
- أُخفيت الأقسام القديمة وأصنافها وبانراتها من الموقع (دون حذف من قاعدة البيانات) عند تشغيل `db:seed`.
- حُذفت الحلويات من الأقسام، وأُضيف رابطا «الوجبات» و«السندوتشات» إلى القائمة الرئيسية والتذييل.
- المساعد يعرض الأقسام الجديدة من قاعدة البيانات، ويعرف الكلمات «وجبات» و«سندوتشات».
- الأقسام الجديدة بدون أصناف تجريبية؛ أضف أصنافها وأسعارها من لوحة الإدارة.

## 2026-12-10 (5) — المساعد الذكي لريتش: أقسام وأسعار لحظية
- المساعد يعرض **الأقسام النشطة** من قاعدة البيانات مباشرة («ايه الأقسام عندكم؟» / «what sections do you have?»)، فأي قسم يُضاف أو يُخفى من الإدارة يظهر فوراً.
- سؤال عن قسم («بكام المشاوي؟» / «grills») يعرض أصنافه المتاحة مع **أسعارها الحالية** من قاعدة البيانات، ولا تُعرض الأصناف غير المتاحة.
- الإجابة تتبع لغة السؤال (عربي أو إنجليزي)، والعملة د.إ / AED كما في الموقع.
- `resources/ai-prompts/rich-assistant.txt` أُعيد كتابته ليصف السلوك الفعلي، دون أي ذكر للاسم القديم.
- اختبارات جديدة: `AssistantLiveMenuTest` (الأقسام الحية، الأسعار المحدّثة، الأصناف غير المتاحة، اللغة، عدم ذكر الاسم القديم).

## 2026-12-10 (3) — هيكل المستودع backend/ + frontend/
- Laravel كله في `backend/`، وأصول Vite في `frontend/` (تُبنى إلى `backend/public/build`)، و`database/` و`tests/` داخل `backend/` (بنية Laravel القياسية، بلا نسخ مكررة أو روابط رمزية)، و`.env` واحد في الجذر (يقرؤه Laravel عبر `bootstrap/app.php`).
- حُدّثت Dockerfile وworkflows الـ CI وdependabot وسكربتات النشر والتشغيل المحلي والوثائق. أقفال التبعيات صارت `backend/composer.lock` و`frontend/package-lock.json`.
- لم يُشغَّل بناء Docker ولا الاختبارات في بيئة التطوير هذه: شغّل `./scripts/local-test.sh` وبناء staging قبل الرفع.

## 2026-12-10 (2) — تشغيل محلي بأمر واحد
- `scripts/local-setup.sh` و`local-run.sh` و`local-test.sh` و`.env.local.example`، وتحديث `docs/FEDORA-LOCAL.md` (الدخول بالهاتف لا البريد، ضبط `pg_hba.conf` في Fedora، لا Redis محليًا).

## 2026-12-10 — توزيع الحمل الصحيح + فصل Redis + وثيقة HA
- **PHP-FPM:** `fastcgi_pass` يعيد حلّ العنوان كل 5 ثوانٍ ويجرّب عنوانًا آخر عند الفشل؛ و`docker-compose.scale.yml` يضيف HAProxy (`fpm-lb`، `leastconn` + فحص صحة) لأن `--scale app=N` وحده لا يضمن توزيعًا متساويًا. Caddy يكتشف نسخ `web` عبر DNS (`docker/Caddyfile.scale`).
- **Redis:** فُصل إلى `redis` (جلسات/طابور/أقفال/عدّادات حدود، `noeviction`) و`redis-cache` (كاش فقط، `allkeys-lru`). متغيرات جديدة: `REDIS_CACHE_MAXMEMORY`, `REDIS_CACHE_HOST`, `CACHE_LIMITER_STORE`. مفتاح نسخة `CatalogCache` يبدأ من `time()`.
- **PgBouncer:** `LISTEN_PORT=6432` صريح، healthcheck، وخدمة `migrate` تعمل مرة واحدة (لا سباق migrations بين النسخ).
- **جديد:** `docs/HA.md` (ما هو مكرَّر وما ليس كذلك وخطة إزالة نقاط الفشل)، `deploy/restore-drill.sh` (تجربة استعادة في حاوية مؤقتة)، `deploy/failover-drill.sh` (قتل خدمة وقياس الفشل والتعافي)، `deploy/redis-watch.sh` (تنبيه امتلاء Redis).
- لا تزال Caddy وPostgres وRedis والجهاز نقاط فشل منفردة على سيرفر واحد: انظر `docs/HA.md`.

## 2026-12-09 (2) — حدود الطلبات لا تفترض أن IP = شخص
- `throttle:global` يعدّ الآن: العميل المسجّل **لكل حساب**، والزائر **لكل (IP + متصفح + لغة)**، مع سقف مرتفع لكل IP (`RICH_RATE_LIMIT_IP`). متغيرات جديدة: `RICH_RATE_LIMIT_USER`, `RICH_RATE_LIMIT_IP`, `RICH_LOGIN_IP_LIMIT`, `RICH_REGISTER_IP_LIMIT`, `RICH_ASSISTANT_LIMIT`, `RICH_RATE_LIMIT_ALLOW_IPS`. حُذفت القيمة الاحتياطية المتضاربة 240.
- محدّدات مسماة جديدة `register` و`assistant` بدل `throttle:5,1` و`throttle:30,1` لكل IP. حد الدخول للحساب (5/دقيقة) لم يتغير؛ حد IP للدخول صار 60.
- معرفة IP الزائر خلف CDN/LB: Caddy يحسبه من `CDN_TRUSTED_PROXIES` + `CLIENT_IP_HEADERS` ويمرّره في `X-Rich-Client-IP`، وnginx يصدّقه من شبكة Docker فقط، فيصير `REMOTE_ADDR` صحيحًا. في Docker لم يعد `X-Forwarded-For` مصدرًا للـ IP (لا يمكن تزويره). `TRUST_FORWARDED_FOR` للتحكم اليدوي.
- nginx: حدود أعلى (100 طلب/ث لكل IP، burst 300)، `limit_conn` 100، نموذج الدخول 30/دقيقة، دخول الإدارة منطقة مستقلة، قائمة استثناء `docker/rate-limit-allowlist.conf`، وردّ 429 سريع مع `Retry-After`. نفس التعديلات في `deploy/nginx.conf.example` مع شرح `real_ip` لـ Cloudflare/LB.
- `deploy/cdn-ranges.sh` لجلب نطاقات Cloudflare، ووثيقة `docs/RATE-LIMITING.md`، واختبارات `RateLimitTest`.

## 2026-12-09 — تخزين قابل للتوزيع + قياس أداء حقيقي
**التخزين (Object Storage + CDN)**
- أقراص جديدة `s3-public` (الصور عبر CDN) و`s3-private` (الإيصالات، بلا رابط عام، تشفير SSE)، تُختار من `.env` (`MEDIA_DISK`, `RECEIPTS_DISK`). الافتراضي بقي أقراصًا محلية فلا شيء يتغير على سيرفر واحد. حزمة جديدة: `league/flysystem-aws-s3-v3` (شغّل `scripts/generate-locks.sh` لتحديث `composer.lock`).
- `App\Support\Media` و`App\Support\Receipts` يوحّدان كل قراءة/كتابة. الصور تُعاد ترميزها (حذف EXIF/GPS وأي حمولة مخفية) وتُحفظ بأسماء عشوائية مع Cache-Control طويل للـ CDN.
- فشل التخزين لم يعد صامتًا: لا يُنشأ طلب بدون إيصال، ويظهر خطأ واضح في نموذج الصورة.
- أوامر جديدة: `rich:storage-migrate` (نقل الملفات الموجودة، آمن لإعادة التشغيل، `--dry-run`, `--delete-source`) و`rich:storage-check` (كتابة/قراءة/حذف + فحص الـ CDN + التأكد أن الإيصالات بلا رابط عام وأن الـ bucketين مختلفان).
- `RICH_REQUIRE_OBJECT_STORAGE=true` يمنع إقلاع التطبيق على أقراص محلية في بيئة متعددة السيرفرات.
- القرص `local` لم يعد يُقدَّم عبر `/storage` (`serve=false`).
- وثيقة جديدة `docs/STORAGE.md`، واختبارات `ObjectStorageTest`.

**الأداء**
- حُذفت تقديرات «25 طلب/ث لكل عامل» و«200 عامل» من `docs/SCALING.md` لأنها غير مُقاسة، واستُبدلت بمعادلات وبطريقة قياس.
- `deploy/loadtest.k6.js` يعمل الآن بمعدل طلبات ثابت ومزيج حركة واقعي ويقرأ المنتجات من sitemap؛ و`deploy/benchmark.sh` يرفع الحمل بخطوات ويكتب تقريرًا في `docs/benchmarks/`.

## 2026-12-08 — تسجيل الدخول بالهاتف
- الدخول للمتجر ولوحة الإدارة بـ **الاسم + رقم الهاتف + كلمة المرور**. رقم الهاتف فريد ويُوحَّد شكله (مسافات/شرطات/أرقام عربية). أي خطأ في الاسم أو الرقم أو كلمة المرور يعطي نفس الرسالة وبنفس الزمن.
- إلغاء المصادقة الثنائية بالكامل (الواجهات، المسارات، الأعمدة، الاختبارات).
- إلغاء البريد من الحسابات: لا تفعيل بريد ولا استعادة كلمة المرور بالبريد. استعادة كلمة المرور بواسطة صاحب المطعم: `php artisan rich:set-password <phone>`.
- أوامر artisan الآن بالهاتف: `rich:create-admin`, `rich:set-role`, `rich:set-password`.
- migration جديدة `2026_12_08_000000_phone_login_and_remove_two_factor` (توحيد الهواتف + unique، البريد اختياري، حذف أعمدة 2FA). إن وُجد حسابان بنفس الهاتف تتوقف مع رسالة تذكرهما.

## 2026-12 — مراجعة الإنتاج

**الأداء والتحمل**
- كاش للصفحة الرئيسية والأقسام وخريطة الموقع، يُفرَّغ تلقائياً عند أي تعديل من الإدارة (`CatalogCache`).
- فهارس لكل الاستعلامات الثقيلة والمفاتيح الأجنبية (PostgreSQL لا ينشئها تلقائياً) + فهارس trigram للبحث.
- لوحة الإدارة: استعلامات مجمّعة بدل تحميل كل الطلبات في الذاكرة.
- Redis للجلسات والكاش والطابور.
- جداول `jobs` و`failed_jobs`، وتنظيف تلقائي (سجل النشاط > 12 شهراً، رموز الاستعادة، المهام الفاشلة).
- سجلات يومية بحد 14 يوماً، مهلة اتصال قاعدة البيانات.

**ملفات Lock والاختبارات**
- `scripts/generate-locks.sh` (عبر Docker) وworkflow باسم *Generate lock files* لإنشاء `composer.lock` و`package-lock.json` وحفظهما؛ سكربت النشر يتوقف برسالة واضحة إن غابا، وCI يشغّل كل الاختبارات تلقائياً.

**الأمان**
- حد عام للطلبات لكل IP (`RICH_RATE_LIMIT`) فوق حدود الدخول والمساعد والشكاوى.
- قائمة IP اختيارية للإدارة (`RICH_ADMIN_IPS`) — الباقون يرون 404.
- Nginx: حدود طلبات واتصالات، حجب الملفات الحساسة، منع تنفيذ PHP في الرفع، رؤوس caching صحيحة.
- فئة أقسام غير موجودة ترجع 404 بدل صفحة مكررة.

**الإدارة**
- ثيم الإدارة مطابق للواجهة العامة، أهداف لمس أكبر على الجوال.

**النشر**
- `Dockerfile` متعدد المراحل + `docker-compose.yml` (Caddy HTTPS, Nginx, PHP-FPM, queue, scheduler, PostgreSQL, Redis).
- سكربتات السيرفر العادي (`deploy/`) تثبّت Redis وخدمة الطابور وcron للمجدول.
- GitHub Actions: CI، بناء ونشر صور Docker إلى GHCR، نشر SSH يدوي.
