# Rich Café & Restaurant — Restaurant & Café (Laravel)

A complete restaurant ordering website with the **Rich Café & Restaurant** brand identity (espresso, cream, and gold accents). It features Arabic and English interfaces, a shopping cart, order management, cash on delivery and bank transfer payments, a local AI assistant, and a role-based admin dashboard.

Customer and administrator login uses a name, phone number, and password.

| Layer | Technology |
|---|---|
| Application | Laravel 12 / PHP 8.3 |
| Database | PostgreSQL 16 (indexes for heavy queries + trigram search) |
| Sessions, Cache & Queues | Redis |
| Frontend | Vite + Custom CSS, Full RTL Support, Responsive Mobile Design |
| Deployment | Docker Compose (automatic HTTPS) **or** Standard Ubuntu Server (Nginx + PHP-FPM + systemd) |

## Repository Structure

```text
backend/            Laravel 12 application (app, routes, config, resources/views, public, storage, composer.json, artisan)
frontend/           Frontend assets (Vite)
database/           Migrations, seeders, and factories
                    (Mirrored copy inside backend/database, synchronized by scripts/sync-mirrors.sh)
tests/              PHPUnit tests
                    (Mirrored copy inside backend/tests)
docker/             Caddyfile, Nginx, PHP-FPM, HAProxy, and entrypoint
Dockerfile          Builds both app and web images
docker-compose.yml  Production stack (+ docker-compose.scale.yml for scaling)
.env.example        Production configuration (.env.local.example for local development)
README.md
.gitignore
docs/               Documentation
deploy/             Deployment and backup scripts
scripts/            Local development and maintenance scripts
.github/            CI workflows
```

A single `.env` file is located in the **repository root** and is shared by Laravel and Docker Compose.

Run `composer` and `php artisan` commands from `backend/`, and `npm` commands from `frontend/`.

## Quick Start with Docker (Recommended)

```bash
git clone <your-repo-url> rich-cafe && cd rich-cafe

cp .env.example .env

echo "APP_KEY=base64:$(openssl rand -base64 32)"
# Paste the generated value into .env in place of APP_KEY.

# Also configure the following values in .env:
# APP_URL, DOMAIN, DB_PASSWORD, REDIS_PASSWORD

docker compose up -d --build

docker compose exec app php artisan rich:create-admin 01000000000 --name="Your Name"

docker compose exec app php artisan db:seed --force
# Optional: Creates sample categories and products.
```

Point your domain's DNS A record to your server's IP address. Caddy will automatically issue an HTTPS certificate.

For complete deployment instructions, including deployment without Docker and GitHub Actions, see:

- `docs/DEPLOYMENT.md`

For multiple-server deployments, store images and receipts using Object Storage + CDN:

- `docs/STORAGE.md`

For actual capacity and performance testing:

- `docs/SCALING.md`

## Local Development (Linux / VS Code, Without Redis or Docker)

```bash
./scripts/local-setup.sh
# Complete setup: .env, PostgreSQL, dependencies, migrations,
# sample data, and administrator account.

./scripts/local-run.sh
# Starts the application at http://127.0.0.1:8000
# Admin dashboard: /admin/login

./scripts/local-test.sh
# Runs PHPUnit, smoke tests, and security checks.
```

For requirements, detailed instructions, and common troubleshooting issues, see:

- `docs/FEDORA-LOCAL.md`

## Menu Categories

The top navigation links are generated dynamically from the menu categories:

- `grills`
- `meals`
- `sandwiches`
- `salads`
- `cold-drinks`
- `hot-drinks`

These categories are created by `db:seed`.

When a category is deleted or hidden, its URL returns a 404 response.

Legacy `/shop/...` and `/product/{id}` URLs from the previous store version are automatically redirected (301) to:

- `/menu/...`
- `/menu/item/{id}`

## Documentation

- `docs/DEPLOYMENT.md` — Deployment, application operation, backups, and scaling.
- `docs/SECURITY-HARDENING.md` — Security hardening and implemented protections.
- `docs/ADMIN.md` — Administrator dashboard and permissions guide.
- `docs/LOCAL-ASSISTANT.md` — Local AI assistant documentation.
- `CHANGELOG.md` — Changes introduced in this review.
- `SECURITY.md` — Security vulnerability reporting policy.

## Security Update

- [Security Change Report (25 Items)](docs/CHANGE-REPORT-AR.md)
- [Authentication, Email, Monitoring, Key Rotation, and Recovery](docs/ACCOUNT-SECURITY.md)
- [Paymob Testing and Reconciliation](docs/PAYMOB.md)

## Final Build Instructions

If rebuilding the release, run:

```bash
# Backend dependencies
cd backend
composer install

# Frontend dependencies and production build
cd ../frontend
npm ci
npm run build
```

Before going live, ensure that all staff members enroll in TOTP-based two-factor authentication and that the initial verification email is configured.

