# 01 — Product Requirements Document (PRD)
**Nama Produk**: Tak Kasirin POS  
**Kategori**: B2B SaaS — POS & Operasional Khusus Coffee Shop / F&B  
**Versi Dokumen**: 1.0  

---

## 1. Visi & Latar Belakang
Banyak coffee shop skala kecil hingga menengah kesulitan mengontrol margin (HPP) dan stok bahan baku karena aplikasi POS murah hanya mencatat penjualan, sementara aplikasi POS besar terlalu mahal atau rumit.

**Tak Kasirin POS** hadir sebagai SaaS POS yang sudah teruji di operasional coffee shop nyata — menggabungkan **kasir cepat**, **kontrol shift & arus kas**, **resep & HPP otomatis**, **self-order QRIS**, dan **laporan Telegram owner** dalam satu platform.

---

## 2. Target Pengguna (Personas)
1. **Super Admin (Pemilik SaaS)**: Mengelola daftar tenant (kafe), paket langganan, status aktif/suspend, dan onboarding klien baru.
2. **Owner Kafe**: Memantau omzet, profit/HPP, laporan Telegram harian, mengelola menu, resep, harga, dan staf.
3. **Kasir / Barista**: Menggunakan layar POS, buka/tutup shift, catat kas masuk/keluar, menerima pesanan self-order, cetak struk & tiket dapur/bar.
4. **Pelanggan Kafe (End-User)**: Memindai QR di meja/kasir untuk melihat menu, melakukan self-order, bayar via QRIS/Midtrans, dan mengumpulkan poin loyalti.

---

## 3. Paket Langganan (Pricing Tiers — Draft)
| Fitur | Starter | Pro (Recommended) | Enterprise / Multi-Outlet |
| :--- | :---: | :---: | :---: |
| POS Kasir + Shift & Arus Kas | ✅ | ✅ | ✅ |
| Manajemen Menu, Kategori & Add-on | ✅ | ✅ | ✅ |
| Laporan Penjualan & Export Excel | ✅ | ✅ | ✅ |
| Manajemen Bahan Baku, Resep & HPP Otomatis | ❌ | ✅ | ✅ |
| Prep Recipe & Mutasi Stok | ❌ | ✅ | ✅ |
| Self-Order & Integrasi QRIS/Midtrans | ❌ | ✅ | ✅ |
| Membership & Poin Loyalti | ❌ | ✅ | ✅ |
| Notifikasi Realtime Telegram Owner | ❌ | ✅ | ✅ |
| Jumlah User / Kasir | Maks 3 | Maks 15 | Unlimited |
| Jumlah Outlet | 1 | 1 | Multi-Outlet |

*(Feature gating dikontrol via tabel `plans` dan helper `tenant()->canUseFeature('...')`.)*

---

## 4. Ruang Lingkup Fitur (Scope)

### A. Marketing Landing Page (Aplikasi SaaS)
- Halaman publik utama (`tak-kasirin.com`) untuk akuisisi owner coffee shop.
- Section: Hero + CTA Demo/WhatsApp, Social Proof (dipakai di coffee shop aktif), Fitur Unggulan (POS, HPP/Resep, Self-Order, Telegram), Pricing Table, FAQ, dan Form Daftar Trial / Kontak WA.
- **Catatan**: Untuk fase 1, kita **tidak** menyediakan custom website/landing page untuk masing-masing coffee shop. Halaman publik per kafe hanya **Self-Order / Menu Digital** berbasis template standar.

### B. Super Admin Panel
- CRUD Tenant (buat kafe baru, set slug, pilih paket, set `expires_at`, suspend/aktifkan).
- Auto-provisioning: saat tenant dibuat, otomatis buat akun Owner + default `settings` + kategori contoh.
- Ringkasan metrik SaaS (jumlah tenant aktif, akan expired, total transaksi).

### C. Core Tenant Modules (Porting dari Sistem Existing)
1. **POS & Transaksi**:
   - Keranjang cepat, add-on produk, diskon, pajak (PB1/PPN), biaya takeaway.
   - Metode pembayaran: Cash, QRIS, Transfer, Midtrans Snap.
   - Pembatalan/void transaksi dengan alasan & audit trail.
   - Cetak struk & routing station (Bar / Kitchen).
2. **Shift Kasir & Arus Kas**:
   - Buka shift (modal awal), catat cash in / cash out berdasarkan kategori pengeluaran, tutup shift (hitung selisih kas).
3. **Inventory, Resep & HPP**:
   - Master bahan baku (`ingredients`) dengan SKU & satuan.
   - Resep produk (`product_ingredients`) & *prep recipe* (`ingredient_recipes`) untuk bahan setengah jadi.
   - Add-on terhubung ke bahan baku.
   - Potong stok otomatis saat transaksi selesai + pencatatan `stock_mutations`.
   - Kalkulasi HPP + overhead operasional & rekomendasi harga (AI pricing data).
4. **Self-Order (Per Tenant)**:
   - URL publik per kafe: `domain.com/order/{tenant_slug}` (atau subdomain `{tenant_slug}.domain.com`).
   - Pelanggan pilih menu, add-on, nomor meja/takeaway, bayar via QRIS/Midtrans, pesanan masuk ke layar kasir & dapur.
5. **CRM & Loyalti**:
   - Database customer per tenant, akumulasi & penukaran poin (`customer_point_histories`).
6. **Notifikasi & Pengaturan**:
   - Setting profil toko, logo, WiFi, QR struk, pajak, auto-print.
   - Integrasi Telegram Bot (notif pesanan masuk & ringkasan omzet ke owner).

---

## 5. Roadmap Bertahap
- **Phase 1 — Foundation & Marketing**: Setup Laravel 12 + Livewire 3, Landing Page SaaS, Auth, Multi-Tenant Core (`tenants`, `plans`, `BelongsToTenant`), Super Admin Panel.
- **Phase 2 — Core POS & Inventory**: Porting POS, Shift, Arus Kas, Produk/Kategori/Add-on, Bahan Baku, Resep & HPP.
- **Phase 3 — Self-Order & Integrations**: Porting Self-Order, Midtrans per tenant (encrypted), Telegram per tenant, Membership & Poin.
- **Phase 4 — Billing Automation & Scale**: Pembayaran langganan otomatis via Midtrans, onboarding self-serve, dan opsi multi-outlet.
