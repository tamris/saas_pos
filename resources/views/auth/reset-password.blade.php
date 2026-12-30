@extends('layouts.marketing')

@section('title', 'Atur Ulang Password - Tak Kasirin')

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
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-[#141A18]">
                Atur Password <span class="font-serif-editorial italic font-normal text-[#102F15]">Baru.</span>
            </h1>
            <p class="mt-2 text-xs text-stone-500 leading-relaxed">
                Masukkan kode OTP 6 digit yang dikirim ke <strong class="text-stone-800">{{ $email }}</strong>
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

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="otp" :value="code">

            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-2 text-center">Kode OTP (6 Digit)</label>
                <div x-ref="otpGroup" class="flex items-center justify-center gap-2" @paste="onPaste">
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
            </div>

            <div x-data="{ show: false }">
                <label class="block text-xs font-semibold text-stone-700 mb-1.5">Password Baru</label>
                <div class="relative">
                    <input :type="show ? 'text' : 'password'" name="password" required placeholder="Min. 8 karakter"
                           class="w-full rounded-xl border border-stone-200 bg-stone-50/70 pl-3.5 pr-10 py-2.5 text-sm text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/15 focus:outline-none transition">
                    <button type="button" @click="show = !show" tabindex="-1" aria-label="Tampilkan atau sembunyikan password"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-stone-400 hover:text-stone-700 transition cursor-pointer">
                        <svg x-show="!show" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        <svg x-show="show" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"></path></svg>
                    </button>
                </div>
            </div>

            <div x-data="{ show: false }">
                <label class="block text-xs font-semibold text-stone-700 mb-1.5">Konfirmasi Password Baru</label>
                <div class="relative">
                    <input :type="show ? 'text' : 'password'" name="password_confirmation" required placeholder="Ulangi password baru"
                           class="w-full rounded-xl border border-stone-200 bg-stone-50/70 pl-3.5 pr-10 py-2.5 text-sm text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/15 focus:outline-none transition">
                    <button type="button" @click="show = !show" tabindex="-1" aria-label="Tampilkan atau sembunyikan konfirmasi password"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-stone-400 hover:text-stone-700 transition cursor-pointer">
                        <svg x-show="!show" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        <svg x-show="show" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"></path></svg>
                    </button>
                </div>
            </div>

            <button type="submit"
                    :disabled="code.length < 6"
                    class="w-full py-3 rounded-xl bg-[#102F15] hover:bg-[#194320] disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-semibold transition cursor-pointer">
                Simpan Password Baru
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-stone-100 text-center space-y-2.5">
            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <input type="hidden" name="email" value="{{ $email }}">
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

            <a href="{{ route('login') }}" class="inline-block text-xs text-stone-400 hover:text-stone-700 transition">
                Kembali ke Login
            </a>
        </div>
    </div>
</div>
@endsection
