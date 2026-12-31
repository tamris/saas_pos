<?php

namespace App\Livewire\SuperAdmin;

use App\Models\AppRelease;
use App\Services\CloudflareR2Service;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Rilis Aplikasi Kasir')]
class AppReleaseManager extends Component
{
    use WithFileUploads;
    use WithPagination;

    public bool $showModal = false;
    public ?int $editingId = null;
    public ?int $deletingId = null;
    public string $deletingVersion = '';

    public string $version = '';
    public int $build_number = 1;
    public string $sourceType = 'url'; // 'url' or 'upload'
    public string $download_url = '';
    public $apkFile = null;
    public ?string $r2PublicUrl = null;
    public ?int $r2FileSize = null;
    public string $release_notes = '';
    public bool $is_mandatory = false;
    public bool $is_active = true;

    public function openCreate(): void
    {
        $this->reset(['editingId', 'version', 'download_url', 'apkFile', 'r2PublicUrl', 'r2FileSize', 'release_notes', 'is_mandatory']);
        $latest = AppRelease::query()->orderByDesc('build_number')->first();
        $this->build_number = $latest ? ($latest->build_number + 1) : 1;
        $this->version = $latest ? '' : '1.0.0';
        $this->sourceType = app(CloudflareR2Service::class)->isConfigured() ? 'upload' : 'url';
        $this->is_active = true;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $release = AppRelease::findOrFail($id);
        $this->editingId = $release->id;
        $this->version = $release->version;
        $this->build_number = $release->build_number;
        $this->download_url = $release->download_url ?? '';
        $this->sourceType = $release->file_path ? 'upload' : 'url';
        $this->apkFile = null;
        $this->r2PublicUrl = null;
        $this->r2FileSize = $release->file_size;
        $this->release_notes = $release->release_notes ?? '';
        $this->is_mandatory = $release->is_mandatory;
        $this->is_active = $release->is_active;
        $this->showModal = true;
    }

    /**
     * Generate a presigned PUT URL for direct browser-to-Cloudflare R2 upload.
     */
    public function generateR2PresignedUrl(): array
    {
        $r2 = app(CloudflareR2Service::class);
        if (! $r2->isConfigured()) {
            return ['error' => 'Konfigurasi Cloudflare R2 belum lengkap di .env server.'];
        }

        $safeVersion = preg_replace('/[^0-9A-Za-z._-]/', '', $this->version) ?: 'latest';
        $build = max(1, (int) $this->build_number);
        $objectKey = "releases/apk/takkasirin-pos-v{$safeVersion}-b{$build}.apk";

        return $r2->createPresignedPutUrl($objectKey);
    }

    public function save(): void
    {
        $rules = [
            'version' => 'required|string|max:32',
            'build_number' => 'required|integer|min:1',
            'release_notes' => 'nullable|string|max:2000',
            'is_mandatory' => 'boolean',
            'is_active' => 'boolean',
        ];

        if ($this->sourceType === 'url') {
            $rules['download_url'] = 'required|url|max:1000';
        } elseif ($this->r2PublicUrl) {
            $rules['r2PublicUrl'] = 'required|url|max:1000';
        } elseif (!$this->editingId || $this->apkFile) {
            $rules['apkFile'] = 'required|file|max:153600'; // up to 150 MB
        }

        $this->validate($rules, [
            'version.required' => 'Versi wajib diisi (contoh: 1.0.0).',
            'download_url.required' => 'URL download APK wajib diisi.',
            'download_url.url' => 'Format URL tidak valid.',
            'apkFile.required' => 'File APK wajib diunggah.',
        ]);

        $release = $this->editingId ? AppRelease::findOrFail($this->editingId) : new AppRelease();

        $filePath = $release->file_path;
        $fileSize = $release->file_size;
        $downloadUrl = $release->download_url;

        if ($this->sourceType === 'upload') {
            if ($this->r2PublicUrl) {
                if ($filePath && Storage::disk('public')->exists($filePath)) {
                    Storage::disk('public')->delete($filePath);
                }
                $filePath = null;
                $fileSize = $this->r2FileSize;
                $downloadUrl = trim($this->r2PublicUrl);
            } elseif ($this->apkFile) {
                if ($filePath && Storage::disk('public')->exists($filePath)) {
                    Storage::disk('public')->delete($filePath);
                }
                $safeVersion = preg_replace('/[^0-9A-Za-z._-]/', '', $this->version) ?: 'latest';
                $fileName = "takkasirin-pos-v{$safeVersion}-b{$this->build_number}.apk";
                $filePath = $this->apkFile->storeAs('releases/apk', $fileName, 'public');
                $fileSize = $this->apkFile->getSize();
                $downloadUrl = null;
            } else {
                $downloadUrl = null;
            }
        } else {
            if ($filePath && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }
            $filePath = null;
            $fileSize = null;
            $downloadUrl = trim($this->download_url);
        }

        $release->fill([
            'version' => trim($this->version),
            'build_number' => $this->build_number,
            'platform' => 'android',
            'download_url' => $downloadUrl,
            'file_path' => $filePath,
            'file_size' => $fileSize,
            'release_notes' => trim($this->release_notes) ?: null,
            'is_mandatory' => $this->is_mandatory,
            'is_active' => $this->is_active,
        ]);
        $release->save();

        $this->showModal = false;
        $this->reset('apkFile');
        session()->flash('status', "Rilis v{$release->version} (Build {$release->build_number}) berhasil disimpan.");
    }

    public function toggleActive(int $id): void
    {
        $release = AppRelease::findOrFail($id);
        $release->update(['is_active' => !$release->is_active]);
    }

    public function confirmDelete(int $id): void
    {
        $release = AppRelease::findOrFail($id);
        $this->deletingId = $release->id;
        $this->deletingVersion = $release->version;
    }

    public function cancelDelete(): void
    {
        $this->reset(['deletingId', 'deletingVersion']);
    }

    public function deleteRelease(): void
    {
        if (!$this->deletingId) {
            return;
        }
        $release = AppRelease::findOrFail($this->deletingId);
        if ($release->file_path && Storage::disk('public')->exists($release->file_path)) {
            Storage::disk('public')->delete($release->file_path);
        }
        $version = $release->version;
        $release->delete();
        $this->reset(['deletingId', 'deletingVersion']);
        session()->flash('status', "Rilis v{$version} berhasil dihapus.");
    }

    public function render()
    {
        $releases = AppRelease::query()
            ->orderByDesc('build_number')
            ->orderByDesc('id')
            ->paginate(10);

        $baseUrl = rtrim((string) config('app.url'), '/');

        return view('livewire.super-admin.app-release-manager', [
            'releases' => $releases,
            'latestActive' => AppRelease::latestActive('android'),
            'permanentDownloadUrl' => $baseUrl . '/download/pos-apk',
            'versionApiUrl' => $baseUrl . '/api/app/version',
        ]);
    }
}
