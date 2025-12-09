<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Dashboard statistics
// Total products
$productCountStmt = $db->query("SELECT COUNT(*) AS total_products FROM products");
$productStats = $productCountStmt->fetch(PDO::FETCH_ASSOC);

// Total categories
$categoryCountStmt = $db->query("SELECT COUNT(*) AS total_categories FROM categories");
$categoryStats = $categoryCountStmt->fetch(PDO::FETCH_ASSOC);

// Total orders and total sales (calculated from order_items like reports.php)
$orderStatsStmt = $db->query("SELECT 
    COUNT(DISTINCT o.id) AS total_orders,
    COALESCE(SUM(oi.quantity * oi.price), 0) AS total_sales
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.status = 'completed'");
$orderStats = $orderStatsStmt->fetch(PDO::FETCH_ASSOC);

// Today's sales (calculated from order_items like reports.php)
$today = date('Y-m-d');
$todayStatsStmt = $db->prepare("SELECT 
    COUNT(DISTINCT o.id) AS today_orders,
    COALESCE(SUM(oi.quantity * oi.price), 0) AS today_sales
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE DATE(o.created_at) = :today
    AND o.status = 'completed'");
$todayStatsStmt->bindParam(':today', $today);
$todayStatsStmt->execute();
$todayStats = $todayStatsStmt->fetch(PDO::FETCH_ASSOC);

// Recent orders (using subtotal from order_items)
$recentOrdersStmt = $db->query("SELECT 
    o.id,
    o.customer_name,
    o.status,
    o.created_at,
    u.full_name AS cashier_name,
    COALESCE(SUM(oi.quantity * oi.price), 0) AS total_amount
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    LEFT JOIN order_items oi ON o.id = oi.order_id
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT 10");
$recentOrders = $recentOrdersStmt->fetchAll(PDO::FETCH_ASSOC);

// Low stock products
$lowStockStmt = $db->query("SELECT 
    p.name,
    p.stock,
    c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.stock <= 5
    ORDER BY p.stock ASC, p.name ASC
    LIMIT 10");
$lowStockProducts = $lowStockStmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Dashboard';

include 'includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Dashboard</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="pos.php" class="btn btn-sm btn-primary me-2">
                        <i class="bi bi-cart-plus me-1"></i> New Order
                    </a>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="text-muted text-uppercase mb-2">Total Sales</h6>
                            <h3>₱<?php echo number_format($orderStats['total_sales'], 2); ?></h3>
                            <p class="mb-0 text-muted">From <?php echo (int) $orderStats['total_orders']; ?> orders</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="text-muted text-uppercase mb-2">Today&rsquo;s Sales</h6>
                            <h3>₱<?php echo number_format($todayStats['today_sales'], 2); ?></h3>
                            <p class="mb-0 text-muted">From <?php echo (int) $todayStats['today_orders']; ?> orders today</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="text-muted text-uppercase mb-2">Products</h6>
                            <h3><?php echo (int) $productStats['total_products']; ?></h3>
                            <p class="mb-0 text-muted">Active items</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="text-muted text-uppercase mb-2">Categories</h6>
                            <h3><?php echo (int) $categoryStats['total_categories']; ?></h3>
                            <p class="mb-0 text-muted">Product groups</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-7 mb-4">
                    <div class="card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Recent Orders</h5>
                            <a href="orders.php" class="btn btn-sm btn-outline-secondary">View all</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Order #</th>
                                            <th>Date</th>
                                            <th>Customer</th>
                                            <th class="text-end">Total</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($recentOrders)): ?>
                                            <?php foreach ($recentOrders as $order): ?>
                                                <tr>
                                                    <td>
                                                        <a href="view_order.php?id=<?php echo $order['id']; ?>">
                                                            #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?>
                                                        </a>
                                                    </td>
                                                    <td><?php echo date('M d, Y h:i A', strtotime($order['created_at'])); ?></td>
                                                    <td><?php echo htmlspecialchars($order['customer_name'] ?: 'Walk-in Customer'); ?></td>
                                                    <td class="text-end">₱<?php echo number_format($order['total_amount'], 2); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $order['status'] === 'completed' ? 'success' : ($order['status'] === 'cancelled' ? 'danger' : 'warning'); ?>">
                                                            <?php echo ucfirst($order['status']); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-4">
                                                    No orders yet. Create your first order from the POS page.
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5 mb-4">
                    <div class="card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Low Stock Products</h5>
                            <a href="products.php" class="btn btn-sm btn-outline-secondary">Manage products</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-striped mb-0">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Category</th>
                                            <th class="text-end">Stock</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($lowStockProducts)): ?>
                                            <?php foreach ($lowStockProducts as $product): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                                    <td><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></td>
                                                    <td class="text-end">
                                                        <span class="badge bg-<?php echo $product['stock'] > 0 ? 'warning' : 'danger'; ?>">
                                                            <?php echo (int) $product['stock']; ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="3" class="text-center text-muted py-4">
                                                    No low stock items. Inventory looks good.
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>