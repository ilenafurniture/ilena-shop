<?php

namespace App\Services;

use Config\Database;

/** Low-volume event ingestion and bounded, indexed traffic-report queries. */
final class TrafficAnalyticsService
{
    private const EVENT_TYPES = ['pageview', 'whatsapp', 'external', 'phone', 'email'];

    public function record(array $payload, string $ip, string $userAgent): void
    {
        if (! preg_match('/^[a-f0-9]{32}$/D', (string) ($payload['session_id'] ?? ''))
            || ! preg_match('/^[a-f0-9]{32}$/D', (string) ($payload['visitor_id'] ?? ''))
        ) {
            return;
        }

        $event = (string) ($payload['event'] ?? '');
        $sessionId = (string) $payload['session_id'];
        $visitorHash = hash_hmac('sha256', (string) $payload['visitor_id'], (string) config('Encryption')->key);
        $path = $this->cleanPath($payload['path'] ?? '/');
        $device = $this->device($userAgent);
        $now = date('Y-m-d H:i:s');
        $db = Database::connect();

        if ($event === 'pv') {
            $viewId = $this->token($payload['view_id'] ?? null);
            if ($viewId === null) return;
            $source = $this->source($payload['referrer'] ?? '');
            $db->transStart();
            $db->query(
                'INSERT IGNORE INTO traffic_analytics_events (event_key, session_id, visitor_hash, event_type, path, destination, device, ip, occurred_at, duration_seconds) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0)',
                [$viewId, $sessionId, $visitorHash, 'pageview', $path, '', $device, $ip, $now]
            );
            if ($db->affectedRows() > 0) {
                $db->query(
                    'INSERT INTO traffic_analytics_sessions (session_id, visitor_hash, ip, source, device, first_seen, last_seen, pageviews, total_duration_seconds, is_engaged) VALUES (?, ?, ?, ?, ?, ?, ?, 1, 0, 0) ON DUPLICATE KEY UPDATE last_seen = VALUES(last_seen), pageviews = pageviews + 1, is_engaged = GREATEST(is_engaged, IF(pageviews + 1 >= 2, 1, 0))',
                    [$sessionId, $visitorHash, $ip, $source, $device, $now, $now]
                );
            }
            $db->transComplete();
            return;
        }

        if ($event === 'hb' || $event === 'leave') {
            $viewId = $this->token($payload['view_id'] ?? null);
            if ($viewId === null) return;
            $duration = is_scalar($payload['durasi'] ?? null) && is_numeric($payload['durasi'])
                ? max(0, min(86400, (int) $payload['durasi'])) : 0;
            $db->transStart();
            $row = $db->query('SELECT duration_seconds FROM traffic_analytics_events WHERE event_key = ? AND event_type = ? FOR UPDATE', [$viewId, 'pageview'])->getRowArray();
            if ($row) {
                $previous = (int) $row['duration_seconds'];
                $next = max($previous, $duration);
                $delta = $next - $previous;
                if ($delta > 0) {
                    $db->query('UPDATE traffic_analytics_events SET duration_seconds = ? WHERE event_key = ?', [$next, $viewId]);
                    $db->query(
                        'UPDATE traffic_analytics_sessions SET total_duration_seconds = total_duration_seconds + ?, last_seen = ?, is_engaged = GREATEST(is_engaged, ?) WHERE session_id = ?',
                        [$delta, $now, $next >= 10 ? 1 : 0, $sessionId]
                    );
                } else {
                    $db->query('UPDATE traffic_analytics_sessions SET last_seen = ?, is_engaged = GREATEST(is_engaged, ?) WHERE session_id = ?', [$now, $next >= 10 ? 1 : 0, $sessionId]);
                }
            }
            $db->transComplete();
            return;
        }

        if (! in_array($event, ['whatsapp', 'external', 'phone', 'email'], true)) return;
        $eventId = $this->token($payload['event_id'] ?? null);
        if ($eventId === null) return;
        $destination = $this->cleanDestination($payload['destination'] ?? '');
        $source = 'Direct';
        $db->transStart();
        $db->query(
            'INSERT IGNORE INTO traffic_analytics_events (event_key, session_id, visitor_hash, event_type, path, destination, device, ip, occurred_at, duration_seconds) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0)',
            [$eventId, $sessionId, $visitorHash, $event, $path, $destination, $device, $ip, $now]
        );
        if ($db->affectedRows() > 0) {
            $db->query(
                'INSERT INTO traffic_analytics_sessions (session_id, visitor_hash, ip, source, device, first_seen, last_seen, pageviews, total_duration_seconds, is_engaged) VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0, 1) ON DUPLICATE KEY UPDATE last_seen = VALUES(last_seen), is_engaged = 1',
                [$sessionId, $visitorHash, $ip, $source, $device, $now, $now]
            );
        }
        $db->transComplete();
    }

    public function report(array $opt): array
    {
        $db = Database::connect();
        $start = (string) ($opt['start'] ?? date('Y-m-01')) . ' 00:00:00';
        $end = date('Y-m-d 00:00:00', strtotime((string) ($opt['end'] ?? date('Y-m-d')) . ' +1 day'));
        $blocked = array_values(array_unique(array_merge(
            array_column($db->table('tracking_ip_blacklist')->select('ip')->get()->getResultArray(), 'ip'),
            $opt['exclude_ips'] ?? []
        )));

        $sessions = $db->table('traffic_analytics_sessions s')->where('s.first_seen >=', $start)->where('s.first_seen <', $end);
        $this->excludeIps($sessions, 's.ip', $blocked);
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime($today . ' +1 day'));
        $sessionRows = $sessions->select("COUNT(*) AS sessions, COUNT(DISTINCT s.visitor_hash) AS visitors, COALESCE(ROUND(AVG(s.total_duration_seconds)), 0) AS average_duration, COALESCE(SUM(s.is_engaged), 0) AS engaged_sessions, COALESCE(SUM(s.first_seen >= '{$today} 00:00:00' AND s.first_seen < '{$tomorrow} 00:00:00'), 0) AS today_visits")->get()->getRowArray() ?? [];

        $events = $db->table('traffic_analytics_events e')->where('e.occurred_at >=', $start)->where('e.occurred_at <', $end);
        $this->excludeIps($events, 'e.ip', $blocked);
        $eventRow = $events->select("SUM(e.event_type = 'pageview') AS pageviews, SUM(e.event_type = 'whatsapp') AS whatsapp_clicks, SUM(e.event_type = 'external') AS external_clicks, SUM(e.event_type = 'phone') AS phone_clicks, SUM(e.event_type = 'email') AS email_clicks")->get()->getRowArray() ?? [];

        $sessionsCount = (int) ($sessionRows['sessions'] ?? 0);
        $engagedCount = (int) ($sessionRows['engaged_sessions'] ?? 0);
        $summary = [
            'pageviews' => (int) ($eventRow['pageviews'] ?? 0),
            'unique_visitors' => (int) ($sessionRows['visitors'] ?? 0),
            'average_duration' => (int) ($sessionRows['average_duration'] ?? 0),
            'today_visits' => (int) ($sessionRows['today_visits'] ?? 0),
            'sessions' => $sessionsCount,
            'whatsapp_clicks' => (int) ($eventRow['whatsapp_clicks'] ?? 0),
            'external_clicks' => (int) ($eventRow['external_clicks'] ?? 0),
            'phone_clicks' => (int) ($eventRow['phone_clicks'] ?? 0),
            'email_clicks' => (int) ($eventRow['email_clicks'] ?? 0),
            'engaged_sessions' => $engagedCount,
            'engagement_rate' => $sessionsCount > 0 ? round($engagedCount * 100 / $sessionsCount, 1) : 0.0,
        ];

        $dailyQuery = $db->table('traffic_analytics_events e')->where('e.occurred_at >=', $start)->where('e.occurred_at <', $end);
        $this->excludeIps($dailyQuery, 'e.ip', $blocked);
        $dailyRows = $dailyQuery->select("DATE(e.occurred_at) AS date, SUM(e.event_type = 'pageview') AS pageviews, COUNT(DISTINCT CASE WHEN e.event_type = 'pageview' THEN e.visitor_hash END) AS visitors, SUM(e.event_type IN ('whatsapp','external','phone','email')) AS cta_clicks")
            ->groupBy('DATE(e.occurred_at)')->orderBy('date', 'ASC')->get()->getResultArray();
        $dailyMap = [];
        foreach ($dailyRows as $row) $dailyMap[$row['date']] = $row;
        $daily = [];
        for ($cursor = strtotime($start); $cursor < strtotime($end); $cursor = strtotime('+1 day', $cursor)) {
            $date = date('Y-m-d', $cursor);
            $row = $dailyMap[$date] ?? [];
            $daily[] = ['date' => $date, 'pageviews' => (int) ($row['pageviews'] ?? 0), 'visitors' => (int) ($row['visitors'] ?? 0), 'cta_clicks' => (int) ($row['cta_clicks'] ?? 0)];
        }

        $clicks = $db->table('traffic_analytics_events e')->where('e.occurred_at >=', $start)->where('e.occurred_at <', $end)->whereIn('e.event_type', ['whatsapp', 'external', 'phone', 'email']);
        $this->excludeIps($clicks, 'e.ip', $blocked);
        $topClicks = $clicks->select('e.event_type, e.destination, COUNT(*) AS clicks, COUNT(DISTINCT e.visitor_hash) AS visitors')->groupBy(['e.event_type', 'e.destination'])->orderBy('clicks', 'DESC')->limit(30)->get()->getResultArray();

        $sourceQuery = $db->table('traffic_analytics_sessions s')->where('s.first_seen >=', $start)->where('s.first_seen <', $end);
        $this->excludeIps($sourceQuery, 's.ip', $blocked);
        $sources = $sourceQuery->select('s.source, COUNT(*) AS sessions, COUNT(DISTINCT s.visitor_hash) AS visitors')->groupBy('s.source')->orderBy('sessions', 'DESC')->limit(20)->get()->getResultArray();

        $deviceQuery = $db->table('traffic_analytics_sessions s')->where('s.first_seen >=', $start)->where('s.first_seen <', $end);
        $this->excludeIps($deviceQuery, 's.ip', $blocked);
        $devices = $deviceQuery->select('s.device, COUNT(*) AS sessions, COUNT(DISTINCT s.visitor_hash) AS visitors')->groupBy('s.device')->orderBy('sessions', 'DESC')->get()->getResultArray();

        $topPageQuery = $db->table('traffic_analytics_events e')->where('e.occurred_at >=', $start)->where('e.occurred_at <', $end)->where('e.event_type', 'pageview');
        $this->excludeIps($topPageQuery, 'e.ip', $blocked);
        $topPages = $topPageQuery->select('e.path, COUNT(*) AS pageviews, COUNT(DISTINCT e.visitor_hash) AS visitors')->groupBy('e.path')->orderBy('pageviews', 'DESC')->limit(20)->get()->getResultArray();

        $activityQuery = $db->table('traffic_analytics_events e')->where('e.occurred_at >=', $start)->where('e.occurred_at <', $end);
        $this->excludeIps($activityQuery, 'e.ip', $blocked);
        $recentActivity = $activityQuery->select('e.occurred_at, e.event_type, e.path, e.destination, e.device')->orderBy('e.occurred_at', 'DESC')->limit(50)->get()->getResultArray();

        $visitQuery = $db->table('traffic_analytics_events e')->where('e.occurred_at >=', $start)->where('e.occurred_at <', $end)->where('e.event_type', 'pageview');
        $this->excludeIps($visitQuery, 'e.ip', $blocked);
        $recentVisits = $visitQuery->select('e.occurred_at, e.path, e.device, s.source')->join('traffic_analytics_sessions s', 's.session_id = e.session_id', 'left')->orderBy('e.occurred_at', 'DESC')->limit(50)->get()->getResultArray();

        return compact('summary', 'daily', 'topClicks', 'sources', 'devices', 'recentActivity', 'topPages', 'recentVisits');
    }

    private function excludeIps($builder, string $column, array $ips): void
    {
        if ($ips !== []) $builder->whereNotIn($column, $ips);
    }

    private function token($value): ?string
    {
        return is_string($value) && preg_match('/^[a-f0-9]{32}$/D', $value) ? $value : null;
    }

    private function cleanPath($value): string
    {
        if (! is_string($value)) return '/';
        $value = preg_replace('/[\x00-\x1F\x7F]/u', '', $value) ?? '/';
        $path = parse_url($value, PHP_URL_PATH);
        return mb_substr(is_string($path) && $path !== '' ? $path : '/', 0, 300);
    }

    private function cleanDestination($value): string
    {
        if (! is_string($value)) return '';
        $value = trim($value);
        if (preg_match('/^(?:https?:\/\/|mailto:|tel:)/i', $value) !== 1) return '';
        $parts = parse_url($value);
        if (! is_array($parts)) return '';
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (in_array($scheme, ['http', 'https'], true)) {
            $host = strtolower((string) ($parts['host'] ?? ''));
            if ($host === '') return '';
            $path = mb_substr((string) ($parts['path'] ?? ''), 0, 300);
            return mb_substr($scheme . '://' . $host . $path, 0, 500);
        }
        return mb_substr($scheme . ':' . (string) ($parts['path'] ?? ''), 0, 500);
    }

    private function source($value): string
    {
        if (! is_string($value) || trim($value) === '') return 'Direct';
        $host = strtolower((string) parse_url($value, PHP_URL_HOST));
        if ($host === '') return 'Direct';
        $host = preg_replace('/^www\./', '', $host) ?? $host;
        $ownHost = strtolower((string) parse_url((string) config('App')->baseURL, PHP_URL_HOST));
        $ownHost = preg_replace('/^www\\./', '', $ownHost) ?? $ownHost;
        if ($host === $ownHost || str_ends_with($host, '.'. $ownHost)) return 'Internal';
        return mb_substr($host, 0, 255);
    }

    private function device(string $userAgent): string
    {
        if (preg_match('/bot|crawler|spider|preview/i', $userAgent)) return 'bot';
        if (preg_match('/ipad|tablet|kindle|silk/i', $userAgent)) return 'tablet';
        if (preg_match('/mobile|iphone|ipod|android/i', $userAgent)) return 'mobile';
        return 'desktop';
    }
}
