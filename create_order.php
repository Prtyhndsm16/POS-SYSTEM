<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');

function sendResponse($success, $message, $data = [], $httpCode = 200) {
    http_response_code($httpCode);
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $data));
    exit();
}

if (!isset($_SESSION['user_id'])) {
    sendResponse(false, 'Unauthorized: Please log in to place an order', [], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Method not allowed', [], 405);
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    sendResponse(false, 'Invalid JSON data: ' . json_last_error_msg(), [], 400);
}

if (empty($data['items']) || !is_array($data['items'])) {
    sendResponse(false, 'No items in the order', [], 400);
}

require_once 'config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        throw new Exception('Database connection failed');
    }
    
    $db->beginTransaction();
    
    $userId = (int)$_SESSION['user_id'];
    $customerName = !empty($data['customerName']) ? trim($data['customerName']) : 'Walk-in Customer';
    $paymentMethod = !empty($data['paymentMethod']) ? strtolower($data['paymentMethod']) : 'cash';
    
    $items = [];
    $productIds = [];
    $total = 0;
    
    foreach ($data['items'] as $index => $item) {
        $productId = (int)($item['id'] ?? 0);
        $quantity = (int)($item['quantity'] ?? 0);
        $price = (float)($item['price'] ?? 0);
        
        if ($productId <= 0 || $quantity <= 0 || $price < 0) {
            throw new Exception("Invalid item data at position {$index}");
        }
        
        $items[] = [
            'product_id' => $productId,
            'quantity' => $quantity,
            'price' => $price
        ];
        
        $productIds[] = $productId;
        $total += $price * $quantity;
    }
    
    $total = round($total, 2);
    
    $amountTendered = $total;
    $changeAmount = 0;
    
    if ($paymentMethod === 'cash' && isset($data['amountTendered'])) {
        $amountTendered = (float)$data['amountTendered'];
        if ($amountTendered < $total) {
            throw new Exception('Insufficient payment. Amount tendered must be at least ₱' . number_format($total, 2));
        }
        $changeAmount = round($amountTendered - $total, 2);
    }

    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $stockQuery = "SELECT id, name, stock FROM products WHERE id IN ($placeholders) FOR UPDATE";
    $stockStmt = $db->prepare($stockQuery);
    $stockStmt->execute($productIds);
    
    $products = $stockStmt->fetchAll(PDO::FETCH_ASSOC);
    $productStock = [];
    foreach ($products as $product) {
        $productStock[$product['id']] = $product;
    }
    
    foreach ($items as $item) {
        if (!isset($productStock[$item['product_id']])) {
            throw new Exception("Product ID {$item['product_id']} not found");
        }
        
        if ($productStock[$item['product_id']]['stock'] < $item['quantity']) {
            $productName = $productStock[$item['product_id']]['name'];
            $available = $productStock[$item['product_id']]['stock'];
            throw new Exception("Insufficient stock for '{$productName}'. Available: {$available}, Requested: {$item['quantity']}");
        }
    }
    
    $columnsQuery = "SHOW COLUMNS FROM orders";
    $columnsStmt = $db->query($columnsQuery);
    $existingColumns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
    
    $orderColumns = ['user_id', 'customer_name', 'subtotal', 'status'];
    $orderValues = [$userId, $customerName, $total, 'completed'];
    $orderPlaceholders = ['?', '?', '?', '?'];
    
    if (in_array('total', $existingColumns)) {
        $orderColumns[] = 'total';
        $orderValues[] = $total;
        $orderPlaceholders[] = '?';
    }
    
    if (in_array('payment_method', $existingColumns)) {
        $orderColumns[] = 'payment_method';
        $orderValues[] = $paymentMethod;
        $orderPlaceholders[] = '?';
    }
    
    if (in_array('amount_tendered', $existingColumns)) {
        $orderColumns[] = 'amount_tendered';
        $orderValues[] = $amountTendered;
        $orderPlaceholders[] = '?';
    }
    
    if (in_array('change_amount', $existingColumns)) {
        $orderColumns[] = 'change_amount';
        $orderValues[] = $changeAmount;
        $orderPlaceholders[] = '?';
    }
    
    if (in_array('created_at', $existingColumns)) {
        $orderColumns[] = 'created_at';
        $orderValues[] = date('Y-m-d H:i:s');
        $orderPlaceholders[] = '?';
    }
    
    $orderQuery = "INSERT INTO orders (" . implode(', ', $orderColumns) . ") VALUES (" . implode(', ', $orderPlaceholders) . ")";
    $orderStmt = $db->prepare($orderQuery);
    $orderStmt->execute($orderValues);

    $orderId = (int)$db->lastInsertId();
    
    if ($orderId <= 0) {
        throw new Exception('Failed to create order');
    }

    $itemColumnsQuery = "SHOW COLUMNS FROM order_items";
    $itemColumnsStmt = $db->query($itemColumnsQuery);
    $existingItemColumns = $itemColumnsStmt->fetchAll(PDO::FETCH_COLUMN);
    
    $itemColumns = ['order_id', 'product_id', 'quantity', 'price'];
    $itemPlaceholders = ['?', '?', '?', '?'];
    
    if (in_array('created_at', $existingItemColumns)) {
        $itemColumns[] = 'created_at';
        $itemPlaceholders[] = '?';
    }
    
    $itemQuery = "INSERT INTO order_items (" . implode(', ', $itemColumns) . ") VALUES (" . implode(', ', $itemPlaceholders) . ")";
    $stockUpdateQuery = "UPDATE products SET stock = stock - ? WHERE id = ?";
    
    $itemStmt = $db->prepare($itemQuery);
    $stockStmt = $db->prepare($stockUpdateQuery);
    
    foreach ($items as $item) {
        $itemValues = [
            $orderId,
            $item['product_id'],
            $item['quantity'],
            $item['price']
        ];
        
        if (in_array('created_at', $existingItemColumns)) {
            $itemValues[] = date('Y-m-d H:i:s');
        }
        
        $itemStmt->execute($itemValues);
        
        $stockStmt->execute([
            $item['quantity'],
            $item['product_id']
        ]);
    }
    
    $db->commit();
    
    sendResponse(true, 'Order created successfully', [
        'order_id' => $orderId,
        'order_number' => str_pad($orderId, 6, '0', STR_PAD_LEFT),
        'total' => number_format($total, 2),
        'amount_tendered' => number_format($amountTendered, 2),
        'change' => number_format($changeAmount, 2)
    ], 201);
    
} catch (PDOException $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    
    error_log('Database error in create_order.php: ' . $e->getMessage());
    sendResponse(false, 'Database error: ' . $e->getMessage(), [], 500);
    
} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    
    error_log('Error in create_order.php: ' . $e->getMessage());
    sendResponse(false, $e->getMessage(), [], 400);
}
?>