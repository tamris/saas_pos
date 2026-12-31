<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\CashierShift;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    private function resolveTenantFromRequest(Request $request): ?Tenant
    {
        $slug = trim((string) ($request->input('tenant_slug') ?? $request->query('tenant') ?? $request->header('X-Tenant-Slug', '')));
        if ($slug === '') {
            return null;
        }

        return Tenant::query()->where('slug', $slug)->first();
    }

    /**
     * Get list of active cashiers/users for quick selection (strictly scoped per tenant).
     */
    public function getCashiers(Request $request)
    {
        $tenant = $this->resolveTenantFromRequest($request);

        if (! $tenant) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter tenant_slug / header X-Tenant-Slug wajib diisi.',
            ], 422);
        }

        if (! $tenant->isActive()) {
            return response()->json([
                'success' => false,
                'message' => 'Langganan outlet tidak aktif atau telah berakhir.',
            ], 403);
        }

        $cashiers = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->where('role', '!=', 'super_admin')
            ->select('id', 'name', 'role')
            ->orderBy('name', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $cashiers,
        ]);
    }

    /**
     * 6-Digit PIN Login for Cashiers (strictly scoped per tenant).
     */
    public function pinLogin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tenant_slug' => 'nullable|string|max:100',
            'pin' => 'required|string|size:6',
            'user_id' => 'nullable|integer|exists:users,id',
            'device_name' => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Format PIN tidak valid (wajib 6 digit angka).',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenant = $this->resolveTenantFromRequest($request);
        if (! $tenant) {
            return response()->json([
                'success' => false,
                'message' => 'Outlet tidak ditemukan. Pastikan tenant_slug atau header X-Tenant-Slug valid.',
            ], 404);
        }

        if (! $tenant->isActive()) {
            return response()->json([
                'success' => false,
                'message' => 'Langganan outlet tidak aktif atau telah berakhir.',
            ], 403);
        }

        $pin = (string) $request->input('pin');
        $userId = $request->input('user_id');

        $query = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('role', '!=', 'super_admin')
            ->whereNotNull('pin');

        if ($userId) {
            $query->where('id', $userId);
        }

        $user = $query->get()->first(function (User $candidate) use ($pin): bool {
            $storedPin = (string) $candidate->pin;
            if ($storedPin === '') {
                return false;
            }
            $isHashed = str_starts_with($storedPin, '$2y$')
                || str_starts_with($storedPin, '$2a$')
                || str_starts_with($storedPin, '$2b$')
                || str_starts_with($storedPin, '$argon2');
            if ($isHashed && Hash::check($pin, $storedPin)) {
                return true;
            }
            // Backward-compatible fallback for legacy plaintext PINs -> auto-upgrade to hash
            if (! $isHashed && strlen($storedPin) === 6 && hash_equals($storedPin, $pin)) {
                $candidate->forceFill(['pin' => Hash::make($pin)])->save();
                return true;
            }
            return false;
        });

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'PIN salah atau pengguna tidak ditemukan pada outlet ini.',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda dinonaktifkan oleh administrator.',
            ], 403);
        }

        app(TenantContext::class)->set($tenant);

        // Revoke older tokens for the same device & set 7-day expiration
        $deviceName = $request->input('device_name', 'Flutter-POS-Mobile');
        $user->tokens()->where('name', $deviceName)->delete();
        $token = $user->createToken($deviceName, ['*'], now()->addDays(7))->plainTextToken;

        // Check for active cashier shift
        $activeShift = CashierShift::where('user_id', $user->id)
            ->where('status', 'open')
            ->latest()
            ->first();

        if ($activeShift) {
            $activeShift->recalculateTotals();
        }

        return response()->json([
            'success' => true,
            'message' => 'Login kasir berhasil.',
            'data' => [
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
                'has_active_shift' => !is_null($activeShift),
                'active_shift' => $activeShift ? [
                    'id' => $activeShift->id,
                    'start_time' => $activeShift->start_time?->format('Y-m-d H:i:s'),
                    'starting_cash' => (float) $activeShift->starting_cash,
                    'total_sales' => (float) $activeShift->total_sales,
                    'cash_sales' => (float) $activeShift->cash_sales,
                    'qris_sales' => (float) $activeShift->qris_sales,
                    'transfer_sales' => (float) $activeShift->transfer_sales,
                    'total_transactions' => (int) $activeShift->total_transactions,
                    'expected_cash' => (float) $activeShift->expected_cash,
                ] : null,
            ],
        ]);
    }

    /**
     * Get current authenticated user details.
     */
    public function me(Request $request)
    {
        $user = $request->user();

        $activeShift = CashierShift::where('user_id', $user->id)
            ->where('status', 'open')
            ->latest()
            ->first();

        if ($activeShift) {
            $activeShift->recalculateTotals();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
                'has_active_shift' => !is_null($activeShift),
                'active_shift' => $activeShift ? [
                    'id' => $activeShift->id,
                    'start_time' => $activeShift->start_time?->format('Y-m-d H:i:s'),
                    'starting_cash' => (float) $activeShift->starting_cash,
                    'total_sales' => (float) $activeShift->total_sales,
                    'cash_sales' => (float) $activeShift->cash_sales,
                    'qris_sales' => (float) $activeShift->qris_sales,
                    'transfer_sales' => (float) $activeShift->transfer_sales,
                    'total_transactions' => (int) $activeShift->total_transactions,
                    'expected_cash' => (float) $activeShift->expected_cash,
                ] : null,
            ],
        ]);
    }

    /**
     * Logout and revoke token.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil logout dari sistem POS.',
        ]);
    }
}
