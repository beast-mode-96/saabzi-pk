<?php
// Saabzi.pk shared library: auth, encryption, fees, DB. Fail closed everywhere.

function saabzi_json($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function saabzi_require_admin() {
    $expected = getenv('SAABZI_ADMIN_TOKEN');
    if (!$expected) {
        saabzi_json(['error' => 'admin auth not configured'], 503);
    }
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (strpos($header, 'Bearer ') !== 0) {
        saabzi_json(['error' => 'unauthorized'], 401);
    }
    $given = substr($header, 7);
    if (!hash_equals($expected, $given)) {
        saabzi_json(['error' => 'unauthorized'], 401);
    }
}

function saabzi_data_key() {
    $raw = getenv('SAABZI_DATA_KEY');
    if (!$raw) {
        saabzi_json(['error' => 'data key not configured'], 503);
    }
    $key = base64_decode($raw, true);
    if ($key === false || strlen($key) !== 32) {
        saabzi_json(['error' => 'data key invalid'], 503);
    }
    return $key;
}

// AES-256-GCM encrypt; stored format base64(iv|tag|ciphertext). Customer
// fields are never stored plaintext.
function saabzi_encrypt($plaintext) {
    $key = saabzi_data_key();
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false) {
        saabzi_json(['error' => 'encryption failed'], 500);
    }
    return base64_encode($iv . $tag . $cipher);
}

function saabzi_decrypt($stored) {
    $key = saabzi_data_key();
    $blob = base64_decode($stored, true);
    if ($blob === false || strlen($blob) < 28) {
        return null;
    }
    $iv = substr($blob, 0, 12);
    $tag = substr($blob, 12, 16);
    $cipher = substr($blob, 28);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return $plain === false ? null : $plain;
}

function saabzi_db() {
    $host = getenv('SAABZI_DB_HOST');
    $user = getenv('SAABZI_DB_USER');
    $pass = getenv('SAABZI_DB_PASS');
    $name = getenv('SAABZI_DB_NAME');
    if (!$host || !$user || !$pass || !$name) {
        saabzi_json(['error' => 'database not configured'], 503);
    }
    $conn = new mysqli($host, $user, $pass, $name);
    if ($conn->connect_errno) {
        saabzi_json(['error' => 'database unavailable'], 503);
    }
    return $conn;
}

function saabzi_pricing() {
    $path = __DIR__ . '/../config/pricing.json';
    $cfg = json_decode(file_get_contents($path), true);
    if (!$cfg) {
        saabzi_json(['error' => 'pricing not configured'], 503);
    }
    return $cfg;
}

function saabzi_delivery_fee($km, $cfg) {
    foreach ($cfg['delivery_fee_bands'] as $band) {
        if ($km <= $band['max_km']) {
            return (int) $band['fee_pkr'];
        }
    }
    return null; // outside pilot radius
}

function saabzi_service_fee($subtotal, $cfg) {
    $fee = (int) round($subtotal * $cfg['service_fee_percent'] / 100);
    return max($cfg['service_fee_min_pkr'], min($cfg['service_fee_max_pkr'], $fee));
}
