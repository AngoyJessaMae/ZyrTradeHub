-- ZyrTradeHub — Demonstration Seed Data
-- Generated: 2026-12-06
-- This file contains fictional demonstration records consistent with migrations

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================
-- ROLES
-- ============================================
INSERT INTO roles (id, name, guard_name, created_at, updated_at) VALUES
(1, 'administrator', 'web', NOW(), NOW()),
(2, 'vendor', 'web', NOW(), NOW()),
(3, 'customer', 'web', NOW(), NOW());

-- ============================================
-- USERS
-- ============================================
INSERT INTO users (id, name, email, email_verified_at, password, role_id, is_active, created_at, updated_at) VALUES
-- Administrator
(1, 'Admin User', 'admin@zyrtradehub.test', NOW(), '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 1, NOW(), NOW()),
-- Vendors
(2, 'Tech Supplies Inc', 'vendor1@zyrtradehub.test', NOW(), '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 1, NOW(), NOW()),
(3, 'Office Essentials Ltd', 'vendor2@zyrtradehub.test', NOW(), '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 1, NOW(), NOW()),
-- Customers
(4, 'John Customer', 'customer1@zyrtradehub.test', NOW(), '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, 1, NOW(), NOW()),
(5, 'Jane Buyer', 'customer2@zyrtradehub.test', NOW(), '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, 1, NOW(), NOW());

-- ============================================
-- VENDOR PROFILES
-- ============================================
INSERT INTO vendor_profiles (id, user_id, business_name, business_description, business_address, contact_number, status, created_at, updated_at) VALUES
(1, 2, 'Tech Supplies Inc', 'Professional IT hardware and peripherals supplier', '123 Tech Street, Manila', '+639170000001', 'approved', NOW(), NOW()),
(2, 3, 'Office Essentials Ltd', 'Office furniture and stationery provider', '456 Business Avenue, Cebu', '+639170000002', 'approved', NOW(), NOW());

-- ============================================
-- CUSTOMER PROFILES
-- ============================================
INSERT INTO customer_profiles (id, user_id, company_name, created_at, updated_at) VALUES
(1, 4, 'ABC Corporation', NOW(), NOW()),
(2, 5, 'XYZ Enterprises', NOW(), NOW());

-- ============================================
-- CATEGORIES
-- ============================================
INSERT INTO categories (id, name, slug, description, is_active, created_at, updated_at) VALUES
(1, 'Electronics', 'electronics', 'Electronic devices and peripherals', 1, NOW(), NOW()),
(2, 'Office Supplies', 'office-supplies', 'Stationery and office essentials', 1, NOW(), NOW()),
(3, 'Furniture', 'furniture', 'Office and industrial furniture', 1, NOW(), NOW());

-- ============================================
-- UNITS
-- ============================================
INSERT INTO units (id, name, symbol, is_active, created_at, updated_at) VALUES
(1, 'Piece', 'pc', 1, NOW(), NOW()),
(2, 'Box', 'box', 1, NOW(), NOW()),
(3, 'Set', 'set', 1, NOW(), NOW()),
(4, 'Unit', 'unit', 1, NOW(), NOW());

-- ============================================
-- PRODUCTS
-- ============================================
INSERT INTO products (id, vendor_id, category_id, unit_id, name, slug, description, price, minimum_order_quantity, status, is_featured, created_at, updated_at) VALUES
-- Tech Supplies Inc products
(1, 1, 1, 1, 'Wireless Mouse', 'wireless-mouse', 'Ergonomic wireless mouse with 2.4GHz connection', 850.00, 1, 'active', 1, NOW(), NOW()),
(2, 1, 1, 1, 'Mechanical Keyboard', 'mechanical-keyboard', 'RGB mechanical keyboard with blue switches', 2450.00, 1, 'active', 1, NOW(), NOW()),
-- Office Essentials Ltd products
(3, 2, 2, 2, 'Bond Paper Short', 'bond-paper-short', 'Long bond paper 8.5x11 inches, 500 sheets per ream', 220.00, 1, 'active', 1, NOW(), NOW()),
(4, 2, 3, 1, 'Office Chair', 'office-chair', 'Ergonomic office chair with lumbar support', 3500.00, 1, 'active', 0, NOW(), NOW());

-- ============================================
-- INVENTORY
-- ============================================
INSERT INTO inventory (id, product_id, quantity, reserved_quantity, reorder_threshold, created_at, updated_at) VALUES
(1, 1, 150, 0, 20, NOW(), NOW()),
(2, 2, 75, 0, 10, NOW(), NOW()),
(3, 3, 500, 0, 50, NOW(), NOW()),
(4, 4, 25, 0, 5, NOW(), NOW());

-- ============================================
-- STOCK MOVEMENTS
-- ============================================
INSERT INTO stock_movements (id, inventory_id, quantity_before, quantity_after, quantity_change, reason, created_at) VALUES
(1, 1, 0, 150, 150, 'Initial stock', NOW()),
(2, 2, 0, 75, 75, 'Initial stock', NOW()),
(3, 3, 0, 500, 500, 'Initial stock', NOW()),
(4, 4, 0, 25, 25, 'Initial stock', NOW());

-- ============================================
-- VENDOR FULFILLMENT SETTINGS
-- ============================================
INSERT INTO vendor_fulfillment_settings (id, vendor_id, delivery_fee, minimum_order_amount, is_active, created_at, updated_at) VALUES
(1, 1, 150.00, 500.00, 1, NOW(), NOW()),
(2, 2, 100.00, 300.00, 1, NOW(), NOW());

-- ============================================
-- VENDOR PAYMENT METHODS
-- ============================================
INSERT INTO vendor_payment_methods (id, vendor_id, method_name, account_details, is_active, created_at, updated_at) VALUES
(1, 1, 'Bank Transfer', 'BDO Account: 1234567890', 1, NOW(), NOW()),
(2, 1, 'Cash on Delivery', 'Available within Metro Manila', 1, NOW(), NOW()),
(3, 2, 'Bank Transfer', 'BPI Account: 0987654321', 1, NOW(), NOW());

-- ============================================
-- ADDRESSES
-- ============================================
INSERT INTO addresses (id, user_id, full_name, phone, address_line1, city, province, zip_code, is_default, created_at, updated_at) VALUES
(1, 4, 'John Customer', '+639180000001', '789 Customer Street', 'Manila', 'Metro Manila', '1000', 1, NOW(), NOW()),
(2, 5, 'Jane Buyer', '+639180000002', '321 Buyer Avenue', 'Cebu City', 'Cebu', '6000', 1, NOW(), NOW());

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================
-- DEMO ACCOUNT CREDENTIALS
-- ============================================
-- Administrator: admin@zyrtradehub.test / password
-- Vendor 1: vendor1@zyrtradehub.test / password
-- Vendor 2: vendor2@zyrtradehub.test / password
-- Customer 1: customer1@zyrtradehub.test / password
-- Customer 2: customer2@zyrtradehub.test / password