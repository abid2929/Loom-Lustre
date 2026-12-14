<?php
/* v1.9.2: adds the big catalogue (inc/catalog.csv, ~1,400 products in every section, photos from Pexels)
   once. Runs only one time (setting v20_cat); products with the same SKU are never added twice. */
function ll_seed_catalog(PDO $pdo, string $file = 'catalog.csv'): int {
    $f = $file[0] === '/' ? $file : __DIR__ . '/' . $file; if (!is_file($f) || !($fp = fopen($f, 'r'))) return 0;
    $cats = []; foreach ($pdo->query('SELECT id, slug FROM categories') as $c) $cats[$c['slug']] = (int)$c['id'];
    $slugs = []; foreach ($pdo->query('SELECT slug FROM products') as $r) $slugs[$r['slug']] = 1;
    $have = []; foreach ($pdo->query("SELECT ext_id FROM products WHERE ext_id<>''") as $r) $have[$r['ext_id']] = 1;
    $ins = $pdo->prepare('INSERT INTO products (name,slug,category_id,brand,price,old_price,images,shades,size,sizes,stock,short,description,tags,ext_id,is_new,active,sort,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,0,1,50,?,?)');
    $head = fgetcsv($fp, 0, ',', '"', ''); $now = date('Y-m-d H:i:s'); $n = 0;
    $pdo->beginTransaction();
    while (($row = fgetcsv($fp, 0, ',', '"', '')) !== false) {
        if (count($row) !== count($head)) continue;
        $r = array_combine($head, $row);
        if (isset($have[$r['sku']]) || !isset($cats[$r['category']])) continue;
        $base = slugify($r['brand'] . ' ' . $r['name']) ?: 'item'; $s = $base; $i = 2; while (isset($slugs[$s])) $s = $base . '-' . $i++; $slugs[$s] = 1;
        $imgs = array_values(array_filter(array_map('trim', explode('|', $r['images']))));
        $tags = []; foreach (['material', 'occasion', 'pattern'] as $k) if ($r[$k] !== '') $tags[] = "$k:" . $r[$k];
        if (strpos($r['tags'], '#men') !== false) $tags[] = '#men';
        $old = (int)$r['mrp'] > (int)$r['price'] ? (int)$r['mrp'] : 0;
        $ins->execute([$r['name'], $s, $cats[$r['category']], $r['brand'], (int)$r['price'], $old, json_encode($imgs, JSON_UNESCAPED_SLASHES), $r['colours'], '', $r['sizes'], (int)$r['stock'], $r['short'], $r['description'], implode(', ', $tags), $r['sku'], $now, $now]);
        $n++;
    }
    $pdo->commit(); fclose($fp);
    return $n;
}

/* v2.0.11: Food department (snacks & gift food). Adds its 5 categories once, then the products from inc/food.csv. */
function ll_seed_food(PDO $pdo): int {
    $cats = [['Chocolates', 'chocolates', 'Bars, truffles and gift boxes'], ['Biscuits & Snacks', 'snacks', 'Cookies, chips and party mixes'], ['Tea & Coffee', 'tea-coffee', 'Loose tea, green tea and coffee beans'], ['Honey, Dates & Nuts', 'honey-nuts', 'Pure honey, Medjool dates and nuts'], ['Gift Hampers', 'gift-hampers', 'Baskets and boxes ready to gift']];
    $have = $pdo->prepare('SELECT 1 FROM categories WHERE slug=?'); $ins = $pdo->prepare('INSERT INTO categories(name,slug,tagline,image,sort) VALUES(?,?,?,?,?)');
    $sort = (int)$pdo->query('SELECT COALESCE(MAX(sort),0) FROM categories')->fetchColumn();
    foreach ($cats as [$n, $s, $t]) { $have->execute([$s]); if (!$have->fetchColumn()) $ins->execute([$n, $s, $t, '', ++$sort]); }
    $n = ll_seed_catalog($pdo, 'food.csv');
    // category photo = first photo of its first product
    foreach ($cats as [, $s]) { $im = $pdo->prepare("SELECT p.images FROM products p JOIN categories c ON c.id=p.category_id WHERE c.slug=? ORDER BY p.id LIMIT 1"); $im->execute([$s]); $a = json_decode((string)$im->fetchColumn(), true); if ($a) $pdo->prepare("UPDATE categories SET image=? WHERE slug=? AND image=''")->execute([$a[0], $s]); }
    return $n;
}

/* v2.0.18: owner's beauty product list, items 38 onward (1 to 37 he added himself in admin).
   Adds a "Health & Wellness" beauty category once; skips any product whose name the shop already has. */
function ll_seed_beauty2(PDO $pdo): int {
    $have = $pdo->prepare('SELECT 1 FROM categories WHERE slug=?'); $have->execute(['wellness']);
    if (!$have->fetchColumn()) { $sort = (int)$pdo->query('SELECT COALESCE(MAX(sort),0) FROM categories')->fetchColumn(); $pdo->prepare('INSERT INTO categories(name,slug,tagline,image,sort) VALUES(?,?,?,?,?)')->execute(['Health & Wellness', 'wellness', 'Supplements, omega 3 and daily care', 'assets/img/p/bp/bp115.webp', $sort + 1]); }
    // skip names the owner already typed in by hand
    $names = []; foreach ($pdo->query('SELECT LOWER(brand || " " || name) n, LOWER(name) m FROM products') as $r) { $names[preg_replace('~[^a-z0-9]+~', '', $r['n'])] = 1; $names[preg_replace('~[^a-z0-9]+~', '', $r['m'])] = 1; }
    $src = __DIR__ . '/beauty2.csv'; $tmp = (is_writable(__DIR__) ? __DIR__ : sys_get_temp_dir()) . '/beauty2-run.csv';
    if (!is_file($src) || !($in = fopen($src, 'r'))) return 0;
    if (!($out = @fopen($tmp, 'w'))) { fclose($in); return ll_seed_catalog($pdo, 'beauty2.csv'); }
    $head = fgetcsv($in, 0, ',', '"', ''); fputcsv($out, $head, ',', '"', '');
    while (($row = fgetcsv($in, 0, ',', '"', '')) !== false) { if (count($row) !== count($head)) continue; $r = array_combine($head, $row);
        $k1 = preg_replace('~[^a-z0-9]+~', '', strtolower($r['brand'] . ' ' . $r['name'] . ' ' . $r['sizes'])); $k2 = preg_replace('~[^a-z0-9]+~', '', strtolower($r['brand'] . ' ' . $r['name']));
        $k3 = preg_replace('~[^a-z0-9]+~', '', strtolower($r['name'] . ' ' . $r['sizes']));
        if (isset($names[$k1]) || isset($names[$k2]) || isset($names[$k3])) continue;
        fputcsv($out, $row, ',', '"', ''); }
    fclose($in); fclose($out);
    $n = ll_seed_catalog($pdo, $tmp); @unlink($tmp);
    $pdo->exec("UPDATE products SET is_new=1 WHERE ext_id LIKE 'LLBP%'");
    return $n;
}
