<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GooglePlacesService
{
    /**
     * Ambil rating & ulasan terbaru dari Google Places API (New v1) dengan cache 12 jam.
     * Jika API Key / Place ID belum diisi atau gagal dihubungi, otomatis kembali ke data fallback.
     */
    public static function getPlaceReviews(): array
    {
        $apiKey = trim((string) config('services.google_places.api_key', ''));
        $placeId = trim((string) config('services.google_places.place_id', ''));
        $ttl = max(300, (int) config('services.google_places.cache_ttl', 43200)); // default 12 jam

        if ($apiKey === '' || $placeId === '') {
            return self::fallbackData();
        }

        $cacheKey = 'google_places_reviews:' . md5($placeId);

        return Cache::remember($cacheKey, $ttl, function () use ($apiKey, $placeId) {
            try {
                $response = Http::timeout(5)
                    ->withHeaders([
                        'X-Goog-Api-Key' => $apiKey,
                        'X-Goog-FieldMask' => 'rating,userRatingCount,reviews,googleMapsUri',
                    ])
                    ->get("https://places.googleapis.com/v1/places/" . rawurlencode($placeId), [
                        'languageCode' => 'id',
                    ]);

                if (!$response->successful()) {
                    Log::warning('GooglePlacesService: API request failed', [
                        'status' => $response->status(),
                        'body' => substr($response->body(), 0, 300),
                    ]);
                    return self::fallbackData();
                }

                $data = $response->json();
                $rawReviews = is_array($data['reviews'] ?? null) ? $data['reviews'] : [];

                // Prioritaskan ulasan bintang >= 4 yang memiliki teks ulasan
                $mapped = collect($rawReviews)
                    ->map(function (array $rev) {
                        $text = trim((string) ($rev['text']['text'] ?? $rev['originalText']['text'] ?? ''));
                        $author = trim((string) ($rev['authorAttribution']['displayName'] ?? 'Pengunjung Google'));
                        return [
                            'author_name' => $author ?: 'Pengunjung Google',
                            'author_photo' => $rev['authorAttribution']['photoUri'] ?? null,
                            'rating' => (float) ($rev['rating'] ?? 5),
                            'text' => $text,
                            'relative_time' => trim((string) ($rev['relativePublishTimeDescription'] ?? 'Google Maps')),
                        ];
                    })
                    ->filter(fn (array $r) => $r['text'] !== '' && $r['rating'] >= 4)
                    ->sortByDesc('rating')
                    ->take(3)
                    ->values()
                    ->all();

                return [
                    'source' => 'google_maps',
                    'rating' => isset($data['rating']) ? round((float) $data['rating'], 1) : 4.9,
                    'total_reviews' => (int) ($data['userRatingCount'] ?? 0),
                    'maps_url' => $data['googleMapsUri'] ?? null,
                    'reviews' => !empty($mapped) ? $mapped : self::getConfiguredReviews(),
                ];
            } catch (\Throwable $e) {
                Log::warning('GooglePlacesService: Exception fetching reviews', [
                    'error' => $e->getMessage(),
                ]);
                return self::fallbackData();
            }
        });
    }

    public static function getConfiguredReviews(): array
    {
        try {
            $setting = \App\Models\Setting::first();
            $custom = is_array($setting?->featured_reviews) ? $setting->featured_reviews : [];
            $valid = array_values(array_filter($custom, fn ($r) => !empty(trim((string) ($r['text'] ?? ''))) && !empty(trim((string) ($r['author_name'] ?? '')))));
            if (!empty($valid)) {
                return array_slice(array_map(fn ($r) => [
                    'author_name' => trim((string) ($r['author_name'] ?? 'Pengunjung')),
                    'author_photo' => null,
                    'rating' => max(1, min(5, (float) ($r['rating'] ?? 5))),
                    'text' => trim((string) ($r['text'] ?? '')),
                    'relative_time' => trim((string) ($r['relative_time'] ?? 'Ulasan Google Maps')) ?: 'Ulasan Google Maps',
                ], $valid), 0, 3);
            }
        } catch (\Throwable $e) {
            // Fallback gracefully
        }

        return self::defaultReviews();
    }

    public static function defaultReviews(): array
    {
        return [
            [
                'author_name' => 'Meisya Ayu',
                'author_photo' => null,
                'rating' => 5.0,
                'text' => 'Random search di maps "cafe terdekat di Slawi", tertuju dengan nama "noli" lucu bgt namanya... jujur kaget bisa dibilang Hidden Gem, bener² cozy bgt dan untuk himalaya butterscotch jujur endullll parah ngga bisa berkata-kata lagi.',
                'relative_time' => 'Ulasan Google Maps',
            ],
            [
                'author_name' => 'Rizky Pratama',
                'author_photo' => null,
                'rating' => 5.0,
                'text' => 'Tempat ngopi paling nyaman di Slawi. Rasa kopinya pas, tempatnya estetik dan bersih banget. Nyaman banget buat nugas berjam-jam.',
                'relative_time' => 'Pengunjung Setia • Slawi',
            ],
            [
                'author_name' => 'Bagus Wicaksono',
                'author_photo' => null,
                'rating' => 5.0,
                'text' => 'Staff-nya ramah, musholanya bersih dan wangi. Area indoor-nya dingin dan outdoor-nya asik kalau sore ke malam.',
                'relative_time' => 'WFC Slawi',
            ],
        ];
    }

    public static function fallbackData(): array
    {
        return [
            'source' => 'fallback',
            'rating' => 4.9,
            'total_reviews' => 0,
            'maps_url' => null,
            'reviews' => self::getConfiguredReviews(),
        ];
    }
}
