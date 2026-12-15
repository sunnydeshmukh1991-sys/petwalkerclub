# Pet Walker Club 🐾 (backend + website + admin)

Laravel 13 · PHP 8.3+ · MySQL. Runs on normal cPanel shared hosting.

Three logins:
- **Pet owners** `/login` (mobile OTP)
- **Walkers** `/walker/login` (mobile OTP, then KYC, then admin approval)
- **Admin** `/admin/login` (email + password)

All keys (Cashfree, MSG91, Google Maps, Firebase) are entered in **Admin → Settings & keys** and stored encrypted. Nothing is hardcoded.

The Android app talks to the JSON API at `/api/v1/*` (Sanctum bearer tokens).

## Local development
```bash
composer install && npm install
cp .env.example .env && php artisan key:generate   # set DB_CONNECTION=sqlite for quick local use
php artisan migrate --seed --seeder=DemoSeeder      # admin@example.com / password, owner 9000000001, walkers 9000000002/3
npm run build && php artisan serve
php artisan test
```
OTP test mode is on by default (code `123456`). Turn it off in Admin → Settings → MSG91 before launch.

## Cron (required)
`* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`
Auto-cancels and refunds bookings no walker accepts.

See `DEPLOY-CPANEL.md` for the full hosting guide.
