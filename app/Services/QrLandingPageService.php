<?php

namespace App\Services;

/** Small, cached first-party landing page used by printed ILENA QR codes. */
final class QrLandingPageService
{
    private const SETTING_KEY = 'qr_find_us_landing_page';
    private const CACHE_KEY = 'ilena_qr_find_us_landing_page_v5';

    public function get(): array
    {
        try {
            $cached = cache()->get(self::CACHE_KEY);
            if (is_array($cached)) return $cached;
        } catch (\Throwable $e) {
            // Cache is an optimization only; a settings read remains authoritative.
        }

        $config = $this->defaults();
        $db = db_connect();
        try {
            if ($db->tableExists('app_settings')) {
                $row = $db->table('app_settings')->select('setting_value')
                    ->where('setting_key', self::SETTING_KEY)->get()->getRowArray();
                $decoded = json_decode((string) ($row['setting_value'] ?? ''), true);
                if (is_array($decoded)) {
                    $storedButtons = (array) ($decoded['buttons'] ?? []);
                    $legacyLabels = ['Temukan toko & partner', 'Jelajahi koleksi furniture', 'Hubungi Ilena'];
                    $legacyDefault = count($storedButtons) === 3;
                    foreach ($legacyLabels as $index => $label) {
                        if (($storedButtons[$index]['label_id'] ?? null) !== $label) $legacyDefault = false;
                    }
                    if ($legacyDefault) {
                        $config = $this->defaults();
                    } elseif ($this->hasPreviousRegionGrouping($storedButtons)) {
                        // Upgrade the exact built-in region grouping from the
                        // earlier QR page so it uses one clear row per region.
                        // Keep any title/intro stored by the administrator.
                        $decoded['buttons'] = $this->defaults()['buttons'];
                        $config = $this->sanitize($decoded);
                    } else {
                        $config = $this->sanitize($decoded);
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'QR landing settings could not be loaded: {type}', ['type' => get_class($e)]);
        }

        try { cache()->save(self::CACHE_KEY, $config, 120); } catch (\Throwable $e) {}
        return $config;
    }

    public function save(array $input): bool
    {
        $db = db_connect();
        if (!$db->tableExists('app_settings')) return false;
        $config = $this->sanitize($input);
        if ($config['buttons'] === []) return false;

        try {
            $json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $table = $db->table('app_settings');
            $exists = $table->select('setting_key')->where('setting_key', self::SETTING_KEY)->get()->getRowArray();
            $record = ['setting_value' => $json, 'updated_at' => date('Y-m-d H:i:s')];
            $saved = $exists
                ? (bool) $db->table('app_settings')->where('setting_key', self::SETTING_KEY)->update($record)
                : (bool) $db->table('app_settings')->insert(['setting_key' => self::SETTING_KEY] + $record);
            if ($saved) {
                try { cache()->delete(self::CACHE_KEY); } catch (\Throwable $e) {}
            }
            return $saved;
        } catch (\Throwable $e) {
            log_message('error', 'QR landing settings could not be saved: {type}', ['type' => get_class($e)]);
            return false;
        }
    }

    private function defaults(): array
    {
        return [
            'title_id' => 'Temukan toko Ilena di sekitar Anda',
            'title_en' => 'Find an Ilena store near you',
            'intro_id' => 'Pilih wilayah untuk menemukan showroom, toko, dan partner Ilena.',
            'intro_en' => 'Choose a region to find Ilena showrooms, stores, and partners.',
            'logo_image' => 'img/logo/ilenabckitam.avif',
            'background_image' => 'img/find-us/find-us-background.jpg',
            'background_position' => 'center center',
            'overlay_opacity' => 68,
            'buttons' => [
                ['group_id' => 'Jawa Tengah', 'group_en' => 'Central Java', 'label_id' => 'Lihat lokasi', 'label_en' => 'Find us', 'url' => '/find-us/jawa-tengah'],
                ['group_id' => 'Jawa Timur', 'group_en' => 'East Java', 'label_id' => 'Lihat lokasi', 'label_en' => 'Find us', 'url' => '/find-us/jawa-timur'],
                ['group_id' => 'Jawa Barat & DKI Jakarta', 'group_en' => 'West Java & Jakarta', 'label_id' => 'Lihat lokasi', 'label_en' => 'Find us', 'url' => '/find-us/jawa-barat-dki'],
                ['group_id' => 'Daerah Istimewa Yogyakarta', 'group_en' => 'Yogyakarta', 'label_id' => 'Lihat lokasi', 'label_en' => 'Find us', 'url' => '/find-us/yogyakarta'],
                ['group_id' => 'Bali', 'group_en' => 'Bali', 'label_id' => 'Lihat lokasi', 'label_en' => 'Find us', 'url' => '/find-us/bali'],
                ['group_id' => 'Belanja online', 'group_en' => 'Shop online', 'label_id' => 'Katalog menu Ilena', 'label_en' => 'Ilena collection menu', 'url' => 'https://drive.google.com/file/d/1FOiA4-g7r0IFNkyfc5DJGA75gYxPuBTD/view?usp=drive_link'],
                ['group_id' => 'Belanja online', 'group_en' => 'Shop online', 'label_id' => 'Shopee Ilena Furniture', 'label_en' => 'Ilena Furniture on Shopee', 'url' => 'https://shopee.co.id/ilenafurnitureofficial'],
                ['group_id' => 'Belanja online', 'group_en' => 'Shop online', 'label_id' => 'TikTok Shop Ilena', 'label_en' => 'Ilena on TikTok Shop', 'url' => 'https://vt.tiktok.com/ZSqjT8D3v/?page=Mall'],
            ],
        ];
    }

    private function hasPreviousRegionGrouping(array $buttons): bool
    {
        $defaults = $this->defaults()['buttons'];
        if (count($buttons) !== count($defaults)) return false;

        foreach ($defaults as $index => $default) {
            $stored = $buttons[$index] ?? null;
            if (!is_array($stored)) return false;

            $groupId = $index < 5 ? 'Pilih wilayah' : $default['group_id'];
            $groupEn = $index < 5 ? 'Find us by region' : $default['group_en'];
            $labelId = $index < 5 ? $default['group_id'] : $default['label_id'];
            $labelEn = $index < 5 ? $default['group_en'] : $default['label_en'];

            if (($stored['group_id'] ?? '') !== $groupId
                || ($stored['group_en'] ?? '') !== $groupEn
                || ($stored['label_id'] ?? '') !== $labelId
                || ($stored['label_en'] ?? '') !== $labelEn
                || ($stored['url'] ?? '') !== $default['url']) {
                return false;
            }
        }

        return true;
    }

    private function sanitize(array $input): array
    {
        $defaults = $this->defaults();
        $buttons = [];
        foreach ((array) ($input['buttons'] ?? []) as $row) {
            if (!is_array($row)) continue;
            $labelId = $this->plain($row['label_id'] ?? '', 90);
            $labelEn = $this->plain($row['label_en'] ?? '', 90);
            $groupId = $this->plain($row['group_id'] ?? '', 70);
            $groupEn = $this->plain($row['group_en'] ?? '', 70);
            $url = $this->safeUrl($row['url'] ?? '');
            $legacyRegionLinks = [
                'https://ilenafurniturejateng.carrd.co' => '/find-us/jawa-tengah',
                'https://ilenafurniturejatim.carrd.co' => '/find-us/jawa-timur',
                'https://ilenafurniturejabar.carrd.co' => '/find-us/jawa-barat-dki',
                'https://ilenafurniturediy.carrd.co' => '/find-us/yogyakarta',
                'https://ilenafurniturebali.carrd.co' => '/find-us/bali',
            ];
            $url = $legacyRegionLinks[strtolower(rtrim($url, '/'))] ?? $url;
            if ($url === '' || ($labelId === '' && $labelEn === '')) continue;
            $buttons[] = ['group_id' => $groupId, 'group_en' => $groupEn, 'label_id' => $labelId, 'label_en' => $labelEn, 'url' => $url];
            if (count($buttons) >= 8) break;
        }
        $position = $input['background_position'] ?? 'center center';
        if (!is_string($position) || !in_array($position, ['center center', 'center top', 'center bottom', 'left center', 'right center'], true)) {
            $position = 'center center';
        }
        $opacity = $input['overlay_opacity'] ?? 68;
        if (!is_numeric($opacity)) $opacity = 68;

        return [
            'title_id' => $this->plain($input['title_id'] ?? $defaults['title_id'], 90) ?: $defaults['title_id'],
            'title_en' => $this->plain($input['title_en'] ?? $defaults['title_en'], 90) ?: $defaults['title_en'],
            'intro_id' => $this->plain($input['intro_id'] ?? $defaults['intro_id'], 260),
            'intro_en' => $this->plain($input['intro_en'] ?? $defaults['intro_en'], 260),
            'logo_image' => $this->safeImagePath($input['logo_image'] ?? $defaults['logo_image'], $defaults['logo_image']),
            'background_image' => $this->safeImagePath($input['background_image'] ?? $defaults['background_image'], $defaults['background_image']),
            'background_position' => $position,
            'overlay_opacity' => max(0, min(88, (int) $opacity)),
            'buttons' => $buttons,
        ];
    }

    private function safeImagePath($raw, string $fallback): string
    {
        if (!is_string($raw)) return $fallback;
        $path = trim($raw);
        return preg_match('~\Aimg/(?:find-us|logo)/[A-Za-z0-9._-]+\.(?:avif|jpe?g|png|webp)\z~i', $path)
            ? $path
            : $fallback;
    }

    private function safeUrl($raw): string
    {
        if (!is_string($raw) && !is_numeric($raw)) return '';
        $url = trim((string) $raw);
        if ($url === '' || preg_match('/[\x00-\x20\x7f]/', $url)) return '';
        if (str_starts_with($url, '/') && !str_starts_with($url, '//') && !str_contains($url, '\\')) return $url;
        if (preg_match('/^(?:tel|mailto):[A-Za-z0-9+().@_?=&%,-]{3,180}$/i', $url)) return $url;
        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host']) || !in_array(strtolower($parts['scheme']), ['https', 'http'], true)) return '';
        if (isset($parts['user']) || isset($parts['pass'])) return '';
        return strlen($url) <= 500 ? $url : '';
    }

    private function plain($value, int $limit): string
    {
        if (!is_string($value) && !is_numeric($value)) return '';
        $value = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = trim((string) preg_replace('/\s+/u', ' ', $value));
        return function_exists('mb_substr') ? mb_substr($value, 0, $limit, 'UTF-8') : substr($value, 0, $limit);
    }
}
