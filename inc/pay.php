<?php
/* Online payment through SSLCommerz (v1.9.2): one merchant account takes bKash, Nagad, Rocket, Upay and cards.
   Admin > Site settings > Payment: Store ID + Store password (+ "Live" switch; off = sandbox test mode).
   The order is saved first (unpaid); the customer pays on the SSLCommerz page; we check the payment with
   SSLCommerz's validation API before marking the order paid, so a faked "success" page cannot mark it paid. */

function ll_ssl_ready(): bool { return !defined('LL_DEMO') && S('ssl_store_id') !== '' && S('ssl_store_pass') !== ''; }
function ll_ssl_host(): string { if (($h = (string)getenv('LL_SSL_HOST')) !== '') return $h; return S('ssl_live') === '1' ? 'https://securepay.sslcommerz.com' : 'https://sandbox.sslcommerz.com'; }

/** Start a payment for an order. Returns the SSLCommerz payment page URL, or '' when it could not start. */
function ll_ssl_start(array $o): string {
    if (!ll_ssl_ready()) return '';
    $tran = $o['code'] . '-' . strtoupper(bin2hex(random_bytes(3)));
    db()->prepare('UPDATE orders SET trx_id=?, updated=? WHERE id=?')->execute(['SSL:' . $tran, date('Y-m-d H:i:s'), $o['id']]);
    $back = site_origin() . url('pay/');
    $items = json_decode((string)$o['items'], true) ?: [];
    $f = [
        'store_id' => S('ssl_store_id'), 'store_passwd' => S('ssl_store_pass'),
        'total_amount' => number_format((float)$o['total'], 2, '.', ''), 'currency' => 'BDT', 'tran_id' => $tran,
        'success_url' => $back . 'ok', 'fail_url' => $back . 'fail', 'cancel_url' => $back . 'cancel', 'ipn_url' => $back . 'ipn',
        'cus_name' => $o['name'], 'cus_email' => (S('email') ?: 'customer@example.com'), 'cus_add1' => mb_substr((string)$o['address'], 0, 100),
        'cus_city' => $o['area'] === 'out' ? 'Bangladesh' : 'Dhaka', 'cus_country' => 'Bangladesh', 'cus_phone' => $o['phone'],
        'shipping_method' => 'NO', 'num_of_item' => max(1, array_sum(array_column($items, 'qty'))),
        'product_name' => mb_substr(implode(', ', array_column($items, 'name')) ?: 'Order ' . $o['code'], 0, 250),
        'product_category' => 'Fashion', 'product_profile' => 'physical-goods', 'value_a' => $o['code'],
    ];
    [$code, $res] = http_call('POST', ll_ssl_host() . '/gwprocess/v4/api.php', ['Content-Type: application/x-www-form-urlencoded'], http_build_query($f), 25);
    $j = json_decode((string)$res, true);
    return ($code === 200 && is_array($j) && ($j['status'] ?? '') === 'SUCCESS' && !empty($j['GatewayPageURL'])) ? (string)$j['GatewayPageURL'] : '';
}

/** Ask SSLCommerz whether a payment is real. Marks the order paid when it is. Returns the order row or null. */
function ll_ssl_check(string $valId, string $tran): ?array {
    if (!ll_ssl_ready() || $valId === '' || $tran === '') return null;
    $st = db()->prepare("SELECT * FROM orders WHERE trx_id=? OR (code=? AND paid=1)"); $st->execute(['SSL:' . $tran, explode('-', $tran)[0]]); $o = $st->fetch();
    if (!$o) return null;
    if ((int)$o['paid'] === 1) return $o;
    $q = http_build_query(['val_id' => $valId, 'store_id' => S('ssl_store_id'), 'store_passwd' => S('ssl_store_pass'), 'format' => 'json', 'v' => 1]);
    [$code, $res] = http_call('GET', ll_ssl_host() . '/validator/api/validationserverAPI.php?' . $q, [], null, 25);
    $j = json_decode((string)$res, true);
    $ok = $code === 200 && is_array($j) && in_array($j['status'] ?? '', ['VALID', 'VALIDATED'], true)
        && ($j['tran_id'] ?? '') === $tran && ($j['currency_type'] ?? $j['currency'] ?? 'BDT') === 'BDT'
        && (float)($j['currency_amount'] ?? $j['amount'] ?? 0) + 0.01 >= (float)$o['total'];
    if (!$ok) return $o;
    $how = trim((string)($j['card_issuer'] ?? $j['card_type'] ?? 'Online'));
    db()->prepare("UPDATE orders SET paid=1, trx_id=?, admin_note=TRIM(admin_note || ' Paid online: ' || ?), updated=? WHERE id=?")
        ->execute([(string)($j['bank_tran_id'] ?? $tran), $how . ' ' . number_format((float)($j['amount'] ?? $o['total'])) . ' Tk', date('Y-m-d H:i:s'), $o['id']]);
    $o['paid'] = 1;
    return $o;
}

/** /pay/... : where SSLCommerz sends the customer (and its server) back. */
function ll_pay_route(array $parts): never {
    $act = $parts[1] ?? '';
    $tran = preg_replace('/[^A-Za-z0-9-]/', '', (string)($_POST['tran_id'] ?? $_GET['tran_id'] ?? ''));
    $val = preg_replace('/[^A-Za-z0-9-]/', '', (string)($_POST['val_id'] ?? ''));
    if ($act === 'start') {   // "Pay now" again from the order page
        $st = db()->prepare('SELECT * FROM orders WHERE code=?'); $st->execute([$parts[2] ?? '']); $o = $st->fetch();
        if (!$o || substr($o['phone'], -4) !== (string)($_GET['ph'] ?? '') || (int)$o['paid'] === 1 || $o['payment'] !== 'online' || $o['status'] === 'cancelled') { header('Location: ' . url(''), true, 303); exit; }
        $u = ll_ssl_start($o);
        header('Location: ' . ($u ?: url('order/' . $o['code']) . '?ph=' . substr($o['phone'], -4) . '&pay=fail'), true, 303); exit;
    }
    $o = null;
    if (in_array($act, ['ok', 'ipn'], true)) $o = ll_ssl_check($val, $tran);
    if ($act === 'ipn') { http_response_code(200); echo $o && (int)$o['paid'] === 1 ? 'OK' : 'NOT VALID'; exit; }
    if (!$o) { $st = db()->prepare('SELECT * FROM orders WHERE trx_id=?'); $st->execute(['SSL:' . $tran]); $o = $st->fetch() ?: null; }
    if (!$o) { header('Location: ' . url(''), true, 303); exit; }
    $flag = (int)$o['paid'] === 1 ? 'paid' : ($act === 'cancel' ? 'cancel' : 'fail');
    header('Location: ' . url('order/' . $o['code']) . '?ph=' . substr($o['phone'], -4) . '&pay=' . $flag, true, 303); exit;
}
