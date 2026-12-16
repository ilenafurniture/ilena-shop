<?= $this->extend("admin/template"); ?>
<?= $this->section("content"); ?>

<?php
$fmt = fn($n)=>number_format((int)$n);
$delta = function($now,$prev){ $d=(int)$now-(int)$prev; $sign=$d>0?'+':($d<0?'-':'±'); return [$d,$sign]; };
$percent = function($now,$prev){ if((int)$prev===0) return '—'; $p=(($now-$prev)/max(1,$prev))*100; return ($p>0?'+':'').number_format($p,1).' %'; };
$traffic = $trafficReport ?? ['summary'=>[], 'daily'=>[], 'topClicks'=>[], 'sources'=>[], 'devices'=>[], 'recentActivity'=>[], 'topPages'=>[], 'recentVisits'=>[]];
$trafficSummary = $traffic['summary'];
$durationLabel = static function ($seconds): string { $seconds = max(0, (int) $seconds); return $seconds >= 3600 ? floor($seconds / 3600) . 'j ' . floor(($seconds % 3600) / 60) . 'm' : ($seconds >= 60 ? floor($seconds / 60) . 'm ' . ($seconds % 60) . 'd' : $seconds . 'd'); };
?>

<style>
:root {
    --brand: var(--merah, #e84a49);
    --stroke: #e5e7eb;
    --muted: #6b7280;
    --bg-soft: #f5f6f8
}

.ana {
    color: #111
}

.container-page {
    display: grid;
    gap: 18px;
    margin: 8px auto 24px;
    padding: 0 12px;
    width: 100%;
    max-width: 1580px
}

.header-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap
}

.page-title {
    font-size: 20px;
    font-weight: 800;
    letter-spacing: -.01em;
    margin: 0
}

.sub {
    color: var(--muted)
}

.card {
    background: #fff;
    border: 1px solid var(--stroke);
    border-radius: 12px;
    padding: 14px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, .03)
}

.toolbar {
    position: sticky;
    top: 10px;
    z-index: 5;
    background: #fff;
    border: 1px solid var(--stroke);
    border-radius: 12px;
    padding: 14px
}

.grid {
    display: grid;
    gap: 12px
}

.grid-12 {
    grid-template-columns: repeat(12, 1fr)
}

.col-6 {
    grid-column: span 6
}

@media (max-width:980px) {
    .col-6 {
        grid-column: span 12
    }
}

label {
    font-size: 12px;
    color: var(--muted);
    display: block;
    margin-bottom: 6px
}

input,
button,
.btn {
    height: 38px;
    border: 1px solid var(--stroke);
    border-radius: 10px;
    background: #fff;
    color: #111;
    padding: 0 12px;
    font-size: 14px
}

input:focus {
    outline: none;
    border-color: #9ca3af;
    box-shadow: 0 0 0 3px rgba(156, 163, 175, .25)
}

.actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center
}

.btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    text-decoration: none;
    transition: .15s
}

.btn.primary {
    background: var(--brand);
    border-color: var(--brand);
    color: #fff
}

.btn.secondary {
    background: #fff;
    border-color: var(--stroke)
}

.btn:hover {
    filter: brightness(.97)
}

.quick-range {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    align-items: center
}

.pill {
    background: #fff;
    border: 1px solid var(--stroke);
    height: 32px;
    padding: 0 10px;
    border-radius: 999px;
    font-size: 12px;
    display: inline-flex;
    align-items: center;
    cursor: pointer
}

.pill.active {
    border-color: var(--brand);
    color: var(--brand);
    font-weight: 600
}

.badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border: 1px solid var(--stroke);
    border-radius: 999px;
    font-size: 12px;
    background: #fafafa;
    color: #374151
}

.badge.green {
    background: #f0fdf4;
    border-color: #c7f0d5;
    color: #0a7a2e
}

.badge.red {
    background: #fff1f1;
    border-color: #ffd2d2;
    color: #b91c1c
}

.badge.amber {
    background: #fff7ed;
    border-color: #ffdfbd;
    color: #92400e
}

.ana .kpi {
    display: grid;
    gap: 12px;
    grid-template-columns: repeat(4, minmax(0, 1fr))
}

@media (max-width:980px) {
    .ana .kpi {
        grid-template-columns: repeat(2, minmax(0, 1fr))
    }
}

.ana .kpi-item {
    background: #fff;
    border: 1px solid var(--stroke);
    border-radius: 10px;
    padding: 12px
}

.ana .kpi-label {
    display: block;
    font-size: 12px;
    color: var(--muted) !important;
    margin-bottom: 6px;
    background: none;
    border: none;
    padding: 0
}

.ana .kpi-value {
    font-size: 24px;
    font-weight: 800;
    letter-spacing: -.02em;
    display: block
}

.ana .kpi-trend {
    margin-top: 6px
}

.table-wrap {
    border: 1px solid var(--stroke);
    border-radius: 12px;
    overflow: auto;
    max-height: 52vh
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
    min-width: 420px
}

thead th {
    position: sticky;
    top: 0;
    z-index: 1;
    text-align: left;
    padding: 10px;
    background: #f9fafb;
    color: var(--muted);
    border-bottom: 1px solid #ececec
}

tbody td {
    padding: 10px;
    border-bottom: 1px solid #f3f4f6
}

tbody tr:hover {
    background: #fafafa
}

.right {
    text-align: right
}

.chart-card canvas {
    max-height: 340px
}

.h3 {
    margin: 0 0 8px;
    font-size: 16px;
    font-weight: 700
}

.two-col {
    display: grid;
    gap: 12px;
    grid-template-columns: repeat(2, minmax(0, 1fr))
}

@media (max-width:980px) {
    .two-col {
        grid-template-columns: 1fr
    }
}

.header-meta {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap
}
.traffic-section{display:grid;gap:12px}.traffic-heading{display:flex;align-items:end;justify-content:space-between;gap:10px;flex-wrap:wrap}.traffic-heading h2{margin:0;font-size:17px;font-weight:750}.traffic-heading p{margin:0;color:var(--muted);font-size:12px}.traffic-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}.traffic-kpi{padding:14px;border:1px solid var(--stroke);border-radius:10px;background:#fff}.traffic-kpi span{display:block;color:var(--muted);font-size:11px}.traffic-kpi strong{display:block;margin-top:5px;font-size:22px;line-height:1.2}.traffic-kpi small{display:block;margin-top:4px;color:var(--muted);font-size:10px}.traffic-tables{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.traffic-tables .card{min-width:0}.traffic-table{width:100%;border-collapse:collapse;font-size:11px}.traffic-table th,.traffic-table td{padding:8px 7px;border-bottom:1px solid var(--stroke);text-align:left;vertical-align:top;overflow-wrap:anywhere}.traffic-table th{color:var(--muted);font-size:10px;font-weight:700}.traffic-scroll{max-height:420px;overflow:auto}.traffic-empty{text-align:center;color:var(--muted);padding:18px!important}.traffic-note{color:var(--muted);font-size:11px;line-height:1.5}
@media(max-width:760px){.traffic-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.traffic-tables{grid-template-columns:1fr}}
</style>

<div class="container-page ana">
    <div class="header-row">
        <h1 class="page-title">Insights Analytics</h1>
        <div class="header-meta sub">
            <span>Range aktif: <b><?= esc($opt['start']) ?> → <?= esc($opt['end']) ?></b></span>
            <span>• Min durasi <span class="badge"><?= (int)$opt['min_duration'] ?>s+</span></span>
            <?php if($opt['exclude_low_avg_duration']): ?>
            <span>• Avg dur <span class="badge amber">&lt; <?= (int)$opt['exclude_low_avg_duration'] ?>s</span></span>
            <?php endif; ?>
            <?php if($opt['exclude_high_hits_per_day']): ?>
            <span>• Hit/har ≥ <span class="badge amber"><?= (int)$opt['exclude_high_hits_per_day'] ?></span></span>
            <?php endif; ?>
        </div>
    </div>

    <!-- FILTERS -->
    <form method="get" class="toolbar" id="filterForm">
        <input type="hidden" name="period" id="periodField" value="<?= esc($opt['period'] ?? 'custom', 'attr') ?>">
        <div class="grid grid-12">
            <div class="col-6">
                <label>Dari tanggal</label>
                <input type="date" name="start" value="<?= esc($opt['start']) ?>">
            </div>
            <div class="col-6">
                <label>Sampai tanggal</label>
                <input type="date" name="end" value="<?= esc($opt['end']) ?>">
            </div>
            <div class="col-6">
                <label>Min durasi (detik)</label>
                <input type="number" name="min_duration" min="0" value="<?= (int)$opt['min_duration'] ?>">
            </div>
            <div class="col-6">
                <label>Exclude IP avg durasi &lt; (0=off)</label>
                <input type="number" name="exclude_low_avg_duration" min="0"
                    value="<?= (int)$opt['exclude_low_avg_duration'] ?>">
            </div>
            <div class="col-6">
                <label>Exclude IP hit/har ≥ (0=off)</label>
                <input type="number" name="exclude_high_hits_per_day" min="0"
                    value="<?= (int)$opt['exclude_high_hits_per_day'] ?>">
            </div>
            <div class="col-6">
                <label>Exclude IP kustom (pisahkan koma, kosong=pakai blacklist table)</label>
                <input type="text" name="exclude_ips" placeholder="1.2.3.4,5.6.7.8"
                    value="<?= esc(implode(',', $opt['exclude_ips'] ?? [])) ?>">
            </div>
        </div>

        <div class="actions" style="margin-top:10px">
            <button type="submit" class="btn primary">Terapkan Filter</button>
            <a class="btn secondary" href="<?= site_url('analytics/exportCsv?'.http_build_query($opt)) ?>">Export
                CSV</a>
            <a class="btn secondary" href="<?= site_url('analytics/exportPdf?'.http_build_query($opt)) ?>">Export
                PDF</a>
            <a class="btn secondary" href="<?= site_url('analytics/exportExcel?'.http_build_query($opt)) ?>">Unduh Excel</a>
            <button type="button" id="btnRefresh" class="btn secondary">Refresh Sekarang</button>
            <span id="lastRefresh" class="sub" style="margin-left:6px"></span>
        </div>

        <div class="quick-range" style="margin-top:8px">
            <span class="sub" style="margin-right:2px">Quick Range:</span>
            <button type="button" class="pill" data-days="7">7 hari</button>
            <button type="button" class="pill" data-days="30">30 hari</button>
            <button type="button" class="pill" data-days="90">90 hari</button>
            <span class="sub">Rentang tanggal khusus: ubah tanggal lalu Terapkan Filter.</span>
        </div>
    </form>

    <!-- KPI -->
    <?php
    [$dTrack,$sTrack] = $delta($summaryNow['total_tracking'],$summaryPrev['total_tracking']);
    [$dIP,$sIP]       = $delta($summaryNow['total_ip_unik'],$summaryPrev['total_ip_unik']);
    [$dPath,$sPath]   = $delta($summaryNow['total_path_unik'],$summaryPrev['total_path_unik']);
    [$dDur,$sDur]     = $delta($summaryNow['total_durasi'],$summaryPrev['total_durasi']);
    $badgeClass = fn($d)=> $d>0?'green':($d<0?'red':'amber');
  ?>
    <div class="card">
        <div class="kpi">

            <div class="kpi-item">
                <span class="kpi-label">Online Sekarang</span>
                <span class="kpi-value" id="kpiOnline"><?= isset($onlineNow)?number_format($onlineNow):'0' ?></span>
                <div class="kpi-trend"><span id="kpiOnlineTrend" class="badge amber">auto refresh / 30 dtk</span></div>
            </div>

            <!-- (Opsional) aktifkan ini kalau mau tampil Tracking dan sinkron dengan JS -->
            <div class="kpi-item">
                <span class="kpi-label">Tracking (range aktif)</span>
                <span class="kpi-value" id="kpiTracking"><?= $fmt($summaryNow['total_tracking']) ?></span>
                <div class="kpi-trend"><span id="kpiTrackingTrend" class="badge <?= $badgeClass($dTrack) ?>">
                        <?= $sTrack==='±'?'±':$sTrack ?><?= $fmt(abs($dTrack)) ?>
                        (<?= $percent($summaryNow['total_tracking'],$summaryPrev['total_tracking']) ?>) vs prev
                    </span></div>
            </div>

            <div class="kpi-item">
                <span class="kpi-label">IP Unik</span>
                <span class="kpi-value" id="kpiIp"><?= $fmt($summaryNow['total_ip_unik']) ?></span>
                <div class="kpi-trend"><span id="kpiIpTrend" class="badge <?= $badgeClass($dIP) ?>">
                        <?= $sIP==='±'?'±':$sIP ?><?= $fmt(abs($dIP)) ?>
                        (<?= $percent($summaryNow['total_ip_unik'],$summaryPrev['total_ip_unik']) ?>)
                    </span></div>
            </div>

            <div class="kpi-item">
                <span class="kpi-label">Path Unik</span>
                <span class="kpi-value" id="kpiPath"><?= $fmt($summaryNow['total_path_unik']) ?></span>
                <div class="kpi-trend"><span id="kpiPathTrend" class="badge <?= $badgeClass($dPath) ?>">
                        <?= $sPath==='±'?'±':$sPath ?><?= $fmt(abs($dPath)) ?>
                        (<?= $percent($summaryNow['total_path_unik'],$summaryPrev['total_path_unik']) ?>)
                    </span></div>
            </div>

            <div class="kpi-item">
                <span class="kpi-label">Total Durasi (detik)</span>
                <span class="kpi-value" id="kpiDur"><?= $fmt($summaryNow['total_durasi']) ?></span>
                <div class="kpi-trend"><span id="kpiDurTrend" class="badge <?= $badgeClass($dDur) ?>">
                        <?= $sDur==='±'?'±':$sDur ?><?= $fmt(abs($dDur)) ?>
                        (<?= $percent($summaryNow['total_durasi'],$summaryPrev['total_durasi']) ?>)
                    </span></div>
            </div>

        </div>
    </div>

    <!-- CHART -->
    <div class="card chart-card">
        <div class="h3">Tren log Traffic lama</div>
        <p class="traffic-note">Grafik historis dari pencatatan sebelumnya tetap tersedia untuk menjaga kesinambungan data.</p>
        <canvas id="chartDaily"></canvas>
    </div>

    <section class="traffic-section" aria-labelledby="traffic-report-title">
        <div class="traffic-heading"><div><h2 id="traffic-report-title">Laporan Traffic</h2><p>Data sesi dan interaksi baru tercatat mulai penerapan fitur analytics ini.</p></div><p><?= esc($opt['start']) ?> – <?= esc($opt['end']) ?></p></div>
        <div class="traffic-kpis">
            <div class="traffic-kpi"><span>Pageviews</span><strong><?= $fmt($trafficSummary['pageviews'] ?? 0) ?></strong><small>Halaman yang dibuka</small></div>
            <div class="traffic-kpi"><span>Pengunjung unik</span><strong><?= $fmt($trafficSummary['unique_visitors'] ?? 0) ?></strong><small>Peramban unik, dipseudonimkan</small></div>
            <div class="traffic-kpi"><span>Rata-rata durasi sesi</span><strong><?= esc($durationLabel($trafficSummary['average_duration'] ?? 0)) ?></strong><small>Per sesi pada periode</small></div>
            <div class="traffic-kpi"><span>Kunjungan hari ini</span><strong><?= $fmt($trafficSummary['today_visits'] ?? 0) ?></strong><small>Sesi yang dimulai hari ini</small></div>
        </div>
        <div class="traffic-kpis">
            <div class="traffic-kpi"><span>Jumlah sesi</span><strong><?= $fmt($trafficSummary['sessions'] ?? 0) ?></strong></div>
            <div class="traffic-kpi"><span>Klik WhatsApp</span><strong><?= $fmt($trafficSummary['whatsapp_clicks'] ?? 0) ?></strong></div>
            <div class="traffic-kpi"><span>Klik tautan eksternal</span><strong><?= $fmt($trafficSummary['external_clicks'] ?? 0) ?></strong></div>
            <div class="traffic-kpi"><span>Klik telepon / email</span><strong><?= $fmt(($trafficSummary['phone_clicks'] ?? 0) + ($trafficSummary['email_clicks'] ?? 0)) ?></strong><small>Telepon <?= $fmt($trafficSummary['phone_clicks'] ?? 0) ?> · Email <?= $fmt($trafficSummary['email_clicks'] ?? 0) ?></small></div>
            <div class="traffic-kpi"><span>Sesi berinteraksi</span><strong><?= $fmt($trafficSummary['engaged_sessions'] ?? 0) ?></strong></div>
            <div class="traffic-kpi"><span>Engagement</span><strong><?= number_format((float) ($trafficSummary['engagement_rate'] ?? 0), 1, ',', '.') ?>%</strong><small>Sesi dengan interaksi atau durasi ≥10 detik</small></div>
        </div>
        <div class="traffic-tables">
            <div class="card"><div class="h3">Tren harian</div><div class="traffic-scroll"><table class="traffic-table"><thead><tr><th>Tanggal</th><th>Pageviews</th><th>Pengunjung</th><th>Klik CTA</th></tr></thead><tbody>
                <?php foreach ($traffic['daily'] as $row): ?><tr><td><?= esc($row['date']) ?></td><td><?= $fmt($row['pageviews']) ?></td><td><?= $fmt($row['visitors']) ?></td><td><?= $fmt($row['cta_clicks']) ?></td></tr><?php endforeach; ?>
                <?php if (!$traffic['daily']): ?><tr><td colspan="4" class="traffic-empty">Belum ada data pada periode ini.</td></tr><?php endif; ?>
            </tbody></table></div></div>
            <div class="card"><div class="h3">Tujuan klik teratas</div><div class="traffic-scroll"><table class="traffic-table"><thead><tr><th>Jenis</th><th>Tujuan</th><th>Klik</th><th>Pengunjung</th></tr></thead><tbody>
                <?php foreach ($traffic['topClicks'] as $row): ?><tr><td><?= esc(['whatsapp'=>'WhatsApp','external'=>'Tautan eksternal','phone'=>'Telepon','email'=>'Email'][$row['event_type']] ?? $row['event_type']) ?></td><td><?= esc($row['destination'] ?: '—') ?></td><td><?= $fmt($row['clicks']) ?></td><td><?= $fmt($row['visitors']) ?></td></tr><?php endforeach; ?>
                <?php if (!$traffic['topClicks']): ?><tr><td colspan="4" class="traffic-empty">Belum ada klik CTA tercatat.</td></tr><?php endif; ?>
            </tbody></table></div></div>
            <div class="card"><div class="h3">Sumber kunjungan</div><div class="traffic-scroll"><table class="traffic-table"><thead><tr><th>Sumber / referrer</th><th>Sesi</th><th>Pengunjung</th></tr></thead><tbody>
                <?php foreach ($traffic['sources'] as $row): ?><tr><td><?= esc($row['source'] ?: 'Direct') ?></td><td><?= $fmt($row['sessions']) ?></td><td><?= $fmt($row['visitors']) ?></td></tr><?php endforeach; ?>
                <?php if (!$traffic['sources']): ?><tr><td colspan="3" class="traffic-empty">Belum ada sumber kunjungan.</td></tr><?php endif; ?>
            </tbody></table></div></div>
            <div class="card"><div class="h3">Perangkat</div><div class="traffic-scroll"><table class="traffic-table"><thead><tr><th>Jenis perangkat</th><th>Sesi</th><th>Pengunjung</th></tr></thead><tbody>
                <?php foreach ($traffic['devices'] as $row): ?><tr><td><?= esc(ucfirst($row['device'])) ?></td><td><?= $fmt($row['sessions']) ?></td><td><?= $fmt($row['visitors']) ?></td></tr><?php endforeach; ?>
                <?php if (!$traffic['devices']): ?><tr><td colspan="3" class="traffic-empty">Belum ada data perangkat.</td></tr><?php endif; ?>
            </tbody></table></div></div>
            <div class="card"><div class="h3">Halaman teratas</div><div class="traffic-scroll"><table class="traffic-table"><thead><tr><th>Halaman</th><th>Pageviews</th><th>Pengunjung</th></tr></thead><tbody>
                <?php foreach ($traffic['topPages'] as $row): ?><tr><td><?= esc($row['path'] ?: '/') ?></td><td><?= $fmt($row['pageviews']) ?></td><td><?= $fmt($row['visitors']) ?></td></tr><?php endforeach; ?>
                <?php if (!$traffic['topPages']): ?><tr><td colspan="3" class="traffic-empty">Belum ada pageview tercatat.</td></tr><?php endif; ?>
            </tbody></table></div></div>
            <div class="card"><div class="h3">Kunjungan terbaru</div><div class="traffic-scroll"><table class="traffic-table"><thead><tr><th>Waktu</th><th>Halaman</th><th>Sumber</th><th>Perangkat</th></tr></thead><tbody>
                <?php foreach ($traffic['recentVisits'] as $row): ?><tr><td><?= esc($row['occurred_at']) ?></td><td><?= esc($row['path']) ?></td><td><?= esc($row['source'] ?? 'Direct') ?></td><td><?= esc(ucfirst($row['device'])) ?></td></tr><?php endforeach; ?>
                <?php if (!$traffic['recentVisits']): ?><tr><td colspan="4" class="traffic-empty">Belum ada kunjungan terbaru.</td></tr><?php endif; ?>
            </tbody></table></div></div>
            <div class="card" style="grid-column:1/-1"><div class="h3">Aktivitas terbaru</div><div class="traffic-scroll"><table class="traffic-table"><thead><tr><th>Waktu</th><th>Aktivitas</th><th>Halaman</th><th>Tujuan</th><th>Perangkat</th></tr></thead><tbody>
                <?php foreach ($traffic['recentActivity'] as $row): ?><tr><td><?= esc($row['occurred_at']) ?></td><td><?= esc(['pageview'=>'Melihat halaman','whatsapp'=>'Klik WhatsApp','external'=>'Klik tautan eksternal','phone'=>'Klik telepon','email'=>'Klik email'][$row['event_type']] ?? $row['event_type']) ?></td><td><?= esc($row['path']) ?></td><td><?= esc($row['destination'] ?: '—') ?></td><td><?= esc(ucfirst($row['device'])) ?></td></tr><?php endforeach; ?>
                <?php if (!$traffic['recentActivity']): ?><tr><td colspan="5" class="traffic-empty">Belum ada aktivitas tercatat.</td></tr><?php endif; ?>
            </tbody></table></div></div>
        </div>
    </section>

    <!-- TOP PATHS -->
    <div class="two-col">
        <div class="card">
            <div class="h3">Top 10 Path — Range Aktif</div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width:70%">Path</th>
                            <th class="right">Kunjungan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topNow as $r): ?>
                        <tr>
                            <td><?= esc($r['path'] ?: '/') ?></td>
                            <td class="right"><?= $fmt($r['jumlah']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="h3">Top 10 Path — Range Sebelumnya</div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width:70%">Path</th>
                            <th class="right">Kunjungan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topPrev as $r): ?>
                        <tr>
                            <td><?= esc($r['path'] ?: '/') ?></td>
                            <td class="right"><?= $fmt($r['jumlah']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- BLACKLIST -->
    <div class="card">
        <div class="h3">IP Blacklist</div>

        <?php if (session()->getFlashdata('ok')): ?>
        <div class="badge green" style="margin-bottom:8px"><?= esc(session()->getFlashdata('ok')) ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('err')): ?>
        <div class="badge red" style="margin-bottom:8px"><?= esc(session()->getFlashdata('err')) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= site_url('analytics/blacklist/add') ?>"
            style="display:flex;gap:8px;flex-wrap:wrap;margin-top:6px;margin-bottom:10px">
            <?= csrf_field() ?>
            <input type="text" name="ip" placeholder="IP" required>
            <input type="text" name="alasan" placeholder="Alasan (opsional)" style="min-width:260px;flex:1">
            <button type="submit" class="btn secondary">Tambah</button>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th style="width:30%">IP</th>
                        <th>Alasan</th>
                        <th style="width:15%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($blacklist as $b): ?>
                    <tr>
                        <td><?= esc($b['ip']) ?></td>
                        <td><?= esc($b['alasan'] ?? '') ?></td>
                        <td><form method="post" action="<?= site_url('analytics/blacklist/del/'.urlencode($b['ip'])) ?>">
                                <?= csrf_field(); ?><button type="submit" class="btn secondary">Hapus</button>
                            </form></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function() {
    const qs = (s, r = document) => r.querySelector(s);
    const fmtNum = (n) => (Number(n) || 0).toLocaleString('id-ID');
    const pct = (now, prev) => {
        prev = Number(prev) || 0;
        now = Number(now) || 0;
        if (prev === 0) return '—';
        const p = ((now - prev) / Math.max(1, prev)) * 100;
        return (p > 0 ? '+' : '') + p.toFixed(1) + ' %';
    };
    const badgeClass = (d) => d > 0 ? 'green' : (d < 0 ? 'red' : 'amber');
    const setTxt = (sel, val) => {
        const el = qs(sel);
        if (el) el.textContent = val;
    };

    // Chart
    const css = getComputedStyle(document.documentElement);
    const brand = (css.getPropertyValue('--merah') || '').trim() || '#e84a49';
    const grey = '#94a3b8';
    const ctx = document.getElementById('chartDaily').getContext('2d');

    const grad = ctx.createLinearGradient(0, 0, 0, 280);
    grad.addColorStop(0, brand + '33');
    grad.addColorStop(1, brand + '05');

    const chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [{
                    label: 'Range Sebelumnya',
                    data: [],
                    tension: .35,
                    borderColor: grey,
                    backgroundColor: 'transparent',
                    pointRadius: 0,
                    borderWidth: 2,
                    fill: false
                },
                {
                    label: 'Range Aktif',
                    data: [],
                    tension: .35,
                    borderColor: brand,
                    backgroundColor: grad,
                    pointRadius: 0,
                    borderWidth: 2,
                    fill: true
                },
            ]
        },
        options: {
            responsive: true,
            interaction: {
                mode: 'index',
                intersect: false
            },
            plugins: {
                legend: {
                    display: true
                }
            },
            scales: {
                x: {
                    grid: {
                        color: '#eef2f7'
                    },
                    ticks: {
                        color: '#6b7280'
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#eef2f7'
                    },
                    ticks: {
                        color: '#6b7280'
                    }
                }
            }
        }
    });

    let resizeTO = null;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTO);
        resizeTO = setTimeout(() => chart.resize(), 120);
    });

    function getFilters() {
        const f = qs('#filterForm');
        const g = n => (f.querySelector(`[name="${n}"]`)?.value ?? '').trim();
        return {
            start: g('start'),
            end: g('end'),
            min_duration: g('min_duration') || 5,
            exclude_low_avg_duration: g('exclude_low_avg_duration') || 0,
            exclude_high_hits_per_day: g('exclude_high_hits_per_day') || 0,
            exclude_ips: g('exclude_ips') || ''
        };
    }
    const toQuery = (o) => Object.entries(o).filter(([, v]) => v !== '' && v != null).map(([k, v]) =>
        `${encodeURIComponent(k)}=${encodeURIComponent(v)}`).join('&');
    const markLastRefresh = (ts) => {
        const el = qs('#lastRefresh');
        if (el) el.textContent = `Terakhir refresh: ${ts}`;
    };

    async function fetchLiveAndRender() {
        try {
            const filters = getFilters();
            const q = toQuery({
                ...filters,
                start: filters.start || '<?= esc($opt['start']) ?>'
            });
            const res = await fetch(`<?= site_url('analytics/live'); ?>?${q}`, {
                cache: 'no-store',
                headers: {
                    'Accept': 'application/json'
                }
            });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const data = await res.json();

            const now = data.summaryNow || {};
            const prev = data.summaryPrev || {};

            // KPI safe updates (tidak crash walau elemen tidak ada)
            setTxt('#kpiTracking', fmtNum(now.total_tracking || 0));
            setTxt('#kpiIp', fmtNum(now.total_ip_unik || 0));
            setTxt('#kpiPath', fmtNum(now.total_path_unik || 0));
            setTxt('#kpiDur', fmtNum(now.total_durasi || 0));

            const applyTrend = (sel, nowVal, prevVal) => {
                const el = qs(sel);
                if (!el) return;
                const d = (Number(nowVal) || 0) - (Number(prevVal) || 0);
                el.classList.remove('green', 'red', 'amber');
                el.classList.add(badgeClass(d));
                el.textContent =
                    `${d>0?'+':(d<0?'-':'±')}${fmtNum(Math.abs(d))} (${pct(nowVal,prevVal)}) vs prev`;
            };
            applyTrend('#kpiTrackingTrend', now.total_tracking, prev.total_tracking);
            applyTrend('#kpiIpTrend', now.total_ip_unik, prev.total_ip_unik);
            applyTrend('#kpiPathTrend', now.total_path_unik, prev.total_path_unik);
            applyTrend('#kpiDurTrend', now.total_durasi, prev.total_durasi);

            // Online sekarang (jika controller mengirimkan onlineNow)
            if (typeof data.onlineNow !== 'undefined') setTxt('#kpiOnline', fmtNum(data.onlineNow));

            // Chart
            const dailyNow = data.dailyNow || [];
            const dailyPrev = data.dailyPrev || [];
            const labels = [...new Set([...dailyPrev.map(d => d.tanggal), ...dailyNow.map(d => d.tanggal)])]
                .sort();
            const mapVal = (arr) => labels.map(d => (arr.find(x => x.tanggal === d)?.hits ?? 0));
            chart.data.labels = labels;
            chart.data.datasets[0].data = mapVal(dailyPrev);
            chart.data.datasets[1].data = mapVal(dailyNow);
            chart.update('none');

            // Top tables
            const renderTop = (root, rows) => {
                const tbody = root.querySelector('tbody');
                if (!tbody) return;
                tbody.innerHTML = (rows || []).map(r =>
                    `<tr><td>${(r.path||'/').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')}</td><td class="right">${fmtNum(r.jumlah||0)}</td></tr>`
                ).join('') || '<tr><td colspan="2" class="right">—</td></tr>';
            };
            const wraps = document.querySelectorAll('.two-col .card .table-wrap');
            if (wraps[0]) renderTop(wraps[0], data.topNow || []);
            if (wraps[1]) renderTop(wraps[1], data.topPrev || []);

            markLastRefresh(data.server_time || new Date().toISOString().slice(0, 19).replace('T', ' '));
        } catch (e) {
            console.error(e);
            markLastRefresh('gagal memuat');
        }
    }

    // Quick Range
    function setDateRangeByDays(days) {
        const end = new Date();
        const start = new Date();
        start.setDate(end.getDate() - (days - 1));
        const toYMD = d => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
        const f = qs('#filterForm');
        f.querySelector('[name="start"]').value = toYMD(start);
        f.querySelector('[name="end"]').value = toYMD(end);
        f.querySelector('[name="period"]').value = String(days);
    }

    function updatePillActive(days) {
        document.querySelectorAll('.pill').forEach(p => p.classList.toggle('active', String(p.dataset.days) ===
            String(days)));
    }
    document.querySelectorAll('.pill').forEach(p => p.addEventListener('click', () => {
        const d = Number(p.dataset.days || 0);
        setDateRangeByDays(d);
        updatePillActive(d);
        qs('#filterForm').requestSubmit();
    }));

    ['start','end'].forEach(name => qs(`#filterForm [name="${name}"]`)?.addEventListener('change', () => {
        qs('#periodField').value = 'custom';
        updatePillActive('');
    }));

    // Set aktif otomatis sesuai rentang saat ini
    (function initPillFromCurrentRange() {
        const f = getFilters();
        if (f.start && f.end) {
            const sd = new Date(f.start + 'T00:00:00'),
                ed = new Date(f.end + 'T00:00:00');
            const diff = Math.round((ed - sd) / 86400000) + 1;
            const preset = [7, 30, 90].find(d => d === diff);
            if (preset && String(<?= json_encode((string) ($opt['period'] ?? 'custom')) ?>) === String(preset)) updatePillActive(preset);
        }
    })();

    // Actions
    const btn = qs('#btnRefresh');
    if (btn) btn.addEventListener('click', () => window.location.reload());

    // First load & auto refresh tiap 30 dtk
    fetchLiveAndRender();
    setInterval(fetchLiveAndRender, 30000);
})();
</script>

<?= $this->endSection(); ?>
