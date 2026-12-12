# النشر · Deployment

الخياران يعملان بنفس الكود. اختر واحداً.

## A) Docker Compose (الأسهل)

المتطلبات: سيرفر Linux (≥ 2 vCPU / 2 GB RAM)، Docker 24+، دومين يشير للسيرفر، المنفذان 80 و443 مفتوحان.

1. `git clone <repo> rich-cafe && cd rich-cafe && cp .env.example .env`
2. عدّل `.env`: `APP_KEY` (`echo "base64:$(openssl rand -base64 32)"`)، `APP_URL=https://دومينك`، `DOMAIN=دومينك`، `DB_PASSWORD`، `REDIS_PASSWORD`، وإعدادات `MAIL_*` (SMTP حقيقي لتصل رسائل التفعيل).
3. `docker compose up -d --build` — أول تشغيل يبني الصور وينفّذ الـ migrations تلقائياً ويصدر شهادة HTTPS.
4. إنشاء أول مدير: `docker compose exec app php artisan rich:create-admin 01000000000 --name="اسمك"` ثم ادخل `/admin/login` بالاسم + رقم الهاتف + كلمة المرور.
5. (اختياري) بيانات تجريبية: `docker compose exec app php artisan db:seed --force`.

الخدمات: `caddy` (HTTPS) → `web` (nginx) → `app` (php-fpm) + `queue` (المهام الخلفية) + `scheduler` (التنظيف) + `postgres` + `redis`. لا يُنشر للخارج إلا 80/443.

**تحديث:** `git pull && docker compose up -d --build` (تُنفَّذ migrations تلقائياً؛ اجعلها متوافقة مع الإصدار السابق).
**سجلات:** `docker compose logs -f app queue`.
**نسخ احتياطي:** `docker compose exec -T postgres pg_dump -U $DB_USERNAME $DB_DATABASE | gzip > rich-$(date +%F).sql.gz` وانسخ أيضاً volume `storage_private` (إيصالات الدفع) و`storage_public` (الصور) — أو إن استخدمت S3 فعّل Versioning وReplication للـ bucketين (`docs/STORAGE.md`). جدولها بـ cron وخزّنها خارج السيرفر.
**استرجاع:** `gunzip -c rich.sql.gz | docker compose exec -T postgres psql -U $DB_USERNAME $DB_DATABASE`.

### نشر الصور من GitHub بدل البناء على السيرفر
يبني workflow `Docker images` صورتين عند كل push على `main` ويرفعهما إلى `ghcr.io/<owner>/<repo>-app` و`-web`. على السيرفر غيّر في `docker-compose.yml` أسطر `build:` إلى `image: ghcr.io/<owner>/<repo>-app:main` (و`-web`) ثم `docker compose pull && docker compose up -d`.

## B) سيرفر Ubuntu 24.04 عادي (Nginx + PHP-FPM)

1. أضف مفتاح SSH للمستخدم `deploy` ثم شغّل **مرة واحدة** `sudo bash deploy/harden-server.sh deploy` (جدار ناري، fail2ban، SSH بمفاتيح فقط، PostgreSQL وRedis محليّان، خدمة الطابور، cron للمجدول). سيطبع كلمة مرور Redis.
2. أنشئ مستخدم/قاعدة PostgreSQL، وضع `/var/www/rich-cafe/shared/.env` (`chmod 600`، من `.env.example`).
3. انسخ `deploy/nginx.conf.example` إلى `/etc/nginx/conf.d/rich.conf` وعدّل الدومين، ثم `certbot --nginx -d دومينك`.
4. انشر: `REPO_URL=git@github.com:you/rich-cafe.git bash deploy/deploy.sh` — ينسخ إصداراً جديداً، يثبّت، يبني الواجهة، ينفّذ migrations، يبدّل `current`، يفحص `/up` ويتراجع تلقائياً عند الفشل.
5. نسخ احتياطي مشفّر: `deploy/backup.sh` (cron يومي) والاسترجاع `deploy/restore.sh`.

## النشر الآلي عبر GitHub Actions (خيار B)
Secrets في بيئة `production`: `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_SSH_KEY`, `DEPLOY_KNOWN_HOSTS`, `DEPLOY_REPO_URL`، ثم شغّل workflow **Deploy** يدوياً. بوابة CI (اختبارات + فحص الثغرات) تعمل على كل push.

## قبل أول push إلى GitHub
```bash
bash scripts/generate-locks.sh      # ينشئ backend/composer.lock و frontend/package-lock.json عبر Docker (أو: cd backend && composer update ؛ cd ../frontend && npm install)
# بديل بعد أول push: Actions ← Generate lock files ← Run workflow (يُنشئ الملفين ويحفظهما تلقائياً)
(cd backend && php artisan test)      # أو اتركه لـ CI (يشغّل كل الاختبارات على PostgreSQL)
git init && git add . && git commit -m "Rich Café & Restaurant" && git branch -M main
git remote add origin git@github.com:<you>/rich-cafe.git && git push -u origin main
```
لا تدفع `.env` أبداً (مُستثنى في `.gitignore`).

## التحمّل والتوسّع (بصراحة)
لا يوجد نظام يتحمّل «أي عدد» بلا حدّ؛ المصمَّم هنا يتوسّع بالمال لا بإعادة الكتابة:
- **الطلبات المتزامنة:** صفحات الموقع العامة مُخزَّنة مؤقتاً (استعلام واحد كل دقيقتين بدل واحد لكل زائر)، الجلسات والكاش في Redis، البريد في طابور، الطلبات تُقفل صف المنتج فلا يحدث بيع زائد ولا تكرار طلب.
- **ضبط FPM:** `docker/fpm-pool.conf` (`pm.max_children`). لا تعتمد على أرقام تخمينية: قِس بـ `deploy/benchmark.sh` ثم احسب العمّال (انظر `docs/SCALING.md`).
- **أكثر من ذلك:** شغّل عدة نسخ من `app` (`docker compose up -d --scale app=3` مع موازن)، وعلى أكثر من سيرفر انقل الصور والإيصالات إلى Object Storage + CDN (`docs/STORAGE.md`)، وانقل PostgreSQL إلى خدمة مُدارة مع read replica. اجعل `RUN_MIGRATIONS=false` على النسخ الإضافية.
- **الرسائل والمساعد والشكاوى:** محدودة لكل IP (`RICH_RATE_LIMIT` + حدود خاصة)؛ هذا يمنع إغراق الموقع بدل أن «يتحمّله».
- اختبر قبل الإطلاق بأداة مثل `k6` أو `hey` على سيرفرك الفعلي.

## الأمان بعد النشر — قائمة تحقق
- خلف CDN أو Load Balancer: اضبط `CDN_TRUSTED_PROXIES` و`CLIENT_IP_HEADERS` وتحقق أن سجل nginx يعرض IP الزائر (`docs/RATE-LIMITING.md`)، وإلا يشترك كل الزوار في حدّ واحد ويتعطل تقييد الإدارة بالـ IP.
- `APP_DEBUG=false`، `SESSION_SECURE_COOKIE=true`.
- قيّد الإدارة بـ IP عبر `RICH_ADMIN_IPS` إن أمكن.
- غيّر كل كلمات المرور الافتراضية، وفعّل التحديثات التلقائية للسيرفر.
- راقب `docker compose logs` أو `storage/logs` وجدول `failed_jobs`.

## Ingress checks before go-live

Read `ACCOUNT-SECURITY.md` for mandatory staff setup, mail, backups and key rotation. Docker gives Caddy the fixed ingress address `172.29.87.2` on `172.29.87.0/24`. If that subnet overlaps existing infrastructure, change the Compose subnet, Caddy address and both matching literals in `docker/nginx.conf` together. Keep Nginx and PHP-FPM unexposed; only Caddy publishes ports. Laravel's `TRUSTED_PROXIES` must be blank behind this FastCGI path. In other setups, configure only exact trusted proxy IPs/CIDRs and explicitly opt into `TRUST_FORWARDED_FOR` after confirming that the last proxy overwrites the client-supplied forwarding header. Do not use `*` or trust forwarded host/prefix headers. On staging, run `docker compose config`, validate Caddy/Nginx configs in the actual images, confirm actual visitor IP and HTTPS cookie behavior, and make sure raw forwarding headers from clients cannot change them. Keep private receipt storage outside the published web document root.
