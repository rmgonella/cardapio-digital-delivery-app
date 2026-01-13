<?php
header('Content-Type: application/json');
require_once 'includes/db.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Gerenciar Cliente (Fidelidade)
    $stmt = $pdo->prepare("SELECT id, points FROM customers WHERE phone = ?");
    $stmt->execute([$data['customer_phone']]);
    $customer = $stmt->fetch();

    if ($customer) {
        $customer_id = $customer['id'];
        $new_points = $customer['points'] + 1;
        $stmt = $pdo->prepare("UPDATE customers SET name = ?, points = ? WHERE id = ?");
        $stmt->execute([$data['customer_name'], $new_points, $customer_id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO customers (name, phone, points) VALUES (?, ?, 1)");
        $stmt->execute([$data['customer_name'], $data['customer_phone']]);
        $customer_id = $pdo->lastInsertId();
    }

    // 2. Criar Pedido
    $stmt = $pdo->prepare("INSERT INTO orders (customer_id, total_amount, payment_method, address) VALUES (?, ?, ?, ?)");
    $stmt->execute([$customer_id, $data['total'], $data['payment_method'], $data['address']]);
    $order_id = $pdo->lastInsertId();

    // 3. Inserir Itens do Pedido
    $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, size_id, flavor_id, quantity, subtotal) VALUES (?, ?, ?, ?, 1, ?)");
    foreach ($data['items'] as $item) {
        $stmtItem->execute([$order_id, $item['id'], $item['sizeId'], $item['flavorId'], $item['price']]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'order_id' => $order_id]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
