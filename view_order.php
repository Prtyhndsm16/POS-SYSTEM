<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

$orderId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($orderId <= 0) {
    header("Location: orders.php");
    exit();
}

// Fetch order details
$orderQuery = "SELECT o.*, u.full_name AS cashier_name
               FROM orders o
               LEFT JOIN users u ON o.user_id = u.id
               WHERE o.id = :id";
$stmt = $db->prepare($orderQuery);
$stmt->bindParam(':id', $orderId, PDO::PARAM_INT);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header("Location: orders.php");
    exit();
}

// Fetch order items
$itemsQuery = "SELECT oi.*, p.name AS product_name
               FROM order_items oi
               LEFT JOIN products p ON oi.product_id = p.id
               WHERE oi.order_id = :order_id";
$itemsStmt = $db->prepare($itemsQuery);
$itemsStmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
$itemsStmt->execute();
$items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'View Order';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        /* Screen view styles */
        @media screen {
            body {
                background-color: #f5f5f5;
                padding: 20px;
            }
            
            .no-print {
                display: block !important;
            }
            
            .receipt-container {
                max-width: 800px;
                margin: 0 auto;
                background: white;
                box-shadow: 0 0 20px rgba(0,0,0,0.1);
                border-radius: 8px;
                overflow: hidden;
            }
            
            .screen-header {
                background: #0d6efd;
                color: white;
                padding: 20px;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
        }
        
        /* Print styles */
        @media print {
            body {
                margin: 0;
                padding: 0;
                background: white;
            }
            
            .no-print {
                display: none !important;
            }
            
            .receipt-container {
                width: 80mm;
                max-width: 80mm;
                margin: 0 auto;
                padding: 10mm;
            }
            
            .screen-header {
                display: none !important;
            }
        }
        
        /* Receipt styles */
        .receipt-content {
            padding: 30px;
            font-family: 'Courier New', monospace;
        }
        
        .receipt-header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px dashed #000;
        }
        
        .receipt-title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .receipt-number {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .receipt-datetime {
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .receipt-customer {
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .receipt-items {
            margin: 20px 0;
        }
        
        .receipt-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .item-details {
            flex: 1;
        }
        
        .item-name {
            font-weight: bold;
        }
        
        .item-qty-price {
            font-size: 12px;
            color: #666;
        }
        
        .item-total {
            font-weight: bold;
            min-width: 80px;
            text-align: right;
        }
        
        .receipt-divider {
            border-bottom: 1px dashed #000;
            margin: 15px 0;
        }
        
        .receipt-totals {
            margin-top: 20px;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .total-row.grand-total {
            font-size: 18px;
            font-weight: bold;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 2px solid #000;
        }
        
        .receipt-payment {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px dashed #000;
        }
        
        .payment-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .receipt-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px dashed #000;
            font-size: 14px;
        }
        
        .footer-message {
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        .footer-note {
            font-size: 12px;
            color: #666;
        }
    </style>
</head>
<body>
    <!-- Screen Header (Not printed) -->
    <div class="screen-header no-print">
        <div>
            <h4 class="mb-0">Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></h4>
        </div>
        <div>
            <a href="orders.php" class="btn btn-light me-2">
                <i class="bi bi-arrow-left"></i> Back to Orders
            </a>
            <button class="btn btn-light" onclick="window.print()">
                <i class="bi bi-printer"></i> Print
            </button>
        </div>
    </div>

    <!-- Receipt Container -->
    <div class="receipt-container">
        <div class="receipt-content">
            <!-- Receipt Header -->
            <div class="receipt-header">
                <div class="receipt-title">Kuya Benz</div>
                <div class="receipt-number">Receipt #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></div>
                <div class="receipt-datetime">
                    <?php echo date('n/j/Y', strtotime($order['created_at'])); ?>
                </div>
                <div class="receipt-customer">
                    <?php 
                    $customerName = htmlspecialchars($order['customer_name'] ?: 'Walk-in Customer');
                    if (!empty($order['table_number'])) {
                        echo $customerName . ' - Table #' . $order['table_number'];
                    } else {
                        echo $customerName;
                    }
                    ?>
                </div>
            </div>

            <!-- Receipt Items -->
            <div class="receipt-items">
                <?php foreach ($items as $item): 
                    $itemSubtotal = $item['quantity'] * $item['price'];
                ?>
                    <div class="receipt-item">
                        <div class="item-details">
                            <div class="item-name"><?php echo $item['quantity']; ?> x <?php echo htmlspecialchars($item['product_name']); ?></div>
                        </div>
                        <div class="item-total">₱<?php echo number_format($itemSubtotal, 2); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="receipt-divider"></div>

            <!-- Receipt Totals -->
            <div class="receipt-totals">
                <div class="total-row">
                    <span>Subtotal:</span>
                    <span>₱<?php echo number_format($order['subtotal'], 2); ?></span>
                </div>
            </div>

            <?php if (isset($order['amount_tendered']) && $order['amount_tendered'] > 0): ?>
            <!-- Payment Details -->
            <div class="receipt-payment">
                <div class="payment-row">
                    <span>Amount Tendered:</span>
                    <span>₱<?php echo number_format($order['amount_tendered'], 2); ?></span>
                </div>
                <div class="payment-row">
                    <span>Change:</span>
                    <span>₱<?php 
                    $change = isset($order['change_amount']) ? $order['change_amount'] : ($order['amount_tendered'] - $total);
                    echo number_format($change, 2); 
                    ?></span>
                </div>
            </div>
            <?php endif; ?>

            <!-- Receipt Footer -->
            <div class="receipt-footer">
                <div class="footer-message">Thank you for your order!</div>
                 <div class="footer-note">Please come again</div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>