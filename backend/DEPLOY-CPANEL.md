# Deploy Pet Walker Club on cPanel (PHP hosting)

Takes about 15 minutes. You don't need SSH.

## 1. PHP version and extensions
- cPanel → **MultiPHP Manager** → set your domain to **PHP 8.3** (or 8.4).
- cPanel → **Select PHP Version → Extensions**: tick `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `gd`, `zip`, `bcmath`, `intl`, `sodium`, `tokenizer`, `xml`, `ctype`.

## 2. Database
cPanel → **MySQL Databases**:
1. Create a database, e.g. `cpuser_petwalker`.
2. Create a user with a strong password.
3. Add the user to the database with **ALL PRIVILEGES**.

## 3. Upload the files
1. cPanel → **File Manager** → open your home folder (one level **above** `public_html`).
2. Upload `petwalkerclub-website.zip` and **Extract** it. You get a folder `petwalkerclub/`.
3. Point your domain at its `public` folder:
   - **Option A (best):** cPanel → **Domains** → your domain → **Manage** → change the Document Root to `petwalkerclub/public`.
   - **Option B (if you can't change it):** move everything inside `petwalkerclub/public/` into `public_html/`, then edit `public_html/index.php` and change the two lines with `__DIR__.'/../` to `__DIR__.'/../petwalkerclub/`.

## 4. Edit `.env`
In File Manager open `petwalkerclub/.env` (turn on "Show hidden files") and set:
```
APP_URL=https://yourdomain.com
DB_DATABASE=cpuser_petwalker
DB_USERNAME=cpuser_petwalkeruser
DB_PASSWORD=your-db-password
```
Leave `APP_KEY` as it is. Keep `APP_DEBUG=false`.

## 5. Run the installer
Open **https://yourdomain.com/install**. It creates the tables and your first admin account. It locks itself after that.

## 6. Cron job (required)
cPanel → **Cron Jobs** → "Once per minute" → command:
```
/usr/local/bin/php /home/CPANEL_USER/petwalkerclub/artisan schedule:run >> /dev/null 2>&1
```
This auto-cancels and refunds bookings that no walker accepts. Replace `CPANEL_USER` with your cPanel username. If `/usr/local/bin/php` doesn't work, try `php` or ask your host for the PHP CLI path.

## 7. SSL
cPanel → **SSL/TLS Status** → run AutoSSL so the site is on `https://`. Cashfree needs this.

## 8. Add your keys (Admin → Settings & keys)
| Tab | What to paste |
|---|---|
| General | Site name, support phone and email |
| Pricing & rules | Default price per hour, commission %, tax %, cancellation rules |
| Cashfree | Mode, App ID, Secret key. Also add the webhook URL shown there in the Cashfree dashboard |
| MSG91 | Auth key, OTP template ID. Then set **Test mode = Off** |
| Google Maps | API key with Maps JavaScript API + Places API enabled |
| Firebase | Service account JSON, web config JSON, VAPID key |

Then add your **Areas**, check the **Pet types**, and (optional) set **Price surge** rules.

## Going live checklist
- [ ] OTP test mode **Off** (otherwise code 123456 works for everyone)
- [ ] Cashfree mode **Production** with live keys
- [ ] Cron job running (Admin dashboard works and old searching bookings get cancelled)
- [ ] `APP_DEBUG=false`

## Updating later (site already live)
1. Take a backup in cPanel (File Manager → compress `petwalkerclub/`, and phpMyAdmin → Export).
2. Upload **`petwalkerclub-update.zip`** (not the full zip) to your home folder and **Extract** it, overwriting files. It has no `.env` and no `storage/`, so your settings, keys and uploads stay safe.
3. If you used Option B (files in `public_html`), also copy the new `petwalkerclub/public/build/` folder into `public_html/build/`.
4. Log in to **Admin**. If a red **"database update pending"** bar shows, press **Run updates now**.

## Troubleshooting
- **500 error:** check `petwalkerclub/storage/logs/laravel.log`. Usually a wrong DB password or a missing PHP extension.
- **Images not showing:** the app serves uploads through `/storage/...` automatically, even if your host blocks symlinks.
- **"Page expired" on forms:** make sure `APP_URL` matches your real domain with `https://`.
