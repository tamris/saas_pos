# 03 — Database Design (Multi-Tenant)
**Tak Kasirin POS** — Skema Database Relasional (MySQL 8 / MariaDB)

---

## 1. Ringkasan ERD (Entity Relationship Diagram)

```mermaid
erDiagram
    PLANS ||--o{ TENANTS : "dipilih oleh"
    TENANTS ||--o{ SUBSCRIPTIONS : "memiliki"
    TENANTS ||--|| SETTINGS : "memiliki"
    TENANTS ||--o{ USERS : "memiliki"
    TENANTS ||--o{ CATEGORIES : "memiliki"
    TENANTS ||--o{ PRODUCTS : "memiliki"
    TENANTS ||--o{ ADDONS : "memiliki"
    TENANTS ||--o{ INGREDIENTS : "memiliki"
    TENANTS ||--o{ CASHIER_SHIFTS : "memiliki"
    TENANTS ||--o{ TRANSACTIONS : "memiliki"
    TENANTS ||--o{ CUSTOMERS : "memiliki"

    CATEGORIES ||--o{ PRODUCTS : "mengelompokkan"
    PRODUCTS ||--o{ PRODUCT_INGREDIENTS : "resep"
    INGREDIENTS ||--o{ PRODUCT_INGREDIENTS : "dipakai di"
    INGREDIENTS ||--o{ INGREDIENT_RECIPES : "prep recipe"
    INGREDIENTS ||--o{ STOCK_MUTATIONS : "mutasi"
    PRODUCTS ||--o{ ADDON_PRODUCT : "opsional"
    ADDONS ||--o{ ADDON_PRODUCT : "terhubung"

    USERS ||--o{ CASHIER_SHIFTS : "membuka"
    CASHIER_SHIFTS ||--o{ TRANSACTIONS : "mencatat"
    CASHIER_SHIFTS ||--o{ CASH_MOVEMENTS : "arus kas"
    TRANSACTIONS ||--o{ TRANSACTION_DETAILS : "item"
    CUSTOMERS ||--o{ TRANSACTIONS : "melakukan"
    CUSTOMERS ||--o{ CUSTOMER_POINT_HISTORIES : "riwayat poin"
```

---

## 2. Tabel SaaS Core (Global — Tanpa `tenant_id`)

### `plans`
Menyimpan daftar paket langganan.
- `id`, `name` (Starter/Pro/Enterprise), `slug` (unique)
- `price_monthly` (decimal), `price_yearly` (decimal, nullable)
- `max_users` (int), `max_products` (int, nullable)
- `features` (json — e.g. `{"inventory_hpp": true, "self_order": true, "loyalty": true, "telegram": true}`)
- `is_active` (boolean), `timestamps`

### `tenants`
Entitas utama setiap coffee shop.
- `id`, `plan_id` (FK `plans`), `name`, `slug` (unique, untuk URL self-order)
- `status` (`trial`, `active`, `suspended`, `expired`)
- `trial_ends_at` (timestamp, nullable), `expires_at` (timestamp, nullable)
- `owner_name`, `owner_phone`, `owner_email`
- `timestamps`, `softDeletes`

### `subscriptions`
Riwayat tagihan & pembayaran langganan tenant.
- `id`, `tenant_id` (FK `tenants`), `plan_id` (FK `plans`)
- `invoice_number` (unique), `amount` (decimal), `billing_cycle` (`monthly`, `yearly`)
- `status` (`pending`, `paid`, `failed`, `cancelled`)
- `starts_at`, `ends_at`, `paid_at` (timestamp, nullable)
- `payment_method`, `payment_reference` (nullable)
- `timestamps`

---

## 3. Tabel Operasional Tenant (WAJIB `tenant_id`)
> **Aturan Index**: Semua tabel di bawah ini wajib memiliki kolom `tenant_id` (FK `tenants.id`, cascadeOnDelete) dan index komposit dimulai dari `tenant_id`.

### A. Identitas & Pengaturan
- **`users`**: `id`, `tenant_id` (nullable untuk super_admin), `name`, `email` (unique), `password`, `pin` (nullable, untuk login cepat kasir), `role` (`super_admin`, `owner`, `manager`, `cashier`, `kitchen`), `is_active`, `softDeletes`, `timestamps`.
- **`settings`**: `id`, `tenant_id` (unique), `shop_name`, `shop_logo`, `shop_address`, `shop_phone`, `wifi_ssid`, `wifi_password`, `receipt_footer`, `receipt_qr_mode`, `tax_enabled`, `tax_rate`, `takeaway_fee`, `hpp_overhead_percent`, `is_online_order_active`, `autoprint_enabled`, `kitchen_printer_enabled`, `midtrans_is_production`, `midtrans_server_key` (encrypted), `midtrans_client_key` (encrypted), `telegram_bot_token` (encrypted), `telegram_chat_id`, `telegram_owner_chat_id`, `timestamps`.

### B. Katalog Menu & Add-on
- **`categories`**: `id`, `tenant_id`, `name`, `station` (`bar`, `kitchen`, `both`), `is_active`, `softDeletes`, `timestamps`.
- **`products`**: `id`, `tenant_id`, `category_id`, `name`, `barcode` (unique per tenant), `price`, `harga_beli` (HPP), `operational_cost`, `ai_pricing_data` (json, nullable), `image`, `is_active`, `softDeletes`, `timestamps`.
- **`addons`**: `id`, `tenant_id`, `ingredient_id` (nullable), `ingredient_qty` (decimal, nullable), `name`, `price`, `is_active`, `timestamps`.
- **`addon_product`**: `product_id`, `addon_id`.

### C. Inventory, Bahan Baku & Resep
- **`ingredients`**: `id`, `tenant_id`, `sku` (unique per tenant), `name`, `unit` (gr, ml, pcs), `stock` (decimal), `min_stock` (decimal), `cost_per_unit` (decimal), `is_prep` (boolean — apakah bahan setengah jadi), `timestamps`, `softDeletes`.
- **`product_ingredients`**: `id`, `tenant_id`, `product_id`, `ingredient_id`, `qty` (decimal), `timestamps`.
- **`ingredient_recipes`**: `id`, `tenant_id`, `parent_ingredient_id` (prep item), `child_ingredient_id` (bahan mentah), `qty` (decimal), `timestamps`.
- **`stock_mutations`**: `id`, `tenant_id`, `ingredient_id`, `user_id` (nullable), `type` (`in`, `out`, `adjustment`, `sale`, `prep`), `qty` (decimal), `stock_before`, `stock_after`, `reference_type`, `reference_id`, `notes`, `timestamps`.

### D. Shift Kasir & Arus Kas
- **`cashier_shifts`**: `id`, `tenant_id`, `user_id`, `opened_at`, `closed_at`, `opening_cash`, `expected_cash`, `actual_cash`, `cash_in_total`, `cash_out_total`, `difference`, `status` (`open`, `closed`), `notes`, `timestamps`.
- **`expense_categories`**: `id`, `tenant_id`, `name`, `timestamps`.
- **`cash_movements`**: `id`, `tenant_id`, `cashier_shift_id`, `expense_category_id` (nullable), `user_id`, `type` (`in`, `out`), `amount`, `description`, `timestamps`.

### E. Transaksi & Self-Order
- **`transactions`**: `id`, `tenant_id`, `cashier_shift_id` (nullable untuk self-order), `user_id` (nullable), `customer_id` (nullable), `invoice_number` (unique per tenant), `order_source` (`pos`, `self_order`), `order_type` (`dine_in`, `takeaway`), `table_number` (nullable), `subtotal`, `tax_amount`, `takeaway_fee`, `discount_amount`, `total_amount`, `payment_method` (`cash`, `qris`, `transfer`, `midtrans`), `payment_status` (`pending`, `paid`, `failed`, `refunded`), `status` (`pending`, `processing`, `completed`, `cancelled`), `snap_token` (nullable), `qris_url` (nullable), `cancelled_reason` (nullable), `cancelled_at` (nullable), `timestamps`.
- **`transaction_details`**: `id`, `tenant_id`, `transaction_id`, `product_id`, `product_name`, `qty`, `unit_price`, `cost_price` (HPP saat transaksi), `profit`, `addons_json` (json), `notes`, `timestamps`.

### F. CRM & Loyalti
- **`customers`**: `id`, `tenant_id`, `name`, `phone` (unique per tenant), `email` (nullable), `points_balance` (int), `timestamps`.
- **`customer_point_histories`**: `id`, `tenant_id`, `customer_id`, `transaction_id` (nullable), `type` (`earn`, `redeem`, `adjust`), `points` (int), `balance_after` (int), `description`, `timestamps`.
