# ZyrTradeHub Vendor Catalog API

Phase 5 uses session-authenticated, vendor-scoped HTTP routes. All state-changing requests require the Laravel CSRF token. Asynchronous inventory requests send and receive JSON.

## Product routes

| Method | Route | Purpose |
| --- | --- | --- |
| GET | /vendor/products | Search, filter, sort, and paginate the authenticated vendor's products |
| GET | /vendor/products/create | Product creation form |
| POST | /vendor/products | Create a product and its initial inventory transactionally |
| GET | /vendor/products/{product} | Product details and stock movement history |
| GET | /vendor/products/{product}/edit | Edit form |
| PUT/PATCH | /vendor/products/{product} | Update product fields |
| POST | /vendor/products/{product}/publish | Publish a product |
| POST | /vendor/products/{product}/archive | Archive a product |
| POST | /vendor/products/{product}/images | Upload a validated product image |
| DELETE | /vendor/product-images/{image} | Remove an owned product image |
| POST | /vendor/product-images/{image}/primary | Select the primary image |

## Inventory routes

| Method | Route | Purpose |
| --- | --- | --- |
| GET | /vendor/inventory | Filter inventory by search, low stock, or out of stock |
| POST | /vendor/inventory/{inventory}/adjust | Apply a restock or manual adjustment |

Inventory adjustment payload:

    type: restock or adjustment
    quantity: signed integer; restock must be positive
    reason: required explanation, at least three characters

The adjustment endpoint locks the inventory row, rejects negative or reserved-stock violations, creates a stock movement, and returns the updated inventory and movement as JSON. A low-stock database notification is emitted only when stock crosses from above the configured threshold to at-or-below threshold and no unread alert for that inventory is already present.

All routes require an authenticated, approved vendor. Product and inventory queries also verify the vendor profile ownership, so a vendor cannot view, mutate, archive, or export another vendor's records.

## Public marketplace API

Public catalog responses always restrict results to published (`active`) products belonging to approved vendors. Archived products and products from pending or suspended vendors return neither from the catalog nor from product detail routes.

| Method | Route | Purpose |
| --- | --- | --- |
| GET | /marketplace | Responsive marketplace page; accepts the same query parameters as the catalog endpoint |
| GET | /api/catalog | JSON catalog with server-side filtering, sorting, pagination, and review aggregates |
| GET | /products/{slug} | Published product detail, images, vendor, inventory, related products, and verified reviews |
| GET | /vendors/{slug} | Approved vendor storefront and published products |

Catalog query parameters are validated: `q`, `category_id`, `vendor_id`, `min_price`, `max_price`, `min_rating` (1–5), `stock` (`in_stock`, `low_stock`, `out_of_stock`), `sort` (`newest`, `price_asc`, `price_desc`, `rating`, `name`), `per_page` (1, 12, 24, or 48), and `page`. The JSON shape is `{ data: [...], meta: { current_page, last_page, per_page, total, from, to } }`. Product records include price, unit, MOQ, vendor, safe image URL, stock status, and verified review count/average.

The browser catalog uses the native Fetch API with debounced search, AbortController stale-response protection, URL query preservation, safe `textContent` rendering, loading skeletons, and accessible empty/error states. Cart insertion remains session-authenticated and validates product visibility, MOQ, and available stock.

## Persistent customer cart API

Cart state uses the configured database-backed Laravel session and stores only `{ product_id: quantity }` values under a user-scoped session key. Prices, vendor identity, availability, and totals are always read from the database on the server.

| Method | Route | Purpose |
| --- | --- | --- |
| GET | /cart | Responsive cart page; JSON requests retain the legacy cart isolation response |
| GET | /api/cart | Retrieve the authenticated customer's grouped cart and server totals |
| POST | /api/cart/items | Add or replace a product quantity; body: `product_id`, `quantity` |
| PATCH | /api/cart/items/{productId} | Update one product quantity |
| PATCH | /api/cart/items | Atomically update multiple quantities; body: `{ items: [{ product_id, quantity }] }` |
| DELETE | /api/cart/items/{productId} | Remove one product |
| DELETE | /api/cart | Clear the cart |

All cart API routes require an authenticated customer and CSRF protection for mutations. Product status, approved vendor status, inventory, positive integer quantity, minimum order quantity, and available stock are validated server-side. Multi-item updates validate every item before saving any change. Responses group items by vendor and include current database prices, line totals, vendor subtotals, merchandise subtotal, item count, thumbnails, and unavailable-item warnings. The checkout action is intentionally a navigation placeholder for the next phase.
Cart routes use Laravel route-level session blocking (10-second lock / 10-second wait) where the configured session driver supports locking, reducing conflicting concurrent session writes.

## Administrator marketplace management (Phase 10)

## Database-driven analytics (Phase 11)

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/api/vendor/analytics` | Approved-vendor metrics, revenue/order charts, recent orders, and best sellers |
| GET | `/api/admin/analytics` | Administrator marketplace totals, platform sales, order statuses, vendor performance, and audit activity |

Both endpoints accept `period=daily|monthly`, optional `from`, and optional `to` date parameters. Reporting boundaries are interpreted in Asia/Manila, while indexed database timestamp predicates use UTC. Recognized sales are completed vendor-order merchandise subtotals with verified payment status; cancelled, refunded, and unpaid orders are excluded. Delivery charges are reported separately. Chart buckets are zero-filled and all aggregations are scoped before grouping to avoid parent/vendor/order-item/payment double counting.

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/admin/vendors` | Searchable, paginated vendor application and status list |
| GET | `/admin/vendors/{vendor}` | Vendor application details and controlled actions |
| POST | `/admin/vendors/{vendor}/approve` | Approve a pending vendor application |
| POST | `/admin/vendors/{vendor}/reject` | Reject a pending application; reason required |
| POST | `/admin/vendors/{vendor}/suspend` | Suspend an approved vendor; reason required |
| POST | `/admin/vendors/{vendor}/reactivate` | Reactivate a suspended vendor |
| GET | `/admin/customers` | Searchable, paginated customer account list |
| POST | `/admin/customers/{user}/status` | Controlled active/suspended/disabled status change |
| GET | `/admin/taxonomy` | Category and packaging-unit management workspace |
| POST/PUT | `/admin/categories`, `/admin/categories/{category}` | Create or edit categories |
| POST | `/admin/categories/{category}/archive` | Archive a category without deleting references |
| POST/PUT | `/admin/units`, `/admin/units/{unit}` | Create or edit packaging units |
| POST | `/admin/units/{unit}/archive` | Archive a packaging unit without deleting references |
| GET | `/admin/products` | Paginated product monitoring and moderation list |
| POST | `/admin/products/{product}/moderate` | Controlled draft/active/archived moderation status |
| GET | `/admin/orders` | Paginated marketplace order oversight |
| GET | `/admin/payments` | Paginated payment record oversight |

All administration endpoints require an authenticated administrator at the route, controller, and policy layers. Mutating actions run through `AdminMarketplaceService`, create `audit_logs` action records, and use archival/status changes rather than unsafe deletion. Vendor suspension blocks new catalog, cart, and checkout purchases; existing orders and payments remain preserved for controlled resolution. The controlled resolution path is to review those records in the admin Orders and Payments workspaces, temporarily reactivate the vendor when vendor-owned business actions are required, complete the normal payment/order service workflow, and suspend again if appropriate.

## Manual payments and fulfillment (Phase 9)

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/payments/{payment}` | Customer payment instructions, amount due, status, and submission history |
| POST | `/payments/{payment}/proof` | Customer proof upload with optional reference number |
| GET | `/payments/{payment}/proof/{submission}` | Authorized private proof preview |
| GET | `/vendor/payments` | Approved vendor payment-proof queue with status filtering |
| POST | `/vendor/payment-submissions/{submission}/review` | Approve or reject a pending proof; rejection requires a reason |
| POST | `/vendor/payments/{payment}/collect` | Record authorized cash-on-delivery or cash-upon-pickup collection |
| POST | `/vendor/orders/{vendorOrder}/processing` | Start processing only after payment is verified or collected |
| POST | `/vendor/payments/{payment}/refund` | Record a manual refund resolution for an eligible paid cancellation |

Proof files accept JPG, PNG, WEBP, or PDF content up to 5 MB. They use generated names under private local storage and are never exposed through `/storage`. Rejected proofs remain in history and permit resubmission. Refund resolution records the business decision and any provider reference; it does not transfer money.

## Transactional checkout API

| Method | Route | Purpose |
| --- | --- | --- |
| GET | /checkout | Checkout form with customer addresses, current quote, vendor fulfillment choices, payment choices, and a generated idempotency key |
| GET/POST | /api/checkout/quote | Return a server-calculated quote; POST accepts vendor fulfillment/payment selections |
| POST | /api/checkout | Create one parent order and one vendor order per vendor transactionally |
| GET | /orders/{order}/success | Customer-authorized order confirmation page |

Checkout submission requires `idempotency_key`, `quote_hash`, an owned `address_id` or complete new `address`, and one `vendors[]` selection per cart vendor containing `vendor_id`, `fulfillment_method`, `payment_method_id`, and optional delivery details. The server ignores client totals, prices, vendor subtotals, and stock values. It locks products and inventories in deterministic order, validates current prices and settings, creates order/payment/snapshot/history records, records sale stock movements, and clears the cart only after a successful commit. A stale quote returns HTTP 409 with `requires_quote_acknowledgment` and an updated quote. Replaying a completed idempotency key returns the original order result without another stock deduction.
