# ZyrTradeHub testing notes

The Laravel test suite is configured in [backend/phpunit.xml](../backend/phpunit.xml) to use MySQL on `127.0.0.1:3306` with the dedicated `zyrtradehub_test` database. It does not use SQLite substitutions.

Phase 8 checkout tests cover single- and multi-vendor orders, server-side totals, payment and fulfillment validation, minimum quantity and stock failures, unauthorized checkout, transactional rollback, duplicate idempotency keys, and competing customer purchases. Checkout locks product and inventory rows in deterministic ID order; the competing-purchase test confirms inventory reaches zero but never becomes negative.

Phase 9 manual-payment tests use the same dedicated MySQL test database and cover customer/vendor proof access, private proof storage, invalid file rejection, duplicate verification protection, rejected-proof history and resubmission, customer notifications, cash collection, processing gating, and manual refund status handling. Production code validates image content and PDF signatures in addition to Laravel MIME and size rules.

Phase 10 administrator tests use MySQL and cover administrator-only endpoint access, vendor approval/rejection, required rejection reasons, suspension/reactivation, audit action records, account moderation, category and unit archival with referenced products, and suspended-vendor marketplace visibility.

Phase 11 analytics tests use MySQL and cover recognized completed/paid merchandise aggregation, separate delivery charges, cancellation and unpaid exclusion, daily/monthly date filtering, zero-filled periods, vendor isolation, administrator totals, and protected endpoint authorization.

Run the suite from `backend/`:

```powershell
php artisan test
```

Before testing, ensure the MySQL test database exists and the configured test account can create/drop tables. Never point the test database at the development database.
