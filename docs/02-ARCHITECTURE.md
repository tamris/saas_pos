# 02 — Technical Architecture
**Tak Kasirin POS** — Laravel 12 + Livewire 3 + Single-Database Multi-Tenant

---

## 1. Pola Multi-Tenancy: Single Database + `tenant_id`
Semua tenant berada dalam 1 database yang sama dan dipisahkan secara logis menggunakan kolom `tenant_id`.

### Mekanisme Isolasi Data
1. **Tenant Context (`App\Support\TenantContext`)**:
   - Singleton service yang menyimpan instance `Tenant` aktif selama siklus hidup request.
   - Helper global: `current_tenant(): ?Tenant` dan `current_tenant_id(): ?int`.
2. **Trait `BelongsToTenant` (`App\Models\Concerns\BelongsToTenant`)**:
   - Dipasang di **semua** model operasional.
   - **Global Scope (`TenantScope`)**: Otomatis menambahkan `WHERE tenant_id = ?` pada setiap query Eloquent saat context tenant aktif.
   - **Auto-Fill `creating`**: Otomatis mengisi `$model->tenant_id = current_tenant_id()` saat insert data baru.
   - **Relasi**: Menyediakan `public function tenant(): BelongsTo`.

```php
// Contoh penggunaan di Model
class Product extends Model
{
    use BelongsToTenant, SoftDeletes;
}
```

---

## 2. Strategi Routing & Identifikasi Tenant

| Area | URL Pattern | Cara Identifikasi Tenant | Middleware |
| :--- | :--- | :--- | :--- |
| **Landing Page SaaS** | `/` , `/pricing`, `/register` | Tidak ada tenant | `web` |
| **Super Admin** | `/admin/*` | Tidak ada tenant (bypass scope) | `web`, `auth:admin` |
| **Dashboard & POS Tenant** | `/app/*` | Dari `auth()->user()->tenant_id` | `web`, `auth`, `tenant.auth`, `tenant.active` |
| **Self-Order Publik** | `/order/{tenant:slug}/*` | Dari parameter route `{tenant:slug}` | `web`, `tenant.slug`, `tenant.active` |
| **Webhook Midtrans** | `/api/webhooks/midtrans/{tenant:slug}` | Dari parameter `{tenant:slug}` | `api`, `tenant.slug` |

> **Catatan**: Menggunakan path `/app/*` dan `/order/{slug}` di Fase 1 jauh lebih mudah di-deploy (tidak perlu wildcard SSL DNS langsung). Migrasi ke subdomain `{slug}.domain.com` bisa ditambahkan di Fase 4 tanpa mengubah logika `TenantContext`.

---

## 3. Keamanan & Isolasi Credential per Tenant
Pada sistem single-tenant sebelumnya, credential Midtrans dan Telegram berada di `.env`. Pada SaaS ini:
- Setiap tenant menyimpan credential masing-masing di tabel `settings` (kolom `midtrans_server_key`, `midtrans_client_key`, `telegram_bot_token`, `telegram_chat_id`, `telegram_owner_chat_id`).
- Semua field rahasia **wajib** dienkripsi di level aplikasi menggunakan Laravel Encrypted Cast (`'encrypted'`).
- Saat memproses Midtrans Snap/QRIS atau verifikasi webhook signature, service harus membaca `server_key` milik **tenant tersebut**, bukan `config('midtrans.server_key')`.

---

## 4. Roles & Permissions (RBAC)
Dua level autentikasi terpisah:
1. **Super Admin** (guard/tabel terpisah atau flag `is_super_admin` dengan middleware ketat):
   - Hanya bisa mengakses `/admin/*`.
2. **Tenant Users** (terikat `tenant_id`):
   - `owner`: Akses penuh ke semua modul kafe, laporan profit/HPP, setting integrasi, manajemen staf.
   - `manager`: Akses operasional, stok, laporan harian (tanpa ubah billing/hapus akun).
   - `cashier`: Akses POS, shift kasir, arus kas, cetak struk (login cepat mendukung PIN).
   - `kitchen`: Akses tampilan pesanan dapur/bar (station view).

---

## 5. Subscription & Feature Gating
- Middleware `EnsureTenantActive` (`tenant.active`) memeriksa:
  - `tenant->status === 'active'`
  - `tenant->expires_at === null || tenant->expires_at->isFuture()`
  - Jika expired, arahkan ke halaman *Subscription Expired* (read-only / info perpanjangan), jangan hapus data.
- Feature gating dicek melalui `Plan` JSON features (`$tenant->hasFeature('inventory_hpp')`, `$tenant->hasFeature('self_order')`).

---

## 6. Struktur Folder Aplikasi yang Disarankan
```text
app/
├── Actions/          # Single-purpose actions (e.g. ProvisionNewTenantAction)
├── Http/
│   ├── Controllers/  # Webhook, Export, Print
│   └── Middleware/   # IdentifyTenantFromAuth, IdentifyTenantFromSlug, EnsureTenantActive
├── Livewire/
│   ├── Marketing/    # Landing page components
│   ├── SuperAdmin/   # Tenant & Plan management
│   ├── Pos/          # Layar kasir & shift
│   ├── Inventory/    # Bahan baku, resep, mutasi stok
│   ├── SelfOrder/    # Halaman order pelanggan
│   └── Settings/     # Pengaturan toko & integrasi
├── Models/
│   └── Concerns/     # BelongsToTenant, TenantScope
└── Services/         # CheckoutService, InventoryService, HppService, MidtransTenantService, TelegramTenantService
```
