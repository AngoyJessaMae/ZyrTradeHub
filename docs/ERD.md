# ZyrTradeHub Phase 2 Entity Relationship Diagram

This ERD describes the normalized MySQL persistence model introduced in Phase 2. Monetary values use fixed-precision `DECIMAL(14,2)` columns, order and payment records retain historical snapshots, and archival deletes use nullable foreign keys or soft deletes where history must remain readable.

<!-- mermaid-checked: every attribute is `<type> <name> [key] ["description"]` with at most one of PK/FK/UK, no \n in descriptions, no {} in descriptions, every relationship label is double-quoted -->
```mermaid
erDiagram
    Role ||--o{ User : "assigns"
    User ||--o| VendorProfile : "owns"
    User ||--o| CustomerProfile : "owns"
    User ||--o{ Address : "saves"
    CustomerProfile ||--o{ Order : "places"
    VendorProfile ||--o{ Product : "lists"
    Category ||--o{ Product : "classifies"
    Category ||--o{ Category : "contains"
    Unit ||--o{ Product : "measures"
    Product ||--o{ ProductImage : "illustrates"
    Product ||--|| Inventory : "has one"
    Inventory ||--o{ StockMovement : "records"
    User ||--o{ StockMovement : "creates"
    VendorProfile ||--o{ VendorPaymentMethod : "offers"
    VendorProfile ||--o| VendorFulfillmentSetting : "configures"
    Order ||--|{ VendorOrder : "contains"
    VendorProfile ||--o{ VendorOrder : "fulfills"
    Order ||--o{ OrderAddress : "snapshots"
    VendorOrder ||--|{ OrderItem : "contains"
    Product ||--o{ OrderItem : "sold as"
    Order ||--o| CheckoutIdempotency : "resolves"
    VendorOrder ||--|| Payment : "has primary payment"
    VendorPaymentMethod ||--o{ Payment : "used by"
    Payment ||--o{ PaymentSubmission : "receives proof"
    User ||--o{ PaymentSubmission : "submits"
    Payment ||--o{ Refund : "resolves"
    User ||--o{ Refund : "resolves"
    Order ||--o{ OrderStatusHistory : "tracks"
    VendorOrder ||--o{ OrderStatusHistory : "tracks"
    User ||--o{ OrderStatusHistory : "changes"
    OrderItem ||--o| Review : "may receive"
    Product ||--o{ Review : "receives"
    CustomerProfile ||--o{ Review : "writes"
    User ||--o{ Notification : "receives"
    User ||--o{ AuditLog : "causes"
    User ||--o{ Session : "opens"

    Role {
        bigint id PK
        string name UK
        string slug UK
        datetime created_at
        datetime updated_at
    }
    User {
        bigint id PK
        bigint role_id FK
        string name
        string email UK
        string phone
        string password
        string status
        datetime email_verified_at
        datetime deleted_at
    }
    VendorProfile {
        bigint id PK
        bigint user_id FK
        string business_name
        string slug UK
        string status
        string tax_identifier UK
        datetime approved_at
        datetime suspended_at
        datetime deleted_at
    }
    CustomerProfile {
        bigint id PK
        bigint user_id FK
        string customer_number UK
        date date_of_birth
        datetime deleted_at
    }
    Address {
        bigint id PK
        bigint user_id FK
        string type
        string recipient_name
        string line1
        string city
        string province
        string postal_code
        string country_code
        boolean is_default
    }
    Category {
        bigint id PK
        bigint parent_id FK
        string name
        string slug UK
        boolean is_active
        datetime deleted_at
    }
    Unit {
        bigint id PK
        string name UK
        string abbreviation UK
    }
    Product {
        bigint id PK
        bigint vendor_id FK
        bigint category_id FK
        bigint unit_id FK
        string sku UK
        string name
        string slug UK
        decimal price
        decimal compare_at_price
        string status
        datetime deleted_at
    }
    ProductImage {
        bigint id PK
        bigint product_id FK
        string path
        string alt_text
        int sort_order
        boolean is_primary
    }
    Inventory {
        bigint id PK
        bigint product_id FK
        int quantity
        int reserved_quantity
        int low_stock_threshold
        datetime last_counted_at
    }
    StockMovement {
        bigint id PK
        bigint inventory_id FK
        bigint created_by FK
        string type
        int quantity_delta
        int quantity_before
        int quantity_after
        string reference_type
        bigint reference_id
    }
    VendorPaymentMethod {
        bigint id PK
        bigint vendor_id FK
        string type
        string provider
        string account_last4
        boolean is_default
        boolean is_active
    }
    VendorFulfillmentSetting {
        bigint id PK
        bigint vendor_id FK
        string carrier_name
        decimal flat_shipping_fee
        int processing_days
        int estimated_delivery_days
        json supported_regions
        json fulfillment_methods
        text pickup_instructions
        boolean is_active
    }
    Order {
        bigint id PK
        bigint customer_id FK
        string order_number UK
        string currency
        string status
        string payment_status
        string fulfillment_status
        decimal subtotal
        decimal grand_total
        datetime placed_at
        datetime deleted_at
    }
    VendorOrder {
        bigint id PK
        bigint order_id FK
        bigint vendor_id FK
        string vendor_order_number UK
        string status
        string payment_status
        string fulfillment_status
        decimal subtotal
        decimal grand_total
        json fulfillment_snapshot
    }
    OrderAddress {
        bigint id PK
        bigint order_id FK
        string type
        string recipient_name
        string line1
        string city
        string province
        string postal_code
        string country_code
    }
    OrderItem {
        bigint id PK
        bigint vendor_order_id FK
        bigint product_id FK
        string product_name_snapshot
        string sku_snapshot
        decimal unit_price
        int quantity
        decimal line_total
        string fulfillment_status
        json product_snapshot
    }
    CheckoutIdempotency {
        bigint id PK
        bigint customer_id FK
        bigint order_id FK
        string idempotency_key
        string request_hash
        string status
        json response_payload
        datetime expires_at
    }
    Payment {
        bigint id PK
        bigint vendor_order_id FK
        bigint vendor_payment_method_id FK
        string method_type
        string provider
        string status
        decimal amount
        decimal refunded_amount
        string transaction_reference UK
        string payment_account_snapshot
        datetime verified_at
    }
    PaymentSubmission {
        bigint id PK
        bigint payment_id FK
        bigint submitted_by FK
        string proof_path
        string status
        datetime reviewed_at
    }
    Refund {
        bigint id PK
        bigint payment_id FK
        bigint resolved_by FK
        string idempotency_key UK
        decimal amount
        string status
        string provider_reference UK
        datetime resolved_at
    }
    OrderStatusHistory {
        bigint id PK
        bigint order_id FK
        bigint vendor_order_id FK
        bigint changed_by FK
        string status
        string notes
        datetime created_at
    }
    Review {
        bigint id PK
        bigint order_item_id FK
        bigint product_id FK
        bigint customer_id FK
        int rating
        string title
        datetime verified_at
        datetime deleted_at
    }
    Notification {
        string id PK
        string type
        string notifiable_type
        bigint notifiable_id
        json data
        datetime read_at
    }
    AuditLog {
        bigint id PK
        bigint user_id FK
        string auditable_type
        bigint auditable_id
        string action
        json old_values
        json new_values
        datetime created_at
    }
    Session {
        string id PK
        bigint user_id FK
        string ip_address
        int last_activity
        text payload
    }
```

## Phase 10 administration additions

## Phase 11 analytics additions

Analytics reads existing `orders`, `vendor_orders`, `order_items`, `payments`, `products`, `inventories`, `vendor_profiles`, `users`, and `audit_logs` without adding reporting copies. Composite indexes on vendor-order status/payment/date, order status/date, and product status/vendor support the scoped time-window queries. Reporting uses UTC storage boundaries converted from Asia/Manila input and groups vendor orders separately from item-level best-seller queries.

Administrator actions do not introduce destructive relationships. Vendor review and suspension reasons are retained on `vendor_profiles`, units gain an archival `is_active` state with soft deletion support, and all controlled changes write an `audit_logs` record containing actor, action, old values, new values, reason, IP address, and user agent. Existing orders, payments, products, categories, and units remain addressable through their foreign keys.

## Phase 9 manual-payment additions

`VendorPaymentMethod.customer_instructions` stores current customer-facing instructions. Checkout copies payment method type, provider, account label, masked suffix, and instructions into `payments.payment_account_snapshot`. Checkout copies pickup instructions into `vendor_orders.fulfillment_snapshot`, so later settings changes cannot alter existing orders.

`payment_submissions` is a one-to-many verification history for each payment and stores the private generated proof path, reference number, detected MIME type, file size, submitter, reviewer, notes, status, and timestamps. `payments.collected_at`, `collected_by`, and `collection_notes` record authorized cash collection. `refunds` records manual resolution against a verified payment for a cancelled vendor order; no money movement is performed by the application.

## Constraint notes

- `products.vendor_id` and `products.category_id` are required foreign keys.
- `inventories.product_id` is unique, enforcing one inventory row per product.
- `vendor_orders.order_id` and `vendor_orders.vendor_id` are unique together, preventing duplicate vendor splits inside one parent order.
- `payments.vendor_order_id` is unique, enforcing one primary payment record per vendor order; `payment_submissions` is intentionally one-to-many.
- `reviews.order_item_id` is unique, allowing at most one review per order item.
- Checkout keys and refund keys are globally unique for idempotent retries; order and payment snapshots preserve historical values after catalog or vendor changes.
- Stock, reservation, monetary, and rating checks are enforced in MySQL. Product/vendor/category/customer history uses soft deletes or nullable foreign keys where appropriate.
- Checkout uses the existing `CheckoutIdempotency` unique customer/key record, immutable vendor fulfillment and payment snapshots, server-side current-price totals, and row locks on products and inventories before stock deduction.
- `VendorFulfillmentSetting.fulfillment_methods` contains the enabled `delivery` and/or `pickup` choices; payment choices remain normalized in `VendorPaymentMethod`.
