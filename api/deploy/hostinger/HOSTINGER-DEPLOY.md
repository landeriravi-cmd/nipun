# Hostinger — production deployment (split `public_html` + `backend`)

This package mirrors how the app should live on shared hosting: **web root is public only**; **Laravel stays outside** `public_html`.

You can deploy the API on a **dedicated subdomain** (e.g. `api.nipunindia.com`) so the **marketing site on the apex domain** (`nipunindia.com`) does not need any LMS files. The folder layout below is the same; only the **domain folder name** changes to match your API host in hPanel.

## Folder layout on the server

After upload, the **API subdomain’s** domain folder should look like this (Linux paths, case-sensitive). Example API host: **`api.nipunindia.com`**:

```text
domains/api.nipunindia.com/
  backend/                    ← Full Laravel project (this repo’s `api/` contents)
    app/
    bootstrap/
    config/
    database/
    Modules/
    resources/
    routes/
    storage/
    vendor/
    artisan
    composer.json
    composer.lock
    deploy/
    …
    .htaccess                   ← Copy from deploy/hostinger/backend/.htaccess (deny web access)
  public_html/                ← Document root in hPanel (ONLY public files)
    index.php                 ← Copy from deploy/hostinger/public/index.php
    .htaccess                 ← Copy from deploy/hostinger/public/.htaccess
    favicon.ico               ← From Laravel public/
    assets/                   ← Copy from Laravel public/ (build output, uploads symlink target)
    …
```

(Apex domain example: `domains/nipunindia.com/` — same structure if the API lived there; for **subdomain-only** API, use the folder Hostinger creates for `api.nipunindia.com`.)

**Important:** Upload the **entire** Laravel tree into `backend/`, including the inner `public/` folder (it can stay for `php artisan` / asset publish; the live site uses `public_html`).

`index.php` resolves the application with:

```php
$backend = getenv('LARAVEL_BASE') ?: dirname(__DIR__).'/backend';
```

So `public_html` and `backend` must be **sibling** directories. If your host uses a different layout, set the **`LARAVEL_BASE`** environment variable in hPanel to the absolute path of the `backend` folder (the one that contains `artisan`).

---

## Step-by-step (Hostinger)

### 1. Prepare locally

```bash
cd api
composer install --no-dev --optimize-autoloader
composer run verify-deployment
cp .env.production.example .env
# Edit .env: APP_KEY, APP_URL, DB_*, MAIL_*, APP_DEBUG=false
# APP_URL must match the public URL of this API, e.g. https://api.nipunindia.com
php artisan key:generate
```

### 2. Upload `backend`

- Zip the whole `api/` directory (or git pull on the server).
- Unzip / clone into `domains/api.nipunindia.com/backend/` (use your real API subdomain folder from hPanel).
- Copy `deploy/hostinger/backend/.htaccess` to `backend/.htaccess` (blocks HTTP if the server ever points at this folder).

### 3. Upload `public_html`

- Copy **contents** of your Laravel `public/` (favicon, built assets, etc.) into `public_html/`.
- Overwrite `public_html/index.php` with `deploy/hostinger/public/index.php`.
- Overwrite `public_html/.htaccess` with `deploy/hostinger/public/.htaccess`.

### 4. Permissions (SSH or File Manager)

```bash
chmod -R 775 backend/storage backend/bootstrap/cache
```

Ensure PHP can write `storage/logs` and `storage/framework`.

### 5. Install & optimize (SSH)

```bash
cd ~/domains/api.nipunindia.com/backend
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan passport:install --force
php artisan storage:link
composer run production-optimize
composer run verify-deployment
```

### 6. hPanel

- **PHP 8.2+**
- **Subdomain** `api.nipunindia.com` (or your API host) → **Document root** = that subdomain’s `public_html` (not `backend`).
- **SSL** enabled.
- **Cron** (optional): `* * * * * cd /path/to/backend && php artisan schedule:run`

### 7. CORS (Flutter on another subdomain)

If the dashboard is on e.g. `https://school.nipunindia.com`, allow that origin in Laravel **CORS** config so the browser can call `https://api.nipunindia.com/api/...`.

### 8. Smoke tests

- `GET https://api.nipunindia.com/up` → health check.
- `POST https://api.nipunindia.com/api/login` with valid credentials → JSON with `status: true` and token.
- `GET https://api.nipunindia.com/api/profile` with `Authorization: Bearer {token}` → JSON user data.

**Postman:** import `deploy/postman/Mighty-School-API-Smoke.postman_collection.json`, set collection variables `base_url`, `email`, `password`.

**Pest (CI / local):** `composer run test:api-smoke` (requires test DB; see `VERIFY-PRODUCTION.md`).

---

## Database

Schema is **not** shipped as one giant `.sql` file. Create an empty MySQL database in hPanel, set `DB_*` in `.env`, then run `php artisan migrate --force` and your module seeders as documented in `SETUP.md` at the repository root.

Backups: `mysqldump` (see `database/schema/README.txt`).

---

## Authentication verification (manual)

| Flow | How to verify |
|------|----------------|
| Super Admin / Admin / Teacher | Web login + session, or API if exposed for that role |
| Student / Parent | `POST /api/login` + mobile app against same `APP_URL` |

All API tokens: **Laravel Passport** (`auth:api`). **Sanctum** is not installed.

---

## Troubleshooting

| Issue | Action |
|-------|--------|
| 500 / blank page | Check `backend/storage/logs/laravel.log`, `APP_DEBUG=true` briefly on staging only |
| Wrong app path | Set `LARAVEL_BASE` to absolute backend path |
| 403 on assets | Fix file permissions; ensure document root is `public_html` |
| Passport errors | Run `php artisan passport:keys` and `passport:install` |

---

## Performance

On every deploy after code/config changes:

```bash
cd backend
composer run production-optimize
```
