<?php
require __DIR__ . '/_lib.php';
// Public wholesale order (COD). Totals computed server-side from products
// table; client totals never trusted. Customer fields encrypted at rest.
$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) { saabzi_json(['error' => 'invalid json'], 400); }
$name = trim($data['customer_name'] ?? '');
$phone = trim($data['customer_phone'] ?? '');
$address = trim($data['delivery_address'] ?? '');
$km = $data['distance_km'] ?? null;
$items = $data['items'] ?? null;
if ($name === '' || $phone === '' || $address === '' || !is_numeric($km) || !is_array($items) || count($items) === 0) {
    saabzi_json(['error' => 'missing required fields'], 400);
}
if (!preg_match('/^[0-9+\- ]{7,20}$/', $phone)) { saabzi_json(['error' => 'invalid phone'], 400); }
$cfg = saabzi_pricing();
$deliveryFee = saabzi_delivery_fee((float) $km, $cfg);
if ($deliveryFee === null) { saabzi_json(['error' => 'outside pilot delivery area (max 4 km)'], 400); }
$conn = saabzi_db();
$subtotal = 0; $vendorId = null; $lines = [];
foreach ($items as $item) {
    $pid = (int) ($item['product_id'] ?? 0);
    $qty = (int) ($item['quantity'] ?? 0);
    if ($pid <= 0 || $qty <= 0) { saabzi_json(['error' => 'invalid item'], 400); }
    $stmt = $conn->prepare('SELECT id, vendor_id, name, min_qty, price_pkr, stock FROM products WHERE id = ? AND active = 1');
    $stmt->bind_param('i', $pid); $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    if (!$product) { saabzi_json(['error' => 'product not found'], 400); }
    if ($qty < (int) $product['min_qty']) { saabzi_json(['error' => 'below minimum wholesale quantity for ' . $product['name']], 400); }
    if ($qty > (int) $product['stock']) { saabzi_json(['error' => 'insufficient stock for ' . $product['name']], 400); }
    if ($vendorId === null) { $vendorId = (int) $product['vendor_id']; }
    elseif ($vendorId !== (int) $product['vendor_id']) { saabzi_json(['error' => 'one vendor per order in pilot'], 400); }
    $lineTotal = $qty * (int) $product['price_pkr'];
    $subtotal += $lineTotal;
    $lines[] = ['product_id' => $pid, 'quantity' => $qty, 'unit_price_pkr' => (int) $product['price_pkr'], 'line_total_pkr' => $lineTotal];
}
$serviceFee = saabzi_service_fee($subtotal, $cfg);
$total = $subtotal + $deliveryFee + $serviceFee;
$conn->begin_transaction();
try {
    $stmt = $conn->prepare('INSERT INTO orders (vendor_id, customer_name_enc, customer_phone_enc, delivery_address_enc, items_json, subtotal_pkr, delivery_fee_pkr, service_fee_pkr, total_pkr, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $nameEnc = saabzi_encrypt($name); $phoneEnc = saabzi_encrypt($phone); $addressEnc = saabzi_encrypt($address);
    $itemsJson = json_encode($lines); $method = 'COD'; $status = 'pending';
    $stmt->bind_param('issssiiiiss', $vendorId, $nameEnc, $phoneEnc, $addressEnc, $itemsJson, $subtotal, $deliveryFee, $serviceFee, $total, $method, $status);
    $stmt->execute(); $orderId = $conn->insert_id;
    $commission = (int) round($subtotal * $cfg['vendor_commission_percent'] / 100);
    $payout = $subtotal - $commission;
    $stmt = $conn->prepare('INSERT INTO vendor_ledger (order_id, vendor_id, gross_pkr, commission_pkr, payout_pkr, payout_status) VALUES (?, ?, ?, ?, ?, ?)');
    $payoutStatus = 'pending_next_day';
    $stmt->bind_param('iiiiis', $orderId, $vendorId, $subtotal, $commission, $payout, $payoutStatus);
    $stmt->execute(); $conn->commit();
} catch (Throwable $e) { $conn->rollback(); saabzi_json(['error' => 'order failed'], 500); }
saabzi_json(['success' => true, 'order_id' => $orderId, 'subtotal_pkr' => $subtotal, 'delivery_fee_pkr' => $deliveryFee, 'service_fee_pkr' => $serviceFee, 'total_pkr' => $total, 'payment_method' => 'COD'], 201);
