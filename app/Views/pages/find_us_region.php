<?php
$english = !empty($isEnglish);
$partners = is_array($partners ?? null) ? $partners : [];
$regionTitle = (string) ($regionTitle ?? ($english ? 'Central Java' : 'Jawa Tengah'));
$regionSlug = (string) ($regionSlug ?? 'jawa-tengah');
$languageUrl = site_url('language/' . ($english ? 'id' : 'en') . '?return=' . rawurlencode('/find-us/' . $regionSlug));
?>
<!doctype html>
<html lang="<?= $english ? 'en' : 'id'; ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#292624">
    <meta name="description" content="<?= esc($metaDeskripsi ?? '', 'attr'); ?>">
    <title><?= esc($metaJudul ?? $regionTitle); ?> · ILENA Furniture</title>
    <link rel="icon" href="<?= esc(base_url('img/logo/N.png'), 'attr'); ?>" type="image/png">
    <style>
        :root{color-scheme:dark;--ink:#f8f5f1;--muted:#c9c1b8;--line:rgba(255,255,255,.15);--red:#db403d;--paper:#262321;--panel:#302c29}
        *{box-sizing:border-box}html{min-height:100%;background:var(--paper)}body{min-height:100svh;margin:0;color:var(--ink);font-family:Inter,"Avenir Next",system-ui,"Segoe UI",sans-serif;-webkit-font-smoothing:antialiased;background:radial-gradient(ellipse at 50% -15%,#50433a 0,transparent 48%),var(--paper)}
        .region-page{width:min(100% - 32px,760px);min-height:100svh;margin:auto;padding:22px 0 28px;display:flex;flex-direction:column}
        .region-nav{display:flex;align-items:center;justify-content:space-between;gap:12px}.region-back,.region-language{display:inline-flex;min-height:40px;align-items:center;gap:8px;color:var(--muted);font-size:12px;font-weight:650;text-decoration:none}.region-back:hover,.region-language:hover{color:#fff}.region-language{justify-content:center;min-width:42px;padding:0 12px;border:1px solid var(--line);border-radius:999px;color:#fff}
        .region-hero{display:grid;grid-template-columns:76px 1fr;align-items:center;gap:18px;margin:clamp(42px,8vh,88px) 0 30px}.region-logo{display:grid;place-items:center;width:76px;aspect-ratio:1;padding:9px;border:1px solid rgba(255,255,255,.25);border-radius:50%;background:#171615}.region-logo img{width:100%;height:100%;object-fit:contain;border-radius:50%}.region-kicker{margin:0 0 8px;color:#e88b7e;font-size:10px;font-weight:800;letter-spacing:.18em;text-transform:uppercase}.region-hero h1{margin:0;font-family:Georgia,"Times New Roman",serif;font-size:clamp(31px,6vw,48px);font-weight:500;letter-spacing:-.045em;line-height:1.04}.region-intro{max-width:570px;margin:13px 0 0;color:var(--muted);font-size:14px;line-height:1.7}
        .region-section{border-top:1px solid var(--line);padding-top:20px}.region-section-head{display:flex;align-items:end;justify-content:space-between;gap:16px;margin-bottom:14px}.region-section-head h2{margin:0;font-size:16px;font-weight:700;letter-spacing:-.02em}.region-count{color:var(--muted);font-size:11px;white-space:nowrap}.region-list{display:grid;gap:9px}.region-item{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:14px;padding:16px 17px;border:1px solid var(--line);border-radius:10px;background:linear-gradient(115deg,rgba(255,255,255,.055),rgba(255,255,255,.018));transition:border-color .18s ease,background .18s ease}.region-item:hover{border-color:rgba(255,255,255,.34);background:rgba(255,255,255,.07)}.region-item h3{margin:0;font-size:14px;font-weight:700}.region-item p{margin:5px 0 0;color:var(--muted);font-size:11px;line-height:1.55}.region-item a{display:inline-flex;min-height:39px;align-items:center;justify-content:center;gap:7px;padding:0 13px;border:1px solid rgba(255,255,255,.35);border-radius:999px;color:#fff;font-size:11px;font-weight:700;text-decoration:none;white-space:nowrap}.region-item a:hover{border-color:#fff;background:#fff;color:#292624}.region-empty{padding:23px;border:1px dashed var(--line);border-radius:10px;color:var(--muted);font-size:13px;line-height:1.65}.region-empty a{color:#fff}.region-foot{display:flex;justify-content:space-between;gap:12px;margin-top:auto;padding-top:32px;color:var(--muted);font-size:10px}.region-foot strong{color:#fff;letter-spacing:.14em}.region-foot a{color:inherit;text-decoration:none}.region-foot a:hover{color:#fff}
        @media(max-width:520px){.region-page{width:min(100% - 28px,760px);padding-top:16px}.region-hero{grid-template-columns:58px 1fr;gap:13px;margin-top:48px}.region-logo{width:58px;padding:7px}.region-intro{font-size:13px}.region-item{grid-template-columns:1fr;gap:12px;padding:14px}.region-item a{justify-self:start}.region-section-head{align-items:start;flex-direction:column;gap:5px}.region-foot{padding-top:24px}}
        @media(prefers-reduced-motion:reduce){*,*:before,*:after{transition:none!important}}
    </style>
</head>
<body>
<main class="region-page">
    <nav class="region-nav" aria-label="<?= $english ? 'Page navigation' : 'Navigasi halaman'; ?>">
        <a class="region-back" href="<?= esc(site_url('find-us'), 'attr'); ?>"><span aria-hidden="true">←</span><?= $english ? 'Find Us' : 'Temukan Kami'; ?></a>
        <a class="region-language" href="<?= esc($languageUrl, 'attr'); ?>" lang="<?= $english ? 'id' : 'en'; ?>" aria-label="<?= $english ? 'Switch to Indonesian' : 'Switch to English'; ?>"><?= $english ? 'ID' : 'EN'; ?></a>
    </nav>
    <header class="region-hero">
        <a class="region-logo" href="<?= esc(site_url('/'), 'attr'); ?>" aria-label="ILENA Furniture"><img src="<?= esc(base_url('img/logo/ilenabckitam.avif'), 'attr'); ?>" alt="ILENA Furniture" width="126" height="126"></a>
        <div><p class="region-kicker"><?= $english ? 'ILENA PARTNER NETWORK' : 'JARINGAN PARTNER ILENA'; ?></p><h1><?= esc($regionTitle); ?></h1></div>
        <p class="region-intro" style="grid-column:2"><?= $english ? 'Explore ILENA partner stores in ' . $regionTitle . '. Open a location to see its address and directions.' : 'Temukan toko partner ILENA di ' . $regionTitle . '. Pilih lokasi untuk melihat alamat dan petunjuk arah.'; ?></p>
    </header>
    <section class="region-section" aria-labelledby="region-list-title">
        <div class="region-section-head"><h2 id="region-list-title"><?= $english ? 'Stores & partners' : 'Toko & partner'; ?></h2><span class="region-count"><?= number_format(count($partners), 0, ',', '.'); ?> <?= $english ? 'locations' : 'lokasi'; ?></span></div>
        <?php if ($partners === []): ?>
            <p class="region-empty"><?= $english ? 'Partner listings in ' . $regionTitle . ' are being updated. Visit the full partner directory for the latest locations.' : 'Daftar partner ' . $regionTitle . ' sedang diperbarui. Buka direktori partner untuk melihat lokasi terbaru.'; ?> <a href="<?= esc(site_url('partner'), 'attr'); ?>"><?= $english ? 'Open partner directory' : 'Buka direktori partner'; ?></a></p>
        <?php else: ?>
            <div class="region-list">
                <?php foreach ($partners as $partner): ?>
                    <article class="region-item">
                        <div><h3><?= esc($partner['name']); ?></h3><p><?= esc(trim(($partner['city'] !== '' ? $partner['city'] . ' · ' : '') . $partner['address'])); ?></p></div>
                        <a href="<?= esc($partner['maps_url'], 'attr'); ?>" target="_blank" rel="noopener noreferrer"><?= $english ? 'Directions' : 'Petunjuk arah'; ?> <span aria-hidden="true">↗</span></a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <footer class="region-foot"><strong>ILENA FURNITURE</strong><a href="<?= esc(site_url('partner'), 'attr'); ?>"><?= $english ? 'View all partners' : 'Semua partner'; ?> ↗</a></footer>
</main>
</body>
</html>
