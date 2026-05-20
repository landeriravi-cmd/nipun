# Production verification checklist

Run these checks **after** deploying to staging or production (SSH + browser/Postman). Automated file checks:

```bash
cd api
composer run verify-deployment
```

### Automated API smoke (Pest + Passport)

Runs Passport install, then exercises `/api/login` and `/api/profile` (tenant middleware disabled for localhost-style requests).

```bash
cd api
composer run test:api-smoke
```

Requires a working test database (configure `phpunit.xml` or `.env.testing` with `DB_*`). For a quick local run, you can enable SQLite in `phpunit.xml` if your migrations support it.

### Postman

Import `api/deploy/postman/Mighty-School-API-Smoke.postman_collection.json`, set `base_url`, `email`, and `password`, then run **Auth — Login** and **Auth — Profile (Bearer)**.

## 1. Sanctum removed

- `composer.json` must not list `laravel/sanctum` under `require`.
- A nested mention of `sanctum` inside `composer.lock` (e.g. under another package’s dev metadata) is normal and does not install Sanctum for your app.

## 2. Environment

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL` matches your HTTPS site.
- `LOG_LEVEL=error` (or `warning`) in production.

## 3. Passport (API auth)

```bash
php artisan passport:install --force
```

Verify:

1. `POST /api/login` with JSON body `email`, `password` → `200`, JSON with `access_token` (or your app’s field) and `status: true`.
2. `GET /api/profile` with header `Authorization: Bearer {token}` → `200`, user JSON.
3. Same request with invalid/expired token → `401`, JSON body (no HTML).

## 4. Role-based logins (manual)

Use real credentials from your seeded database (`PermissionSeeder` / institutes):

| Role        | Suggested check                                      |
|------------|-------------------------------------------------------|
| Super Admin | Web or API login per your product rules              |
| Admin       | Web dashboard login                                  |
| Teacher     | Web or teacher API routes + `teacher` middleware     |
| Student     | Mobile app or `POST /api/login` for student user     |
| Parent      | Mobile app or parent routes + `parent` middleware    |

Confirm each flow completes without 500 and without HTML error pages on `/api/*`.

## 5. Sample API modules (adjust URLs to your routes)

Use the same Bearer token from login:

- **Attendance** — module route (e.g. academic attendance endpoint) → JSON only.
- **Fees / Finance** — fee listing or payment status endpoint → JSON only.
- **Results / Examination** — marks or result endpoint → JSON only.
- **Profile** — `GET /api/profile` → `status`, `message`, `data`, `errors`.

Expected envelope (from `ResponseTrait` and exception handlers):

```json
{
  "status": true,
  "message": "...",
  "data": {},
  "errors": null
}
```

Validation errors use `"status": false` and `errors` as field bags.

## 6. Caches (after each deploy)

```bash
composer run production-optimize
```

## 7. Logs

- `storage/logs/laravel.log` receives reported exceptions when `APP_DEBUG=false`.
- Permissions: web user must write `storage/` and `bootstrap/cache/`.

## 8. Hostinger layout

Follow `deploy/hostinger/HOSTINGER-DEPLOY.md` for `public_html` + `backend` split.
