<?php
namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\M_Tracking;
use App\Services\AnalyticsCsvSanitizer;
use App\Services\AnalyticsOptions;
use App\Services\TrafficAnalyticsService;
use App\Services\AnalyticsExcelExport;
use Dompdf\Dompdf;

class Analytics extends BaseController
{
    /**
     * Ambil & normalisasi opsi filter dari query string.
     * Default range = bulan ini.
     */
    private function parseOpts(bool $live = false): array
    {
        $query = $this->request->getGet() ?? [];
        $period = is_string($query['period'] ?? null) ? $query['period'] : ((isset($query['start']) || isset($query['end'])) ? 'custom' : '30');
        if (in_array($period, ['7', '30', '90'], true)) {
            $end = date('Y-m-d');
            $query['start'] = date('Y-m-d', strtotime($end . ' -' . ((int) $period - 1) . ' days'));
            $query['end'] = $end;
        } else {
            $period = 'custom';
        }
        $opt = AnalyticsOptions::normalize($query, date('Y-m-d'));
        $opt['period'] = $period;
        return $opt;
    }

    /**
     * Halaman utama tracing (admin).
     * NOTE: view diganti ke 'admin/tracing'
     */
    public function index()
    {
        $m = new M_Tracking();

        $opt = $this->parseOpts();
        $summaryNow  = $m->getSummary($opt);
        $topNow      = $m->getTopPaths($opt, 10);
        $dailyNow    = $m->getDailySeries($opt);

        $startPrev = date('Y-m-d', strtotime($opt['start'].' -1 month'));
        $endPrev   = date('Y-m-d', strtotime($opt['end'].' -1 month'));
        $optPrev   = $opt; 
        $optPrev['start'] = $startPrev; 
        $optPrev['end']   = $endPrev;

        $summaryPrev = $m->getSummary($optPrev);
        $topPrev     = $m->getTopPaths($optPrev, 10);
        $dailyPrev   = $m->getDailySeries($optPrev);

        // 👉 Tambahkan ini untuk hitung pengunjung online 5 menit terakhir
        $onlineNow   = $m->countOnlineNow(5);

        return view('admin/tracing', [
            'title'       => 'Insights Analytics',
            'navbar'      => session()->get('menu') ?? [],
            'metaTitle'   => 'Insights | ILENA',
            'metaDesc'    => 'Dashboard analytics pengunjung manusia dengan filter anti-bot.',
            'metaKeyword' => 'analytics, ilena, tracking, human traffic',

            'opt'         => $opt,
            'optPrev'     => $optPrev,
            'summaryNow'  => $summaryNow,
            'summaryPrev' => $summaryPrev,
            'topNow'      => $topNow,
            'topPrev'     => $topPrev,
            'dailyNow'    => $dailyNow,
            'dailyPrev'   => $dailyPrev,
            'blacklist'   => $m->getBlacklist(),
            // kirim ke view
            'onlineNow'   => $onlineNow,
            'trafficReport' => (new TrafficAnalyticsService())->report($opt),
        ]);
    }


    /**
     * ✅ Endpoint JSON realtime untuk auto-refresh front-end.
     * End date fix ke HARI INI, dengan header no-cache.
     */
    public function live()
    {
        $m = new M_Tracking();

        $opt = $this->parseOpts(true);

        $summaryNow = $m->getSummary($opt);
        $topNow     = $m->getTopPaths($opt, 10);
        $dailyNow   = $m->getDailySeries($opt);

        $startPrev  = date('Y-m-d', strtotime($opt['start'].' -1 month'));
        $endPrev    = date('Y-m-d', strtotime($opt['end'].' -1 month'));
        $optPrev    = $opt; $optPrev['start'] = $startPrev; $optPrev['end'] = $endPrev;

        $summaryPrev = $m->getSummary($optPrev);
        $topPrev     = $m->getTopPaths($optPrev, 10);
        $dailyPrev   = $m->getDailySeries($optPrev);

        // (opsional) jika kamu punya fitur “onlineNow”
        $onlineNow = $m->countOnlineNow(5);

        return $this->response->setJSON([
            'server_time'  => date('Y-m-d H:i:s'),
            'opt'          => $opt,
            'summaryNow'   => $summaryNow,
            'summaryPrev'  => $summaryPrev,
            'topNow'       => $topNow,
            'topPrev'      => $topPrev,
            'dailyNow'     => $dailyNow,
            'dailyPrev'    => $dailyPrev,
            'onlineNow'  => $onlineNow ?? null,
        ]);
    }

    /** Excel workbook for the same bounded date range shown in the report. */
    public function exportExcel()
    {
        $opt = $this->parseOpts();
        $report = (new TrafficAnalyticsService())->report($opt);
        $summary = $report['summary'];
        $sheets = [
            'Ringkasan' => [
                ['Metrik', 'Nilai'],
                ['Pageviews', $summary['pageviews']], ['Pengunjung unik', $summary['unique_visitors']],
                ['Rata-rata durasi (detik)', $summary['average_duration']], ['Kunjungan hari ini', $summary['today_visits']],
                ['Sesi', $summary['sessions']], ['Klik WhatsApp', $summary['whatsapp_clicks']],
                ['Klik tautan eksternal', $summary['external_clicks']], ['Klik telepon', $summary['phone_clicks']],
                ['Klik email', $summary['email_clicks']], ['Sesi berinteraksi', $summary['engaged_sessions']],
                ['Engagement (%)', $summary['engagement_rate']],
            ],
            'Tren harian' => array_merge([['Tanggal', 'Pageviews', 'Pengunjung', 'Klik CTA']], array_map(static fn ($r) => [$r['date'], $r['pageviews'], $r['visitors'], $r['cta_clicks']], $report['daily'])),
            'Halaman teratas' => array_merge([['Halaman', 'Pageviews', 'Pengunjung']], array_map(static fn ($r) => [$r['path'], $r['pageviews'], $r['visitors']], $report['topPages'])),
            'Tujuan klik' => array_merge([['Jenis klik', 'Tujuan', 'Jumlah klik', 'Pengunjung']], array_map(static fn ($r) => [$r['event_type'], $r['destination'], $r['clicks'], $r['visitors']], $report['topClicks'])),
            'Sumber' => array_merge([['Sumber', 'Sesi', 'Pengunjung']], array_map(static fn ($r) => [$r['source'], $r['sessions'], $r['visitors']], $report['sources'])),
            'Perangkat' => array_merge([['Perangkat', 'Sesi', 'Pengunjung']], array_map(static fn ($r) => [$r['device'], $r['sessions'], $r['visitors']], $report['devices'])),
            'Aktivitas terbaru' => array_merge([['Waktu', 'Aktivitas', 'Halaman', 'Tujuan', 'Perangkat']], array_map(static fn ($r) => [$r['occurred_at'], $r['event_type'], $r['path'], $r['destination'], $r['device']], $report['recentActivity'])),
            'Kunjungan terbaru' => array_merge([['Waktu', 'Halaman', 'Sumber', 'Perangkat']], array_map(static fn ($r) => [$r['occurred_at'], $r['path'], $r['source'] ?? 'Direct', $r['device']], $report['recentVisits'])),
        ];
        $filename = 'ilena-traffic-' . $opt['start'] . '-sampai-' . $opt['end'] . '.xlsx';
        $bytes = (new AnalyticsExcelExport())->build($sheets);
        return $this->response->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($bytes);
    }


    /**
     * Export CSV dari summary + top paths + daily series.
     */
    public function exportCsv()
    {
        $m = new M_Tracking();
        $opt = $this->parseOpts();

        $summary = $m->getSummary($opt);
        $top     = $m->getTopPaths($opt, 100);
        $daily   = $m->getDailySeries($opt);

        $filename = 'analytics_'.$opt['start'].'_to_'.$opt['end'].'.csv';
        $fh = fopen('php://temp', 'w+');

        fputcsv($fh, ['Summary']);
        foreach ($summary as $k => $v) {
            fputcsv($fh, [$k, $v]);
        }

        fputcsv($fh, []);
        fputcsv($fh, ['Top Paths (max 100)']);
        fputcsv($fh, ['path', 'jumlah']);
        foreach ($top as $r) {
            fputcsv($fh, [AnalyticsCsvSanitizer::text((string) ($r['path'] ?: '/')), $r['jumlah']]);
        }

        fputcsv($fh, []);
        fputcsv($fh, ['Daily Series']);
        fputcsv($fh, ['tanggal', 'hits']);
        foreach ($daily as $r) {
            fputcsv($fh, [$r['tanggal'], $r['hits']]);
        }

        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $this->response
            ->setHeader('Content-Type', 'text/csv')
            ->setHeader('Content-Disposition', 'attachment; filename="'.$filename.'"')
            ->setBody($csv);
    }

    /**
     * Export PDF sederhana (layout ada di view 'analytics/pdf').
     */
    public function exportPdf()
    {
        $m = new M_Tracking();
        $opt = $this->parseOpts();

        $summary = $m->getSummary($opt);
        $top     = $m->getTopPaths($opt, 20);
        $daily   = $m->getDailySeries($opt);

        $html = view('analytics/pdf', [
            'opt'     => $opt,
            'summary' => $summary,
            'top'     => $top,
            'daily'   => $daily,
        ]);

        $dompdf = new Dompdf(['chroot' => WRITEPATH]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader(
                'Content-Disposition',
                'attachment; filename="analytics_'.$opt['start'].'_to_'.$opt['end'].'.pdf"'
            )
            ->setBody($dompdf->output());
    }

    /**
     * Tambah IP ke blacklist (via form POST).
     */
    public function addBlacklist()
    {
        $ipInput = $this->request->getPost('ip');
        $reasonInput = $this->request->getPost('alasan');
        $ip     = is_string($ipInput) ? trim($ipInput) : '';
        $alasan = is_string($reasonInput) ? trim($reasonInput) : '';

        if ($ip === '') {
            return redirect()->back()->with('err', 'IP wajib diisi');
        }
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return redirect()->back()->with('err', 'Format IP tidak valid');
        }

        $db = \Config\Database::connect();
        try {
            $db->table('tracking_ip_blacklist')->insert([
                'ip'     => $ip,
                'alasan' => $alasan === '' ? null : mb_substr($alasan, 0, 180),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Analytics blacklist insert failed: {message}', ['message' => $e->getMessage()]);
            return redirect()->back()->with('err', 'Gagal menambah IP ke blacklist.');
        }

        return redirect()->back()->with('ok', 'IP ditambahkan ke blacklist');
    }

    /**
     * Hapus IP dari blacklist.
     */
    public function delBlacklist($ip)
    {
        $ip = is_string($ip) ? trim($ip) : '';
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return redirect()->back()->with('err', 'Format IP tidak valid');
        }

        $db = \Config\Database::connect();
        $db->table('tracking_ip_blacklist')->where('ip', $ip)->delete();
        return redirect()->back()->with('ok', 'IP dihapus dari blacklist');
    }
}
