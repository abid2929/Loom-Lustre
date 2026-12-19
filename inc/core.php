<?php
// Loom & Lustre core: database, settings, helpers. PHP 8 + SQLite (no MySQL setup needed).
declare(strict_types=1);
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');
require_once __DIR__ . '/brands.php';
date_default_timezone_set('Asia/Dhaka');
mb_internal_encoding('UTF-8');

define('LL_ROOT', dirname(__DIR__));
define('LL_VERSION', '1.0.0');
if (getenv('LL_DEMO_BUILD')) define('LL_DEMO', true); // only used to build the static GitHub Pages demo

/** Private data folder: ~/loomlustre-data (outside public_html) when possible, else ./data (blocked by .htaccess). */
function data_dir(): string {
    static $d = null;
    if ($d !== null) return $d;
    if (getenv('LL_DATA_DIR')) return $d = getenv('LL_DATA_DIR');
    $home = getenv('HOME') ?: (function_exists('posix_getpwuid') ? (posix_getpwuid(posix_geteuid())['dir'] ?? '') : '');
    $c = [];
    if ($home && is_dir($home) && strpos(LL_ROOT, $home) === 0 && realpath($home) !== realpath(LL_ROOT)) $c[] = rtrim($home, '/') . '/loomlustre-data';
    $c[] = LL_ROOT . '/data';
    foreach ($c as $dir) {
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        if (is_dir($dir) && is_writable($dir)) {
            if (!file_exists("$dir/.htaccess")) @file_put_contents("$dir/.htaccess", "Require all denied\nDeny from all\n");
            return $d = $dir;
        }
    }
    return $d = LL_ROOT . '/data';
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $file = data_dir() . '/shop.sqlite';
    $new = !file_exists($file);
    $pdo = new PDO('sqlite:' . $file, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $pdo->exec('PRAGMA journal_mode=WAL; PRAGMA foreign_keys=ON; PRAGMA busy_timeout=4000;');
    $pdo->exec("
    CREATE TABLE IF NOT EXISTS settings (k TEXT PRIMARY KEY, v TEXT);
    CREATE TABLE IF NOT EXISTS categories (
        id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, slug TEXT UNIQUE NOT NULL,
        tagline TEXT DEFAULT '', image TEXT DEFAULT '', sort INTEGER DEFAULT 0, active INTEGER DEFAULT 1);
    CREATE TABLE IF NOT EXISTS products (
        id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, slug TEXT UNIQUE NOT NULL, category_id INTEGER,
        brand TEXT DEFAULT '', price INTEGER DEFAULT 0, old_price INTEGER DEFAULT 0, images TEXT DEFAULT '[]',
        shades TEXT DEFAULT '', size TEXT DEFAULT '', stock INTEGER DEFAULT 20, short TEXT DEFAULT '', description TEXT DEFAULT '',
        how_to TEXT DEFAULT '', tags TEXT DEFAULT '', featured INTEGER DEFAULT 0, bestseller INTEGER DEFAULT 0, is_new INTEGER DEFAULT 1,
        active INTEGER DEFAULT 1, sort INTEGER DEFAULT 0, views INTEGER DEFAULT 0, sold INTEGER DEFAULT 0, created TEXT, updated TEXT);
    CREATE INDEX IF NOT EXISTS ix_prod_cat ON products(category_id, active);
    CREATE TABLE IF NOT EXISTS orders (
        id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT UNIQUE, name TEXT, phone TEXT, address TEXT, area TEXT, note TEXT,
        items TEXT, subtotal INTEGER, delivery INTEGER, total INTEGER, status TEXT DEFAULT 'new', admin_note TEXT DEFAULT '',
        seen INTEGER DEFAULT 0, ip TEXT, created TEXT, updated TEXT);
    CREATE INDEX IF NOT EXISTS ix_ord_status ON orders(status);
    CREATE TABLE IF NOT EXISTS hits (ip TEXT, kind TEXT, t INTEGER);
    CREATE TABLE IF NOT EXISTS reviews (
        id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INTEGER, name TEXT, phone TEXT DEFAULT '', rating INTEGER DEFAULT 5,
        body TEXT DEFAULT '', approved INTEGER DEFAULT 0, ip TEXT DEFAULT '', created TEXT);
    CREATE INDEX IF NOT EXISTS ix_rev_prod ON reviews(product_id, approved);
    CREATE TABLE IF NOT EXISTS admins (
        id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE NOT NULL, name TEXT DEFAULT '', pass TEXT NOT NULL,
        role TEXT DEFAULT 'staff', active INTEGER DEFAULT 1, last_login TEXT, created TEXT);
    CREATE TABLE IF NOT EXISTS logins (username TEXT, ok INTEGER, ip TEXT, t TEXT);
    CREATE TABLE IF NOT EXISTS collections (
        id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, slug TEXT UNIQUE NOT NULL, tagline TEXT DEFAULT '',
        image TEXT DEFAULT '', sort INTEGER DEFAULT 0, active INTEGER DEFAULT 1);
    CREATE TABLE IF NOT EXISTS visits (vid TEXT, ip TEXT, path TEXT, kind TEXT DEFAULT 'view', ref TEXT DEFAULT '', day TEXT, t INTEGER);
    CREATE INDEX IF NOT EXISTS ix_vis_day ON visits(day);
    CREATE INDEX IF NOT EXISTS ix_vis_t ON visits(t);
    ");
    $pc0 = array_column($pdo->query('PRAGMA table_info(products)')->fetchAll(), 'name');
    foreach (['collection_id' => 'INTEGER DEFAULT 0', 'sizes' => "TEXT DEFAULT ''", 'image_tags' => "TEXT DEFAULT '{}'"] as $c => $t)
        if (!in_array($c, $pc0, true)) $pdo->exec("ALTER TABLE products ADD COLUMN $c $t");
    // v1.1: flash sale flag, payment method + courier fields on orders
    $pc = array_column($pdo->query('PRAGMA table_info(products)')->fetchAll(), 'name');
    if (!in_array('flash_sale', $pc, true)) $pdo->exec('ALTER TABLE products ADD COLUMN flash_sale INTEGER DEFAULT 0');
    if (!in_array('photos', array_column($pdo->query('PRAGMA table_info(reviews)')->fetchAll(), 'name'), true)) $pdo->exec("ALTER TABLE reviews ADD COLUMN photos TEXT DEFAULT '[]'");   // v2.0.23 review photos
    $oc = array_column($pdo->query('PRAGMA table_info(orders)')->fetchAll(), 'name');
    foreach (['payment' => "TEXT DEFAULT 'cod'", 'trx_id' => "TEXT DEFAULT ''", 'courier' => "TEXT DEFAULT ''", 'tracking' => "TEXT DEFAULT ''"] as $c => $t)
        if (!in_array($c, $oc, true)) $pdo->exec("ALTER TABLE orders ADD COLUMN $c $t");
    // v1.2: shared admin (same on every shop). Extra columns + tables it needs.
    $pc = array_column($pdo->query('PRAGMA table_info(products)')->fetchAll(), 'name');
    if (!in_array('ext_id', $pc, true)) $pdo->exec("ALTER TABLE products ADD COLUMN ext_id TEXT DEFAULT ''");
    $oc = array_column($pdo->query('PRAGMA table_info(orders)')->fetchAll(), 'name');
    foreach (['paid' => 'INTEGER DEFAULT 0', 'hist' => "TEXT DEFAULT '[]'", 'courier_json' => "TEXT DEFAULT ''", 'src' => "TEXT DEFAULT 'website'", 'district' => "TEXT DEFAULT ''", 'thana' => "TEXT DEFAULT ''", 'addr' => "TEXT DEFAULT ''"] as $c => $t)
        if (!in_array($c, $oc, true)) $pdo->exec("ALTER TABLE orders ADD COLUMN $c $t");
    $pdo->exec("CREATE TABLE IF NOT EXISTS col_items (collection_id INTEGER, product_id INTEGER, PRIMARY KEY(collection_id, product_id));
        CREATE TABLE IF NOT EXISTS audit (t INTEGER, u TEXT, w TEXT);
        CREATE TABLE IF NOT EXISTS capi_log (t INTEGER, code INTEGER);");
    if (!$new && (int)$pdo->query('SELECT COUNT(*) FROM col_items')->fetchColumn() === 0)
        $pdo->exec('INSERT OR IGNORE INTO col_items(collection_id, product_id) SELECT collection_id, id FROM products WHERE collection_id > 0');
    $pdo->exec("UPDATE settings SET v='What are you looking for?' WHERE k='h_cats_t' AND v='Shop by category'");
    // v1.3: fashion categories. Added once, and only to a shop that still has the demo products.
    if (!$pdo->query("SELECT 1 FROM settings WHERE k='v13_fashion'")->fetchColumn()) {
        $pdo->exec("INSERT OR REPLACE INTO settings(k,v) VALUES('v13_fashion','1')");
        if (!$new && $pdo->query("SELECT 1 FROM products WHERE slug='velvet-red-matte-lipstick'")->fetchColumn()) { require_once __DIR__ . '/seed.php'; ll_seed_fashion($pdo); }
    }
    // v1.5: Watches + Home departments and Nykaa-style home sections
    if (!$pdo->query("SELECT 1 FROM settings WHERE k='v15_home'")->fetchColumn()) {
        $pdo->exec("INSERT OR REPLACE INTO settings(k,v) VALUES('v15_home','1')");
        $pdo->exec("UPDATE settings SET v='Iconic Styles, Unreal Savings' WHERE k='h_spot_t' AND lower(v)='in the spotlight'");
        if (!$new && $pdo->query("SELECT 1 FROM categories WHERE slug='ethnic'")->fetchColumn()) { require_once __DIR__ . '/seed.php'; ll_seed_v15($pdo); }
    }
    // v1.6: separate Luxe store (own lx- categories and products)
    if (!$pdo->query("SELECT 1 FROM settings WHERE k='v16_luxe'")->fetchColumn()) {
        $pdo->exec("INSERT OR REPLACE INTO settings(k,v) VALUES('v16_luxe','1')");
        if (!$new && $pdo->query("SELECT 1 FROM categories WHERE slug='watches'")->fetchColumn()) { require_once __DIR__ . '/seed.php'; ll_seed_v16($pdo); }
    }
    // v1.7: more fashion products
    if (!$pdo->query("SELECT 1 FROM settings WHERE k='v17_more'")->fetchColumn()) {
        $pdo->exec("INSERT OR REPLACE INTO settings(k,v) VALUES('v17_more','1')");
        if (!$new && $pdo->query("SELECT 1 FROM categories WHERE slug='westernwear'")->fetchColumn()) { require_once __DIR__ . '/seed.php'; ll_seed_v17($pdo); }
    }
    // v1.9: multi-brand store. Demo products get fitting brand names (text only); about 1 in 4 keeps the house label.
    if (!$pdo->query("SELECT 1 FROM settings WHERE k='v18_brands'")->fetchColumn()) {
        $pdo->exec("INSERT OR REPLACE INTO settings(k,v) VALUES('v18_brands','1')");
        require_once __DIR__ . '/brands.php'; ll_assign_brands($pdo);
        $pdo->exec("UPDATE settings SET v='Iconic Styles, Unreal Savings' WHERE k='h_spot_t' AND lower(v)='in the spotlight'");
    }
    // v1.9.2: the big catalogue (~1,400 products, every section), added once
    if (!$pdo->query("SELECT 1 FROM settings WHERE k='v20_cat'")->fetchColumn() && !defined('LL_DEMO') && (int)$pdo->query("SELECT COUNT(*) FROM categories WHERE slug='ethnic'")->fetchColumn() > 0) {
        $pdo->exec("INSERT OR REPLACE INTO settings(k,v) VALUES('v20_cat','1')");
        require_once __DIR__ . '/catalog_seed.php'; ll_seed_catalog($pdo);
    }
    // v2.0.11: Food department (snacks & gift food), added once
    if (!$pdo->query("SELECT 1 FROM settings WHERE k='v21_food'")->fetchColumn() && !defined('LL_DEMO') && (int)$pdo->query("SELECT COUNT(*) FROM categories WHERE slug='ethnic'")->fetchColumn() > 0) {
        $pdo->exec("INSERT OR REPLACE INTO settings(k,v) VALUES('v21_food','1')");
        require_once __DIR__ . '/catalog_seed.php'; ll_seed_food($pdo);
    }
    // v2.0.18: owner's beauty list items 38+ (added once)
    if (!$pdo->query("SELECT 1 FROM settings WHERE k='v22_beauty'")->fetchColumn() && !defined('LL_DEMO') && (int)$pdo->query("SELECT COUNT(*) FROM categories WHERE slug='skincare'")->fetchColumn() > 0) {
        $pdo->exec("INSERT OR REPLACE INTO settings(k,v) VALUES('v22_beauty','1')");
        require_once __DIR__ . '/catalog_seed.php'; ll_seed_beauty2($pdo);
    }
    // v2.0.19: 2-3 photos of the SAME product for the beauty list items (only where the owner kept our single photo)
    if (!$pdo->query("SELECT 1 FROM settings WHERE k='v23_bp_photos'")->fetchColumn() && is_file(__DIR__ . '/beauty2-photos.json')) {
        $pdo->exec("INSERT OR REPLACE INTO settings(k,v) VALUES('v23_bp_photos','1')");
        $map = json_decode((string)file_get_contents(__DIR__ . '/beauty2-photos.json'), true) ?: [];
        $sel = $pdo->prepare('SELECT id, images FROM products WHERE ext_id=?'); $up = $pdo->prepare('UPDATE products SET images=? WHERE id=?');
        foreach ($map as $sku => $extra) { $sel->execute([$sku]); $r = $sel->fetch(); if (!$r) continue; $a = json_decode((string)$r['images'], true) ?: [];
            if (count($a) === 1 && str_starts_with((string)$a[0], 'assets/img/p/bp/')) $up->execute([json_encode(array_merge($a, $extra), JSON_UNESCAPED_SLASHES), $r['id']]); }
    }
    // v2.0.19: Organic Food category in the Food department (owner adds the products in admin)
    if (!$pdo->query("SELECT 1 FROM settings WHERE k='v23_organic'")->fetchColumn() && (int)$pdo->query("SELECT COUNT(*) FROM categories WHERE slug='chocolates'")->fetchColumn() > 0) {
        $pdo->exec("INSERT OR REPLACE INTO settings(k,v) VALUES('v23_organic','1')");
        if (!$pdo->query("SELECT 1 FROM categories WHERE slug='organic-food'")->fetchColumn()) $pdo->prepare('INSERT INTO categories(name,slug,tagline,image,sort) VALUES(?,?,?,?,?)')->execute(['Organic Food', 'organic-food', 'Pure, natural and chemical-free food', '', (int)$pdo->query('SELECT COALESCE(MAX(sort),0) FROM categories')->fetchColumn() + 1]);
    }
    // v1.9.1: old beauty-only shop texts become fashion + beauty (only when the owner has not changed them)
    if (!$pdo->query("SELECT 1 FROM settings WHERE k='v19_text'")->fetchColumn()) {
        $pdo->exec("INSERT OR REPLACE INTO settings(k,v) VALUES('v19_text','1')");
        $fix = [
            'meta_title' => ['Loom & Lustre | Lipstick, Skincare & Beauty Shop in Bangladesh', 'Loom & Lustre | Online Fashion & Beauty Shop in Bangladesh'],
            'meta_desc' => ['Loom & Lustre: original lipstick, skincare, perfume, nail polish and makeup in Bangladesh. Cash on delivery all over the country.', 'Loom & Lustre: sarees, three piece, panjabi, westernwear, shoes, bags, watches, jewellery, home decor, makeup and skincare from top brands in Bangladesh. Cash on delivery all over the country.'],
            'meta_keywords' => ['lipstick bangladesh, skincare, makeup, perfume, nail polish, cosmetics shop, loom and lustre', 'online fashion shop bangladesh, saree, three piece, panjabi, kurti, women dress, men fashion, kids wear, shoes, bags, watches, jewellery, makeup, skincare, loom and lustre'],
            'about' => ['Loom & Lustre brings you hand-picked lipsticks, skincare, fragrance and nail colours that are original, gentle on skin and fairly priced. Every order is checked by hand before it leaves our hands.', 'Loom & Lustre brings you women, men and kids fashion, shoes, bags, watches, jewellery, home decor and beauty from top brands, fairly priced. Every order is checked by hand before it leaves our hands.'],
            'h_band_t' => ['Beauty you can trust', 'Fashion & beauty you can trust'],
            'h_help_s' => ['Send us a selfie or tell us your skin tone. We will suggest the right lipstick or foundation shade, free.', 'Not sure about a size, colour or shade? Message us and we will help you choose, free.'],
            'wa_popup' => ['Need help choosing a shade? Ask us on WhatsApp.', 'Need help choosing a size or colour? Ask us on WhatsApp.'],
        ];
        $u = $pdo->prepare('UPDATE settings SET v=? WHERE k=? AND v=?');
        foreach ($fix as $k => [$old, $nw]) $u->execute([$nw, $k, $old]);
        // the shop's own social pages (only filled when still empty)
        foreach (['facebook' => 'https://www.facebook.com/share/1FTeAwuCNu/', 'instagram' => 'https://www.instagram.com/loom__lustre26', 'tiktok' => 'https://www.tiktok.com/@moments2.1', 'youtube' => 'https://www.youtube.com/@loomlustrebd'] as $k => $v) $pdo->prepare("INSERT INTO settings(k,v) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v WHERE settings.v=''")->execute([$k, $v]);
    }
    if ($new) { require_once __DIR__ . '/seed.php'; ll_seed($pdo); $pdo->exec('INSERT OR IGNORE INTO col_items(collection_id, product_id) SELECT collection_id, id FROM products WHERE collection_id > 0'); require_once __DIR__ . '/brands.php'; ll_assign_brands($pdo); }
    return $pdo;
}

/* ---------- settings ---------- */
function defaults(): array {
    return [
        'shop_name' => 'Loom & Lustre',
        'shop_sub' => 'Fashion & Beauty',
        'announce' => 'Cash on delivery all over Bangladesh  •  100% original products  •  Free delivery on orders over ৳3,000',
        'phone' => '01XXXXXXXXX',
        'whatsapp' => '', 'wa_on' => '0',
        'email' => '',
        'address' => 'Dhaka, Bangladesh',
        'facebook' => 'https://www.facebook.com/share/1FTeAwuCNu/',
        'instagram' => 'https://www.instagram.com/loom__lustre26',
        'tiktok' => 'https://www.tiktok.com/@moments2.1',
        'youtube' => 'https://www.youtube.com/@loomlustrebd',
        'delivery_in' => '70',
        'delivery_out' => '130',
        'delivery_in_label' => 'Inside Dhaka',
        'delivery_out_label' => 'Outside Dhaka',
        'free_over' => '3000',
        'currency' => '৳',
        'about' => 'Loom & Lustre brings you hand-picked sarees, kurtis, westernwear, shoes, bags, jewellery and beauty that are original, well made and fairly priced. Every order is checked by hand before it leaves our hands.',
        'meta_desc' => 'Loom & Lustre: sarees, kurtis, westernwear, shoes, bags, jewellery, lipstick and skincare in Bangladesh. Cash on delivery all over the country.',
        'wa_popup' => 'Need help choosing a size or colour? Ask us on WhatsApp.',
        'pixel_id' => '',
        'ga_id' => '',
        'notify_email' => '',
        // Home slider: 4 slides, each with image, small line, big title, text, button, link
        's1_on' => '1', 's1_img' => 'assets/img/b/ethnic-festive.webp', 's1_kicker' => 'ETHNIC WEAR FESTIVAL', 's1_title' => 'Sarees & kurtis for every celebration', 's1_text' => 'Banarasi, katan and soft silk sarees, block print kurtis and festive salwar sets.', 's1_btn' => 'Shop ethnic wear', 's1_link' => 'c/ethnic', 's1_dark' => '0',
        's2_on' => '1', 's2_img' => 'assets/img/b/owner-lip.webp', 's2_kicker' => 'NEW IN', 's2_title' => 'Moonlight Lip Tint Set', 's2_text' => '8 rich shades in one cute box. Soft matte finish that stays all day.', 's2_btn' => 'Shop lips', 's2_link' => 'c/lips', 's2_dark' => '0',
        's3_on' => '1', 's3_img' => 'assets/img/b/western-edit.webp', 's3_kicker' => 'WESTERNWEAR', 's3_title' => 'Fresh styles, easy days', 's3_text' => 'Shirt dresses, co-ord sets and party gowns.', 's3_btn' => 'Shop westernwear', 's3_link' => 'c/westernwear', 's3_dark' => '0',
        's4_on' => '1', 's4_img' => 'assets/img/b/men-edit.webp', 's4_kicker' => 'MEN', 's4_title' => 'Sharp suits & easy shirts', 's4_text' => 'Formals, casuals, jackets and shoes for him.', 's4_btn' => 'Shop men', 's4_link' => 'd/men', 's4_dark' => '0',
        // delivery
        'delivery_time_in' => '1 to 2 days', 'delivery_time_out' => '2 to 4 days',
        // payment
        'cod_on' => '1', 'bkash_on' => '0', 'bkash_number' => '', 'bkash_type' => 'Personal', 'nagad_on' => '0', 'nagad_number' => '', 'nagad_type' => 'Personal', 'rocket_on' => '0', 'rocket_number' => '', 'rocket_type' => 'Personal', 'upay_on' => '0', 'upay_number' => '', 'upay_type' => 'Personal',
        'pay_note' => 'Send the total amount, then write your Transaction ID below.',
        // courier
        'courier' => 'none', 'steadfast_key' => '', 'steadfast_secret' => '',
        // SMS (bulksmsbd.net style API)
        'sms_on' => '0', 'sms_url' => 'http://bulksmsbd.net/api/smsapi', 'sms_api_key' => '', 'sms_sender' => '',
        'sms_order' => 'Dear {name}, your order {code} of Tk {total} is received. We will call you soon. - Loom & Lustre',
        'sms_shipped' => 'Dear {name}, your order {code} is on the way. - Loom & Lustre',
        // Meta pixel + Conversions API
        'capi_token' => '', 'capi_test' => '',
        // SEO
        'meta_title' => 'Loom & Lustre | Fashion & Beauty Shop in Bangladesh',
        'meta_keywords' => 'online fashion shop bangladesh, saree, three piece, panjabi, kurti, women dress, men fashion, kids wear, shoes, bags, watches, jewellery, makeup, skincare, loom and lustre',
        // homepage sections (Homepage CMS)
        'h_cats_on' => '1', 'h_cats_t' => 'What are you looking for?', 'h_cats_s' => '',
        'h_flash_on' => '1', 'h_flash_t' => 'Flash sale', 'h_flash_s' => 'Hurry, these prices end tonight',
        'h_celeb_on' => '1', 'h_celeb_t' => 'Celebration-ready Categories',
        'h_eid_on' => '1', 'h_eid_t' => 'Build Your Eid Wardrobe',
        'h_spot_on' => '1', 'h_spot_t' => 'Iconic Styles, Unreal Savings', 'h_spot_s' => 'The biggest offers in every department',
        'h_styles_on' => '1', 'h_styles_t' => 'Styles To Celebrate In', 'h_styles_s' => 'Ready-made edits for every occasion',
        'h_picks_on' => '1', 'h_picks_t' => "Stylists' Picks", 'h_picks_s' => 'CHOSEN BY OUR STYLISTS THIS WEEK',
        'h_luxe_on' => '1', 'h_luxe_t' => 'The Luxe Edit', 'h_luxe_s' => 'Silk, gold and fine finishes for the moments that matter.',
        'h_circles_on' => '1', 'h_circles_t' => 'Find everything for your every need', 'h_circles_s' => 'Fashion, beauty and accessories in one place',
        'h_deals_on' => '1', 'h_deals_t' => 'Deals of the week', 'h_deals_s' => 'Special prices for a short time',
        'h_promo_on' => '0',
        'h_best_on' => '1', 'h_best_t' => 'Bestsellers', 'h_best_s' => 'What our customers love most',
        'h_band_on' => '1', 'h_band_t' => 'Fashion & beauty you can trust',
        'h_makeup_on' => '1', 'h_makeup_t' => 'Makeup must-haves', 'h_makeup_s' => 'Palettes, blush, mascara and more',
        'h_skin_on' => '1', 'h_skin_t' => 'Skincare favourites', 'h_skin_s' => 'Serums and creams for a healthy glow',
        'h_new_on' => '1', 'h_new_t' => 'New in', 'h_new_s' => 'Fresh arrivals this week',
        'h_reviews_on' => '1', 'h_reviews_t' => 'Loved by our customers',
        'h_help_on' => '1', 'h_help_t' => 'Not sure which shade?', 'h_help_s' => 'Not sure about a size, colour or shade? Message us and we will help you choose, free.',
    ];
}
function settings(): array {
    static $s = null;
    if ($s !== null) return $s;
    $s = defaults();
    foreach (db()->query('SELECT k,v FROM settings') as $r) $s[$r['k']] = $r['v'];
    return $s;
}
function set_setting(string $k, string $v): void {
    db()->prepare('INSERT INTO settings(k,v) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v')->execute([$k, $v]);
}
function S(string $k): string { return (string)(settings()[$k] ?? ''); }

/* ---------- helpers ---------- */
function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function base_url(): string {
    static $b = null;
    if ($b !== null) return $b;
    if (defined('LL_DEMO')) return $b = (getenv('LL_DEMO_BASE') ?: '/');
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    if (basename($dir) === 'admin') $dir = dirname($dir);
    return $b = rtrim($dir, '/') . '/';
}
function url(string $path = ''): string { return base_url() . ltrim($path, '/'); }
function site_origin(): string {
    if (defined('LL_DEMO')) return getenv('LL_DEMO_ORIGIN') ?: 'https://abid2929.github.io';
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}
function abs_url(string $path = ''): string {
    $u = url($path);
    if (defined('LL_DEMO') && $path !== '' && !str_contains(basename($path), '.')) $u .= '/';
    return site_origin() . $u;
}
function money($n): string { return S('currency') . number_format((int)$n); }
function slugify(string $s): string {
    $s = mb_strtolower(trim($s));
    $s = preg_replace('/[^\p{L}\p{N}]+/u', '-', $s);
    $s = trim((string)$s, '-');
    return $s !== '' ? mb_substr($s, 0, 80) : 'item-' . substr(md5((string)microtime(true)), 0, 6);
}
function unique_slug(string $table, string $base, int $ignoreId = 0): string {
    $slug = slugify($base); $try = $slug; $i = 2;
    $st = db()->prepare("SELECT id FROM $table WHERE slug=? AND id<>?");
    while (true) { $st->execute([$try, $ignoreId]); if (!$st->fetch()) return $try; $try = $slug . '-' . $i++; }
}
function img_url(string $p): string {
    if ($p === '') return url('assets/img/placeholder.svg');
    if (preg_match('~^https?://~', $p)) return str_contains($p, 'images.pexels.com') ? str_replace(['&h=875&fit=crop', 'w=700'], ['', 'w=1000'], $p) : $p;   // whole photo, no centre crop (heads stay in)
    return url($p);
}
/** Small copy for cards: foo.webp -> foo-s.webp when it exists. */
function img_small(string $p): string {
    if ($p !== '' && !preg_match('~^https?://~', $p)) {
        $s = preg_replace('~\.(webp|jpe?g|png)$~i', '-s.$1', $p);
        if ($s !== $p && is_file(LL_ROOT . '/' . $s)) return url($s);
        $s = preg_replace('~\.(jpe?g|png)$~i', '-s.webp', $p);
        if ($s !== $p && is_file(LL_ROOT . '/' . $s)) return url($s);
    }
    $u = img_url($p); return str_contains($u, 'images.pexels.com') ? str_replace('w=1000', 'w=600', $u) : $u;
}
function p_images(array $p): array { $a = json_decode(($p['images'] ?? '') ?: '[]', true); return is_array($a) ? array_values(array_filter($a)) : []; }
function p_image(array $p): string { return p_images($p)[0] ?? ''; }
function list_csv(string $s): array { return array_values(array_filter(array_map('trim', preg_split('/[,\n]+/u', $s)), 'strlen')); }
function discount_pct(array $p): int { return ($p['old_price'] > $p['price'] && $p['old_price'] > 0) ? (int)round(100 - $p['price'] * 100 / $p['old_price']) : 0; }
function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }
function rate_ok(string $kind, int $max, int $secs): bool {
    $pdo = db(); $now = time();
    $pdo->prepare('DELETE FROM hits WHERE t<?')->execute([$now - 86400]);
    $st = $pdo->prepare('SELECT COUNT(*) FROM hits WHERE ip=? AND kind=? AND t>?');
    $st->execute([client_ip(), $kind, $now - $secs]);
    if ((int)$st->fetchColumn() >= $max) return false;
    $pdo->prepare('INSERT INTO hits(ip,kind,t) VALUES(?,?,?)')->execute([client_ip(), $kind, $now]);
    return true;
}
function categories(bool $activeOnly = true): array {
    // Storefront: the Fashion store and the Luxe store (slug lx-...) each see only their own categories.
    $w = $activeOnly ? " WHERE active=1 AND slug " . (ll_lux() ? '' : 'NOT ') . "LIKE 'lx-%'" : '';
    return db()->query('SELECT * FROM categories' . $w . ' ORDER BY sort, id')->fetchAll();
}
/** True on Luxe store pages (luxe home, lx- categories and their products). */
function ll_lux(?bool $set = null): bool {
    if ($set !== null) { $GLOBALS['ll_lux'] = $set; if ($set) $GLOBALS['ll_body'] = 'lxm'; }
    return !empty($GLOBALS['ll_lux']);
}
function norm_phone(string $p): string {
    $p = strtr($p, ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9']);
    $d = preg_replace('/\D/', '', $p);
    if (strlen($d) === 13 && str_starts_with($d, '880')) $d = substr($d, 2);
    return $d;
}
/** True when a real phone number is set (not the 01XXXXXXXXX placeholder). */
function has_phone(): bool { return (bool)preg_match('/\d{6}/', S('phone')); }

/** WhatsApp number in 8801XXXXXXXXX form, from the WhatsApp setting or the phone. '' if none is set yet. */
function wa_number(): string {
    $n = norm_phone(S('whatsapp') ?: S('phone'));
    if (strlen($n) === 11 && $n[0] === '0') return '88' . $n;
    return strlen($n) >= 11 ? $n : '';
}
/** WhatsApp shown on the site? (admin > Shop info switch; Dec 3: owner turned it off) */
function wa_on(): bool { return S('wa_on') === '1' && wa_number() !== ''; }
function wa_link(string $text = ''): string {
    $n = wa_number();
    return $n ? 'https://wa.me/' . $n . ($text !== '' ? '?text=' . rawurlencode($text) : '') : url('contact');
}
function json_out($data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
const ORDER_STATUS = [
    'new' => 'নতুন', 'confirmed' => 'কনফার্মড', 'shipped' => 'পাঠানো হয়েছে',
    'delivered' => 'ডেলিভারি সম্পন্ন', 'cancelled' => 'বাতিল', 'returned' => 'ফেরত',
];
const ORDER_STATUS_EN = [
    'new' => 'Received', 'confirmed' => 'Confirmed', 'shipped' => 'On the way',
    'delivered' => 'Delivered', 'cancelled' => 'Cancelled', 'returned' => 'Returned',
];
const PAYMENTS = ['cod' => 'Cash on delivery', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket', 'upay' => 'Upay', 'online' => 'Online payment'];

/* ---------- outside services (all optional, switched on from Admin > Site settings) ---------- */
function http_call(string $method, string $url, array $headers = [], ?string $body = null, int $timeout = 12): array {
    if (!function_exists('curl_init')) return [0, ''];
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    $res = (string)curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    return [$code, $res];
}
function fill_tpl(string $t, array $o): string {
    return strtr($t, ['{name}' => $o['name'] ?? '', '{code}' => $o['code'] ?? '', '{total}' => (string)($o['total'] ?? ''), '{tracking}' => $o['tracking'] ?? '']);
}
/** SMS through a bulksmsbd.net style GET API. Returns true when the gateway answered OK. */
function send_sms(string $phone, string $text, bool $force = false): bool {
    if (defined('LL_DEMO') || (!$force && S('sms_on') !== '1')) return false;
    $tpl = S('sms_tpl');   // any gateway: a link with {number} and {message}
    if ($tpl !== '' && preg_match('~^https?://~', $tpl)) {
        $num = norm_phone($phone); if (strlen($num) === 11) $num = '88' . $num;
        [$code] = http_call('GET', str_replace(['{number}', '{message}'], [rawurlencode($num), rawurlencode($text)], $tpl));
        return $code >= 200 && $code < 300;
    }
    if (S('sms_api_key') === '') return false;
    $q = http_build_query(['api_key' => S('sms_api_key'), 'type' => 'text', 'number' => '88' . norm_phone($phone), 'senderid' => S('sms_sender'), 'message' => $text]);
    [$code, $res] = http_call('GET', S('sms_url') . '?' . $q);
    return $code >= 200 && $code < 300;
}
/** Meta Conversions API: server copy of a browser event (same event_id, so Meta counts it once). */
function capi_event(string $name, string $eventId, array $custom = [], array $user = []): void {
    if (S('pixel_id') === '' || S('capi_token') === '' || defined('LL_DEMO')) return;
    $ud = ['client_ip_address' => client_ip(), 'client_user_agent' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300)];
    if (!empty($user['phone'])) $ud['ph'] = [hash('sha256', '880' . substr(norm_phone($user['phone']), 1))];
    if (!empty($user['name'])) $ud['fn'] = [hash('sha256', mb_strtolower(trim(explode(' ', $user['name'])[0])))];
    // v2.0.23: more match keys = Meta finds more of the buyers who saw the ad (better ad results)
    if (!empty($user['name']) && count($nm = preg_split('~\s+~u', trim($user['name']))) > 1) $ud['ln'] = [hash('sha256', mb_strtolower(end($nm)))];
    if (!empty($user['phone'])) $ud['external_id'] = [hash('sha256', norm_phone($user['phone']))];
    if (!empty($user['city'])) $ud['ct'] = [hash('sha256', preg_replace('~[^a-z]~', '', strtolower($user['city'])))];
    $ud['country'] = [hash('sha256', 'bd')];
    foreach (['fbp' => '_fbp', 'fbc' => '_fbc'] as $k => $c) if (!empty($_COOKIE[$c])) $ud[$k] = $_COOKIE[$c];
    $ev = ['event_name' => $name, 'event_time' => time(), 'event_id' => $eventId, 'action_source' => 'website', 'event_source_url' => (string)($_SERVER['HTTP_REFERER'] ?? ''), 'user_data' => $ud, 'custom_data' => $custom];
    $body = ['data' => [$ev]];
    if (S('capi_test') !== '') $body['test_event_code'] = S('capi_test');
    [$code] = http_call('POST', 'https://graph.facebook.com/v19.0/' . rawurlencode(S('pixel_id')) . '/events?access_token=' . rawurlencode(S('capi_token')), ['Content-Type: application/json'], json_encode($body), 6);
    try { db()->prepare('INSERT INTO capi_log(t,code) VALUES(?,?)')->execute([time(), $code]); } catch (Throwable $e) {}
    $n = (int)S('capi_count'); set_setting('capi_count', (string)($n + 1));
}
/** Steadfast courier: create a parcel for an order. Returns [ok, message, tracking]. */
function steadfast_create(array $o): array {
    if (S('steadfast_key') === '' || S('steadfast_secret') === '') return [false, 'Steadfast API keys are missing (Settings > Courier Automation).', ''];
    $cod = ($o['payment'] ?? 'cod') === 'cod' ? (int)$o['total'] : 0;
    $body = json_encode(['invoice' => $o['code'], 'recipient_name' => $o['name'], 'recipient_phone' => norm_phone($o['phone']), 'recipient_address' => mb_substr($o['address'], 0, 250), 'cod_amount' => $cod, 'note' => $o['note'] ?? '']);
    [$code, $res] = http_call('POST', rtrim(S('sf_base') ?: 'https://portal.packzy.com/api/v1', '/') . '/create_order', ['Api-Key: ' . S('steadfast_key'), 'Secret-Key: ' . S('steadfast_secret'), 'Content-Type: application/json'], $body);
    $j = json_decode($res, true) ?: [];
    if ($code === 200 && !empty($j['consignment']['tracking_code'])) return [true, 'Sent to Steadfast.', (string)$j['consignment']['tracking_code']];
    return [false, 'Steadfast error: ' . mb_substr((string)($j['message'] ?? $res ?: 'no answer'), 0, 160), ''];
}
/** Average rating and count of approved reviews for each product id. */
function review_stats(): array {
    static $r = null;
    if ($r !== null) return $r;
    $r = [];
    foreach (db()->query('SELECT product_id, AVG(rating) a, COUNT(*) n FROM reviews WHERE approved=1 GROUP BY product_id') as $x) $r[(int)$x['product_id']] = [round((float)$x['a'], 1), (int)$x['n']];
    return $r;
}
function collections(bool $activeOnly = true): array {
    return db()->query('SELECT * FROM collections' . ($activeOnly ? ' WHERE active=1' : '') . ' ORDER BY sort, id')->fetchAll();
}
/** Count a storefront page view (bots skipped). Kept 90 days. */
function track_visit(string $path, string $kind = 'view'): void {
    if (defined('LL_DEMO') || PHP_SAPI === 'cli') return;
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '' || preg_match('~bot|crawl|spider|slurp|facebookexternalhit|preview|monitor|curl|wget|python|headless~i', $ua)) return;
    $vid = (string)($_COOKIE['llv'] ?? '');
    if (!preg_match('/^[a-f0-9]{16}$/', $vid)) { $vid = bin2hex(random_bytes(8)); if (!headers_sent()) setcookie('llv', $vid, ['expires' => time() + 86400 * 365, 'path' => '/', 'samesite' => 'Lax']); }
    $ref = (string)($_SERVER['HTTP_REFERER'] ?? '');
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    $ref = ($ref !== '' && $host !== '' && stripos($ref, $host) === false) ? mb_substr((string)parse_url($ref, PHP_URL_HOST), 0, 80) : '';
    try {
        db()->prepare('INSERT INTO visits(vid,ip,path,kind,ref,day,t) VALUES(?,?,?,?,?,?,?)')->execute([$vid, client_ip(), mb_substr($path, 0, 160), $kind, $ref, date('Y-m-d'), time()]);
        if (random_int(1, 200) === 1) db()->prepare('DELETE FROM visits WHERE t<?')->execute([time() - 86400 * 90]);
    } catch (Throwable $e) {}
}

/** Page output filter: give every local catalogue image a srcset (-t 300w, -s 600w, full 1200w) so phones download small copies. */
function ll_img_filter(string $html): string {
    $base = url('');
    // An image inside a link/button whose text already says the same thing gets alt="" (no double read-out).
    $html = preg_replace_callback('~<(a|button)\b[^>]*>(?:(?!</?\1\b).)*?</\1>~is', function ($m) {
        if (stripos($m[0], '<img') === false) return $m[0];
        $text = mb_strtolower(trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags($m[0])))));
        if ($text === '') return $m[0];
        return preg_replace_callback('~(<img\b[^>]*\salt=")([^"]+)(")~i', fn($i) => str_contains($text, mb_strtolower(trim(html_entity_decode($i[2])))) ? $i[1] . $i[3] : $i[0], $m[0]);
    }, $html) ?? $html;
    // Photos in the first screen (hero + the next 3 sections) load at once, not lazy, so the page paints fast.
    if (($mp = stripos($html, '<main')) !== false) {
        $end = $mp; for ($i = 0; $i < 4 && $end !== false; $i++) $end = stripos($html, '<section', $end + 1);
        $end = $end === false ? strlen($html) : $end;
        $top = preg_replace_callback('~(slide-p">)?<img\b[^>]*>~i', fn($m) => !empty($m[1]) ? $m[0] : str_replace([' loading="lazy"', ' decoding="async"'], '', $m[0]), substr($html, $mp, $end - $mp));
        $html = substr($html, 0, $mp) . $top . substr($html, $end);
    }
    return preg_replace_callback('~<img\b[^>]*>~i', function ($m) use ($base) {
        $tag = $m[0];
        if (stripos($tag, 'srcset=') !== false || !preg_match('~\ssrc="([^"]+)"~', $tag, $s)) return $tag;
        $src = html_entity_decode($s[1]);
        // v2.0.22: Pexels photos: ask Pexels for the size the screen needs (tiny for icons, 360/600/1000 for cards).
        if (str_contains($src, 'images.pexels.com') && preg_match('~[?&]w=\d+~', $src)) {
            $pw = fn($n) => e(preg_replace('~([?&])w=\d+~', '${1}w=' . $n, $src));
            $w = preg_match('~width="(\d+)"~', $tag, $wm) ? (int)$wm[1] : 600;
            if ($w <= 160) return str_replace($s[0], ' src="' . $pw(max(120, $w * 2)) . '"', $tag);
            $set = $pw(360) . ' 360w, ' . $pw(600) . ' 600w, ' . $pw(1000) . ' 1000w';
            if (preg_match('~\ssizes="~', $tag)) return preg_replace('~^<img\b~i', '<img srcset="' . $set . '"', $tag);
            $lazy = stripos($tag, 'loading="lazy"') !== false;
            return preg_replace('~^<img\b~i', '<img srcset="' . $set . '" sizes="' . ($lazy ? 'auto, ' : '') . ($w <= 400 ? $w . 'px' : '(max-width:860px) 50vw, 25vw') . '"', $tag);
        }
        if (strpos($src, $base) !== 0 || !preg_match('~^(.*?)(-s|-t|-x)?\.(webp|jpe?g|png)$~i', substr($src, strlen($base)), $p)) return $tag;
        [$all, $stem, $suf, $ext] = $p;
        $f = fn($x) => is_file(LL_ROOT . '/' . $x) ? $x : '';
        $t = $f("$stem-t.$ext") ?: $f("$stem-t.webp"); if ($t === '') return $tag;
        $set = [$base . $t . ' 360w'];
        if (($xs = $f("$stem-x.webp")) !== '') array_unshift($set, $base . "$xs 160w");
        if (($sm = $f("$stem-s.$ext") ?: $f("$stem-s.webp")) !== '') $set[] = $base . "$sm 600w";
        if ($suf === '' || ($f("$stem.$ext") !== '' && preg_match('~width="(\d+)"~', $tag, $w) && (int)$w[1] >= 1000)) {
            $sz = @getimagesize(LL_ROOT . "/$stem.$ext"); if ($sz && $sz[0] > 300) $set[] = $base . "$stem.$ext {$sz[0]}w";
        }
        $w = preg_match('~width="(\d+)"~', $tag, $wm) ? (int)$wm[1] : 600;
        $lazy = stripos($tag, 'loading="lazy"') !== false;
        $sizes = $w <= 160 ? $w . 'px' : ($lazy ? 'auto, ' : '') . '(max-width:860px) 50vw, 25vw';
        if (preg_match('~\ssizes="~', $tag)) return preg_replace('~^<img\b~i', '<img srcset="' . e(implode(', ', $set)) . '"', $tag);
        return preg_replace('~^<img\b~i', '<img srcset="' . e(implode(', ', $set)) . '" sizes="' . $sizes . '"', $tag);
    }, $html);
}

/**
 * Admin photo helper: shrink a photo on this server to a sharp WebP (max 1600px wide) plus a 600px card copy (-s)
 * and a 300px phone copy (-t). Returns the new relative path, or the old one if the server cannot convert.
 */
function ll_make_sizes(string $rel, bool $keepName = false): string {
    $abs = LL_ROOT . '/' . $rel;
    if (!function_exists('imagewebp') || !is_file($abs) || !($info = @getimagesize($abs))) return $rel;
    if ($info[0] * $info[1] > 40000000) return $rel;
    @ini_set('memory_limit', '512M');
    $im = match ($info[2]) { IMAGETYPE_JPEG => @imagecreatefromjpeg($abs), IMAGETYPE_PNG => @imagecreatefrompng($abs), IMAGETYPE_WEBP => @imagecreatefromwebp($abs), default => false };
    if (!$im) return $rel;
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $o = (int)(@exif_read_data($abs)['Orientation'] ?? 1);
        $r = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0; if ($r) { $n = imagerotate($im, $r, 0); if ($n) { imagedestroy($im); $im = $n; } }
    }
    if (!imageistruecolor($im)) imagepalettetotruecolor($im);
    imagealphablending($im, false); imagesavealpha($im, true);
    $stem = preg_replace('~\.(webp|jpe?g|png)$~i', '', $rel);
    $w = imagesx($im); $h = imagesy($im);
    $save = function (int $max, string $file, int $q) use ($im, $w, $h) {
        if ($w > $max) { $nh = (int)round($h * $max / $w); $c = imagecreatetruecolor($max, $nh); imagealphablending($c, false); imagesavealpha($c, true); imagecopyresampled($c, $im, 0, 0, 0, 0, $max, $nh, $w, $h); } else $c = $im;
        $ok = imagewebp($c, LL_ROOT . '/' . $file, $q); if ($c !== $im) imagedestroy($c); return $ok;
    };
    $main = $keepName ? $rel : "$stem.webp";
    if (!$keepName && !$save(1600, $main, 84)) { imagedestroy($im); return $rel; }
    if ($w > 360) { $save(600, "$stem-s.webp", 80); $save(360, "$stem-t.webp", 72); $save(160, "$stem-x.webp", 72); }
    imagedestroy($im);
    if (!$keepName && $main !== $rel) @unlink($abs);
    return $main;
}

/* ---------- Site lock: while the shop is being edited, visitors must type a password first ----------
   On/off + password live in the admin (Site lock page). Server switches, for a new zip:
   put gate-init.txt (one line = the password) next to index.php to turn the lock ON with that password,
   or an empty gate-off.txt to turn it OFF. Each file is used once and deleted. */
function ll_gate_files(): void {
    $on = LL_ROOT . '/gate-init.txt'; $off = LL_ROOT . '/gate-off.txt';
    if (is_file($on)) { $p = trim((string)file_get_contents($on)); if ($p !== '') { set_setting('gate_hash', password_hash($p, PASSWORD_DEFAULT)); set_setting('gate_on', '1'); } @unlink($on); }
    if (is_file($off)) { set_setting('gate_on', '0'); @unlink($off); }
}
function ll_gate(): void {
    if (defined('LL_DEMO') || PHP_SAPI === 'cli') return;
    ll_gate_files();
    $on = db()->query("SELECT v FROM settings WHERE k='gate_on'")->fetchColumn();
    $hash = (string)db()->query("SELECT v FROM settings WHERE k='gate_hash'")->fetchColumn();
    if ($on !== '1' || $hash === '') return;
    $tok = hash_hmac('sha256', 'gate', $hash . '|' . __FILE__);
    if (hash_equals($tok, (string)($_COOKIE['llgate'] ?? ''))) return;
    $err = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['gate_pass'])) {
        if (rate_ok('gate', 10, 600) && password_verify((string)$_POST['gate_pass'], $hash)) {
            setcookie('llgate', $tok, ['expires' => time() + 86400 * 30, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
            header('Location: ' . ($_SERVER['REQUEST_URI'] ?? '/'), true, 303); exit;
        }
        $err = 'ভুল পাসওয়ার্ড · Wrong password';
    }
    http_response_code(401); header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
    $name = e(S('shop_name') ?: 'Loom & Lustre'); $logo = url('assets/img/lady-full.webp'); $fd = url('assets/fonts/');
    echo <<<HTML
<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>{$name} · Coming soon</title><link rel="icon" href="{$logo}">
<style>@font-face{font-family:Cg;src:url({$fd}cormorant-garamond-n.woff2) format("woff2")}@font-face{font-family:Js;src:url({$fd}jost-n.woff2) format("woff2")}
*{box-sizing:border-box}html,body{margin:0;min-height:100%}body{font:15px/1.5 Js,system-ui,sans-serif;color:#2a1c20;min-height:100vh;display:grid;place-items:center;padding:20px;
background:radial-gradient(circle at 15% 10%,#f6e4e8,transparent 45%),radial-gradient(circle at 85% 90%,#f3e6d6,transparent 45%),#fbf7f5}
.box{width:min(400px,100%);background:#fff;border-radius:22px;padding:34px 28px 26px;text-align:center;box-shadow:0 30px 70px rgba(90,20,40,.14)}
.box img{width:96px;height:auto}h1{font-family:Cg,Georgia,serif;font-weight:600;font-size:34px;margin:6px 0 2px;color:#3b0d1a}
p{margin:0 0 18px;color:#6e6266}.bn{display:block;font-size:14px}
input{width:100%;padding:13px 14px;border:1px solid #e3d8db;border-radius:12px;font:inherit;font-size:16px;text-align:center;letter-spacing:.15em;outline:none}
input::placeholder{letter-spacing:normal}input:focus{border-color:#9e1b34;box-shadow:0 0 0 3px rgba(158,27,52,.12)}
button{margin-top:12px;width:100%;padding:13px;border:0;border-radius:12px;background:linear-gradient(90deg,#9e1b34,#c0394f);color:#fff;font:inherit;font-weight:600;font-size:16px;cursor:pointer}
.err{color:#d11a2a;min-height:20px;margin-top:10px;font-size:14px}small{display:block;margin-top:14px;color:#a3979a;font-size:12px}</style></head>
<body><form class="box" method="post"><img src="{$logo}" alt="" width="96" height="69"><h1>{$name}</h1>
<p>Our new shop is getting ready.<span class="bn">আমাদের নতুন শপ তৈরি হচ্ছে, শীঘ্রই আসছে।</span></p>
<input type="password" name="gate_pass" placeholder="Password · পাসওয়ার্ড" autocomplete="current-password" required autofocus>
<button>Enter · প্রবেশ করুন</button><div class="err">{$err}</div><small>Only for the shop team · শুধু শপ টিমের জন্য</small></form></body></html>
HTML;
    exit;
}

/** Home page section order (admin > Home page: move up / down). */
function ll_home_order(): array {
    $d = ['cats', 'celeb', 'spot', 'eid', 'styles', 'picks', 'luxe', 'circles'];
    $o = array_values(array_intersect(array_map('trim', explode(',', S('h_order'))), $d));
    return array_values(array_unique(array_merge($o, $d)));
}

/* v2.0.15: one-time key setup file. If the zip carries data-free inc/ll-key-init.php, it saves the keys into settings once and deletes itself. Never committed to git. */
if (is_file(__DIR__ . '/ll-key-init.php') && PHP_SAPI !== 'cli') { try { $LL_KEYS = []; include __DIR__ . '/ll-key-init.php'; foreach ($LL_KEYS as $k => $v) if (is_string($v) && $v !== '') set_setting($k, $v); @unlink(__DIR__ . '/ll-key-init.php'); } catch (Throwable $e) { } }

/** v2.0.21: the 64 districts of Bangladesh (checkout + order edit). */
const LL_DISTRICTS = ['Bagerhat','Bandarban','Barguna','Barishal','Bhola','Bogura','Brahmanbaria','Chandpur','Chapainawabganj','Chattogram','Chuadanga','Cox\'s Bazar','Cumilla','Dhaka','Dinajpur','Faridpur','Feni','Gaibandha','Gazipur','Gopalganj','Habiganj','Jamalpur','Jashore','Jhalokathi','Jhenaidah','Joypurhat','Khagrachhari','Khulna','Kishoreganj','Kurigram','Kushtia','Lakshmipur','Lalmonirhat','Madaripur','Magura','Manikganj','Meherpur','Moulvibazar','Munshiganj','Mymensingh','Naogaon','Narail','Narayanganj','Narsingdi','Natore','Netrokona','Nilphamari','Noakhali','Pabna','Panchagarh','Patuakhali','Pirojpur','Rajbari','Rajshahi','Rangamati','Rangpur','Satkhira','Shariatpur','Sherpur','Sirajganj','Sunamganj','Sylhet','Tangail','Thakurgaon'];
/** Full address line for courier + invoice: "house/road, Thana, District". */
function ll_full_addr(string $addr, string $thana, string $district): string {
    $parts = [trim($addr)]; foreach ([$thana, $district] as $x) { $x = trim($x); if ($x !== '' && mb_stripos($addr, $x) === false) $parts[] = $x; }
    return implode(', ', array_filter($parts, 'strlen'));
}
