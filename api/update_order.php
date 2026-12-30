<?php
require __DIR__ . '/_lib.php';
saabzi_require_admin();
$data = json_decode(file_get_contents('php://input'), true);
$id = (int) ($data['id'] ?? 0);
$status = $data['status'] ?? '';
$cfg = saabzi_pricing();
if ($id <= 0 || !in_array($status, $cfg['order_statuses'], true)) {
    saabzi_json(['error' => 'invalid id or status'], 400);
}
$conn = saabzi_db();
if ($status === 'delivered') {
    $stmt = $conn->prepare('UPDATE orders SET status = ?, cod_collected_pkr = total_pkr WHERE id = ?');
} else {
    $stmt = $conn->prepare('UPDATE orders SET status = ? WHERE id = ?');
}
$stmt->bind_param('si', $status, $id);
$stmt->execute();
if ($stmt->affected_rows === 0) { saabzi_json(['error' => 'order not found'], 404); }
saabzi_json(['success' => true]);
