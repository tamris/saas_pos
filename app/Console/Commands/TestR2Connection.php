<?php

namespace App\Console\Commands;

use App\Services\CloudflareR2Service;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TestR2Connection extends Command
{
    protected $signature = 'r2:test {--insecure : Skip SSL verification (useful if local system clock is skewed)}';

    protected $description = 'Test Cloudflare R2 presigned upload and public download connectivity';

    public function handle(CloudflareR2Service $r2): int
    {
        if (! $r2->isConfigured()) {
            $this->error('Konfigurasi Cloudflare R2 belum lengkap di .env (butuh R2_ACCOUNT_ID, R2_ACCESS_KEY_ID, R2_SECRET_ACCESS_KEY, R2_BUCKET, R2_PUBLIC_URL).');
            return self::FAILURE;
        }

        $this->info('Menguji upload & download Cloudflare R2...');
        $payload = 'takkasirin-r2-ok-' . now()->timestamp;
        $presigned = $r2->createPresignedPutUrl('releases/apk/r2-healthcheck.txt', 300);

        $client = ($this->option('insecure') ? Http::withoutVerifying() : Http::timeout(15))
            ->withHeaders(['User-Agent' => 'TakKasirin-R2-Healthcheck/1.0']);

        $put = $client->withBody($payload, 'text/plain')->put($presigned['upload_url']);
        if (! $put->successful()) {
            $this->error("Upload (PUT) GAGAL: HTTP {$put->status()}");
            return self::FAILURE;
        }
        $this->line("  [OK] Upload (PUT) ke bucket '" . config('r2.bucket') . "' berhasil (HTTP {$put->status()}).");

        $get = $client->get($presigned['public_url']);
        if (! $get->successful() || trim($get->body()) !== $payload) {
            $this->error("Download publik (GET) GAGAL: HTTP {$get->status()} ({$presigned['public_url']})");
            return self::FAILURE;
        }
        $this->line("  [OK] Download publik (GET) berhasil: {$presigned['public_url']}");

        $this->info('Cloudflare R2 terhubung 100% dan siap untuk upload APK!');
        return self::SUCCESS;
    }
}
