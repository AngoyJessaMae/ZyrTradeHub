# ZyrTradeHub

ZyrTradeHub is a Laravel 12 multi-vendor B2B marketplace and inventory platform. It supports customer shopping, vendor catalog and inventory management, transactional multi-vendor checkout, manual payment verification, fulfillment tracking, administrator moderation, analytics, and PDF/CSV reporting.

## Verified status

- Laravel 12.74.0 and PHP 8.2
- MySQL-backed application and dedicated MySQL test database
- 20 applied migrations
- 100 registered Laravel routes
- 61 automated tests passing with 416 assertions
- Production Vite build passing
- Bootstrap 5, Chart.js, Lucide Icons, and Dompdf installed

The automated tests are intentionally retained because they provide evidence for the project requirements and security controls.

## Requirements

- PHP 8.2 or later with the PDO MySQL extension
- Composer
- Node.js and npm
- MySQL 8.0 or later
- Git
- Laragon is supported on Windows

## Windows and Laragon setup

### 1. Create the database

Start MySQL in Laragon and create a database named `zyrtradehub` using HeidiSQL, phpMyAdmin, or the MySQL client. Do not overwrite an existing database or password.

If the MySQL client is available on PATH:

```powershell
mysql -u YOUR_MYSQL_USERNAME -p -e "CREATE DATABASE IF NOT EXISTS zyrtradehub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 2. Configure Laravel

```powershell
cd C:\laragon\www\ZyrTradeHub\backend
Copy-Item .env.example .env
```

Edit `backend/.env` and set the credentials for the MySQL instance already running in Laragon:

```dotenv
APP_NAME=ZyrTradeHub
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=zyrtradehub
DB_USERNAME=YOUR_MYSQL_USERNAME
DB_PASSWORD=YOUR_MYSQL_PASSWORD

SESSION_DRIVER=database
APP_TIMEZONE=Asia/Manila
```

The application stores timestamps in the database using the normal Laravel/database convention and displays and reports dates in `Asia/Manila`. Keep database credentials only in `.env`; never commit them.

### 3. Install dependencies and initialize the key

```powershell
cd C:\laragon\www\ZyrTradeHub\backend
composer install
npm install
php artisan key:generate
```

### 4. Run migrations and the clean development seed

```powershell
php artisan migrate --seed
```

The current seed creates the three roles and one administrator only. It does not create vendors, customers, products, or orders.

Development administrator:

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@zyrtradehub.test` | `Admin123!Zyr` |

Change this development password before any shared or production deployment.

### 5. Build assets and start Laravel

```powershell
npm run build
php artisan serve
```

Open <http://127.0.0.1:8000>.

For development with Vite hot reload, use two terminals:

```powershell
# Terminal 1
cd C:\laragon\www\ZyrTradeHub\backend
php artisan serve

# Terminal 2
cd C:\laragon\www\ZyrTradeHub\backend
npm run dev
```

For Laragon Apache, point the virtual host/document root to `backend/public`, not the repository root.

## Project structure

```text
ZyrTradeHub/
├── backend/                 Laravel application root
│   ├── app/                 Models, policies, controllers, services
│   ├── database/            Migrations, factories, seeders
│   ├── public/build/        Vite production assets
│   ├── routes/web.php       Web and JSON endpoints
│   └── tests/               Automated unit and feature tests
├── static/                  Source CSS and JavaScript
├── templates/               External Blade templates
├── docs/                    Project, API, ERD, security, and test documentation
├── database_seed.sql        Optional SQL demonstration/reference data
├── .env.example             Environment template
├── .gitignore               Git exclusions
└── README.md                This guide
```

## Main capabilities

- Customer and vendor session authentication with role-based authorization.
- Approved-vendor marketplace with search, filtering, sorting, reviews, and pagination.
- Persistent customer cart isolated by authenticated account.
- Atomic multi-vendor checkout with idempotency, row locks, inventory deduction, and historical snapshots.
- Vendor product, image, inventory, stock movement, fulfillment, and payment-proof management.
- Customer payment proof submission, vendor verification, COD collection, rejection/resubmission, and manual refund resolution.
- Administrator vendor approval, suspension/reactivation, account moderation, taxonomy management, product moderation, and oversight.
- Database-driven Chart.js analytics and vendor-isolated PDF/CSV reports.
- CSRF protection, bcrypt password hashing, request validation, rate limiting, audit logging, private proof storage, and policy authorization.

## Testing and verification

Run the dedicated MySQL test suite:

```powershell
cd C:\laragon\www\ZyrTradeHub\backend
php artisan test
```

Verified result:

```text
Tests:    61 passed
Assertions: 416
```

The test configuration uses the separate `zyrtradehub_test` database and does not use SQLite as a substitute. Ensure that database exists and that the test credentials in the environment can access it.

Verify the production asset build:

```powershell
npm run build
```

The build currently succeeds. Vite may report a non-failing warning about the size of the compiled JavaScript bundle.

## Documentation

- [Project specification](docs/PROJECT_SPEC.md)
- [System requirements specification](docs/SRS.md)
- [Entity relationship diagram](docs/ERD.md)
- [API specification](docs/API.md)
- [Security architecture](docs/SECURITY.md)
- [Testing report](docs/TESTING.md)
- [Testing guide](docs/TESTING_GUIDE.md)
- [Deployment guide](docs/DEPLOYMENT.md)
- [Design system](docs/DESIGN_SYSTEM.md)
- [Development progress](docs/DEVELOPMENT_PROGRESS.md)

## Production notes

- Configure a real SMTP mailer before enabling production password-reset email.
- Use HTTPS and secure, environment-specific secrets.
- Configure queue workers, backups, log rotation, and monitoring.
- Do not use the development administrator credentials in production.
- Manual payment verification records customer submissions; it does not transfer money through a payment provider.

## License

This project is for educational and demonstration purposes.
