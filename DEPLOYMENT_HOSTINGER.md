# Hostinger Production Deployment Guide — WorkBridge Platform

This guide details deploying the WorkBridge Laravel 12 + MySQL platform on Hostinger (Business Web Hosting, Cloud Hosting, or VPS).

---

## 1. Hostinger Server Requirements & Limitations

- **PHP Version:** Select **PHP 8.2** or **PHP 8.3** in hPanel -> *Advanced -> PHP Configuration*.
- **Required PHP Extensions:** `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- **Shared Hosting Limitations:**
  - **Queue Workers (`Supervisor`):** Hostinger shared plans do not permit long-running `php artisan queue:work` daemons. Set `QUEUE_CONNECTION=sync` in `.env` (default in `.env.example`), OR set `QUEUE_CONNECTION=database` and schedule a cron job running `php artisan queue:work --stop-when-empty --tries=3` every minute.
  - **Node.js on Server:** Shared hosting often lacks Node/npm. Pre-build frontend assets locally (`npm run build`) and upload `public/build/` with your deployment.
  - **Execution & Memory Limits:** Set `memory_limit = 256M` and `upload_max_filesize = 16M` in PHP Options.

---

## 2. Recommended Directory Structure & Document Root

Never expose `.env`, `storage/`, `vendor/`, or `app/` inside the web root.

### Option A (Recommended — Hostinger Cloud / VPS / Custom Document Root)
1. Upload the project to `/home/u123456789/domains/your-domain.com/workbridge/` (outside `public_html`).
2. Point your domain's **Document Root** to `/home/u123456789/domains/your-domain.com/workbridge/public`.
3. `public/.htaccess` handles HTTPS redirect, Authorization headers, and security headers automatically.

### Option B (Fallback — Shared Hosting with Fixed `public_html`)
If your Hostinger plan forces `public_html` as the document root:
1. Place the entire Laravel project in `/home/u123456789/workbridge/` (one level above `public_html`).
2. Copy the contents of `workbridge/public/` into `public_html/`.
3. Update `public_html/index.php` paths (`__DIR__.'/../workbridge/vendor/autoload.php'` and `bootstrap/app.php`).
4. As an extra safeguard, the root `.htaccess` included in the repository blocks direct HTTP access to `.env`, `storage/`, `vendor/`, `app/`, `config/`, and `database/`.

---

## 3. MySQL Database Setup (hPanel)

1. Go to hPanel -> **Databases -> Management**.
2. Create a MySQL database (e.g., `u123456789_workbridge`) and user (`u123456789_wbuser`) with full privileges.
3. Configure `.env`:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain.com

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=u123456789_workbridge
   DB_USERNAME=u123456789_wbuser
   DB_PASSWORD=your_strong_mysql_password
   ```

---

## 4. Installation & Migration Commands (SSH)

Connect via SSH and run inside the project root:

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate --force

# Run database migrations and essential seeders (roles, permissions, categories, skills, settings)
php artisan migrate --force
php artisan db:seed --force

# Create your initial Super Admin account interactively (never hardcode credentials)
php artisan workbridge:create-admin

# Link public media storage (avatars, worker photos, employer logos)
php artisan storage:link

# Set secure directory permissions
chmod -R 775 storage bootstrap/cache
```

> **Note:** Private CVs, employer registration docs, and worker ID proofs are stored in `storage/app/private` (`local` disk) and are never exposed via `public/storage`.

---

## 5. SSL, SMTP & Payment Configuration

- **SSL/HTTPS:** Enable **Force HTTPS** in hPanel -> *Security -> SSL* (Let's Encrypt). Set `SESSION_SECURE_COOKIE=true` and `APP_URL=https://...` in `.env`.
- **SMTP:** Configure Hostinger Email (`smtp.hostinger.com`, port `465`, `MAIL_SCHEME=smtps`, `MAIL_USERNAME`, `MAIL_PASSWORD`).
- **Payments:**
  - Leave `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, and `RAZORPAY_WEBHOOK_SECRET` blank to use **Manual/Offline Verification Mode**.
  - When enabling Razorpay, populate all three environment variables and point Razorpay webhooks to `https://your-domain.com/api/v1/payments/webhooks/razorpay`.

---

## 6. Cron Jobs (Scheduler & Queue Fallback)

In hPanel -> **Advanced -> Cron Jobs**, add:

```bash
* * * * * /usr/bin/php /home/u123456789/domains/your-domain.com/workbridge/artisan schedule:run >> /dev/null 2>&1
```

If using `QUEUE_CONNECTION=database`:
```bash
* * * * * /usr/bin/php /home/u123456789/domains/your-domain.com/workbridge/artisan queue:work --stop-when-empty --tries=3 >> /dev/null 2>&1
```

---

## 7. Production Optimization & Logging

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

Logs rotate daily at `storage/logs/laravel-YYYY-MM-DD.log` (`LOG_CHANNEL=daily`, `LOG_LEVEL=warning`).

---

## 8. Backup & Restore Procedure

- **Database Backup:** Use hPanel automated backups or SSH cron:
  ```bash
  mysqldump -u u123456789_wbuser -p u123456789_workbridge | gzip > ~/backups/workbridge_$(date +%F).sql.gz
  ```
- **Private Storage Backup:** Archive `storage/app/private` and `storage/app/public`.
- **Restore:**
  ```bash
  gunzip < workbridge_YYYY-MM-DD.sql.gz | mysql -u u123456789_wbuser -p u123456789_workbridge
  ```

---

## 9. Go-Live Verification Checklist

- [ ] `APP_DEBUG=false` and `APP_ENV=production` in `.env`
- [ ] `.env` inaccessible over HTTPS (`403 Forbidden`)
- [ ] MySQL migrations and `db:seed` executed
- [ ] Super Admin created via `php artisan workbridge:create-admin`
- [ ] `php artisan storage:link` verified
- [ ] SSL active (`https://` redirect working)
- [ ] Test email sent via SMTP
- [ ] Test job post, application, booking creation, worker assignment, and manual payment receipt end-to-end
