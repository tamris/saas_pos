# Tak Kasirin POS

**Tak Kasirin POS** adalah platform **SaaS Point of Sale (POS) & Operasional Khusus Coffee Shop / F&B** berbasis **Laravel 12 + Livewire 3 + Tailwind CSS** dengan arsitektur **Single-Database Multi-Tenant**.

Dibangun dari sistem operasional yang sudah teruji berjalan harian di coffee shop, mencakup kasir & shift, resep & HPP otomatis, stok bahan baku, self-order QRIS/Midtrans, loyalti pelanggan, hingga laporan realtime Telegram.

---

## Tech Stack
- **Backend**: PHP 8.2+, Laravel 12, Laravel Sanctum
- **Frontend**: Livewire 3, Tailwind CSS, Alpine.js, Vite
- **Database**: MySQL 8 / MariaDB (Single-DB Multi-Tenant dengan `tenant_id`)
- **Integrasi**: Midtrans (QRIS/Snap), Telegram Bot API, Maatwebsite Excel, Barcode Generator

---

## Dokumentasi (Baca Sebelum Coding)
Struktur dokumentasi ini dirancang agar mudah dibaca oleh developer maupun AI Agent:

1. [AGENTS.md](./AGENTS.md) — **WAJIB DIBACA AI AGENT**: Aturan main, standar kode, dan larangan keras terkait isolasi data multi-tenant.
2. [docs/01-PRD.md](./docs/01-PRD.md) — Product Requirements Document, paket harga (tiering), fitur inti, dan roadmap.
3. [docs/02-ARCHITECTURE.md](./docs/02-ARCHITECTURE.md) — Arsitektur multi-tenant, routing, RBAC, dan enkripsi credential per tenant.
4. [docs/03-DATABASE-DESIGN.md](./docs/03-DATABASE-DESIGN.md) — ERD dan skema lengkap tabel SaaS + operasional.
5. [docs/04-MIGRATION-GUIDE.md](./docs/04-MIGRATION-GUIDE.md) — Panduan port/migrasi fitur dari codebase single-tenant (`noli_coffee`) ke SaaS ini.

---

## Status Repository
Repository ini saat ini berisi **fondasi dokumentasi & arsitektur (Spec-First)**.

### Langkah Setup Awal (Setelah Clone)
```bash
# Inisialisasi Laravel 12 di dalam folder ini (atau install via composer)
composer create-project laravel/laravel:^12.0 temp_laravel
# Pindahkan file framework lalu hapus temp_laravel, atau mulai dari template Laravel 12

cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install && npm run dev
```
