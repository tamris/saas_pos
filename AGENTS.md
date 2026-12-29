# AGENTS.md — Panduan Wajib untuk AI Agent

File ini adalah **sumber kebenaran utama (single source of truth)** untuk semua AI coding agent yang bekerja di repository **Tak Kasirin POS**.

## 1. Wajib Baca Sebelum Menulis Kode
Sebelum membuat fitur, migrasi, atau refactor, selalu rujuk dokumen berikut:
- **Kebutuhan Bisnis & Fitur**: `docs/01-PRD.md`
- **Arsitektur & Multi-Tenancy**: `docs/02-ARCHITECTURE.md`
- **Skema Database & Relasi**: `docs/03-DATABASE-DESIGN.md`
- **Panduan Porting Fitur**: `docs/04-MIGRATION-GUIDE.md`

---

## 2. Aturan Emas Multi-Tenancy (CRITICAL — JANGAN DILANGGAR)
Aplikasi ini menggunakan **Single-Database Multi-Tenancy** (`tenant_id`). Kebocoran data antar kafe adalah bug paling fatal.

1. **Wajib Trait `BelongsToTenant`**:
   - Setiap model operasional (`Product`, `Category`, `Transaction`, `Ingredient`, `CashierShift`, `Customer`, `Setting`, dll.) **WAJIB** menggunakan trait `App\Models\Concerns\BelongsToTenant`.
   - Trait ini otomatis menambahkan Global Scope `where('tenant_id', current_tenant_id())` dan otomatis mengisi `tenant_id` saat `creating`.
2. **Dilarang Query Raw Tanpa `tenant_id`**:
   - Jika menggunakan `DB::table(...)`, **WAJIB** menyertakan `->where('tenant_id', ...)` secara eksplisit.
3. **Validasi Unik Harus Scoped per Tenant**:
   - Jangan gunakan `unique:products,barcode` secara global.
   - Selalu gunakan `Rule::unique('products', 'barcode')->where('tenant_id', $tenantId)`.
4. **Route Model Binding Aman**:
   - Pastikan middleware `IdentifyTenant` / `EnsureTenantScope` selalu aktif pada semua route dashboard tenant dan self-order agar ID dari tenant lain mengembalikan `404`.
5. **Tidak Boleh Ada Hardcode Branding**:
   - Dilarang menulis nama kafe spesifik, logo statis, atau credential Midtrans/Telegram di `.env` untuk transaksi tenant. Semua ambil dari tabel `tenants` / `settings` milik tenant aktif.

---

## 3. Konvensi Kode & Arsitektur
- **Stack**: Laravel 12 + Livewire 3 + Tailwind CSS.
- **Struktur Business Logic**:
  - Jangan taruh logika bisnis berat (hitung HPP, potong stok bahan baku, hitung poin loyalti, proses checkout) di dalam Livewire Component atau Controller.
  - Pindahkan ke `app/Services/` atau `app/Actions/` (misal: `CheckoutService`, `InventoryDeductionService`, `HppCalculatorService`).
- **Database & Migration**:
  - Setiap tabel operasional wajib memiliki `foreignId('tenant_id')->constrained()->cascadeOnDelete()` dan composite index yang diawali `tenant_id` (misal: `['tenant_id', 'created_at']`).
  - Semua credential sensitif per tenant (`midtrans_server_key`, `telegram_bot_token`) wajib menggunakan cast `'encrypted'` di Model.
- **Testing**:
  - Setiap fitur baru wajib memiliki minimal 1 test isolasi tenant (memastikan Tenant A tidak bisa melihat/mengubah data Tenant B).

---

## 4. Batasan Scope
- Fokus fase awal adalah **Landing Page SaaS**, **Super Admin**, **Auth & Onboarding Tenant**, dan **Core POS + Inventory + HPP + Self-Order**.
- **Jangan** membuat custom landing page per coffee shop; halaman publik untuk coffee shop di fase awal hanya **Menu Digital / Self-Order** berbasis template standar.
