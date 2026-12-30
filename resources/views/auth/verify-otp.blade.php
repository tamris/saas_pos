@extends('layouts.marketing')

@section('title', 'Verifikasi Email - Tak Kasirin')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-12 bg-[#F7F7F5]">
    <div class="w-full max-w-md bg-white rounded-2xl border border-stone-200/90 shadow-sm p-8"
         x-data="{
             digits: ['', '', '', '', '', ''],
             cooldown: {{ (int) $cooldownSeconds }},
             init() {
                 if (this.cooldown > 0) {
                     const timer = setInterval(() => {
                         this.cooldown--;
                         if (this.cooldown <= 0) clearInterval(timer);
                     }, 1000);
                 }
             },
             get code() {
                 return this.digits.join('');
             },
             focusBox(idx) {
                 const inputs = this.$refs.otpGroup?.querySelectorAll('input');
                 if (inputs && inputs[idx]) {
                     inputs[idx].focus();
                     inputs[idx].select();
                 }
             },
             onInput(idx, e) {
                 const val = e.target.value.replace(/\D/g, '');
                 if (val.length > 1) {
                     this.fillFromPaste(val);
                     return;
                 }
                 this.digits[idx] = val;
                 e.target.value = val;
                 if (val && idx < 5) {
                     this.focusBox(idx + 1);
                 }
             },
             onKeydown(idx, e) {
                 if (e.key === 'Backspace') {
                     if (this.digits[idx]) {
                         this.digits[idx] = '';
                     } else if (idx > 0) {
                         e.preventDefault();
                         this.digits[idx - 1] = '';
                         this.focusBox(idx - 1);
                     }
                 } else if (e.key === 'ArrowLeft' && idx > 0) {
                     e.preventDefault();
                     this.focusBox(idx - 1);
                 } else if (e.key === 'ArrowRight' && idx < 5) {
                     e.preventDefault();
                     this.focusBox(idx + 1);
                 }
             },
             onPaste(e) {
                 e.preventDefault();
                 const text = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
                 this.fillFromPaste(text);
             },
             fillFromPaste(text) {
                 for (let i = 0; i < 6; i++) {
                     this.digits[i] = text[i] || '';
                 }
                 const focusIdx = Math.min(text.length, 5);
                 this.focusBox(focusIdx);
             }
         }">
        <div class="text-center mb-6">
            <a href="{{ route('landing') }}" class="inline-flex items-center gap-2.5 font-bold text-lg text-[#141A18]">
                <img src="{{ asset('images/logo-icon.png') }}" alt="Tak Kasirin" class="w-8 h-8 rounded-lg object-cover">
                Tak Kasirin
            </a>
            <h1 class="mt-5 text-2xl font-extrabold tracking-tight text-[#141A18]">
                Verifikasi Email <span class="font-serif-editorial italic font-normal text-[#102F15]">Anda.</span>
            </h1>
            <p class="mt-2 text-xs text-stone-500 leading-relaxed">
                Masukkan 6 digit kode yang dikirim ke <strong class="text-stone-800">{{ $email }}</strong>
            </p>
        </div>

        @if (session('status'))
            <div class="mb-4 p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-700 text-center">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('verification.otp.verify') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="otp" :value="code">

            <div x-ref="otpGroup" class="flex items-center justify-center gap-2.5" @paste="onPaste">
                <template x-for="(digit, idx) in digits" :key="idx">
                    <input type="text"
                           inputmode="numeric"
                           autocomplete="one-time-code"
                           maxlength="1"
                           x-model="digits[idx]"
                           @input="onInput(idx, $event)"
                           @keydown="onKeydown(idx, $event)"
                           class="w-12 h-14 text-center text-xl font-bold font-mono rounded-xl border border-stone-200 bg-stone-50/70 text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/15 focus:outline-none transition">
                </template>
            </div>

            <button type="submit"
                    :disabled="code.length < 6"
                    class="w-full py-3 rounded-xl bg-[#102F15] hover:bg-[#194320] disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-semibold transition cursor-pointer">
                Verifikasi &amp; Aktifkan Akun
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-stone-100 text-center space-y-3">
            <form method="POST" action="{{ route('verification.otp.resend') }}">
                @csrf
                <p class="text-xs text-stone-500">
                    Belum menerima kode?
                    <button type="submit"
                            :disabled="cooldown > 0"
                            class="font-semibold text-[#102F15] hover:underline disabled:text-stone-400 disabled:no-underline cursor-pointer disabled:cursor-not-allowed">
                        <span x-show="cooldown <= 0">Kirim Ulang Kode</span>
                        <span x-show="cooldown > 0" x-cloak x-text="'Kirim ulang dalam ' + cooldown + ' detik'"></span>
                    </button>
                </p>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-xs text-stone-400 hover:text-stone-700 transition cursor-pointer">
                    Salah email? Keluar &amp; daftar ulang
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
