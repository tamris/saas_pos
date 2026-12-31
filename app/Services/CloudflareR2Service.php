<?php

namespace App\Services;

use RuntimeException;

class CloudflareR2Service
{
    public function isConfigured(): bool
    {
        return filled(config('r2.account_id'))
            && filled(config('r2.access_key_id'))
            && filled(config('r2.secret_access_key'))
            && filled(config('r2.bucket'))
            && filled(config('r2.public_url'));
    }

    /**
     * Generate a SigV4 presigned PUT URL for direct browser-to-R2 upload.
     *
     * @return array{upload_url: string, public_url: string, key: string}
     */
    public function createPresignedPutUrl(string $objectKey, int $expiresSeconds = 900): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Konfigurasi Cloudflare R2 belum lengkap di file .env.');
        }

        $accountId = (string) config('r2.account_id');
        $accessKey = (string) config('r2.access_key_id');
        $secretKey = (string) config('r2.secret_access_key');
        $bucket = (string) config('r2.bucket');
        $publicBase = rtrim((string) config('r2.public_url'), '/');

        $host = "{$accountId}.r2.cloudflarestorage.com";
        $region = 'auto';
        $service = 's3';

        $objectKey = ltrim($objectKey, '/');
        $encodedKey = implode('/', array_map('rawurlencode', explode('/', $objectKey)));
        $canonicalUri = '/' . rawurlencode($bucket) . '/' . $encodedKey;

        $now = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');
        $credentialScope = "{$dateStamp}/{$region}/{$service}/aws4_request";

        $queryParams = [
            'X-Amz-Algorithm' => 'AWS4-HMAC-SHA256',
            'X-Amz-Credential' => "{$accessKey}/{$credentialScope}",
            'X-Amz-Date' => $now,
            'X-Amz-Expires' => (string) $expiresSeconds,
            'X-Amz-SignedHeaders' => 'host',
        ];
        ksort($queryParams);

        $canonicalQuery = http_build_query($queryParams, '', '&', PHP_QUERY_RFC3986);
        $canonicalHeaders = "host:{$host}\n";
        $signedHeaders = 'host';

        $canonicalRequest = implode("\n", [
            'PUT',
            $canonicalUri,
            $canonicalQuery,
            $canonicalHeaders,
            $signedHeaders,
            'UNSIGNED-PAYLOAD',
        ]);

        $stringToSign = implode("\n", [
            'AWS4-HMAC-SHA256',
            $now,
            $credentialScope,
            hash('sha256', $canonicalRequest),
        ]);

        $kDate = hash_hmac('sha256', $dateStamp, 'AWS4' . $secretKey, true);
        $kRegion = hash_hmac('sha256', $region, $kDate, true);
        $kService = hash_hmac('sha256', $service, $kRegion, true);
        $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);
        $signature = hash_hmac('sha256', $stringToSign, $kSigning);

        $uploadUrl = "https://{$host}{$canonicalUri}?{$canonicalQuery}&X-Amz-Signature={$signature}";
        $publicUrl = "{$publicBase}/{$encodedKey}";

        return [
            'upload_url' => $uploadUrl,
            'public_url' => $publicUrl,
            'key' => $objectKey,
        ];
    }
}
