# ZyrTradeHub — Security Architecture

**Last Updated:** 2026-12-06

---

## 1. Authentication Security

### 1.1 Password Hashing
- **Algorithm:** Laravel default `bcrypt` with cost factor 10
- **Plaintext Prevention:** Passwords never logged or stored in plaintext
- **Audit Redaction:** Audit service automatically redacts password fields from mutation logs
- **Password Change:** Rate limited to 5 attempts per 10 minutes per user

### 1.2 Session Security
- **Session Driver:** Database-backed sessions
- **Regeneration:** Session regenerated on login to prevent fixation
- **Inactive Account Blocking:** Session terminated immediately if account is disabled
- **CSRF Protection:** All state-changing routes require CSRF token
- **Session Timeout:** Configurable idle timeout (default 2 hours)

### 1.3 Rate Limiting
| Endpoint Group | Limit |
|----------------|-------|
| Login | 5 attempts per minute |
| Registration | 3 attempts per minute |
| Password Reset | 3 attempts per minute |
| Checkout Quote | 10 requests per minute |
| Checkout Submission | 5 requests per minute |
| Payment Proof Upload | 5 requests per minute |
| Reports | 10 requests per minute |
| Business Mutations | 10 requests per minute |
| Admin Mutations | 15 requests per minute |

---

## 2. Authorization & RBAC

### 2.1 Role-Based Middleware
All routes protected by middleware chain:
1. `auth` — User must be authenticated
2. `account.active` — Account must not be suspended
3. `role:X` — User must have required role
4. `vendor.approved` — Additional gate for vendor routes

### 2.2 Policy-Based Access Control
Every resource protected by dedicated policy class:
- `ProductPolicy` — Only owner can modify products
- `InventoryPolicy` — Only vendor owner can adjust inventory
- `OrderPolicy` — Only customer (for their orders) or vendor (for their vendor orders) can view
- `PaymentPolicy` — Only involved parties can view payment details
- `AuditLogPolicy` — Administrator-only read-only access

### 2.3 Cross-Role Protection
- Vendors cannot access customer or administrator routes
- Customers cannot access vendor management interfaces
- Administrators have full access but all actions are audit-logged
- Pending vendors blocked from vendor dashboard until approved

---

## 3. Input Validation & Injection Prevention

### 3.1 SQL Injection Prevention
- All database queries use Eloquent ORM with parameter binding
- No raw SQL queries in application code
- Composite indexes for performance without injection risk
- Idempotency keys use UUID generation (no user input in query)

### 3.2 XSS Prevention
- All Blade output automatically escaped by Laravel
- User-generated content rendered with `{{ }}` (not `{!! !!}`)
- Product descriptions and names passed through escape before rendering
- CSV export neutralizes formula injection (prefix `=`, `+`, `-`, `@` with apostrophe)

### 3.3 Upload Security
- All uploads validated for MIME type and file extension
- Files stored in private non-web-accessible directory
- Filenames regenerated with random hash (no user-controlled filenames)
- Maximum file size enforced (2MB for images, 5MB for payment proofs)
- Payment proof access restricted to authorized parties only

---

## 4. Audit Logging

### 4.1 Logged Actions
| Action Category | Logged Details |
|-----------------|----------------|
| Authentication | Login success/failure, logout, password change |
| Vendor Management | Approve, reject, suspend, reactivate |
| Catalog Changes | Product create/update/archive, image upload |
| Inventory Changes | Adjustment with old/new values, reason |
| Orders | Create, cancel, status transition |
| Payments | Proof upload, review, approval, rejection, refund |
| Administration | Category/unit management, customer status changes |

### 4.2 Log Fields
- Actor user ID and email
- Action type (create, update, delete, transition)
- Old and new values (JSON)
- IP address and user agent
- Timestamp with millisecond precision
- Result (success/failure)

### 4.3 Secret Redaction
Audit service automatically redacts:
- Password and password confirmation fields
- API keys and tokens
- Payment gateway credentials
- Any field containing "secret" or "token" in name

---

## 5. File Permissions & Deployment Security

### 5.1 Repository Security
- `.gitignore` excludes all environment files, vendor, node_modules, logs
- `.env.example` contains only placeholders — no real secrets
- Production document root points to `backend/public` only
- Private storage directory not web-accessible

### 5.2 Production Hardening
- APP_DEBUG = false in production
- HTTPS enforced via redirect middleware
- Trusted proxies configured for load balancer environments
- Queue workers run with non-privileged user
- Database credentials stored in environment variables (not committed)

---

## 6. Security Test Results

All security tests pass:
- ✅ Login rate limit returns 429 and audits without credentials
- ✅ Inactive accounts cannot authenticate
- ✅ Existing session blocked after account disabled
- ✅ Password change hashes new password and audits without plaintext
- ✅ Payment proof upload route uses configured limit
- ✅ Expensive report previews use configured limit
- ✅ Audit metadata redacts secrets and rolls back with mutations
- ✅ Notifications listed and marked read only by owner
- ✅ Customer cancellation restores stock audits once and notifies both parties
- ✅ Customer order tracking only lists authenticated customer's orders
- ✅ Audit pages are admin only and read only
- ✅ Sensitive administrator mutations are rate limited