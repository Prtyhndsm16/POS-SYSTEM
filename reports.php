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

// Set default date range (last 30 days)
$end_date = date('Y-m-d');
$start_date = date('Y-m-d', strtotime('-30 days'));

// Handle date filter
if (isset($_GET['start_date']) && !empty($_GET['start_date'])) {
    $start_date = $_GET['start_date'];
}
if (isset($_GET['end_date']) && !empty($_GET['end_date'])) {
    $end_date = $_GET['end_date'];
}

// Get sales summary (NO TAX)
$sales_query = "SELECT 
                COUNT(DISTINCT o.id) as total_orders,
                COALESCE(SUM(oi.quantity * oi.price), 0) as total_sales
                FROM orders o
                LEFT JOIN order_items oi ON o.id = oi.order_id
                WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
                AND o.status = 'completed'";
$sales_stmt = $db->prepare($sales_query);
$sales_stmt->bindParam(":start_date", $start_date);
$sales_stmt->bindParam(":end_date", $end_date);
$sales_stmt->execute();
$sales_summary = $sales_stmt->fetch(PDO::FETCH_ASSOC);

// Get top selling products
$top_products_query = "SELECT p.name, 
                      SUM(oi.quantity) as total_quantity,
                      SUM(oi.quantity * oi.price) as total_revenue
                      FROM order_items oi
                      JOIN products p ON oi.product_id = p.id
                      JOIN orders o ON oi.order_id = o.id
                      WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
                      AND o.status = 'completed'
                      GROUP BY p.id
                      ORDER BY total_quantity DESC
                      LIMIT 5";
$top_products_stmt = $db->prepare($top_products_query);
$top_products_stmt->bindParam(":start_date", $start_date);
$top_products_stmt->bindParam(":end_date", $end_date);
$top_products_stmt->execute();
$top_products = $top_products_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get sales by category
$category_sales_query = "SELECT 
                        c.name as category_name,
                        COUNT(DISTINCT o.id) as order_count,
                        SUM(oi.quantity) as total_quantity,
                        SUM(oi.quantity * oi.price) as total_revenue
                        FROM order_items oi
                        JOIN products p ON oi.product_id = p.id
                        JOIN categories c ON p.category_id = c.id
                        JOIN orders o ON oi.order_id = o.id
                        WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
                        AND o.status = 'completed'
                        GROUP BY c.id
                        ORDER BY total_revenue DESC";
$category_sales_stmt = $db->prepare($category_sales_query);
$category_sales_stmt->bindParam(":start_date", $start_date);
$category_sales_stmt->bindParam(":end_date", $end_date);
$category_sales_stmt->execute();
$category_sales = $category_sales_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get daily sales for the chart (NO TAX)
$daily_sales_query = "SELECT 
                     DATE(o.created_at) as sale_date,
                     COUNT(DISTINCT o.id) as order_count,
                     SUM(oi.quantity * oi.price) as total_amount
                     FROM orders o
                     JOIN order_items oi ON o.id = oi.order_id
                     WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
                     AND o.status = 'completed'
                     GROUP BY DATE(o.created_at)
                     ORDER BY sale_date";
$daily_sales_stmt = $db->prepare($daily_sales_query);
$daily_sales_stmt->bindParam(":start_date", $start_date);
$daily_sales_stmt->bindParam(":end_date", $end_date);
$daily_sales_stmt->execute();
$daily_sales = $daily_sales_stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare data for the chart
$chart_labels = [];
$chart_data = [];
foreach ($daily_sales as $sale) {
    $chart_labels[] = date('M j', strtotime($sale['sale_date']));
    $chart_data[] = $sale['total_amount'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - POS System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .stat-card {
            border-radius: 0.5rem;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        .stat-card.primary { background-color: #00193dff; border-left: 4px solid #0d6efd; }
        .stat-card.success { background-color: #024e28ff; border-left: 4px solid #198754; }
        .stat-card.danger { background-color: #600109ff; border-left: 4px solid #dc3545; }
        .stat-value { font-size: 1.75rem; font-weight: 600; }
        .stat-label { color: #6c757d; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; }
    </style>
</head>
<body class="bg-light">
    <?php include 'includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Sales Reports</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="exportPdf">
                                <i class="bi bi-file-earmark-pdf"></i> Export PDF
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="exportExcel">
                                <i class="bi bi-file-earmark-excel"></i> Export Excel
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Date Range Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-3">
                                <label for="start_date" class="form-label">Start Date</label>
                                <input type="date" class="form-control" id="start_date" name="start_date" 
                                       value="<?php echo $start_date; ?>" max="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="end_date" class="form-label">End Date</label>
                                <input type="date" class="form-control" id="end_date" name="end_date" 
                                       value="<?php echo $end_date; ?>" max="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-funnel"></i> Apply Filter
                                </button>
                                <a href="reports.php" class="btn btn-outline-secondary ms-2">
                                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Summary Cards (NO TAX CARD) -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="stat-card primary">
                            <div class="stat-value"><?php echo $sales_summary['total_orders']; ?></div>
                            <div class="stat-label">Total Orders</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card success">
                            <div class="stat-value">₱<?php echo number_format($sales_summary['total_sales'], 2); ?></div>
                            <div class="stat-label">Total Sales</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card danger">
                            <div class="stat-value">₱<?php echo number_format($sales_summary['total_sales'], 2); ?></div>
                            <div class="stat-label">Total Amount</div>
                        </div>
                    </div>
                </div>
                
                <!-- Sales Chart -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Sales Overview</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="salesChart" height="300"></canvas>
                    </div>
                </div>
                
                <div class="row">
                    <!-- Top Selling Products -->
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Top Selling Products</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th class="text-end">Quantity Sold</th>
                                                <th class="text-end">Revenue</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($top_products as $product): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                                    <td class="text-end"><?php echo number_format($product['total_quantity']); ?></td>
                                                    <td class="text-end">₱<?php echo number_format($product['total_revenue'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                            <?php if (empty($top_products)): ?>
                                                <tr>
                                                    <td colspan="3" class="text-center">No sales data available</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Sales by Category -->
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Sales by Category</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Category</th>
                                                <th class="text-end">Orders</th>
                                                <th class="text-end">Quantity</th>
                                                <th class="text-end">Revenue</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($category_sales as $category): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($category['category_name']); ?></td>
                                                    <td class="text-end"><?php echo $category['order_count']; ?></td>
                                                    <td class="text-end"><?php echo number_format($category['total_quantity']); ?></td>
                                                    <td class="text-end">₱<?php echo number_format($category['total_revenue'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                            <?php if (empty($category_sales)): ?>
                                                <tr>
                                                    <td colspan="4" class="text-center">No category sales data available</td>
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

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Sales Chart
        const ctx = document.getElementById('salesChart').getContext('2d');
        const salesChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chart_labels); ?>,
                datasets: [{
                    label: 'Daily Sales',
                    data: <?php echo json_encode($chart_data); ?>,
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    borderColor: 'rgba(13, 110, 253, 1)',
                    borderWidth: 2,
                    tension: 0.3,
                    fill: true,
                    pointBackgroundColor: 'rgba(13, 110, 253, 1)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return '₱' + context.raw.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₱' + value.toLocaleString('en-US', {minimumFractionDigits: 0, maximumFractionDigits: 0});
                            }
                        }
                    }
                }
            }
        });

        // Export buttons
        document.getElementById('exportPdf').addEventListener('click', function() {
            alert('PDF export functionality would be implemented here');
        });

        document.getElementById('exportExcel').addEventListener('click', function() {
            alert('Excel export functionality would be implemented here');
        });

        // Set max date for end date picker
        document.getElementById('start_date').addEventListener('change', function() {
            document.getElementById('end_date').min = this.value;
        });

        document.getElementById('end_date').addEventListener('change', function() {
            document.getElementById('start_date').max = this.value;
        });
    </script>
</body>
</html>