# 04 — Migration Guide (Dari `noli_coffee` ke `tak_kasirin_pos`)

Dokumen ini memandu proses porting fitur dari codebase single-tenant (`noli_coffee`) ke arsitektur SaaS multi-tenant (`tak_kasirin_pos`) secara bersih dan aman.

---

## 1. Prinsip Porting
- **Jangan copy-paste mentah** seluruh repo `noli_coffee`. Bangun fresh Laravel 12 di `tak_kasirin_pos`, lalu pindahkan modul per fase.
- **Setiap modul yang dipindahkan** wajib melewati 3 cek:
  1. Sudah pakai `BelongsToTenant` + `tenant_id` di migration & model.
  2. Sudah bebas dari hardcode nama/logo "Noli Coffee" dan bebas dari credential `.env` global untuk Midtrans/Telegram.
  3. Sudah ada minimal 1 feature test isolasi tenant (Tenant A tidak bisa akses data Tenant B).

---

## 2. Checklist Urutan Porting

### Tahap 1: Pondasi SaaS (Baru)
- [x] Install Laravel 12 + Livewire 3 + Tailwind CSS + Sanctum.
- [x] Buat migrasi & model `Plan`, `Tenant`, `Subscription`.
- [x] Buat `TenantContext`, `TenantScope`, dan trait `BelongsToTenant`.
- [x] Buat middleware `IdentifyTenantFromAuth`, `IdentifyTenantFromSlug`, `EnsureTenantActive`.
- [x] Buat **Landing Page SaaS** (`/`).
- [x] Buat **Super Admin Panel** (`/admin`) + `ProvisionNewTenantAction`.

### Tahap 2: Core POS & Shift (Porting)
- [x] Porting `Setting`, `Category`, `Product`, `Addon`, `addon_product`.
- [x] Porting `CashierShift`, `ExpenseCategory`, `CashMovement`.
- [x] Porting `Transaction`, `TransactionDetail`, layar POS Livewire, dan cetak struk/tiket station.

### Tahap 3: Inventory, Resep & HPP (Porting)
- [x] Porting `Ingredient`, `ProductIngredient`, `IngredientRecipe`, `StockMutation`.
- [x] Pastikan pengurangan stok & kalkulasi HPP dibungkus dalam Service class (`InventoryService`, `HppService`) yang ter-scope per `tenant_id`.

### Tahap 4: Self-Order, Loyalti & Integrasi (Porting)
- [x] Porting halaman Self-Order dengan route `/order/{tenant:slug}`.
- [x] Refactor Midtrans Service agar membaca `midtrans_server_key` & `midtrans_client_key` dari `settings` tenant (terenkripsi).
- [x] Refactor Telegram Service agar membaca `telegram_bot_token` & `chat_id` dari `settings` tenant.
- [x] Porting `Customer` & `CustomerPointHistory`.

---

## 3. Strategi Migrasi 2 Kafe Existing (Opsional di Akhir)
- Kafe ke-3 dst langsung di-onboard di `tak_kasirin_pos`.
- Setelah `tak_kasirin_pos` stabil di produksi, 2 kafe lama bisa:
  - **Opsi A (Paling Bersih)**: Mulai periode baru di `tak_kasirin_pos` dengan hanya import master data (`categories`, `products`, `ingredients`, `product_ingredients`, `customers`).
  - **Opsi B (Full History)**: Buat Artisan command `app:import-legacy-tenant` untuk migrasi semua tabel beserta riwayat transaksi dengan mapping ID baru + `tenant_id`.
