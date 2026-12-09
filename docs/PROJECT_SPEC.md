# ZyrTradeHub — Project Specification

**Project:** ZyrTradeHub — Multi-Vendor B2B E-Commerce & Inventory SaaS Platform  
**Implementation Date:** 2026-12-06  
**Technology Stack:** Laravel 12.74.0, PHP 8.2, MySQL 8.0, Bootstrap 5.3.3, Chart.js 4.4.7, Vite 6.0.11, Dompdf

---

## 1. Project Overview

ZyrTradeHub is a multi-role B2B e-commerce platform designed for small-to-medium enterprise trade. The platform connects approved vendors with registered customers through a curated marketplace, with built-in inventory management, transactional checkout, manual payment verification, order fulfillment tracking, and administrative oversight.

### Core Roles

| Role | Description |
|------|-------------|
| **Administrator** | Full marketplace management, vendor approval/rejection, moderation, analytics, audit logs, taxonomy management |
| **Vendor** | Product/inventory management, order fulfillment, payment verification, storefront configuration, sales reporting |
| **Customer** | Marketplace browsing, cart management, multi-vendor checkout, order tracking, payment submission, reviews |

---

## 2. Implemented Scope (Phases 1–15)

### Phase 1 — Project Initialization
- Laravel 12 application skeleton configured
- Asia/Manila timezone set as default
- Database connection verified (MySQL)
- Vite build pipeline configured
- Environment configuration templates created

### Phase 2 — Database Architecture
- 24 database migrations across 11 batches
- 28+ Eloquent models with proper relationships
- Composite indexes for performance on reporting queries
- Decimal precision for all monetary values (DECIMAL 14,2)
- Historical snapshots for order/payment records
- Soft deletes for history preservation

### Phase 3 — Authentication & RBAC
- Login/logout with session regeneration
- Customer and vendor registration flows
- Role-based middleware enforcement
- Vendor approval status gatekeeping
- Policy-based authorization for all resources
- Session security and inactive account blocking

### Phase 4 — UI/UX Foundation
- Bootstrap 5 design system with teal/navy palette
- Reusable Blade component library
- Responsive layouts for 375px–1440px viewports
- Fetch API utility with error handling
- Semantic HTML and accessibility attributes

### Phase 5 — Vendor Product & Inventory
- Product CRUD with category/unit classification
- Initial inventory creation transactionally
- Stock movement audit trail for all changes
- Low-stock threshold notifications
- Product image upload with validation
- Vendor ownership enforcement

### Phase 6 — Customer Marketplace
- Public catalog with combined filtering (category, price, rating, stock)
- Server-side sorting and pagination
- Vendor storefront pages
- Product detail with verified reviews
- Only approved vendors and published products visible

### Phase 7 — Persistent Cart
- User-scoped database-backed cart
- Multi-vendor grouping
- MOQ and stock validation on add/update
- Atomic bulk updates
- Live cart counter
- Stale product cleanup

### Phase 8 — Transactional Checkout
- Idempotent checkout with row locking
- One parent order + one vendor order per vendor
- Historical price/product snapshots
- Delivery fees per vendor
- Atomic rollback on failure
- Competing purchase prevention

### Phase 9 — Manual Payments
- Payment proof upload and verification workflow
- Rejection/resubmission cycle
- Cash-on-delivery collection
- Manual refund resolution
- Private file storage for proofs

### Phase 10 — Administrator Management
- Vendor approval/rejection/suspension workflow
- Category and unit taxonomy management
- Product moderation
- Customer account status management
- Order and payment oversight
- Audit logging for all sensitive actions

### Phase 11 — Dashboards & Analytics
- Database-driven metrics (no client-side aggregation)
- Chart.js revenue and order status visualizations
- Zero-filled reporting buckets for periods with no sales
- Vendor-isolated reporting
- Administrator marketplace totals

### Phase 12 — PDF/CSV Reporting
- Report preview with filters
- CSV export with formula injection neutralization
- PDF generation via Dompdf
- Per-vendor and administrator report scoping

### Phase 13 — Security & Audit
- Rate limiting on all sensitive endpoints
- Audit logging with secret redaction
- CSRF enforcement on all state-changing routes
- XSS-safe rendering
- SQL injection prevention through parameter binding
- Upload content validation

### Phase 14 — UI/UX Polish
- Micro-interaction CSS (button transitions, card hover, table row hover)
- Production Vite build
- Responsive refinement
- Form focus effects
- Product thumbnail scaling

### Phase 15 — Comprehensive Testing
- 61 automated tests with 421 assertions
- 100% pass rate
- Route inspection (125 routes verified)
- No critical defects discovered
- Manual acceptance test cases documented

---

## 3. Extra-Credit Features Implemented

1. **Concurrency Protection** — Row locking on products/inventories, idempotency keys, deadlock prevention through deterministic lock ordering
2. **Audit Logging** — Comprehensive audit trail for all sensitive actions with actor, old/new values, IP address, user agent, secret redaction
3. **Zero-Filled Analytics** — Reporting buckets filled with 0 for periods with no sales, no missing chart data
4. **CSV Formula Neutralization** — Dangerous characters prefixed with apostrophe to prevent spreadsheet injection
5. **Historical Snapshots** — Order/payment snapshots preserve values after catalog/vendor changes
6. **Stock Reservation System** — Reserved quantity tracking prevents oversell between cart and checkout
7. **Vendor Approval Workflow** — Multi-step vendor application, pending/rejected/approved/suspended statuses
8. **Manual Payment Verification** — Proof upload, review/reject/resubmit cycle, private file storage

---

## 4. Repository Layout

```
ZyrTradeHub/
├── backend/                    # Laravel 12 application root
│   ├── app/                    # Application code (Models, Policies, Controllers, Services)
│   ├── database/migrations/    # 24 database migrations
│   ├── public/build/           # Vite production assets
│   ├── routes/web.php          # 125 route definitions
│   └── tests/                  # 61 automated tests
├── docs/                       # Project documentation
│   ├── PROJECT_SPEC.md         # This file
│   ├── DESIGN_SYSTEM.md        # Design system specifications
│   ├── SRS.md                  # System requirements specification
│   ├── ERD.md                  # Entity relationship diagram
│   ├── API.md                  # API endpoint documentation
│   ├── SECURITY.md             # Security architecture
│   ├── TESTING.md              # Test results and procedures
│   └── DEPLOYMENT.md           # Deployment guide
├── templates/                  # Blade view templates (external from Laravel resources/views)
├── static/                     # Raw CSS/JS assets compiled via Vite
├── database_seed.sql           # Reproducible demonstration seed data
└── README.md                   # Installation and usage guide
```

### Public Entry Point Note

Laravel's actual public entry point remains `backend/public`. This is the standard Laravel application structure where the document root must point to `backend/public` for production deployments. The external `templates/` directory contains Blade views that are referenced through a custom view configuration to maintain separation of concerns between application logic and presentation.

---

## 5. Requirements Traceability Matrix

| ICT 07 Option B Requirement | Implemented Feature | Source Files |
|----------------------------|-------------------|--------------|
| **Project Setup & Configuration** | Laravel 12, environment config, database connection, Vite build | `backend/composer.json`, `backend/package.json`, `backend/.env.example` |
| **Database Design** | 24 migrations, proper relationships, indexes, decimal precision | `backend/database/migrations/`, `backend/app/Models/` |
| **Authentication System** | Login/logout, registration, role middleware, session security | `backend/app/Http/Controllers/AuthController.php`, `backend/app/Http/Middleware/RoleMiddleware.php` |
| **Authorization & RBAC** | Policy-based access, cross-role protection, vendor approval | `backend/app/Policies/`, `backend/app/Http/Middleware/VendorApprovedMiddleware.php` |
| **Product Catalog** | CRUD, inventory, images, filtering, pagination | `backend/app/Http/Controllers/VendorProductController.php`, `backend/app/Http/Controllers/MarketplaceController.php` |
| **Cart System** | Persistent cart, grouping, validation, atomic updates | `backend/app/Services/CartService.php`, `backend/app/Http/Controllers/CartController.php` |
| **Checkout System** | Transactional, idempotent, multi-vendor, row locking | `backend/app/Services/CheckoutService.php`, `backend/app/Http/Controllers/CheckoutController.php` |
| **Payment System** | Manual proof upload, verification workflow, COD | `backend/app/Services/ManualPaymentService.php`, `backend/app/Http/Controllers/PaymentController.php` |
| **Order Management** | Status transitions, fulfillment, cancellation, stock restoration | `backend/app/Services/OrderCancellationService.php`, `backend/app/Models/Order.php` |
| **Admin Management** | Vendor approval, moderation, taxonomy, audit logs | `backend/app/Http/Controllers/AdminMarketplaceController.php`, `backend/app/Services/AuditService.php` |
| **Analytics & Reports** | Charts, CSV/PDF exports, zero-filled buckets | `backend/app/Services/AnalyticsService.php`, `backend/app/Services/ReportService.php` |
| **Security Implementation** | Rate limiting, CSRF, XSS, SQLi, upload validation | `backend/app/Http/Middleware/CustomRateLimitMiddleware.php`, `backend/config/security.php` |
| **Testing** | 61 automated tests, 421 assertions, 100% pass rate | `backend/tests/`, `docs/TESTING.md` |
| **UI/UX Design** | Bootstrap 5, design system, responsive, micro-interactions | `static/css/app.css`, `templates/` |

---

## 6. Acceptance Criteria

All implemented features meet the following acceptance criteria:
- ✅ All 61 automated tests pass with 421 assertions (100% pass rate)
- ✅ All 125 routes protected by middleware, CSRF on state-changing operations
- ✅ Production Vite build completes successfully
- ✅ Database migrations up to date on both development and test databases
- ✅ No unprotected endpoints discovered during route inspection
- ✅ Security protections active (rate limiting, audit logging, secret redaction)
- ✅ Manual acceptance test cases pass for all core workflows