<?php
/* v2.0.17 Courier: Steadfast + Pathao. Book parcels from admin, read live status, and show it to the customer on Track order. */

function ll_sf(string $path, ?array $post = null): array {
    $base = rtrim(S('sf_base') ?: 'https://portal.packzy.com/api/v1', '/');
    if (S('steadfast_key') === '' || S('steadfast_secret') === '') return ['error' => 'Add your Steadfast API key and secret in Settings > Courier.'];
    [$code, $res] = http_call($post ? 'POST' : 'GET', $base . $path, ['Api-Key: ' . S('steadfast_key'), 'Secret-Key: ' . S('steadfast_secret'), 'Content-Type: application/json'], $post ? json_encode($post) : null, 15);
    $j = json_decode((string)$res, true);
    return is_array($j) ? $j : ['error' => 'Steadfast did not answer (' . ($code ?: 'no connection') . ')'];
}

function ll_pt_base(): string { return S('pt_sandbox') === '1' ? 'https://courier-api-sandbox.pathao.com' : 'https://api-hermes.pathao.com'; }
function ll_pt_ready(): bool { foreach (['pt_client_id', 'pt_client_secret', 'pt_user', 'pt_pass', 'pt_store'] as $k) if (S($k) === '') return false; return true; }
/** Pathao access token, cached in settings until it expires. */
function ll_pt_token(bool $fresh = false): string {
    if (!$fresh && S('pt_token') !== '' && (int)S('pt_token_exp') > time() + 120) return S('pt_token');
    [, $res] = http_call('POST', ll_pt_base() . '/aladdin/api/v1/issue-token', ['Content-Type: application/json', 'Accept: application/json'], json_encode(['client_id' => S('pt_client_id'), 'client_secret' => S('pt_client_secret'), 'grant_type' => 'password', 'username' => S('pt_user'), 'password' => S('pt_pass')]), 15);
    $j = json_decode((string)$res, true) ?: [];
    if (empty($j['access_token'])) return '';
    set_setting('pt_token', (string)$j['access_token']); set_setting('pt_token_exp', (string)(time() + (int)($j['expires_in'] ?? 3600)));
    return (string)$j['access_token'];
}
function ll_pt(string $method, string $path, ?array $post = null): array {
    if (!ll_pt_ready()) return ['error' => 'Add your Pathao client ID, secret, login email, password and store ID in Settings > Courier.'];
    for ($try = 0; $try < 2; $try++) {
        $tk = ll_pt_token($try > 0); if ($tk === '') return ['error' => 'Pathao login failed. Check the client ID, secret, email and password.'];
        [$code, $res] = http_call($method, ll_pt_base() . $path, ['Content-Type: application/json', 'Accept: application/json', 'Authorization: Bearer ' . $tk], $post ? json_encode($post) : null, 15);
        if ($code === 401) continue;
        $j = json_decode((string)$res, true);
        return is_array($j) ? $j + ['_code' => $code] : ['error' => 'Pathao did not answer (' . ($code ?: 'no connection') . ')'];
    }
    return ['error' => 'Pathao login failed.'];
}

/** Book a parcel. Returns [ok, courier_json|error]. */
function ll_courier_book(array $o, string $by): array {
    $cod = ((int)($o['paid'] ?? 0) || ($o['payment'] ?: 'cod') !== 'cod') ? 0 : (int)$o['total'];
    if ($by === 'pathao') {
        $r = ll_pt('POST', '/aladdin/api/v1/orders', ['store_id' => (int)S('pt_store'), 'merchant_order_id' => $o['code'], 'recipient_name' => $o['name'], 'recipient_phone' => norm_phone($o['phone']), 'recipient_address' => mb_substr($o['address'], 0, 220), 'delivery_type' => 48, 'item_type' => 2, 'item_quantity' => 1, 'item_weight' => 0.5, 'amount_to_collect' => $cod, 'special_instruction' => mb_substr((string)$o['note'], 0, 200), 'item_description' => 'Loom & Lustre order ' . $o['code']]);
        $d = $r['data'] ?? null;
        if (empty($d['consignment_id'])) { $m = $r['message'] ?? ($r['error'] ?? 'Pathao error'); if (!empty($r['errors'])) $m .= ': ' . json_encode($r['errors']); return [false, (string)$m]; }
        return [true, ['by' => 'pathao', 'cid' => (string)$d['consignment_id'], 'code' => (string)$d['consignment_id'], 'st' => (string)($d['order_status'] ?? 'Pending'), 't' => time(), 'ct' => time()]];
    }
    $r = ll_sf('/create_order', ['invoice' => $o['code'], 'recipient_name' => $o['name'], 'recipient_phone' => norm_phone($o['phone']), 'recipient_address' => mb_substr($o['address'], 0, 250), 'cod_amount' => $cod, 'note' => (string)$o['note']]);
    $c = $r['consignment'] ?? null;
    if (!$c) return [false, (string)($r['error'] ?? ($r['message'] ?? 'Steadfast error'))];
    return [true, ['by' => 'steadfast', 'cid' => (string)($c['consignment_id'] ?? ''), 'code' => (string)($c['tracking_code'] ?? ''), 'st' => (string)($c['status'] ?? 'in_review'), 't' => time(), 'ct' => time()]];
}

/** Ask the courier for the latest status. Returns the status text or '' if unknown. */
function ll_courier_fetch(array $cj, string $invoice): string {
    if (($cj['by'] ?? '') === 'pathao') { if (($cj['cid'] ?? '') === '') return ''; $r = ll_pt('GET', '/aladdin/api/v1/orders/' . rawurlencode($cj['cid']) . '/info'); return (string)($r['data']['order_status'] ?? ''); }
    if (($cj['by'] ?? 'steadfast') === 'steadfast') {
        if (($cj['cid'] ?? '') !== '') { $r = ll_sf('/status_by_cid/' . rawurlencode($cj['cid'])); if (!empty($r['delivery_status'])) return (string)$r['delivery_status']; }
        if (($cj['code'] ?? '') !== '') { $r = ll_sf('/status_by_trackingcode/' . rawurlencode($cj['code'])); if (!empty($r['delivery_status'])) return (string)$r['delivery_status']; }
        $r = ll_sf('/status_by_invoice/' . rawurlencode($invoice)); return (string)($r['delivery_status'] ?? '');
    }
    return '';
}

/** Save a new courier status on the order, and move the order to delivered/returned when the courier says so. */
function ll_courier_save(array &$o, array $cj, string $st): void {
    if ($st !== '') $cj['st'] = $st; $cj['ct'] = time();
    $k = ll_courier_kind($cj['st'] ?? '');
    $os = $k === 'done' ? 'delivered' : ($k === 'back' ? 'returned' : $o['status']);
    db()->prepare('UPDATE orders SET courier_json=?, courier=?, tracking=?, status=? WHERE id=?')->execute([json_encode($cj), $cj['by'], $cj['code'], $os, $o['id']]);
    $o['courier_json'] = json_encode($cj); $o['status'] = $os; $o['courier'] = $cj['by']; $o['tracking'] = $cj['code'];
}

/** pickup | way | out | done | back | hold */
function ll_courier_kind(string $s): string {
    $s = strtolower(str_replace(['-', ' '], '_', $s));
    if (preg_match('~^(delivered|partial_delivered|partial_delivery|delivered_approval_pending|partial_delivered_approval_pending)$~', $s)) return 'done';
    if (preg_match('~(cancel|return|paid_return|exchange)~', $s)) return 'back';
    if (preg_match('~(assigned_for_delivery|out_for_delivery)~', $s)) return 'out';
    if (preg_match('~(picked|sorting|transit|last_mile|hub|received)~', $s)) return 'way';
    if (preg_match('~(hold|failed|unknown)~', $s)) return 'hold';
    return 'pickup';
}
function ll_courier_name(string $by): string { return $by === 'pathao' ? 'Pathao' : ($by === 'steadfast' ? 'Steadfast' : ucfirst($by ?: 'Courier')); }
function ll_courier_url(array $cj, string $phone): string {
    $c = (string)($cj['code'] ?? '');
    if ($c === '') return '';
    if (($cj['by'] ?? '') === 'pathao') return 'https://merchant.pathao.com/tracking?consignment_id=' . rawurlencode($c) . '&phone=' . rawurlencode(norm_phone($phone));
    if (($cj['by'] ?? '') === 'steadfast') return 'https://steadfast.com.bd/t/' . rawurlencode($c);
    return '';
}

/** Courier card for the customer: live status (refreshed at most every 15 minutes), timeline, tracking code, courier link. */
function ll_courier_card(array &$o): string {
    $cj = json_decode((string)($o['courier_json'] ?? ''), true);
    if (!$cj && ($o['tracking'] ?? '') !== '') $cj = ['by' => $o['courier'] ?: 'steadfast', 'cid' => '', 'code' => $o['tracking'], 'st' => '', 't' => 0];
    if (!$cj || !in_array($o['status'], ['shipped', 'confirmed', 'processing', 'pending', 'new', 'delivered', 'returned'], true)) return '';
    $k0 = ll_courier_kind($cj['st'] ?? '');
    if (!in_array($k0, ['done', 'back'], true) && time() - (int)($cj['ct'] ?? 0) > 900 && in_array($cj['by'] ?? '', ['steadfast', 'pathao'], true)) {
        $st = ll_courier_fetch($cj, (string)$o['code']);
        try { ll_courier_save($o, $cj, $st); $cj = json_decode((string)$o['courier_json'], true); } catch (Throwable $e) { }
    }
    $k = ll_courier_kind($cj['st'] ?? '');
    $txt = ['pickup' => ['Packed and handed to the courier. Waiting for pickup.', 'পার্সেল কুরিয়ারে দেওয়া হয়েছে'], 'way' => ['Your parcel is on the way.', 'পার্সেল রাস্তায় আছে'], 'out' => ['Out for delivery today. Keep your phone near you.', 'আজ ডেলিভারি হবে'], 'done' => ['Delivered. Thank you for shopping with us!', 'ডেলিভারি হয়ে গেছে'], 'back' => ['The parcel is coming back to us. We will call you.', 'পার্সেল ফেরত আসছে'], 'hold' => ['The courier is holding the parcel. They or we will call you.', 'কুরিয়ার পার্সেল রেখে দিয়েছে']][$k];
    $at = ['pickup' => 1, 'hold' => 2, 'way' => 2, 'out' => 3, 'done' => 4, 'back' => 2][$k];
    $steps = ['Order placed', 'With courier', 'On the way', 'Out for delivery', 'Delivered'];
    $url = ll_courier_url($cj, (string)$o['phone']);
    $h = '<div class="ctrk ctrk-' . $k . '"><div class="ctrk-h"><span class="ctrk-by">' . e(ll_courier_name((string)($cj['by'] ?? ''))) . '</span><span class="ctrk-code">Tracking: <b>' . e((string)$cj['code']) . '</b></span></div>';
    $h .= '<p class="ctrk-now"><b>' . e($txt[0]) . '</b><small>' . e($txt[1]) . (($cj['st'] ?? '') !== '' ? ' · ' . e(str_replace('_', ' ', (string)$cj['st'])) : '') . '</small></p>';
    $h .= '<ol class="ctrk-steps">'; foreach ($steps as $i => $s) $h .= '<li class="' . ($i < $at ? 'done' : ($i === $at ? 'now' : '')) . '"><i></i><span>' . e($s) . '</span></li>'; $h .= '</ol>';
    if ($url) $h .= '<a class="btn ctrk-go" href="' . e($url) . '" target="_blank" rel="noopener">See live on ' . e(ll_courier_name((string)$cj['by'])) . ' →</a>';
    if (!empty($cj['ct'])) $h .= '<small class="ctrk-t">Updated ' . e(date('j M, g:i A', (int)$cj['ct'])) . '</small>';
    return $h . '</div>';
}
