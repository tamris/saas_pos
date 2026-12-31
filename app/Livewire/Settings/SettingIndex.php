<?php

namespace App\Livewire\Settings;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Setting;
use App\Services\TelegramTenantService;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('components.layouts.app')]
#[Title('Pengaturan Struk & Toko - POS Cafe')]
class SettingIndex extends Component
{
    use WithFileUploads;

    public $shop_name;
    public $address;
    public $phone;
    public $receipt_footer;
    public $wifi_name;
    public $wifi_password;
    public $auto_print_receipt = true;
    public $auto_print_kitchen = false;

    // Logo & Header Struk
    public $shop_logo;
    public $new_logo;
    public $show_logo_receipt = true;
    public string $receipt_qr_mode = Setting::QR_MODE_NONE;
    public bool $receipt_qr_enabled = false;
    public string $receipt_qr_url = '';
    public string $receipt_qr_label = 'Scan untuk Ulasan Google Maps';

    // Pengaturan Telegram Owner (Per-Tenant Terenkripsi)
    public $telegram_bot_token = '';
    public $telegram_owner_chat_id = '';
    public $telegram_chat_id = '';

    // Pengaturan Loyalty & Poin
    public $point_enabled = true;
    public $point_spend_per_point = 10000;
    public $point_exchange_rate = 1000;
    public $point_min_redeem = 5;

    // Pengaturan Pajak (Tax)
    public $tax_enabled = false;
    public $tax_name = 'PB1';
    public $tax_rate = 10;
    public $takeaway_fee = 0;
    public $tax_mode = 'exclude'; // exclude | include
    public $show_tax_receipt = true;

    // Galeri Suasana Kedai (Landing Page)
    public array $space_photos = [];
    public $new_space_photos = [];

    // Ulasan Pilihan (Landing Page)
    public array $featured_reviews = [];

    public function mount()
    {
        // Ambil data pertama (karena cuma ada 1 pengaturan)
        $setting = Setting::first();

        if ($setting) {
            $this->shop_name = $setting->shop_name;
            $this->address = $setting->address;
            $this->phone = $setting->phone;
            $this->receipt_footer = $setting->receipt_footer;
            $this->wifi_name = $setting->wifi_name;
            $this->wifi_password = $setting->wifi_password;
            $this->auto_print_receipt = (bool) ($setting->auto_print_receipt ?? true);
            $this->auto_print_kitchen = (bool) ($setting->auto_print_kitchen ?? false);
            $this->shop_logo = $setting->shop_logo;
            $this->show_logo_receipt = (bool) ($setting->show_logo_receipt ?? true);
            $this->receipt_qr_mode = $setting->getReceiptQrMode();
            $this->receipt_qr_enabled = (bool) ($setting->receipt_qr_enabled ?? false);
            $this->receipt_qr_url = (string) ($setting->receipt_qr_url ?? '');
            $this->receipt_qr_label = (string) ($setting->receipt_qr_label ?: 'Scan untuk Ulasan Google Maps');
            $this->telegram_bot_token = $setting->telegram_bot_token ?? '';
            $this->telegram_owner_chat_id = $setting->telegram_owner_chat_id ?? '';
            $this->telegram_chat_id = $setting->telegram_chat_id ?? '';
            $this->point_enabled = (bool) ($setting->point_enabled ?? true);
            $this->point_spend_per_point = (int) ($setting->point_spend_per_point ?? 10000);
            $this->point_exchange_rate = (int) ($setting->point_exchange_rate ?? 1000);
            $this->point_min_redeem = (int) ($setting->point_min_redeem ?? 5);
            $this->tax_enabled = (bool) ($setting->tax_enabled ?? false);
            $this->tax_name = $setting->tax_name ?: 'PB1';
            $rate = (float) ($setting->tax_rate ?? 10);
            $this->tax_rate = abs($rate - round($rate)) < 0.001 ? (int) round($rate) : $rate;
            $this->takeaway_fee = (int) round((float) ($setting->takeaway_fee ?? 0));
            $this->tax_mode = ($setting->tax_mode ?? 'exclude') === 'include' ? 'include' : 'exclude';
            $this->show_tax_receipt = (bool) ($setting->show_tax_receipt ?? true);
            $this->space_photos = is_array($setting->space_photos) ? array_values($setting->space_photos) : [];
            $savedReviews = is_array($setting->featured_reviews) && count($setting->featured_reviews) > 0
                ? array_values($setting->featured_reviews)
                : \App\Services\GooglePlacesService::defaultReviews();
            $this->featured_reviews = array_slice($savedReviews, 0, 3);
            while (count($this->featured_reviews) < 3) {
                $this->featured_reviews[] = [
                    'author_name' => '',
                    'relative_time' => 'Ulasan Google Maps',
                    'rating' => 5,
                    'text' => '',
                ];
            }
        }
    }

    public function updatedNewSpacePhotos()
    {
        if (empty($this->new_space_photos)) {
            return;
        }

        $this->validate([
            'new_space_photos.*' => 'image|max:5120',
        ], [
            'new_space_photos.*.image' => 'Semua file suasana harus berupa gambar (PNG, JPG, JPEG, WebP).',
            'new_space_photos.*.max' => 'Ukuran setiap foto suasana maksimal 5MB.',
        ]);

        $remainingSlots = max(0, 6 - count($this->space_photos));
        if ($remainingSlots <= 0) {
            $this->new_space_photos = [];
            session()->flash('error', 'Maksimal 6 foto suasana kedai. Hapus salah satu foto lama terlebih dahulu.');
            return;
        }

        $uploaded = 0;
        foreach ($this->new_space_photos as $file) {
            if ($uploaded >= $remainingSlots) {
                break;
            }
            $path = $file->store('space', 'public');
            $this->space_photos[] = [
                'path' => $path,
                'caption' => '',
            ];
            $uploaded++;
        }

        $this->new_space_photos = [];
        $setting = Setting::first();
        if ($setting) {
            $setting->update(['space_photos' => array_values($this->space_photos)]);
        }

        session()->flash('success', "{$uploaded} foto suasana kedai berhasil diunggah.");
    }

    public function removeSpacePhoto(int $index)
    {
        if (!isset($this->space_photos[$index])) {
            return;
        }

        $path = $this->space_photos[$index]['path'] ?? null;
        if ($path) {
            Storage::disk('public')->delete($path);
        }

        unset($this->space_photos[$index]);
        $this->space_photos = array_values($this->space_photos);

        $setting = Setting::first();
        if ($setting) {
            $setting->update(['space_photos' => $this->space_photos]);
        }

        session()->flash('success', 'Foto suasana kedai berhasil dihapus.');
    }

    public function setTaxRatePreset($rate)
    {
        $this->tax_rate = (float) $rate;
    }

    public function setTaxMode(string $mode)
    {
        if (in_array($mode, ['exclude', 'include'], true)) {
            $this->tax_mode = $mode;
        }
    }

    public function setReceiptQrMode(string $mode)
    {
        if (in_array($mode, [Setting::QR_MODE_LOYALTY, Setting::QR_MODE_FEEDBACK, Setting::QR_MODE_NONE], true)) {
            $this->receipt_qr_mode = $mode;
        }
    }

    public function removeLogo()
    {
        $setting = Setting::first();
        if ($setting && $setting->shop_logo) {
            Storage::disk('public')->delete($setting->shop_logo);
            $setting->update(['shop_logo' => null]);
        }

        $this->shop_logo = null;
        $this->new_logo = null;

        session()->flash('success', 'Logo cafe berhasil dihapus.');
    }

    protected $messages = [
        'shop_name.required' => 'Nama cafe wajib diisi',
        'address.required' => 'Alamat cafe wajib diisi',
        'new_logo.image' => 'File yang dipilih harus berupa format gambar (PNG, JPG, JPEG, WebP).',
        'new_logo.max' => 'Ukuran file gambar maksimal 5MB.',
    ];

    public function cancelNewLogo()
    {
        $this->new_logo = null;
        $this->reset('new_logo');
    }

    public function update()
    {
        $this->validate([
            'shop_name' => 'required|string|max:255',
            'address' => 'required|string',
            'phone' => 'nullable|string',
            'wifi_name' => 'nullable|string|max:255',
            'wifi_password' => 'nullable|string|max:255',
            'new_logo' => 'nullable|image|max:5120',
            'tax_name' => 'nullable|string|max:50',
            'tax_rate' => 'required|numeric|min:0|max:100',
            'takeaway_fee' => 'nullable|numeric|min:0',
            'tax_mode' => 'required|in:exclude,include',
            'receipt_qr_enabled' => 'boolean',
            'receipt_qr_url' => $this->receipt_qr_enabled ? 'required|url|max:500' : 'nullable|url|max:500',
            'receipt_qr_label' => 'nullable|string|max:80',
        ], [
            'shop_name.required' => 'Nama toko wajib diisi (lihat tab Toko & Struk).',
            'address.required' => 'Alamat toko wajib diisi terlebih dahulu (lihat tab Toko & Struk).',
            'receipt_qr_url.required' => 'Link tujuan QR wajib diisi saat QR di Struk aktif.',
            'receipt_qr_url.url' => 'Format link QR tidak valid (awalan harus https:// atau http://).',
        ]);

        // Update data pertama, atau create kalau belum ada
        $setting = Setting::first();
        
        $canUseLoyalty = current_tenant()?->hasFeature('loyalty') ?? false;
        $canUseTelegram = current_tenant()?->hasFeature('telegram') ?? false;

        $resolvedQrMode = in_array($this->receipt_qr_mode, [Setting::QR_MODE_LOYALTY, Setting::QR_MODE_FEEDBACK, Setting::QR_MODE_NONE], true)
            ? $this->receipt_qr_mode
            : Setting::QR_MODE_NONE;

        if (! $canUseLoyalty && $resolvedQrMode === Setting::QR_MODE_LOYALTY) {
            $resolvedQrMode = Setting::QR_MODE_NONE;
        }

        $data = [
            'shop_name' => $this->shop_name,
            'address' => $this->address,
            'phone' => $this->phone,
            'receipt_footer' => $this->receipt_footer,
            'wifi_name' => $this->wifi_name,
            'wifi_password' => $this->wifi_password,
            'auto_print_receipt' => $this->auto_print_receipt,
            'auto_print_kitchen' => $this->auto_print_kitchen,
            'show_logo_receipt' => (bool) $this->show_logo_receipt,
            'receipt_qr_mode' => $this->receipt_qr_enabled ? 'custom' : Setting::QR_MODE_NONE,
            'receipt_qr_enabled' => (bool) $this->receipt_qr_enabled,
            'receipt_qr_url' => trim($this->receipt_qr_url) ?: null,
            'receipt_qr_label' => trim($this->receipt_qr_label) ?: 'Scan untuk Ulasan Google Maps',
            'point_enabled' => $canUseLoyalty ? (bool) $this->point_enabled : false,
            'telegram_bot_token' => $canUseTelegram ? (trim((string) $this->telegram_bot_token) ?: null) : ($setting?->telegram_bot_token),
            'telegram_owner_chat_id' => $canUseTelegram ? (trim((string) $this->telegram_owner_chat_id) ?: null) : ($setting?->telegram_owner_chat_id),
            'telegram_chat_id' => $canUseTelegram ? (trim((string) $this->telegram_chat_id) ?: null) : ($setting?->telegram_chat_id),
            'point_spend_per_point' => max(1, (int) $this->point_spend_per_point),
            'point_exchange_rate' => max(1, (int) $this->point_exchange_rate),
            'point_min_redeem' => max(1, (int) $this->point_min_redeem),
            'tax_enabled' => $canUseLoyalty ? (bool) $this->tax_enabled : false,
            'tax_name' => trim((string) $this->tax_name) ?: 'PB1',
            'tax_rate' => $canUseLoyalty ? max(0, min(100, (float) $this->tax_rate)) : 0,
            'takeaway_fee' => $canUseLoyalty ? max(0, round((float) ($this->takeaway_fee ?: 0))) : 0,
            'tax_mode' => $this->tax_mode === 'include' ? 'include' : 'exclude',
            'show_tax_receipt' => (bool) $this->show_tax_receipt,
            'space_photos' => array_values(array_map(fn ($item) => [
                'path' => $item['path'] ?? '',
                'caption' => trim((string) ($item['caption'] ?? '')),
            ], array_filter($this->space_photos, fn ($item) => !empty($item['path'])))),
            'featured_reviews' => array_values(array_map(fn ($r) => [
                'author_name' => trim((string) ($r['author_name'] ?? '')),
                'relative_time' => trim((string) ($r['relative_time'] ?? 'Ulasan Google Maps')) ?: 'Ulasan Google Maps',
                'rating' => max(1, min(5, (float) ($r['rating'] ?? 5))),
                'text' => trim((string) ($r['text'] ?? '')),
            ], array_slice($this->featured_reviews, 0, 3))),
        ];

        // Handle upload logo baru
        if ($this->new_logo) {
            // Hapus logo lama jika ada
            if ($setting && $setting->shop_logo) {
                Storage::disk('public')->delete($setting->shop_logo);
            }

            $logoPath = $this->new_logo->store('logos', 'public');
            $fullStoredPath = Storage::disk('public')->path($logoPath);
            self::trimAndOptimizeLogo($fullStoredPath);

            $data['shop_logo'] = $logoPath;
            $this->shop_logo = $logoPath;
            $this->new_logo = null;
        } else {
            $data['shop_logo'] = $this->shop_logo;
        }

        if (!$setting) {
            Setting::create($data);
        } else {
            $setting->update($data);
        }

        // Bersihkan cache Google Places agar ulasan pilihan langsung tampil di Landing Page
        $placeId = trim((string) config('services.google_places.place_id', ''));
        if ($placeId !== '') {
            \Illuminate\Support\Facades\Cache::forget('google_places_reviews:' . md5($placeId));
        }

        session()->flash('success', 'Pengaturan toko, logo & struk berhasil disimpan.');
    }

    /**
     * Potong (auto-trim) area transparan/putih berlebih di sekeliling logo agar tidak ada jarak kosong di struk
     */
    public static function trimAndOptimizeLogo(string $filePath): void
    {
        if (!file_exists($filePath) || !extension_loaded('gd')) {
            return;
        }

        try {
            $content = file_get_contents($filePath);
            if (!$content) return;

            $img = @imagecreatefromstring($content);
            if (!$img) return;

            $w = imagesx($img);
            $h = imagesy($img);
            if ($w <= 0 || $h <= 0) {
                imagedestroy($img);
                return;
            }

            $minX = $w; $minY = $h; $maxX = 0; $maxY = 0;
            $hasContent = false;

            for ($y = 0; $y < $h; $y++) {
                for ($x = 0; $x < $w; $x++) {
                    $rgba = imagecolorat($img, $x, $y);
                    $colors = imagecolorsforindex($img, $rgba);
                    $isTransparent = (isset($colors['alpha']) && $colors['alpha'] > 80);
                    $isWhite = ($colors['red'] > 245 && $colors['green'] > 245 && $colors['blue'] > 245);

                    if (!$isTransparent && !$isWhite) {
                        $hasContent = true;
                        if ($x < $minX) $minX = $x;
                        if ($x > $maxX) $maxX = $x;
                        if ($y < $minY) $minY = $y;
                        if ($y > $maxY) $maxY = $y;
                    }
                }
            }

            if (!$hasContent) {
                imagedestroy($img);
                return;
            }

            // Margin padding kecil (6px) agar tidak terpotong pas di tepi
            $pad = 6;
            $cropX = max(0, $minX - $pad);
            $cropY = max(0, $minY - $pad);
            $cropW = min($w - $cropX, ($maxX - $minX + 1) + ($pad * 2));
            $cropH = min($h - $cropY, ($maxY - $minY + 1) + ($pad * 2));

            $cropped = imagecreatetruecolor($cropW, $cropH);
            imagealphablending($cropped, false);
            imagesavealpha($cropped, true);
            $transparent = imagecolorallocatealpha($cropped, 255, 255, 255, 127);
            imagefilledrectangle($cropped, 0, 0, $cropW, $cropH, $transparent);

            imagecopy($cropped, $img, 0, 0, $cropX, $cropY, $cropW, $cropH);
            imagedestroy($img);

            imagepng($cropped, $filePath);
            imagedestroy($cropped);
        } catch (\Throwable $e) {
            // Ignore error gracefully
        }
    }

    public function testTelegram(TelegramTenantService $telegramService): void
    {
        if (! (current_tenant()?->hasFeature('telegram') ?? false)) {
            session()->flash('error', 'Fitur Notifikasi Telegram Owner hanya tersedia di paket Pro ke atas.');
            return;
        }

        $sent = $telegramService->sendOwnerMessage(
            "<b>Tes Koneksi Berhasil!</b>\nKafe: <b>" . e(current_tenant()?->name ?? 'Tak Kasirin') . "</b>\nNotifikasi laporan shift & omzet siap dikirim ke Telegram Anda."
        );

        if ($sent) {
            session()->flash('success', 'Pesan tes berhasil dikirim ke Telegram Owner!');
        } else {
            session()->flash('error', 'Gagal mengirim pesan. Pastikan Bot Token dan Owner Chat ID sudah disimpan dengan benar.');
        }
    }

    public function render()
    {
        return view('livewire.settings.setting-index', [
            'midtransServerKey' => config('midtrans.server_key'),
            'midtransClientKey' => config('midtrans.client_key'),
            'midtransMerchantId' => config('midtrans.merchant_id'),
            'midtransIsProduction' => config('midtrans.is_production', false),
        ]);
    }
}