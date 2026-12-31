<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-stone-900 dark:text-stone-100 tracking-tight">Rilis Aplikasi Kasir (Android)</h1>
            <p class="text-xs text-stone-500 dark:text-stone-400 mt-1">Kelola distribusi APK langsung untuk tablet kasir tenant tanpa Play Store.</p>
        </div>
        <button wire:click="openCreate"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#102F15] dark:bg-[#D8CBB7] text-white dark:text-[#0D1A0F] text-xs font-semibold hover:opacity-90 transition cursor-pointer self-start">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
            Tambah Rilis Baru
        </button>
    </div>

    @include('livewire.super-admin.partials.flash-banner')

    {{-- Permanent Endpoints Summary --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="rounded-2xl bg-white dark:bg-[#141918] border border-stone-200/80 dark:border-white/10 p-4">
            <div class="flex items-center justify-between gap-2 mb-1.5">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">Link Download Permanen (QR Code)</span>
                @if($latestActive)
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">Aktif v{{ $latestActive->version }}</span>
                @else
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">Belum Ada Rilis</span>
                @endif
            </div>
            <div class="flex items-center gap-2">
                <code class="flex-1 text-xs font-mono text-stone-700 dark:text-stone-200 bg-stone-50 dark:bg-white/5 px-3 py-2 rounded-lg border border-stone-200/70 dark:border-white/10 truncate">{{ $permanentDownloadUrl }}</code>
                <button type="button" onclick="navigator.clipboard.writeText('{{ $permanentDownloadUrl }}')"
                        class="px-3 py-2 rounded-lg text-xs font-semibold border border-stone-200 dark:border-white/10 text-stone-700 dark:text-stone-200 hover:bg-stone-100 dark:hover:bg-white/10 transition cursor-pointer shrink-0">
                    Salin
                </button>
            </div>
        </div>

        <div class="rounded-2xl bg-white dark:bg-[#141918] border border-stone-200/80 dark:border-white/10 p-4">
            <div class="flex items-center justify-between gap-2 mb-1.5">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">API Cek Versi (In-App Update)</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-stone-100 text-stone-600 dark:bg-white/10 dark:text-stone-300">GET JSON</span>
            </div>
            <div class="flex items-center gap-2">
                <code class="flex-1 text-xs font-mono text-stone-700 dark:text-stone-200 bg-stone-50 dark:bg-white/5 px-3 py-2 rounded-lg border border-stone-200/70 dark:border-white/10 truncate">{{ $versionApiUrl }}</code>
                <button type="button" onclick="navigator.clipboard.writeText('{{ $versionApiUrl }}')"
                        class="px-3 py-2 rounded-lg text-xs font-semibold border border-stone-200 dark:border-white/10 text-stone-700 dark:text-stone-200 hover:bg-stone-100 dark:hover:bg-white/10 transition cursor-pointer shrink-0">
                    Salin
                </button>
            </div>
        </div>
    </div>

    {{-- Releases Table --}}
    <div class="rounded-2xl bg-white dark:bg-[#141918] border border-stone-200/80 dark:border-white/10 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-stone-50/80 dark:bg-white/[0.03] border-b border-stone-200/80 dark:border-white/10 text-[11px] uppercase tracking-wider text-stone-500 dark:text-stone-400">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Versi</th>
                        <th class="px-4 py-3 font-semibold">Sumber File</th>
                        <th class="px-4 py-3 font-semibold">Catatan Rilis</th>
                        <th class="px-4 py-3 font-semibold text-center">Unduhan</th>
                        <th class="px-4 py-3 font-semibold text-center">Status</th>
                        <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 dark:divide-white/5">
                    @forelse($releases as $rel)
                        <tr class="hover:bg-stone-50/60 dark:hover:bg-white/[0.02] transition-colors">
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="font-semibold text-stone-900 dark:text-stone-100">v{{ $rel->version }}</div>
                                <div class="text-[11px] text-stone-400">Build #{{ $rel->build_number }} @if($rel->is_mandatory) · <span class="text-amber-600 dark:text-amber-400 font-medium">Wajib Update</span> @endif</div>
                            </td>
                            <td class="px-4 py-3.5">
                                @if($rel->file_path)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-stone-100 dark:bg-white/10 text-stone-700 dark:text-stone-200 font-medium">
                                        Upload Lokal @if($rel->formattedFileSize()) ({{ $rel->formattedFileSize() }}) @endif
                                    </span>
                                @else
                                    <a href="{{ $rel->download_url }}" target="_blank" class="text-[#102F15] dark:text-[#D8CBB7] hover:underline truncate max-w-[220px] inline-block align-bottom">
                                        {{ $rel->download_url }}
                                    </a>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-stone-600 dark:text-stone-300 max-w-xs truncate">
                                {{ $rel->release_notes ?: '-' }}
                            </td>
                            <td class="px-4 py-3.5 text-center font-semibold text-stone-700 dark:text-stone-200">
                                {{ number_format($rel->download_count) }}×
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <button wire:click="toggleActive({{ $rel->id }})" class="cursor-pointer">
                                    @if($rel->is_active)
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">Aktif</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-stone-100 text-stone-500 dark:bg-white/10 dark:text-stone-400">Nonaktif</span>
                                    @endif
                                </button>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <button wire:click="openEdit({{ $rel->id }})" title="Edit"
                                            class="p-1.5 rounded-lg text-stone-500 hover:text-stone-900 dark:hover:text-white hover:bg-stone-100 dark:hover:bg-white/10 transition cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    </button>
                                    <button wire:click="confirmDelete({{ $rel->id }})" title="Hapus"
                                            class="p-1.5 rounded-lg text-stone-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-stone-400">
                                Belum ada rilis APK. Klik <strong>Tambah Rilis Baru</strong> untuk mengunggah APK atau menempelkan link GitHub Releases / Cloudflare R2.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($releases->hasPages())
            <div class="px-5 py-3 border-t border-stone-200/80 dark:border-white/10">
                {{ $releases->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Create / Edit --}}
    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="w-full max-w-lg rounded-2xl bg-white dark:bg-[#141918] border border-stone-200 dark:border-white/10 shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-stone-200/80 dark:border-white/10 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-stone-900 dark:text-stone-100">{{ $editingId ? 'Edit Rilis APK' : 'Tambah Rilis APK Baru' }}</h2>
                    <button wire:click="$set('showModal', false)" class="text-stone-400 hover:text-stone-600 dark:hover:text-stone-200 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <form wire:submit="save" class="p-5 space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Versi *</label>
                            <input type="text" wire:model="version" placeholder="1.0.0"
                                   class="w-full px-3 py-2 rounded-xl text-xs bg-stone-50 dark:bg-white/5 border border-stone-200 dark:border-white/10 focus:outline-none focus:border-[#102F15] dark:focus:border-[#D8CBB7]">
                            @error('version') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Build Number *</label>
                            <input type="number" min="1" wire:model="build_number"
                                   class="w-full px-3 py-2 rounded-xl text-xs bg-stone-50 dark:bg-white/5 border border-stone-200 dark:border-white/10 focus:outline-none focus:border-[#102F15] dark:focus:border-[#D8CBB7]">
                            @error('build_number') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1.5">Sumber File APK</label>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" wire:click="$set('sourceType', 'url')"
                                    class="px-3 py-2 rounded-xl text-xs font-semibold border transition cursor-pointer {{ $sourceType === 'url' ? 'bg-[#102F15] dark:bg-[#D8CBB7] text-white dark:text-[#0D1A0F] border-transparent' : 'bg-stone-50 dark:bg-white/5 text-stone-600 dark:text-stone-300 border-stone-200 dark:border-white/10' }}">
                                Link Eksternal (GitHub / R2)
                            </button>
                            <button type="button" wire:click="$set('sourceType', 'upload')"
                                    class="px-3 py-2 rounded-xl text-xs font-semibold border transition cursor-pointer {{ $sourceType === 'upload' ? 'bg-[#102F15] dark:bg-[#D8CBB7] text-white dark:text-[#0D1A0F] border-transparent' : 'bg-stone-50 dark:bg-white/5 text-stone-600 dark:text-stone-300 border-stone-200 dark:border-white/10' }}">
                                Upload APK Langsung
                            </button>
                        </div>
                    </div>

                    @if($sourceType === 'url')
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">URL Download APK *</label>
                            <input type="url" wire:model="download_url" placeholder="https://github.com/.../releases/download/v1.0.0/app-release.apk"
                                   class="w-full px-3 py-2 rounded-xl text-xs bg-stone-50 dark:bg-white/5 border border-stone-200 dark:border-white/10 focus:outline-none focus:border-[#102F15] dark:focus:border-[#D8CBB7]">
                            @error('download_url') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                    @else
                        @if(\App\Services\CloudflareR2Service::class && app(\App\Services\CloudflareR2Service::class)->isConfigured())
                            <div x-data="{
                                uploading: false,
                                progress: 0,
                                errorMsg: '',
                                uploadedName: '',
                                uploadedSizeMb: '',
                                async uploadToR2(event) {
                                    const file = event.target.files[0];
                                    if (!file) return;
                                    this.errorMsg = '';
                                    this.uploading = true;
                                    this.progress = 0;
                                    this.uploadedName = file.name;
                                    this.uploadedSizeMb = (file.size / 1048576).toFixed(2);
                                    try {
                                        const res = await $wire.generateR2PresignedUrl();
                                        if (res.error) {
                                            this.errorMsg = res.error;
                                            this.uploading = false;
                                            return;
                                        }
                                        await new Promise((resolve, reject) => {
                                            const xhr = new XMLHttpRequest();
                                            xhr.open('PUT', res.upload_url, true);
                                            xhr.upload.onprogress = (e) => {
                                                if (e.lengthComputable) {
                                                    this.progress = Math.round((e.loaded / e.total) * 100);
                                                }
                                            };
                                            xhr.onload = () => {
                                                if (xhr.status >= 200 && xhr.status < 300) {
                                                    resolve();
                                                } else {
                                                    reject(new Error('Upload ke R2 gagal (HTTP ' + xhr.status + '). Pastikan CORS bucket R2 sudah mengizinkan PUT dari domain ini.'));
                                                }
                                            };
                                            xhr.onerror = () => reject(new Error('Gagal terhubung ke Cloudflare R2. Cek aturan CORS di bucket R2 Anda.'));
                                            xhr.send(file);
                                        });
                                        $wire.set('r2PublicUrl', res.public_url);
                                        $wire.set('r2FileSize', file.size);
                                        this.progress = 100;
                                    } catch (err) {
                                        this.errorMsg = err.message || 'Upload ke Cloudflare R2 gagal.';
                                    } finally {
                                        this.uploading = false;
                                    }
                                }
                            }">
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300">Upload Langsung ke Cloudflare R2 (.apk)</label>
                                    <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300">R2 Aktif</span>
                                </div>
                                <input type="file" @change="uploadToR2($event)" accept=".apk,application/vnd.android.package-archive"
                                       class="w-full text-xs text-stone-600 dark:text-stone-300 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-stone-100 dark:file:bg-white/10 file:text-stone-700 dark:file:text-stone-200 cursor-pointer">

                                <div x-show="uploading" x-cloak class="mt-2.5 space-y-1">
                                    <div class="flex items-center justify-between text-[11px] text-stone-500 dark:text-stone-400">
                                        <span>Mengunggah ke Cloudflare R2...</span>
                                        <span class="font-mono font-semibold" x-text="progress + '%'"></span>
                                    </div>
                                    <div class="h-1.5 w-full rounded-full bg-stone-200 dark:bg-white/10 overflow-hidden">
                                        <div class="h-full bg-[#102F15] dark:bg-[#D8CBB7] transition-all duration-150" :style="'width: ' + progress + '%'"></div>
                                    </div>
                                </div>

                                <div x-show="!uploading && progress === 100 && !errorMsg" x-cloak class="mt-2 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/50 px-3 py-2 text-[11px] text-emerald-700 dark:text-emerald-300">
                                    Berhasil diunggah ke R2 (<span x-text="uploadedName"></span> &middot; <span x-text="uploadedSizeMb"></span> MB). Klik <strong>Simpan Rilis</strong>.
                                </div>

                                <p x-show="errorMsg" x-cloak class="text-[11px] text-rose-500 mt-1.5" x-text="errorMsg"></p>
                                @error('r2PublicUrl') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                            </div>
                        @else
                            <div>
                                <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">File APK (.apk, maks 150 MB)</label>
                                <input type="file" wire:model="apkFile" accept=".apk,application/vnd.android.package-archive"
                                       class="w-full text-xs text-stone-600 dark:text-stone-300 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-stone-100 dark:file:bg-white/10 file:text-stone-700 dark:file:text-stone-200">
                                <div wire:loading wire:target="apkFile" class="text-[11px] text-stone-500 mt-1">Mengunggah file APK...</div>
                                <p class="text-[11px] text-stone-400 mt-1">Tip: Isi variabel <code class="font-mono">R2_*</code> di <code class="font-mono">.env</code> untuk upload langsung ke Cloudflare R2 tanpa batas ukuran PHP.</p>
                                @error('apkFile') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    @endif

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Catatan Rilis (Opsional)</label>
                        <textarea wire:model="release_notes" rows="3" placeholder="Perbaikan cetak struk thermal & sinkronisasi offline..."
                                  class="w-full px-3 py-2 rounded-xl text-xs bg-stone-50 dark:bg-white/5 border border-stone-200 dark:border-white/10 focus:outline-none focus:border-[#102F15] dark:focus:border-[#D8CBB7]"></textarea>
                    </div>

                    <div class="flex items-center gap-6 pt-1">
                        <label class="inline-flex items-center gap-2 text-xs text-stone-700 dark:text-stone-300 cursor-pointer">
                            <input type="checkbox" wire:model="is_active" class="rounded border-stone-300 text-[#102F15] focus:ring-[#102F15]">
                            Aktifkan rilis ini
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs text-stone-700 dark:text-stone-300 cursor-pointer">
                            <input type="checkbox" wire:model="is_mandatory" class="rounded border-stone-300 text-[#102F15] focus:ring-[#102F15]">
                            Wajib Update (Force Update)
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-stone-200/80 dark:border-white/10">
                        <button type="button" wire:click="$set('showModal', false)"
                                class="px-4 py-2 rounded-xl text-xs font-semibold text-stone-600 dark:text-stone-300 hover:bg-stone-100 dark:hover:bg-white/10 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled"
                                class="px-4 py-2 rounded-xl text-xs font-semibold bg-[#102F15] dark:bg-[#D8CBB7] text-white dark:text-[#0D1A0F] hover:opacity-90 transition cursor-pointer">
                            Simpan Rilis
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Konfirmasi Hapus --}}
    @if($deletingId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="w-full max-w-sm rounded-2xl bg-white dark:bg-[#141918] border border-stone-200 dark:border-white/10 shadow-xl p-5 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-rose-100 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-stone-900 dark:text-stone-100">Hapus Rilis v{{ $deletingVersion }}?</h3>
                        <p class="text-xs text-stone-500 dark:text-stone-400 mt-1 leading-relaxed">
                            File APK dan data rilis ini akan dihapus permanen. Tenant tidak akan bisa mengunduh versi ini lagi.
                        </p>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-stone-200/80 dark:border-white/10">
                    <button type="button" wire:click="cancelDelete"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold text-stone-600 dark:text-stone-300 hover:bg-stone-100 dark:hover:bg-white/10 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="deleteRelease"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-rose-600 hover:bg-rose-700 text-white transition cursor-pointer">
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
