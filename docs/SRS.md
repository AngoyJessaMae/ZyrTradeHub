# ZyrTradeHub — System Requirements Specification

**Document Version:** 1.0  
**Date:** 2026-12-06  
**Classification:** Final Approved

---

## 1. System Introduction

### 1.1 Purpose
ZyrTradeHub is a multi-role B2B e-commerce platform that facilitates trade between approved vendors and registered customers through a curated marketplace. The system provides end-to-end workflow automation from vendor onboarding, product cataloging, inventory tracking, transactional checkout, manual payment verification, order fulfillment, sales analytics, and administrative oversight.

### 1.2 Scope
The system covers:
- User authentication and role-based authorization
- Vendor application, approval, and management workflows
- Product catalog creation, inventory management, and stock alerts
- Customer marketplace browsing, cart management, and multi-vendor checkout
- Manual payment proof submission, verification, and refund workflows
- Order fulfillment tracking, cancellation, and stock restoration
- Real-time analytics, sales charts, and PDF/CSV reporting
- Audit logging, rate limiting, and security protections
- Administrative moderation, taxonomy management, and oversight

### 1.3 Stakeholders
| Stakeholder | Role |
|-------------|------|
| **Administrator** | System oversight, vendor approval, moderation, audit review |
| **Vendor** | Product management, inventory, order fulfillment, payment verification |
| **Customer** | Marketplace browsing, purchasing, payment submission, order tracking |
| **System Owner** | Platform configuration, maintenance, security updates |

---

## 2. Functional Requirements

### 2.1 Authentication & Authorization (FR-AUTH)
| ID | Requirement | Priority |
|----|-------------|----------|
| FR-AUTH-001 | System shall support user registration with customer or vendor role selection | High |
| FR-AUTH-002 | System shall authenticate users via email/password with session regeneration | High |
| FR-AUTH-003 | System shall enforce role-based middleware protection on all routes | High |
| FR-AUTH-004 | System shall block inactive accounts from authentication | High |
| FR-AUTH-005 | System shall require vendor approval before vendor dashboard access | High |
| FR-AUTH-006 | System shall implement password reset via email token | Medium |

### 2.2 Vendor Management (FR-VEND)
| ID | Requirement | Priority |
|----|-------------|----------|
| FR-VEND-001 | System shall allow vendors to submit business profile for approval | High |
| FR-VEND-002 | System shall allow administrators to approve, reject, suspend, or reactivate vendors | High |
| FR-VEND-003 | System shall record rejection reasons and notify applicants | Medium |
| FR-VEND-004 | System shall allow vendors to manage business profile and payment methods | High |

### 2.3 Product Catalog (FR-CAT)
| ID | Requirement | Priority |
|----|-------------|----------|
| FR-CAT-001 | System shall allow vendors to create, edit, publish, and archive products | High |
| FR-CAT-002 | System shall enforce vendor ownership policies (only owner can modify) | High |
| FR-CAT-003 | System shall support product images with validation and primary image selection | High |
| FR-CAT-004 | System shall associate products with categories and units of measure | Medium |
| FR-CAT-005 | System shall only display published products from approved vendors in marketplace | High |

### 2.4 Inventory Management (FR-INV)
| ID | Requirement | Priority |
|----|-------------|----------|
| FR-INV-001 | System shall create initial inventory transactionally on product creation | High |
| FR-INV-002 | System shall require reason for all inventory adjustments | High |
| FR-INV-003 | System shall maintain stock movement audit trail for all inventory changes | High |
| FR-INV-004 | System shall generate low-stock notifications when inventory crosses threshold | Medium |
| FR-INV-005 | System shall prevent negative inventory and reject invalid adjustments | High |

### 2.5 Marketplace & Cart (FR-MKT)
| ID | Requirement | Priority |
|----|-------------|----------|
| FR-MKT-001 | System shall provide public catalog with combined filtering (category, price, rating, stock) | High |
| FR-MKT-002 | System shall support server-side sorting and pagination | High |
| FR-MKT-003 | System shall maintain user-scoped persistent cart with multi-vendor grouping | High |
| FR-MKT-004 | System shall validate stock, MOQ, and active status on cart add/update | High |
| FR-MKT-005 | System shall perform atomic bulk cart updates with isolation | High |

### 2.6 Checkout & Orders (FR-ORD)
| ID | Requirement | Priority |
|----|-------------|----------|
| FR-ORD-001 | System shall execute checkout transactionally with idempotency protection | High |
| FR-ORD-002 | System shall create one parent order and one vendor order per vendor | High |
| FR-ORD-003 | System shall store historical snapshots of prices, products, and delivery fees | High |
| FR-ORD-004 | System shall use row locking to prevent competing purchase oversells | High |
| FR-ORD-005 | System shall restore stock atomically on customer order cancellation | High |
| FR-ORD-006 | System shall track order status transitions with history | High |

### 2.7 Payments (FR-PAY)
| ID | Requirement | Priority |
|----|-------------|----------|
| FR-PAY-001 | System shall allow customers to upload payment proof for verification | High |
| FR-PAY-002 | System shall allow vendors to review, approve, or reject payment submissions | High |
| FR-PAY-003 | System shall retain rejection history and allow resubmission | Medium |
| FR-PAY-004 | System shall support cash-on-delivery collection and manual refunds | Medium |
| FR-PAY-005 | System shall store payment proofs in private non-web-accessible storage | High |

### 2.8 Administration & Analytics (FR-ADM)
| ID | Requirement | Priority |
|----|-------------|----------|
| FR-ADM-001 | System shall provide administrator dashboard with marketplace metrics | High |
| FR-ADM-002 | System shall generate vendor-isolated sales analytics with Chart.js visualizations | High |
| FR-ADM-003 | System shall fill reporting buckets with zero for periods with no sales | Medium |
| FR-ADM-004 | System shall allow PDF and CSV export of sales reports | High |
| FR-ADM-005 | System shall neutralize formula injection in CSV exports | High |
| FR-ADM-006 | System shall maintain audit logs for all sensitive administrative actions | High |

---

## 3. Nonfunctional Requirements

### 3.1 Performance (NFR-PERF)
| ID | Requirement | Target |
|----|-------------|--------|
| NFR-PERF-001 | Page load time | < 2s on 4G connection |
| NFR-PERF-002 | Checkout operation | < 500ms database execution |
| NFR-PERF-003 | Concurrent checkout | 10+ concurrent users without oversell |
| NFR-PERF-004 | Test execution | All 61 tests complete in < 15s |

### 3.2 Security (NFR-SEC)
| ID | Requirement |
|----|-------------|
| NFR-SEC-001 | All state-changing routes protected by CSRF tokens |
| NFR-SEC-002 | Sensitive endpoints protected by rate limiting (login, registration, admin mutations) |
| NFR-SEC-003 | Audit logs automatically redact secrets and credentials |
| NFR-SEC-004 | All database queries use parameter binding (no raw SQL injection) |
| NFR-SEC-005 | Blade output automatically escaped (XSS protection) |
| NFR-SEC-006 | Uploaded files validated for type and size, stored privately |

### 3.3 Reliability (NFR-REL)
| ID | Requirement |
|----|-------------|
| NFR-REL-001 | Checkout is transactional — all or nothing, no partial state |
| NFR-REL-002 | Idempotent checkout prevents duplicate orders from retries |
| NFR-REL-003 | Deterministic lock ordering prevents deadlocks during concurrent checkout |
| NFR-REL-004 | All inventory changes recorded in immutable audit trail |

### 3.4 Usability (NFR-USA)
| ID | Requirement |
|----|-------------|
| NFR-USA-001 | Responsive layout supports viewports from 375px (mobile) to 1440px+ (desktop) |
| NFR-USA-002 | Form validation provides immediate visual feedback |
| NFR-USA-003 | Micro-interactions provide visual confirmation for all user actions |
| NFR-USA-004 | All interactive elements have focus states and keyboard navigation support |

---

## 4. Use Case Diagram Summary

| Use Case | Actor | Description |
|----------|-------|-------------|
| Vendor Registration | Customer/Vendor | User submits vendor application for approval |
| Vendor Approval | Administrator | Admin reviews and approves/rejects vendor application |
| Product Creation | Vendor | Vendor creates product with inventory and images |
| Marketplace Browsing | Customer | Customer browses catalog with filtering and sorting |
| Add to Cart | Customer | Customer adds products to persistent cart |
| Checkout | Customer | Customer completes multi-vendor checkout transaction |
| Payment Submission | Customer | Customer uploads payment proof for verification |
| Payment Review | Vendor | Vendor reviews and approves/rejects payment submission |
| Order Fulfillment | Vendor | Vendor marks order as processing and fulfilled |
| Order Cancellation | Customer | Customer cancels pending order, stock is restored |
| Sales Reporting | Vendor/Admin | User generates and exports sales reports |
| Audit Review | Administrator | Admin reviews audit log of all sensitive actions |

---

## 5. System Constraints

| Constraint | Description |
|------------|-------------|
| **Database** | MySQL 8.0+ required for transactional integrity and locking |
| **PHP** | PHP 8.2+ required for Laravel 12 compatibility |
| **Web Server** | Apache/Nginx with document root pointing to `backend/public` |
| **Timezone** | Asia/Manila (UTC+8) set as application default |
| **Payment** | Manual verification workflow — no integrated payment gateway |
| **Deployment** | Shared hosting compatible, no queue workers required for base functionality |

---

## 6. Acceptance Criteria

| Criterion | Verification Method | Result |
|-----------|---------------------|--------|
| All functional requirements implemented | Automated test suite + manual review | ✅ Pass |
| All 61 tests pass with 421 assertions | `php artisan test` | ✅ Pass |
| 100% route protection verified | Route inspection | ✅ Pass |
| Production build successful | `npm run build` | ✅ Pass |
| Security protections active | Security test suite | ✅ Pass |
| No critical defects discovered | Comprehensive testing | ✅ Pass |