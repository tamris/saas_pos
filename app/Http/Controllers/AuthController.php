<?php

namespace App\Http\Controllers;

use App\Actions\ProvisionNewTenantAction;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau password tidak sesuai.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = $request->user();

        if (! $user->is_active) {
            Auth::logout();

            return back()
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan.'])
                ->onlyInput('email');
        }

        if ($user->isSuperAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        return redirect()->intended(route('app.dashboard'));
    }

    public function showRegister(): View
    {
        $plans = Plan::query()->where('is_active', true)->orderBy('price_monthly')->get();

        return view('auth.register', compact('plans'));
    }

    public function register(Request $request, ProvisionNewTenantAction $provisionAction): RedirectResponse
    {
        $validated = $request->validate([
            'shop_name' => ['required', 'string', 'max:120'],
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'owner_phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'plan_id' => ['nullable', 'exists:plans,id'],
            'billing_cycle' => ['nullable', 'in:monthly,yearly'],
        ]);

        $selectedPlan = ! empty($validated['plan_id'])
            ? Plan::query()->find($validated['plan_id'])
            : Plan::query()->where('slug', 'starter')->first();

        $isStarter = $selectedPlan?->slug === 'starter';
        $cycle = $validated['billing_cycle'] ?? 'monthly';

        $result = $provisionAction->execute([
            ...$validated,
            'plan_id' => $selectedPlan?->id,
            'status' => $isStarter ? 'trial' : 'expired',
        ]);

        Auth::login($result['owner']);
        $request->session()->regenerate();

        if (! $isStarter && $selectedPlan) {
            $amount = $cycle === 'yearly' && $selectedPlan->price_yearly
                ? (float) $selectedPlan->price_yearly
                : (float) $selectedPlan->price_monthly;

            Subscription::query()->create([
                'tenant_id' => $result['tenant']->id,
                'plan_id' => $selectedPlan->id,
                'invoice_number' => 'SUB-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                'amount' => $amount,
                'billing_cycle' => $cycle,
                'status' => 'pending',
                'payment_method' => 'bank_transfer',
            ]);

            return redirect()->route('app.billing')
                ->with('status', "Akun {$result['tenant']->name} berhasil dibuat! Silakan selesaikan transfer untuk mengaktifkan paket {$selectedPlan->name}.");
        }

        return redirect()->route('app.dashboard')
            ->with('status', 'Selamat datang! Masa trial gratis 14 hari paket Starter Anda sudah aktif.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }
}
