# ZyrTradeHub

ZyrTradeHub is a Laravel application for trade operations. Phase 1 establishes the application foundation only; business modules are intentionally not included yet.

## Local setup on Windows + Laragon

Open PowerShell in `C:\laragon\www\ZyrTradeHub`:

```powershell
cd C:\laragon\www\ZyrTradeHub\backend
composer install
Copy-Item .env.example .env -Force
php artisan key:generate
```

Start MySQL from the Laragon control panel, then create the database using the Laragon MySQL client:

```powershell
& 'C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe' -u root -p -e "CREATE DATABASE IF NOT EXISTS zyrtradehub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Set `DB_USERNAME`, `DB_PASSWORD`, and other database values in `backend/.env`. Do not commit `backend/.env` or overwrite existing credentials. Then run:

```powershell
php artisan migrate
npm install
npm run build
php artisan serve
```

To load the fictional development demonstration data without deleting existing rows:

```powershell
php artisan db:seed --force
```

The development-only seeded credentials are `admin@zyrtradehub.test` / `Admin123!Zyr`, vendor accounts using `Vendor123!Zyr`, and customer accounts using `Customer123!Zyr`. Never use these credentials outside local development.

Run the Phase 2 database tests against the dedicated `zyrtradehub_test` database:

```powershell
& 'C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe' -u root -p -e "CREATE DATABASE IF NOT EXISTS zyrtradehub_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan test tests/Feature/PhaseTwoDatabaseTest.php
```

Visit `http://127.0.0.1:8000` or use Laragon's virtual host URL if configured. For development with Vite hot reload, run `npm run dev` in a second PowerShell window from `backend/`.

## Time convention

The application display and reporting timezone is `Asia/Manila`. Persist database timestamps in UTC, and convert them to `Asia/Manila` only when displaying or generating reports.

## Phase 1 verification

Run from `backend/`:

```powershell
php artisan about
php artisan migrate:status
npm run build
```

