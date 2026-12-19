<?php
// Shared page parts: <head>, header, footer, product card.

require_once __DIR__ . '/nk.php';
function icon(string $n, int $s = 22): string {
    $p = [
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'cats' => '<circle cx="7.5" cy="7.5" r="3.2"/><path d="M16.5 4.2l3.3 3.3-3.3 3.3-3.3-3.3z"/><circle cx="7.5" cy="16.5" r="3.2"/><circle cx="16.5" cy="16.5" r="3.2"/>',
        'tag' => '<path d="M3.5 12.2V4.5a1 1 0 0 1 1-1h7.7l8.3 8.3a1 1 0 0 1 0 1.4l-7.3 7.3a1 1 0 0 1-1.4 0z"/><circle cx="8" cy="8" r="1.4"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.6 2.6 3.8 5.6 3.8 9s-1.2 6.4-3.8 9c-2.6-2.6-3.8-5.6-3.8-9S9.4 5.6 12 3z"/>',
        'lotus' => '<path d="M12 20c-4.5 0-8-2.5-9-6 3 0 5.6 1.2 7 3M12 20c4.5 0 8-2.5 9-6-3 0-5.6 1.2-7 3M12 20c-2.2-1.8-3.3-4.2-3.3-7S9.8 7.8 12 6c2.2 1.8 3.3 4.2 3.3 7S14.2 18.2 12 20zM8.8 11.2C7.6 9.4 6 8.4 4 8c-.2 1.6.1 3.2.9 4.6M15.2 11.2c1.2-1.8 2.8-2.8 4.8-3.2.2 1.6-.1 3.2-.9 4.6"/>',
        'gem' => '<path d="M6 4h12l3 5-9 11L3 9z"/><path d="M3 9h18M9.5 4 8 9l4 11 4-11-1.5-5"/>',
        'arrow' => '<path d="M4 12h15M14 6l6 6-6 6"/>',
        'bag' => '<path d="M6 7h12l1 13H5L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/>',
        'user' => '<circle cx="12" cy="8" r="3.6"/><path d="M5 20c.8-3.6 3.6-5.6 7-5.6s6.2 2 7 5.6"/>',
        'sort' => '<path d="M4 7h11M4 12h7M4 17h4M18 6v13M15 16l3 3 3-3"/>',
        'heart' => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'card' => '<rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19M6 15h4"/>',
        'home' => '<path d="M4 11 12 4l8 7v9h-5v-6H9v6H4v-9Z"/>',
        'grid' => '<rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/>',
        'truck' => '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
        'shield' => '<path d="M12 3 5 6v5c0 4.5 3 8 7 10 4-2 7-5.5 7-10V6l-7-3Z"/><path d="m9 12 2 2 4-4"/>',
        'cash' => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/>',
        'return' => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/>',
        'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/>',
        'pin' => '<path d="M12 21s-6-5.6-6-11a6 6 0 0 1 12 0c0 5.4-6 11-6 11Z"/><circle cx="12" cy="10" r="2.2"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'chev' => '<path d="m9 6 6 6-6 6"/>',
        'left' => '<path d="m15 6-6 6 6 6"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'minus' => '<path d="M5 12h14"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        'bolt' => '<path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z"/>',
        'star' => '<path d="m12 3 2.8 5.8 6.2.9-4.5 4.4 1.1 6.2L12 17.3l-5.6 3 1.1-6.2L3 9.7l6.2-.9L12 3Z"/>',
        'spark' => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6"/>',
        'leaf' => '<path d="M5 19c0-9 6-14 15-14 0 9-5 15-14 15"/><path d="M5 19 13 11"/>',
        'check' => '<path d="m5 12 5 5 9-10"/>',
        'fb' => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8Z"/>',
        'ig' => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.3" cy="6.7" r=".6"/>',
        'tt' => '<path d="M14 3v11a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.5 2.6 2.4 4.5 5 4.8"/>',
        'yt' => '<rect x="3" y="6" width="18" height="12" rx="4"/><path d="m10 9.5 5 2.5-5 2.5Z"/>',
    ];
    if ($n === 'wa') return '<svg class="ic" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.7-1.4.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3Z"/></svg>';
    return '<svg class="ic" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

function page_head(string $title, string $desc = '', string $image = '', string $active = ''): void {
    ob_start('ll_img_filter');
    $name = S('shop_name');
    $full = $title === '' ? (S('meta_title') !== '' ? S('meta_title') : $name . ' | ' . S('shop_sub') . ' Shop in Bangladesh') : $title . ' | ' . $name;
    track_visit((string)($GLOBALS['route'] ?? ''));
    $desc = $desc !== '' ? $desc : S('meta_desc');
    if (mb_strlen($desc) < 100) $desc = rtrim($desc, '. ') . ($desc !== '' ? '. ' : '') . 'Original products at ' . $name . ', cash on delivery all over Bangladesh.';
    $img = $image !== '' ? $image : url('assets/img/share.jpg');
    if (!preg_match('~^https?://~', $img)) $img = site_origin() . $img;
    $route = (string)($GLOBALS['route'] ?? '');
    $canon = abs_url($GLOBALS['ll_canon'] ?? $route);
    $first = explode('/', $route)[0];
    $noindex = !empty($GLOBALS['ll_noindex']) || in_array($first, ['cart', 'checkout', 'wishlist', 'track', 'order', 'search'], true);
    $GLOBALS['ll_active'] = $active;
    $cssv = @filemtime(LL_ROOT . '/assets/css/site.css') ?: 1;
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($full) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php if (S('meta_keywords') !== ''): ?><meta name="keywords" content="<?= e(S('meta_keywords')) ?>">
<?php endif; ?><meta name="theme-color" content="#9e1b34">
<meta property="og:title" content="<?= e($full) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:image" content="<?= e($img) ?>">
<meta property="og:type" content="<?= $first === 'p' ? 'product' : 'website' ?>">
<meta property="og:url" content="<?= e($canon) ?>">
<meta property="og:site_name" content="<?= e($name) ?>">
<meta property="og:locale" content="en_US">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($full) ?>">
<meta name="twitter:description" content="<?= e($desc) ?>">
<meta name="twitter:image" content="<?= e($img) ?>">
<?php if ($noindex): ?><meta name="robots" content="noindex, follow">
<?php else: ?><link rel="canonical" href="<?= e($canon) ?>">
<meta name="robots" content="index, follow, max-image-preview:large">
<?php endif; if (S('gsv') !== ''): ?><meta name="google-site-verification" content="<?= e(S('gsv')) ?>">
<?php endif; if ($route === ''): ?><script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'Organization', '@id' => abs_url() . '#org', 'name' => $name, 'url' => abs_url(), 'logo' => site_origin() . url('assets/img/icon-512.png'), 'sameAs' => array_values(array_filter([S('facebook'), S('instagram')])), 'contactPoint' => array_filter(['@type' => 'ContactPoint', 'telephone' => has_phone() ? S('phone') : '', 'contactType' => 'customer service', 'areaServed' => 'BD'])],
    ['@type' => 'WebSite', '@id' => abs_url() . '#web', 'name' => $name, 'url' => abs_url(), 'publisher' => ['@id' => abs_url() . '#org'], 'potentialAction' => ['@type' => 'SearchAction', 'target' => abs_url('search') . '?q={q}', 'query-input' => 'required name=q']],
]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php endif; ?><link rel="icon" href="<?= url('assets/img/favicon-32.png') ?>?v=3" sizes="32x32"><link rel="icon" href="<?= url('assets/img/favicon-48.png') ?>?v=3" sizes="48x48">
<link rel="icon" href="<?= url('assets/img/icon-192.png') ?>?v=3" sizes="192x192">
<link rel="apple-touch-icon" href="<?= url('assets/img/apple-touch-icon.png') ?>?v=3">
<link rel="manifest" href="<?= url('assets/site.webmanifest') ?>">
<?php if (!empty($GLOBALS['ll_preload'])): [$pa, $pb] = $GLOBALS['ll_preload']; ?><link rel="preload" as="image" href="<?= e($pa) ?>"<?php if ($pb !== $pa): ?> imagesrcset="<?= e($pa) ?> 900w, <?= e($pb) ?> 2000w" imagesizes="60vw"<?php endif; ?> fetchpriority="high">
<?php endif; ?><link rel="preload" href="<?= url('assets/fonts/jost-n.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= url('assets/fonts/cormorant-garamond-n.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= url('assets/fonts/great-vibes-n.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= url('assets/css/site.css') ?>?v=<?= $cssv ?>">
<?php if (S('pixel_id') !== ''): ?>
<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','<?= e(S('pixel_id')) ?>');fbq('track','PageView');</script>
<?php endif; if (S('ga_id') !== ''): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= e(S('ga_id')) ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','<?= e(S('ga_id')) ?>');</script>
<?php endif; ?>
</head>
<?php $bc = trim((defined('LL_DEMO') ? 'demo ' : '') . ($GLOBALS['ll_body'] ?? '')); ?><body<?= $bc !== '' ? ' class="' . e($bc) . '"' : '' ?>>

<?php site_header();
}

/** Payment method badges (text wordmarks, no logos). Shows only what the shop really takes. */
function pay_badges(?array $only = null): string {
    $all = ['visa' => 'VISA', 'mc' => 'Mastercard', 'amex' => 'AMEX', 'nexus' => 'Nexus', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket', 'upay' => 'Upay', 'cod' => 'Cash on Delivery'];
    if ($only === null) {
        $only = [];
        $online = false; if (S('online_on') === '1') { require_once LL_ROOT . '/inc/pay.php'; $online = function_exists('ll_ssl_ready') && ll_ssl_ready(); }
        if ($online) $only = ['visa', 'mc', 'amex', 'bkash', 'nagad', 'rocket', 'upay'];
        else foreach (['bkash', 'nagad', 'rocket', 'upay'] as $k) if (S($k . '_on') === '1' && S($k . '_number') !== '') $only[] = $k;
        if (S('cod_on') === '1' || !$only) $only[] = 'cod';
        if (!$online) $soon = array_intersect(['bkash', 'nagad', 'rocket', 'upay'], $only) ? ['visa', 'mc', 'amex'] : ['visa', 'mc', 'amex', 'bkash', 'nagad', 'rocket'];
    }
    $t = fn($k) => is_file(LL_ROOT . '/assets/img/pay/' . $k . '.svg') ? '<i class="pl pl-' . $k . '"><img src="' . url('assets/img/pay/' . $k . '.svg') . '" alt="' . e($all[$k]) . '" title="' . e($all[$k]) . '" loading="lazy" width="64" height="24"></i>' : '<i class="pl pl-t pl-' . $k . '">' . ($k === 'cod' ? icon('cash', 15) : '') . '<span>' . e($all[$k]) . '</span></i>';
    $h = '<span class="payb">'; foreach ($only as $k) if (isset($all[$k])) $h .= $t($k);
    if (!empty($soon)) { $h .= '<span class="payb-soon"><em>' . (array_intersect(['bkash', 'nagad', 'rocket', 'upay'], $only) ? 'Cards coming soon' : 'Card &amp; mobile banking coming soon') . '</em>'; foreach ($soon as $k) $h .= $t($k); $h .= '</span>'; }
    return $h . '</span>';
}
function brand_mark(): string {
    return '<a class="brand" href="' . url() . '"><img src="' . url('assets/img/lady-full.webp') . '" alt="" width="84" height="60"><span class="brand-t"><b>' . e(S('shop_name')) . '</b><small>' . e(S('shop_sub')) . '</small></span></a>';
}

function site_header(): void {
    $a = $GLOBALS['ll_active'] ?? '';
    $cats = categories();
    ?>
<a class="skip" href="#main">Skip to content</a>
<header class="hdr">
  <div class="hdr-in wrap">
    <button class="icon-btn only-m" data-open="drawer" aria-label="Menu"><?= icon('menu') ?></button>
    <?= brand_mark() ?>
    <nav class="nk-nav only-d" aria-label="Departments">
      <a href="<?= url(ll_lux() ? 'luxe' : '') ?>" class="nk-home<?= $a === 'home' || $a === 'luxe' ? ' on' : '' ?>">Home</a>
      <?php if (ll_lux()): foreach (array_slice(categories(), 0, 5) as $c): ?><a href="<?= url('c/' . $c['slug']) ?>" class="<?= $a === 'c/' . $c['slug'] ? 'on' : '' ?>"><?= e(preg_replace('~^(Designer|Fine|Luxury|Evening) | Couture$~', '', $c['name'])) ?></a><?php endforeach; else: ?><?php $cd = nk_cur_dept($a); foreach (nk_depts() as $k => $d): if ($a === 'luxe' && $k === 'beauty') continue; ?><a href="<?= url('all/' . $k) ?>" class="nk-dd-a<?= $cd === $k && $a !== 'home' ? ' on' : '' ?>"><?= e($k === 'home' ? 'Home Decor' : $d[0]) ?></a><div class="nk-dd-m"><p><a href="<?= url('all/' . $k) ?>"><b><?= e($d[0]) ?></b></a><small><?= e($d[1]) ?></small></p><ul><?= nk_dept_items($k) ?></ul><?= nk_mm_brands('Top Brands', nk_cat_brands(LL_DEPTS[$k][2], 6), fn($b) => url('brand/' . $b)) ?></div><?php endforeach; ?><?php endif; ?>
<?php if (!ll_lux()): ?>
      <div class="nk-more"><a href="<?= url('categories') ?>">More<span class="vh"> categories</span> <?= icon('chev', 13) ?></a><div class="nk-more-m">
        <?php foreach (nk_discover() as [$t, $lk, $im]): ?><a href="<?= url($lk) ?>"><?= nk_img($im, '', 300, 400) ?><b><?= e($t) ?></b></a><?php endforeach; ?>
      </div></div><?php else: $lxm = array_map(fn($c) => [$c['name'], 'c/' . $c['slug'], $c['image']], array_slice(categories(), 5));
        $lxm[] = ['Global Luxe', 'luxe-global', 'assets/img/p/lx-gw-lilac-ball.webp']; $lxm[] = ['IndLuxe', 'luxe-ind', 'assets/img/p/lx-br-maroon-velvet.webp']; $lxm[] = ['All Luxe', 'luxe-categories', 'assets/img/p/lx-hl-violet.webp']; ?>
      <div class="nk-more"><a href="<?= url('luxe-categories') ?>">More<span class="vh"> luxe categories</span> <?= icon('chev', 13) ?></a><div class="nk-more-m">
        <?php foreach ($lxm as [$t, $lk, $im]): ?><a href="<?= url($lk) ?>"><?= nk_img($im, '', 300, 400) ?><b><?= e($t) ?></b></a><?php endforeach; ?>
      </div></div><?php endif; ?>
    </nav>
    <form class="search" action="<?= url('search') ?>" role="search">
      <?= icon('search', 19) ?>
      <input type="search" name="q" placeholder="Search for products, styles, sarees..." value="<?= e($_GET['q'] ?? '') ?>" aria-label="Search products">
    </form>
    <?= nk_switch(ll_lux()) ?>
    <?php if (ll_lux()): ?><div class="lx-tip" id="lxTip" hidden><?= icon('gem', 22) ?><p><b>You are now in <?= e(S('shop_name')) ?> Luxe</b><small>Tap Fashion / Luxe to switch stores</small></p><button type="button" onclick="try{localStorage.setItem('llLxTip','1')}catch(e){}this.parentNode.hidden=true">Got it</button></div>
    <script>try{if(!localStorage.getItem('llLxTip'))document.getElementById('lxTip').hidden=false}catch(e){}</script><?php endif; ?>
    <nav class="hdr-act">
      <div class="nk-acc only-d"><a class="icon-btn" href="<?= url('login') ?>" aria-label="Account"><?= icon('user') ?><span>Account</span></a>
        <div class="nk-acc-p"><b>Welcome</b><small>To see your orders and wishlist</small><a class="btn" href="<?= url('login') ?>" data-acc-btn>Login / Signup Now <?= icon('chev', 14) ?></a><hr><a href="<?= url('track') ?>"><?= icon('bag', 17) ?>Orders</a><a href="<?= url('wishlist') ?>"><?= icon('heart', 17) ?>Wishlist</a><a href="<?= wa_on() ? e(wa_link('Hi ' . S('shop_name') . ', I need help.')) . '" target="_blank" rel="noopener' : url('contact') ?>"><?= icon('phone', 17) ?>Help</a></div></div>
      <a class="icon-btn" href="<?= url('wishlist') ?>" aria-label="Wishlist"><?= icon('heart') ?><span class="only-d">Wishlist</span><i class="cnt" data-wish-count hidden>0</i></a>
      <a class="icon-btn" href="<?= url('cart') ?>" data-bag aria-label="Cart"><?= icon('bag') ?><span class="only-d">Cart</span><i class="cnt" data-cart-count hidden>0</i></a>
    </nav>
  </div>
  <?= ll_lux() ? '' : nk_subnav(nk_cur_dept($a)) ?>
</header>
<div class="drawer" id="drawer" hidden>
  <div class="drawer-bg" data-close></div>
  <aside class="drawer-p" role="dialog" aria-label="Menu">
    <div class="drawer-h"><?= brand_mark() ?><button class="icon-btn" data-close aria-label="Close"><?= icon('close') ?></button></div>
    <div class="drawer-c">
      <h2>Categories</h2>
      <div class="dr-depts">
        <?php if (ll_lux()): foreach (categories() as $c): ?><a href="<?= url('c/' . $c['slug']) ?>"><span><b><?= e($c['name']) ?></b><small><?= e($c['tagline']) ?></small></span><img src="<?= e(img_small($c['image'])) ?>" alt="" width="150" height="190" loading="lazy"></a><?php endforeach; else: ?>
        <?php foreach (nk_depts() as $k => $d): ?><a href="<?= url('all/' . $k) ?>" data-sub="<?= $k ?>" style="--bg:<?= e($d[4]) ?>"><span><b><?= e($d[0]) ?></b><small><?= e($d[1]) ?></small></span><img src="<?= e(img_small($d[3])) ?>" alt="" width="150" height="190" loading="lazy"></a><?php endforeach; endif; ?>
      </div>
      <h3><?= ll_lux() ? 'Luxe Edits' : 'Discover' ?></h3>
      <div class="dr-disc">
        <?php foreach (ll_lux() ? [['Couture Edit', 'c/lx-gowns', 'assets/img/p/lx-gw-lilac-ball.webp'], ['Bridal Luxe', 'c/lx-bridal', 'assets/img/p/lx-br-maroon-velvet.webp'], ['Red Carpet', 'c/lx-heels', 'assets/img/p/lx-hl-violet.webp']] : nk_discover() as [$t, $lk, $im]): ?><a href="<?= url($lk) ?>"><img src="<?= e(img_small($im)) ?>" alt="" width="200" height="270" loading="lazy"><b><?= e($t) ?></b></a><?php endforeach; ?>
      </div>
      <nav class="dr-links"><a href="<?= url('login') ?>">Login / My Orders</a><a href="<?= url('brands') ?>">All Brands</a><a href="<?= url('sale') ?>">Sale</a><a href="<?= url('new') ?>">New In</a><a href="<?= url('track') ?>">Track order</a><a href="<?= url('wishlist') ?>">Wishlist</a><?php if (wa_on()): ?><a href="<?= e(wa_link('Hi ' . S('shop_name') . ', I need help.')) ?>" target="_blank" rel="noopener">WhatsApp us</a><?php endif; ?><a href="<?= url('sell') ?>">Sell with us</a><a href="<?= url('about') ?>">About us</a><a href="<?= url('contact') ?>">Contact</a></nav>
    </div>
  </aside>
</div>
<main id="main">
<?php
}

function page_foot(): void {
    $cats = categories();
    $social = array_filter(['fb' => S('facebook'), 'ig' => S('instagram'), 'tt' => S('tiktok'), 'yt' => S('youtube')]);
    ?>
</main>
<section class="perks">
  <div class="wrap perks-in">
    <div><?= icon('shield', 28) ?><b>100% Original</b><span>Checked by hand</span></div>
    <div><?= icon('cash', 28) ?><b>Cash on Delivery</b><span>Pay when you get it</span></div>
    <div><?= icon('truck', 28) ?><b>Fast Delivery</b><span>All over Bangladesh</span></div>
    <div><?= icon('return', 28) ?><b>Easy Exchange</b><span>If anything is wrong</span></div>
  </div>
</section>
<div class="ftr-help"><div class="wrap fh-in">
  <div class="fh-i"><i><?= icon('phone', 18) ?></i><span><small>Need help? Call us<?= wa_on() ? ' or WhatsApp' : '' ?></small><?php if (has_phone()): ?><a href="tel:<?= e(norm_phone(S('phone'))) ?>"><?= e(S('phone')) ?></a><?php else: ?><a href="<?= url('contact') ?>">Contact us</a><?php endif; ?></span></div>
  <div class="fh-i"><i><?= icon('clock', 18) ?></i><span><small>Open every day</small><b>10 am to 10 pm</b></span></div>
  <div class="fh-i"><i><?= icon('cash', 18) ?></i><span><small>Pay when it arrives</small><b>Cash on delivery, all Bangladesh</b></span></div>
  <div class="fh-r"><?php if (wa_on()): ?><a class="fh-b" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener"><?= icon('wa', 16) ?>WhatsApp</a><?php endif; ?><a class="fh-b" href="<?= url('track') ?>"><?= icon('truck', 16) ?>Track order</a><span class="curx" role="group" aria-label="Currency"><button type="button" data-cur="bdt">BDT</button><button type="button" data-cur="usd">USD</button></span></div>
</div></div>
<?php if (is_file(LL_ROOT . '/assets/app/loom-lustre.apk') && !in_array(trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/'), ['checkout', 'cart'], true) && !preg_match('~/(checkout|cart)$~', parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '')): $apk = url('assets/app/loom-lustre.apk'); ?><section class="app2"><div class="wrap app2-in">
  <div class="app2-t">
    <small class="app2-k"><?= e(S('shop_name')) ?> App</small>
    <h3>Your wardrobe,<br><em>one tap away.</em></h3>
    <p>অ্যাপে আরো সহজে কেনাকাটা করুন। Same shop, same prices, faster checkout.</p>
    <ul class="app2-f">
      <li><i><?= icon('bag', 17) ?></i><span><b>Faster checkout</b><small>Your address is saved</small></span></li>
      <li><i><?= icon('truck', 17) ?></i><span><b>Track every order</b><small>From packing to your door</small></span></li>
      <li><i><?= icon('heart', 17) ?></i><span><b>Wishlist everywhere</b><small>Save now, buy later</small></span></li>
    </ul>
    <div class="app2-bs">
      <a class="app2-b" href="<?= $apk ?>" download><svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path fill="#3ddc84" d="M6 18c0 .55.45 1 1 1h1v3.5a1.5 1.5 0 0 0 3 0V19h2v3.5a1.5 1.5 0 0 0 3 0V19h1c.55 0 1-.45 1-1V8H6v10zM3.5 8A1.5 1.5 0 0 0 2 9.5v7a1.5 1.5 0 0 0 3 0v-7A1.5 1.5 0 0 0 3.5 8zm17 0A1.5 1.5 0 0 0 19 9.5v7a1.5 1.5 0 0 0 3 0v-7A1.5 1.5 0 0 0 20.5 8zm-4.97-5.84 1.3-1.3a.5.5 0 0 0-.7-.7l-1.48 1.48A5.9 5.9 0 0 0 12 1c-.96 0-1.86.23-2.66.63L7.85.15a.5.5 0 0 0-.7.7l1.31 1.31A5.97 5.97 0 0 0 6 7h12a5.97 5.97 0 0 0-2.47-4.84zM10 5H9V4h1v1zm5 0h-1V4h1v1z"/></svg><span><small>Download the</small><b>Android App</b></span></a>
      <span class="app2-b off" title="Coming soon"><svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true"><path fill="#34a853" d="M3.6 1.8 13.8 12 3.6 22.2c-.4-.2-.6-.6-.6-1.1V2.9c0-.5.2-.9.6-1.1z"/><path fill="#fbbc04" d="m17.2 8.6-3.4 3.4 3.4 3.4 3.9-2.2c.8-.5.8-1.7 0-2.2l-3.9-2.4z"/><path fill="#4285f4" d="M13.8 12 3.6 22.2c.3.2.8.2 1.2 0l12.4-6.8-3.4-3.4z"/><path fill="#ea4335" d="M13.8 12 17.2 8.6 4.8 1.8c-.4-.2-.9-.2-1.2 0L13.8 12z"/></svg><span><small>Coming soon on</small><b>Google Play</b></span></span>
      <span class="app2-b off" title="Coming soon"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><rect x="6" y="1.5" width="12" height="21" rx="2.6" fill="none" stroke="#fff" stroke-width="1.6"/><path d="M10.5 4h3" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/><circle cx="12" cy="19" r="1" fill="#fff"/></svg><span><small>Coming soon on</small><b>App Store</b></span></span>
    </div>
    <p class="app2-n"><?= icon('shield', 14) ?>Free · Safe download from our own website · Android 7+</p>
  </div>
  <div class="app2-v" aria-hidden="true">
    <div class="app2-glow"></div>
    <div class="ph3 back"><i class="ph3-btn"></i><div class="ph3-sc"><img src="<?= url('assets/img/app/shot-luxe.webp') ?>" alt="" loading="lazy" width="260" height="563"></div><i class="ph3-isl"></i></div>
    <div class="ph3 front"><i class="ph3-btn"></i><div class="ph3-sc"><img src="<?= url('assets/img/app/shot-fashion.webp') ?>" alt="" loading="lazy" width="260" height="563"></div><i class="ph3-isl"></i></div>
    <div class="ph3 side"><i class="ph3-btn"></i><div class="ph3-sc"><img src="<?= url('assets/img/app/shot-product.webp') ?>" alt="" loading="lazy" width="260" height="563"></div><i class="ph3-isl"></i></div>
    <div class="app2-nt n1"><i><?= icon('truck', 18) ?></i><span><b>Your order is on the way</b><small><?= e(S('shop_name')) ?> · now</small></span></div>
    <div class="app2-nt n2"><i class="ok"><?= icon('check', 18) ?></i><span><b>Order confirmed</b><small>Cash on delivery</small></span></div>
  </div>
</div></section><?php endif; ?>
<footer class="ftr">
  <div class="wrap ftr-in">
    <div class="ftr-brand">
      <img src="<?= url('assets/img/logo.webp') ?>" alt="<?= e(S('shop_name')) ?>" width="200" height="156" loading="lazy">
      <p><?= e(S('about')) ?></p>
      <?php if ($social): ?><div class="social"><?php foreach ($social as $k => $u): ?><a href="<?= e($u) ?>" target="_blank" rel="noopener" aria-label="<?= $k ?>"><?= icon($k, 20) ?></a><?php endforeach; ?></div><?php endif; ?>
    </div>
    <div><h4>Shop</h4><?php foreach (nk_depts() as $k => $d): if (ll_lux() && $k === 'food') continue; ?><a href="<?= url('all/' . $k) ?>"><?= e($d[0]) ?></a><?php endforeach; ?><a href="<?= url('luxe') ?>">Luxe</a><a href="<?= url(ll_lux() ? 'luxe-categories' : 'categories') ?>">All categories</a><a href="<?= url('sale') ?>">Sale</a><a href="<?= url('brands') ?>">All brands</a></div>
    <div><h4>Top categories</h4><?php $dn = array_map('strtolower', array_column(nk_depts(), 0)); foreach (array_slice(array_values(array_filter($cats, fn($c) => !in_array(strtolower($c['name']), $dn, true))), 0, 8) as $c): ?><a href="<?= url('c/' . $c['slug']) ?>"><?= e($c['name']) ?></a><?php endforeach; ?></div>
    <div><h4>Help</h4><a href="<?= url('track') ?>">Track order</a><a href="<?= url('about') ?>#delivery">Delivery &amp; payment</a><a href="<?= url('about') ?>#exchange">Exchange policy</a><a href="<?= url('sell') ?>">Sell with us</a><a href="<?= url('about') ?>">About us</a><a href="<?= url('contact') ?>">Contact</a><a href="<?= url('privacy') ?>">Privacy policy</a></div>
    <div><h4>Contact</h4>
      <?php if (has_phone()): ?><a href="tel:<?= e(norm_phone(S('phone'))) ?>"><?= icon('phone', 17) ?><?= e(S('phone')) ?></a><?php endif; ?>
      <?php if (wa_on()): ?><a href="<?= e(wa_link()) ?>" target="_blank" rel="noopener"><?= icon('wa', 17) ?>WhatsApp us</a><?php endif; ?>
      <?php if (S('email') !== ''): ?><a href="mailto:<?= e(S('email')) ?>"><?= icon('mail', 17) ?><?= e(S('email')) ?></a><?php endif; ?>
      <span><?= icon('pin', 17) ?><?= e(S('address')) ?></span>
    </div>
  </div>
  <?php $fbs = array_filter(ll_brand_stats(), fn($b) => $b['n'] > 0); uasort($fbs, fn($a, $b) => $b['n'] <=> $a['n']); $fgrid = [];
  if (!ll_lux()) foreach (nk_depts() as $k => $d) { $l = []; foreach (nk_dept_cats($k) as $c) { $l[] = [$c['name'], 'c/' . $c['slug']]; if (count(LL_DEPTS[$k][2]) === 1) foreach (LL_SUBS[$c['slug']] ?? [] as $sn => $sw) $l[] = [$sn, 'search?q=' . rawurlencode($sw) . '&c=' . $c['slug']]; } if ($l) $fgrid[$k === 'home' ? 'Home Decor' : $d[0]] = array_slice($l, 0, 10); }
  else { $l = []; foreach ($cats as $c) $l[] = [$c['name'], 'c/' . $c['slug']]; $fgrid['Luxe'] = $l; }
  foreach (['intl' => 'Top Brands', 'bd' => 'Bangladeshi Brands'] as $o => $t) { $l = []; foreach ($fbs as $bs => $b) if ($b['origin'] === $o || (ll_lux() && $o === 'intl')) $l[] = [$b['name'], 'brand/' . $bs]; if ($l) $fgrid[$t] = array_slice($l, 0, 12); } ?>
  <?php if ($fgrid && empty($GLOBALS['ll_pdp'])): ?><div class="wrap ftr-grid"><?php foreach ($fgrid as $t => $l): ?><div><h5><?= e($t) ?></h5><?php foreach ($l as [$n, $u]): ?><a href="<?= url($u) ?>"><?= e($n) ?></a><?php endforeach; ?></div><?php endforeach; ?></div><?php endif; ?>
  <div class="ftr-pay wrap"><small>We accept</small><?= pay_badges() ?><small class="ftr-sec"><?= icon('shield', 14) ?>Secure checkout</small></div>
  <div class="ftr-b wrap">
    <span>© <?= date('Y') ?> <?= e(S('shop_name')) ?>. All rights reserved.</span>
  </div>
</footer>
<?= ll_lux() ? '' : nk_dept_subs() ?>
<nav class="tabbar" aria-label="Quick links">
  <?php $ta = $GLOBALS['ll_active'] ?? ''; ?>
  <div class="tb-sw"><a href="<?= url() ?>" class="<?= ll_lux() ? '' : 'on' ?>"><?= icon('spark', 17) ?><span>Fashion</span></a><a href="<?= url('luxe') ?>" class="<?= ll_lux() ? 'on' : '' ?>"><?= icon('gem', 17) ?><span>Luxe</span></a></div>
  <a href="<?= url(ll_lux() ? 'luxe-categories' : 'categories') ?>" class="<?= $ta === 'categories' || $ta === 'luxe-categories' || str_starts_with($ta, 'c/') || str_starts_with($ta, 'd/') || $ta === 'shop' ? 'on' : '' ?>"><?= icon('cats') ?><span>Categories</span></a>
  <?php if (ll_lux()): ?>
  <a href="<?= url('luxe-global') ?>" class="<?= $ta === 'luxe-global' ? 'on' : '' ?>"><?= icon('globe') ?><span>Global Luxe</span></a>
  <a href="<?= url('luxe-ind') ?>" class="<?= $ta === 'luxe-ind' ? 'on' : '' ?>"><?= icon('lotus') ?><span>IndLuxe</span></a>
  <?php else: ?>
  <a href="<?= url('sale') ?>" class="<?= $ta === 'sale' ? 'on' : '' ?>"><?= icon('tag') ?><span>Offers</span></a>
  <?php endif; ?>
</nav>
<?php if (wa_on()): ?><a class="wa-float" href="<?= e(wa_link('Hi ' . S('shop_name') . ', I need help.')) ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp" title="<?= e(S('wa_popup')) ?>"><?= icon('wa', 30) ?></a><?php endif; ?>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<div class="bagd" id="bagd" hidden><div class="bagd-bg" data-bag-x></div><aside class="bagd-p" role="dialog" aria-modal="true" aria-label="Bag">
  <header><b>Bag <small data-bag-n></small></b><button type="button" data-bag-x aria-label="Close bag"><?= icon('close', 22) ?></button></header>
  <div class="bagd-l" data-bag-l></div>
  <footer data-bag-f hidden><?php if ((int)S('free_over') > 0): ?><div class="bagd-fr" data-bag-fr data-over="<?= (int)S('free_over') ?>"><p></p><i><b></b></i></div><?php endif; ?><div class="row"><span>Subtotal</span><b data-bag-sub></b></div><small data-bag-dn>Delivery charge is added at checkout. Cash on delivery available.</small><a class="btn block" href="<?= url('checkout') ?>">Proceed to Checkout</a><a class="link" href="<?= url('cart') ?>">View full bag</a><div class="pdp-pay"><?= pay_badges() ?></div></footer>
</aside></div>
<button type="button" class="totop" id="totop" aria-label="Back to top" hidden onclick="scrollTo({top:0,behavior:'smooth'})"><?= icon('chev', 20) ?></button>
<script>window.LL={base:<?= json_encode(base_url()) ?>,cur:<?= json_encode(S('currency'), JSON_UNESCAPED_UNICODE) ?>,demo:<?= defined('LL_DEMO') ? 'true' : 'false' ?>,wa:<?= json_encode(wa_link('')) ?>,usd:<?= json_encode((float)(S('usd_rate') ?: 122)) ?>};</script>
<script src="<?= url('assets/js/site.js') ?>?v=<?= @filemtime(LL_ROOT . '/assets/js/site.js') ?: 1 ?>" defer></script>
<script>if ('serviceWorker' in navigator && window.isSecureContext) addEventListener('load', function () { navigator.serviceWorker.register('<?= url('sw.js') ?>', { scope: '<?= url('') ?>' }).catch(function () {}); });</script>
</body>
</html>
<?php
    if (ob_get_level() > 0) ob_end_flush();
}

/** <img> with a sharp large copy for big / high-density screens and a small copy for phones. */
function img_tag(string $path, string $alt, string $sizes, bool $lazy = true, string $cls = ''): string {
    $full = img_url($path); $small = img_small($path);
    $t = preg_replace('~-s\.(webp|jpe?g|png)$~i', '-t.$1', $small);
    $tw = $t !== $small && is_file(LL_ROOT . '/' . substr($t, strlen(url('')))) ? e($t) . ' 360w, ' : '';
    $x = preg_replace('~-t\.\w+$~', '-x.webp', $t);
    if ($tw !== '' && is_file(LL_ROOT . '/' . substr($x, strlen(url(''))))) $tw = e($x) . ' 160w, ' . $tw;
    if ($tw === '' && str_contains($small, 'images.pexels.com') && str_contains($small, 'w=600')) $tw = e(str_replace('w=600', 'w=360', $small)) . ' 360w, ';   // v2.0.22: phones get a 360px Pexels copy
    $set = $small !== $full ? ' srcset="' . $tw . e($small) . ' 600w, ' . e($full) . ' 1200w" sizes="' . ($lazy ? 'auto, ' : '') . $sizes . '"' : '';
    return '<img' . ($cls ? ' class="' . $cls . '"' : '') . ' src="' . e($small) . '"' . $set . ' alt="' . e($alt) . '" width="600" height="750"' . ($lazy ? ' loading="lazy" decoding="async"' : ' fetchpriority="high"') . '>';
}

function product_card(array $p, bool $lazy = true): string {
    $imgs = p_images($p);
    $off = discount_pct($p);
    $out = (int)$p['stock'] <= 0;
    $url = url('p/' . $p['slug']);
    [$ravg, $rn] = review_stats()[(int)$p['id']] ?? [0, 0];
    $h = '<article class="card' . ($out ? ' sold' : '') . '" data-c="' . e((string)($p['cat_slug'] ?? '')) . '"><div class="card-m">';
    $nimg = min(3, count($imgs));
    $h .= '<a class="card-img" href="' . $url . '" aria-label="' . e($p['name']) . '"' . ($nimg > 1 ? ' data-n="' . $nimg . '"' : '') . '>';
    $h .= img_tag($imgs[0] ?? '', $p['name'], '(max-width:860px) 48vw, 300px', $lazy);
    for ($ii = 1; $ii < $nimg; $ii++) $h .= img_tag($imgs[$ii], '', '(max-width:860px) 48vw, 300px', true, 'alt-img');   // v2.0.9: 2-3 photos slide by themselves
    if ($nimg > 1) $h .= '<span class="cdots">' . str_repeat('<i></i>', $nimg) . '</span>';
    $h .= '</a>';
    $tags = '';
    if ($off > 0) $tags .= '<span class="badge off">-' . $off . '%</span>';
    if (!empty($p['flash_sale'])) $tags .= '<span class="badge flash">Flash</span>';
    elseif (!empty($p['bestseller'])) $tags .= '<span class="badge best">Bestseller</span>';
    elseif (!empty($p['is_new'])) $tags .= '<span class="badge new">New</span>';
    elseif (str_starts_with((string)($p['cat_slug'] ?? ''), 'lx-')) $tags .= '<span class="badge exc">Exclusive</span>';
    if ($tags) $h .= '<div class="badges">' . $tags . '</div>';
    if ($out) $h .= '<span class="soldout">Sold out</span>';
    $h .= '<a class="simb" href="' . $url . '#similar" aria-label="Similar to ' . e($p['name']) . '">' . icon('grid', 14) . 'Similar</a>';
    $h .= '<button class="wish" data-wish="' . (int)$p['id'] . '" aria-label="Save ' . e($p['name']) . ' to wishlist">' . icon('heart', 19) . '</button>';
    $shades = list_csv((string)$p['shades']);
    if (!$out) $h .= $shades || list_csv((string)($p['sizes'] ?? ''))
        ? '<a class="quick" href="' . $url . '" aria-label="Choose shade for ' . e($p['name']) . '">' . icon('bag', 18) . '<span>Choose shade</span></a>'
        : '<button class="quick" data-add="' . (int)$p['id'] . '" aria-label="Add ' . e($p['name']) . ' to bag">' . icon('bag', 18) . '<span>Add to bag</span></button>';
    $h .= '</div><div class="card-b">';
    if (ll_lux()) $h .= !empty($p['is_new']) ? '<em class="lx-latest">Latest Style</em>' : '<em class="lx-latest lx-ph" aria-hidden="true">&nbsp;</em>';   // same height on every card: text lines up in a row
    $h .= '<small class="card-cat">' . e($p['brand'] ?: ($p['cat_name'] ?? '')) . '</small>';
    $dots = ll_color_dots((string)$p['shades']);
    $h .= '<h3><a href="' . $url . '">' . e($p['name']) . '</a></h3>';
    if ($rn) $h .= '<span class="card-r"><span class="stars">' . str_repeat('★', (int)round($ravg)) . '<i>' . str_repeat('★', 5 - (int)round($ravg)) . '</i></span>(' . $rn . ')</span>';
    elseif ($p['size'] !== '') $h .= '<p class="card-s">' . e($p['size']) . ($shades ? ' · ' . count($shades) . ' shades' : '') . '</p>';
    else $h .= '<p class="card-s" aria-hidden="true">&nbsp;</p>';   // keeps price on the same line as the next card
    $h .= '<div class="price"><b>' . money($p['price']) . '</b>';
    if ($off > 0) $h .= '<s>' . money($p['old_price']) . '</s>' . '<i class="lx-off">' . $off . '% Off</i>';
    $h .= '</div>';
    if (!$out && ($bc = ll_best_coupon((int)$p['price']))) $h .= '<p class="getit">Get it for <b>' . money($bc[1]) . '</b></p>';
    $h .= $dots . '</div></article>';
    return $h;
}

/** Small colour dots under a card, from the shade list (only names we know a colour for). */
const LL_COLORS = ['black' => '#111', 'white' => '#fff', 'ivory' => '#f6f1e4', 'cream' => '#f3e9d2', 'beige' => '#d9c6a5', 'tan' => '#c19a6b', 'brown' => '#6b4226', 'walnut' => '#5a3a22', 'camel' => '#c69c6d', 'red' => '#c0262d', 'maroon' => '#6d1a24', 'wine' => '#6b1631', 'burgundy' => '#6b1631', 'pink' => '#f2a5b8', 'blush' => '#f3c6c8', 'rose' => '#d7848f', 'peach' => '#f6b99a', 'coral' => '#f2735f', 'orange' => '#f08a24', 'mustard' => '#d6a21e', 'yellow' => '#f2d43a', 'gold' => '#c9a54a', 'silver' => '#c0c0c0', 'grey' => '#8d8d8d', 'gray' => '#8d8d8d', 'charcoal' => '#3a3a3a', 'navy' => '#1d2a4d', 'blue' => '#2f5fb3', 'indigo' => '#3a3f8f', 'sky' => '#8ec5ea', 'teal' => '#1f7a7a', 'green' => '#2f7d43', 'olive' => '#6b7a2f', 'mint' => '#a8dcc0', 'sage' => '#9caf88', 'purple' => '#6a3d9a', 'plum' => '#6e2f5e', 'lilac' => '#c8a2c8', 'lavender' => '#b9a7d8', 'magenta' => '#b5287a', 'emerald' => '#13795b', 'denim' => '#3b5b84'];
function ll_color_of(string $s): string { foreach (preg_split('~[^a-z]+~', strtolower($s)) as $w) if (isset(LL_COLORS[$w])) return $w; return ''; }
function ll_color_dots(string $shades): string {
    $c = []; foreach (list_csv($shades) as $s) { $k = ll_color_of($s); if ($k && !in_array(LL_COLORS[$k], $c, true)) $c[] = LL_COLORS[$k]; }
    if (count($c) < 2) return '';
    $h = '<span class="cdots">'; foreach (array_slice($c, 0, 4) as $x) $h .= '<i style="background:' . $x . '"></i>'; return $h . (count($c) > 4 ? '<em>+' . (count($c) - 4) . '</em>' : '') . '</span>';
}

function product_grid(array $list, string $cls = 'grid'): string {
    if (!$list) return '<p class="empty">No products here yet. Please check back soon.</p>';
    $h = '<div class="' . $cls . '">';
    foreach ($list as $i => $p) $h .= product_card($p, $i > 3);
    return $h . '</div>';
}

function section_head(string $title, string $sub = '', string $link = '', string $linkText = 'View all'): string {
    $h = '<div class="sec-h"><div><h2>' . e($title) . '</h2>' . ($sub !== '' ? '<p>' . e($sub) . '</p>' : '') . '</div>';
    if ($link !== '') $h .= '<a class="more" href="' . url($link) . '">' . e($linkText) . icon('chev', 16) . '</a>';
    return $h . '</div>';
}
