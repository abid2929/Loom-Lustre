<?php
// v1.4 store layout: departments (Women / Men / Kids / Beauty), Categories page, Luxe store.
const LL_DEPTS = [
    'women' => ['Women', 'Shop Westernwear, Ethnic wear and More', ['westernwear', 'ethnic', 'footwear', 'bags', 'jewellery', 'watches', 'activewear', 'sneakers', 'eyewear'], 'assets/img/p/wst-shirt-dress.webp', '#e2e0dd'],
    'men' => ['Men', 'Shop Formals, Casuals and Sneakers', ['men', 'footwear', 'sneakers', 'watches', 'eyewear', 'bags'], 'assets/img/p/men-white-shirt.webp', '#f3dcc4'],
    'kids' => ['Kids', 'Shop for Boys, Girls and Babies', ['kids'], 'assets/img/p/kd-gent-set.webp', '#d8cbc1'],
    'home' => ['Home', 'Shop Bedding, Cushions, Lamps and Decor', ['home'], 'assets/img/p/hm-blush-bedding.webp', '#e6dfd3'],
    'beauty' => ['Beauty', 'Lipstick, Skincare, Makeup and More', ['lips', 'skincare', 'makeup', 'fragrance', 'nails', 'body', 'wellness'], 'assets/img/p/rose-trio.webp', '#eedfe2'],
    'food' => ['Food', 'Organic Food, Chocolates, Snacks, Tea, Honey and Gift Hampers', ['organic-food', 'chocolates', 'snacks', 'tea-coffee', 'honey-nuts', 'gift-hampers'], 'https://images.pexels.com/photos/20699855/pexels-photo-20699855.jpeg?auto=compress&cs=tinysrgb&w=700&h=875&fit=crop', '#efe3d6'],
];


/** Home page photo-tile rows (label, link, product slug for the photo), like the Nykaa Fashion store. */
const LL_CELEB = [
    ['Drops & Danglers', 'c/jewellery', 'sapphire-drop-earrings'], ['Evening Gowns', 'c/westernwear', 'plum-satin-evening-gown'],
    ['Iconic Sneakers', 'c/sneakers', 'colour-pop-chunky-sneakers'], ['Event-ready Heels', 'c/footwear', 'blue-garden-floral-heels'],
    ['Silk Sarees', 'c/ethnic', 'rose-gold-banarasi-silk-saree'], ['Stylish Handbags', 'c/bags', 'cherry-top-handle-bag'],
    ['Gold Watches', 'c/watches', 'navy-dial-gold-watch'], ['Anarkali Kurtis', 'c/ethnic', 'indigo-paisley-anarkali-kurti'],
    ['Sharp Suits', 'c/men', 'navy-slim-fit-suit'], ['Cosy Bedding', 'c/home', 'blush-pillow-bedding-set'],
];
const LL_EID = [
    ['Festive Salwar Sets', 'c/ethnic', 'red-salwar-kameez-with-dupatta'], ['Golden Classic Watches', 'c/watches', 'rose-gold-link-bracelet-watch'],
    ['Statement Jewellery', 'c/jewellery', 'kundan-gold-bridal-necklace-set'], ['Handwoven Sarees', 'c/ethnic', 'royal-purple-katan-saree'],
    ['Party Heels', 'c/footwear', 'hot-pink-patent-stilettos'], ['Crafty Handbags', 'c/bags', 'tan-wicker-handbag'],
    ['Marigold Kurtis', 'c/ethnic', 'marigold-embroidered-kurti'], ['Kids Festive Sets', 'c/kids', 'little-gent-cardigan-set'],
    ['Festive Home Decor', 'c/home', 'velvet-round-cushions-set-of-3'], ['Eid Glam Lips', 'c/lips', 'velvet-red-matte-lipstick'],
];
/** Sub-types under each category for the PC mega menu: label => search word (searched inside that category). */
const LL_SUBS = [
    'ethnic' => ['Sarees' => 'saree', 'Kurtis & Kurtas' => 'kurti', 'Salwar Suits' => 'salwar', 'Anarkalis' => 'anarkali'],
    'westernwear' => ['Dresses' => 'dress', 'Tops & Blouses' => 'blouse', 'Co-ord Sets' => 'co-ord', 'Gowns' => 'gown', 'Sweaters' => 'sweater'],
    'men' => ['Shirts' => 'shirt', 'T-shirts' => 'tee', 'Suits' => 'suit', 'Jackets' => 'jacket'],
    'footwear' => ['Heels' => 'heels', 'Pumps' => 'pumps', 'Stilettos' => 'stiletto', 'Brogues' => 'brogue', 'Boots' => 'boots', 'Loafers' => 'loafer'],
    'bags' => ['Handbags' => 'handbag', 'Totes' => 'tote', 'Slings' => 'sling', 'Satchels' => 'satchel', 'Duffle Bags' => 'duffle'],
    'jewellery' => ['Necklace Sets' => 'necklace', 'Earrings' => 'earrings', 'Bangles' => 'bangle', 'Pendants' => 'pendant', 'Hoops' => 'hoops'],
    'watches' => ['Leather Strap' => 'leather', 'Bracelet Watches' => 'bracelet', 'Rose Gold' => 'rose gold', 'Gold Watches' => 'gold'],
    'eyewear' => ['Round' => 'round', 'Browline' => 'browline', 'Oversized' => 'oversized'],
    'sneakers' => ['Chunky' => 'chunky', 'Canvas' => 'canvas', 'White Sneakers' => 'white'],
    'activewear' => ['Leggings' => 'leggings', 'Workout Sets' => 'set'],
    'kids' => ['Dresses' => 'dress', 'Sets' => 'set', 'Baby' => 'baby'],
    'home' => ['Bedding' => 'bedding', 'Comforters' => 'comforter', 'Cushions' => 'cushion', 'Lamps' => 'lamp', 'Vases' => 'vase', 'Mirrors' => 'mirror', 'Rugs' => 'rug'],
    'lips' => ['Lipsticks' => 'lipstick', 'Lip Tints' => 'tint', 'Lip Gloss' => 'gloss', 'Lip Balm' => 'balm'],
    'skincare' => ['Serums' => 'serum', 'Creams' => 'cream', 'Face Oils' => 'oil'],
    'makeup' => ['Eyeshadow' => 'eyeshadow', 'Foundation' => 'foundation', 'Blush' => 'blush', 'Mascara' => 'mascara', 'Powder' => 'powder', 'Brushes' => 'brush', 'Kits' => 'kit'],
    'fragrance' => ['Perfumes' => 'parfum'],
    'nails' => ['Nail Polish' => 'nail'],
    'body' => ['Hair Oils' => 'hair', 'Body Butter' => 'butter', 'Lotions' => 'lotion', 'Face Masks' => 'mask'],
];
/** Men-only items inside shared categories (shoes, watches...) and unisex items also shown in Men. */
const LL_MEN_ONLY = ['walnut-leather-brogues', 'tan-brogue-boots', 'black-penny-loafers', 'classic-tan-leather-watch'];
const LL_UNISEX = ['everyday-white-sneakers', 'red-canvas-sneakers', 'colour-pop-chunky-sneakers', 'black-mini-duffle-bag', 'grey-buckle-satchel', 'navy-dial-gold-watch', 'gold-round-sunglasses', 'black-browline-sunglasses', 'clear-frame-sunglasses', 'amber-tint-sunglasses'];
const LL_SHARED = ['footwear', 'sneakers', 'bags', 'watches', 'eyewear'];
/** Products of one category as seen inside a department (Men sees men's shoes, Women does not). */
/** SQL for every product of a department (shared categories split men/women; new items can use tags #men / #unisex). */
function nk_dept_where(string $dk): array {
    $cats = array_column(nk_dept_cats($dk), 'slug'); if (!$cats) return ['0', []];
    $own = array_values(array_diff($cats, LL_SHARED)); $sh = array_values(array_intersect($cats, LL_SHARED));
    $parts = []; $a = [];
    if ($own) { $parts[] = 'c.slug IN (' . implode(',', array_fill(0, count($own), '?')) . ')'; $a = array_merge($a, $own); }
    if ($sh) {
        $in = 'c.slug IN (' . implode(',', array_fill(0, count($sh), '?')) . ')'; $a = array_merge($a, $sh);
        $mo = implode(',', array_fill(0, count(LL_MEN_ONLY), '?'));
        if ($dk === 'men') { $l = array_merge(LL_MEN_ONLY, LL_UNISEX); $parts[] = "($in AND (p.slug IN (" . implode(',', array_fill(0, count($l), '?')) . ") OR p.tags LIKE '%#men%' OR p.tags LIKE '%#unisex%'))"; $a = array_merge($a, $l); }
        elseif ($dk === 'women') { $parts[] = "($in AND p.slug NOT IN ($mo) AND p.tags NOT LIKE '%#men%')"; $a = array_merge($a, LL_MEN_ONLY); }
        else $parts[] = $in;
    }
    return ['(' . implode(' OR ', $parts) . ')', $a];
}
function nk_dept_products(string $dk, string $slug, int $n): array {
    $w = 'c.slug=?'; $a = [$slug];
    if (in_array($slug, LL_SHARED, true)) {
        if ($dk === 'men') { $l = array_merge(LL_MEN_ONLY, LL_UNISEX); $w .= ' AND p.slug IN (' . implode(',', array_fill(0, count($l), '?')) . ')'; $a = array_merge($a, $l); }
        elseif ($dk === 'women') { $w .= ' AND p.slug NOT IN (' . implode(',', array_fill(0, count(LL_MEN_ONLY), '?')) . ')'; $a = array_merge($a, LL_MEN_ONLY); }
    }
    $o = 'p.featured DESC, p.sold DESC';
    if ($dk === 'men' && in_array($slug, LL_SHARED, true)) $o = "(p.slug IN ('" . implode("','", LL_MEN_ONLY) . "')) DESC, " . $o;
    return q($w, $a, $o, $n);
}

/** Discover posters (Categories page + PC "More" menu): [title, link, image]. */
function nk_discover(): array {
    $disc = [];
    if ($lx = nk_coll('luxe-edit')) $disc[] = ['Luxe Edit', 'luxe', (string)$lx['image']];
    $ni = q("p.is_new=1 AND c.slug IN ('westernwear','ethnic','jewellery','bags')", [], 'p.featured DESC, p.id DESC', 1); if ($ni) $disc[] = ['Hidden Gems', 'new', p_image($ni[0])];
    $fz = nk_cat_imgs('activewear', 1); if ($fz) $disc[] = ['Fit Zone', 'c/activewear', $fz[0]];
    foreach (['eid-edit', 'wedding-season'] as $cs) if ($c = nk_coll($cs)) $disc[] = [$c['name'], 'collection/' . $cs, (string)$c['image']];
    return $disc;
}

/** Department the visitor is in (for the second menu row). */
function nk_cur_dept(string $active): string {
    if (preg_match('~^(?:d|all)/([a-z]+)~', $active, $m) && isset(nk_depts()[$m[1]])) return $m[1];
    if (preg_match('~^c/([a-z0-9-]+)~', $active, $m)) {
        foreach (['women', 'men', 'kids', 'home', 'beauty', 'food'] as $k) if (isset(nk_depts()[$k]) && in_array($m[1], LL_DEPTS[$k][2], true)) return $k;
    }
    return isset(nk_depts()['women']) ? 'women' : (string)array_key_first(nk_depts());
}
/** PC second menu row: What's New, Sale, then each category of the department with a hover dropdown. */
/** Brands with products in these categories (current store), most products first: [slug => [name, count]]. */
function nk_cat_brands(array $slugs, int $n = 9): array {
    if (!$slugs) return [];
    $in = implode(',', array_fill(0, count($slugs), '?')); $o = [];
    foreach (q("c.slug IN ($in) AND p.brand<>''", $slugs, 'p.sold DESC') as $p) { $b = brand_slug($p['brand']); $o[$b] = [$p['brand'], ($o[$b][1] ?? 0) + 1]; }
    uasort($o, fn($a, $b) => $b[1] <=> $a[1]);
    return array_slice($o, 0, $n, true);
}
/** One mega-menu column of brand wordmarks. $link builds the href for a brand slug. */
function nk_mm_brands(string $title, array $brands, callable $link): string {
    if (!$brands) return '';
    $h = '<div class="nk-mm-c"><h5>' . e($title) . '</h5><div class="nk-mm-bw">';
    foreach ($brands as $bs => [$bn, $cnt]) $h .= '<a href="' . e($link($bs)) . '">' . brand_mark_txt($bn) . '</a>';
    return $h . '</div></div>';
}
/** Photo tiles with names (New Trends / Trending) for a mega menu. */
function nk_mm_photos(string $title, array $ps): string {
    if (!$ps) return '';
    $h = '<div class="nk-mm-c"><h5>' . e($title) . '</h5><div class="nk-nt">';
    foreach ($ps as $p) $h .= '<a href="' . url('p/' . $p['slug']) . '">' . nk_img(p_image($p), '', 120, 150) . '<span>' . e($p['name']) . '</span></a>';
    return $h . '</div></div>';
}
function nk_subnav(string $dk): string {
    $dc = nk_dept_cats($dk); if (!$dc) return '';
    $slugs = array_column($dc, 'slug'); $in = implode(',', array_fill(0, count($slugs), '?'));
    $sq = fn(string $c, string $w) => url('search') . '?q=' . rawurlencode($w) . '&c=' . rawurlencode($c);
    $h = '<nav class="nk-sub2 only-d" aria-label="' . e(LL_DEPTS[$dk][0]) . ' categories"><div class="wrap nk-sub2-in">';
    $nw = q("c.slug IN ($in) AND p.is_new=1", $slugs, 'p.featured DESC, p.id DESC', 6);
    $allB = nk_cat_brands($slugs, 18);
    if ($nw) {
        $h .= '<div class="nk-dd"><a href="' . url('new') . '">What\'s New ' . icon('chev', 12) . '</a><div class="nk-mm nk-mm-x"><div class="nk-mm-c"><h5>Just In</h5><div class="nk-ji">';
        foreach (array_slice($nw, 0, 2) as $p) $h .= '<a href="' . url('p/' . $p['slug']) . '">' . nk_img(p_image($p), $p['name'], 120, 150) . '</a>';
        $h .= '</div></div>';
        // New Brands = brands of the newest products; New Styles From = the other brands in this department
        $nb = []; foreach (q("c.slug IN ($in) AND p.brand<>''", $slugs, 'p.is_new DESC, p.id DESC', 60) as $p) { $b = brand_slug($p['brand']); if (!isset($nb[$b]) && count($nb) < 6) $nb[$b] = [$p['brand'], 1]; }
        $h .= nk_mm_brands('New Brands', $nb, fn($b) => url('brand/' . $b));
        $h .= nk_mm_brands('New Styles From', array_slice(array_diff_key($allB, $nb), 0, 6, true), fn($b) => url('brand/' . $b));
        $h .= nk_mm_photos('New Trends', array_slice($nw, 2, 4) ?: array_slice($nw, 0, 4));
        $h .= '</div></div>';
    }
    $h .= '<div class="nk-dd"><a href="' . url('sale') . '">Sale ' . icon('chev', 12) . '</a><div class="nk-mm nk-mm-x"><div class="nk-mm-c nk-mm-l"><a class="hl" href="' . url('sale') . '">Shop All</a>';
    foreach ($dc as $c) if ((nk_offs()[$c['slug']]['off'] ?? 0) > 0) $h .= '<a href="' . url('c/' . $c['slug']) . '?sort=off">' . e($c['name']) . ' on Sale</a>';
    $h .= '</div>' . nk_mm_brands('Brands on Sale', array_slice($allB, 0, 6, true), fn($b) => url('sale') . '?b[]=' . rawurlencode($b));
    $h .= nk_mm_photos('Biggest Discounts', q("c.slug IN ($in) AND p.old_price > p.price", $slugs, '(p.old_price - p.price) * 1.0 / p.old_price DESC', 4)) . '</div></div>';
    foreach ($dc as $c) {
        $h .= '<div class="nk-dd"><a href="' . url('c/' . $c['slug']) . '">' . e($c['name']) . ' ' . icon('chev', 12) . '</a><div class="nk-mm nk-mm-x"><div class="nk-mm-c nk-mm-l"><a class="hl" href="' . url('c/' . $c['slug']) . '">Shop All</a>';
        foreach (LL_SUBS[$c['slug']] ?? [] as $lb => $w) $h .= '<a href="' . e($sq($c['slug'], $w)) . '">' . e($lb) . '</a>';
        $h .= '<a href="' . url('c/' . $c['slug']) . '?sort=new">New Arrivals</a><a href="' . url('c/' . $c['slug']) . '?sort=popular">Best Sellers</a></div>';
        $cs = $c['slug'];
        $h .= nk_mm_brands('Top Brands', nk_cat_brands([$cs], 6), fn($b) => url('c/' . $cs) . '?b[]=' . rawurlencode($b));
        $h .= nk_mm_photos('Trending Now', nk_dept_products($dk, $cs, 4)) . '</div></div>';
    }
    return $h . '</div></nav>';
}

/** Resolve a tile list to [label, link, image, offer] for active products only. */
function nk_tiles(array $list): array {
    $st = db()->prepare('SELECT p.images, c.slug cs FROM products p JOIN categories c ON c.id=p.category_id WHERE p.slug=? AND p.active=1 AND c.active=1');
    $out = [];
    foreach ($list as [$label, $link, $slug]) {
        $st->execute([$slug]); $r = $st->fetch(); if (!$r) continue;
        $im = ''; foreach (p_images($r) as $c) if (!nk_used($c, false)) { $im = $c; break; }
        if ($im === '') $im = nk_cat_imgs($r['cs'], 1)[0] ?? '';   // every photo of that product is already on the page: take another one from the category
        if ($im === '') continue; nk_used($im);
        $out[] = [$label, $link, $im, nk_offs()[$r['cs']]['off'] ?? 0];
    }
    return $out;
}

/** Biggest real discount per category slug. */
function nk_offs(): array {
    static $o = null;
    if ($o === null) {
        $o = [];
        foreach (db()->query('SELECT c.slug, MAX(CASE WHEN p.old_price > p.price THEN (p.old_price - p.price) * 100 / p.old_price ELSE 0 END) off, COUNT(p.id) n FROM categories c JOIN products p ON p.category_id=c.id AND p.active=1 WHERE c.active=1 GROUP BY c.id') as $r) $o[$r['slug']] = ['off' => (int)$r['off'], 'n' => (int)$r['n']];
    }
    return $o;
}
function nk_off_text(int $o, string $none = 'New styles inside'): string { return $o >= 5 ? 'Up to ' . $o . '% off' : $none; }
/** Active categories of a department, in shop order. */
function nk_dept_cats(string $d): array {
    $want = LL_DEPTS[$d][2] ?? []; $out = [];
    foreach (db()->query("SELECT * FROM categories WHERE active=1 AND slug NOT LIKE 'lx-%' ORDER BY sort, id") as $c) if (in_array($c['slug'], $want, true)) $out[] = $c;
    return $out;
}
function nk_dept_off(string $d): int { $m = 0; foreach (LL_DEPTS[$d][2] as $s) $m = max($m, nk_offs()[$s]['off'] ?? 0); return $m; }
function nk_depts(): array { return array_filter(LL_DEPTS, fn($k) => nk_dept_cats($k) !== [], ARRAY_FILTER_USE_KEY); }
/** First product photos of a category (featured first). */
/** Photos already shown on this page: the same photo is never shown twice (owner, Dec 3). */
function nk_used(string $img = '', bool $add = true): bool {
    static $u = []; if ($img === '') return false; $k = preg_replace('~(-[stx])?\.(webp|jpe?g|png)(\?.*)?$~i', '', $img);
    $had = isset($u[$k]); if ($add) $u[$k] = 1; return $had;
}
/** Every photo of a collection's products (for picking one that is not on the page yet). */
function nk_coll_imgs(int $id, int $n = 40): array {
    $o = []; $cs = []; foreach (nk_coll_products($id, $n) as $p) { foreach (p_images($p) as $i) $o[] = $i; $cs[(string)($p['cat_slug'] ?? '')] = 1; }
    // then more photos from the same categories, so a fresh photo is almost always found
    $st = db()->prepare("SELECT p.images FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND c.slug=? ORDER BY p.featured DESC, p.sold DESC, p.id LIMIT 30");
    foreach (array_keys(array_filter($cs)) as $c) { $st->execute([$c]); foreach ($st->fetchAll() as $r) $o[] = p_images($r)[0] ?? ''; }
    return $o;
}
/** First photos of a category, without marking them used (candidates for nk_pick). */
function nk_cat_pool(string $slug, int $n = 40): array {
    $st = db()->prepare("SELECT p.images FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND c.slug=? ORDER BY p.featured DESC, p.sold DESC, p.id LIMIT $n");
    $st->execute([$slug]); $o = []; foreach ($st->fetchAll() as $r) foreach (p_images($r) as $i) $o[] = $i; return $o;
}
/** Products for a photo row: ones that still have a photo not shown on the page come first; each gets ['_img']. */
function nk_fresh(array $ps, int $n): array {
    $a = []; $b = [];
    foreach ($ps as $p) { $im = ''; foreach (p_images($p) as $i) if (!nk_used($i, false)) { $im = $i; break; } if ($im !== '') { if (count($a) < $n) { nk_used($im); $p['_img'] = $im; $a[] = $p; } } else { $p['_img'] = p_image($p); $b[] = $p; } }
    return array_slice(array_merge($a, $b), 0, $n);
}
/** First photo from the list that is not on the page yet (marks it used). Falls back to the first one. */
function nk_pick(array $cands): string {
    $cands = array_values(array_filter(array_map('strval', $cands), 'strlen')); if (!$cands) return '';
    foreach ($cands as $c) if (!nk_used($c, false)) { nk_used($c); return $c; }
    return $cands[0];
}
function nk_cat_imgs(string $slug, int $n = 2): array {
    $st = db()->prepare("SELECT p.images FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND c.slug=? ORDER BY p.featured DESC, p.sold DESC, p.id LIMIT " . ($n + 40));
    $st->execute([$slug]); $all = array_values(array_filter(array_map(fn($r) => p_images($r)[0] ?? '', $st->fetchAll())));
    $out = []; foreach ($all as $im) { if (count($out) >= $n) break; if (!nk_used($im, false)) { $out[] = $im; nk_used($im); } }
    if (count($out) < $n) foreach ($all as $im) { if (count($out) >= $n) break; if (!in_array($im, $out, true)) $out[] = $im; }   // too few photos: allow a repeat rather than an empty box
    return $out;
}
function nk_coll(string $slug): ?array { $st = db()->prepare('SELECT * FROM collections WHERE slug=? AND active=1'); $st->execute([$slug]); return $st->fetch() ?: null; }
function nk_coll_products(int $id, int $n = 8, string $order = 'p.featured DESC, p.sort'): array {
    return q('p.id IN (SELECT product_id FROM col_items WHERE collection_id=?)', [$id], $order, $n);
}
function nk_img(string $src, string $alt = '', int $w = 600, int $h = 750, bool $big = false, string $extra = ''): string {
    return '<img src="' . e($big ? img_url($src) : img_small($src)) . '" alt="' . e($alt) . '" width="' . $w . '" height="' . $h . '" loading="lazy" decoding="async"' . $extra . '>';
}

/** Store switch shown in the header: Fashion | Luxe. */
function nk_switch(bool $luxe): string {
    return '<div class="nk-sw" role="group" aria-label="Store"><a href="' . url() . '" class="' . ($luxe ? '' : 'on') . '">' . icon('spark', 17) . '<span>Fashion</span></a><a href="' . url('luxe') . '" class="' . ($luxe ? 'on' : '') . '">' . icon('gem', 17) . '<span>Luxe</span></a></div>';
}

/** Long SEO text at the bottom of the home page. */
function nk_seo_text(): string {
    $n = e(S('shop_name'));
    $h = '<section class="wrap nk-seo"><h2>' . $n . ': Online Fashion &amp; Beauty Shopping in Bangladesh</h2>';
    $h .= '<p>' . $n . ' brings sarees, kurtis, westernwear, menswear, kidswear, shoes, bags, jewellery, watches, home decor and beauty together in one easy online store. Every product is checked by hand, prices are clear and you can pay cash on delivery anywhere in Bangladesh.</p>';
    foreach (nk_depts() as $k => $d) {
        $links = array_map(fn($c) => '<a href="' . url('c/' . $c['slug']) . '">' . e($c['name']) . '</a>', nk_dept_cats($k));
        $h .= '<h3>' . e($d[0]) . '</h3><p>' . e($d[1]) . '. Explore ' . implode(', ', $links) . ' with new styles added every week. <a href="' . url('all/' . $k) . '">Shop all ' . e(strtolower($d[0])) . '</a>.</p>';
    }
    $h .= '<h3>' . $n . ' Luxe</h3><p>Our <a href="' . url('luxe') . '">Luxe store</a> gathers silk sarees, bridal jewellery, evening gowns and fine leather in one place, for weddings, Eid and every moment that matters.</p>';
    $h .= '<h3>Why shop with us</h3><p>Original products, easy exchange if anything is wrong, fast delivery all over the country and real help by phone. <a href="' . url('track') . '">Track your order</a> any time with your order code and phone number.</p></section>';
    return $h;
}

/** Phone: tapping a department (Women, Men...) opens its category list in place, like the Nykaa app. */
function nk_dept_subs(): string {
    $h = '';
    foreach (nk_depts() as $k => $d) {
        $h .= '<div class="dsub" id="dsub-' . $k . '" hidden role="dialog" aria-label="' . e($d[0]) . '"><div class="dsub-h"><button type="button" class="dsub-back" data-sub-close aria-label="Back">' . icon('arrow', 22) . '</button><a href="' . url('cart') . '" aria-label="Bag">' . icon('bag', 21) . '</a></div>';
        $h .= '<h2><a href="' . url('all/' . $k) . '">' . e($d[0]) . '</a></h2><ul>' . nk_dept_items($k) . '</ul></div>';
    }
    return $h;
}

/** The list rows (All, What's New, Sale, categories) of one department; used by the phone panel and the PC hover menu. */
function nk_dept_items(string $k): string {
    static $cache = [];
    if (isset($cache[$k])) return $cache[$k];
    $d = nk_depts()[$k]; $h = '';
        $h .= '<li><a href="' . url('new') . '"><span>What\'s New</span><i class="dsub-txt">WHAT\'S<br>NEW</i></a></li>';
        $h .= '<li><a href="' . url('sale') . '"><span>Sale</span><i class="dsub-txt dsub-sale">SALE</i></a></li>';
        $cs = nk_dept_cats($k); $ord = ['ethnic', 'westernwear', 'men', 'kids', 'home', 'footwear', 'bags', 'jewellery', 'activewear', 'watches', 'sneakers', 'eyewear'];
        usort($cs, fn($x, $y) => (array_search($x['slug'], $ord) === false ? 99 : array_search($x['slug'], $ord)) <=> (array_search($y['slug'], $ord) === false ? 99 : array_search($y['slug'], $ord)));
        $lbl = ['ethnic' => 'Indian Wear', 'westernwear' => 'Western Wear', 'activewear' => 'Active & Sports', 'men' => 'Clothing', 'eyewear' => 'Sunglasses'];
        foreach ($cs as $c) {
            if (in_array($c['slug'], ['men', 'kids', 'home'], true) && !empty(LL_SUBS[$c['slug']])) {
                foreach (LL_SUBS[$c['slug']] as $sn => $sw) {
                    $sp = q('c.slug=? AND (p.name LIKE ? OR p.tags LIKE ? OR p.short LIKE ?)', [$c['slug'], "%$sw%", "%$sw%", "%$sw%"], 'p.featured DESC, p.sold DESC', 1);
                    if (!$sp) continue;
                    $h .= '<li><a href="' . url('search') . '?q=' . rawurlencode($sw) . '&amp;c=' . $c['slug'] . '"><span>' . e($sn) . '</span><i><img src="' . e(img_small(p_image($sp[0]))) . '" alt="" width="44" height="44" loading="lazy"></i></a></li>';
                }
                continue;
            }
            $c['name'] = $lbl[$c['slug']] ?? $c['name'];
            $ps = nk_dept_products($k, $c['slug'], 1); $im = $ps ? p_image($ps[0]) : (string)$c['image'];
            $h .= '<li><a href="' . url('c/' . $c['slug']) . '"><span>' . e($c['name']) . '</span><i><img src="' . e(img_small($im)) . '" alt="" width="44" height="44" loading="lazy"></i></a></li>';
        }
    return $cache[$k] = $h;
}

/** Styled photo for a category tile (assets/img/t/<slug>.webp), else the fallback. */
function nk_tile_img(string $slug, string $fallback): string { $i = is_file(LL_ROOT . '/assets/img/t/' . $slug . '.webp') ? 'assets/img/t/' . $slug . '.webp' : $fallback; nk_used($i); return $i; }

/** Banner at the top of a listing page: the admin's banner for this page, else an automatic one from the page's own products. */
function nk_page_banner(string $active, string $title, string $sub, array $list): string {
    if (!function_exists('ll_banners')) require_once LL_ROOT . '/inc/admin_data.php';
    foreach (ll_banners() as $b) if (!empty($b['on']) && ($b['page'] ?? '') === $active && ($b['img'] ?? '') !== '') {
        $lk = (string)$b['link']; $href = $lk === '' ? '' : (preg_match('~^https?://~', $lk) ? $lk : url(ltrim($lk, '#/')));
        $h = ($href ? '<a href="' . e($href) . '"' : '<div') . ' class="pbn pbn-img' . (!empty($b['dark']) ? ' dk' : '') . '"><img src="' . e(img_url($b['img'])) . '" alt="' . e($b['title'] ?: $title) . '" width="2000" height="700" fetchpriority="high">';
        if ($b['title'] !== '' || ($b['kicker'] ?? '') !== '') $h .= '<span class="pbn-t">' . (($b['kicker'] ?? '') !== '' ? '<small>' . e($b['kicker']) . '</small>' : '') . '<b>' . e($b['title']) . '</b>' . (($b['text'] ?? '') !== '' ? '<em>' . e($b['text']) . '</em>' : '') . (($b['btn'] ?? '') !== '' ? '<i>' . e($b['btn']) . '</i>' : '') . '</span>';
        return $h . ($href ? '</a>' : '</div>');
    }
    if (count($list) < 3 || preg_match('~^(search)~', $active)) return '';
    // banner photos come from further down the list, so they are not the same as the first cards or the category tile
    $cand = array_values(array_filter($list, fn($p) => p_image($p) !== ''));
    $skip = []; foreach (categories() as $c) { $skip[] = (string)$c['image']; $skip[] = 'assets/img/t/' . $c['slug'] . '.webp'; }
    $pool = array_values(array_filter(array_slice($cand, count($cand) >= 15 ? 12 : (count($cand) >= 7 ? 4 : 0)), fn($p) => !in_array(p_image($p), $skip, true)));
    $pick = array_slice(count($pool) >= 3 ? $pool : $cand, 0, 3);
    $off = 0; foreach ($list as $p) if ($p['old_price'] > $p['price']) $off = max($off, (int)round(100 - $p['price'] * 100 / $p['old_price']));
    $h = '<div class="pbn pbn-auto"><i class="pbn-o o1"></i><i class="pbn-o o2"></i><div class="pbn-t"><small>' . e(S('shop_name')) . '</small><b>' . e($title) . '</b>' . ($off >= 5 ? '<em class="pbn-off">Up to <strong>' . $off . '%</strong> off</em>' : ($sub !== '' ? '<em>' . e($sub) . '</em>' : '')) . '<span>' . number_format(count($list)) . ' styles · ' . count(array_unique(array_filter(array_column($list, 'brand')))) . ' brands</span></div><div class="pbn-p">';
    foreach ($pick as $i => $p) $h .= '<a href="' . url('p/' . $p['slug']) . '">' . nk_img(p_image($p), '', 400, 500, $i === 0) . '</a>';
    return $h . '</div></div>';
}

/* ---------- v1.9.1 filter attributes (Material, Occasion, Pattern, Curations), read from name/text/category.
   Admin can override with tags like "material:Silk", "occasion:Wedding", "pattern:Floral". ---------- */
function ll_attrs(array $p): array {
    static $memo = [];
    $id = (int)($p['id'] ?? 0); if ($id && isset($memo[$id])) return $memo[$id];
    $t = ' ' . mb_strtolower($p['name'] . ' ' . ($p['short'] ?? '') . ' ' . ($p['tags'] ?? '')) . ' ';
    $c = (string)($p['cat_slug'] ?? '');
    $has = fn($w) => (bool)preg_match('~\b(' . $w . ')~u', $t);
    $mat = [];
    foreach (['Silk' => 'silk|banarasi|katan|kanjivaram', 'Cotton' => 'cotton|chikan|tee\b|block print', 'Linen' => 'linen', 'Georgette' => 'georgette', 'Chiffon' => 'chiffon', 'Tulle & Net' => 'tulle|net\b|mesh', 'Velvet' => 'velvet', 'Satin' => 'satin', 'Denim' => 'denim|jean', 'Wool & Knit' => 'wool|knit|sweater|cardigan', 'Leather' => 'leather|brogue|loafer|biker|saffiano|patent|croc', 'Suede' => 'suede', 'Canvas' => 'canvas', 'Wicker & Jute' => 'wicker|jute|woven', 'Gold Plated' => 'gold plated|kundan|gold', 'Sterling Silver' => 'silver|sterling', 'Pearl' => 'pearl', 'Crystal' => 'crystal|diamond|sapphire|emerald crystal|solitaire', 'Stainless Steel' => 'watch|steel', 'Ceramic' => 'ceramic', 'Glass' => 'glass\b|mirror', 'Acetate' => 'sunglass|aviator|cat-eye|frame'] as $m => $w) if ($has($w)) $mat[] = $m;
    if (!$mat) $mat[] = ['ethnic' => 'Cotton', 'westernwear' => 'Polyester', 'men' => 'Cotton', 'kids' => 'Cotton', 'activewear' => 'Polyester', 'footwear' => 'Synthetic', 'sneakers' => 'Synthetic', 'bags' => 'Faux Leather', 'home' => 'Cotton', 'lx-gowns' => 'Tulle & Net', 'lx-bridal' => 'Silk', 'lx-heels' => 'Synthetic'][$c] ?? '';
    $occ = [];
    if ($has('bridal|wedding|lehenga|kanjivaram|zardozi|kundan|veil')) $occ[] = 'Wedding';
    if ($has('saree|lehenga|kurti|kurta|anarkali|sharara|salwar|festive|eid|banarasi|zardozi|bangle')) $occ[] = 'Festive';
    if ($has('gown|sequin|glitter|stiletto|clutch|minaudiere|party|tulle|evening|cocktail|slit')) $occ[] = 'Party';
    if ($has('gown|evening|clutch|minaudiere|velvet|satin')) $occ[] = 'Evening Wear';
    if ($has('suit|blazer|formal|waistcoat|pumps|court|brogue|loafer|structured|satchel|office')) $occ[] = 'Work';
    if ($has('yoga|training|track|sports|leggings|running|gym') || $c === 'activewear') $occ[] = 'Sports';
    if ($has('sweater|cardigan|jacket|coat|comforter|knit|boots|bomber')) $occ[] = 'Winter';
    if ($has('duffle|tote|sling|crossbody|sunglass|aviator|sun hat|wicker')) $occ[] = 'Travel';
    if ($has('tee|sneaker|canvas|romper|everyday|essential|lip balm|lotion|hoodie')) $occ[] = 'Everyday Essentials';
    if (!array_intersect($occ, ['Wedding', 'Party', 'Work', 'Sports']) && !in_array($c, ['home', 'skincare', 'makeup', 'lips', 'nails', 'body', 'fragrance'], true)) $occ[] = 'Casual';
    $pat = [];
    foreach (['Floral' => 'floral|blossom|garden|rose print', 'Printed' => 'print|paisley|ikat|polka|fruit', 'Polka Dots' => 'polka', 'Checked' => 'check', 'Striped' => 'stripe', 'Embroidered' => 'embroider|zardozi|chikan|hand-stitched', 'Embellished' => 'embellish|sequin|crystal mesh|glitter|beaded', 'Quilted' => 'quilt', 'Textured' => 'textured|croc|pebble|woven|wicker|pleated|ruffle|tiered', 'Self Design' => 'banarasi|kanjivaram|katan'] as $k => $w) if ($has($w)) $pat[] = $k;
    if (!$pat && !in_array($c, ['skincare', 'makeup', 'lips', 'nails', 'body', 'fragrance'], true)) $pat[] = 'Solid';
    foreach (list_csv((string)($p['tags'] ?? '')) as $tg) if (preg_match('~^(material|occasion|pattern):\s*(.+)$~i', $tg, $m)) { $k = strtolower($m[1]); $v = ucwords(trim($m[2])); if ($k === 'material') $mat = [$v]; elseif ($k === 'occasion') array_unshift($occ, $v); else $pat = [$v]; }
    $cur = [];
    if ((int)($p['sold'] ?? 0) >= 20 || !empty($p['featured'])) $cur[] = 'Bestsellers';
    if ((time() - (strtotime((string)($p['created'] ?? '')) ?: 0)) / 86400 <= 45) $cur[] = 'New Arrivals';
    if (in_array((string)($p['brand'] ?? ''), ['Loom & Lustre', 'Loom & Lustre Luxe', ''], true)) $cur[] = 'Only at Loom & Lustre';
    if ((int)$p['price'] < 1500) $cur[] = 'Budget Buys';
    if ((int)$p['price'] >= 10000) $cur[] = 'Premium Picks';
    $off = (int)($p['old_price'] ?? 0) > (int)$p['price'] ? 100 - $p['price'] * 100 / $p['old_price'] : 0;
    if ($off >= 30) $cur[] = 'Steal Deals';
    $r = ['mat' => array_values(array_unique(array_filter($mat))), 'occ' => array_values(array_unique($occ)), 'pat' => array_values(array_unique($pat)), 'cur' => $cur];
    if ($id) $memo[$id] = $r;
    return $r;
}
