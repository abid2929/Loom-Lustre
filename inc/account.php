<?php
/* Customer accounts (v1.9.2): login with the mobile number + a 6 digit SMS code (OTP).
   After login the customer sees every order placed with that number (on any phone or computer)
   and can keep saved delivery addresses. When the shop has no SMS gateway yet, login stays
   "this device only" (no code, no server order history), exactly like before. */

function ll_acc_tables(): void {
    static $done = false; if ($done) return; $done = true;
    db()->exec('CREATE TABLE IF NOT EXISTS cust_otp (phone TEXT PRIMARY KEY, hash TEXT, exp INTEGER, tries INTEGER DEFAULT 0, sent INTEGER DEFAULT 0, sent_n INTEGER DEFAULT 0)');
    db()->exec('CREATE TABLE IF NOT EXISTS cust_tok (tok TEXT PRIMARY KEY, phone TEXT, exp INTEGER, created TEXT)');
    db()->exec('CREATE TABLE IF NOT EXISTS cust_addr (id INTEGER PRIMARY KEY AUTOINCREMENT, phone TEXT, label TEXT, name TEXT, address TEXT, area TEXT, created TEXT)');
    db()->exec('CREATE TABLE IF NOT EXISTS cust_prof (phone TEXT PRIMARY KEY, name TEXT, email TEXT, created TEXT, last TEXT)');
}
function ll_sms_ready(): bool {
    return !defined('LL_DEMO') && ((S('sms_tpl') !== '' && preg_match('~^https?://~', S('sms_tpl'))) || S('sms_api_key') !== '');
}
/** Phone of the logged-in customer, or '' */
function ll_cust(): string {
    $t = (string)($_COOKIE['llc'] ?? ''); if (!preg_match('/^[a-f0-9]{48}$/', $t)) return '';
    ll_acc_tables();
    $st = db()->prepare('SELECT phone FROM cust_tok WHERE tok=? AND exp>?'); $st->execute([hash('sha256', $t), time()]);
    return (string)($st->fetchColumn() ?: '');
}
function ll_cust_cookie(string $v, int $exp): void {
    if (headers_sent()) return;
    setcookie('llc', $v, ['expires' => $exp, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
}
function ll_cust_profile(string $ph): array {
    $pdo = db();
    $pr = $pdo->prepare('SELECT name, email FROM cust_prof WHERE phone=?'); $pr->execute([$ph]); $prof = $pr->fetch() ?: [];
    $os = $pdo->prepare('SELECT code, name, address, area, total, status, created, items FROM orders WHERE phone=? ORDER BY id DESC LIMIT 30'); $os->execute([$ph]);
    $orders = []; $name = $prof['name'] ?? '';
    foreach ($os->fetchAll() as $o) {
        if ($name === '') $name = $o['name'];
        $its = json_decode((string)$o['items'], true) ?: [];
        $orders[] = ['code' => $o['code'], 'total' => (int)$o['total'], 'status' => ORDER_STATUS_EN[$o['status']] ?? $o['status'], 'date' => substr((string)$o['created'], 0, 10),
            'n' => array_sum(array_column($its, 'qty')), 'img' => img_small((string)($its[0]['img'] ?? '')), 'url' => url('order/' . $o['code']) . '?ph=' . substr($ph, -4)];
    }
    $as = $pdo->prepare('SELECT id, label, name, address, area FROM cust_addr WHERE phone=? ORDER BY id DESC LIMIT 10'); $as->execute([$ph]);
    $addr = $as->fetchAll(PDO::FETCH_ASSOC);
    return ['phone' => $ph, 'name' => $name, 'email' => $prof['email'] ?? '', 'orders' => $orders, 'addr' => $addr];
}
/** Called after an order is placed: remember the address for a logged-in customer. */
function ll_cust_after_order(string $phone, string $name, string $address, string $area): void {
    $me = ll_cust(); if ($me === '' || $me !== norm_phone($phone)) return;
    $pdo = db();
    $st = $pdo->prepare('SELECT 1 FROM cust_addr WHERE phone=? AND address=?'); $st->execute([$me, $address]);
    if (!$st->fetchColumn()) $pdo->prepare('INSERT INTO cust_addr (phone,label,name,address,area,created) VALUES (?,?,?,?,?,?)')->execute([$me, 'Home', $name, $address, $area, date('Y-m-d H:i:s')]);
    $pdo->prepare('INSERT INTO cust_prof (phone,name,created,last) VALUES (?,?,?,?) ON CONFLICT(phone) DO UPDATE SET name=excluded.name, last=excluded.last')->execute([$me, $name, date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]);
}

function ll_account_api(string $a): never {
    ll_acc_tables();
    $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
    $post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    $pdo = db();
    if ($a === 'me') {
        $ph = ll_cust();
        json_out($ph === '' ? ['ok' => true, 'in' => false, 'otp' => ll_sms_ready()] : ['ok' => true, 'in' => true, 'otp' => true, 'me' => ll_cust_profile($ph)]);
    }
    if (!$post) json_out(['ok' => false, 'error' => 'Bad request'], 405);
    if ($a === 'otp_send') {
        $ph = norm_phone((string)($in['phone'] ?? ''));
        if (!preg_match('/^01[3-9]\d{8}$/', $ph)) json_out(['ok' => false, 'error' => 'Please enter a valid 11 digit mobile number (01XXXXXXXXX).'], 422);
        if (!ll_sms_ready()) json_out(['ok' => true, 'mode' => 'device']);
        if (!rate_ok('otp', 8, 3600)) json_out(['ok' => false, 'error' => 'Too many tries. Please wait a little and try again.'], 429);
        $st = $pdo->prepare('SELECT sent, sent_n FROM cust_otp WHERE phone=?'); $st->execute([$ph]); $r = $st->fetch() ?: ['sent' => 0, 'sent_n' => 0];
        if (time() - (int)$r['sent'] < 45) json_out(['ok' => false, 'error' => 'A code was just sent. Please wait a few seconds before asking again.'], 429);
        $n = (time() - (int)$r['sent'] > 3600) ? 0 : (int)$r['sent_n'];
        if ($n >= 4) json_out(['ok' => false, 'error' => 'Too many codes for this number. Please try again in an hour.'], 429);
        $code = (string)random_int(100000, 999999);
        $pdo->prepare('INSERT INTO cust_otp (phone,hash,exp,tries,sent,sent_n) VALUES (?,?,?,0,?,?) ON CONFLICT(phone) DO UPDATE SET hash=excluded.hash, exp=excluded.exp, tries=0, sent=excluded.sent, sent_n=excluded.sent_n')
            ->execute([$ph, password_hash($code, PASSWORD_DEFAULT), time() + 300, time(), $n + 1]);
        $ok = send_sms($ph, $code . ' is your ' . S('shop_name') . ' login code. It works for 5 minutes. Do not share it.', true);
        if (!$ok) json_out(['ok' => false, 'error' => 'We could not send the SMS right now. Please try again in a minute.'], 502);
        json_out(['ok' => true, 'mode' => 'otp']);
    }
    if ($a === 'otp_verify') {
        $ph = norm_phone((string)($in['phone'] ?? '')); $code = preg_replace('/\D/', '', (string)($in['code'] ?? ''));
        if (!rate_ok('otpv', 30, 3600)) json_out(['ok' => false, 'error' => 'Too many tries. Please wait a little.'], 429);
        $st = $pdo->prepare('SELECT hash, exp, tries FROM cust_otp WHERE phone=?'); $st->execute([$ph]); $r = $st->fetch();
        if (!$r || (int)$r['exp'] < time()) json_out(['ok' => false, 'error' => 'This code has expired. Please ask for a new one.'], 422);
        if ((int)$r['tries'] >= 5) json_out(['ok' => false, 'error' => 'Too many wrong codes. Please ask for a new one.'], 422);
        if (!password_verify($code, (string)$r['hash'])) { $pdo->prepare('UPDATE cust_otp SET tries=tries+1 WHERE phone=?')->execute([$ph]); json_out(['ok' => false, 'error' => 'That code is not right. Please check the SMS and try again.'], 422); }
        $pdo->prepare('DELETE FROM cust_otp WHERE phone=?')->execute([$ph]);
        $tok = bin2hex(random_bytes(24)); $exp = time() + 86400 * 90;
        $pdo->prepare('DELETE FROM cust_tok WHERE exp<?')->execute([time()]);
        $pdo->prepare('INSERT INTO cust_tok (tok,phone,exp,created) VALUES (?,?,?,?)')->execute([hash('sha256', $tok), $ph, $exp, date('Y-m-d H:i:s')]);
        $pdo->prepare('INSERT INTO cust_prof (phone,created,last) VALUES (?,?,?) ON CONFLICT(phone) DO UPDATE SET last=excluded.last')->execute([$ph, date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]);
        ll_cust_cookie($tok, $exp);
        $_COOKIE['llc'] = $tok;
        json_out(['ok' => true, 'me' => ll_cust_profile($ph)]);
    }
    $ph = ll_cust();
    if ($a === 'me_logout') {
        $t = (string)($_COOKIE['llc'] ?? ''); if ($t !== '') $pdo->prepare('DELETE FROM cust_tok WHERE tok=?')->execute([hash('sha256', $t)]);
        ll_cust_cookie('', time() - 3600); json_out(['ok' => true]);
    }
    if ($ph === '') json_out(['ok' => false, 'error' => 'Please log in again.'], 401);
    if ($a === 'me_save') {   // name / email
        $name = ll_acc_clean((string)($in['name'] ?? ''), 80); $email = ll_acc_clean((string)($in['email'] ?? ''), 120);
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'error' => 'Please check the email address.'], 422);
        $pdo->prepare('INSERT INTO cust_prof (phone,name,email,created,last) VALUES (?,?,?,?,?) ON CONFLICT(phone) DO UPDATE SET name=excluded.name, email=excluded.email')->execute([$ph, $name, $email, date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]);
        json_out(['ok' => true, 'me' => ll_cust_profile($ph)]);
    }
    if ($a === 'me_addr') {
        if (!empty($in['del'])) { $pdo->prepare('DELETE FROM cust_addr WHERE id=? AND phone=?')->execute([(int)$in['del'], $ph]); json_out(['ok' => true, 'me' => ll_cust_profile($ph)]); }
        $label = ll_acc_clean((string)($in['label'] ?? 'Home'), 30) ?: 'Home'; $name = ll_acc_clean((string)($in['name'] ?? ''), 80); $addr = ll_acc_clean((string)($in['address'] ?? ''), 300); $area = ($in['area'] ?? '') === 'out' ? 'out' : 'in';
        if (mb_strlen($addr) < 8) json_out(['ok' => false, 'error' => 'Please write the full address (house, road, area, city).'], 422);
        $c = $pdo->prepare('SELECT COUNT(*) FROM cust_addr WHERE phone=?'); $c->execute([$ph]); if ((int)$c->fetchColumn() >= 10) json_out(['ok' => false, 'error' => 'You can keep up to 10 addresses.'], 422);
        $pdo->prepare('INSERT INTO cust_addr (phone,label,name,address,area,created) VALUES (?,?,?,?,?,?)')->execute([$ph, $label, $name, $addr, $area, date('Y-m-d H:i:s')]);
        json_out(['ok' => true, 'me' => ll_cust_profile($ph)]);
    }
    json_out(['ok' => false, 'error' => 'Unknown'], 404);
}
function ll_acc_clean($v, int $n): string { return trim(mb_substr(strip_tags((string)$v), 0, $n)); }
