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
        :root{color-scheme:dark;--paper:#25221f;--surface:#302c29;--ink:#f8f5f1;--muted:#bdb5ac;--line:rgba(255,255,255,.14);--accent:#df5149}
        *{box-sizing:border-box}
        html,body{min-height:100%;margin:0;background:var(--paper)}
        body{color:var(--ink);font-family:Inter,"Avenir Next",system-ui,"Segoe UI",sans-serif;-webkit-font-smoothing:antialiased}
        .region-page{display:flex;flex-direction:column;width:min(100% - 40px,760px);min-height:100svh;margin:auto;padding:22px 0 25px}
        .region-nav{display:flex;align-items:center;justify-content:space-between;gap:16px}
        .region-back,.region-language{display:inline-flex;align-items:center;min-height:40px;color:var(--muted);font-size:12px;font-weight:600;text-decoration:none;transition:color .16s ease}
        .region-back{gap:9px}.region-back span{font-size:17px}.region-back:hover,.region-language:hover{color:#fff}
        .region-language{justify-content:center;min-width:42px;padding:0 12px;border:1px solid var(--line);border-radius:5px;color:var(--ink)}
        .region-hero{display:flex;flex-direction:column;align-items:center;gap:12px;margin:clamp(38px,7vh,66px) 0 30px;text-align:center}
        .region-logo{display:grid;place-items:center;width:72px;aspect-ratio:1;padding:8px;border:1px solid var(--line);border-radius:50%;background:#171615}
        .region-logo img{display:block;width:100%;height:100%;object-fit:contain;border-radius:50%}
        .region-kicker{margin:0 0 6px;color:#df8c7e;font-size:10px;font-weight:750;letter-spacing:.15em;text-transform:uppercase}
        .region-hero h1{margin:0;font-family:Georgia,"Times New Roman",serif;font-size:clamp(34px,5.5vw,48px);font-weight:500;letter-spacing:-.035em;line-height:1.05}
        .region-intro{max-width:520px;margin:0;color:var(--muted);font-size:14px;line-height:1.55;text-align:center}
        .region-section{padding-top:19px;border-top:1px solid var(--line)}
        .region-section-head{display:grid;justify-items:center;gap:5px;margin-bottom:12px;text-align:center}
        .region-section-head h2{margin:0;font-size:17px;font-weight:650;letter-spacing:-.02em}
        .region-count{color:var(--muted);font-size:11px;white-space:nowrap}
        .region-list{display:grid;gap:8px}
        .region-item{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:16px;padding:15px 16px;border:1px solid var(--line);background:var(--surface);transition:border-color .16s ease,background .16s ease}
        .region-item:hover{border-color:rgba(255,255,255,.3);background:#36312d}
        .region-item>div{min-width:0}
        .region-item h3{margin:0;font-size:14px;font-weight:680;line-height:1.35}
        .region-item p{overflow:hidden;margin:4px 0 0;color:var(--muted);font-size:12px;line-height:1.5;text-overflow:ellipsis;white-space:nowrap}
        .region-item a{display:inline-flex;align-items:center;justify-content:center;min-height:38px;padding:0 13px;border:1px solid rgba(255,255,255,.27);color:var(--ink);font-size:11px;font-weight:650;text-decoration:none;white-space:nowrap}
        .region-item a:hover{border-color:var(--accent);color:#fff;background:rgba(223,81,73,.12)}
        .region-empty{margin:0;padding:16px 0;color:var(--muted);font-size:13px;line-height:1.55}
        .region-empty a{color:#fff;text-underline-offset:3px}
        .region-foot{display:flex;justify-content:space-between;gap:12px;margin-top:auto;padding-top:28px;color:var(--muted);font-size:10px}
        .region-foot strong{color:var(--ink);font-size:10px;letter-spacing:.13em}
        .region-foot a{color:inherit;text-decoration:none}.region-foot a:hover{color:#fff}
        .region-page a:focus-visible{outline:2px solid var(--accent);outline-offset:4px}
        @media(max-width:520px){
            .region-page{width:min(100% - 30px,760px);padding-top:15px}
            .region-hero{gap:10px;margin-top:44px;margin-bottom:24px}
            .region-logo{width:54px;padding:6px}.region-hero h1{font-size:clamp(31px,8vw,40px)}
            .region-intro{font-size:13px}.region-section{padding-top:16px}
            .region-item{grid-template-columns:minmax(0,1fr) auto;gap:9px;padding:13px 12px}
            .region-item h3{font-size:13px}.region-item p{font-size:11px}
            .region-item a{min-height:36px;padding:0 10px;font-size:10px}
        }
        @media(max-width:380px){.region-item{grid-template-columns:1fr}.region-item a{justify-self:start}.region-section-head{gap:4px}}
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
        <div><p class="region-kicker"><?= $english ? 'ILENA PARTNERS' : 'PARTNER ILENA'; ?></p><h1><?= esc($regionTitle); ?></h1></div>
        <p class="region-intro"><?= $english ? 'Find an ILENA partner in ' . $regionTitle . '.' : 'Cari partner ILENA di ' . $regionTitle . '.'; ?></p>
    </header>
    <section class="region-section" aria-labelledby="region-list-title">
        <div class="region-section-head"><h2 id="region-list-title"><?= $english ? 'Partner locations' : 'Lokasi partner'; ?></h2><span class="region-count"><?= number_format(count($partners), 0, ',', '.'); ?> <?= $english ? 'locations' : 'lokasi'; ?></span></div>
        <?php if ($partners === []): ?>
            <p class="region-empty"><?= $english ? 'No partner locations are listed here yet.' : 'Belum ada lokasi partner di wilayah ini.'; ?> <a href="<?= esc(site_url('partner'), 'attr'); ?>"><?= $english ? 'Open partner directory' : 'Buka direktori partner'; ?></a></p>
        <?php else: ?>
            <div class="region-list">
                <?php foreach ($partners as $partner): ?>
                    <article class="region-item">
                        <?php $fullAddress = trim(($partner['city'] !== '' ? $partner['city'] . ' · ' : '') . $partner['address']); ?>
                        <div><h3><?= esc($partner['name']); ?></h3><p title="<?= esc($fullAddress, 'attr'); ?>"><?= esc($fullAddress); ?></p></div>
                        <a href="<?= esc($partner['maps_url'], 'attr'); ?>" target="_blank" rel="noopener noreferrer"><?= $english ? 'Open map' : 'Buka peta'; ?> <span aria-hidden="true">↗</span></a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <footer class="region-foot"><strong>ILENA FURNITURE</strong><a href="<?= esc(site_url('partner'), 'attr'); ?>"><?= $english ? 'View all partners' : 'Semua partner'; ?> ↗</a></footer>
</main>
</body>
</html>
