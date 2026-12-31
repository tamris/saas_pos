<?php

namespace App\Http\Controllers;

use App\Actions\ProvisionNewTenantAction;
use App\Mail\EmailOtpMail;
use App\Mail\PasswordResetOtpMail;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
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

        if (is_null($user->email_verified_at)) {
            return redirect()->route('verification.otp.notice');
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
        if (! PlatformSetting::isRegistrationOpen()) {
            return back()
                ->withErrors(['owner_email' => 'Pendaftaran outlet baru sedang ditutup sementara. Silakan hubungi tim kami.'])
                ->withInput();
        }

        $validated = $request->validate([
            'shop_name' => ['required', 'string', 'max:120'],
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'owner_phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'plan_id' => ['nullable', 'exists:plans,id'],
            'billing_cycle' => ['nullable', 'in:monthly,yearly'],
            'terms' => ['accepted'],
        ], [
            'owner_phone.required' => 'Nomor WhatsApp aktif wajib diisi.',
            'terms.accepted' => 'Anda harus menyetujui Syarat & Ketentuan untuk mendaftar.',
        ]);

        // Normalize WhatsApp digits & enforce 1 WA = 1 trial account
        $normalizedPhone = preg_replace('/\D+/', '', $validated['owner_phone']);
        if (strlen($normalizedPhone) < 9 || strlen($normalizedPhone) > 15) {
            return back()
                ->withErrors(['owner_phone' => 'Format nomor WhatsApp tidak valid (minimal 9 digit).'])
                ->withInput();
        }

        $phoneAlreadyUsed = Tenant::query()
            ->whereNotNull('owner_phone')
            ->get(['owner_phone'])
            ->contains(fn ($t) => preg_replace('/\D+/', '', (string) $t->owner_phone) === $normalizedPhone);

        if ($phoneAlreadyUsed) {
            return back()
                ->withErrors(['owner_phone' => 'Nomor WhatsApp ini sudah terdaftar di akun lain.'])
                ->withInput();
        }

        $trialPlan = PlatformSetting::trialPlan();
        $trialDays = PlatformSetting::trialDays();

        $selectedPlan = ! empty($validated['plan_id'])
            ? Plan::query()->find($validated['plan_id'])
            : $trialPlan;

        $isTrialPlan = $selectedPlan && $trialPlan && $selectedPlan->id === $trialPlan->id;
        $cycle = $validated['billing_cycle'] ?? 'monthly';

        $result = $provisionAction->execute([
            ...$validated,
            'owner_phone' => $normalizedPhone,
            'plan_id' => $selectedPlan?->id,
            'trial_days' => $trialDays,
            'status' => $isTrialPlan ? 'trial' : 'expired',
        ]);

        /** @var User $owner */
        $owner = $result['owner'];
        $owner->forceFill(['email_verified_at' => null])->save();

        if (! $isTrialPlan && $selectedPlan) {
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
        }

        Auth::login($owner);
        $request->session()->regenerate();

        $mailError = $this->issueAndSendOtp($owner, $result['tenant']->name);

        if ($mailError) {
            return redirect()->route('verification.otp.notice')
                ->withErrors(['otp' => $mailError]);
        }

        return redirect()->route('verification.otp.notice');
    }

    public function showVerifyOtp(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if (! is_null($user->email_verified_at)) {
            return redirect()->route('app.dashboard');
        }

        $cooldownSeconds = 0;
        if ($user->email_otp_sent_at) {
            $elapsed = now()->diffInSeconds($user->email_otp_sent_at, true);
            $cooldownSeconds = max(0, 60 - (int) $elapsed);
        }

        return view('auth.verify-otp', [
            'email' => $user->email,
            'cooldownSeconds' => $cooldownSeconds,
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Masukkan 6 digit kode OTP.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 angka.',
        ]);

        /** @var User $user */
        $user = $request->user();

        if (! is_null($user->email_verified_at)) {
            return redirect()->route('app.dashboard');
        }

        if (! $user->email_otp_hash || ! $user->email_otp_expires_at || now()->isAfter($user->email_otp_expires_at)) {
            return back()->withErrors(['otp' => 'Kode OTP sudah kedaluwarsa. Klik "Kirim Ulang Kode" untuk mendapatkan kode baru.']);
        }

        if (! Hash::check($request->input('otp'), $user->email_otp_hash)) {
            return back()->withErrors(['otp' => 'Kode OTP tidak sesuai. Periksa kembali email Anda.']);
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'email_otp_hash' => null,
            'email_otp_expires_at' => null,
        ])->save();

        $tenant = $user->tenant;
        if ($tenant && ! $tenant->isActive()) {
            return redirect()->route('app.billing')
                ->with('status', "Email berhasil diverifikasi! Silakan selesaikan pembayaran untuk mengaktifkan paket Anda.");
        }

        return redirect()->route('app.dashboard')
            ->with('status', 'Email berhasil diverifikasi! Selamat datang, masa trial gratis 14 hari Anda sudah aktif.');
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! is_null($user->email_verified_at)) {
            return redirect()->route('app.dashboard');
        }

        if ($user->email_otp_sent_at && now()->diffInSeconds($user->email_otp_sent_at, true) < 60) {
            return back()->withErrors(['otp' => 'Tunggu sebentar sebelum meminta kode OTP baru.']);
        }

        $limitKey = 'otp-resend:' . strtolower($user->email);
        if (RateLimiter::tooManyAttempts($limitKey, 5)) {
            $waitText = $this->formatWaitDuration(RateLimiter::availableIn($limitKey));

            return back()->withErrors([
                'otp' => "Batas permintaan kode OTP tercapai (maksimal 5 kali). Silakan coba lagi dalam {$waitText}.",
            ]);
        }

        RateLimiter::hit($limitKey, 3 * 3600);

        $mailError = $this->issueAndSendOtp($user, $user->tenant?->name ?? 'Outlet Anda');

        if ($mailError) {
            return back()->withErrors(['otp' => $mailError]);
        }

        return back()->with('status', "Kode OTP baru telah dikirim ke {$user->email}.");
    }

    private function issueAndSendOtp(User $user, string $shopName): ?string
    {
        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->forceFill([
            'email_otp_hash' => Hash::make($otpCode),
            'email_otp_expires_at' => now()->addMinutes(10),
            'email_otp_sent_at' => now(),
        ])->save();

        try {
            Mail::to($user->email)->send(new EmailOtpMail($user->name, $otpCode, $shopName));

            return null;
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email OTP verifikasi', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            return 'Gagal mengirim email OTP. Pastikan konfigurasi Gmail SMTP di .env sudah benar, lalu klik Kirim Ulang Kode.';
        }
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Masukkan alamat email akun Anda.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            return back()
                ->withErrors(['email' => 'Email tersebut tidak terdaftar di Tak Kasirin.'])
                ->onlyInput('email');
        }

        if (! $user->is_active) {
            return back()
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan. Hubungi admin.'])
                ->onlyInput('email');
        }

        if ($user->email_otp_sent_at && now()->diffInSeconds($user->email_otp_sent_at, true) < 60) {
            $request->session()->put('password_reset_email', $user->email);

            return redirect()->route('password.reset.form')
                ->with('status', 'Kode OTP sebelumnya masih berlaku. Cek email Anda.');
        }

        $limitKey = 'otp-reset:' . strtolower($user->email);
        if (RateLimiter::tooManyAttempts($limitKey, 5)) {
            $waitText = $this->formatWaitDuration(RateLimiter::availableIn($limitKey));

            return back()
                ->withErrors(['email' => "Batas permintaan kode OTP tercapai (maksimal 5 kali). Silakan coba lagi dalam {$waitText}."])
                ->onlyInput('email');
        }

        RateLimiter::hit($limitKey, 3 * 3600);

        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->forceFill([
            'email_otp_hash' => Hash::make($otpCode),
            'email_otp_expires_at' => now()->addMinutes(10),
            'email_otp_sent_at' => now(),
        ])->save();

        try {
            Mail::to($user->email)->send(new PasswordResetOtpMail($user->name, $otpCode));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email OTP reset password', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withErrors(['email' => 'Gagal mengirim email OTP. Coba lagi beberapa saat.'])
                ->onlyInput('email');
        }

        $request->session()->put('password_reset_email', $user->email);

        return redirect()->route('password.reset.form');
    }

    public function showResetPassword(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('password_reset_email');

        if (! $email) {
            return redirect()->route('password.request');
        }

        $user = User::query()->where('email', $email)->first();
        $cooldownSeconds = 0;
        if ($user?->email_otp_sent_at) {
            $elapsed = now()->diffInSeconds($user->email_otp_sent_at, true);
            $cooldownSeconds = max(0, 60 - (int) $elapsed);
        }

        return view('auth.reset-password', [
            'email' => $email,
            'cooldownSeconds' => $cooldownSeconds,
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $email = $request->session()->get('password_reset_email');

        if (! $email) {
            return redirect()->route('password.request');
        }

        $request->validate([
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'otp.required' => 'Masukkan 6 digit kode OTP.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 angka.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user = User::query()->where('email', $email)->first();

        if (! $user || ! $user->email_otp_hash || ! $user->email_otp_expires_at || now()->isAfter($user->email_otp_expires_at)) {
            return back()->withErrors(['otp' => 'Kode OTP sudah kedaluwarsa. Silakan minta kode baru.']);
        }

        if (! Hash::check($request->input('otp'), $user->email_otp_hash)) {
            return back()->withErrors(['otp' => 'Kode OTP tidak sesuai. Periksa kembali email Anda.']);
        }

        $user->forceFill([
            'password' => Hash::make($request->input('password')),
            'email_otp_hash' => null,
            'email_otp_expires_at' => null,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $request->session()->forget('password_reset_email');

        return redirect()->route('login')
            ->with('status', 'Password berhasil diperbarui! Silakan masuk dengan password baru Anda.');
    }

    private function formatWaitDuration(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $minutes = (int) ceil(($seconds % 3600) / 60);

        if ($hours > 0 && $minutes > 0) {
            return "{$hours} jam {$minutes} menit";
        }
        if ($hours > 0) {
            return "{$hours} jam";
        }

        return max(1, $minutes) . ' menit';
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }
}
