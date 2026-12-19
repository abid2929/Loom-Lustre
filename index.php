<?php
// Loom & Lustre storefront: one front controller for every page.
require __DIR__ . '/inc/core.php';
require __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/nk.php';

$route = trim((string)($_GET['route'] ?? ''), '/');
if ($route === '' && isset($_SERVER['PATH_INFO'])) $route = trim($_SERVER['PATH_INFO'], '/');
$parts = $route === '' ? [] : explode('/', $route);
$page = $parts[0] ?? '';
if ($page === 'pay') { require_once __DIR__ . '/inc/pay.php'; ll_pay_route($parts); }   // SSLCommerz returns here (no site lock)
ll_gate();   // site lock (admin > Site lock)

const P_SQL = 'SELECT p.*, c.name AS cat_name, c.slug AS cat_slug FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.active=1';

function q(string $where = '', array $args = [], string $order = 'p.sort, p.id DESC', int $limit = 0): array {
    $sql = P_SQL . " AND COALESCE(c.slug,'') " . (ll_lux() ? '' : 'NOT ') . "LIKE 'lx-%'" . ($where ? " AND ($where)" : '') . " ORDER BY $order" . ($limit ? " LIMIT $limit" : '');
    $st = db()->prepare($sql); $st->execute($args); return $st->fetchAll();
}

/* ---------- JSON API ---------- */
if ($page === 'api') {
    $a = $parts[1] ?? '';
    if ($a === 'products') {
        $ids = array_slice(array_filter(array_map('intval', explode(',', (string)($_GET['ids'] ?? '')))), 0, 60);
        if (!$ids) json_out([]);
        $in = implode(',', $ids);
        $rows = db()->query("SELECT id,name,slug,price,old_price,images,shades,size,stock FROM products WHERE active=1 AND id IN ($in)")->fetchAll();
        $out = [];
        foreach ($rows as $r) $out[] = ['id' => (int)$r['id'], 'name' => $r['name'], 'url' => url('p/' . $r['slug']), 'img' => img_small(p_image($r)), 'price' => (int)$r['price'], 'old' => (int)$r['old_price'], 'size' => $r['size'], 'stock' => (int)$r['stock'], 'shades' => list_csv((string)$r['shades'])];
        json_out($out);
    }
    if (in_array($a, ['me', 'otp_send', 'otp_verify', 'me_logout', 'me_save', 'me_addr'], true)) { require_once __DIR__ . '/inc/account.php'; ll_account_api($a); }
    if ($a === 'suggest') {   // search box suggestions: products, brands, categories
        $s = trim(mb_strtolower((string)($_GET['q'] ?? ''))); if (mb_strlen($s) < 2) json_out(['p' => [], 'b' => [], 'c' => []]);
        $lk = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $s) . '%';
        $st = db()->prepare("SELECT p.name,p.slug,p.price,p.old_price,p.images,p.brand FROM products p WHERE p.active=1 AND (LOWER(p.name) LIKE ? ESCAPE '\\' OR LOWER(p.brand) LIKE ? ESCAPE '\\' OR LOWER(p.tags) LIKE ? ESCAPE '\\') ORDER BY (LOWER(p.name) LIKE ? ESCAPE '\\') DESC, p.sold DESC LIMIT 6");
        $st->execute([$lk, $lk, $lk, $s . '%']);
        $P = []; foreach ($st->fetchAll() as $r) $P[] = ['n' => $r['name'], 'u' => url('p/' . $r['slug']), 'i' => img_small(p_image($r)), 'pr' => money($r['price']), 'b' => $r['brand']];
        $B = []; foreach (ll_brands() as $k => $b) if (mb_strpos(mb_strtolower($b['name']), $s) !== false) { $B[] = ['n' => $b['name'], 'u' => url('brand/' . $k)]; if (count($B) >= 4) break; }
        $C = []; foreach (categories() as $c) if (mb_strpos(mb_strtolower($c['name']), $s) !== false) { $C[] = ['n' => $c['name'], 'u' => url('c/' . $c['slug'])]; if (count($C) >= 4) break; }
        json_out(['p' => $P, 'b' => $B, 'c' => $C]);
    }
    if ($a === 'partner' && $_SERVER['REQUEST_METHOD'] === 'POST') {   // "Sell on Loom & Lustre" applications
        require_once LL_ROOT . '/inc/admin_data.php';   // ll_clean()
        if (!rate_ok('partner', 5, 3600)) json_out(['ok' => false, 'error' => 'Too many tries. Please try again later.'], 429);
        $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
        if (($in['web'] ?? '') !== '') json_out(['ok' => true]);   // bot trap
        $f = []; foreach (['brand' => 80, 'name' => 80, 'phone' => 20, 'email' => 120, 'city' => 60, 'cats' => 200, 'link' => 300, 'items' => 20, 'msg' => 1000] as $k => $n) $f[$k] = ll_clean((string)($in[$k] ?? ''), $n);
        if ($f['brand'] === '' || $f['name'] === '' || !preg_match('/^\+?[0-9 -]{8,20}$/', $f['phone'])) json_out(['ok' => false, 'error' => 'Please write your brand name, your name and a phone number.'], 422);
        if ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'error' => 'Please check the email address.'], 422);
        ll_partners_table();
        db()->prepare('INSERT INTO partners (brand,name,phone,email,city,cats,link,items,msg,status,created) VALUES (?,?,?,?,?,?,?,?,?,?,?)')->execute([$f['brand'], $f['name'], $f['phone'], $f['email'], $f['city'], $f['cats'], $f['link'], $f['items'], $f['msg'], 'new', date('Y-m-d H:i:s')]);
        $to = S('notify_email') ?: S('email');
        if ($to !== '') @mail($to, 'New seller application: ' . $f['brand'] . ' - ' . S('shop_name'), "Brand: {$f['brand']}\nName: {$f['name']}\nPhone: {$f['phone']}\nEmail: {$f['email']}\nCity: {$f['city']}\nCategories: {$f['cats']}\nProducts: {$f['items']}\nLink: {$f['link']}\n\n{$f['msg']}", 'Content-Type: text/plain; charset=UTF-8');
        json_out(['ok' => true]);
    }
    if ($a === 'coupon') {
        if (!rate_ok('coupon', 30, 600)) json_out(['ok' => false, 'error' => 'Too many tries. Please wait a little.'], 429);
        $c = ll_coupon_find((string)($_GET['code'] ?? '')); $sub = max(0, (int)($_GET['sub'] ?? 0));
        if (!$c) json_out(['ok' => false, 'error' => 'This coupon code is not valid.']);
        $off = ll_coupon_off($c, $sub);
        if ($off <= 0) json_out(['ok' => false, 'error' => 'Add items worth ' . money((int)$c['min']) . ' or more to use this code.']);
        json_out(['ok' => true, 'code' => strtoupper($c['code']), 'off' => $off, 'text' => ll_coupon_text($c)]);
    }
    if ($a === 'draft' && $_SERVER['REQUEST_METHOD'] === 'POST') {   // v2.0.23: unfinished checkout, so the shop can call
        $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
        $phone = norm_phone((string)($in['phone'] ?? ''));
        if (!empty($in['website']) || !preg_match('/^01[3-9]\d{8}$/', $phone) || !rate_ok('draft', 40, 3600)) json_out(['ok' => false]);
        $items = []; $val = 0; $st = db()->prepare('SELECT id, name, price FROM products WHERE id=? AND active=1');
        foreach (array_slice((array)($in['items'] ?? []), 0, 40) as $it) {
            $st->execute([(int)($it['id'] ?? 0)]); $p = $st->fetch(); if (!$p) continue;
            $q = max(1, min(20, (int)($it['qty'] ?? 1))); $val += $q * (int)$p['price'];
            $items[] = ['id' => (int)$p['id'], 'name' => $p['name'], 'qty' => $q, 'price' => (int)$p['price'], 'shade' => trim(mb_substr((string)($it['shade'] ?? ''), 0, 40))];
        }
        if (!$items) json_out(['ok' => false]);
        ll_drafts_table(); $now = date('Y-m-d H:i:s'); $c = fn($k, $n) => trim(mb_substr((string)($in[$k] ?? ''), 0, $n));
        db()->prepare("INSERT INTO drafts(phone,name,district,thana,address,items,value,status,ip,created,updated) VALUES(?,?,?,?,?,?,?,'new',?,?,?)
            ON CONFLICT(phone) DO UPDATE SET name=excluded.name, district=excluded.district, thana=excluded.thana, address=excluded.address, items=excluded.items, value=excluded.value, ip=excluded.ip, updated=excluded.updated,
            status=CASE WHEN drafts.status='done' THEN 'new' ELSE drafts.status END")
            ->execute([$phone, $c('name', 80), $c('district', 40), $c('thana', 60), $c('address', 300), json_encode($items, JSON_UNESCAPED_UNICODE), $val, client_ip(), $now, $now]);
        json_out(['ok' => true]);
    }
    if ($a === 'order' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
        if (!empty($in['website'])) json_out(['ok' => false, 'error' => 'Spam'], 400); // honeypot
        if (!rate_ok('order', 6, 3600)) json_out(['ok' => false, 'error' => 'Too many orders from this connection. Please call us.'], 429);
        $name = trim(mb_substr((string)($in['name'] ?? ''), 0, 80));
        $phone = norm_phone((string)($in['phone'] ?? ''));
        $addrLine = trim(mb_substr((string)($in['address'] ?? ''), 0, 300));
        $district = trim(mb_substr((string)($in['district'] ?? ''), 0, 40)); $thana = trim(mb_substr((string)($in['thana'] ?? ''), 0, 60));
        foreach (LL_DISTRICTS as $dd) if (strcasecmp($dd, $district) === 0) $district = $dd;   // tidy spelling
        $addr = ll_full_addr($addrLine, $thana, $district);
        $area = ($in['area'] ?? '') === 'out' ? 'out' : 'in';
        $note = trim(mb_substr((string)($in['note'] ?? ''), 0, 400));
        $pay = (string)($in['payment'] ?? 'cod'); if (!isset(PAYMENTS[$pay]) || S($pay . '_on') !== '1') $pay = S('cod_on') === '1' ? 'cod' : $pay;
        if ($pay === 'online') { require_once __DIR__ . '/inc/pay.php'; if (!ll_ssl_ready()) $pay = S('cod_on') === '1' ? 'cod' : 'online'; }
        $trx = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', mb_substr((string)($in['trx'] ?? ''), 0, 30)));
        if (!in_array($pay, ['cod', 'online'], true) && strlen($trx) < 6) json_out(['ok' => false, 'error' => 'Please write the Transaction ID from your ' . PAYMENTS[$pay] . ' message.'], 422);
        if ($name === '' || $addrLine === '') json_out(['ok' => false, 'error' => 'Please write your name and full address.'], 422);
        if (array_key_exists('district', $in) && ($district === '' || $thana === '')) json_out(['ok' => false, 'error' => 'Please write your district and thana.'], 422);
        if (!preg_match('/^01[3-9]\d{8}$/', $phone)) json_out(['ok' => false, 'error' => 'Please give a valid 11 digit mobile number (01XXXXXXXXX).'], 422);
        $items = []; $sub = 0;
        $st = db()->prepare('SELECT * FROM products WHERE id=? AND active=1');
        foreach (array_slice((array)($in['items'] ?? []), 0, 40) as $it) {
            $id = (int)($it['id'] ?? 0); $qty = max(1, min(20, (int)($it['qty'] ?? 1)));
            $st->execute([$id]); $p = $st->fetch();
            if (!$p || (int)$p['stock'] <= 0) continue;
            $qty = min($qty, (int)$p['stock']);
            $shade = trim(mb_substr((string)($it['shade'] ?? ''), 0, 40));
            $okv = array_merge(list_csv((string)$p['shades']), list_csv((string)($p['sizes'] ?? '')));
            if ($shade !== '' && array_diff(explode(' · ', $shade), $okv)) $shade = '';
            $items[] = ['id' => (int)$p['id'], 'name' => $p['name'], 'shade' => $shade, 'qty' => $qty, 'price' => (int)$p['price'], 'img' => p_image($p)];
            $sub += $qty * (int)$p['price'];
        }
        if (!$items) json_out(['ok' => false, 'error' => 'Your bag is empty or the items are sold out.'], 422);
        $free = (int)S('free_over');
        $del = ($free > 0 && $sub >= $free) ? 0 : (int)S($area === 'out' ? 'delivery_out' : 'delivery_in');
        $disc = 0; $cpc = '';
        if (($in['coupon'] ?? '') !== '' && ($cp = ll_coupon_find((string)$in['coupon']))) { $disc = ll_coupon_off($cp, $sub); if ($disc > 0) { $cpc = strtoupper($cp['code']); $note = trim('Coupon ' . $cpc . ' -' . $disc . ($note !== '' ? ' | ' . $note : '')); } }
        $code = 'LL' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
        $now = date('Y-m-d H:i:s');
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO orders(code,name,phone,address,area,note,items,subtotal,delivery,total,ip,created,updated,payment,trx_id,district,thana,addr) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$code, $name, $phone, $addr, $area, $note, json_encode($items, JSON_UNESCAPED_UNICODE), $sub - $disc, $del, $sub - $disc + $del, client_ip(), $now, $now, $pay, in_array($pay, ['cod', 'online'], true) ? '' : $trx, $district, $thana, $addrLine]);
        $dec = $pdo->prepare('UPDATE products SET stock=MAX(0,stock-?), sold=sold+? WHERE id=?');
        foreach ($items as $it) $dec->execute([$it['qty'], $it['qty'], $it['id']]);
        $pdo->commit();
        if (S('notify_email') !== '' && function_exists('mail')) {
            $lines = array_map(fn($i) => "- {$i['name']}" . ($i['shade'] ? " ({$i['shade']})" : '') . " x{$i['qty']} = " . $i['qty'] * $i['price'], $items);
            @mail(S('notify_email'), "New order $code - " . S('shop_name'), "Name: $name\nPhone: $phone\nAddress: $addr\n\n" . implode("\n", $lines) . "\n\n" . ($disc ? "Coupon: -$disc\n" : '') . "Total: " . ($sub - $disc + $del), 'Content-Type: text/plain; charset=UTF-8');
        }
        $o = ['name' => $name, 'code' => $code, 'total' => $sub - $disc + $del];
        send_sms($phone, fill_tpl(S('sms_order'), $o));
        require_once __DIR__ . '/inc/account.php'; ll_cust_after_order($phone, $name, $addr, $area);
        ll_acc_tables(); $em = db()->prepare('SELECT email FROM cust_prof WHERE phone=?'); $em->execute([$phone]); $em = (string)($em->fetchColumn() ?: '');
        if ($em !== '' && filter_var($em, FILTER_VALIDATE_EMAIL) && function_exists('mail')) {   // order confirmation to the customer (email saved in their account)
            $lines = array_map(fn($i) => "- {$i['name']}" . ($i['shade'] ? " ({$i['shade']})" : '') . " x{$i['qty']}  Tk " . number_format($i['qty'] * $i['price']), $items);
            $body = "Hi $name,\n\nThank you for your order at " . S('shop_name') . ". We will call you on $phone to confirm it soon.\n\nOrder: $code\n" . implode("\n", $lines) . "\n" . ($disc ? "Coupon: -Tk $disc\n" : '') . "Delivery: Tk $del\nTotal: Tk " . number_format($sub - $disc + $del) . ($pay === 'cod' ? ' (cash on delivery)' : '') . "\n\nDelivery address: $addr\n\nSee your order: " . site_origin() . url('order/' . $code) . '?ph=' . substr($phone, -4) . "\n\n" . S('shop_name');
            @mail($em, 'Your order ' . $code . ' - ' . S('shop_name'), $body, 'Content-Type: text/plain; charset=UTF-8' . (S('notify_email') !== '' ? "\r\nReply-To: " . S('notify_email') : ''));
        }
        $eid = preg_replace('/[^A-Za-z0-9_-]/', '', (string)($in['event_id'] ?? '')) ?: 'order-' . $code;
        // v2.0.23: tell Meta AFTER the customer already has the answer (no waiting on the order button)
        register_shutdown_function(function () use ($eid, $sub, $disc, $del, $items, $phone, $name, $district) {
            if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request(); elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
            capi_event('Purchase', $eid, ['currency' => 'BDT', 'value' => $sub - $disc + $del, 'content_ids' => array_map(fn($i) => (string)$i['id'], $items), 'content_type' => 'product', 'num_items' => array_sum(array_column($items, 'qty'))], ['phone' => $phone, 'name' => $name, 'city' => $district]);
        });
        try { ll_drafts_table(); db()->prepare('DELETE FROM drafts WHERE phone=?')->execute([$phone]); } catch (Throwable $e) {}
        $ourl = url('order/' . $code) . '?ph=' . substr($phone, -4);
        if ($pay === 'online') { $os = db()->prepare('SELECT * FROM orders WHERE code=?'); $os->execute([$code]); $gw = ll_ssl_start($os->fetch()); json_out(['ok' => true, 'value' => $sub - $disc + $del, 'code' => $code, 'url' => $gw ?: $ourl . '&pay=fail', 'gateway' => $gw !== '']); }
        json_out(['ok' => true, 'value' => $sub - $disc + $del, 'code' => $code, 'url' => $ourl]);
    }
    if ($a === 'review' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
        if (!empty($in['website'])) json_out(['ok' => false, 'error' => 'Spam'], 400);
        if (!rate_ok('review', 4, 3600)) json_out(['ok' => false, 'error' => 'Too many reviews from this connection. Please try later.'], 429);
        $pid = (int)($in['product'] ?? 0); $name = trim(mb_substr((string)($in['name'] ?? ''), 0, 60)); $body = trim(mb_substr((string)($in['body'] ?? ''), 0, 1000));
        $rating = max(1, min(5, (int)($in['rating'] ?? 5))); $phone = norm_phone((string)($in['phone'] ?? ''));
        $ok = db()->prepare('SELECT id FROM products WHERE id=? AND active=1'); $ok->execute([$pid]);
        if (!$ok->fetch() || $name === '' || mb_strlen($body) < 5) json_out(['ok' => false, 'error' => 'Please write your name and a few words.'], 422);
        // v2.0.23: up to 3 customer photos (the browser already shrank them to JPEG <= 1200px)
        $ph = []; $rd = LL_ROOT . '/uploads/rv'; $tag = date('ymdHis') . '-' . bin2hex(random_bytes(3));
        foreach (array_slice((array)($in['photos'] ?? []), 0, 3) as $n => $d) {
            if (!is_string($d) || strlen($d) > 3000000 || !preg_match('~^data:image/(jpeg|png|webp);base64,~', $d)) continue;
            $bin = base64_decode(substr($d, strpos($d, ',') + 1), true); $inf = $bin ? @getimagesizefromstring($bin) : false;
            if (!$inf || !in_array($inf[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $inf[0] < 80) continue;
            if (!is_dir($rd)) @mkdir($rd, 0755, true);
            $f = "uploads/rv/$tag-$n." . [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$inf[2]];
            if (@file_put_contents(LL_ROOT . "/$f", $bin)) $ph[] = ll_make_sizes($f);
        }
        db()->prepare('INSERT INTO reviews(product_id,name,phone,rating,body,approved,ip,created,photos) VALUES(?,?,?,?,?,0,?,?,?)')->execute([$pid, $name, $phone, $rating, $body, client_ip(), date('Y-m-d H:i:s'), json_encode($ph, JSON_UNESCAPED_SLASHES)]);
        json_out(['ok' => true]);
    }
    json_out(['error' => 'Not found'], 404);
}

/* ---------- robots.txt + sitemap.xml ---------- */
if ($route === 'robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nAllow: /\nDisallow: " . url('admin/') . "\nDisallow: " . url('api/') . "\n\nSitemap: " . abs_url('sitemap.xml') . "\n";
    exit;
}
if ($route === 'sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    $u = function (string $path, string $mod = '', string $img = '', string $pri = '0.6') {
        $x = '<url><loc>' . e(abs_url($path)) . '</loc>' . ($mod ? '<lastmod>' . substr($mod, 0, 10) . '</lastmod>' : '') . '<priority>' . $pri . '</priority>';
        if ($img !== '') $x .= '<image:image><image:loc>' . e(preg_match('~^https?://~', $img) ? $img : site_origin() . $img) . '</image:loc></image:image>';
        return $x . "</url>\n";
    };
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
    echo $u('', '', '', '1.0');
    foreach (['shop' => '0.9', 'categories' => '0.8', 'luxe' => '0.8', 'new' => '0.7', 'sale' => '0.7', 'about' => '0.4', 'sell' => '0.4', 'contact' => '0.4', 'privacy' => '0.3'] as $r => $pr) echo $u($r, '', '', $pr);
    foreach (array_keys(nk_depts()) as $dk) echo $u('all/' . $dk, '', '', '0.9');
    foreach (db()->query('SELECT slug FROM categories WHERE active=1') as $c) echo $u('c/' . $c['slug'], '', '', '0.8');
    foreach (db()->query('SELECT slug FROM collections WHERE active=1') as $c) echo $u('collection/' . $c['slug'], '', '', '0.7');
    foreach (db()->query('SELECT * FROM products WHERE active=1') as $pr) echo $u('p/' . $pr['slug'], (string)($pr['updated'] ?? $pr['created'] ?? ''), img_url(p_image($pr)), '0.8');
    echo '</urlset>';
    exit;
}

/* ---------- v2.0.23: product feed for Facebook / Instagram catalogue (and Google Merchant) ---------- */
if ($route === 'feed.xml') {
    header('Content-Type: application/xml; charset=utf-8'); header('Cache-Control: max-age=3600');
    $cn = []; foreach (db()->query('SELECT id, name FROM categories') as $c) $cn[(int)$c['id']] = $c['name'];
    $abs = fn(string $u) => preg_match('~^https?://~', $u) ? $u : site_origin() . $u;
    $tx = fn(string $t, int $n) => e(mb_substr(trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags($t)))), 0, $n));
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"><channel>' . "\n";
    echo '<title>' . e(S('shop_name')) . '</title><link>' . e(abs_url('')) . '</link><description>' . e(S('shop_name')) . " products</description>\n";
    foreach (db()->query('SELECT * FROM products WHERE active=1 AND price>0 ORDER BY id') as $p) {
        $imgs = p_images($p); if (!$imgs) continue;
        $reg = $p['old_price'] > $p['price'] ? (int)$p['old_price'] : (int)$p['price'];
        $desc = $p['short'] ?: $p['description'] ?: $p['name'];
        echo '<item><g:id>' . (int)$p['id'] . '</g:id><g:title>' . $tx($p['name'], 150) . '</g:title><g:description>' . $tx($desc, 4900) . '</g:description>'
            . '<g:link>' . e(abs_url('p/' . $p['slug'])) . '</g:link><g:image_link>' . e($abs(img_url($imgs[0]))) . '</g:image_link>';
        foreach (array_slice($imgs, 1, 9) as $im) echo '<g:additional_image_link>' . e($abs(img_url($im))) . '</g:additional_image_link>';
        echo '<g:availability>' . ((int)$p['stock'] > 0 ? 'in stock' : 'out of stock') . '</g:availability><g:condition>new</g:condition>'
            . '<g:price>' . $reg . '.00 BDT</g:price>' . ($reg > (int)$p['price'] ? '<g:sale_price>' . (int)$p['price'] . '.00 BDT</g:sale_price>' : '')
            . '<g:brand>' . $tx($p['brand'] ?: S('shop_name'), 100) . '</g:brand>'
            . (isset($cn[(int)$p['category_id']]) ? '<g:product_type>' . $tx($cn[(int)$p['category_id']], 200) . '</g:product_type>' : '')
            . "</item>\n";
    }
    echo '</channel></rss>';
    exit;
}

/* ---------- pages ---------- */
switch ($page) {
case '':
    require_once LL_ROOT . '/inc/admin_data.php';
    $slides = array_values(array_filter(ll_banners(), fn($b) => !empty($b['on']) && ($b['img'] ?? '') !== '' && in_array($b['page'] ?? '', ['', 'home'], true)));
    if ($slides) $GLOBALS['ll_preload'] = [img_small($slides[0]['img']), img_url($slides[0]['img'])];
    page_head('', '', '', 'home');
    $cats = categories();
    ?>
<h1 class="sr"><?= e(S('meta_title') !== '' ? S('meta_title') : S('shop_name') . ': fashion and beauty shop in Bangladesh') ?></h1>
<?php
    // biggest real discount behind each banner link (c/<slug>, sale, shop) for the offer pill
    $offFor = function (string $lk): int {
        $w = 'p.active=1 AND p.old_price > p.price'; $a = [];
        if (preg_match('~^c/([a-z0-9-]+)~', ltrim($lk, '#/'), $m)) { $w .= ' AND p.category_id=(SELECT id FROM categories WHERE slug=?)'; $a[] = $m[1]; }
        elseif (preg_match('~^d/([a-z]+)~', ltrim($lk, '#/'), $m) && isset(LL_DEPTS[$m[1]])) { return nk_dept_off($m[1]); }
        elseif (!preg_match('~^(sale|shop)~', ltrim($lk, '#/'))) return 0;
        $st = db()->prepare("SELECT MAX((p.old_price - p.price) * 100 / p.old_price) FROM products p WHERE $w"); $st->execute($a);
        return (int)$st->fetchColumn();
    };
?>
<section class="hero" aria-label="Offers">
  <div class="slides" data-slider>
    <?php foreach ($slides as $n => $sl): $lk = (string)$sl['link']; $off = $offFor($lk); ?>
    <a class="slide g<?= $n % 4 ?><?= $n === 0 ? ' on' : '' ?>" href="<?= e(preg_match('~^https?://~', $lk) ? $lk : url(ltrim($lk, '#/'))) ?>">
      <?php $hi = $sl['img']; $hs = img_small($hi); ?><span class="slide-p"><img src="<?= e($hs) ?>"<?php if ($hs !== img_url($hi)): ?> srcset="<?= e($hs) ?> 900w, <?= e(img_url($hi)) ?> 2000w" sizes="(max-width:860px) 60vw, 60vw"<?php endif; ?> alt="<?= e($sl['title'] ?: S('shop_name')) ?>" width="1600" height="900" <?= $n === 0 ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"' ?>></span>
      <span class="slide-t">
        <?php if (($sl['kicker'] ?? '') !== ''): ?><small><?= e($sl['kicker']) ?></small><?php endif; ?>
        <?php if ($sl['title'] !== ''): ?><b><?= e($sl['title']) ?></b><?php endif; ?>
        <?php if ($off >= 5): ?><em class="pill">Up to <?= $off ?>% off</em><?php endif; ?>
        <?php if (($sl['text'] ?? '') !== ''): ?><span><?= e($sl['text']) ?></span><?php endif; ?>
        <i class="go"><?= e(($sl['btn'] ?? '') !== '' ? $sl['btn'] : 'Shop now') ?> <?= icon('chev', 16) ?></i>
      </span>
    </a>
    <?php endforeach; ?>
  </div>
  <?php if (count($slides) > 1): ?>
  <button class="sl-btn prev" aria-label="Previous slide"><?= icon('left') ?></button>
  <button class="sl-btn next" aria-label="Next slide"><?= icon('chev') ?></button>
  <div class="dots"><?php foreach ($slides as $n => $i): ?><button aria-label="Slide <?= $n + 1 ?>" class="<?= $n === 0 ? 'on' : '' ?>"></button><?php endforeach; ?></div>
  <?php endif; ?>
</section>

<?php $on = fn(string $k) => S("h_{$k}_on") === '1'; $T = fn(string $k) => S("h_{$k}_t"); $Sb = fn(string $k) => S("h_{$k}_s"); $offs = nk_offs(); ?>
<?php $HB = []; if ($on('picks') && ($pk0 = nk_coll('stylists-picks'))) foreach (nk_coll_products((int)$pk0['id'], 8) as $p0) if (count(p_images($p0)) === 1) nk_used(p_image($p0));   // single-photo picks keep their photo; nothing else may use it
ob_start(); ?>
<?php if ($on('cats')): ?>
<section class="wrap nk-strip" aria-label="Categories">
  <div class="nk-strip-in">
    <?php $sw = nk_cat_imgs('westernwear', 3)[2] ?? ''; if ($sw !== ''): ?><a href="<?= url('sale') ?>" class="nk-sale only-m"><span><?= nk_img($sw, '', 300, 360) ?><i>SALE</i></span><b>Sale</b></a><?php endif; ?>
    <?php $cby = []; foreach ($cats as $c) $cby[$c['slug']] = $c;
    // Same order and names as the Nykaa Fashion row (lingerie skipped).
    foreach (['westernwear' => ['Westernwear', ''], 'ethnic' => ['Indianwear', ''], 'men' => ['Men', ''], 'footwear' => ['Footwear', 'assets/img/p/fw-pink-stilettos.webp'], 'bags' => ['Bags', 'assets/img/p/bag-woven-tote.webp'], 'kids' => ['Kids', ''], 'activewear' => ['Activewear', ''], 'jewellery' => ['Jewellery', ''], 'sneakers' => ['Sneakers', ''], 'watches' => ['Watches', ''], 'eyewear' => ['Sunglasses', ''], 'home' => ['Home', '']] as $sl => [$nm, $im]):
        if (!isset($cby[$sl]) || ($offs[$sl]['n'] ?? 0) === 0) continue;
        $cut = 'assets/img/cut/' . $sl . '.webp';
        if (false && is_file(LL_ROOT . '/' . $cut)): $hue = ['westernwear' => '#f6c9d8', 'ethnic' => '#f7d3b8', 'men' => '#cfdcef', 'footwear' => '#efd9cf', 'bags' => '#f3cfc9', 'kids' => '#d6e8f7', 'activewear' => '#d4ecdc', 'jewellery' => '#f4e3b8', 'sneakers' => '#e1dcf3', 'watches' => '#e6e1da', 'eyewear' => '#f3e0c8', 'home' => '#e4ebd5'][$sl] ?? '#f1dde3'; ?>
    <a href="<?= url('c/' . $sl) ?>" class="ct" style="--c:<?= $hue ?>"><span class="ct-c"><img src="<?= e(url($cut)) ?>" alt="" width="360" height="520" loading="eager" decoding="async"></span><b><?= e($nm) ?></b></a>
    <?php else: $im = nk_tile_img($sl, ($im !== '' && is_file(LL_ROOT . '/' . $im)) ? $im : $cby[$sl]['image']); ?>
    <a href="<?= url('c/' . $sl) ?>"><span><?= nk_img($im, '', 300, 360, false, ' sizes="(max-width:860px) 80px, 125px"') ?></span><b><?= e($nm) ?></b></a>
    <?php endif; endforeach; ?>
  </div>
</section>
<?php endif; ?>
<?php $HB['cats'] = ($HB['cats'] ?? '') . ob_get_clean(); ?><?php ob_start(); ?>

<?php $bst = array_filter(ll_brand_stats(), fn($b) => $b['origin'] !== 'house' && $b['n'] > 0); uasort($bst, fn($a, $b) => ($b['off'] <=> $a['off']) ?: ($b['n'] <=> $a['n'])); $bsp = array_slice($bst, 0, 10, true); if (count($bsp) >= 5): ?>
<section class="wrap nk-sec">
  <h2 class="nk-h">In the Spotlight</h2>
  <div class="nk-spot nk-brs">
    <?php foreach ($bsp as $bs => $b): ?>
    <a href="<?= url('brand/' . $bs) ?>"><span class="nk-spot-p"><?= nk_img(nk_pick(array_merge([$b['img']], $b['imgs'])), $b['name'] . ' at ' . S('shop_name')) ?><?= brand_mark_txt($b['name'], 'on-img') ?></span><b><?= e(nk_off_text($b['off'], 'New styles inside')) ?></b><small><?= e($b['line']) ?></small></a>
    <?php endforeach; ?>
  </div>
</section>
<section class="wrap nk-sec nk-bstrip" aria-label="Shop by brand">
  <h2 class="nk-h">Shop by Brand</h2>
  <div class="nk-bw"><?php foreach (array_slice($bst, 0, 23, true) as $bs => $b): ?><a href="<?= url('brand/' . $bs) ?>"><?= brand_mark_txt($b['name']) ?><small><?= $b['n'] ?> item<?= $b['n'] === 1 ? '' : 's' ?></small></a><?php endforeach; ?><a href="<?= url('brands') ?>" class="all"><b>All brands</b><small><?= count($bst) ?> brands <?= icon('chev', 12) ?></small></a></div>
</section>
<?php endif; ?>
<?php $HB['cats'] = ($HB['cats'] ?? '') . ob_get_clean(); ?><?php ob_start(); ?>

<?php if ($on('celeb')): $tl = nk_tiles(LL_CELEB); if ($tl): ?>
<section class="wrap nk-sec">
  <h2 class="nk-h"><?= e($T('celeb') ?: 'Celebration-ready Categories') ?></h2>
  <div class="nk-spot nk-tiles">
    <?php foreach ($tl as [$lb, $lk, $im, $of]): ?>
    <a href="<?= url($lk) ?>"><span class="nk-spot-p"><?= nk_img($im, $lb) ?><i><?= e($lb) ?></i></span><b><?= e(nk_off_text($of, 'New styles inside')) ?></b><small>Shop now</small></a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; endif; ?>
<?php $HB['celeb'] = ($HB['celeb'] ?? '') . ob_get_clean(); ?><?php ob_start(); ?>

<?php if ($on('spot')): $sp = array_filter($cats, fn($c) => ($offs[$c['slug']]['n'] ?? 0) > 0); usort($sp, fn($a, $b) => ($offs[$b['slug']]['off'] <=> $offs[$a['slug']]['off']) ?: ($a['sort'] <=> $b['sort'])); $sp = array_slice($sp, 0, 10); if ($sp): ?>
<section class="wrap nk-sec">
  <h2 class="nk-h"><?= e($T('spot') ?: 'Iconic Styles, Unreal Savings') ?></h2>
  <div class="nk-spot">
    <?php foreach ($sp as $c): $im = nk_cat_imgs($c['slug'], 1)[0] ?? $c['image']; ?>
    <a href="<?= url('c/' . $c['slug']) ?>"><span class="nk-spot-p"><?= nk_img($im, $c['name']) ?><i><?= e($c['name']) ?></i></span><b><?= e(nk_off_text($offs[$c['slug']]['off'])) ?></b><small><?= e($c['tagline']) ?></small></a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; endif; ?>
<?php $HB['spot'] = ($HB['spot'] ?? '') . ob_get_clean(); ?><?php ob_start(); ?>

<?php if ($on('eid')): $tl = nk_tiles(LL_EID); if ($tl): ?>
<section class="wrap nk-sec">
  <h2 class="nk-h"><?= e($T('eid') ?: 'Build Your Eid Wardrobe') ?></h2>
  <div class="nk-spot nk-tiles">
    <?php foreach ($tl as [$lb, $lk, $im, $of]): ?>
    <a href="<?= url($lk) ?>"><span class="nk-spot-p"><?= nk_img($im, $lb) ?><i><?= e($lb) ?></i></span><b><?= e(nk_off_text($of, 'New styles inside')) ?></b><small>Shop now</small></a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; endif; ?>
<?php $HB['eid'] = ($HB['eid'] ?? '') . ob_get_clean(); ?><?php ob_start(); ?>

<?php if ($on('styles')): $st = array_values(array_filter($cats, fn($c) => count(nk_cat_imgs($c['slug'], 2)) >= 2)); if ($st): ?>
<section class="wrap nk-sec">
  <h2 class="nk-h"><?= e($T('styles') ?: 'Styles To Celebrate In') ?></h2>
  <div class="nk-row nk-styles">
    <?php foreach ($st as $c): $ims = nk_cat_imgs($c['slug'], 2); ?>
    <a href="<?= url('c/' . $c['slug']) ?>"><span class="nk-sty"><span class="nk-sty-in"><?= nk_img($ims[1], '', 160, 200, false, ' sizes="(max-width:860px) 60px, 80px"') ?></span><b><?= e($c['name']) ?></b><span class="nk-sty-p"><?= nk_img($ims[0], $c['name']) ?></span></span><em><?= e(nk_off_text($offs[$c['slug']]['off'] ?? 0)) ?></em></a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; endif; ?>
<?php $HB['styles'] = ($HB['styles'] ?? '') . ob_get_clean(); ?><?php ob_start(); ?>

<?php $pk = $on('picks') ? nk_coll('stylists-picks') : null; $pkp = $pk ? nk_coll_products((int)$pk['id'], 8) : []; if ($pkp): ?>
<section class="wrap nk-sec">
  <h2 class="nk-h"><?= e($T('picks') ?: $pk['name']) ?></h2>
  <div class="nk-row nk-picks">
    <?php foreach ($pkp as $p): ?>
    <a href="<?= url('p/' . $p['slug']) ?>"><?= nk_img(nk_pick(p_images($p)), $p['name']) ?><span><b><?= e($p['name']) ?></b><small><?= e($p['short']) ?></small></span></a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<?php $HB['picks'] = ($HB['picks'] ?? '') . ob_get_clean(); ?><?php ob_start(); ?>

<?php $lx = $on('luxe') ? nk_coll('luxe-edit') : null; if ($lx): $tiles = array_values(array_filter(array_map('nk_coll', ['wedding-season', 'weekend-casual', 'party-night', 'office-ready', 'eid-edit', 'bridal-glow']))); $tiles = array_slice($tiles, 0, 4); ?>
<section class="wrap nk-sec">
  <div class="nk-luxe">
    <a class="nk-luxe-big" href="<?= url('luxe') ?>"><?= nk_img(nk_pick(array_merge([(string)$lx['image']], nk_coll_imgs((int)$lx['id']))), $lx['name'], 1200, 1500, true) ?><span><b>LUXE EDIT</b><small><?= e($Sb('luxe') ?: $lx['tagline']) ?></small><i>Shop Now <?= icon('arrow', 16) ?></i></span></a>
    <div class="nk-luxe-g">
      <?php foreach ($tiles as $t): ?>
      <a href="<?= url('collection/' . $t['slug']) ?>"><?= nk_img(nk_pick(array_merge([(string)$t['image']], nk_coll_imgs((int)$t['id']))), $t['name']) ?><b><?= e($t['name']) ?></b></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php $HB['luxe'] = ($HB['luxe'] ?? '') . ob_get_clean(); ?><?php ob_start(); ?>

<?php if ($on('circles')): ?>
<section class="wrap nk-sec">
  <small class="nk-k">Explore More</small>
  <h2 class="nk-h"><?= e($T('circles') ?: 'Find everything for your every need') ?></h2>
  <div class="nk-circ">
    <?php $used = []; foreach (nk_depts() as $k => $d): $used[] = $d[3]; ?><a href="<?= url('all/' . $k) ?>"><span><?= nk_img(!nk_used($d[3], false) ? nk_pick([$d[3]]) : (($dc = nk_dept_cats($k)) ? (nk_cat_imgs($dc[0]['slug'], 1)[0] ?? $d[3]) : $d[3]), '', 200, 200) ?></span><b><?= e($d[0]) ?></b></a><?php endforeach; ?>
    <?php if ($lx): ?><a href="<?= url('luxe') ?>"><span><?= nk_img(nk_pick(array_merge([(string)$lx['image']], nk_coll_imgs((int)$lx['id']))), '', 200, 200) ?></span><b>Luxe Store</b></a><?php endif; ?>
    <?php foreach (nk_discover() as [$dt, $dl, $di]): if ($dt !== 'Hidden Gems') continue; ?><a href="<?= url($dl) ?>"><span><?= nk_img(!nk_used($di, false) ? nk_pick([$di]) : (nk_cat_imgs('jewellery', 1)[0] ?? $di), '', 200, 200) ?></span><b><?= e($dt) ?></b></a><?php endforeach; ?>
    <?php foreach (collections() as $c): if (in_array($c['slug'], ['luxe-edit', 'stylists-picks'], true)) continue; $ci = nk_pick(array_merge([(string)$c['image']], nk_coll_imgs((int)$c['id']))); if (in_array($ci, $used, true)) { foreach (nk_coll_products((int)$c['id'], 12) as $cp) { if (!in_array(p_image($cp), $used, true)) { $ci = p_image($cp); break; } } } $used[] = $ci; ?><a href="<?= url('collection/' . $c['slug']) ?>"><span><?= nk_img($ci, '', 200, 200) ?></span><b><?= e($c['name']) ?></b></a><?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<?php $HB['circles'] = ($HB['circles'] ?? '') . ob_get_clean(); ?>
<?php foreach (ll_home_order() as $k) echo $HB[$k] ?? ''; ?>

<?= nk_seo_text() ?>
    <?php
    page_foot();
    break;

case 'categories':
    page_head('All Categories', 'Shop women, men, kids and beauty at ' . S('shop_name') . ': sarees, westernwear, shoes, bags, jewellery, lipstick and more.', '', 'categories');
    ?>
<div class="wrap nk-cats-pg">
  <h1>Categories</h1>
  <div class="nk-depts">
    <?php foreach (nk_depts() as $k => $d): ?>
    <a class="nk-dept" href="<?= url('all/' . $k) ?>" data-sub="<?= $k ?>" style="--bg:<?= e($d[4]) ?>"><span class="nk-dept-t"><b><?= e($d[0]) ?></b><small><?= e($d[1]) ?></small></span><?= nk_img($d[3], '', 300, 375) ?></a>
    <?php endforeach; ?>
  </div>
  <h2 class="nk-k2">Discover</h2>
  <div class="nk-disc">
    <?php
    $disc = nk_discover();
    foreach ($disc as [$t, $lk, $im]): ?><a href="<?= url($lk) ?>"><?= nk_img($im, $t, 300, 400) ?><b><?= e($t) ?></b></a><?php endforeach; ?>
  </div>
</div>
    <?php
    page_foot();
    break;

case 'luxe-categories':
    ll_lux(true);
    page_head('Luxe Categories', 'Designer bags, fine jewellery, luxury watches, bridal couture and evening gowns at ' . S('shop_name') . ' Luxe.', '', 'luxe-categories');
    $lxbg = ['#2a2224', '#26231f', '#1f2326', '#2b1c1f', '#231f29', '#2a2422', '#202524'];
    ?>
<div class="wrap nk-cats-pg lx-cats-pg">
  <h1>Luxe Categories</h1>
  <div class="nk-depts">
    <?php foreach (categories() as $i => $c): $lp = q('c.slug=?', [$c['slug']], 'p.featured DESC, p.sold DESC', 1); ?>
    <a class="nk-dept" href="<?= url('c/' . $c['slug']) ?>" style="--bg:<?= $lxbg[$i % 7] ?>"><span class="nk-dept-t"><b><?= e($c['name']) ?></b><small><?= e((string)$c['tagline']) ?></small></span><?= nk_img($lp ? p_image($lp[0]) : (string)$c['image'], '', 300, 375) ?></a>
    <?php endforeach; ?>
  </div>
  <h2 class="nk-k2">Discover</h2>
  <div class="nk-disc">
    <?php foreach ([['Luxe Edit', 'luxe-all', 'assets/img/p/lx-gw-lilac-ball.webp'], ['Bridal Couture', 'c/lx-bridal', 'assets/img/p/lx-br-zardozi-red.webp'], ['Evening Luxe', 'c/lx-gowns', 'assets/img/p/lx-gw-emerald-sequin.webp'], ['Signature Bags', 'c/lx-bags', 'assets/img/p/lx-bag-chestnut-doctor.webp'], ['Fine Jewellery', 'c/lx-jewellery', 'assets/img/p/lx-jw-cascade-drops.webp']] as [$t, $lk, $im]): ?><a href="<?= url($lk) ?>"><?= nk_img($im, $t, 300, 400) ?><b><?= e($t) ?></b></a><?php endforeach; ?>
  </div>
</div>
    <?php
    page_foot();
    break;

case 'd':
    $dk = $parts[1] ?? ''; $dp = nk_depts()[$dk] ?? null;
    if (!$dp) { not_found(); break; }
    header('Location: ' . url('all/' . $dk), true, 301); exit;   // departments open the filter listing (owner, Dec 3)
    $dc = nk_dept_cats($dk); $doff = nk_dept_off($dk); $offs = nk_offs();
    page_head($dp[0], $dp[1] . ' at ' . S('shop_name') . '. Cash on delivery all over Bangladesh.', img_url($dp[3]), 'd/' . $dk);
    ?>
<div class="wrap nk-dpg">
  <nav class="crumbs"><a href="<?= url() ?>">Home</a><?= icon('chev', 14) ?><span><?= e($dp[0]) ?></span></nav>
  <div class="nk-dhero" style="--bg:<?= e($dp[4]) ?>">
    <div class="nk-dhero-t"><small><?= e(S('shop_name')) ?></small><h1><?= e($dp[0]) ?></h1><p><?= e($dp[1]) ?></p><?php if ($doff >= 5): ?><em>UP TO <?= $doff ?>% OFF</em><?php endif; ?><a class="btn" href="#d-all">Shop now</a></div>
    <?php $few = count($dc) < 3; $dpr = $few ? q('c.slug IN (' . implode(',', array_fill(0, count($dc), '?')) . ')', array_column($dc, 'slug'), 'p.featured DESC, p.sold DESC', 10) : []; ?>
    <div class="nk-dhero-p"><?php if ($few): foreach (array_slice($dpr, 0, 3) as $i => $p): ?><span><?= nk_img(p_image($p), $p['name'], 600, 750, $i === 0) ?></span><?php endforeach; else: foreach (array_slice($dc, 0, 3) as $i => $c): $im = p_image(nk_dept_products($dk, $c['slug'], 1)[0] ?? []) ?: $c['image']; ?><span><?= nk_img($im, $c['name'], 600, 750, $i === 0) ?></span><?php endforeach; endif; ?></div>
  </div>
  <div class="nk-sub">
    <?php if ($few): foreach ($dpr as $p): $po = $p['old_price'] > $p['price'] ? (int)round(($p['old_price'] - $p['price']) * 100 / $p['old_price']) : 0; ?><a href="<?= url('p/' . $p['slug']) ?>"><b><?= e(preg_replace('~\s*\(.*\)$~', '', $p['name'])) ?></b><?= nk_img(p_image($p), '', 300, 375) ?><small><?= e(nk_off_text($po, 'Shop now')) ?></small></a><?php endforeach; endif; ?>
    <?php if (!$few): $ord = ['westernwear', 'ethnic', 'men', 'footwear', 'bags', 'kids', 'activewear', 'jewellery', 'sneakers', 'watches', 'eyewear', 'home']; $lbl = ['ethnic' => 'Indianwear', 'eyewear' => 'Sunglasses', 'men' => 'Clothing'];
      $dc2 = $dc; usort($dc2, fn($x, $y) => ((array_search($x['slug'], $ord) === false) ? 99 : array_search($x['slug'], $ord)) <=> ((array_search($y['slug'], $ord) === false) ? 99 : array_search($y['slug'], $ord)));
      foreach ($dc2 as $c): $fb = p_image(nk_dept_products($dk, $c['slug'], 1)[0] ?? []) ?: $c['image']; ?><a href="<?= url('c/' . $c['slug']) ?>"><?= nk_img($dk === 'men' ? $fb : nk_tile_img($c['slug'], $fb), '', 300, 375) ?><b><?= e($lbl[$c['slug']] ?? $c['name']) ?></b><small><?= e(nk_off_text($offs[$c['slug']]['off'] ?? 0, 'Shop now')) ?></small></a><?php endforeach;
      $nw = q('p.is_new=1', [], 'p.featured DESC, p.id DESC', 1); $sl = q('p.old_price > p.price', [], 'p.old_price - p.price DESC', 1); ?>
      <?php if ($nw): ?><a href="<?= url('new') ?>"><?= nk_img(p_image($nw[0]), '', 300, 375) ?><b>New In</b><small>Just landed</small></a><?php endif; ?>
      <?php if ($sl): ?><a href="<?= url('sale') ?>"><?= nk_img(p_image($sl[0]), '', 300, 375) ?><b>Sale</b><small><?= e(nk_off_text($doff, 'Shop now')) ?></small></a><?php endif; ?>
    <?php endif; ?>
  </div>
  <?php foreach ($dc as $i => $c): $pl = nk_dept_products($dk, $c['slug'], 8); if (!$pl) continue; ?>
  <section class="sec"<?= $i === 0 ? ' id="d-all"' : '' ?>>
    <?= section_head($c['name'], $c['tagline'], 'c/' . $c['slug']) ?>
    <?= product_grid($pl, 'grid rail') ?>
  </section>
  <?php endforeach; ?>
</div>
    <?php
    page_foot();
    break;

case 'luxe':
    ll_lux(true);
    page_head('Luxe Store', 'Designer bags, fine jewellery, luxury watches, bridal couture and evening gowns at ' . S('shop_name') . ' Luxe.', img_url('assets/img/b/lx-hero.webp'), 'luxe');
    $lc = categories(); $lby = []; foreach ($lc as $c) $lby[$c['slug']] = $c;
    $offs = nk_offs();
    $ban = function (string $img, string $title, string $sub, string $link, string $btn = 'Shop Now') { $img = nk_pick(array_merge([$img], str_starts_with($link, 'c/') ? nk_cat_pool(substr($link, 2)) : [])); ?>
  <a class="lx-ban" href="<?= url($link) ?>" style="--bgi:url('<?= e(img_small($img)) ?>')"><?= nk_img($img, $title, 1200, 1500, true) ?><span><b><?= e($title) ?></b><?php if ($sub !== ''): ?><small><?= e($sub) ?></small><?php endif; ?><i><?= e($btn) ?></i></span></a>
<?php };
    $row = function (string $title, string $slugs, string $cls = 'lx-jw', int $n = 8) {
        $ps = nk_fresh(q("c.slug IN ($slugs)", [], 'p.featured DESC, p.price DESC', $n + 16), $n); if (!$ps) return; ?>
  <section class="wrap lx-sec"><h2 class="lx-h"><?= e($title) ?></h2><div class="lx-row <?= $cls ?>">
    <?php foreach ($ps as $p): ?><a href="<?= url('p/' . $p['slug']) ?>"><span><?= nk_img($p['_img'], $p['name']) ?></span><b><?= e($p['name']) ?></b><small><?= money($p['price']) ?></small></a><?php endforeach; ?>
  </div></section>
<?php };
    ?>
<div class="lx">
  <?php if (!function_exists('ll_banners')) require_once LL_ROOT . '/inc/admin_data.php'; $lxb = null; foreach (ll_banners() as $b) if (!empty($b['on']) && ($b['page'] ?? '') === 'luxe' && ($b['img'] ?? '') !== '') { $lxb = $b; break; }
  if ($lxb): $lk = (string)($lxb['link'] ?? ''); $lhref = $lk === '' ? url('c/lx-gowns') : (preg_match('~^https?://~', $lk) ? $lk : url(ltrim($lk, '#/'))); ?>
  <section class="wrap lx-hero"><a href="<?= e($lhref) ?>"><img src="<?= e(img_url($lxb['img'])) ?>" sizes="100vw" alt="<?= e(($lxb['title'] ?? '') ?: 'Luxe store') ?>" width="1600" height="667" fetchpriority="high"><span><small><?= e(($lxb['kicker'] ?? '') ?: 'Introducing') ?></small><h1><?= e(($lxb['title'] ?? '') ?: S('shop_name') . ' LUXE') ?></h1><?php if (($lxb['text'] ?? '') !== ''): ?><span><?= e($lxb['text']) ?></span><?php endif; ?><i><?= e(($lxb['btn'] ?? '') ?: 'Shop Now') ?></i></span></a></section>
  <?php else: ?>
  <section class="wrap lx-hero"><a href="<?= url('c/lx-gowns') ?>"><img src="<?= url('assets/img/b/lx-hero.webp') ?>" srcset="<?= url('assets/img/b/lx-hero-s.webp') ?> 900w, <?= url('assets/img/b/lx-hero.webp') ?> 2000w" sizes="100vw" alt="Luxe couture gowns and bridal wear" width="2000" height="1125" fetchpriority="high"><span><small>Introducing</small><h1><?= e(S('shop_name')) ?> <em>LUXE</em></h1><span>Designer bags, fine jewellery and couture</span><i>Shop Now</i></span></a></section>
  <?php endif; ?>

  <section class="wrap lx-cats"><div class="lx-cats-in">
    <a class="lx-cat0" href="<?= url('luxe-all') ?>"><b>LUXE</b><small>EDIT</small></a>
    <?php foreach ($lc as $c): if (($offs[$c['slug']]['n'] ?? 0) === 0) continue; ?><a href="<?= url('c/' . $c['slug']) ?>"><small><?= e(mb_strtoupper(preg_replace('~^(Designer|Fine|Luxury) ~', '', $c['name']))) ?></small><?= nk_img(nk_pick(array_merge([(string)$c['image']], nk_cat_pool($c['slug']))), '', 300, 375) ?></a><?php endforeach; ?>
  </div></section>

  <section class="wrap lx-sec"><?php $ban('assets/img/p/lx-br-zardozi-red.webp', 'Bridal Couture', nk_off_text($offs['lx-bridal']['off'] ?? 0, 'Hand zardozi lehengas, made to order'), 'c/lx-bridal'); ?></section>

  <section class="wrap lx-sec"><div class="lx-row lx-occ">
    <?php foreach ([['The Couture Edit', 'c/lx-gowns', 'lx-gw-lilac-ball'], ['Veritable Watches', 'c/lx-watches', 'lx-wt-emerald'], ['Sparkling Jewellery', 'c/lx-jewellery', 'lx-jw-cascade-drops'], ['Bridal Lehengas', 'c/lx-bridal', 'lx-br-crimson-lehenga'], ['Perfect Companion', 'c/lx-bags', 'lx-bag-tan-hobo'], ['Red Carpet Heels', 'c/lx-heels', 'lx-hl-crystal-mesh']] as [$t, $l, $im]): ?>
    <a href="<?= url($l) ?>"><?= nk_img(nk_pick(array_merge(['assets/img/p/' . $im . '.webp'], nk_cat_pool(substr($l, 2)))), $t) ?><b><?= e($t) ?></b></a>
    <?php endforeach; ?>
  </div></section>

  <section class="wrap lx-sec"><h2 class="lx-h">Luxe Highlights</h2><div class="lx-row lx-labels">
    <?php foreach (['lx-bags' => 'lx-bag-cognac-tote', 'lx-jewellery' => 'lx-jw-laurel-earrings', 'lx-watches' => 'lx-wt-rose-crystal'] as $sl => $im): if (!isset($lby[$sl])) continue; $c = $lby[$sl]; $mx = $offs[$sl]['off'] ?? 0; ?>
    <a href="<?= url('c/' . $sl) ?>"><span class="lx-lt"><b><?= e($c['name']) ?></b><small><?= e($c['tagline']) ?></small><?php if ($mx >= 5): ?><em>Up to <?= $mx ?>% off</em><?php endif; ?><i><?= icon('arrow', 20) ?></i></span><?= nk_img(nk_pick(array_merge(['assets/img/p/' . $im . '.webp'], nk_cat_pool($sl))), '') ?></a>
    <?php endforeach; ?>
  </div></section>

  <?php $bags = nk_fresh(q("c.slug='lx-bags'", [], 'p.featured DESC, p.price DESC', 24), 8); if ($bags): ?>
  <section class="wrap lx-sec"><h2 class="lx-h">Signature Bags</h2>
    <div class="lx-trio"><?php foreach (array_slice($bags, 0, 3) as $p): ?><a href="<?= url('p/' . $p['slug']) ?>"><?= nk_img($p['_img'], $p['name'], 1200, 1500, true) ?></a><?php endforeach; ?></div>
    <div class="lx-row lx-tiles"><?php foreach (array_slice($bags, 3) as $p): ?><a href="<?= url('p/' . $p['slug']) ?>"><?= nk_img($p['_img'], $p['name']) ?><b><?= e($p['name']) ?></b><small><?= money($p['price']) ?></small></a><?php endforeach; ?></div>
  </section>
  <?php endif; ?>

  <?php $ns = nk_fresh(q("c.slug IN ('lx-gowns','lx-heels','lx-eyewear')", [], 'p.is_new DESC, p.featured DESC, p.price DESC', 24), 8); if ($ns): ?>
  <section class="wrap lx-sec"><h2 class="lx-h">New Season Styles</h2><div class="lx-row lx-new">
    <?php foreach ($ns as $p): ?><a href="<?= url('p/' . $p['slug']) ?>"><?= nk_img($p['_img'], $p['name']) ?><small><?= e(preg_replace('~^(Designer|Fine|Luxury) ~', '', $p['cat_name'])) ?></small><i>Shop Now</i></a><?php endforeach; ?>
  </div></section>
  <?php endif; ?>

  <section class="wrap lx-sec"><?php $ban('assets/img/p/lx-gw-emerald-sequin.webp', 'Explore Evening Luxe', 'Sequins, tulle and ball gowns', 'c/lx-gowns'); ?>
    <?php $et = nk_fresh(q("c.slug IN ('lx-bridal','lx-gowns')", [], 'p.price DESC', 24), 8); ?>
    <div class="lx-row lx-des"><?php foreach ($et as $p): ?><a href="<?= url('p/' . $p['slug']) ?>"><b><?= e($p['name']) ?></b><?= nk_img($p['_img'], $p['name']) ?></a><?php endforeach; ?></div>
  </section>

  <?php $row('Statement Timekeepers', "'lx-watches'", 'lx-jw lx-wt'); ?>
  <?php $row('Fine Jewellery', "'lx-jewellery'"); ?>
  <?php $row('Luxury Sunglasses', "'lx-eyewear'"); ?>
</div>
    <?php
    page_foot();
    break;

case 'brands':
    page_head('All Brands', 'Every brand you can shop at ' . S('shop_name'), '', 'brands');
    $bst = ll_brand_stats(); uasort($bst, fn($a, $b) => strcasecmp($a['name'], $b['name']));
    $grp = ['intl' => 'International Brands', 'bd' => 'Bangladeshi Brands', 'house' => 'Our Own Label', 'luxe' => 'Luxe Brands'];
    ?>
<div class="wrap nk-brands">
  <nav class="lxl-crumbs"><a href="<?= url(ll_lux() ? 'luxe' : '') ?>">Home</a><?= icon('chev', 12) ?><span>Brands</span></nav>
  <h1>All Brands <small>· <?= count($bst) ?></small></h1>
  <?php foreach ($grp as $g => $gt): $l = array_filter($bst, fn($b) => $b['origin'] === $g); if (!$l) continue; ?>
  <h2><?= e($gt) ?></h2>
  <div class="nk-bw nk-bw-g"><?php foreach ($l as $bs => $b): ?><a href="<?= url('brand/' . $bs) ?>"><?= brand_mark_txt($b['name']) ?><small><?= $b['n'] ?> item<?= $b['n'] === 1 ? '' : 's' ?><?= $b['off'] ? ' · up to ' . $b['off'] . '% off' : '' ?></small></a><?php endforeach; ?></div>
  <?php endforeach; ?>
</div>
    <?php
    page_foot();
    break;

case 'shop': case 'all': case 'brand': case 'c': case 'new': case 'sale': case 'search': case 'collection': case 'luxe-all': case 'luxe-global': case 'luxe-ind':
    $where = ''; $args = []; $title = 'All Products'; $sub = 'Every product in our shop'; $active = 'shop'; $banner = '';
    if ($page === 'luxe-all') { ll_lux(true); $title = 'Luxe Edit'; $sub = 'Every piece in our Luxe store'; $active = 'luxe-all'; }
    if ($page === 'luxe-global') { ll_lux(true); $title = 'Global Luxe'; $sub = 'Designer bags, watches, sunglasses, heels and gowns'; $active = 'luxe-global'; $where = "c.slug IN ('lx-bags','lx-watches','lx-eyewear','lx-heels','lx-gowns')"; }
    if ($page === 'luxe-ind') { ll_lux(true); $title = 'IndLuxe'; $sub = 'Bridal couture, silk and fine jewellery'; $active = 'luxe-ind'; $where = "c.slug IN ('lx-bridal','lx-jewellery')"; }
    if ($page === 'c') {
        $st = db()->prepare('SELECT * FROM categories WHERE slug=? AND active=1'); $st->execute([$parts[1] ?? '']); $cat = $st->fetch();
        if (!$cat) { not_found(); break; }
        if (strpos($cat['slug'], 'lx-') === 0) ll_lux(true);
        $where = 'p.category_id=?'; $args = [$cat['id']]; $title = $cat['name']; $sub = $cat['tagline']; $active = 'c/' . $cat['slug']; $banner = $cat['image'];
    } elseif ($page === 'all') {
        $dk = (string)($parts[1] ?? ''); if (!isset(LL_DEPTS[$dk])) { not_found(); break; }
        [$where, $args] = nk_dept_where($dk); $dn = LL_DEPTS[$dk][0]; $title = $dk === 'home' ? 'Home Decor' : $dn; $sub = LL_DEPTS[$dk][1]; $active = 'all/' . $dk;
    } elseif ($page === 'brand') {
        $bs = brand_slug((string)($parts[1] ?? '')); $bn = '';
        foreach (db()->query("SELECT DISTINCT brand FROM products WHERE active=1 AND brand<>''")->fetchAll(PDO::FETCH_COLUMN) as $x) if (brand_slug($x) === $bs) $bn = $x;
        if ($bn === '') { not_found(); break; }
        $bi = brand_by_name($bn); if ($bi['origin'] === 'luxe' || $bn === 'Loom & Lustre Luxe') ll_lux(true);
        $where = 'p.brand=?'; $args = [$bn]; $title = $bn; $sub = $bi['line']; $active = 'brand/' . $bs;
    } elseif ($page === 'collection') {
        $st = db()->prepare('SELECT * FROM collections WHERE slug=? AND active=1'); $st->execute([$parts[1] ?? '']); $col = $st->fetch();
        if (!$col) { not_found(); break; }
        $where = 'p.id IN (SELECT product_id FROM col_items WHERE collection_id=?)'; $args = [$col['id']]; $title = $col['name']; $sub = $col['tagline']; $active = ''; $banner = $col['image'];
    } elseif ($page === 'new') { $where = 'p.is_new=1'; $title = 'New In'; $sub = 'Fresh arrivals'; $active = 'new'; }
    elseif ($page === 'sale') { $where = 'p.old_price > p.price'; $title = 'Sale'; $sub = 'Beauty at special prices'; $active = 'sale'; }
    elseif ($page === 'search') {
        $qq = trim(mb_substr((string)($_GET['q'] ?? ''), 0, 60));
        $title = $qq === '' ? 'Search' : 'Results for "' . $qq . '"'; $sub = ''; $active = '';
        if ($qq !== '') { $ws = array_slice(array_values(array_filter(preg_split('~\s+~u', $qq), 'strlen')), 0, 6); $w1 = []; $args = [];   // every word must match (brand, name, category...)
            foreach ($ws as $w) { $w1[] = '(p.name LIKE ? OR p.brand LIKE ? OR p.short LIKE ? OR p.tags LIKE ? OR c.name LIKE ? OR p.shades LIKE ?)'; $l = '%' . $w . '%'; array_push($args, $l, $l, $l, $l, $l, $l); }
            $where = implode(' AND ', $w1); }
        $scat = preg_replace('~[^a-z0-9-]~', '', (string)($_GET['c'] ?? ''));
        if ($qq !== '' && $scat !== '') { $where = "($where) AND c.slug=?"; $args[] = $scat; }
        elseif ($qq === '' && !defined('LL_DEMO')) $where = '0';
    }
    $sort = (string)($_GET['sort'] ?? '');
    $orders = ['' => ['Recommended', 'p.featured DESC, p.sort, p.id DESC'], 'popular' => ['Most popular', 'p.sold DESC'], 'low' => ['Price: low to high', 'p.price ASC'], 'high' => ['Price: high to low', 'p.price DESC'], 'new' => ['Newest first', 'p.id DESC'], 'off' => ['Biggest discount', '(p.old_price - p.price) * 1.0 / MAX(p.old_price,1) DESC']];
    if (!isset($orders[$sort])) $sort = '';
    $max = (int)($_GET['max'] ?? 0);
    if ($max > 0) { $where = ($where ? "($where) AND " : '') . 'p.price <= ?'; $args[] = $max; }
    $list = q($where, $args, $orders[$sort][1]);
    if ($page === 'search' && $qq !== '' && $list) {   // whole-word matches first ("set" finds sets, not "sunset"); name matches on top
        $rx = '~(?<![\p{L}\p{N}])' . preg_quote(mb_strtolower($qq), '~') . '~u';
        $hit = fn($r) => preg_match($rx, mb_strtolower($r['name'])) ? 2 : (preg_match($rx, mb_strtolower($r['short'] . ' ' . $r['tags'] . ' ' . $r['cat_name'] . ' ' . $r['shades'])) ? 1 : 0);
        $wl = array_values(array_filter($list, fn($r) => $hit($r) > 0));
        if ($wl) { if ($sort === '') usort($wl, fn($x, $y) => $hit($y) <=> $hit($x)); $list = $wl; }
    }
    /* ---- Nykaa-style filters (applied on the list above; every choice is a link/checkbox in the URL) ---- */
    $base = $list; $G = fn($k) => array_values(array_filter(array_map('strval', (array)($_GET[$k] ?? [])), 'strlen'));
    $fc = $G('fc'); $fb = $G('b'); $fct = $G('cty'); $fs = $G('sz'); $fcol = $G('col'); $fat = ['mat' => $G('mat'), 'occ' => $G('occ'), 'pat' => $G('pat'), 'cur' => $G('cur')]; $pr = (string)($_GET['pr'] ?? ''); $fo = (int)($_GET['off'] ?? 0); $fn = (int)($_GET['nw'] ?? 0);
    $prs = ['0-999' => 'Under ' . money(1000), '1000-2499' => money(1000) . ' to ' . money(2499), '2500-4999' => money(2500) . ' to ' . money(4999), '5000-14999' => money(5000) . ' to ' . money(14999), '15000-0' => money(15000) . ' and above'];
    if (!isset($prs[$pr])) $pr = '';
    $psz = fn($p) => list_csv((string)($p['sizes'] ?? '') ?: (preg_match('~^(XS|S|M|L|XL|XXL|Free|\d{2})~', (string)$p['size']) ? (string)$p['size'] : ''));
    $pcol = fn($p) => array_values(array_unique(array_filter(array_map('ll_color_of', list_csv((string)$p['shades']) ?: [$p['name']]))));
    $pof = fn($p) => $p['old_price'] > $p['price'] ? (int)round(100 - $p['price'] * 100 / $p['old_price']) : 0;
    $age = fn($p) => (time() - (strtotime((string)$p['created']) ?: time())) / 86400;
    $pass = function ($p, $skip = '') use ($fc, $fb, $fct, $fs, $fcol, $fat, $pr, $fo, $fn, $psz, $pcol, $pof, $age) {
        foreach ($fat as $ak => $av) if ($skip !== $ak && $av && !array_intersect($av, ll_attrs($p)[$ak])) return false;
        if ($skip !== 'fc' && $fc && !in_array($p['cat_slug'], $fc, true)) return false;
        if ($skip !== 'b' && $fb && !in_array(brand_slug((string)$p['brand']), $fb, true)) return false;
        if ($skip !== 'cty' && $fct && !in_array(brand_country((string)$p['brand']), $fct, true)) return false;
        if ($skip !== 'sz' && $fs && !array_intersect($fs, $psz($p))) return false;
        if ($skip !== 'col' && $fcol && !array_intersect($fcol, $pcol($p))) return false;
        if ($skip !== 'pr' && $pr) { [$lo, $hi] = array_map('intval', explode('-', $pr)); if ($p['price'] < $lo || ($hi && $p['price'] > $hi)) return false; }
        if ($skip !== 'off' && $fo && $pof($p) < $fo) return false;
        if ($skip !== 'nw' && $fn && $age($p) > $fn) return false;
        return true;
    };
    $list = array_values(array_filter($base, $pass));
    $facet = function (string $k, callable $vals) use ($base, $pass) { $o = []; foreach ($base as $p) if ($pass($p, $k)) foreach ($vals($p) as $v) $o[$v] = ($o[$v] ?? 0) + 1; return $o; };
    $f_cat = $facet('fc', fn($p) => [$p['cat_slug']]); $f_b = $facet('b', fn($p) => $p['brand'] ? [brand_slug($p['brand'])] : []);
    $f_ct = $facet('cty', fn($p) => ($x = brand_country((string)$p['brand'])) !== '' ? [$x] : []); arsort($f_ct); $f_sz = $facet('sz', $psz); $f_col = $facet('col', $pcol); arsort($f_b); arsort($f_col);
    $szo = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'Free Size']; uksort($f_sz, fn($a, $b) => (array_search($a, $szo) === false ? 99 + (int)$a : array_search($a, $szo)) <=> (array_search($b, $szo) === false ? 99 + (int)$b : array_search($b, $szo)));
    $f_pr = $facet('pr', function ($p) use ($prs) { foreach ($prs as $k => $_) { [$lo, $hi] = array_map('intval', explode('-', $k)); if ($p['price'] >= $lo && (!$hi || $p['price'] <= $hi)) return [$k]; } return []; });
    $f_off = $facet('off', fn($p) => array_filter([10, 20, 30, 40, 50], fn($m) => $pof($p) >= $m));
    $f_at = []; foreach (['mat', 'occ', 'pat', 'cur'] as $ak) { $f_at[$ak] = $facet($ak, fn($p) => ll_attrs($p)[$ak]); arsort($f_at[$ak]); }
    $f_nw = $facet('nw', fn($p) => array_filter([7, 30, 90], fn($d) => $age($p) <= $d));
    $catn = []; foreach (categories() as $c) $catn[$c['slug']] = $c['name']; $f_cat = array_filter(array_replace(array_fill_keys(array_keys($catn), 0), $f_cat));
    $state = array_filter(['q' => $_GET['q'] ?? '', 'c' => $_GET['c'] ?? '', 'sort' => $sort, 'max' => $max ?: '', 'fc' => $fc, 'b' => $fb, 'cty' => $fct, 'sz' => $fs, 'col' => $fcol, 'mat' => $fat['mat'], 'occ' => $fat['occ'], 'pat' => $fat['pat'], 'cur' => $fat['cur'], 'pr' => $pr, 'off' => $fo ?: '', 'nw' => $fn ?: ''], fn($v) => $v !== '' && $v !== []);
    $lnk = function (array $ch) use ($state, $active) { $s = $state; foreach ($ch as $k => $v) { if ($v === null) unset($s[$k]); else $s[$k] = $v; } $s = array_filter($s, fn($v) => $v !== '' && $v !== []); return url($active) . ($s ? '?' . http_build_query($s) : ''); };
    $tog = function (string $k, string $v) use ($state, $lnk) { $a = (array)($state[$k] ?? []); $a = in_array($v, $a, true) ? array_values(array_diff($a, [$v])) : array_merge($a, [$v]); return $lnk([$k => $a ?: null]); };
    $chips = [];
    foreach ($fc as $v) $chips[] = [$catn[$v] ?? $v, $tog('fc', $v)];
    foreach ($fb as $v) $chips[] = [ll_brands()[$v]['name'] ?? $v, $tog('b', $v)];
    foreach ($fct as $v) $chips[] = ['Made in ' . $v, $tog('cty', $v)];
    foreach ($fs as $v) $chips[] = ['Size ' . $v, $tog('sz', $v)];
    foreach ($fcol as $v) $chips[] = [ucfirst($v), $tog('col', $v)];
    foreach ($fat as $ak => $av) foreach ($av as $v) $chips[] = [$v, $tog($ak, $v)];
    if ($pr) $chips[] = [$prs[$pr], $lnk(['pr' => null])];
    if ($fo) $chips[] = [$fo . '% and above', $lnk(['off' => null])];
    if ($fn) $chips[] = [['7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days'][$fn] ?? '', $lnk(['nw' => null])];
    if ($max) $chips[] = ['Under ' . money($max), $lnk(['max' => null])];
    $reset = $lnk(['fc' => null, 'b' => null, 'cty' => null, 'sz' => null, 'col' => null, 'mat' => null, 'occ' => null, 'pat' => null, 'cur' => null, 'pr' => null, 'off' => null, 'nw' => null, 'max' => null]);
    $nsel = count($chips);
    $cb = fn(string $href, string $label, bool $on, int $n, string $extra = '') => '<a href="' . e($href) . '" class="' . ($on ? 'on' : '') . '" rel="nofollow">' . $extra . '<span>' . e($label) . '</span><small>' . number_format($n) . '</small></a>';
    $rd = fn(string $href, string $label, bool $on, int $n) => '<a href="' . e($href) . '" class="rd' . ($on ? ' on' : '') . '" rel="nofollow"><span>' . e($label) . '</span><small>' . number_format($n) . '</small></a>';
    $sec = fn(string $t, string $body, int $sel = 0, bool $open = false) => $body === '' ? '' : '<details' . ($open || $sel ? ' open' : '') . '><summary>' . e($t) . ($sel ? ' <b>' . $sel . '</b>' : '') . '</summary><div>' . $body . '</div></details>';
    /* Nykaa-style filter popup: a row that opens a panel of checkboxes with counts, Cancel / Reset / Apply */
    $pop = function (string $k, string $t, array $opts, array $sel, bool $multi = true, string $cls = '') use ($state, $active, $lnk) {
        if (!$opts && !$sel) return '';
        $h = '<div class="nkf-s' . ($sel ? ' has' : '') . '"><button type="button" class="nkf-r" aria-expanded="false">' . e($t) . ($sel ? ' <b>' . count($sel) . '</b>' : '') . '</button>';
        $h .= '<form class="nkf-pop ' . $cls . '" method="get" action="' . e(url($active)) . '">';
        foreach ($state as $sk => $sv) if ($sk !== $k) foreach ((array)$sv as $vv) $h .= '<input type="hidden" name="' . e($sk) . (is_array($sv) ? '[]' : '') . '" value="' . e((string)$vv) . '">';
        if (count($opts) > 12) $h .= '<input class="nkf-q" type="search" placeholder="Search ' . e($t) . '" autocomplete="off">';
        $h .= '<div class="nkf-o">';
        foreach ($opts as [$v, $l, $n, $x]) $h .= '<label' . ($n ? '' : ' class="z"') . '><input type="' . ($multi ? 'checkbox' : 'radio') . '" name="' . e($k) . ($multi ? '[]' : '') . '" value="' . e((string)$v) . '"' . (in_array((string)$v, $sel, true) ? ' checked' : '') . '>' . $x . '<span>' . e($l) . '</span><small>' . number_format($n) . '</small></label>';
        $h .= '</div><div class="nkf-a"><button type="button" class="nkf-c">Cancel</button><a href="' . e($lnk([$k => null])) . '" rel="nofollow">Reset</a><button type="submit" class="nkf-ap">Apply</button></div></form></div>';
        return $h;
    };
    $O = fn(array $f, callable $lab, ?callable $x = null) => array_map(fn($k, $n) => [(string)$k, $lab((string)$k), $n, $x ? $x((string)$k) : ''], array_keys($f), $f);
    if ($page === 'all') $h1 = 'Buy ' . (in_array($dk, ['women', 'men'], true) ? $title . "'s" : $title) . ' Collection Online'; elseif ($page === 'brand') $h1 = 'Buy ' . $title . ' Online'; elseif ($page === 'c') $h1 = 'Buy ' . $title . ' Online'; else $h1 = $title;
    page_head($title, $sub, '', $active);
    ?>
<div class="wrap lxl nkl">
  <?= nk_page_banner($active, $title, $sub, $base) ?>
  <nav class="lxl-crumbs"><a href="<?= url(ll_lux() ? 'luxe' : '') ?>"><?= ll_lux() ? 'Luxe Home' : 'Home' ?></a><?php if ($page === 'brand'): ?><?= icon('chev', 12) ?><a href="<?= url('brands') ?>">Brands</a><?php endif; ?><?= icon('chev', 12) ?><span><?= e($title) ?></span></nav>
  <div class="lxl-top"><h1><?= e($h1) ?> <small>· <?= number_format(count($list)) ?> item<?= count($list) === 1 ? '' : 's' ?></small></h1><?php if ($sub !== '' && $page !== 'search'): ?><p class="nkl-sub"><?= e($sub) ?></p><?php endif; ?></div>
  <div class="lxl-body">
    <aside class="lxl-f" id="nkf">
      <div class="lxl-fh"><b>Filters<?= $nsel ? ' <i>' . $nsel . '</i>' : '' ?></b><a href="<?= e($reset) ?>" rel="nofollow">Reset</a><button type="button" class="nkf-x" aria-label="Close filters" onclick="document.body.classList.remove('nkf-on')"><?= icon('close', 20) ?></button></div>
      <?php
      if (count($f_cat) > 1 || $fc) echo $pop('fc', 'Category', $O($f_cat, fn($k) => $catn[$k] ?? $k), $fc);
      if (!ll_lux() || count($f_b) > 1) echo $pop('b', 'Brand', $O($f_b, fn($k) => ll_brands()[$k]['name'] ?? $k), $fb);
      if (count($f_ct) > 1 || $fct) echo $pop('cty', 'Country', $O($f_ct, fn($k) => $k), $fct);
      $isFood = $list && !array_filter($list, fn($p) => !in_array((string)$p['cat_slug'], LL_DEPTS['food'][2], true));
      echo $pop('sz', $isFood ? 'Weight / Pack' : 'Size', $O($f_sz, fn($k) => $k), $fs, true, $isFood ? '' : 'cols3');
      $po = []; foreach ($prs as $k => $l) if (!empty($f_pr[$k]) || $pr === $k) $po[] = [$k, $l, $f_pr[$k] ?? 0, '']; echo $pop('pr', 'Price', $po, $pr ? [$pr] : [], false);
      $po = []; foreach ([10, 20, 30, 40, 50] as $m) if (!empty($f_off[$m]) || $fo === $m) $po[] = [(string)$m, $m . '% and above', $f_off[$m] ?? 0, '']; echo $pop('off', 'Discount', $po, $fo ? [(string)$fo] : [], false);
      echo $pop('cur', 'Curations', $O($f_at['cur'], fn($k) => $k), $fat['cur']);
      $po = []; foreach ([7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days'] as $d => $l) if (!empty($f_nw[$d]) || $fn === $d) $po[] = [(string)$d, $l, $f_nw[$d] ?? 0, '']; echo $pop('nw', 'Launched In', $po, $fn ? [(string)$fn] : [], false);
      if (!$isFood) echo $pop('col', 'Color', $O($f_col, fn($k) => ucfirst($k), fn($k) => '<i class="sw" style="background:' . LL_COLORS[$k] . '"></i>'), $fcol);
      if (!$isFood) echo $pop('mat', 'Material', $O($f_at['mat'], fn($k) => $k), $fat['mat']);
      echo $pop('occ', 'Occasion', $O($f_at['occ'], fn($k) => $k), $fat['occ']);
      if (!$isFood) echo $pop('pat', 'Pattern', $O($f_at['pat'], fn($k) => $k), $fat['pat']);
      ?>
    </aside>
    <div class="lxl-main">
      <form class="lxl-sort" method="get" action="<?= url($active) ?>">
        <?php foreach ($state as $k => $v) if ($k !== 'sort') foreach ((array)$v as $vv): ?><input type="hidden" name="<?= e($k) . (is_array($v) ? '[]' : '') ?>" value="<?= e((string)$vv) ?>"><?php endforeach; ?>
        <button type="button" class="nkf-btn" onclick="document.body.classList.add('nkf-on')"><?= icon('sort', 16) ?>Filters<?= $nsel ? ' (' . $nsel . ')' : '' ?></button>
        <label><span>Sort by</span><select name="sort" onchange="this.form.submit()"><?php foreach ($orders as $k => $o): ?><option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= $o[0] ?></option><?php endforeach; ?></select></label>
      </form>
      <?php if ($chips): ?><div class="nkl-chips"><?php foreach ($chips as [$l, $h]): ?><a href="<?= e($h) ?>" rel="nofollow"><?= e($l) ?> <?= icon('close', 12) ?></a><?php endforeach; ?><a class="clr" href="<?= e($reset) ?>" rel="nofollow">Clear all</a></div><?php endif; ?>
      <?php if (!$list): ?>
        <?php if (!$nsel && $page === 'c'): ?><div class="empty-box"><?= icon('bag', 40) ?><h2>Coming soon</h2><p>New products are being added here. Please check back in a few days.</p><a class="btn" href="<?= url('shop') ?>">See all products</a></div><?php else: ?><div class="empty-box"><?= icon('search', 40) ?><h2>Nothing found</h2><p><?= $nsel ? 'No product matches these filters. Remove one to see more.' : 'Try another word, like saree, sneakers or headphones.' ?></p><a class="btn" href="<?= e($nsel ? $reset : url('shop')) ?>"><?= $nsel ? 'Clear filters' : 'See all products' ?></a></div><?php endif; ?>
      <?php else: ?>
        <?php $per = 48; $pgs = (int)ceil(count($list) / $per); $pg = max(1, min($pgs, (int)($_GET['pg'] ?? 1))); ?>
        <?= product_grid(array_slice($list, ($pg - 1) * $per, $per), 'grid lxl-grid') ?>
        <?php if ($pgs > 1): ?><nav class="pager" aria-label="Pages">
          <?php if ($pg > 1): ?><a href="<?= e($lnk(['pg' => $pg > 2 ? $pg - 1 : null])) ?>" rel="prev">&lsaquo; Prev</a><?php endif; ?>
          <?php foreach (array_unique(array_filter([1, $pg - 2, $pg - 1, $pg, $pg + 1, $pg + 2, $pgs], fn($i) => $i >= 1 && $i <= $pgs)) as $j => $i): ?><?php if ($j > 0 && $i - ($prevI ?? 0) > 1): ?><span>…</span><?php endif; $prevI = $i; ?><a href="<?= e($lnk(['pg' => $i > 1 ? $i : null])) ?>"<?= $i === $pg ? ' class="on" aria-current="page"' : '' ?>><?= $i ?></a><?php endforeach; ?>
          <?php if ($pg < $pgs): ?><a href="<?= e($lnk(['pg' => $pg + 1])) ?>" rel="next">Next &rsaquo;</a><?php endif; ?>
        </nav><?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
  <div class="nkf-bg" onclick="document.body.classList.remove('nkf-on')"></div>
</div>
    <?php
    page_foot();
    break;

case 'p':
    $st = db()->prepare(P_SQL . ' AND p.slug=?'); $st->execute([$parts[1] ?? '']); $p = $st->fetch();
    if (!$p) { not_found(); break; }
    if (strpos((string)$p['cat_slug'], 'lx-') === 0) ll_lux(true);
    db()->prepare('UPDATE products SET views=views+1 WHERE id=?')->execute([$p['id']]);
    $imgs = p_images($p) ?: [''];
    $off = discount_pct($p);
    $shades = list_csv((string)$p['shades']);
    $sizes = list_csv((string)($p['sizes'] ?? ''));
    $itags = json_decode((string)($p['image_tags'] ?? '{}'), true) ?: [];
    $shadeImg = []; foreach ($itags as $im => $t) $shadeImg[$t] ??= img_url($im);
    if ($shadeImg && $shades && !isset($shadeImg[$shades[0]]) && !in_array(img_url($imgs[0]), $shadeImg, true)) $shadeImg[$shades[0]] = img_url($imgs[0]);   // first colour = main photo
    $rs = db()->prepare('SELECT * FROM reviews WHERE product_id=? AND approved=1 ORDER BY id DESC LIMIT 30'); $rs->execute([$p['id']]); $reviews = $rs->fetchAll();
    [$ravg, $rn] = review_stats()[(int)$p['id']] ?? [0, 0];
    $out = (int)$p['stock'] <= 0;
    $GLOBALS['ll_pdp'] = 1; page_head($p['name'], $p['short'] ?: mb_substr($p['description'], 0, 150), img_url($imgs[0]), 'c/' . $p['cat_slug']);
    $wa = !wa_on() ? (has_phone() ? 'tel:' . norm_phone(S('phone')) : url('contact')) : wa_link("Hi, I want to order:\n" . $p['name'] . "\nPrice: " . money($p['price']) . "\n" . (isset($_SERVER['HTTP_HOST']) ? 'https://' . $_SERVER['HTTP_HOST'] . url('p/' . $p['slug']) : ''));
    ?>
<div class="wrap pdp">
  <?php $bsl = brand_slug((string)$p['brand']); ?>
  <nav class="crumbs"><a href="<?= url(ll_lux() ? 'luxe' : '') ?>">Home</a><?= icon('chev', 14) ?><a href="<?= url('c/' . $p['cat_slug']) ?>"><?= e($p['cat_name']) ?></a><?php if ($p['brand'] !== ''): ?><?= icon('chev', 14) ?><a href="<?= url('brand/' . $bsl) ?>"><?= e($p['brand']) ?></a><?php endif; ?><?= icon('chev', 14) ?><span><?= e($p['name']) ?></span></nav>
  <div class="pdp-in">
    <div class="gallery">
      <div class="g-main"><img id="gMain" src="<?= e(img_url($imgs[0])) ?>"<?php if (img_small($imgs[0]) !== img_url($imgs[0])): ?> srcset="<?= e(img_small($imgs[0])) ?> 600w, <?= e(img_url($imgs[0])) ?> 1200w" sizes="(max-width:860px) 100vw, 50vw"<?php endif; ?> alt="<?= e($p['name']) ?>" width="1200" height="1500" fetchpriority="high"><?php if ($off): ?><span class="badge off"><?= $off ?>% OFF</span><?php endif; ?></div>
      <?php if (count($imgs) > 1): ?><div class="g-thumbs"><?php foreach ($imgs as $i => $im): ?><button class="<?= $i === 0 ? 'on' : '' ?>" data-img="<?= e(img_url($im)) ?>"><img src="<?= e(img_small($im)) ?>" alt="<?= e($p['name']) ?> photo <?= $i + 1 ?>" width="80" height="100" loading="lazy"></button><?php endforeach; ?></div><?php endif; ?>
    </div>
    <div class="info" data-product="<?= (int)$p['id'] ?>">
      <div class="pdp-tags"><?php if ($off): ?><span>Offer</span><?php endif; ?><?php if (!empty($p['is_new'])): ?><span>New</span><?php endif; ?><?php if (!empty($p['bestseller'])): ?><span>Bestseller</span><?php endif; ?></div>
      <?php if ($p['brand'] !== ''): ?><a class="info-brand nk-pb" href="<?= url('brand/' . $bsl) ?>"><?= e($p['brand']) ?></a><?php else: ?><small class="info-brand"><?= e(S('shop_name')) ?></small><?php endif; ?>
      <h1><?= e($p['name']) ?></h1>
      <?php if ($rn): ?><a class="rate-l" href="#reviews"><span class="stars"><?= str_repeat('★', (int)round($ravg)) ?><i><?= str_repeat('★', 5 - (int)round($ravg)) ?></i></span><b><?= $ravg ?></b><span>(<?= $rn ?> review<?= $rn > 1 ? 's' : '' ?>)</span></a><?php endif; ?>
      <?php if ($p['short'] !== ''): ?><p class="info-short"><?= e($p['short']) ?></p><?php endif; ?>
      <div class="price big nk-pp"><b><?= money($p['price']) ?></b><?php if ($off): ?><em class="pg"><?= $off ?>% Off</em><?php endif; ?></div>
      <p class="tax"><?php if ($off): ?>MRP <s><?= money($p['old_price']) ?></s> · <?php endif; ?>Inclusive of all taxes<?= $p['size'] !== '' ? ' · Size: ' . e($p['size']) : '' ?></p>
      <?php if ($shades): ?>
      <div class="opt"><span><?= in_array($p['cat_slug'], ['lips', 'skincare', 'makeup', 'fragrance', 'nails', 'body'], true) ? 'Shade' : 'Colour' ?>: <b id="shadeName"><?= e($shades[0]) ?></b></span>
        <div class="shades"><?php foreach ($shades as $i => $s): ?><button type="button" class="<?= $i === 0 ? 'on' : '' ?>" data-shade="<?= e($s) ?>"<?= isset($shadeImg[$s]) ? ' data-img="' . e($shadeImg[$s]) . '"' : '' ?>><?= e($s) ?></button><?php endforeach; ?></div>
      </div>
      <?php endif; ?>
      <?php if ($sizes): ?>
      <?php $pFood = in_array((string)$p['cat_slug'], LL_DEPTS['food'][2], true); $pBty = in_array((string)$p['cat_slug'], LL_DEPTS['beauty'][2], true); ?><div class="opt"><span><?= $pFood ? 'Pack' : ($pBty ? 'Size' : 'Select Size') ?>: <b id="sizeName"><?= e($sizes[0]) ?></b><?php if (!$pFood && !$pBty): ?><button type="button" class="sz-guide" onclick="document.getElementById('szg').hidden=false">Size Guide</button><?php endif; ?></span>
        <div class="shades sizes"><?php foreach ($sizes as $i => $s): ?><button type="button" class="<?= $i === 0 ? 'on' : '' ?>" data-size="<?= e($s) ?>"><?= e($s) ?></button><?php endforeach; ?></div>
      </div>
      <?php endif; ?>
      <div class="opt"><span>Quantity</span>
        <div class="qty"><button type="button" data-q="-1" aria-label="Less"><?= icon('minus', 18) ?></button><input id="qty" type="number" value="1" min="1" max="<?= max(1, min(20, (int)$p['stock'])) ?>" aria-label="Quantity"><button type="button" data-q="1" aria-label="More"><?= icon('plus', 18) ?></button></div>
        <?php if (!$out && (int)$p['stock'] <= 5): ?><em class="low">Only <?= (int)$p['stock'] ?> left</em><?php endif; ?>
      </div>
      <?php if ($out): ?>
        <button class="btn block" disabled>Sold out</button>
        <a class="btn ghost block" href="<?= e($wa) ?>" target="_blank" rel="noopener">Ask when it is back</a>
      <?php else: ?>
      <div class="buy nk-buy">
        <button class="btn ghost" data-wish="<?= (int)$p['id'] ?>"><?= icon('heart', 19) ?><span>Add to Wishlist</span></button>
        <button class="btn" data-add-pdp><?= icon('bag', 19) ?>Add to Bag</button>
      </div>
      <div class="nk-buy2"><button class="btn ghost block" data-buy-now><?= icon('bolt', 18) ?>Buy now</button></div>
      <?php endif; ?>
      <?php if ($out): ?><button class="wish-line" data-wish="<?= (int)$p['id'] ?>"><?= icon('heart', 19) ?><span>Add to wishlist</span></button><?php endif; ?>
      <div class="nk-dl"><b><?= icon('pin', 18) ?>Select Delivery Location</b>
        <div class="nk-dl-o"><button type="button" class="on" data-dl="in">Inside Dhaka</button><button type="button" data-dl="out">Outside Dhaka</button></div>
        <p data-dl-t="in"><?= money(S('delivery_in')) ?> delivery charge · usually 1 to 2 days</p><p data-dl-t="out" hidden><?= money(S('delivery_out')) ?> delivery charge · usually 2 to 4 days</p>
      </div>
      <?php $cps = array_values(array_filter(ll_coupons(), fn($c) => empty($c['hidden']))); if ($cps): ?>
      <div class="nk-cps"><h3>Coupons <small>· <?= count($cps) ?> available</small></h3><div class="nk-cps-r"><?php foreach ($cps as $c): $co = ll_coupon_off($c, (int)$p['price']); ?>
        <div class="nk-cp"><div><b><?= e(ll_coupon_text($c)) ?></b><small><?= $co > 0 ? 'Get this for ' . money((int)$p['price'] - $co) : e($c['note'] ?? 'Use at checkout') ?></small></div><div class="nk-cp-c"><code><?= e(strtoupper($c['code'])) ?></code><button type="button" data-copy="<?= e(strtoupper($c['code'])) ?>">Copy Code</button></div></div>
      <?php endforeach; ?></div></div>
      <?php endif; ?>
      <ul class="nk-perks">
        <li><?= icon('cash', 26) ?><span>Cash on delivery available</span></li>
        <li><?= icon('return', 26) ?><span>Easy exchange if wrong or damaged</span></li>
        <li><?= icon('truck', 26) ?><span>Usually ships in 1 to 2 days</span></li>
        <li><?= icon('shield', 26) ?><span>100% original products</span></li>
      </ul>
      <a class="nk-perks-more" href="<?= url('about') ?>#delivery">Know more about delivery, payment and exchange <?= icon('chev', 14) ?></a>
      <div class="pdp-pay"><b><?= icon('card', 16) ?>Payment options</b><?= pay_badges() ?></div>
      <h2 class="nk-pi-h">Product Information</h2>
      <div class="tabs nk-pi">
        <details open><summary><?= icon('tag', 20) ?><span><b>Product details</b><small>Material, fit, colours and sizes</small></span></summary><div><?= nl2br(e($p['description'])) ?><?php if ($shades || $sizes): ?><ul class="nk-spec"><?php if ($shades): ?><li><span>Colours</span><b><?= e(implode(', ', $shades)) ?></b></li><?php endif; ?><?php if ($sizes): ?><li><span>Sizes</span><b><?= e(implode(', ', $sizes)) ?></b></li><?php endif; ?><li><span>Category</span><b><?= e($p['cat_name']) ?></b></li><li><span>Product code</span><b>LL-<?= (int)$p['id'] ?></b></li></ul><?php endif; ?></div></details>
        <details><summary><?= icon('spark', 20) ?><span><b>Know your product</b><small><?= $p['how_to'] !== '' ? 'How to use and care' : 'Description' ?></small></span></summary><div><?= nl2br(e($p['how_to'] !== '' ? $p['how_to'] : ($p['short'] ?: $p['description']))) ?></div></details>
        <details><summary><?= icon('user', 20) ?><span><b>Vendor details</b><small>Brand and seller</small></span></summary><div><ul class="nk-spec"><li><span>Brand</span><b><?= e($p['brand'] ?: S('shop_name')) ?></b></li><li><span>Sold by</span><b><?= e(S('shop_name')) ?></b></li><li><span>Ships from</span><b><?= e(S('address') ?: 'Bangladesh') ?></b></li></ul></div></details>
        <details><summary><?= icon('return', 20) ?><span><b>Return and exchange policy</b><small>Delivery time, charges and exchange</small></span></summary><div>Inside Dhaka: <?= money(S('delivery_in')) ?>, 1 to 2 days. Outside Dhaka: <?= money(S('delivery_out')) ?>, 2 to 4 days.<?= (int)S('free_over') > 0 ? ' Free delivery on orders over ' . money(S('free_over')) . '.' : '' ?> Pay cash when you receive. If the product is damaged or wrong, tell the delivery person or call us the same day and we will replace it.</div></details>
      </div>
      <?php if ($p['brand'] !== ''): $bi = brand_by_name($p['brand']); $bst = ll_brand_stats()[$bsl] ?? null; ?>
      <div class="nk-about"><div class="nk-about-h"><div><h3>About <?= e($p['brand']) ?></h3><p><?= e($bi['line'] ?: 'Shop the latest styles') ?>. <?= ['bd' => 'A Bangladeshi brand', 'intl' => 'An international brand', 'luxe' => 'A luxury brand', 'house' => 'Our own label'][$bi['origin']] ?? '' ?> at <?= e(S('shop_name')) ?>.</p></div><?= brand_mark_txt($p['brand'], 'nk-about-m') ?></div>
        <?php if ($bst): ?><ul><li><b><?= $bst['n'] ?></b><small>Products</small></li><li><b><?= $bst['off'] ?>%</b><small>Best offer</small></li><?php if ($rn): ?><li><b><?= $ravg ?></b><small>Rating</small></li><?php endif; ?><li><a href="<?= url('brand/' . $bsl) ?>">View all <?= icon('chev', 12) ?></a></li></ul><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <section class="sec reviews" id="reviews">
    <div class="sec-h"><div><h2>Customer reviews</h2><p><?= $rn ? $ravg . ' out of 5 from ' . $rn . ' review' . ($rn > 1 ? 's' : '') : 'Be the first to review this product' ?></p></div></div>
    <div class="rv-in">
      <div class="rv-list">
        <?php foreach ($reviews as $r): ?>
        <article class="rv"><div class="rv-t"><span class="av"><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></span><div><b><?= e($r['name']) ?></b><span class="stars"><?= str_repeat('★', (int)$r['rating']) ?><i><?= str_repeat('★', 5 - (int)$r['rating']) ?></i></span></div><time><?= date('d M Y', strtotime($r['created'])) ?></time></div><p><?= nl2br(e($r['body'])) ?></p><?php $rp = json_decode((string)($r['photos'] ?? '[]'), true) ?: []; if ($rp): ?><div class="rv-ph"><?php foreach ($rp as $im): $t = preg_replace('~\.webp$~', '-t.webp', $im); ?><a href="<?= url($im) ?>" target="_blank" rel="noopener"><img src="<?= url(is_file(LL_ROOT . '/' . $t) ? $t : $im) ?>" alt="Customer photo" width="84" height="84" loading="lazy" decoding="async"></a><?php endforeach; ?></div><?php endif; ?></article>
        <?php endforeach; if (!$reviews): ?><p class="muted">No reviews yet. Bought this? Tell others what you think.</p><?php endif; ?>
      </div>
      <form class="rv-form" id="rvForm" data-pid="<?= (int)$p['id'] ?>">
        <h3>Write a review</h3>
        <div class="rate-pick" role="radiogroup" aria-label="Your rating"><?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" name="rating" value="<?= $i ?>" id="r<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?>><label for="r<?= $i ?>" title="<?= $i ?> stars">★</label><?php endfor; ?></div>
        <label>Your name<input name="name" required maxlength="60"></label>
        <label>Mobile (not shown)<input name="phone" inputmode="tel" placeholder="01XXXXXXXXX"></label>
        <label>Your review<textarea name="body" required rows="3" maxlength="1000" placeholder="How was the colour, smell or feel?"></textarea></label>
        <div class="rv-up"><label class="rv-add"><input type="file" name="photos" accept="image/*" multiple hidden><span>📷 Add photos <small>(up to 3)</small></span></label><div class="rv-prev"></div></div>
        <input name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
        <p class="err" role="alert" hidden></p>
        <button class="btn block">Send review</button>
        <small class="muted">Reviews show after the shop checks them.</small>
      </form>
    </div>
  </section>
  <?php $sim = q('p.category_id=? AND p.id<>? AND ABS(p.price - ?) <= ?', [$p['category_id'], $p['id'], $p['price'], max(500, (int)($p['price'] * .6))], 'ABS(p.price - ' . (int)$p['price'] . ')', 8); if ($sim): ?>
  <section class="sec" id="similar"><?= section_head('Similar Products') ?><?= product_grid($sim, 'grid rail') ?></section>
  <?php endif; ?>
  <?php $seen = array_merge([(int)$p['id']], array_map(fn($x) => (int)$x['id'], $sim ?: [])); $mb = $p['brand'] !== '' ? array_values(array_filter(q('p.brand=? AND p.category_id=? AND p.id<>?', [$p['brand'], $p['category_id'], $p['id']], 'p.sold DESC', 16), fn($x) => !in_array((int)$x['id'], $seen, true))) : []; $mb = array_slice($mb, 0, 8); if (count($mb) < 3) $mb = []; if ($mb): ?>
  <section class="sec"><?= section_head('More from ' . $p['brand'], '', 'brand/' . $bsl) ?><?= product_grid($mb, 'grid rail') ?></section>
  <?php endif; ?>
  <?php $seen = array_merge($seen ?? [(int)$p['id']], array_map(fn($x) => (int)$x['id'], $mb ?: [])); $rel = $p['brand'] !== '' ? q('p.category_id=? AND p.id<>? AND p.brand<>?', [$p['category_id'], $p['id'], $p['brand']], 'p.sold DESC', 20) : q('p.category_id=? AND p.id<>?', [$p['category_id'], $p['id']], 'p.sold DESC', 20); $rel = array_slice(array_values(array_filter($rel, fn($x) => !in_array((int)$x['id'], $seen, true))), 0, 8); if ($rel): ?>
  <section class="sec"><?= section_head('More From ' . $p['cat_name'], '', 'c/' . $p['cat_slug']) ?><?= product_grid($rel, 'grid rail') ?></section>
  <?php endif; ?>
  <?php if ($sizes): $shoe = ctype_digit((string)$sizes[0]); ?>
  <div class="szg" id="szg" hidden onclick="if(event.target===this)this.hidden=true"><div class="szg-p" role="dialog" aria-label="Size guide"><button type="button" class="szg-x" onclick="this.closest('.szg').hidden=true" aria-label="Close"><?= icon('close', 20) ?></button>
    <h3>Size Guide</h3>
    <?php if ($shoe): ?>
    <table><tr><th>EU</th><th>UK</th><th>Foot length (cm)</th></tr><?php foreach ([36 => [3, 23], 37 => [4, 23.7], 38 => [5, 24.3], 39 => [6, 25], 40 => [6.5, 25.7], 41 => [7.5, 26.3], 42 => [8, 27], 43 => [9, 27.7], 44 => [10, 28.3], 45 => [11, 29]] as $eu => [$uk, $cm]): ?><tr><td><?= $eu ?></td><td><?= $uk ?></td><td><?= $cm ?></td></tr><?php endforeach; ?></table>
    <?php else: ?>
    <table><tr><th>Size</th><th>Chest (in)</th><th>Waist (in)</th><th>Hip (in)</th></tr><?php foreach (['XS' => [32, 26, 35], 'S' => [34, 28, 37], 'M' => [36, 30, 39], 'L' => [38, 32, 41], 'XL' => [40, 34, 43], 'XXL' => [42, 36, 45]] as $z => [$c1, $c2, $c3]): ?><tr><td><?= $z ?></td><td><?= $c1 ?></td><td><?= $c2 ?></td><td><?= $c3 ?></td></tr><?php endforeach; ?></table>
    <?php endif; ?>
    <small>Measurements are approximate. Not sure? Call us and we will help you pick.</small>
  </div></div>
  <?php endif; ?>
</div>
<div class="sticky-buy only-m"><div><b><?= money($p['price']) ?></b><?php if ($off): ?><s><?= money($p['old_price']) ?></s><?php endif; ?></div><?php if (!$out): ?><button class="btn ghost" data-add-pdp>Add to bag</button><button class="btn" data-buy-now>Buy now</button><?php else: ?><button class="btn" disabled>Sold out</button><?php endif; ?></div>
<script>window.LLP={id:'<?= (int)$p['id'] ?>',name:<?= json_encode($p['name']) ?>,price:<?= (int)$p['price'] ?>};try{window.fbq&&fbq('track','ViewContent',{content_ids:[LLP.id],content_type:'product',content_name:LLP.name,value:LLP.price,currency:'BDT'})}catch(e){}</script>
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@graph' => [array_filter(['@type' => 'Product', 'name' => $p['name'], 'url' => abs_url('p/' . $p['slug']), 'sku' => 'LL-' . $p['id'], 'image' => array_map(fn($i) => preg_match('~^https?://~', img_url($i)) ? img_url($i) : site_origin() . img_url($i), $imgs), 'description' => $p['short'] ?: mb_substr(strip_tags((string)$p['description']), 0, 300), 'category' => $p['cat_name'], 'brand' => ['@type' => 'Brand', 'name' => $p['brand'] ?: S('shop_name')], 'aggregateRating' => $rn ? ['@type' => 'AggregateRating', 'ratingValue' => $ravg, 'reviewCount' => $rn] : null, 'review' => $reviews ? array_map(fn($r) => ['@type' => 'Review', 'author' => ['@type' => 'Person', 'name' => $r['name']], 'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (int)$r['rating'], 'bestRating' => 5], 'reviewBody' => $r['body']], array_slice($reviews, 0, 5)) : null, 'offers' => ['@type' => 'Offer', 'url' => abs_url('p/' . $p['slug']), 'priceCurrency' => 'BDT', 'price' => (int)$p['price'], 'itemCondition' => 'https://schema.org/NewCondition', 'availability' => $out ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock', 'seller' => ['@type' => 'Organization', 'name' => S('shop_name')]]]), ['@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => abs_url()], ['@type' => 'ListItem', 'position' => 2, 'name' => $p['cat_name'], 'item' => abs_url('c/' . $p['cat_slug'])], ['@type' => 'ListItem', 'position' => 3, 'name' => $p['name']]]]]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <?php
    page_foot();
    break;

case 'cart':
    page_head('Shopping bag', '', '', 'cart');
    ?>
<div class="wrap page">
  <h1 class="pg-t">Shopping bag</h1>
  <div class="cart-in" id="cartPage">
    <div class="cart-list" id="cartList"><p class="loading">Loading your bag...</p></div>
    <aside class="summary" id="cartSum" hidden>
      <h2>Order summary</h2>
      <div class="row"><span>Subtotal</span><b data-sub></b></div>
      <div class="row muted"><span>Delivery</span><span data-cdel>Added at checkout</span></div>
      <?php if ((int)S('free_over') > 0): ?><p class="free-note" data-free data-over="<?= (int)S('free_over') ?>"></p><?php endif; ?>
      <a class="btn block" href="<?= url('checkout') ?>">Checkout</a>
      <a class="link" href="<?= url('shop') ?>">Continue shopping</a>
      <div class="pdp-pay"><b><?= icon('card', 16) ?>Payment options</b><?= pay_badges() ?></div>
    </aside>
  </div>
</div>
    <?php
    page_foot();
    break;

case 'checkout':
    page_head('Checkout', '', '', 'cart');
    ?>
<div class="wrap page">
  <h1 class="pg-t">Checkout</h1>
  <div class="cart-in">
    <form class="co-form" id="coForm" novalidate data-in="<?= (int)S('delivery_in') ?>" data-out="<?= (int)S('delivery_out') ?>" data-free="<?= (int)S('free_over') ?>">
      <h2>Delivery details</h2>
      <label>Your name<input name="name" required autocomplete="name" placeholder="Full name"></label>
      <label>Mobile number<input name="phone" required inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX"></label>
      <div class="co-saved" id="coSaved" hidden><small>Your saved addresses</small><div></div></div>
      <div class="co-2"><label>District · জেলা<input name="district" required list="llDist" autocomplete="address-level1" placeholder="e.g. Dhaka"></label>
      <label>Thana / Upazila · থানা<input name="thana" required autocomplete="address-level2" placeholder="e.g. Mirpur"></label></div>
      <datalist id="llDist"><?php foreach (LL_DISTRICTS as $d): ?><option value="<?= e($d) ?>"><?php endforeach; ?></datalist>
      <label>Full address · পুরো ঠিকানা<textarea name="address" required rows="2" placeholder="House no, road no, area / village"></textarea></label>
      <fieldset class="area"><legend>Delivery area</legend>
        <label class="radio"><input type="radio" name="area" value="in" checked><span><b><?= e(S('delivery_in_label')) ?></b><small><?= money(S('delivery_in')) ?></small></span></label>
        <label class="radio"><input type="radio" name="area" value="out"><span><b><?= e(S('delivery_out_label')) ?></b><small><?= money(S('delivery_out')) ?></small></span></label>
      </fieldset>
      <label>Note (optional)<textarea name="note" rows="2" placeholder="Shade, gift wrap or delivery time"></textarea></label>
      <input name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
      <fieldset class="area paym"><legend>Payment</legend>
        <?php $pm = []; $online = false;
        if (S('online_on') === '1') { require_once __DIR__ . '/inc/pay.php'; $online = ll_ssl_ready(); }
        $man = array_values(array_filter(['bkash', 'nagad', 'rocket', 'upay'], fn($k) => S($k . '_on') === '1' && S($k . '_number') !== ''));
        $soon = !$online;
        if (S('cod_on') === '1') $pm[] = ['cod', 'Cash on Delivery', 'Pay in cash when the parcel reaches you.', 'cash', []];
        if ($online) {
            $pm[] = ['online', 'Credit / Debit Card', 'Visa, Mastercard, AMEX, local and international cards. You type the card on the bank\'s secure page.', 'card', ['visa', 'mc', 'amex']];
            $pm[] = ['online', 'Mobile Banking', 'bKash, Nagad, Rocket or Upay: type your number, get the code (OTP), confirm with your PIN. No Transaction ID needed.', 'phone', ['bkash', 'nagad', 'rocket', 'upay']];
        }
        foreach ($man as $k) $pm[] = [$k, PAYMENTS[$k] . ' Payment', 'Send Money to ' . S($k . '_number') . ' (' . S($k . '_type') . ') from your ' . PAYMENTS[$k] . ' app or *dial code, then type the Transaction ID below.', 'phone', [$k]];
        if (!$pm) $pm[] = ['cod', 'Cash on Delivery', 'Pay in cash when the parcel reaches you.', 'cash', []];
        if ($soon) $pm[] = ['online', 'Credit / Debit Card', 'Visa, Mastercard, AMEX, local and international cards. You type the card on the bank\'s secure page.', 'card', ['visa', 'mc', 'amex']];
        if ($soon && !$man) $pm[] = ['online', 'Mobile Banking', 'bKash, Nagad, Rocket or Upay.', 'phone', ['bkash', 'nagad', 'rocket', 'upay']];
        $first = true; foreach ($pm as [$k, $n, $d, $ic, $bd]): $off = $soon && $k === 'online'; ?>
        <label class="radio pmo<?= $off ? ' soon' : '' ?>"><input type="radio" name="payment" value="<?= $k ?>" <?= $first && !$off ? 'checked' : '' ?><?= $off ? ' disabled' : '' ?>><span class="pmo-in"><span class="pmo-h"><i class="pmo-ic"><?= icon($ic, 20) ?></i><b><?= e($n) ?><?= $off ? ' <em class="pmo-soon">Coming soon</em>' : '' ?></b><?= $bd ? pay_badges($bd) : '' ?></span><small><?= e($d) ?></small><?php if ($k === 'online' && $ic === 'card'): ?><span class="pmo-sec"><?= icon('shield', 14) ?>256-bit secure · card details never touch our website</span><?php endif; ?></span></label>
        <?php if (!$off) $first = false; endforeach; ?>
      </fieldset>
      <div class="trx" id="trxBox" hidden><p><?= e(S('pay_note')) ?></p><label>Transaction ID<input name="trx" autocomplete="off" placeholder="e.g. 8N7A6XK2LM"></label></div>
      <p class="err" id="coErr" role="alert" hidden></p>
      <button class="btn block" type="submit" id="coBtn">Confirm order</button>
    </form>
    <aside class="summary" id="coSum">
      <h2>Your order</h2>
      <div class="co-items" id="coItems"><p class="loading">Loading...</p></div>
      <div class="row"><span>Subtotal</span><b data-sub></b></div>
      <div class="row" data-disc-row hidden><span>Coupon <small data-disc-code></small></span><b data-disc></b></div>
      <div class="row"><span>Delivery</span><b data-del></b></div>
      <div class="row total"><span>Total</span><b data-total></b></div>
      <?php if (ll_coupons()): ?><div class="co-cp"><input id="cpIn" placeholder="Coupon code" autocomplete="off" maxlength="30"><button type="button" class="btn ghost" id="cpBtn">Apply</button><p id="cpMsg" hidden></p></div><?php endif; ?>
    </aside>
  </div>
</div>
    <?php
    page_foot();
    break;

case 'order':
    $st = db()->prepare('SELECT * FROM orders WHERE code=?'); $st->execute([$parts[1] ?? '']); $o = $st->fetch();
    if (!$o || substr($o['phone'], -4) !== (string)($_GET['ph'] ?? '')) { not_found(); break; }
    $items = json_decode($o['items'], true) ?: [];
    page_head('Order ' . $o['code'], '', '', '');
    $msg = "Hi, I placed order {$o['code']}.\nName: {$o['name']}\nTotal: " . money($o['total']);
    ?>
<div class="wrap page narrow">
  <div class="thanks">
    <span class="tick"><?= icon('check', 34) ?></span>
    <h1>Thank you, <?= e($o['name']) ?>!</h1>
    <p>Your order <b><?= e($o['code']) ?></b> is placed. We will call you on <b><?= e($o['phone']) ?></b> to confirm it soon.</p>
    <p class="status">Status: <b><?= e(ORDER_STATUS_EN[$o['status']] ?? $o['status']) ?></b></p>
    <?php if (($o['payment'] ?? '') === 'online'): $pf = (string)($_GET['pay'] ?? ''); ?>
    <?php if ((int)$o['paid'] === 1): ?><p class="pay-st ok"><?= icon('check', 18) ?> Payment received. Thank you!</p>
    <?php elseif ($o['status'] !== 'cancelled'): ?><p class="pay-st"><?= $pf === 'cancel' ? 'You cancelled the payment.' : ($pf === 'fail' ? 'The payment did not go through.' : 'This order is waiting for payment.') ?> Your order is saved.</p>
    <a class="btn" href="<?= url('pay/start/' . $o['code']) ?>?ph=<?= e(substr($o['phone'], -4)) ?>">Pay now <?= money($o['total']) ?></a><?php endif; ?>
    <?php endif; ?>
  </div>
  <?php require_once LL_ROOT . '/inc/courier.php'; $ctk = ll_courier_card($o); if ($ctk): ?><div class="summary track"><?= $ctk ?></div><?php endif; ?>
  <div class="summary">
    <?php foreach ($items as $it): ?>
    <div class="co-it"><img src="<?= e(img_small($it['img'] ?? '')) ?>" alt="" width="56" height="56"><div><b><?= e($it['name']) ?></b><small><?= $it['shade'] ? e($it['shade']) . ' · ' : '' ?>Qty <?= (int)$it['qty'] ?></small></div><span><?= money($it['qty'] * $it['price']) ?></span></div>
    <?php endforeach; ?>
    <?php $isum = array_sum(array_map(fn($i) => (int)$i['qty'] * (int)$i['price'], $items)); $cpo = max(0, $isum - (int)$o['subtotal']); preg_match('~Coupon (\S+) -~', (string)$o['note'], $cpm); ?>
    <div class="row"><span>Subtotal</span><b><?= money($cpo ? $isum : $o['subtotal']) ?></b></div>
    <?php if ($cpo): ?><div class="row"><span>Coupon<?= !empty($cpm[1]) ? ' ' . e($cpm[1]) : '' ?></span><b>−<?= money($cpo) ?></b></div><?php endif; ?>
    <div class="row"><span>Delivery</span><b><?= $o['delivery'] ? money($o['delivery']) : 'Free' ?></b></div>
    <div class="row total"><span>Total<?= ($o['payment'] ?? 'cod') === 'cod' ? ' (cash on delivery)' : (($o['payment'] ?? '') === 'online' ? ((int)$o['paid'] === 1 ? ' (paid online)' : ' (online payment)') : ' (' . e(ucfirst((string)$o['payment'])) . ')') ?></span><b><?= money($o['total']) ?></b></div>
    <p class="addr"><?= icon('pin', 17) ?><?= e($o['address']) ?></p>
  </div>
  <div class="thanks-act">
    <a class="btn" href="<?= url('track') ?>"><?= icon('truck', 20) ?>Track this order</a>
    <a class="btn ghost" href="<?= url('shop') ?>">Continue shopping</a>
  </div>
</div>
<script>try{localStorage.removeItem('ll_cart')}catch(e){}</script>
    <?php
    page_foot();
    break;

case 'login':
    $GLOBALS['ll_noindex'] = true;
    page_head('Login or Signup', '', '', 'login');
    ?>
<div class="wrap page nk-login">
  <div class="nk-login-c">
    <h1>Login <small>or</small> Signup</h1>
    <form id="llLogin" novalidate>
      <label class="nk-ph"><span>+880</span><input name="phone" inputmode="tel" autocomplete="tel" maxlength="14" placeholder="Mobile number" required></label>
      <p class="err" hidden>Please enter a valid 11 digit mobile number (01XXXXXXXXX).</p>
      <button class="btn block">Continue</button>
      <small data-lg-note>No password needed. We use your number for your orders and delivery calls.</small>
    </form>
    <form id="llOtp" novalidate hidden>
      <p class="nk-otp-t">We sent a 6 digit code by SMS to <b data-otp-ph></b> <button type="button" data-otp-back>Change</button></p>
      <input name="code" class="nk-otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="••••••" aria-label="6 digit code">
      <p class="err" hidden></p>
      <button class="btn block">Verify &amp; login</button>
      <button type="button" class="nk-resend" data-otp-resend disabled>Send the code again</button>
    </form>
    <div id="llMe" hidden>
      <p class="nk-me"><span data-me-hi>Hello!</span> <b data-me-ph></b> <button type="button" data-logout>Log out</button></p>
      <div class="nk-me-sec" data-me-prof hidden><h2>My details</h2><form class="nk-mini" data-prof-f><input name="name" placeholder="Your name" maxlength="80"><input name="email" type="email" placeholder="Email (optional)" maxlength="120"><button class="btn ghost">Save</button></form></div>
      <h2>My Orders</h2><div class="nk-orders" data-me-o></div>
      <div class="nk-me-sec" data-me-addr hidden><h2>Saved addresses</h2><div class="nk-addr" data-addr-l></div>
        <details class="nk-add"><summary>+ Add an address</summary><form class="nk-mini" data-addr-f><input name="label" placeholder="Label (Home, Office)" maxlength="30"><input name="name" placeholder="Receiver name" maxlength="80"><textarea name="address" rows="2" placeholder="House, road, area, city" maxlength="300"></textarea><label class="nk-area"><input type="radio" name="area" value="in" checked> Inside Dhaka</label><label class="nk-area"><input type="radio" name="area" value="out"> Outside Dhaka</label><p class="err" hidden></p><button class="btn ghost">Save address</button></form></details></div>
      <div class="nk-me-l"><a href="<?= url('wishlist') ?>"><?= icon('heart', 18) ?>My Wishlist</a><a href="<?= url('track') ?>"><?= icon('truck', 18) ?>Track an order</a><a href="<?= url('shop') ?>"><?= icon('bag', 18) ?>Continue shopping</a></div>
    </div>
  </div>
</div>
    <?php
    page_foot();
    break;

case 'track':
    $o = null; $err = '';
    if (isset($_GET['code'])) {
        $st = db()->prepare('SELECT * FROM orders WHERE code=?'); $st->execute([strtoupper(trim((string)$_GET['code']))]); $o = $st->fetch();
        if (!$o || $o['phone'] !== norm_phone((string)($_GET['phone'] ?? ''))) { $o = null; $err = 'We could not find that order. Please check the order code and mobile number.'; }
    }
    page_head('Track order', '', '', '');
    ?>
<div class="wrap page narrow">
  <h1 class="pg-t">Track your order</h1>
  <form class="co-form" method="get">
    <label>Order code<input name="code" required placeholder="LL..." value="<?= e($_GET['code'] ?? '') ?>"></label>
    <label>Mobile number<input name="phone" required inputmode="tel" placeholder="01XXXXXXXXX" value="<?= e($_GET['phone'] ?? '') ?>"></label>
    <?php if ($err): ?><p class="err"><?= e($err) ?></p><?php endif; ?>
    <button class="btn block">Track</button>
  </form>
  <?php if ($o): $steps = ['new', 'confirmed', 'shipped', 'delivered']; $at = array_search($o['status'], $steps, true); ?>
  <div class="summary track">
    <h2>Order <?= e($o['code']) ?></h2>
    <?php if ($at === false): ?><p class="status">Status: <b><?= e(ORDER_STATUS_EN[$o['status']] ?? $o['status']) ?></b></p>
    <?php else: ?><ol class="steps"><?php foreach ($steps as $i => $s): ?><li class="<?= $i <= $at ? 'done' : '' ?>"><?= e(ORDER_STATUS_EN[$s]) ?></li><?php endforeach; ?></ol><?php endif; ?>
    <?php require_once LL_ROOT . '/inc/courier.php'; echo ll_courier_card($o); ?>
    <div class="row total"><span>Total</span><b><?= money($o['total']) ?></b></div>
  </div>
  <?php endif; ?>
</div>
    <?php
    page_foot();
    break;

case 'wishlist':
    page_head('Wishlist', '', '', 'wishlist');
    ?>
<div class="wrap page">
  <h1 class="pg-t">My wishlist</h1>
  <div id="wishList"><p class="loading">Loading...</p></div>
</div>
    <?php
    page_foot();
    break;

case 'privacy':
    page_head('Privacy policy', '', '', '');
    $ph = has_phone() ? S('phone') : ''; $em = S('email');
    ?>
<div class="wrap page narrow prose">
  <h1 class="pg-t">Privacy policy</h1>
  <p class="lead">This policy explains what <?= e(S('shop_name')) ?> collects when you use our website (<?= e(preg_replace('~^https?://~', '', site_origin())) ?>) or our Android app, and how we use it. The app shows the same website, so this one policy covers both.</p>
  <h2>What we collect</h2>
  <ul><li><b>When you order:</b> your name, mobile number, delivery address, an optional note, the products you buy and the payment method. For bKash, Nagad, Rocket or Upay you may also type the transaction ID.</li>
  <li><b>When you log in:</b> your mobile number (we send a one-time code by SMS). You may add your name, email and saved addresses.</li>
  <li><b>On your device:</b> your bag, wishlist, recently viewed items and currency choice are kept in your own browser or app storage so they stay when you come back.</li>
  <li><b>Basic visit data:</b> pages visited and the device type, to keep the shop fast and safe. If turned on, Facebook Pixel and Google Analytics count visits and purchases for our ads.</li></ul>
  <h2>What we never collect</h2>
  <p>We never ask for or store your card number, card PIN, CVC or mobile banking PIN. Card and online payments happen on the secure page of the payment company (SSLCommerz or the wallet), not on our website.</p>
  <h2>How we use it</h2>
  <p>Only to confirm and deliver your order, call or SMS you about it, give your parcel to the courier, help you when you ask, and improve the shop. We do not sell or rent your information to anyone. We share only what is needed with the courier (name, phone, address, amount to collect) and the payment company.</p>
  <h2>How long we keep it</h2>
  <p>Order records are kept for accounts and returns. You can ask us to delete your account and personal data at any time, and we will do it within 7 days, except what the law asks us to keep.</p>
  <h2>Your choices</h2>
  <p>You can clear the bag and wishlist from your browser or app settings, log out at any time, and ask for a copy, a correction or deletion of your data.</p>
  <h2>Children</h2>
  <p>The shop is for adults. Children should shop with a parent or guardian.</p>
  <h2>Contact us</h2>
  <p>For any privacy question or a delete request<?= $ph !== '' ? ', call <a href="tel:' . e(norm_phone($ph)) . '">' . e($ph) . '</a>' : '' ?><?= $em !== '' ? ($ph !== '' ? ' or email' : ', email') . ' <a href="mailto:' . e($em) . '">' . e($em) . '</a>' : '' ?><?= $ph === '' && $em === '' ? ', use our <a href="' . url('contact') . '">contact page</a>' : '' ?>.</p>
  <p class="mu">Last updated: 6 December 2026.</p>
</div>
    <?php
    page_foot();
    break;

case 'about':
    page_head('About us', '', '', '');
    ?>
<div class="wrap page narrow prose">
  <h1 class="pg-t">About <?= e(S('shop_name')) ?></h1>
  <p class="lead"><?= e(S('about')) ?></p>
  <h2 id="delivery">Delivery &amp; payment</h2>
  <p><?= e(S('delivery_in_label')) ?>: <?= money(S('delivery_in')) ?> (1 to 2 days). <?= e(S('delivery_out_label')) ?>: <?= money(S('delivery_out')) ?> (2 to 4 days).<?= (int)S('free_over') > 0 ? ' Orders over ' . money(S('free_over')) . ' get free delivery.' : '' ?></p>
  <p>You pay cash to the delivery person when you receive your parcel. We call every customer to confirm the order before we send it.</p>
  <h2 id="exchange">Exchange policy</h2>
  <p>Please check your parcel in front of the delivery person. If a product is damaged, leaking or not what you ordered, tell us the same day and we will replace it. For hygiene reasons, opened or used beauty products cannot be returned.</p>
  <h2>Original products</h2>
  <p>We only sell sealed, original products. Each order is checked by hand and packed with care.</p>
</div>
    <?php
    page_foot();
    break;

case 'sell':
    page_head('Sell on ' . S('shop_name'), 'Bring your brand to shoppers all over Bangladesh and abroad. Apply in two minutes.', '', '');
    ?>
<div class="sell">
  <section class="sell-hero"><div class="wrap"><div><small>Partner with us</small><h1>Sell on <?= e(S('shop_name')) ?></h1><p>Bring your brand to thousands of shoppers who come to us for fashion, beauty and home. We handle the website, payment and delivery. You focus on great products.</p><a class="btn" href="#apply">Apply now</a></div>
    <ul><li><b><?= number_format(count(ll_brands())) ?>+</b><small>Brands</small></li><li><b>64</b><small>Districts we deliver to</small></li><li><b>0 ৳</b><small>To join</small></li></ul></div></section>
  <div class="wrap">
    <section class="sell-why"><h2>Why sell with us</h2><div>
      <?php foreach ([['user', 'Reach more buyers', 'Your products sit next to the brands shoppers already love, on phone and computer.'], ['truck', 'We deliver', 'Pickup from your place and cash-on-delivery to all 64 districts.'], ['cash', 'Paid on time', 'Your money every week, with a clear statement for every order.'], ['spark', 'Grow with data', 'See what sells, join our sale events and get featured in banners.']] as [$i, $t, $d]): ?>
      <div><span><?= icon($i, 26) ?></span><b><?= $t ?></b><p><?= $d ?></p></div>
      <?php endforeach; ?></div></section>
    <section class="sell-steps"><h2>How it works</h2><ol><li><b>Apply</b><small>Fill the short form below.</small></li><li><b>Talk to us</b><small>Our team calls you within 2 working days.</small></li><li><b>List products</b><small>Send photos and prices, or upload a sheet. We set up your brand page.</small></li><li><b>Start selling</b><small>Orders come in, we deliver, you get paid.</small></li></ol></section>
    <section class="sell-form" id="apply"><h2>Apply to sell</h2><p>Everything here stays private. We only use it to contact you.</p>
      <form id="sellF" novalidate>
        <div class="r2"><label>Brand or shop name *<input name="brand" required maxlength="80"></label><label>Your name *<input name="name" required maxlength="80"></label></div>
        <div class="r2"><label>Phone *<input name="phone" type="tel" required maxlength="20" placeholder="01XXXXXXXXX"></label><label>Email<input name="email" type="email" maxlength="120"></label></div>
        <div class="r2"><label>City<input name="city" maxlength="60" placeholder="Dhaka"></label><label>How many products?<select name="items"><option>1 to 20</option><option>21 to 100</option><option>101 to 500</option><option>500+</option></select></label></div>
        <fieldset><legend>What do you sell?</legend><?php foreach (['Women', 'Men', 'Kids', 'Footwear', 'Bags', 'Jewellery', 'Watches', 'Beauty', 'Home', 'Luxury'] as $c): ?><label class="ck"><input type="checkbox" name="cats" value="<?= $c ?>"><?= $c ?></label><?php endforeach; ?></fieldset>
        <label>Facebook page or website<input name="link" maxlength="300" placeholder="https://"></label>
        <label>Anything else?<textarea name="msg" rows="3" maxlength="1000"></textarea></label>
        <input name="web" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
        <p class="sell-msg" id="sellMsg" hidden></p>
        <button class="btn" type="submit">Send application</button>
      </form></section>
  </div>
</div>
    <?php
    page_foot();
    break;

case 'contact':
    page_head('Contact', '', '', '');
    ?>
<div class="wrap page narrow">
  <h1 class="pg-t">Contact us</h1>
  <div class="contact">
    <?php if (has_phone()): ?><a href="tel:<?= e(norm_phone(S('phone'))) ?>"><?= icon('phone', 26) ?><b>Call</b><span><?= e(S('phone')) ?></span></a><?php endif; ?>
    <?php if (wa_on()): ?><a href="<?= e(wa_link('Hi ' . S('shop_name'))) ?>" target="_blank" rel="noopener" class="wa"><?= icon('wa', 26) ?><b>WhatsApp</b><span>Chat with us</span></a><?php endif; ?>
    <?php if (S('facebook') !== ''): ?><a href="<?= e(S('facebook')) ?>" target="_blank" rel="noopener"><?= icon('fb', 26) ?><b>Facebook</b><span>Message our page</span></a><?php endif; ?>
    <?php foreach (['instagram' => ['ig', 'Instagram', 'Follow us'], 'tiktok' => ['tt', 'TikTok', 'Watch our videos'], 'youtube' => ['yt', 'YouTube', 'Subscribe']] as $sk => [$si, $sn, $ss]): if (S($sk) !== ''): ?><a href="<?= e(S($sk)) ?>" target="_blank" rel="noopener"><?= icon($si, 26) ?><b><?= $sn ?></b><span><?= $ss ?></span></a><?php endif; endforeach; ?>
    <?php if (S('email') !== ''): ?><a href="mailto:<?= e(S('email')) ?>"><?= icon('mail', 26) ?><b>Email</b><span><?= e(S('email')) ?></span></a><?php endif; ?>
    <div><?= icon('pin', 26) ?><b>Address</b><span><?= e(S('address')) ?></span></div>
  </div>
</div>
    <?php
    page_foot();
    break;

default:
    not_found();
}

function not_found(): void {
    http_response_code(404); $GLOBALS['ll_noindex'] = true;
    page_head('Page not found');
    echo '<div class="wrap page narrow"><div class="empty-box">' . icon('search', 40) . '<h1>Page not found</h1><p>The page you are looking for is not here.</p><a class="btn" href="' . url() . '">Go to home</a></div></div>';
    page_foot();
}
