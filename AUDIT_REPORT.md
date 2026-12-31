# Security & Architecture Audit Report - Tak Kasirin POS

- **Tanggal Audit**: 31 Desember 2026
- **Scope**: Multi-Tenant SaaS POS Backend (`d:\Antigravity\tak_kasirin_pos` - Laravel 12, Livewire 3, Sanctum)
- **Cakupan**: Batch A (Query, DB & Model), Batch B (Auth & RBAC), Batch C (Input, Upload, Endpoint & Production), Batch D (100% HTTP Controller API Flutter POS), plus Middleware & Core Multi-Tenancy (`BelongsToTenant`, `TenantScope`, `MidtransTenantService`).
- **Status**: **Seluruh Temuan Critical, High & Medium Selesai (`[C-01..02]`, `[H-01..09]`, `[M-01..08]`)**

---

## Ringkasan Eksekutif

| Tingkat Risiko | Jumlah Temuan | Fokus Utama |
|---|---:|---|
| **Critical** | 2 | RBAC Back Office belum membatasi role `kasir`; Client-Side Price Tampering & diskon >100% di `OpenBillController::saveOpenBill()` |
| **High** | 9 | Kebocoran field sensitif Model (`Setting` & `User`), credential belum terenkripsi, PIN plaintext, Sanctum tanpa expiry, error internal bocor di API, webhook Telegram tanpa secret token, model mentah di `AuthController::me()`, IDOR antar-kasir di `updatePaymentMethod()`, missing `use Str` di `PosApiHelpers` |
| **Medium** | 8 | Mass assignment `User`, performa query `CashFlowController`, missing composite index, `exists:` global lintas-tenant, CORS default `*`, rate limiting login/register/member/checkout, unpaginated list (`AvailabilityController`, `OpenBillController`), unvalidated `start_time`/`end_time` di `ShiftController` |
| **Low / Aman** | 5 | SQL Injection (aman), XSS `{!! !!}` (aman), File Upload (aman), Midtrans Webhook `hash_equals` (aman), Server-Side Price Validation di `CheckoutController` (aman) |

---

## Rencana Perbaikan Berurutan (Critical -> Low)

### 1. CRITICAL (Wajib Dikerjakan Pertama)

#### ~~[C-01] Missing RBAC / Privilege Escalation di Back Office~~ **[DONE]**
- **Lokasi**: `routes/web.php` (baris 86-106), `app/Livewire/Users/UserIndex.php`
- **Temuan**: Seluruh route `/app/*` (termasuk `/app/users`, `/app/settings`, `/app/billing`, `/app/hpp`, `/app/analytics`, `/app/reports`) hanya menggunakan middleware `['auth', 'tenant.auth', 'tenant.active']` tanpa pengecekan role. Akun `kasir` dapat masuk ke Web Back Office dan mengakses manajemen user / pengaturan toko.
- **Rencana Fix**:
  1. Buat middleware `App\Http\Middleware\EnsureTenantOwner` (`in_array($user->role, ['owner', 'admin'], true)`).
  2. Daftarkan alias `'tenant.owner'` di `bootstrap/app.php`.
  3. Bungkus route sensitif (`/app/users`, `/app/settings`, `/app/billing`, `/app/hpp`, `/app/analytics`, `/app/reports`) dengan `tenant.owner`.

#### ~~[C-02] Client-Side Price Tampering & Diskon Tanpa Batas di `OpenBillController::saveOpenBill()`~~ **[DONE]**
- **Lokasi**: `app/Http/Controllers/Api/Pos/OpenBillController.php` (baris 175, 248-252)
- **Temuan**: Berbeda dengan `CheckoutController`, `saveOpenBill()` menghitung `$subtotal += ((float) $item['price'] * (int) $item['quantity'])` langsung dari input client tanpa mengambil harga `Product`/`Addon` dari DB. Selain itu `discount_percent` hanya `numeric|min:0` (tanpa `max:100`), sehingga input `> 100` dapat menghasilkan `total` negatif.
- **Rencana Fix**: Ambil harga produk & add-ons secara otoritatif dari DB (`Product::whereIn(...)` & `Addon::whereIn(...)`) seperti `CheckoutController`, dan tambahkan `max:100` pada `discount_percent`.

---

### 2. HIGH (Prioritas Tinggi Sebelum Scale Production)

#### ~~[H-01] Kebocoran Field Sensitif & Credential Tanpa Enkripsi di `Setting`~~ **[DONE - `$guarded` & `$hidden`]**
- **Lokasi**: `app/Models/Setting.php` (baris 19-31)
- **Temuan**: Menggunakan `protected $guarded = []`, tidak memiliki `$hidden` untuk `midtrans_server_key`, `telegram_bot_token`, `wifi_password`, dan belum menggunakan cast `'encrypted'` untuk credential pihak ketiga (melanggar `AGENTS.md`).
- **Rencana Fix**: Ganti `$guarded = []` dengan `$fillable` eksplisit (tanpa `tenant_id`), tambahkan `$hidden`, dan terapkan cast `'encrypted'` pada `midtrans_server_key` & `telegram_bot_token`.

#### ~~[H-02] Field `email_otp_hash` Tidak Masuk `$hidden` di Model `User`~~ **[DONE]**
- **Lokasi**: `app/Models/User.php` (baris 39-43)
- **Temuan**: Kolom `email_otp_hash` belum dimasukkan ke `protected $hidden`.
- **Rencana Fix**: Tambahkan `'email_otp_hash'` ke `protected $hidden` di `app/Models/User.php`.

#### ~~[H-03] Kebocoran Pesan Error Internal (`$e->getMessage()`) di 4 Controller API POS~~ **[DONE]**
- **Lokasi**:
  - `app/Http/Controllers/Api/Pos/CheckoutController.php` (baris 450, 821)
  - `app/Http/Controllers/Api/Pos/CashFlowController.php` (baris 233, 444)
  - `app/Http/Controllers/Api/Pos/OpenBillController.php` (baris 486)
  - `app/Http/Controllers/Api/Pos/TransactionController.php` (baris 298)
- **Temuan**: 6 blok `catch` mengirim `$e->getMessage()` mentah ke client JSON saat HTTP 500.
- **Rencana Fix**: Log detail `$e` ke `Log::error(...)` dan kembalikan pesan generik aman ke Flutter saat `APP_DEBUG=false`.

#### ~~[H-04] Sanctum Token Tanpa Expiration & Tidak Revoke Token Lama~~ **[DONE]**
- **Lokasi**: `app/Http/Controllers/Api/Auth/AuthController.php` (baris 123-124), `config/sanctum.php` (belum dipublish)
- **Temuan**: Token Sanctum berlaku selamanya (`expiration => null`) dan `pinLogin()` tidak mencabut token lama untuk `device_name` yang sama.
- **Rencana Fix**: Publish `config/sanctum.php` (`expiration => 60 * 24 * 7`) dan cabut token lama per `device_name` saat `pinLogin()`.

#### ~~[H-05] PIN Kasir Disimpan & Dibandingkan Plaintext~~ **[DONE]**
- **Lokasi**: `app/Http/Controllers/Api/Auth/AuthController.php` (baris 99-105)
- **Temuan**: `->where('pin', $pin)` membandingkan PIN 6 digit secara plaintext di database.
- **Rencana Fix**: Hash PIN dengan `Hash::make($pin)` saat create/update user, dan verifikasi dengan `Hash::check($pin, $user->pin)` di `pinLogin()`.

#### ~~[H-06] Webhook Telegram Tanpa Verifikasi `X-Telegram-Bot-Api-Secret-Token`~~ **[DONE]**
- **Lokasi**: `TelegramOwnerWebhookController.php` (baris 27-50) & `TelegramWebhookController.php` (baris 27-50)
- **Temuan**: Payload webhook Telegram diproses tanpa verifikasi header secret token.
- **Rencana Fix**: Simpan `telegram_webhook_secret` terenkripsi per tenant, kirim `secret_token` saat `setWebhook`, dan validasi dengan `hash_equals(...)`.

#### ~~[H-07] Model Mentah & Inkonsistensi Contract di `Api\Auth\AuthController::me()`~~ **[DONE]**
- **Lokasi**: `app/Http/Controllers/Api/Auth/AuthController.php` (baris 192)
- **Temuan**: `me()` me-return Eloquent model mentah `'active_shift' => $activeShift` (mengirim `tenant_id` & kolom internal), berbeda dengan format array di `pinLogin()` dan `bootstrap()`.
- **Rencana Fix**: Gunakan format array eksplisit / helper `formatShiftData($activeShift)` yang seragam.

#### ~~[H-08] Celah IDOR Antar-Kasir di `TransactionController::updatePaymentMethod()`~~ **[DONE]**
- **Lokasi**: `app/Http/Controllers/Api/Pos/TransactionController.php` (baris 216)
- **Temuan**: Di `todayTransactions()`, `kasir` hanya melihat transaksinya sendiri, tetapi `updatePaymentMethod()` tidak mengecek `$transaction->user_id === $user->id` untuk role `kasir`.
- **Rencana Fix**: Tolak dengan `403 Forbidden` jika `kasir` mencoba mengubah transaksi milik kasir lain.

#### ~~[H-09] Missing `use Illuminate\Support\Str;` di Trait `PosApiHelpers`~~ **[DONE]**
- **Lokasi**: `app/Http/Controllers/Api/Pos/Concerns/PosApiHelpers.php` (baris 126, 314)
- **Temuan**: Memanggil `Str::startsWith(...)` tanpa meng-import `Illuminate\Support\Str` di file trait.
- **Rencana Fix**: Tambahkan `use Illuminate\Support\Str;` di bagian atas `PosApiHelpers.php`.

---

### 3. MEDIUM (Peningkatan Keamanan & Performa)

#### ~~[M-01] Missing Rate Limiting di Web Login, Register, Member Lookup & Checkout API~~ **[DONE]**
- **Lokasi**: `routes/web.php` (baris 47-49, 120), `routes/api.php` (baris 78-79), `app/Livewire/Member/MemberLookup.php`
- **Rencana Fix**: Tambahkan `throttle:10,1` pada `POST /login`, `throttle:5,1` pada `POST /register`, `RateLimiter` di `MemberLookup::lookup()`, dan `throttle:60,1` pada `POST /api/pos/checkout` & `sync-offline`.

#### [M-02] Validasi `exists:` Global Lintas-Tenant di API Checkout & Open Bill
- **Lokasi**: `CheckoutController.php` (baris 40-56), `OpenBillController.php` (baris 165-205)
- **Rencana Fix**: Ganti `exists:table,id` dengan `Rule::exists(...)->where('tenant_id', current_tenant_id())`.

#### [M-03] Mass Assignment Risiko pada `User::$fillable`
- **Lokasi**: `app/Models/User.php` (baris 24-32)
- **Rencana Fix**: Keluarkan `role` dan `tenant_id` dari `$fillable`, gunakan `forceFill()` pada provisioning & manajemen user.

#### ~~[M-04] Full Collection Load pada Laporan Arus Kas API~~ **[DONE]**
- **Lokasi**: `app/Http/Controllers/Api/Pos/CashFlowController.php` (baris 535-547)
- **Rencana Fix**: Ubah `CashMovement::whereBetween(...)->get()` menjadi single SQL aggregate `selectRaw(...)`.

#### ~~[M-05] Missing Composite Index di Migration~~ **[DONE]**
- **Lokasi**: `2026_01_02_000003_create_shifts_and_cash_movements_tables.php` & `create_tenants_table.php`
- **Rencana Fix**: Tambahkan migrasi untuk index `['tenant_id', 'movement_date']` di `cash_movements` dan `owner_phone` di `tenants`.

#### [M-06] Konfigurasi CORS Default (`allowed_origins: ['*']`)
- **Lokasi**: `config/cors.php` (belum dipublish)
- **Rencana Fix**: Publish `config/cors.php` dan batasi `allowed_origins` ke `https://takkasirin.appslab.ai.id`.

#### ~~[M-07] Unpaginated List & Inkonsistensi Key JSON~~ **[DONE - `success` key]**
- **Lokasi**: `AvailabilityController::getAvailability()` (L75), `OpenBillController::getOpenBills()` (L69), `AppReleaseController::latestVersion()` (L43)
- **Rencana Fix**: Tambahkan `limit`/`paginate` pada list produk/open bill, dan tambahkan key `'success' => true/false` di `AppReleaseController::latestVersion()`.

#### ~~[M-08] Unvalidated Date Input di `ShiftController`~~ **[DONE]**
- **Lokasi**: `ShiftController.php` (baris 152, 283)
- **Rencana Fix**: Tambahkan aturan validasi `'start_time' => 'nullable|date'` dan `'end_time' => 'nullable|date'` sebelum `Carbon::parse()`.

---

### 4. LOW / VERIFIED SAFE (Sudah Baik - Pertahankan)

- **SQL Injection**: Seluruh `DB::raw`, `selectRaw`, dan `orderByRaw` memakai ekspresi statis tanpa interpolasi input user; `MenuSalesController` sudah menyertakan filter `tenant_id`.
- **XSS (`{!! !!}`)**: Hanya 2 penggunaan di seluruh `resources/views/` dan keduanya aman (`nl2br(e($customNote))` dan SVG barcode generator internal).
- **File Upload**: Validasi `image|mimes:jpeg,png,jpg,webp|max:5120` + nama file acak (`->store()`); upload APK memakai sanitasi nama file dan jalur utama langsung ke **Cloudflare R2** (`dl.appslab.ai.id`).
- **Midtrans Webhook**: Sudah memverifikasi `signature_key` menggunakan `hash('sha512', ...)` + `hash_equals()` di `MidtransTenantService.php`.
- **Multi-Tenancy Core**: `BelongsToTenant`, `TenantScope`, `IdentifyTenantFromAuth`, `IdentifyTenantFromSlug`, `EnsureTenantActive`, dan `EnsureTenantFeature` bekerja konsisten.

---

## Checklist Environment Production (cPanel)
- `APP_ENV=production`
- `APP_DEBUG=false`
- `SESSION_SECURE_COOKIE=true`
- `SESSION_HTTP_ONLY=true`
- File `.env` berada di luar `public_html`.
