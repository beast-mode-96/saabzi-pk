<?php
require __DIR__ . '/_lib.php';

// Public wholesale catalogue. No customer data.
$conn = saabzi_db();
$result = $conn->query('SELECT p.id, p.vendor_id, v.name AS vendor_name, p.name, p.category, p.unit, p.min_qty, p.price_pkr, p.stock FROM products p JOIN vendors v ON v.id = p.vendor_id WHERE p.active = 1 AND v.active = 1 ORDER BY p.category, p.name');
saabzi_json($result->fetch_all(MYSQLI_ASSOC));
