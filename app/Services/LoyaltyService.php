<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerPointHistory;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class LoyaltyService
{
    /**
     * Normalisasi & validasi nomor telepon ke format digit standar (08xxx).
     * Mengembalikan string kosong '' jika input bukan nomor telepon valid.
     */
    public static function normalizePhone(?string $phone): string
    {
        if (empty($phone)) {
            return '';
        }

        $digits = preg_replace('/\D/', '', trim($phone));
        if (empty($digits)) {
            return '';
        }

        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '0' . $digits;
        }

        if (!preg_match('/^0[0-9]{7,16}$/', $digits)) {
            return '';
        }

        return $digits;
    }

    /**
     * Masking nama member untuk halaman publik tanpa autentikasi (contoh: "Budi Santoso" -> "Bu** Sa*****")
     */
    public static function maskName(?string $name): string
    {
        $clean = trim((string) $name);
        if ($clean === '' || strtolower($clean) === 'pelanggan') {
            return 'Member';
        }

        $parts = preg_split('/\s+/', $clean) ?: [];
        $masked = array_map(function (string $word) {
            $len = mb_strlen($word);
            if ($len <= 1) {
                return $word . '*';
            }
            if ($len <= 3) {
                return mb_substr($word, 0, 1) . str_repeat('*', $len - 1);
            }
            return mb_substr($word, 0, 2) . str_repeat('*', min(5, $len - 2));
        }, $parts);

        return implode(' ', $masked);
    }

    /**
     * Masking nomor telepon untuk halaman publik (contoh: "081234567890" -> "0812****7890")
     */
    public static function maskPhone(?string $phone): string
    {
        $clean = trim((string) $phone);
        $len = strlen($clean);
        if ($len <= 6) {
            return str_repeat('*', $len);
        }

        $prefix = substr($clean, 0, 4);
        $suffix = substr($clean, -3);
        return $prefix . str_repeat('*', max(3, $len - 7)) . $suffix;
    }

    /**
     * Masking nomor invoice di halaman publik agar tidak mengekspos urutan struk penuh
     */
    public static function maskInvoice(?string $invoice): string
    {
        $clean = trim((string) $invoice);
        if ($clean === '') {
            return '-';
        }
        $parts = explode('-', $clean);
        if (count($parts) >= 3) {
            $last = array_pop($parts);
            $maskedLast = strlen($last) > 1 ? str_repeat('*', strlen($last) - 1) . substr($last, -1) : '*';
            return implode('-', $parts) . '-' . $maskedLast;
        }

        return strlen($clean) > 4 ? substr($clean, 0, 4) . '***' : '***';
    }

    /**
     * Dapatkan instance pengaturan cafe
     */
    public static function getSetting(): Setting
    {
        return Setting::first() ?? new Setting([
            'point_enabled' => true,
            'point_spend_per_point' => 10000,
            'point_exchange_rate' => 1000,
            'point_min_redeem' => 5,
        ]);
    }

    /**
     * Hitung poin yang didapatkan dari nominal belanja bersih
     */
    public static function calculateEarnedPoints(float $netAmount, ?Setting $setting = null): int
    {
        $setting = $setting ?? self::getSetting();

        if (!($setting->point_enabled ?? true) || $netAmount <= 0) {
            return 0;
        }

        $spendPerPoint = max(1, (int) ($setting->point_spend_per_point ?? 10000));
        return (int) floor($netAmount / $spendPerPoint);
    }

    /**
     * Hitung nilai rupiah dari sejumlah poin
     */
    public static function calculatePointValue(int $points, ?Setting $setting = null): float
    {
        if ($points <= 0) {
            return 0.0;
        }

        $setting = $setting ?? self::getSetting();
        $exchangeRate = max(1, (int) ($setting->point_exchange_rate ?? 1000));

        return (float) ($points * $exchangeRate);
    }

    /**
     * Cari atau buat pelanggan baru berdasarkan nomor telepon (Atomic & Aman dari Overwrite Nama Member).
     * Secara default, nama member lama yang sudah punya nama asli TIDAK akan ditimpa.
     */
    public static function findOrCreateCustomer(string $phone, ?string $name = null, bool $allowNameOverwrite = false): Customer
    {
        $normalized = self::normalizePhone($phone);
        if ($normalized === '') {
            throw new \InvalidArgumentException('Format nomor WhatsApp tidak valid.');
        }

        $cleanName = !empty($name) ? trim($name) : null;

        $customer = Customer::firstOrCreate(
            ['phone' => $normalized],
            ['name' => $cleanName ?: 'Pelanggan']
        );

        if ($cleanName) {
            $isDefaultName = empty($customer->name) || $customer->name === 'Pelanggan';
            if (($isDefaultName || $allowNameOverwrite) && $customer->name !== $cleanName) {
                $customer->update(['name' => $cleanName]);
            }
        }

        return $customer->fresh() ?? $customer;
    }

    /**
     * Tambahkan poin ke saldo customer dengan pencatatan mutasi & jejak audit (Atomic Row Locking)
     */
    public static function addPoints(
        Customer $customer,
        int $points,
        ?Transaction $transaction = null,
        string $description = 'Poin dari belanja'
    ): CustomerPointHistory {
        if ($points <= 0) {
            throw new \InvalidArgumentException('Jumlah poin yang ditambahkan harus lebih dari 0.');
        }

        return DB::transaction(function () use ($customer, $points, $transaction, $description) {
            $lockedCustomer = Customer::where('id', $customer->id)->lockForUpdate()->first();
            if (!$lockedCustomer) {
                throw new \Exception('Data customer tidak ditemukan.');
            }

            $lockedCustomer->increment('points_balance', $points);
            $lockedCustomer->refresh();
            $customer->points_balance = $lockedCustomer->points_balance;

            return CustomerPointHistory::create([
                'customer_id' => $lockedCustomer->id,
                'transaction_id' => $transaction?->id,
                'user_id' => auth()->id(),
                'type' => 'earn',
                'points' => $points,
                'balance_after' => $lockedCustomer->points_balance,
                'description' => $description,
                'ip_address' => request()?->ip(),
            ]);
        });
    }

    /**
     * Tukar / gunakan poin customer dengan pencatatan mutasi & jejak audit (Atomic Row Locking)
     */
    public static function redeemPoints(
        Customer $customer,
        int $points,
        ?Transaction $transaction = null,
        string $description = 'Tukar poin untuk potongan belanja'
    ): CustomerPointHistory {
        if ($points <= 0) {
            throw new \InvalidArgumentException('Jumlah penukaran poin harus lebih dari 0.');
        }

        return DB::transaction(function () use ($customer, $points, $transaction, $description) {
            $lockedCustomer = Customer::where('id', $customer->id)->lockForUpdate()->first();
            if (!$lockedCustomer || $lockedCustomer->points_balance < $points) {
                throw new \Exception('Saldo poin tidak mencukupi.');
            }

            $lockedCustomer->decrement('points_balance', $points);
            $lockedCustomer->refresh();
            $customer->points_balance = $lockedCustomer->points_balance;

            return CustomerPointHistory::create([
                'customer_id' => $lockedCustomer->id,
                'transaction_id' => $transaction?->id,
                'user_id' => auth()->id(),
                'type' => 'redeem',
                'points' => -$points,
                'balance_after' => $lockedCustomer->points_balance,
                'description' => $description,
                'ip_address' => request()?->ip(),
            ]);
        });
    }

    /**
     * Batalkan / balikkan mutasi poin dan hanguskan claim_token saat transaksi di-void (Idempotent & Atomic)
     */
    public static function reverseTransactionPoints(Transaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $lockedTx = Transaction::where('id', $transaction->id)->lockForUpdate()->first();
            if (!$lockedTx) {
                return;
            }

            // Hanguskan token QR klaim agar struk void tidak pernah bisa diklaim
            if ($lockedTx->claim_token !== null) {
                $lockedTx->claim_token = null;
                $lockedTx->save();
                $transaction->claim_token = null;
            }

            if (!$lockedTx->customer_id) {
                return;
            }

            $lockedCustomer = Customer::where('id', $lockedTx->customer_id)->lockForUpdate()->first();
            if (!$lockedCustomer) {
                return;
            }

            // 1. Kembalikan (refund) poin yang sempat ditukar pelanggan pada transaksi yang dibatalkan
            $redeemed = (int) ($lockedTx->points_redeemed ?? 0);
            if ($redeemed > 0) {
                $alreadyRefunded = CustomerPointHistory::where('transaction_id', $lockedTx->id)
                    ->where('type', 'void_refund')
                    ->exists();

                if (!$alreadyRefunded) {
                    $lockedCustomer->increment('points_balance', $redeemed);
                    $lockedCustomer->refresh();

                    CustomerPointHistory::create([
                        'customer_id' => $lockedCustomer->id,
                        'transaction_id' => $lockedTx->id,
                        'user_id' => auth()->id(),
                        'type' => 'void_refund',
                        'points' => $redeemed,
                        'balance_after' => $lockedCustomer->points_balance,
                        'description' => "Pengembalian poin dari pembatalan #{$lockedTx->invoice_number}",
                        'ip_address' => request()?->ip(),
                    ]);
                }
            }

            // 2. Tarik kembali (clawback) poin perolehan dari transaksi yang dibatalkan
            $earned = (int) ($lockedTx->points_earned ?? 0);
            if ($earned > 0) {
                $alreadyClawedBack = CustomerPointHistory::where('transaction_id', $lockedTx->id)
                    ->where('type', 'void_clawback')
                    ->exists();

                if (!$alreadyClawedBack) {
                    $deduct = min(max(0, (int) $lockedCustomer->points_balance), $earned);
                    if ($deduct > 0) {
                        $lockedCustomer->decrement('points_balance', $deduct);
                        $lockedCustomer->refresh();

                        CustomerPointHistory::create([
                            'customer_id' => $lockedCustomer->id,
                            'transaction_id' => $lockedTx->id,
                            'user_id' => auth()->id(),
                            'type' => 'void_clawback',
                            'points' => -$deduct,
                            'balance_after' => $lockedCustomer->points_balance,
                            'description' => "Pembatalan poin struk void #{$lockedTx->invoice_number}",
                            'ip_address' => request()?->ip(),
                        ]);
                    }
                }
            }
        });
    }

    /**
     * Generate token unik 1x pakai berbasis CSPRNG seragam (64-bit / 16 hex uppercase) untuk QR klaim struk
     */
    public static function generateClaimToken(): string
    {
        do {
            $token = strtoupper(bin2hex(random_bytes(8)));
        } while (Transaction::where('claim_token', $token)->exists());

        return $token;
    }

    /**
     * Dapatkan URL lengkap untuk QR klaim poin struk
     */
    public static function getClaimUrl(string $token): string
    {
        $baseUrl = config('app.customer_url') ?: config('app.url');

        // Fallback host dinamis hanya diizinkan pada environment lokal/dev untuk mencegah Host Header Injection di production
        if (!app()->environment('production')) {
            $isLocalhost = empty($baseUrl)
                || str_contains($baseUrl, 'localhost')
                || str_contains($baseUrl, '127.0.0.1');

            if ($isLocalhost && request()->hasHeader('host')) {
                $currentHost = request()->getHost();
                if (!str_contains($currentHost, 'localhost') && !str_contains($currentHost, '127.0.0.1')) {
                    $baseUrl = request()->getSchemeAndHttpHost();
                }
            }
        }

        if (empty($baseUrl)) {
            $baseUrl = url('/');
        }

        return rtrim($baseUrl, '/') . '/claim/' . rawurlencode($token);
    }

    /**
     * Klaim poin dari struk belanja mandiri oleh pelanggan
     */
    public static function claimReceipt(string $claimToken, string $phone, ?string $name = null): array
    {
        $setting = self::getSetting();
        if (!($setting->point_enabled ?? true)) {
            return [
                'success' => false,
                'message' => 'Program poin member saat ini sedang tidak aktif.',
            ];
        }

        $cleanToken = trim($claimToken);
        if ($cleanToken === '') {
            return [
                'success' => false,
                'message' => 'Kode klaim struk tidak valid.',
            ];
        }

        $normalizedPhone = self::normalizePhone($phone);
        if ($normalizedPhone === '') {
            return [
                'success' => false,
                'message' => 'Format nomor WhatsApp tidak valid. Gunakan angka minimal 8 digit.',
            ];
        }

        return DB::transaction(function () use ($cleanToken, $normalizedPhone, $name, $setting) {
            // Kunci baris transaksi dengan lockForUpdate untuk mencegah race condition (double claim)
            $transaction = Transaction::where('claim_token', $cleanToken)
                ->lockForUpdate()
                ->first();

            if (!$transaction) {
                return [
                    'success' => false,
                    'message' => 'Kode struk tidak valid atau tidak ditemukan.',
                ];
            }

            // Wajib pastikan transaksi sudah selesai (completed) dan lunas (paid), bukan void/pending
            if ($transaction->status !== 'completed' || $transaction->payment_status !== 'paid') {
                return [
                    'success' => false,
                    'message' => 'Struk ini belum lunas atau telah dibatalkan sehingga tidak dapat diklaim.',
                ];
            }

            // Cek apakah sudah pernah diklaim atau sudah terikat ke member
            if ($transaction->points_claimed_at !== null || $transaction->customer_id !== null) {
                $claimedTime = $transaction->points_claimed_at
                    ? $transaction->points_claimed_at->format('d/m/Y H:i')
                    : 'sebelumnya';
                return [
                    'success' => false,
                    'message' => "Struk ini sudah pernah diklaim pada {$claimedTime}.",
                ];
            }

            // Cek batas kedaluwarsa klaim (24 jam)
            if ($transaction->created_at && $transaction->created_at->diffInHours(now()) > 24) {
                return [
                    'success' => false,
                    'message' => 'Masa klaim poin untuk struk ini sudah kedaluwarsa (maksimal 24 jam).',
                ];
            }

            // Hitung poin secara otoritatif di backend dari nilai belanja bersih
            $discountVal = (float) ($transaction->discount ?? 0);
            $discountNominal = ($discountVal > 0 && $discountVal <= 100 && (float) $transaction->subtotal > 0)
                ? (((float) $transaction->subtotal * $discountVal) / 100)
                : $discountVal;
            $netPayable = max(0.0, (float) $transaction->subtotal - $discountNominal - (float) ($transaction->points_discount_amount ?? 0));

            $calculatedPoints = self::calculateEarnedPoints($netPayable, $setting);
            $pointsEarned = $transaction->points_earned > 0
                ? min((int) $transaction->points_earned, max($calculatedPoints, (int) $transaction->points_earned))
                : $calculatedPoints;

            if ($pointsEarned <= 0) {
                return [
                    'success' => false,
                    'message' => 'Transaksi ini tidak memenuhi syarat untuk mendapatkan poin.',
                ];
            }

            $isNew = !Customer::where('phone', $normalizedPhone)->exists();
            // allowNameOverwrite = false agar form publik tidak bisa menimpa nama member yang sudah terdaftar
            $customer = self::findOrCreateCustomer($normalizedPhone, $name, false);

            // Update transaksi
            $transaction->update([
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone,
                'points_earned' => $pointsEarned,
                'points_claimed_at' => now(),
            ]);

            // Tambahkan poin ke member
            self::addPoints(
                $customer,
                $pointsEarned,
                $transaction,
                "Klaim poin struk #{$transaction->invoice_number}"
            );

            return [
                'success' => true,
                'is_new_customer' => $isNew,
                'message' => "Berhasil klaim +{$pointsEarned} Poin!",
                'customer' => $customer,
                'points_earned' => $pointsEarned,
                'balance_now' => $customer->points_balance,
                'invoice_number' => $transaction->invoice_number,
            ];
        });
    }
}
