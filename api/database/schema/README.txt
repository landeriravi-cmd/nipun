Database schema for this application is defined by Laravel migrations (app + Modules/*/database/migrations).

Do not hand-edit a giant SQL file in the repo. Instead:

1) Create an empty MySQL database on your host (e.g. u123456_dbname).
2) Copy .env.example to .env and set DB_* credentials.
3) Run: php artisan migrate --force
4) Run module seeders as documented in SETUP.md at the project root.

To export a backup after installation (Hostinger / any MySQL):

  mysqldump -h DB_HOST -u DB_USERNAME -p DB_DATABASE > backup.sql

To import:

  mysql -h DB_HOST -u DB_USERNAME -p DB_DATABASE < backup.sql
