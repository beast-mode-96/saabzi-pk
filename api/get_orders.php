<?php
require __DIR__ . '/_lib.php';
saabzi_require_admin();
$conn = saabzi_db();
$result = $conn->query('SELECT id, vendor_id, customer_name_enc, customer_phone_enc, delivery_address_enc, items_json, subtotal_pkr, delivery_fee_pkr, service_fee_pkr, total_pkr, payment_method, status, cod_collected_pkr, cash_dropped, created_at FROM orders ORDER BY created_at DESC LIMIT 200');
$orders = [];
while ($row = $result->fetch_assoc()) {
    $row['customer_name'] = saabzi_decrypt($row['customer_name_enc']);
    $row['customer_phone'] = saabzi_decrypt($row['customer_phone_enc']);
    $row['delivery_address'] = saabzi_decrypt($row['delivery_address_enc']);
    unset($row['customer_name_enc'], $row['customer_phone_enc'], $row['delivery_address_enc']);
    $orders[] = $row;
}
saabzi_json($orders);
