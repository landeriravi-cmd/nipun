# Run the Laravel app locally (Windows)

## Requirement: PHP **8.2+**

This project (`composer.json`: `"php": "^8.2"`) does **not** run on **PHP 8.0** (e.g. default XAMPP PHP). You will see errors such as:

`Constant expression contains invalid operations in vendor/livewire/...`

### Install PHP 8.3 (recommended)

**Option A — Winget**

```powershell
winget install PHP.PHP.8.3 --accept-package-agreements
```

Then add PHP to your PATH (winget usually installs under `C:\Program Files\PHP\` or similar). Open a **new** terminal and check:

```powershell
php -v
```

**Option B — Manual**

Download **VS16 x64 Non Thread Safe** (or Thread Safe) **8.2+** from  
https://windows.php.net/download/

Unpack to e.g. `C:\php`, copy `php.ini-development` → `php.ini`, enable extensions:

- `extension=openssl`
- `extension=pdo_mysql` or `extension=pdo_sqlite`
- `extension=mbstring`
- `extension=fileinfo`

Add `C:\php` to your system **PATH**.

---

## Database

Your `.env` uses SQLite:

```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

Ensure the file exists:

```powershell
New-Item -ItemType File -Force database\database.sqlite
```

For **MySQL** instead, set `DB_*` and create an empty database, then migrate.

### Web installer form → `.env` (same as automated defaults)

| Field | Typical local value | Env variable |
|--------|---------------------|--------------|
| Software Name | Your site title (e.g. Nipun) | `APP_NAME` |
| Host | `127.0.0.1` | `DB_HOST` |
| Username | `root` | `DB_USERNAME` |
| Password | *(empty on XAMPP default)* | `DB_PASSWORD` |
| Database Name | `mighty_school` *(create this DB first)* | `DB_DATABASE` |
| Database Port | `3306` | `DB_PORT` |

Create the database once, e.g. in phpMyAdmin or: `CREATE DATABASE mighty_school CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`

---

## First-time setup

In PowerShell, from the `api` folder:

```powershell
cd c:\Users\A\Desktop\sms\api
php -v   # must show 8.2.x or 8.3.x

composer install
php artisan key:generate
```

### Automated database + seeds (recommended — no web installer)

This sets SQLite in `.env`, creates `database/database.sqlite` if needed, runs migrations and module seeders, creates Passport keys and a personal access client, runs `storage:link`, and writes `storage/mightySchool` so the app is treated as installed:

```powershell
php artisan mighty:setup --sqlite-env
```

- **`--sqlite-env`** — writes `DB_CONNECTION=sqlite` and `DB_DATABASE=database/database.sqlite`, then runs the rest in a **new PHP process** so the updated `.env` is picked up.
- **`--fresh`** — runs `migrate:fresh` (wipes existing data). Omit for incremental migrations on an existing DB.

For **MySQL**, create database `mighty_school`, then either run **`php artisan mighty:setup --mysql-env`** (writes the table defaults into `.env` and runs setup) or set `DB_*` manually and run **`php artisan mighty:setup`** (without `--sqlite-env`).

### Manual steps (if you prefer)

```powershell
php artisan migrate
php artisan passport:keys --force
php artisan passport:client --personal --name="Personal Access Client" --no-interaction
php artisan storage:link
# Then create storage/mightySchool (or use mighty:setup which does this)
```

If `composer` is not found, install Composer from https://getcomposer.org/download/

---

## Install wizard — purchase key / “unexpected error”

Validation calls a **remote** API (`CODENICHE_DOMAIN_CHECK`). On localhost it often fails (firewall, SSL, or API unreachable).

For **local development only**, `.env` can include:

```env
INSTALL_SKIP_REMOTE_LICENSE=true
```

Then **Check Purchase Key** succeeds without calling the internet. On **production**, set this to **`false`** and ensure the license server is reachable.

---

## Start the dev server

```powershell
php artisan serve
```

Open: **http://127.0.0.1:8000**

API base URL: **http://127.0.0.1:8000/api**

---

## `ERR_CONNECTION_RESET` on `/install/...`

In Chrome, this often shows as **Error Code: -101** (`ERR_CONNECTION_RESET`).

Common causes:

1. **`SESSION_ENCRYPT=true`** while **`APP_KEY` or session cookies are out of sync** — decryption fails and the request can abort. **Fix:** set `SESSION_ENCRYPT=false` in `.env` until installation finishes, then `php artisan config:clear`, restart `php artisan serve`, and clear site cookies for `127.0.0.1` (or use a private window).
2. **`key:generate` on every visit** (old bug) — **fixed:** `key:generate` only runs if `APP_KEY` is empty.
3. **Install views calling the DB before it exists** — **fixed:** `_lang()` skips `get_option()` (DB) on `/install/*` routes.

**What you should do:**

1. Ensure `.env` has `SESSION_ENCRYPT=false` during install (see above).
2. Restart the dev server: stop it (Ctrl+C), then `php artisan serve` again.
3. `php artisan config:clear`
4. In the browser, **clear cookies** for `127.0.0.1` (or use a private window).
5. Open **http://127.0.0.1:8000/install/start** and go through the wizard again.

The purchase step now **POST**s to `step-5` (no long URL with keys in the query string).

---

## “Connection failed” / API always errors

### 1. Tenant / SaaS middleware (fixed in code)

Requests from **`localhost`**, **`127.0.0.1`**, **`10.0.2.2`** (Android emulator), and **`[::1]`** skip tenant lookup so you do not get `404 Institute (Center) not found` during local development.

### 2. Database

**SQLite:** ensure the file exists and `pdo_sqlite` is enabled in `php.ini`:

```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

Create the file if needed: `New-Item -ItemType File -Force database\database.sqlite`

**MySQL (XAMPP):** start **MySQL** in XAMPP Control Panel, then set e.g.:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_db_name
DB_USERNAME=root
DB_PASSWORD=
```

Run `php artisan migrate`.

### 3. Flutter / physical device

Use your PC’s LAN IP instead of `localhost`, e.g. `http://192.168.1.x:8000`, and run `php artisan serve --host=0.0.0.0`. Add that host to the tenant skip list if you still see institute errors, or seed an `institutes` row with `domain` matching your test subdomain.

### 4. Clear config cache

After changing `.env`:

```powershell
php artisan config:clear
```

---

## Helper script

```powershell
.\scripts\run-local.ps1
```

This checks PHP version and runs `php artisan serve` using the `php` on your PATH.
