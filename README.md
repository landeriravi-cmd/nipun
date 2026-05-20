# Nipun India ERP

## Project Structure

This project follows a strict, secure architecture to ensure sensitive files and business logic are never exposed to the web root.

```
project-root/
├── public/              ← DOCUMENT ROOT. Point your web server (Apache/Nginx) here.
│   ├── index.php        ← Entry point
│   └── assets/          ← CSS, JS, images
├── app/                 ← Core logic (Hidden from web)
│   ├── Controllers/     ← Page & auth controllers
│   ├── Helpers/         ← Reusable functions
│   └── Views/           ← HTML templates (PHP)
├── config/              ← Configuration files (DB, SaaS, Mail)
├── scripts/             ← CLI tools, migrations, cron jobs
├── storage/             ← Backups, logs, caches (ignored by git)
├── .env                 ← Environment variables (DO NOT COMMIT)
└── schema.sql           ← Initial database schema
```

## Setup Instructions
1. Run `composer install` (if using vendor packages).
2. Copy `.env.example` to `.env` and fill in your database credentials.
3. Import `schema.sql` into your database.
4. Set your web server's Document Root to the `public/` directory. NEVER serve from the project root!
