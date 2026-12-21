<?php

namespace App\Services;

/** Small, cached first-party landing page used by printed ILENA QR codes. */
final class QrLandingPageService
{
    private const SETTING_KEY = 'qr_find_us_landing_page';
    private const CACHE_KEY = 'ilena_qr_find_us_landing_page_v1';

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
                if (is_array($decoded)) $config = $this->sanitize($decoded);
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
            'title_id' => 'Temukan Ilena di dekat Anda',
            'title_en' => 'Find Ilena near you',
            'intro_id' => 'Kunjungi showroom, temukan koleksi favorit, atau hubungi tim kami untuk mendapatkan bantuan.',
            'intro_en' => 'Visit a showroom, explore our collections, or contact our team for help.',
            'buttons' => [
                ['label_id' => 'Temukan toko & partner', 'label_en' => 'Find stores & partners', 'url' => '/partner'],
                ['label_id' => 'Jelajahi koleksi furniture', 'label_en' => 'Explore furniture', 'url' => '/product'],
                ['label_id' => 'Hubungi Ilena', 'label_en' => 'Contact Ilena', 'url' => '/contact'],
            ],
        ];
    }

    private function sanitize(array $input): array
    {
        $defaults = $this->defaults();
        $buttons = [];
        foreach ((array) ($input['buttons'] ?? []) as $row) {
            if (!is_array($row)) continue;
            $labelId = $this->plain($row['label_id'] ?? '', 90);
            $labelEn = $this->plain($row['label_en'] ?? '', 90);
            $url = $this->safeUrl($row['url'] ?? '');
            if ($url === '' || ($labelId === '' && $labelEn === '')) continue;
            $buttons[] = ['label_id' => $labelId, 'label_en' => $labelEn, 'url' => $url];
            if (count($buttons) >= 8) break;
        }
        return [
            'title_id' => $this->plain($input['title_id'] ?? $defaults['title_id'], 90) ?: $defaults['title_id'],
            'title_en' => $this->plain($input['title_en'] ?? $defaults['title_en'], 90) ?: $defaults['title_en'],
            'intro_id' => $this->plain($input['intro_id'] ?? $defaults['intro_id'], 260),
            'intro_en' => $this->plain($input['intro_en'] ?? $defaults['intro_en'], 260),
            'buttons' => $buttons,
        ];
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
