<?php
session_start();

// Only logged-in users can access; optionally restrict to admin in future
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

$success = '';
$error = '';

// Fetch order
$orderQuery = "SELECT * FROM orders WHERE id = :id";
$stmt = $db->prepare($orderQuery);
$stmt->bindParam(':id', $orderId, PDO::PARAM_INT);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header("Location: orders.php");
    exit();
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'] ?? $order['status'];

    if (!in_array($status, ['pending', 'completed', 'cancelled'], true)) {
        $error = 'Invalid status selected.';
    } else {
        $updateQuery = "UPDATE orders SET status = :status WHERE id = :id";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->bindParam(':status', $status);
        $updateStmt->bindParam(':id', $orderId, PDO::PARAM_INT);
        $updateStmt->execute();

        $success = 'Order status updated successfully.';
        $order['status'] = $status;
    }
}

$page_title = 'Edit Order';

include 'includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Edit Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="orders.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Orders
                    </a>
                </div>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($success); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Order Details</h5>
                        </div>
                        <div class="card-body">
                            <p class="mb-2">
                                <strong>Customer:</strong><br>
                                <?php echo htmlspecialchars($order['customer_name'] ?: 'Walk-in Customer'); ?>
                            </p>
                            <p class="mb-2">
                                <strong>Table #:</strong><br>
                                <?php echo htmlspecialchars($order['table_number'] ?: '-'); ?>
                            </p>
                            <p class="mb-2">
                                <strong>Subtotal:</strong><br>
                                ₱<?php echo number_format($order['subtotal'], 2); ?>
                            </p>
                            <p class="mb-2">
                                <strong>Tax:</strong><br>
                                ₱<?php echo number_format($order['tax_amount'], 2); ?>
                            </p>
                            <p class="mb-2">
                                <strong>Total:</strong><br>
                                ₱<?php echo number_format($order['total_amount'], 2); ?>
                            </p>
                            <p class="mb-0">
                                <strong>Created At:</strong><br>
                                <?php echo date('M d, Y h:i A', strtotime($order['created_at'])); ?>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Update Status</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="edit_order.php?id=<?php echo $order['id']; ?>">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Order Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>
                                            Pending
                                        </option>
                                        <option value="completed" <?php echo $order['status'] === 'completed' ? 'selected' : ''; ?>>
                                            Completed
                                        </option>
                                        <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>
                                            Cancelled
                                        </option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-1"></i> Save Changes
                                </button>
                            </form>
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




