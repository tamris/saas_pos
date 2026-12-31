<?php

namespace App\Http\Controllers;

use App\Models\AppRelease;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AppReleaseController extends Controller
{
    public function download(): StreamedResponse|RedirectResponse
    {
        $release = AppRelease::latestActive('android');

        if (!$release || !$release->hasDownloadSource()) {
            abort(404, 'File APK Aplikasi Kasir belum tersedia. Silakan hubungi admin.');
        }

        $release->increment('download_count');

        if ($release->hasLocalFile()) {
            $safeVersion = preg_replace('/[^0-9A-Za-z._-]/', '', $release->version) ?: 'latest';
            $filename = "TakKasirin-POS-v{$safeVersion}.apk";

            return Storage::disk('public')->download($release->file_path, $filename, [
                'Content-Type' => 'application/vnd.android.package-archive',
            ]);
        }

        return redirect()->away($release->download_url);
    }

    public function latestVersion(): JsonResponse
    {
        $release = AppRelease::latestActive('android');

        if (!$release || !$release->hasDownloadSource()) {
            return response()->json([
                'success' => false,
                'status' => 'empty',
                'message' => 'Belum ada rilis aplikasi kasir yang aktif.',
                'data' => null,
            ]);
        }

        return response()->json([
            'success' => true,
            'status' => 'success',
            'data' => [
                'version' => $release->version,
                'build_number' => $release->build_number,
                'platform' => $release->platform,
                'download_url' => rtrim((string) config('app.url'), '/') . '/download/pos-apk',
                'file_size' => $release->file_size,
                'file_size_formatted' => $release->formattedFileSize(),
                'release_notes' => $release->release_notes,
                'is_mandatory' => $release->is_mandatory,
                'released_at' => $release->created_at?->toIso8601String(),
            ],
        ]);
    }
}
