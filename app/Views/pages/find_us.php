<?php
$english = !empty($isEnglish);
$config = is_array($config ?? null) ? $config : [];
$title = (string) ($config[$english ? 'title_en' : 'title_id'] ?? ($english ? 'Find Ilena near you' : 'Temukan Ilena di dekat Anda'));
$intro = (string) ($config[$english ? 'intro_en' : 'intro_id'] ?? '');
$buttons = is_array($config['buttons'] ?? null) ? $config['buttons'] : [];
$languageUrl = site_url('language/' . ($english ? 'id' : 'en') . '?return=' . rawurlencode('/find-us'));
?>
<!doctype html>
<html lang="<?= $english ? 'en' : 'id'; ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f6f3ef">
    <meta name="description" content="<?= esc($intro, 'attr'); ?>">
    <title><?= esc($title); ?> · ILENA Furniture</title>
    <link rel="icon" href="<?= base_url('img/logo/N.png'); ?>" type="image/png">
    <style>
        :root{color-scheme:light;--paper:#f6f3ef;--ink:#211f1d;--muted:#746e68;--red:#922e2a;--line:#ddd5cd;--white:#fff}*{box-sizing:border-box}body{min-height:100svh;margin:0;background:radial-gradient(ellipse at 50% -15%,#fff 0,transparent 54%),var(--paper);color:var(--ink);font-family:Inter,"Segoe UI",Arial,sans-serif;-webkit-font-smoothing:antialiased}.findus{width:min(100% - 32px,560px);margin:0 auto;padding:clamp(28px,8vh,76px) 0 28px}.findus__top{display:flex;align-items:center;justify-content:space-between;gap:16px}.findus__logo{display:block;width:148px;height:auto;max-height:54px;object-fit:contain;object-position:left center}.findus__lang{display:inline-flex;align-items:center;justify-content:center;min-width:48px;min-height:38px;padding:0 11px;border:1px solid var(--line);border-radius:999px;background:#fff9;color:var(--ink);font-size:11px;font-weight:800;letter-spacing:.06em;text-decoration:none}.findus__hero{padding:clamp(40px,9vh,86px) 0 27px}.findus__eyebrow{display:flex;align-items:center;gap:10px;color:var(--red);font-size:10px;font-weight:800;letter-spacing:.17em;text-transform:uppercase}.findus__eyebrow:before{width:27px;height:1px;background:var(--red);content:""}.findus h1{max-width:520px;margin:18px 0 12px;font-family:"Plus Jakarta Sans",Inter,"Segoe UI",sans-serif;font-size:clamp(34px,8vw,57px);font-weight:600;line-height:1.03;letter-spacing:-.055em}.findus__intro{max-width:440px;margin:0;color:var(--muted);font-size:14px;line-height:1.75}.findus__links{display:grid;gap:11px;margin-top:22px}.findus__link{position:relative;display:flex;align-items:center;justify-content:space-between;gap:18px;min-height:68px;padding:14px 17px;border:1px solid var(--line);background:var(--white);color:var(--ink);text-decoration:none;transition:transform .18s ease,border-color .18s ease,background .18s ease}.findus__link:hover{transform:translateY(-2px);border-color:#b89087;background:#fffdfb}.findus__link-copy{display:grid;gap:4px}.findus__link-copy strong{font-size:14px;font-weight:700;line-height:1.35}.findus__link-copy small{color:var(--muted);font-size:10px;line-height:1.4}.findus__arrow{display:grid;place-items:center;flex:none;width:34px;height:34px;border:1px solid #e9e2dc;border-radius:50%;color:var(--red);font-size:18px;transition:transform .18s ease}.findus__link:hover .findus__arrow{transform:translateX(2px)}.findus__empty{padding:18px;border:1px dashed #cfc4bb;color:var(--muted);font-size:13px;line-height:1.6}.findus__footer{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:36px;padding-top:18px;border-top:1px solid var(--line);color:var(--muted);font-size:10px}.findus__footer strong{color:var(--ink);font-size:10px;letter-spacing:.1em}.findus__footer a{color:var(--muted);text-decoration:none}.findus__link:focus-visible,.findus__lang:focus-visible,.findus__footer a:focus-visible{outline:2px solid var(--red);outline-offset:3px}@media(max-width:420px){.findus{width:min(100% - 26px,560px);padding-top:26px}.findus__logo{width:130px}.findus__hero{padding-top:54px}.findus h1{font-size:38px}.findus__intro{font-size:13px}.findus__link{min-height:64px;padding:12px 13px}}@media(prefers-reduced-motion:reduce){*,*:before,*:after{scroll-behavior:auto!important;transition:none!important}}
    </style>
</head>
<body>
<main class="findus">
    <header class="findus__top"><a href="<?= esc(site_url('/'), 'attr'); ?>" aria-label="ILENA Furniture"><img class="findus__logo" src="<?= esc(base_url('img/logo/ilena-interior-stacked.svg'), 'attr'); ?>" alt="ILENA Furniture"></a><a class="findus__lang" href="<?= esc($languageUrl, 'attr'); ?>" lang="<?= $english ? 'id' : 'en'; ?>" aria-label="<?= $english ? 'Switch to Indonesian' : 'Switch to English'; ?>"><?= $english ? 'ID' : 'EN'; ?></a></header>
    <section class="findus__hero"><span class="findus__eyebrow"><?= $english ? 'Find your Ilena' : 'Temukan Ilena'; ?></span><h1><?= esc($title); ?></h1><p class="findus__intro"><?= esc($intro); ?></p></section>
    <nav class="findus__links" aria-label="<?= $english ? 'Ilena links' : 'Tautan Ilena'; ?>">
        <?php foreach ($buttons as $button): ?>
            <?php
            if (!is_array($button)) continue;
            $label = trim((string) ($button[$english ? 'label_en' : 'label_id'] ?? ''));
            $href = trim((string) ($button['url'] ?? ''));
            if ($label === '' || $href === '') continue;
            $external = preg_match('/^https?:\/\//i', $href) === 1;
            $isWeb = preg_match('/^https?:/i', $href) === 1;
            ?>
            <a class="findus__link" href="<?= esc($href, 'attr'); ?>" <?= $external ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>>
                <span class="findus__link-copy"><strong><?= esc($label); ?></strong><?php if ($external): ?><small><?= esc((string) (parse_url($href, PHP_URL_HOST) ?: '')); ?></small><?php elseif (str_starts_with($href, 'tel:')): ?><small><?= $english ? 'Call Ilena' : 'Hubungi melalui telepon'; ?></small><?php elseif (str_starts_with($href, 'mailto:')): ?><small><?= $english ? 'Send an email' : 'Kirim email'; ?></small><?php endif; ?></span>
                <span class="findus__arrow" aria-hidden="true"><?= $isWeb && !$external ? '→' : '↗'; ?></span>
            </a>
        <?php endforeach; ?>
        <?php if ($buttons === []): ?><p class="findus__empty"><?= $english ? 'Our links are being updated. Please visit the partner directory for store locations.' : 'Tautan sedang diperbarui. Silakan kunjungi direktori partner untuk melihat lokasi toko.'; ?> <a href="<?= esc(site_url('partner'), 'attr'); ?>"><?= $english ? 'Open partner directory' : 'Buka direktori partner'; ?></a></p><?php endif; ?>
    </nav>
    <footer class="findus__footer"><strong>ILENA FURNITURE</strong><span><?= $english ? 'Thoughtfully made for your home.' : 'Hadir untuk melengkapi rumah Anda.'; ?></span></footer>
</main>
</body>
</html>
