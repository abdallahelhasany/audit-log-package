# Audit Log: package and demo

Two parts in one repository.

- `package/` is **abdallah/audit-log**, an installable Composer package that records who changed what and when, with old and new values per field and a hash chain that makes tampering detectable. Full documentation: [package/README.md](package/README.md).
- `demo/` is a small Laravel 12 app that installs the package from the local path (`../package`) and shows it: a products CRUD screen, a record history page with old and new values side by side, an activity feed and an integrity page.

## Run the demo

```bash
cd demo
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan serve --port=8005
```

Open http://localhost:8005. Pick who you act as in the header, edit a product, then open its History.

Show the tamper evidence from the terminal:

```bash
php artisan audit:verify        # OK
php artisan demo:tamper         # changes one audit row with raw SQL (demo only)
php artisan audit:verify        # BROKEN at entry #N, exit code 1
php artisan migrate:fresh --seed   # start clean again
```

## Run the tests

```bash
cd package && composer install && vendor/bin/phpunit
cd ../demo && php artisan test
```

Built by Abdallah Elhasany | عبدالله الحسني.
