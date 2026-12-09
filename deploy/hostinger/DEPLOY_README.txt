=======================================================================
JEAH WORSHIP BACKEND — HOSTINGER GUIDE FOR https://worship.jeahtech.in
=======================================================================

Your Hostinger dashboard already shows PHP 8.3 (ready!) and SSH/phpMyAdmin.

-----------------------------------------------------------------------
STEP 1: Create the Subdomain in Hostinger hPanel
-----------------------------------------------------------------------
1. Go to hPanel -> Domains -> Subdomains.
2. Enter subdomain: worship  (for jeahtech.in -> worship.jeahtech.in).
3. Leave custom folder unchecked (Hostinger creates: /domains/jeahtech.in/public_html/worship/).
4. Go to Security -> SSL and ensure SSL is active for worship.jeahtech.in.

-----------------------------------------------------------------------
STEP 2: Create MySQL Database
-----------------------------------------------------------------------
1. Go to Databases -> Management.
2. Create a new database & user (e.g. uXXXXXXXXX_worship) and note:
   - DB_DATABASE
   - DB_USERNAME
   - DB_PASSWORD

-----------------------------------------------------------------------
STEP 3: Upload & Extract Files (File Manager)
-----------------------------------------------------------------------
1. Open File Manager -> go to /domains/jeahtech.in/
2. Create a new folder beside public_html named: worship_laravel
   Full path: /domains/jeahtech.in/worship_laravel/
3. Upload laravel_app.zip into /domains/jeahtech.in/worship_laravel/ and Extract it.
   (Verify artisan, app/, vendor/, storage/ sit directly inside worship_laravel/.)
4. Open /domains/jeahtech.in/public_html/worship/ (delete default.php if present).
5. Upload public_html.zip into /domains/jeahtech.in/public_html/worship/ and Extract it.
   (Verify index.php, .htaccess, build/, images/ sit directly inside public_html/worship/.)

-----------------------------------------------------------------------
STEP 4: Configure .env
-----------------------------------------------------------------------
1. Upload .env.production into /domains/jeahtech.in/worship_laravel/ and rename it to: .env
2. Edit .env and fill in ONLY:
   - DB_DATABASE=your_hostinger_db_name
   - DB_USERNAME=your_hostinger_db_user
   - DB_PASSWORD=your_hostinger_db_password
   - UPI_VPA=yourchurch@sbi          (your real UPI ID)
   (APP_URL=https://worship.jeahtech.in, APP_KEY, and JWT_SECRET are already pre-filled!)

-----------------------------------------------------------------------
STEP 5: Import Database via phpMyAdmin
-----------------------------------------------------------------------
1. Click "phpMyAdmin" on your Hostinger dashboard for your new database.
2. Click Import -> choose database_backup.sql -> click Go.

-----------------------------------------------------------------------
STEP 6: Link Storage & Permissions
-----------------------------------------------------------------------
Option A (Via Hostinger SSH — fastest):
  cd ~/domains/jeahtech.in/worship_laravel
  chmod -R 775 storage bootstrap/cache
  ln -s ~/domains/jeahtech.in/worship_laravel/storage/app/public ~/domains/jeahtech.in/public_html/worship/storage
  php artisan config:cache
  php artisan route:cache
  php artisan view:cache

Option B (Without SSH):
  1. Set 775 permissions on worship_laravel/storage and worship_laravel/bootstrap/cache.
  2. Visit once: https://worship.jeahtech.in/link_storage.php?token=CREATE_STORAGE_LINK_NOW
  3. DELETE public_html/worship/link_storage.php immediately after seeing "Success!".

-----------------------------------------------------------------------
STEP 7: Verify Live & Connect Mobile/Web Apps
-----------------------------------------------------------------------
1. Admin Panel:  https://worship.jeahtech.in/admin
2. API Test:     https://worship.jeahtech.in/api/payments/config
3. Mobile App:   Change API_URL to https://worship.jeahtech.in/api
4. Web App:      Change NEXT_PUBLIC_API_BASE_URL to https://worship.jeahtech.in/api
=======================================================================
