<?php
// Generates a large product catalogue CSV for admin "Import CSV".
// php tools/catalog-gen.php out.csv
mt_srand(2911);
$out = $argv[1] ?? 'catalog.csv';
$C = ['Black','White','Ivory','Beige','Navy','Maroon','Emerald','Olive','Rust','Mustard','Blush Pink','Lilac','Sky Blue','Teal','Charcoal','Wine','Coral','Mint','Camel','Grey'];
$SZ = 'XS, S, M, L, XL'; $SZM = 'S, M, L, XL, XXL'; $SZK = '2-3 Y, 4-5 Y, 6-7 Y, 8-9 Y, 10-11 Y';
$FW = '36, 37, 38, 39, 40, 41'; $FWM = '39, 40, 41, 42, 43, 44';
// cat => [ [type, brands[], min, max, sizes, materials[], occasions[], patterns[], short, men?], ... ], count per type
$T = [
'ethnic' => [
 ['Cotton Saree', ['Aarong','Kay Kraft','Rang Bangladesh','Anjan\'s','Jatra'], 1890, 4890, '', ['Cotton'], ['Festive','Casual'], ['Woven','Printed','Solid']],
 ['Jamdani Saree', ['Aarong','Kay Kraft','Tangail Tanti','Rang Bangladesh'], 6900, 24900, '', ['Cotton','Silk'], ['Wedding','Festive'], ['Woven']],
 ['Katan Silk Saree', ['Aarong','Sara Lifestyle','Biswa Rang'], 8900, 32900, '', ['Silk'], ['Wedding','Party'], ['Woven','Zari']],
 ['Three Piece Set', ['Sara Lifestyle','Yellow','Ecstasy','Infinity','Le Reve','Cats Eye'], 1990, 5490, $SZ, ['Cotton','Lawn','Georgette'], ['Casual','Festive'], ['Printed','Embroidered']],
 ['Embroidered Kurti', ['Aarong','Yellow','Le Reve','Sailor','Biba','W for Woman'], 1290, 3490, $SZ, ['Cotton','Rayon'], ['Casual','Work'], ['Embroidered','Solid']],
 ['Anarkali Gown', ['Biba','Le Reve','Sara Lifestyle','Global Desi'], 3990, 9990, $SZ, ['Georgette','Silk'], ['Party','Festive'], ['Embroidered']],
 ['Lehenga Set', ['Loom & Lustre','Biba','Sara Lifestyle'], 8900, 26900, $SZ, ['Silk','Velvet'], ['Wedding'], ['Embroidered','Zari']],
 ['Palazzo Set', ['Yellow','Ecstasy','Infinity','Fabindia'], 1690, 3990, $SZ, ['Cotton','Rayon'], ['Casual'], ['Printed']],
],
'westernwear' => [
 ['Midi Dress', ['Zara','H&M','Mango','Yellow','Forever 21','Only'], 2490, 6990, $SZ, ['Viscose','Cotton'], ['Party','Casual'], ['Solid','Floral']],
 ['Shirt Dress', ['Zara','Mango','H&M','Vero Moda'], 2290, 5490, $SZ, ['Cotton','Linen'], ['Work','Casual'], ['Solid','Striped']],
 ['Wide Leg Jeans', ['Levi\'s','Zara','H&M','Lee','Wrangler'], 2490, 5990, '26, 28, 30, 32, 34', ['Denim'], ['Casual'], ['Solid']],
 ['Crop Top', ['H&M','Forever 21','Only','Zara'], 890, 1990, $SZ, ['Cotton','Rib Knit'], ['Casual'], ['Solid']],
 ['Satin Blouse', ['Mango','Zara','Vero Moda','Marks & Spencer'], 1990, 4490, $SZ, ['Satin'], ['Work','Party'], ['Solid']],
 ['Tailored Blazer', ['Zara','Mango','Marks & Spencer','H&M'], 4490, 9990, $SZ, ['Poly Blend','Wool Blend'], ['Work'], ['Solid','Checked']],
 ['Knit Cardigan', ['H&M','Marks & Spencer','Uniqlo','Zara'], 1990, 4990, $SZ, ['Knit','Wool Blend'], ['Casual'], ['Solid','Cable Knit']],
 ['Pleated Skirt', ['Zara','H&M','Mango','Only'], 1690, 3990, $SZ, ['Poly Blend'], ['Work','Party'], ['Solid']],
],
'men' => [
 ['Cotton Panjabi', ['Aarong','Richman','Infinity Mega Mall','Ecstasy','Sailor','Yellow'], 1690, 4990, $SZM, ['Cotton'], ['Festive','Casual'], ['Solid','Embroidered']],
 ['Silk Panjabi', ['Aarong','Richman','Le Reve','Manyavar'], 3490, 9990, $SZM, ['Silk'], ['Wedding','Festive'], ['Embroidered']],
 ['Oxford Shirt', ['Richman','Ecstasy','Easy','Tommy Hilfiger','Marks & Spencer'], 1490, 4990, $SZM, ['Cotton'], ['Work'], ['Solid','Striped']],
 ['Polo T-Shirt', ['Easy','Tommy Hilfiger','Lacoste','Ralph Lauren','Yellow','Twelve'], 990, 6990, $SZM, ['Pique Cotton'], ['Casual'], ['Solid']],
 ['Slim Fit Chinos', ['Richman','Ecstasy','Dockers','Zara Man','H&M'], 1690, 4490, '30, 32, 34, 36, 38', ['Cotton Twill'], ['Work','Casual'], ['Solid']],
 ['Slim Jeans', ['Levi\'s','Wrangler','Lee','Diesel','Easy'], 2190, 7990, '30, 32, 34, 36, 38', ['Denim'], ['Casual'], ['Solid']],
 ['Two Piece Suit', ['Richman','Raymond','Ecstasy','Zara Man'], 12900, 29900, '38, 40, 42, 44', ['Wool Blend'], ['Wedding','Work'], ['Solid','Checked']],
 ['Bomber Jacket', ['Zara Man','H&M','Easy','Twelve','Jack & Jones'], 2990, 7990, $SZM, ['Nylon','Poly Blend'], ['Casual'], ['Solid']],
],
'kids' => [
 ['Party Frock', ['Sailor','Aarong','Le Reve','Mothercare','Carter\'s'], 1190, 3490, $SZK, ['Net','Cotton'], ['Party'], ['Embellished','Floral']],
 ['Boys Panjabi Set', ['Aarong','Sailor','Richman','Ecstasy'], 990, 2490, $SZK, ['Cotton'], ['Festive'], ['Embroidered']],
 ['Graphic T-Shirt', ['H&M Kids','Zara Kids','Carter\'s','Sailor','Gap Kids'], 490, 1290, $SZK, ['Cotton'], ['Casual'], ['Graphic']],
 ['Denim Dungaree', ['H&M Kids','Gap Kids','Zara Kids','Mothercare'], 1290, 2990, $SZK, ['Denim'], ['Casual'], ['Solid']],
 ['Pyjama Set', ['Carter\'s','Mothercare','H&M Kids','Sailor'], 690, 1690, $SZK, ['Cotton'], ['Nightwear'], ['Printed']],
 ['Kids Sneakers', ['Bata','Nike Kids','Adidas Kids','Puma Kids','Skechers'], 1290, 4990, '28, 29, 30, 31, 32, 33', ['Mesh','Canvas'], ['Casual','Sports'], ['Solid']],
],
'footwear' => [
 ['Block Heel Sandals', ['Bata','Apex','Aldo','Charles & Keith','Lotto'], 1490, 5990, $FW, ['Faux Leather'], ['Party','Work'], ['Solid']],
 ['Flat Sandals', ['Bata','Apex','Jennys','Bay'], 790, 2490, $FW, ['Faux Leather'], ['Casual'], ['Solid','Embellished']],
 ['Ballet Flats', ['Charles & Keith','Aldo','Bata','Zara'], 1690, 4990, $FW, ['Faux Leather','Suede'], ['Work'], ['Solid']],
 ['Stiletto Pumps', ['Aldo','Charles & Keith','Steve Madden','Nine West'], 3990, 9990, $FW, ['Leather','Patent'], ['Party'], ['Solid']],
 ['Leather Loafers', ['Apex','Bata','Hush Puppies','Clarks','Lotto'], 2990, 8990, $FWM, ['Leather'], ['Work'], ['Solid'], true],
 ['Formal Oxford Shoes', ['Apex','Bata','Clarks','Hush Puppies'], 3490, 9990, $FWM, ['Leather'], ['Work','Wedding'], ['Solid'], true],
 ['Leather Sandals', ['Apex','Bata','Bay','Lotto'], 1290, 3490, $FWM, ['Leather'], ['Casual'], ['Solid'], true],
],
'sneakers' => [
 ['Running Shoes', ['Nike','Adidas','Puma','Asics','New Balance','Skechers'], 5990, 16990, $FWM, ['Mesh'], ['Sports'], ['Solid']],
 ['Court Sneakers', ['Nike','Adidas','Puma','Reebok','Converse'], 4990, 12990, $FW, ['Leather','Canvas'], ['Casual'], ['Solid']],
 ['Canvas Sneakers', ['Converse','Vans','Bata','Lotto'], 1990, 6490, $FW, ['Canvas'], ['Casual'], ['Solid']],
 ['Chunky Sneakers', ['Fila','Skechers','Puma','New Balance'], 5490, 13990, $FW, ['Mesh','Leather'], ['Casual'], ['Colour Block']],
],
'bags' => [
 ['Tote Bag', ['Charles & Keith','Aldo','Lavie','Baggit','Aarong','Mango'], 1990, 6990, '', ['Faux Leather','Jute'], ['Work','Casual'], ['Solid']],
 ['Sling Bag', ['Charles & Keith','Aldo','Lavie','Caprese','Zara'], 1490, 5490, '', ['Faux Leather'], ['Casual'], ['Solid','Quilted']],
 ['Evening Clutch', ['Charles & Keith','Aldo','Kay Kraft','Lavie'], 1290, 4990, '', ['Satin','Faux Leather'], ['Party','Wedding'], ['Embellished']],
 ['Backpack', ['Lavie','Wildcraft','American Tourister','Skybags','Bata'], 1690, 5990, '', ['Nylon','Faux Leather'], ['Travel','Casual'], ['Solid']],
 ['Laptop Bag', ['American Tourister','Samsonite','Wildcraft','Apex'], 2990, 8990, '', ['Nylon','Leather'], ['Work'], ['Solid'], true],
 ['Leather Wallet', ['Apex','Bata','Tommy Hilfiger','Fossil','Aarong'], 890, 4990, '', ['Leather'], ['Everyday'], ['Solid'], true],
],
'jewellery' => [
 ['Jhumka Earrings', ['Aarong','Kay Kraft','Loom & Lustre','Rang Bangladesh'], 490, 2490, '', ['Oxidised Silver','Brass'], ['Festive'], ['Traditional']],
 ['Statement Necklace', ['Swarovski','Accessorize','Loom & Lustre','Kay Kraft'], 1290, 8990, '', ['Alloy','Crystal'], ['Party'], ['Embellished']],
 ['Bangle Set', ['Aarong','Loom & Lustre','Kay Kraft'], 690, 3490, '2.4, 2.6, 2.8', ['Brass','Glass'], ['Wedding','Festive'], ['Traditional']],
 ['Pendant Necklace', ['Swarovski','Pandora','Accessorize','Loom & Lustre'], 1490, 9990, '', ['Sterling Silver','Crystal'], ['Everyday','Party'], ['Minimal']],
 ['Stud Earrings', ['Swarovski','Pandora','Accessorize'], 990, 6990, '', ['Sterling Silver','Crystal'], ['Everyday'], ['Minimal']],
 ['Charm Bracelet', ['Pandora','Swarovski','Accessorize'], 1990, 9990, '', ['Sterling Silver'], ['Everyday'], ['Minimal']],
],
'watches' => [
 ['Analog Watch', ['Casio','Fossil','Titan','Timex','Fastrack','Citizen'], 2490, 18990, '', ['Stainless Steel','Leather'], ['Everyday','Work'], ['Classic']],
 ['Chronograph Watch', ['Fossil','Citizen','Seiko','Casio Edifice','Tommy Hilfiger'], 8990, 29900, '', ['Stainless Steel'], ['Work'], ['Classic'], true],
 ['Digital Sports Watch', ['Casio G-Shock','Casio','Fastrack','Timex'], 1990, 14990, '', ['Resin'], ['Sports'], ['Sporty']],
 ['Smart Watch', ['Amazfit','Xiaomi','Samsung','Huawei','Noise'], 3990, 34900, '', ['Aluminium','Silicone'], ['Sports','Everyday'], ['Modern']],
],
'eyewear' => [
 ['Aviator Sunglasses', ['Ray-Ban','Fastrack','Vincent Chase','Carrera','Police'], 1490, 18990, '', ['Metal'], ['Travel'], ['Classic']],
 ['Cat Eye Sunglasses', ['Ray-Ban','Vincent Chase','Fastrack','Vogue Eyewear'], 1290, 14990, '', ['Acetate'], ['Travel','Party'], ['Classic']],
 ['Round Sunglasses', ['Ray-Ban','John Jacobs','Vincent Chase','Fastrack'], 1290, 15990, '', ['Metal','Acetate'], ['Casual'], ['Retro']],
 ['Wayfarer Sunglasses', ['Ray-Ban','Oakley','Fastrack','Vincent Chase'], 1290, 17990, '', ['Acetate'], ['Casual'], ['Classic']],
],
'activewear' => [
 ['Sports Bra', ['Nike','Adidas','Puma','Decathlon','Under Armour'], 1290, 4490, $SZ, ['Spandex'], ['Sports'], ['Solid']],
 ['Training Leggings', ['Nike','Adidas','Puma','Decathlon','Lululemon'], 1490, 7990, $SZ, ['Spandex'], ['Sports'], ['Solid']],
 ['Dri-Fit T-Shirt', ['Nike','Adidas','Puma','Under Armour','Decathlon'], 990, 3990, $SZM, ['Polyester'], ['Sports'], ['Solid']],
 ['Track Jacket', ['Adidas','Puma','Nike','Reebok'], 2990, 7990, $SZM, ['Polyester'], ['Sports'], ['Striped']],
 ['Yoga Mat', ['Decathlon','Reebok','Adidas','Boldfit'], 990, 4990, '', ['TPE'], ['Sports'], ['Solid']],
],
'home' => [
 ['Bed Sheet Set', ['Aarong','Otobi','Hatil','Yellow Home','Bombay Dyeing','Spaces'], 1690, 6990, 'Double, King', ['Cotton'], ['Home'], ['Printed','Solid']],
 ['Nakshi Kantha Throw', ['Aarong','Kay Kraft','Rang Bangladesh'], 2490, 8990, '', ['Cotton'], ['Home'], ['Embroidered']],
 ['Cushion Cover Set', ['Aarong','Otobi','Hatil','IKEA','H&M Home'], 690, 2490, '16x16, 18x18', ['Cotton','Velvet'], ['Home'], ['Printed','Embroidered']],
 ['Ceramic Dinner Set', ['Shinepukur','Monno','RFL','Corelle','Borosil'], 2990, 14990, '', ['Ceramic','Porcelain'], ['Home'], ['Floral','Solid']],
 ['Scented Candle', ['Bath & Body Works','Yankee Candle','H&M Home','Loom & Lustre'], 690, 3490, '', ['Soy Wax'], ['Home'], ['Minimal']],
 ['Bath Towel Set', ['Bombay Dyeing','Spaces','Yellow Home','Marks & Spencer'], 1290, 4490, '', ['Cotton'], ['Home'], ['Solid']],
 ['Table Lamp', ['Otobi','Hatil','IKEA','Philips'], 1990, 8990, '', ['Metal','Ceramic'], ['Home'], ['Minimal']],
 ['Wall Clock', ['Otobi','Hatil','Ajanta','IKEA'], 990, 4990, '', ['Wood','Metal'], ['Home'], ['Classic']],
],
'lips' => [
 ['Matte Lipstick', ['Maybelline','MAC','L\'Oréal Paris','Lakmé','Huda Beauty','NYX','Revlon'], 790, 3490, '', ['Cream'], ['Everyday','Party'], ['Solid']],
 ['Liquid Lipstick', ['Maybelline','Huda Beauty','NYX','Lakmé','Fenty Beauty'], 890, 3990, '', ['Liquid'], ['Party'], ['Solid']],
 ['Lip Gloss', ['Fenty Beauty','NYX','Maybelline','Essence','Huda Beauty'], 490, 3490, '', ['Gloss'], ['Everyday'], ['Shimmer']],
 ['Tinted Lip Balm', ['Nivea','Maybelline','The Body Shop','Burt\'s Bees','Vaseline'], 290, 1290, '', ['Balm'], ['Everyday'], ['Solid']],
],
'skincare' => [
 ['Vitamin C Serum', ['The Ordinary','Garnier','L\'Oréal Paris','Neutrogena','Some By Mi','Cosrx'], 890, 4490, '30 ml', ['Serum'], ['Everyday'], []],
 ['Gel Moisturiser', ['Neutrogena','Cetaphil','Simple','Clinique','Cerave'], 790, 4990, '50 ml', ['Gel'], ['Everyday'], []],
 ['Foaming Face Wash', ['Cetaphil','Cerave','Simple','Himalaya','Garnier','Neutrogena'], 390, 1990, '150 ml', ['Foam'], ['Everyday'], []],
 ['SPF 50 Sunscreen', ['La Roche-Posay','Neutrogena','Beauty of Joseon','Biore','Lakmé'], 690, 3990, '50 ml', ['Cream'], ['Everyday'], []],
 ['Sheet Mask Pack', ['Garnier','Innisfree','The Face Shop','Mediheal'], 390, 1490, '5 pcs', ['Sheet'], ['Everyday'], []],
 ['Night Cream', ['Olay','L\'Oréal Paris','Ponds','Nivea','Clinique'], 690, 5990, '50 g', ['Cream'], ['Everyday'], []],
],
'makeup' => [
 ['Liquid Foundation', ['Maybelline','L\'Oréal Paris','MAC','Huda Beauty','Fenty Beauty','Revlon'], 990, 5490, '30 ml', ['Liquid'], ['Everyday'], []],
 ['Compact Powder', ['Maybelline','Lakmé','MAC','Revlon','Rimmel'], 590, 3990, '9 g', ['Powder'], ['Everyday'], []],
 ['Kajal Pencil', ['Lakmé','Maybelline','Faces Canada','Sugar'], 290, 990, '', ['Pencil'], ['Everyday'], []],
 ['Volume Mascara', ['Maybelline','L\'Oréal Paris','Essence','Benefit'], 490, 3490, '', ['Liquid'], ['Everyday','Party'], []],
 ['Eyeshadow Palette', ['Huda Beauty','Maybelline','NYX','Anastasia Beverly Hills','Revolution'], 1290, 7990, '', ['Powder'], ['Party'], ['Shimmer']],
 ['Blush', ['MAC','Rare Beauty','NYX','Maybelline','Milani'], 690, 3990, '', ['Powder'], ['Everyday'], []],
 ['Makeup Brush Set', ['Real Techniques','Morphe','Sephora','Vega'], 990, 4990, '', ['Synthetic'], ['Everyday'], []],
],
'fragrance' => [
 ['Eau de Parfum', ['Dior','Chanel','Versace','Gucci','Calvin Klein','Hugo Boss','Armani'], 5990, 24900, '100 ml', ['EDP'], ['Party','Everyday'], []],
 ['Body Mist', ['Victoria\'s Secret','Bath & Body Works','The Body Shop','Fogg'], 690, 3490, '250 ml', ['Mist'], ['Everyday'], []],
 ['Attar Oil', ['Ajmal','Al Haramain','Swiss Arabian','Rasasi'], 890, 4990, '12 ml', ['Oil'], ['Festive'], []],
 ['Deodorant', ['Nivea','Axe','Fogg','Adidas','Dove'], 290, 990, '150 ml', ['Spray'], ['Everyday'], []],
],
'nails' => [
 ['Nail Polish', ['Maybelline','Essie','OPI','Lakmé','Sally Hansen','Colorbar'], 290, 1990, '10 ml', ['Lacquer'], ['Everyday'], []],
 ['Gel Nail Kit', ['Sally Hansen','OPI','Essie'], 1490, 4990, '', ['Gel'], ['Party'], []],
 ['Nail Care Set', ['Vega','The Body Shop','Sally Hansen'], 590, 2490, '', ['Tools'], ['Everyday'], []],
],
'body' => [
 ['Argan Shampoo', ['L\'Oréal Paris','Dove','Tresemmé','Pantene','Head & Shoulders','Sunsilk'], 390, 1990, '340 ml', ['Liquid'], ['Everyday'], []],
 ['Hair Conditioner', ['Dove','Tresemmé','Pantene','L\'Oréal Paris'], 390, 1690, '340 ml', ['Cream'], ['Everyday'], []],
 ['Hair Oil', ['Parachute','Dabur','Bajaj','Himalaya','Kesh King'], 190, 990, '200 ml', ['Oil'], ['Everyday'], []],
 ['Body Lotion', ['Nivea','Vaseline','Dove','The Body Shop','Cetaphil'], 390, 2490, '400 ml', ['Lotion'], ['Everyday'], []],
 ['Shower Gel', ['Dove','The Body Shop','Nivea','Palmolive','Bath & Body Works'], 390, 2490, '250 ml', ['Gel'], ['Everyday'], []],
 ['Hair Dryer', ['Philips','Dyson','Panasonic','Remington'], 1990, 49900, '', ['Electronic'], ['Everyday'], []],
],
'lx-bags' => [
 ['Leather Shoulder Bag', ['Gucci','Prada','Coach','Michael Kors','Kate Spade','Furla'], 24900, 249000, '', ['Leather'], ['Party','Work'], ['Solid','Monogram']],
 ['Top Handle Bag', ['Coach','Michael Kors','Prada','Furla','Tory Burch'], 22900, 199000, '', ['Leather'], ['Work'], ['Solid']],
 ['Designer Crossbody', ['Gucci','Coach','Kate Spade','Tory Burch'], 18900, 149000, '', ['Leather'], ['Casual'], ['Solid','Quilted']],
],
'lx-jewellery' => [
 ['Diamond Pendant', ['Swarovski','Tiffany & Co.','Pandora','Diamond World'], 14900, 189000, '', ['18K Gold','Sterling Silver'], ['Wedding','Party'], ['Minimal']],
 ['Gold Bangle', ['Diamond World','Amin Jewellers','Venus Jewellers'], 39900, 249000, '2.4, 2.6', ['22K Gold'], ['Wedding'], ['Traditional']],
 ['Pearl Necklace', ['Mikimoto','Swarovski','Diamond World'], 19900, 149000, '', ['Pearl'], ['Wedding','Party'], ['Classic']],
],
'lx-watches' => [
 ['Automatic Watch', ['Tissot','Seiko','Longines','Rado','Omega'], 39900, 499000, '', ['Stainless Steel'], ['Work'], ['Classic']],
 ['Ladies Dress Watch', ['Rado','Tissot','Michael Kors','Longines'], 24900, 299000, '', ['Ceramic','Gold Tone'], ['Party'], ['Classic']],
],
'lx-bridal' => [
 ['Bridal Benarasi', ['Aarong','Sabyasachi','Loom & Lustre Luxe','Biswa Rang'], 24900, 149000, '', ['Silk'], ['Wedding'], ['Zari']],
 ['Bridal Lehenga', ['Sabyasachi','Manish Malhotra','Loom & Lustre Luxe'], 59900, 399000, $SZ, ['Silk','Velvet'], ['Wedding'], ['Embroidered']],
 ['Groom Sherwani', ['Manyavar','Loom & Lustre Luxe','Richman'], 24900, 149000, '38, 40, 42, 44', ['Silk'], ['Wedding'], ['Embroidered'], true],
],
'lx-gowns' => [
 ['Sequin Evening Gown', ['Loom & Lustre Luxe','Self-Portrait','Zuhair Murad'], 24900, 199000, $SZ, ['Sequin','Tulle'], ['Party'], ['Embellished']],
 ['Satin Slip Gown', ['Loom & Lustre Luxe','Self-Portrait','Reformation'], 14900, 89900, $SZ, ['Satin'], ['Party'], ['Solid']],
],
'lx-heels' => [
 ['Designer Pumps', ['Jimmy Choo','Christian Louboutin','Steve Madden','Stuart Weitzman'], 19900, 129000, $FW, ['Leather','Suede'], ['Party','Wedding'], ['Solid']],
 ['Strappy Heels', ['Jimmy Choo','Stuart Weitzman','Charles & Keith'], 14900, 99900, $FW, ['Leather'], ['Party'], ['Embellished']],
],
'lx-eyewear' => [
 ['Designer Sunglasses', ['Gucci','Prada','Dior','Tom Ford','Versace','Ray-Ban'], 14900, 69900, '', ['Acetate','Metal'], ['Travel','Party'], ['Classic']],
],
];
$PER = ['lx-bags'=>14,'lx-jewellery'=>14,'lx-watches'=>14,'lx-bridal'=>12,'lx-gowns'=>16,'lx-heels'=>14,'lx-eyewear'=>24];
$noColour = ['skincare','fragrance','body','makeup'];
$adj = ['Classic','Signature','Essential','Premium','Everyday','Studio','Heritage','Luxe','Modern','Soft','Urban','Royal'];
// photo IDs (Pexels, free licence) per product type: "Type: id,id,..." lines
$PX = [];
foreach (@file($argv[2] ?? __DIR__ . '/catalog-photos.txt') ?: [] as $ln) if (preg_match('~^([^:]+):\s*([\d,]+)~', $ln, $m)) $PX[trim($m[1])] = array_values(array_unique(array_filter(explode(',', $m[2]))));
// types with no own photos borrow a close type's photos (from the other end of its list)
$ALIAS = ['Analog Watch' => 'Automatic Watch', 'Chronograph Watch' => 'Digital Sports Watch', 'Block Heel Sandals' => 'Strappy Heels', 'Leather Sandals' => 'Flat Sandals', 'Leather Loafers' => 'Formal Oxford Shoes', 'Boys Panjabi Set' => 'Cotton Panjabi', 'Silk Panjabi' => 'Cotton Panjabi'];
$pxUrl = fn($id) => 'https://images.pexels.com/photos/' . $id . '/pexels-photo-' . $id . '.jpeg?auto=compress&cs=tinysrgb&w=700&h=875&fit=crop';
$fp = fopen($out, 'w');
fputcsv($fp, ['sku','name','category','brand','price','mrp','stock','sizes','colours','material','occasion','pattern','images','short','description','tags']);
$n = 0; $seen = [];
$round = fn($v) => (int)(round($v / 100) * 100 - 10);
foreach ($T as $cat => $types) {
    foreach ($types as $t) {
        [$type, $brands, $lo, $hi, $sizes, $mats, $occs, $pats] = $t; $men = $t[8] ?? false;
        $ids = $PX[$type] ?? (isset($ALIAS[$type]) ? array_reverse($PX[$ALIAS[$type]] ?? []) : []);
        if (count($ids) < 3) { fwrite(STDERR, "skip (no photos): $type\n"); continue; }
        $k = $PER[$cat] ?? 12;
        for ($i = 0; $i < $k; $i++) {
            $brand = $brands[$i % count($brands)];
            $col = '';   // no colour in names: the photo decides the colour
            $mat = $mats[mt_rand(0, count($mats) - 1)]; $pat = $pats ? $pats[mt_rand(0, count($pats) - 1)] : '';
            $name = trim(($col ?: $adj[mt_rand(0, count($adj) - 1)]) . ' ' . ($pat && !in_array($pat, ['Solid','Classic','Minimal','Modern'], true) && mt_rand(0,1) ? $pat . ' ' : '') . $type);
            if (isset($seen[$brand . $name])) $name = $adj[mt_rand(0, count($adj) - 1)] . ' ' . $name;
            if (isset($seen[$brand . $name])) continue; $seen[$brand . $name] = 1;
            $price = max(190, $round($lo + ($hi - $lo) * (mt_rand(0, 1000) / 1000) ** 1.6));
            $mrp = mt_rand(0, 2) ? $round($price * (1 + mt_rand(10, 45) / 100)) : 0;
            $occ = $occs[mt_rand(0, count($occs) - 1)];
            $short = $brand . ' ' . strtolower($type) . ($mat && stripos($type, $mat) === false ? ' in ' . strtolower($mat) : '') . ($col ? ', ' . strtolower($col) : '') . '.';
            $desc = $name . ' by ' . $brand . '. ' . ($mat && stripos($type, $mat) === false ? 'Made in ' . strtolower($mat) . '. ' : '') . 'Great for ' . strtolower($occ) . ' wear. Cash on delivery all over Bangladesh.';
            $tags = trim(($men ? '#men ' : '') . 'material:' . $mat . ' occasion:' . $occ . ($pat ? ' pattern:' . $pat : ''));
            $n++; $c = count($ids);
            $imgs = implode(' | ', array_map($pxUrl, [$ids[$i % $c], $ids[($i + 5) % $c], $ids[($i + 10) % $c]]));
            fputcsv($fp, ['LL' . strtoupper(substr(preg_replace('~[^a-z]~', '', $cat), 0, 3)) . str_pad((string)$n, 5, '0', STR_PAD_LEFT), $name, $cat, $brand, $price, $mrp, mt_rand(5, 60), $sizes, $col, $mat, $occ, $pat, $imgs, $short, $desc, $tags]);
        }
    }
}
fclose($fp);
fwrite(STDERR, "rows $n\n");
