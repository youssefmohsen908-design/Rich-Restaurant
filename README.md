# Rich Café & Restaurant — مطعم وكافيه (Laravel)

موقع طلبات متكامل بهوية **Rich Café & Restaurant** (إسبريسو وكريمي ولمسات ذهبية) بواجهتين عربي/إنجليزي، وسلة وطلبات ودفع عند الاستلام/تحويل، ومساعد محلي، ولوحة إدارة بصلاحيات. الدخول (للعملاء والإدارة) بالاسم + رقم الهاتف + كلمة المرور.

| الطبقة | التقنية |
|---|---|
| التطبيق | Laravel 12 / PHP 8.3 |
| قاعدة البيانات | PostgreSQL 16 (فهارس على كل الاستعلامات الثقيلة + بحث trigram) |
| الجلسات والكاش والطابور | Redis |
| الواجهة | Vite + CSS خاص، RTL كامل، متجاوب مع الجوال |
| النشر | Docker Compose (HTTPS تلقائي) **أو** سيرفر Ubuntu عادي (Nginx + PHP-FPM + systemd) |

## هيكل المستودع

```
backend/            تطبيق Laravel 12 (app, routes, config, resources/views, public, storage, composer.json, artisan)
frontend/           أصول الواجهة (Vite)
database/           migrations وseeders وfactories   (نسخة مطابقة داخل backend/database يحدّثها scripts/sync-mirrors.sh)
tests/              اختبارات PHPUnit              (نسخة مطابقة داخل backend/tests)
docker/             Caddyfile وnginx وPHP-FPM وHAProxy وentrypoint
Dockerfile          بناء صورتي app وweb
docker-compose.yml  حزمة الإنتاج (+ docker-compose.scale.yml للتوسعة)
.env.example        إعدادات الإنتاج (.env.local.example للتطوير المحلي)
README.md  .gitignore
docs/  deploy/  scripts/  .github/   وثائق، سكربتات النشر والنسخ الاحتياطي، سكربتات التشغيل المحلي، CI
```
`.env` واحد في **جذر المستودع** (يقرأه Laravel وdocker compose). أوامر `composer` و`php artisan` من `backend/`، وأوامر `npm` من `frontend/`.

## تشغيل سريع بـ Docker (موصى به)

```bash
git clone <your-repo-url> rich-cafe && cd rich-cafe
cp .env.example .env
echo "APP_KEY=base64:$(openssl rand -base64 32)"   # الصق الناتج في .env مكان APP_KEY
# عدّل أيضاً في .env: APP_URL, DOMAIN, DB_PASSWORD, REDIS_PASSWORD
docker compose up -d --build
docker compose exec app php artisan rich:create-admin 01000000000 --name="اسمك"
docker compose exec app php artisan db:seed --force    # اختياري: أقسام ومنتجات تجريبية
```

اربط الدومين (سجل A) بعنوان السيرفر وسيصدر Caddy شهادة HTTPS تلقائياً.
التفاصيل الكاملة والنشر بدون Docker وعبر GitHub Actions: [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md).
عدة سيرفرات؟ الصور والإيصالات على Object Storage + CDN: [`docs/STORAGE.md`](docs/STORAGE.md). قياس السعة الحقيقية: [`docs/SCALING.md`](docs/SCALING.md).

## تطوير محلي (Linux / VS Code، بلا Redis ولا Docker)

```bash
./scripts/local-setup.sh   # إعداد كامل: .env، PostgreSQL، الحزم، migrations + بيانات تجريبية، أدمن
./scripts/local-run.sh     # http://127.0.0.1:8000  (الأدمن: /admin/login)
./scripts/local-test.sh    # PHPUnit + اختبار دخان + فحوصات أمان
```
المتطلبات والتفاصيل ومشاكل شائعة: [`docs/FEDORA-LOCAL.md`](docs/FEDORA-LOCAL.md).

## أقسام قائمة الطعام
الروابط الشريط العلوي تعتمد على أقسام القائمة: `grills` `meals` `sandwiches` `salads` `cold-drinks` `hot-drinks` (ينشئها `db:seed`). عند حذف قسم أو إخفائه يُرجع رابطه 404.
روابط `/shop/...` و`/product/{id}` القديمة (من فترة المتجر السابق) تُحوَّل تلقائياً (301) إلى `/menu/...` و`/menu/item/{id}`.

## الوثائق
- [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) — النشر والتشغيل والنسخ الاحتياطي والتوسّع
- [`docs/SECURITY-HARDENING.md`](docs/SECURITY-HARDENING.md) — ما تم تحصينه
- [`docs/ADMIN.md`](docs/ADMIN.md) — دليل لوحة الإدارة والصلاحيات
- [`docs/LOCAL-ASSISTANT.md`](docs/LOCAL-ASSISTANT.md) — المساعد المحلي
- [`CHANGELOG.md`](CHANGELOG.md) — ما تغيّر في هذه المراجعة
- [`SECURITY.md`](SECURITY.md) — الإبلاغ عن الثغرات

## تحديث الأمان / Security update

- [التقرير العربي (25 نقطة)](docs/CHANGE-REPORT-AR.md)
- [Authentication, mail, monitoring, key rotation and recovery](docs/ACCOUNT-SECURITY.md)
- [Paymob testing and reconciliation](docs/PAYMOB.md)

Run `composer install` in `backend/` and `npm ci && npm run build` in `frontend/` if rebuilding the release. For staff access, enroll TOTP and set the initial verification email before going live.
