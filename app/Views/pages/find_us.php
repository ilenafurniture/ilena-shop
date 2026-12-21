<?php
$english = !empty($isEnglish);
$config = is_array($config ?? null) ? $config : [];
$title = (string) ($config[$english ? 'title_en' : 'title_id'] ?? ($english ? 'Find Ilena near you' : 'Temukan Ilena di dekat Anda'));
$intro = (string) ($config[$english ? 'intro_en' : 'intro_id'] ?? '');
$buttons = is_array($config['buttons'] ?? null) ? $config['buttons'] : [];
$groups = [];
foreach ($buttons as $button) {
    if (!is_array($button)) continue;
    $label = trim((string) ($button[$english ? 'label_en' : 'label_id'] ?? ''));
    $href = trim((string) ($button['url'] ?? ''));
    if ($label === '' || $href === '') continue;
    $group = trim((string) ($button[$english ? 'group_en' : 'group_id'] ?? ''));
    if ($group === '') $group = $english ? 'More from Ilena' : 'Lainnya dari Ilena';
    $groups[$group][] = ['label' => $label, 'url' => $href];
}
$languageUrl = site_url('language/' . ($english ? 'id' : 'en') . '?return=' . rawurlencode('/find-us'));
?>
<!doctype html>
<html lang="<?= $english ? 'en' : 'id'; ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f2eee8">
    <meta name="description" content="<?= esc($intro, 'attr'); ?>">
    <title><?= esc($title); ?> · ILENA Furniture</title>
    <link rel="icon" href="<?= base_url('img/logo/N.png'); ?>" type="image/png">
    <style>
        :root{color-scheme:light;--paper:#f2eee8;--surface:#faf8f5;--ink:#262320;--muted:#615b55;--line:#d3cbc2;--red:#8e302c;--wood:#a17c5a}*{box-sizing:border-box}html{background:var(--paper)}body{min-height:100svh;margin:0;color:var(--ink);background:var(--paper);font-family:"Segoe UI",Arial,sans-serif;-webkit-font-smoothing:antialiased}.findus{width:min(100% - 44px,1100px);margin:0 auto;padding:30px 0 22px}.findus__masthead{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:0 0 20px;border-bottom:1px solid var(--line)}.findus__brand{display:inline-flex;align-items:center;gap:15px;color:var(--ink);text-decoration:none}.findus__brand img{display:block;width:178px;height:48px;object-fit:contain;object-position:left center}.findus__brand-label{padding-left:15px;border-left:1px solid var(--line);font-size:10px;font-weight:650;letter-spacing:.04em;color:var(--muted)}.findus__language{display:inline-grid;place-items:center;min-width:46px;min-height:42px;padding:0 11px;border:1px solid var(--line);color:var(--ink);font-size:11px;font-weight:750;text-decoration:none;transition:background .18s ease,color .18s ease}.findus__language:hover{background:var(--ink);color:var(--surface)}.findus__main{display:grid;grid-template-columns:minmax(260px,.78fr) minmax(0,1.22fr);gap:clamp(42px,8vw,120px);align-items:start;padding:clamp(42px,8vh,82px) 0 36px}.findus__intro-col{position:sticky;top:24px}.findus__kicker{display:flex;align-items:center;gap:10px;margin:0;color:var(--red);font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}.findus__kicker:before{content:"";width:24px;height:2px;background:var(--red)}.findus h1{max-width:460px;margin:22px 0 19px;font-family:Georgia,"Times New Roman",serif;font-size:clamp(43px,6.3vw,76px);font-weight:400;line-height:.99;letter-spacing:-.055em}.findus__intro{max-width:350px;margin:0;color:var(--muted);font-size:15px;line-height:1.78}.findus__signature{display:flex;align-items:center;gap:12px;margin-top:clamp(42px,9vh,100px);color:var(--muted);font-size:10px;letter-spacing:.07em}.findus__signature:before{content:"";width:34px;height:1px;background:var(--wood)}.findus__directory{min-width:0}.findus__group+.findus__group{margin-top:34px;padding-top:25px;border-top:1px solid var(--line)}.findus__group-title{display:flex;align-items:baseline;justify-content:space-between;gap:15px;margin:0 0 8px;font-family:Georgia,"Times New Roman",serif;font-size:22px;font-weight:400;letter-spacing:-.02em}.findus__group-title small{color:var(--muted);font-family:"Segoe UI",Arial,sans-serif;font-size:10px;font-weight:650;letter-spacing:.04em}.findus__list{margin:0;padding:0;list-style:none}.findus__item{border-bottom:1px solid var(--line)}.findus__item-link{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:18px;min-height:69px;padding:12px 0;color:var(--ink);text-decoration:none}.findus__item-name{font-size:15px;font-weight:650;line-height:1.35;transition:color .16s ease}.findus__item-action{display:inline-flex;align-items:center;gap:10px;color:var(--muted);font-size:10px;font-weight:700;letter-spacing:.025em;white-space:nowrap}.findus__item-action:after{display:grid;place-items:center;width:30px;height:30px;border:1px solid #bcb2a8;border-radius:50%;content:"↗";color:var(--red);font-size:15px;transition:background .16s ease,border-color .16s ease,color .16s ease}.findus__item-link:hover .findus__item-name{color:var(--red)}.findus__item-link:hover .findus__item-action:after{border-color:var(--red);background:var(--red);color:#fff}.findus__item-link:focus-visible,.findus__language:focus-visible,.findus__brand:focus-visible{outline:2px solid var(--red);outline-offset:4px}.findus__empty{padding:17px 0;border-top:1px solid var(--line);border-bottom:1px solid var(--line);color:var(--muted);font-size:13px;line-height:1.7}.findus__empty a{color:var(--red);font-weight:700}.findus__footer{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:16px 0 0;border-top:1px solid var(--line);color:var(--muted);font-size:10px}.findus__footer strong{color:var(--ink);font-size:10px;letter-spacing:.12em}.findus__footer a{color:var(--muted);text-decoration:none}.findus__footer a:hover{color:var(--red)}@media(max-width:760px){.findus{width:min(100% - 32px,560px);padding-top:18px}.findus__masthead{padding-bottom:14px}.findus__brand img{width:148px;height:42px}.findus__brand-label{font-size:9px}.findus__main{grid-template-columns:1fr;gap:32px;padding:35px 0 28px}.findus__intro-col{position:static}.findus h1{max-width:480px;margin:18px 0 12px;font-size:clamp(44px,12vw,64px)}.findus__intro{max-width:500px;font-size:14px}.findus__signature{display:none}.findus__group+.findus__group{margin-top:27px;padding-top:20px}.findus__group-title{font-size:20px}.findus__item-link{min-height:62px}}@media(max-width:400px){.findus__brand{gap:10px}.findus__brand img{width:124px}.findus__brand-label{padding-left:10px;font-size:8px}.findus__item-link{gap:8px}.findus__item-name{font-size:14px}.findus__item-action{gap:6px;font-size:9px}.findus__item-action:after{width:27px;height:27px}}@media(prefers-reduced-motion:reduce){*,*:before,*:after{scroll-behavior:auto!important;transition:none!important}}
    </style>
</head>
<body>
<main class="findus">
    <header class="findus__masthead"><a class="findus__brand" href="<?= esc(site_url('/'), 'attr'); ?>" aria-label="ILENA Furniture"><img src="<?= esc(base_url('img/logo/ilena-interior-stacked.svg'), 'attr'); ?>" alt="ILENA Furniture" width="178" height="48"><span class="findus__brand-label"><?= $english ? 'Furniture & interior' : 'Furniture & interior'; ?></span></a><a class="findus__language" href="<?= esc($languageUrl, 'attr'); ?>" lang="<?= $english ? 'id' : 'en'; ?>" aria-label="<?= $english ? 'Switch to Indonesian' : 'Switch to English'; ?>"><?= $english ? 'ID' : 'EN'; ?></a></header>
    <div class="findus__main">
        <section class="findus__intro-col"><p class="findus__kicker"><?= $english ? 'Showrooms & partners' : 'Showroom & partner'; ?></p><h1><?= esc($title); ?></h1><p class="findus__intro"><?= esc($intro); ?></p><div class="findus__signature"><?= $english ? 'Find the nearest Ilena destination' : 'Pilih wilayah untuk menemukan Ilena'; ?></div></section>
        <nav class="findus__directory" aria-label="<?= $english ? 'Find Ilena locations and links' : 'Temukan lokasi dan tautan Ilena'; ?>">
            <?php if ($groups === []): ?>
                <p class="findus__empty"><?= $english ? 'The destination list is being updated. Visit the partner directory to see current locations.' : 'Daftar tujuan sedang diperbarui. Buka direktori partner untuk melihat lokasi yang tersedia.'; ?> <a href="<?= esc(site_url('partner'), 'attr'); ?>"><?= $english ? 'Partner directory' : 'Direktori partner'; ?></a></p>
            <?php else: ?>
                <?php foreach ($groups as $group => $items): ?>
                    <section class="findus__group"><h2 class="findus__group-title"><span><?= esc($group); ?></span><small><?= $english ? 'Choose a destination' : 'Pilih tujuan'; ?></small></h2><ul class="findus__list">
                        <?php foreach ($items as $item): $external = preg_match('/^https?:\/\//i', $item['url']) === 1; ?>
                            <li class="findus__item"><a class="findus__item-link" href="<?= esc($item['url'], 'attr'); ?>" <?= $external ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>><span class="findus__item-name"><?= esc($item['label']); ?></span><span class="findus__item-action"><?= $english ? 'Open' : 'Buka'; ?></span></a></li>
                        <?php endforeach; ?>
                    </ul></section>
                <?php endforeach; ?>
            <?php endif; ?>
        </nav>
    </div>
    <footer class="findus__footer"><strong>ILENA FURNITURE</strong><a href="<?= esc(site_url('partner'), 'attr'); ?>"><?= $english ? 'All store locations' : 'Semua lokasi toko'; ?></a></footer>
</main>
</body>
</html>
