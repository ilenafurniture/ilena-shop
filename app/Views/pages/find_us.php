<?php
$english = !empty($isEnglish);
$config = is_array($config ?? null) ? $config : [];
$title = (string) ($config[$english ? 'title_en' : 'title_id'] ?? ($english ? 'Find an Ilena store near you' : 'Temukan toko Ilena di sekitar Anda'));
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
$connectGroups = [];
$locationGroups = [];
foreach ($groups as $group => $items) {
    if (count($items) > 1) $connectGroups[$group] = $items;
    else $locationGroups[$group] = $items[0];
}
$languageUrl = site_url('language/' . ($english ? 'id' : 'en') . '?return=' . rawurlencode('/find-us'));
$partnerUrl = site_url('partner');
$logoPath = (string) ($config['logo_image'] ?? 'img/logo/ilenabckitam.avif');
$backgroundPath = (string) ($config['background_image'] ?? 'img/find-us/find-us-background.jpg');
$backgroundPosition = (string) ($config['background_position'] ?? 'center center');
if (!in_array($backgroundPosition, ['center center', 'center top', 'center bottom', 'left center', 'right center'], true)) $backgroundPosition = 'center center';
$overlayOpacity = max(0, min(88, (int) ($config['overlay_opacity'] ?? 68))) / 100;
$logoUrl = base_url($logoPath);
$backgroundUrl = base_url($backgroundPath);
?>
<!doctype html>
<html lang="<?= $english ? 'en' : 'id'; ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#292624">
    <meta name="description" content="<?= esc($intro !== '' ? $intro : $title, 'attr'); ?>">
    <title><?= esc($title); ?> · ILENA Furniture</title>
    <link rel="icon" href="<?= esc(base_url('img/logo/N.png'), 'attr'); ?>" type="image/png">
    <link rel="preload" as="image" href="<?= esc($backgroundUrl, 'attr'); ?>" fetchpriority="high">
    <style>
        :root{color-scheme:dark;--paper:#292624;--ink:#fff;--muted:rgba(255,255,255,.82);--line:rgba(255,255,255,.38);--red:#f12e37;--warm:#a17c5a}
        *{box-sizing:border-box}
        html{min-height:100%;background:var(--paper)}
        body{min-height:100svh;margin:0;color:var(--ink);font-family:Inter,"Avenir Next",system-ui,"Segoe UI",sans-serif;-webkit-font-smoothing:antialiased;background:#292624}
        .findus{position:relative;isolation:isolate;display:flex;min-height:100svh;flex-direction:column;align-items:center;padding:26px 20px 22px;background-color:#292624;background-image:linear-gradient(145deg,rgba(31,27,24,<?= number_format($overlayOpacity, 2, '.', ''); ?>),rgba(26,24,23,<?= number_format($overlayOpacity, 2, '.', ''); ?>)),url("<?= $backgroundUrl; ?>");background-position:center,<?= $backgroundPosition; ?>;background-size:cover,cover;background-attachment:fixed,fixed}
        .findus__language{position:absolute;z-index:2;top:24px;right:max(22px,calc((100vw - 760px)/2));display:grid;min-width:44px;min-height:42px;place-items:center;padding:0 11px;border:1px solid rgba(255,255,255,.54);border-radius:999px;color:#fff;text-decoration:none;font-size:11px;font-weight:750;letter-spacing:.04em;transition:background .18s ease,border-color .18s ease}
        .findus__language:hover{border-color:#fff;background:rgba(255,255,255,.16)}
        .findus__content{width:min(100%,520px);margin:auto;display:flex;flex-direction:column;align-items:center;text-align:center}
        .findus__brand{display:grid;place-items:center;width:clamp(104px,13vw,126px);aspect-ratio:1;min-height:0;padding:15px;overflow:hidden;background:rgba(17,17,17,.88);border:1px solid rgba(255,255,255,.35);border-radius:50%;box-shadow:0 10px 30px rgba(0,0,0,.24)}
        .findus__brand img{display:block;width:100%;height:100%;object-fit:contain;object-position:center;border-radius:50%}
        .findus__eyebrow{margin:25px 0 0;color:#fff;font-family:Montserrat,"Avenir Next",system-ui,"Segoe UI",sans-serif;font-size:clamp(29px,6vw,42px);font-weight:650;line-height:1.12;letter-spacing:.16em;text-transform:uppercase}
        .findus__intro{max-width:410px;margin:12px 0 0;color:var(--muted);font-size:15px;font-weight:400;line-height:1.65}
        .findus__connect{width:100%;margin-top:34px;padding:23px 25px 25px;border:1px solid rgba(255,255,255,.25);border-radius:18px;background:rgba(29,27,25,.3);box-shadow:0 14px 42px rgba(0,0,0,.12);backdrop-filter:blur(8px)}
        .findus__section-title{margin:0;color:#fff;font-family:Montserrat,"Avenir Next",system-ui,"Segoe UI",sans-serif;font-size:16px;font-weight:700;letter-spacing:.12em;line-height:1.3;text-transform:uppercase}
        .findus__section-copy{margin:7px 0 17px;color:var(--muted);font-size:12px;line-height:1.55}
        .findus__connect-groups{display:grid;gap:9px}
        .findus__connect-group{display:grid;gap:8px}
        .findus__group-label{margin:0;color:rgba(255,255,255,.75);font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase}
        .findus__actions{display:grid;grid-template-columns:minmax(0,1fr);width:min(100%,370px);gap:10px;margin-inline:auto}
        .findus__action{display:flex;min-height:48px;align-items:center;justify-content:space-between;gap:12px;padding:0 15px;border:1.5px solid rgba(255,255,255,.78);border-radius:999px;color:#fff;background:rgba(18,18,18,.3);font-size:12px;font-weight:650;text-align:left;text-decoration:none;transition:background .18s ease,border-color .18s ease,transform .18s ease}
        .findus__action:after{content:"↗";flex:0 0 auto;color:#fff;font-size:17px;font-weight:400}
        .findus__action:hover{transform:translateY(-1px);border-color:#fff;background:rgba(255,255,255,.16)}
        .findus__locations{display:grid;width:100%;gap:11px;margin-top:19px}
        .findus__location{display:grid;justify-items:center;gap:9px;padding:19px 20px 20px;border:1px solid rgba(255,255,255,.25);border-radius:16px;background:rgba(29,27,25,.32);backdrop-filter:blur(8px)}
        .findus__location h2{margin:0;color:#fff;font-family:Montserrat,"Avenir Next",system-ui,"Segoe UI",sans-serif;font-size:14px;font-weight:700;letter-spacing:.11em;line-height:1.35;text-transform:uppercase}
        .findus__location p{max-width:390px;margin:0;color:var(--muted);font-size:12px;line-height:1.55}
        .findus__location-link{display:flex;width:min(100%,370px);min-height:46px;align-items:center;justify-content:center;gap:12px;margin-top:3px;padding:0 16px;border:1.5px solid #fff;border-radius:999px;color:#fff;background:rgba(17,17,17,.28);font-size:11px;font-weight:750;letter-spacing:.09em;text-decoration:none;transition:background .18s ease,color .18s ease,transform .18s ease}
        .findus__location-link:after{content:"↗";font-size:17px;font-weight:400}
        .findus__location-link:hover{transform:translateY(-1px);background:#fff;color:#292624}
        .findus__location-link:hover:after{color:var(--red)}
        .findus__empty{width:100%;margin:20px 0 0;padding:17px;border:1px solid rgba(255,255,255,.3);border-radius:12px;color:var(--muted);font-size:13px;line-height:1.6}
        .findus__empty a{color:#fff;font-weight:750}
        .findus__footer{display:flex;width:min(100%,520px);align-items:center;justify-content:space-between;gap:12px;margin-top:25px;color:rgba(255,255,255,.75);font-size:10px}
        .findus__footer strong{color:#fff;font-size:10px;letter-spacing:.12em}
        .findus__footer a{color:inherit;text-decoration:none}
        .findus__footer a:hover{color:#fff;text-decoration:underline;text-underline-offset:3px}
        .findus a:focus-visible{outline:2px solid #fff;outline-offset:4px}
        @media(max-width:600px){
            body{background-attachment:scroll}
            .findus{background-attachment:scroll,scroll}
            .findus{padding:20px 16px 19px}
            .findus__language{top:17px;right:16px;min-width:40px;min-height:38px}
            .findus__content{margin:45px auto 0}
            .findus__brand{width:108px;padding:13px}
            .findus__eyebrow{margin-top:22px;font-size:clamp(27px,8vw,36px);letter-spacing:.13em}
            .findus__intro{max-width:340px;margin-top:9px;font-size:13px}
            .findus__connect{margin-top:25px;padding:20px 16px;border-radius:15px}
            .findus__section-title{font-size:14px;letter-spacing:.1em}
            .findus__section-copy{margin-bottom:14px;font-size:11px}
            .findus__actions{grid-template-columns:1fr}
            .findus__action{min-height:46px;padding:0 15px}
            .findus__locations{gap:9px;margin-top:13px}
            .findus__location{gap:7px;padding:17px 13px 16px;border-radius:13px}
            .findus__location h2{font-size:12px;letter-spacing:.08em}
            .findus__location p{font-size:11px}
            .findus__location-link{min-height:44px}
            .findus__footer{margin-top:20px}
        }
        @media(max-width:360px){.findus{padding-right:13px;padding-left:13px}.findus__language{right:13px}.findus__content{margin-top:39px}.findus__brand{width:96px;padding:11px}.findus__connect{padding:18px 12px}.findus__location{padding-right:10px;padding-left:10px}}
        @media(prefers-reduced-motion:reduce){*,*:before,*:after{scroll-behavior:auto!important;transition:none!important}}
    </style>
</head>
<body>
<main class="findus">
    <a class="findus__language" href="<?= esc($languageUrl, 'attr'); ?>" lang="<?= $english ? 'id' : 'en'; ?>" aria-label="<?= $english ? 'Switch to Indonesian' : 'Switch to English'; ?>"><?= $english ? 'ID' : 'EN'; ?></a>
    <div class="findus__content">
        <a class="findus__brand" href="<?= esc(site_url('/'), 'attr'); ?>" aria-label="ILENA Furniture homepage"><img src="<?= esc($logoUrl, 'attr'); ?>" alt="ILENA Interior" width="126" height="126"></a>
        <h1 class="findus__eyebrow"><?= $english ? 'Find Us' : 'Temukan Kami'; ?></h1>
        <p class="findus__intro"><?= esc($intro !== '' ? $intro : $title); ?></p>

        <?php if ($connectGroups !== []): ?>
            <section class="findus__connect" aria-labelledby="findusConnectTitle">
                <h2 class="findus__section-title" id="findusConnectTitle"><?= $english ? 'Connect with us' : 'Terhubung dengan Ilena'; ?></h2>
                <p class="findus__section-copy"><?= esc($title); ?></p>
                <div class="findus__connect-groups">
                    <?php foreach ($connectGroups as $group => $items): ?>
                        <div class="findus__connect-group">
                            <?php if (count($connectGroups) > 1): ?><h3 class="findus__group-label"><?= esc($group); ?></h3><?php endif; ?>
                            <div class="findus__actions">
                                <?php foreach ($items as $item): $external = preg_match('/^https?:\/\//i', $item['url']) === 1; ?>
                                    <a class="findus__action" href="<?= esc($item['url'], 'attr'); ?>" <?= $external ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>><?= esc($item['label']); ?></a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <div class="findus__locations" aria-label="<?= $english ? 'Find an Ilena location' : 'Temukan lokasi Ilena'; ?>">
            <?php if ($locationGroups === [] && $connectGroups === []): ?>
                <p class="findus__empty"><?= $english ? 'The destination list is being updated.' : 'Daftar tujuan sedang diperbarui.'; ?> <a href="<?= esc($partnerUrl, 'attr'); ?>"><?= $english ? 'View partner locations' : 'Lihat lokasi partner'; ?></a></p>
            <?php else: ?>
                <?php foreach ($locationGroups as $group => $item): $external = preg_match('/^https?:\/\//i', $item['url']) === 1; ?>
                    <section class="findus__location">
                        <h2><?= esc($group); ?></h2>
                        <p><?= $english ? 'Find Ilena Furniture products and partners in ' : 'Temukan produk dan partner Ilena Furniture di '; ?><?= esc($group); ?></p>
                        <a class="findus__location-link" href="<?= esc($item['url'], 'attr'); ?>" <?= $external ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>><?= esc($item['label']); ?></a>
                    </section>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <footer class="findus__footer"><strong>ILENA FURNITURE</strong><a href="<?= esc($partnerUrl, 'attr'); ?>"><?= $english ? 'All store locations' : 'Semua lokasi toko'; ?> ↗</a></footer>
</main>
</body>
</html>
