<?php
/* v1.9.2: adds the big catalogue (inc/catalog.csv, ~1,400 products in every section, photos from Pexels)
   once. Runs only one time (setting v20_cat); products with the same SKU are never added twice. */
function ll_seed_catalog(PDO $pdo): int {
    $f = __DIR__ . '/catalog.csv'; if (!is_file($f) || !($fp = fopen($f, 'r'))) return 0;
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
