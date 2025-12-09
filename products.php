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

// Get categories for dropdown
$categories = [];
$query = "SELECT * FROM categories ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_product'])) {

        $name = $_POST['name'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        $category_id = $_POST['category_id'];
        $stock = $_POST['stock'];

        // Handle file upload
        $image = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $target_dir = "uploads/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }

            $file_extension = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
            $new_filename = uniqid() . '.' . $file_extension;
            $target_file = $target_dir . $new_filename;

            if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                $image = $new_filename;
            }
        }

        $query = "INSERT INTO products (name, description, price, category_id, stock, image)
                  VALUES (:name, :description, :price, :category_id, :stock, :image)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":name", $name);
        $stmt->bindParam(":description", $description);
        $stmt->bindParam(":price", $price);
        $stmt->bindParam(":category_id", $category_id);
        $stmt->bindParam(":stock", $stock);
        $stmt->bindParam(":image", $image);
        $stmt->execute();

        $_SESSION['success'] = "Product added successfully!";
        header("Location: products.php");
        exit();

    } elseif (isset($_POST['edit_product'])) {

        $id = $_POST['product_id'];
        $name = $_POST['name'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        $category_id = $_POST['category_id'];
        $stock = $_POST['stock'];

        $image_update = '';

        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $target_dir = "uploads/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }

            // Fetch old image
            $old_image_query = "SELECT image FROM products WHERE id = :id";
            $old_image_stmt = $db->prepare($old_image_query);
            $old_image_stmt->bindParam(":id", $id);
            $old_image_stmt->execute();
            $old_image = $old_image_stmt->fetch(PDO::FETCH_ASSOC)['image'];

            if ($old_image && file_exists("uploads/" . $old_image)) {
                unlink("uploads/" . $old_image);
            }

            $file_extension = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
            $new_filename = uniqid() . '.' . $file_extension;
            $target_file = $target_dir . $new_filename;

            if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                $image_update = ", image = :image";
            }
        }

        $query = "UPDATE products SET 
                  name = :name,
                  description = :description,
                  price = :price,
                  category_id = :category_id,
                  stock = :stock
                  {$image_update}
                  WHERE id = :id";

        $stmt = $db->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->bindParam(":name", $name);
        $stmt->bindParam(":description", $description);
        $stmt->bindParam(":price", $price);
        $stmt->bindParam(":category_id", $category_id);
        $stmt->bindParam(":stock", $stock);

        if (!empty($image_update)) {
            $stmt->bindParam(":image", $new_filename);
        }

        $stmt->execute();

        $_SESSION['success'] = "Product updated successfully!";
        header("Location: products.php");
        exit();

    } elseif (isset($_POST['delete_product'])) {

        $id = $_POST['product_id'];

        // Delete image file
        $image_query = "SELECT image FROM products WHERE id = :id";
        $image_stmt = $db->prepare($image_query);
        $image_stmt->bindParam(":id", $id);
        $image_stmt->execute();
        $image = $image_stmt->fetch(PDO::FETCH_ASSOC)['image'];

        if ($image && file_exists("uploads/" . $image)) {
            unlink("uploads/" . $image);
        }

        $query = "DELETE FROM products WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();

        $_SESSION['success'] = "Product deleted successfully!";
        header("Location: products.php");
        exit();
    }
}

// Fetch products list
$query = "SELECT p.*, c.name as category_name 
          FROM products p
          LEFT JOIN categories c ON p.category_id = c.id
          ORDER BY p.name";
$stmt = $db->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Products - POS System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<?php include 'includes/header.php'; ?>

<div class="container-fluid">
    <div class="row">

        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">

            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Products Management</h1>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
                    Add New Product
                </button>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= $_SESSION['success']; unset($_SESSION['success']); ?>
                    <button class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-body">
                    <table id="productsTable" class="table table-striped">
                        <thead>
                        <tr>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Actions</th>
                        </tr>
                        </thead>
                        <tbody>

                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><?= htmlspecialchars($product['name']); ?></td>
                                <td><?= htmlspecialchars($product['description']); ?></td>
                                <td><?= htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></td>
                                <td>₱<?= number_format($product['price'], 2); ?></td>
                                <td>
                                    <span class="badge bg-<?= $product['stock'] > 0 ? "success" : "danger"; ?>">
                                        <?= $product['stock']; ?> in stock
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-warning btn-sm edit-product"
                                            data-id="<?= $product['id']; ?>"
                                            data-name="<?= htmlspecialchars($product['name']); ?>"
                                            data-description="<?= htmlspecialchars($product['description']); ?>"
                                            data-price="<?= $product['price']; ?>"
                                            data-category="<?= $product['category_id']; ?>"
                                            data-stock="<?= $product['stock']; ?>">
                                        Edit
                                    </button>

                                    <form method="POST" class="d-inline"
                                          onsubmit="return confirm('Delete this product?');">
                                        <input type="hidden" name="product_id" value="<?= $product['id']; ?>">
                                        <button name="delete_product" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>


<!-- ADD PRODUCT MODAL -->
<div class="modal fade" id="addProductModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5>Add Product</h5>
                    <button class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <label>Name</label>
                    <input class="form-control" name="name" required>

                    <label>Description</label>
                    <textarea class="form-control" name="description"></textarea>

                    <label>Price</label>
                    <input class="form-control" type="number" step="0.01" name="price" required>

                    <label>Stock</label>
                    <input class="form-control" type="number" name="stock" required>

                    <label>Category</label>
                    <select class="form-control" name="category_id" required>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id']; ?>"><?= htmlspecialchars($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label>Image</label>
                    <input type="file" class="form-control" name="image">
                </div>

                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_product" class="btn btn-primary">Add</button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- EDIT PRODUCT MODAL -->
<div class="modal fade" id="editProductModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="product_id" id="edit_product_id">

                <div class="modal-header">
                    <h5>Edit Product</h5>
                    <button class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <label>Name</label>
                    <input class="form-control" id="edit_name" name="name" required>

                    <label>Description</label>
                    <textarea class="form-control" id="edit_description" name="description"></textarea>

                    <label>Price</label>
                    <input class="form-control" id="edit_price" name="price" type="number" step="0.01" required>

                    <label>Stock</label>
                    <input class="form-control" id="edit_stock" name="stock" type="number" required>

                    <label>Category</label>
                    <select class="form-control" id="edit_category_id" name="category_id" required>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id']; ?>"><?= htmlspecialchars($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label>Image</label>
                    <input class="form-control" type="file" name="image">
                </div>

                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_product" class="btn btn-primary">Save</button>
                </div>

            </form>
        </div>
    </div>
</div>


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function() {

    $('#productsTable').DataTable();

    // OPEN EDIT MODAL
    $('.edit-product').on('click', function() {

        $('#edit_product_id').val($(this).data('id'));
        $('#edit_name').val($(this).data('name'));
        $('#edit_description').val($(this).data('description'));
        $('#edit_price').val($(this).data('price'));
        $('#edit_category_id').val($(this).data('category'));
        $('#edit_stock').val($(this).data('stock'));

        new bootstrap.Modal(document.getElementById('editProductModal')).show();
    });

});
</script>

</body>
</html>
