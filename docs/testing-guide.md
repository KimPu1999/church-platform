# Testing guide

```bash
cd apps/web
npx --no-install tsc --noEmit --pretty false
npm run build
npm test -- --run

cd ../api
composer install
php artisan test
```

Use a dedicated test PostgreSQL database for migrations, isolation tests, and restore verification. Never reset a production database.
