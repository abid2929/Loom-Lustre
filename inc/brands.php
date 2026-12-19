<?php
/* Brands sold at Loom & Lustre (multi-brand store). Names are shown as plain text wordmarks only (no logos).
   [name, origin: bd|intl|luxe|house, wordmark style 1-6, short line for spotlight cards] */
const LL_BRANDS = [
    ['Loom & Lustre', 'house', 2, 'Our own label'],
    // international
    ['Nike', 'intl', 1, 'High-performance picks'], ['Adidas', 'intl', 1, 'Timeless sportswear'], ['Puma', 'intl', 1, 'Bestselling activewear'],
    ['Reebok', 'intl', 1, 'Train in style'], ['Skechers', 'intl', 1, 'Comfort all day'], ['New Balance', 'intl', 4, 'Classic runners'],
    ['Converse', 'intl', 4, 'Canvas icons'], ['Under Armour', 'intl', 1, 'Gym-ready gear'], ['Levi\'s', 'intl', 1, 'Denim that lasts'],
    ['H&M', 'intl', 3, 'On-trend outfits'], ['Zara', 'intl', 2, 'Runway to everyday'], ['Mango', 'intl', 4, 'Chic city styles'],
    ['Forever 21', 'intl', 4, 'Trendiest global styles'], ['Tommy Hilfiger', 'intl', 4, 'Preppy classics'], ['Lacoste', 'intl', 4, 'Polo perfection'],
    ['U.S. Polo Assn.', 'intl', 2, 'Comfort-first styles'], ['Uniqlo', 'intl', 1, 'Everyday essentials'], ['Charles & Keith', 'intl', 2, 'Bags and heels'],
    ['Aldo', 'intl', 1, 'Shoes for every step'], ['Steve Madden', 'intl', 4, 'Bold footwear'], ['Casio', 'intl', 1, 'Smart timekeepers'],
    ['Fossil', 'intl', 4, 'Watches and leather'], ['Daniel Wellington', 'intl', 2, 'Minimal watches'], ['Ray-Ban', 'intl', 3, 'Iconic shades'],
    ['Fastrack', 'intl', 1, 'Youth eyewear'], ['Maybelline', 'intl', 4, 'Makeup must-haves'], ['L\'Oréal Paris', 'intl', 2, 'Beauty bestsellers'],
    ['MAC', 'intl', 1, 'Pro makeup'], ['The Body Shop', 'intl', 4, 'Natural care'], ['Nivea', 'intl', 1, 'Everyday skincare'],
    ['Lakmé', 'intl', 2, 'Glam on the go'], ['Huda Beauty', 'intl', 4, 'Statement looks'],
    ['JBL', 'intl', 1, 'Big sound'], ['Sony', 'intl', 1, 'Studio-grade audio'], ['Anker', 'intl', 1, 'Fast charging'], ['Baseus', 'intl', 4, 'Smart accessories'],
    ['Xiaomi', 'intl', 1, 'Gadgets for all'], ['boAt', 'intl', 3, 'Bass that hits'], ['Oraimo', 'intl', 4, 'Power and sound'],
    // Bangladesh
    ['Aarong', 'bd', 2, 'Handcrafted in Bangladesh'], ['Yellow', 'bd', 1, 'Smart casuals'], ['Ecstasy', 'bd', 4, 'Urban menswear'],
    ['Richman', 'bd', 2, 'Sharp formals'], ['Infinity', 'bd', 4, 'Fashion for all'], ['Sailor', 'bd', 1, 'Family fashion'],
    ['Le Reve', 'bd', 3, 'Contemporary looks'], ['Cats Eye', 'bd', 4, 'Since 1980'], ['Dorjibari', 'bd', 2, 'Festive wear'],
    ['Sara Lifestyle', 'bd', 2, 'Ethnic and western'], ['Rang Bangladesh', 'bd', 3, 'Colours of Bengal'], ['Kay Kraft', 'bd', 2, 'Deshi crafts'],
    ['Anjan\'s', 'bd', 3, 'Festive favourites'], ['Twelve', 'bd', 1, 'Fresh basics'], ['Easy Fashion', 'bd', 4, 'Affordable style'],
    ['Bata', 'bd', 1, 'Shoes for everyone'], ['Apex', 'bd', 1, 'Footwear and bags'], ['Bay Emporium', 'bd', 2, 'Leather footwear'],
    ['Lotto', 'bd', 1, 'Sports footwear'], ['Otobi', 'bd', 2, 'Home and living'], ['Hatil', 'bd', 1, 'Modern furniture'], ['Jatra', 'bd', 3, 'Deshi decor'],
    // luxe
    ['Gucci', 'luxe', 2, 'Italian luxury'], ['Michael Kors', 'luxe', 4, 'Jet-set glamour'], ['Coach', 'luxe', 2, 'New York leather'],
    ['Prada', 'luxe', 1, 'Milan icons'], ['Swarovski', 'luxe', 4, 'Crystal sparkle'], ['Tissot', 'luxe', 2, 'Swiss watches'], ['Rado', 'luxe', 1, 'Masters of materials'],
];
/* Which brands fit each category (used to label the demo catalogue and for the mega menu). */
const LL_CAT_BRANDS = [
    'westernwear' => ['H&M', 'Zara', 'Mango', 'Forever 21', 'Yellow', 'Le Reve', 'Loom & Lustre'],
    'ethnic' => ['Aarong', 'Sara Lifestyle', 'Rang Bangladesh', 'Kay Kraft', 'Anjan\'s', 'Dorjibari', 'Loom & Lustre'],
    'men' => ['Richman', 'Infinity', 'Ecstasy', 'Tommy Hilfiger', 'U.S. Polo Assn.', 'Levi\'s', 'Lacoste', 'Cats Eye'],
    'kids' => ['Sailor', 'H&M', 'Yellow', 'Aarong', 'Twelve'],
    'footwear' => ['Bata', 'Apex', 'Aldo', 'Charles & Keith', 'Steve Madden', 'Bay Emporium'],
    'sneakers' => ['Nike', 'Adidas', 'Puma', 'Skechers', 'New Balance', 'Converse'],
    'activewear' => ['Nike', 'Adidas', 'Puma', 'Under Armour', 'Reebok'],
    'bags' => ['Charles & Keith', 'Aldo', 'Apex', 'Mango', 'Bata'],
    'jewellery' => ['Aarong', 'Kay Kraft', 'Sara Lifestyle', 'Loom & Lustre'],
    'watches' => ['Casio', 'Fossil', 'Daniel Wellington'],
    'eyewear' => ['Ray-Ban', 'Fastrack'],
    'home' => ['Otobi', 'Hatil', 'Jatra', 'Aarong'],
    'lips' => ['Maybelline', 'MAC', 'Huda Beauty', 'Lakmé'], 'makeup' => ['Maybelline', 'L\'Oréal Paris', 'MAC', 'Huda Beauty', 'Lakmé'],
    'skincare' => ['Nivea', 'The Body Shop', 'L\'Oréal Paris'], 'nails' => ['Maybelline', 'Lakmé'], 'body' => ['The Body Shop', 'Nivea'], 'fragrance' => ['The Body Shop'],
    'tech' => ['JBL', 'Sony', 'Anker', 'Baseus', 'Xiaomi', 'boAt', 'Oraimo'],
    'lx-bags' => ['Gucci', 'Michael Kors', 'Coach', 'Prada'], 'lx-watches' => ['Tissot', 'Rado', 'Michael Kors'], 'lx-jewellery' => ['Swarovski'],
    'lx-eyewear' => ['Prada', 'Gucci'], 'lx-heels' => ['Michael Kors', 'Gucci'],
];
function brand_slug(string $n): string { return trim(preg_replace('~[^a-z0-9]+~', '-', strtolower(str_replace(['&', '\'', 'é'], ['and', '', 'e'], $n))), '-'); }
function ll_brands(): array { static $m = null; if ($m === null) { $m = []; foreach (LL_BRANDS as [$n, $o, $s, $l]) $m[brand_slug($n)] = ['name' => $n, 'origin' => $o, 'style' => $s, 'line' => $l, 'slug' => brand_slug($n)]; } return $m; }
function brand_by_name(string $n): array { return ll_brands()[brand_slug($n)] ?? ['name' => $n, 'origin' => 'intl', 'style' => 1, 'line' => '', 'slug' => brand_slug($n)]; }
/** Brand wordmark in our own fonts (text only, no logo). */
function brand_mark_txt(string $n, string $cls = ''): string { $b = brand_by_name($n); return '<span class="bw bw' . $b['style'] . ($cls ? ' ' . $cls : '') . '">' . e($b['name']) . '</span>'; }
/** Brands in stock for the current store, with product count, best discount and a cover photo. */
function ll_brand_stats(): array {
    static $c = []; $k = ll_lux() ? 'l' : 'f'; if (isset($c[$k])) return $c[$k];
    $out = [];
    foreach (q("p.brand<>''", [], 'p.featured DESC, p.sold DESC, p.id') as $p) {
        $s = brand_slug($p['brand']); $o = $p['old_price'] > $p['price'] ? (int)round(100 - $p['price'] * 100 / $p['old_price']) : 0;
        if (!isset($out[$s])) $out[$s] = brand_by_name($p['brand']) + ['n' => 0, 'off' => 0, 'img' => p_image($p), 'imgs' => []];
        $out[$s]['n']++; $out[$s]['off'] = max($out[$s]['off'], $o); if (count($out[$s]['imgs']) < 4) $out[$s]['imgs'][] = p_image($p);
    }
    return $c[$k] = $out;
}
/** Give demo products (house label) a fitting brand from LL_CAT_BRANDS. Runs once (v18_brands). */
function ll_assign_brands(PDO $pdo): void {
    $rows = $pdo->query("SELECT p.id, c.slug FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.brand IN ('', 'Loom & Lustre', 'Loom & Lustre Luxe') ORDER BY p.id")->fetchAll();
    $i = []; $up = $pdo->prepare('UPDATE products SET brand=? WHERE id=?');
    foreach ($rows as $r) {
        $s = (string)$r['slug']; $list = LL_CAT_BRANDS[$s] ?? null; if (!$list) continue;
        $n = $i[$s] = ($i[$s] ?? -1) + 1;
        if (strpos($s, 'lx-') !== 0 && $n % 4 === 3) continue;   // keep some own-label pieces
        $up->execute([$list[$n % count($list)], $r['id']]);
    }
}

/* ---------- coupons (admin > Coupons). Stored in settings 'coupons' as JSON. ---------- */
function ll_coupons(bool $all = false): array {
    $L = json_decode(S('coupons'), true); if (!is_array($L)) return [];
    $now = date('Y-m-d');
    return array_values(array_filter($L, fn($c) => $all || (!empty($c['on']) && ($c['code'] ?? '') !== '' && (($c['ends'] ?? '') === '' || $c['ends'] >= $now))));
}
/** Money off for a coupon on this subtotal (0 if it does not apply). */
function ll_coupon_off(array $c, int $sub): int {
    if ($sub < (int)($c['min'] ?? 0)) return 0;
    $v = (int)($c['value'] ?? 0); $off = ($c['type'] ?? 'pct') === 'flat' ? $v : (int)floor($sub * $v / 100);
    if ((int)($c['max'] ?? 0) > 0) $off = min($off, (int)$c['max']);
    return max(0, min($off, $sub));
}
function ll_coupon_find(string $code): ?array { $code = strtoupper(trim($code)); foreach (ll_coupons() as $c) if (strtoupper($c['code']) === $code) return $c; return null; }
/** Best public coupon for one unit at this price: [coupon, price after] or null. */
function ll_best_coupon(int $price): ?array {
    static $pub = null; if ($pub === null) $pub = array_values(array_filter(ll_coupons(), fn($c) => empty($c['hidden'])));
    $best = null; foreach ($pub as $c) { $o = ll_coupon_off($c, $price); if ($o > 0 && (!$best || $o > $best[2])) $best = [$c, $price - $o, $o]; }
    return $best;
}
function ll_coupon_text(array $c): string {
    $t = ($c['type'] ?? 'pct') === 'flat' ? money($c['value']) . ' off' : (int)$c['value'] . '% off';
    if ((int)($c['max'] ?? 0) > 0 && ($c['type'] ?? 'pct') !== 'flat') $t .= ' up to ' . money($c['max']);
    if ((int)($c['min'] ?? 0) > 0) $t .= ' on orders over ' . money($c['min']);
    return $t;
}

/** v2.0.23: checkouts that were started (name + phone typed) but never placed. One row per phone number. */
function ll_drafts_table(): void {
    static $done = false; if ($done) return; $done = true;
    db()->exec("CREATE TABLE IF NOT EXISTS drafts (id INTEGER PRIMARY KEY AUTOINCREMENT, phone TEXT UNIQUE, name TEXT DEFAULT '', district TEXT DEFAULT '', thana TEXT DEFAULT '', address TEXT DEFAULT '', items TEXT DEFAULT '[]', value INTEGER DEFAULT 0, status TEXT DEFAULT 'new', ip TEXT DEFAULT '', created TEXT, updated TEXT)");
}

function ll_partners_table(): void {
    static $done = false; if ($done) return; $done = true;
    db()->exec("CREATE TABLE IF NOT EXISTS partners (id INTEGER PRIMARY KEY AUTOINCREMENT, brand TEXT, name TEXT, phone TEXT, email TEXT, city TEXT, cats TEXT, link TEXT, items TEXT, msg TEXT, status TEXT DEFAULT 'new', created TEXT)");
}

/** Brand home country (for the "Country" filter). Unknown brands fall back on origin: bd/house = Bangladesh. */
const LL_BRAND_COUNTRY = [
 'Bangladesh' => ['Aarong','Ajanta','Amin Jewellers',"Anjan's",'Apex','Bata','Bay','Bay Emporium','Biswa Rang','Cats Eye','Diamond World','Dorjibari','Easy','Ecstasy','Hatil','Infinity','Infinity Mega Mall','Jatra','Jennys','Kay Kraft','Le Reve','Lotto','Monno','Otobi','Parachute','Rang Bangladesh','Richman','RFL','Sailor','Sara Lifestyle','Shinepukur','Tangail Tanti','Twelve','Venus Jewellers','Yellow','Yellow Home','Loom & Lustre','Loom & Lustre Luxe','Loom & Lustre Pantry','Pran','Olympic','Ispahani','Kazi & Kazi'],
 'India' => ['Baggit','Bajaj','Biba','Boldfit','boAt','Bombay Dyeing','Borosil','Caprese','Colorbar','Dabur','Fabindia','Faces Canada','Fastrack','Fogg','Global Desi','Himalaya','John Jacobs','Kesh King','Lakmé','Lavie','Manish Malhotra','Manyavar','Noise','Raymond','Sabyasachi','Skybags','Spaces','Sugar','Titan','Vega','Vincent Chase','W for Woman','Wildcraft'],
 'USA' => ['Anastasia Beverly Hills','American Tourister','Bath & Body Works','Benefit','Burt\'s Bees','Calvin Klein','Carter\'s','Cerave','Clinique','Coach','Converse','Essie','Fenty Beauty','Forever 21','Fossil','Kate Spade','Lee','Levi\'s','Maybelline','Michael Kors','Milani','Morphe','Neutrogena','New Balance','Nike','Nike Kids','Nine West','NYX','OPI','Oakley','Ralph Lauren','Rare Beauty','Real Techniques','Reebok','Reformation','Remington','Revlon','Sally Hansen','Skechers','Steve Madden','Stuart Weitzman','Timex','Tiffany & Co.','Tom Ford','Tommy Hilfiger','Tory Burch','Tresemmé','U.S. Polo Assn.','Under Armour','Vans','Vaseline','Victoria\'s Secret','Wrangler','Yankee Candle','Head & Shoulders','Pantene','Olay','Corelle','Hush Puppies','Palmolive','Ponds'],
 'UK' => ['Accessorize','Axe','Dyson','Clarks','Dove','Marks & Spencer','Mothercare','Revolution','Rimmel','Self-Portrait','Simple','Sunsilk','The Body Shop','Jimmy Choo'],
 'France' => ['Chanel','Christian Louboutin','Decathlon','Dior','Garnier','L\'Oréal Paris','La Roche-Posay','Lacoste','Sephora'],
 'Italy' => ['Armani','Carrera','Diesel','Furla','Gucci','Police','Prada','Versace','Vogue Eyewear','Ray-Ban','Fila','Lotto'],
 'Spain' => ['Mango','Zara','Zara Man'],
 'Sweden' => ['H&M','H&M Home','H&M Kids','IKEA','Daniel Wellington'],
 'Denmark' => ['Jack & Jones','Only','Vero Moda','Pandora'],
 'Germany' => ['Adidas','Adidas Kids','Hugo Boss','Essence','Nivea','Puma','Puma Kids'],
 'Switzerland' => ['Longines','Omega','Rado','Swarovski','Tissot','Lindt','Nescafé'],
 'Japan' => ['Asics','Biore','Casio','Casio Edifice','Casio G-Shock','Citizen','Mikimoto','Panasonic','Seiko','Uniqlo'],
 'South Korea' => ['Beauty of Joseon','Cosrx','Innisfree','Mediheal','Samsung','Some By Mi','The Face Shop','SKIN1004','Lebelage','Juno','Missha','Cha-Skin','Jeong In','Beaute','Guerisson','Nana B','Verpia','May Island','Neala','Yuhan','Dr. Althea','Ljgo','Tenzero','White Wolsy','Yeosim','Anua','K-Secret','Axis-Y','Luxetree','Pure Ground','AHC','Raip','3W Clinic','Ekel','Medicube','Mary&May',"I'm From",'Atomy','Kerasys','Alonie','Noblesse','Heeyul','Skin Soop','Care:Nel','Jigott','iUNIK','Farmstay','rom&nd','Anjo','Chasco','Panthedin','Green Finger','Aroma Olive','Christian Dean','Felicia'],
 'China' => ['Amazfit','Anker','Baseus','Huawei','Oraimo','Xiaomi'],
 'UAE' => ['Ajmal','Al Haramain','Huda Beauty','Rasasi','Swiss Arabian','Bateel'],
 'Canada' => ['Aldo','Cetaphil','MAC','The Ordinary'],
 'Netherlands' => ['Philips'],
 'Singapore' => ['Charles & Keith'],
 'Lebanon' => ['Zuhair Murad'],
 'Belgium' => ['Samsonite','Godiva'],
];
function brand_country(string $n): string {
    static $m = null; if ($m === null) { $m = []; foreach (LL_BRAND_COUNTRY as $c => $bs) foreach ($bs as $b) $m[brand_slug($b)] = trim($c); }
    if ($n === '') return ''; $s = brand_slug($n); if (isset($m[$s])) return $m[$s];
    $o = brand_by_name($n)['origin']; return in_array($o, ['bd', 'house'], true) ? 'Bangladesh' : '';
}
