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

// Get products for the POS
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE p.stock > 0 
          ORDER BY p.name";
$stmt = $db->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories for filtering
$query = "SELECT * FROM categories ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .product-card {
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            border-color: #0d6efd;
        }
        .product-card:active {
            transform: translateY(-2px);
        }
        .category-btn {
            margin: 2px;
        }
        #cart {
            position: sticky;
            top: 1rem;
        }
        .cart-item-quantity {
            width: 60px;
            text-align: center;
        }
    </style>
</head>
<body class="bg-light">
    <?php include 'includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">New Order</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="newOrderBtn">
                                <i class="bi bi-plus-circle"></i> New Order
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <!-- Products Grid -->
                    <div class="col-md-8">
                        <!-- Category Filters -->
                        <div class="mb-3">
                            <button class="btn btn-sm btn-primary category-btn active" data-category="all">All</button>
                            <?php foreach ($categories as $category): ?>
                                <button class="btn btn-sm btn-outline-secondary category-btn" 
                                        data-category="<?php echo $category['id']; ?>">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Search Box -->
                        <div class="input-group mb-3">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="text" id="productSearch" class="form-control" placeholder="Search products...">
                        </div>
                        
                        <!-- Products Grid -->
                        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3" id="productsGrid">
                            <?php foreach ($products as $product): ?>
                                <div class="col product-item" 
                                     data-category="<?php echo $product['category_id']; ?>" 
                                     data-name="<?php echo strtolower(htmlspecialchars($product['name'])); ?>">
                                    <div class="card h-100 product-card" 
                                         data-product='<?php echo htmlspecialchars(json_encode($product), ENT_QUOTES, 'UTF-8'); ?>'>
                                        <div class="card-body p-2">
                                            <h6 class="card-title mb-1"><?php echo htmlspecialchars($product['name']); ?></h6>
                                            <p class="card-text text-muted small mb-1"><?php echo htmlspecialchars($product['category_name']); ?></p>
                                            <p class="card-text fw-bold mb-0 text-primary">₱<?php echo number_format($product['price'], 2); ?></p>
                                            <small class="text-muted">Stock: <?php echo $product['stock']; ?></small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Order Summary -->
                    <div class="col-md-4">
                        <div class="card" id="cart">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">Order Summary</h5>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                    <table class="table table-hover mb-0" id="cartTable">
                                        <thead class="sticky-top bg-white">
                                            <tr>
                                                <th>Item</th>
                                                <th class="text-center">Qty</th>
                                                <th class="text-end">Price</th>
                                                <th class="text-end">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody id="cartItems">
                                            <tr class="text-center text-muted">
                                                <td colspan="4" class="py-4">
                                                    <i class="bi bi-cart3 fs-1 d-block mb-2"></i>
                                                    <p class="mb-0">Cart is empty</p>
                                                    <small>Click on products to add</small>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <div class="p-3 border-top">
                                    <div class="d-flex justify-content-between fw-bold fs-5">
                                        <span>Total:</span>
                                        <span id="total">₱0.00</span>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <button class="btn btn-primary w-100 mb-2" id="checkoutBtn" disabled>
                                            <i class="bi bi-credit-card me-2"></i> Checkout
                                        </button>
                                        <button class="btn btn-outline-secondary w-100" id="clearCartBtn">
                                            <i class="bi bi-x-circle me-2"></i> Clear Cart
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Checkout Modal -->
    <div class="modal fade" id="checkoutModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Complete Order</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="checkoutForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="customerName" class="form-label">Customer Name</label>
                            <input type="text" class="form-control" id="customerName" placeholder="Walk-in Customer">
                        </div>
                        <div class="mb-3">
                            <label for="paymentMethod" class="form-label">Payment Method</label>
                            <select class="form-select" id="paymentMethod" required>
                                <option value="cash" selected>Cash</option>
                                <option value="credit_card">Credit Card</option>
                                <option value="gcash">GCash</option>
                                <option value="bank_transfer">Bank Transfer</option>
                            </select>
                        </div>
                        <div class="mb-3" id="amountTenderedGroup">
                            <label for="amountTendered" class="form-label">Amount Tendered</label>
                            <input type="number" class="form-control" id="amountTendered" step="0.01" min="0">
                            <div class="form-text mt-2">Change: <span id="changeAmount" class="fw-bold text-success">₱0.00</span></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="completeOrderBtn">Complete Order</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Cart functionality
        let cart = [];
        let cartTotal = 0;
        
        // Add to cart function
        function addToCart(product) {
            console.log('Adding to cart:', product);
            
            if (!product || !product.id) {
                console.error('Invalid product data:', product);
                alert('Invalid product data');
                return;
            }
            
            const existingItem = cart.find(item => item.id === product.id);
            
            if (existingItem) {
                if (existingItem.quantity < product.stock) {
                    existingItem.quantity++;
                } else {
                    alert('Not enough stock available for ' + product.name);
                    return;
                }
            } else {
                if (product.stock > 0) {
                    cart.push({
                        id: product.id,
                        name: product.name,
                        price: parseFloat(product.price),
                        stock: parseInt(product.stock),
                        quantity: 1
                    });
                } else {
                    alert('Product out of stock');
                    return;
                }
            }
            
            updateCart();
        }
        
        // Update cart display
        function updateCart() {
            const cartItems = document.getElementById('cartItems');
            cartItems.innerHTML = '';
            
            let total = 0;
            
            if (cart.length === 0) {
                cartItems.innerHTML = `
                    <tr class="text-center text-muted">
                        <td colspan="4" class="py-4">
                            <i class="bi bi-cart3 fs-1 d-block mb-2"></i>
                            <p class="mb-0">Cart is empty</p>
                            <small>Click on products to add</small>
                        </td>
                    </tr>
                `;
                document.getElementById('checkoutBtn').disabled = true;
            } else {
                cart.forEach((item, index) => {
                    const itemTotal = item.price * item.quantity;
                    total += itemTotal;
                    
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <strong>${item.name}</strong><br>
                                    <small class="text-muted">₱${item.price.toFixed(2)} each</small>
                                </div>
                                <button class="btn btn-sm btn-outline-danger ms-2" onclick="removeFromCart(${index})" type="button">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </td>
                        <td class="text-center align-middle">
                            <div class="btn-group btn-group-sm" role="group">
                                <button class="btn btn-outline-secondary" type="button" onclick="updateQuantity(${index}, -1)">-</button>
                                <input type="number" class="form-control form-control-sm text-center cart-item-quantity" 
                                       value="${item.quantity}" min="1" max="${item.stock}" 
                                       onchange="updateQuantityInput(${index}, this.value)" 
                                       style="width: 50px; border-left: 0; border-right: 0;">
                                <button class="btn btn-outline-secondary" type="button" onclick="updateQuantity(${index}, 1)">+</button>
                            </div>
                        </td>
                        <td class="text-end align-middle">₱${item.price.toFixed(2)}</td>
                        <td class="text-end align-middle fw-bold">₱${itemTotal.toFixed(2)}</td>
                    `;
                    cartItems.appendChild(row);
                });
                
                document.getElementById('checkoutBtn').disabled = false;
            }
            
            cartTotal = total;
            document.getElementById('total').textContent = `₱${total.toFixed(2)}`;
        }
        
        // Remove item from cart
        function removeFromCart(index) {
            if (confirm('Remove this item from cart?')) {
                cart.splice(index, 1);
                updateCart();
            }
        }
        
        // Update item quantity
        function updateQuantity(index, change) {
            const newQuantity = cart[index].quantity + change;
            
            if (newQuantity > 0 && newQuantity <= cart[index].stock) {
                cart[index].quantity = newQuantity;
                updateCart();
            } else if (newQuantity > cart[index].stock) {
                alert('Not enough stock available');
            }
        }
        
        // Update quantity from input
        function updateQuantityInput(index, value) {
            const quantity = parseInt(value) || 1;
            const maxStock = cart[index].stock;
            
            if (quantity > 0 && quantity <= maxStock) {
                cart[index].quantity = quantity;
            } else if (quantity > maxStock) {
                cart[index].quantity = maxStock;
                alert('Maximum stock available: ' + maxStock);
            } else {
                cart[index].quantity = 1;
            }
            
            updateCart();
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            const productCards = document.querySelectorAll('.product-card');
            
            productCards.forEach(function(card) {
                card.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    try {
                        const productData = this.getAttribute('data-product');
                        if (productData) {
                            const product = JSON.parse(productData);
                            addToCart(product);
                        }
                    } catch (error) {
                        console.error('Error adding to cart:', error);
                        alert('Error adding product to cart. Please try again.');
                    }
                });
            });
            
            updateCart();
        });
        
        // Clear cart button
        document.getElementById('clearCartBtn').addEventListener('click', () => {
            if (cart.length === 0) return;
            
            if (confirm('Are you sure you want to clear the cart?')) {
                cart = [];
                updateCart();
            }
        });
        
        // New order button
        document.getElementById('newOrderBtn').addEventListener('click', () => {
            if (cart.length === 0) return;
            
            if (confirm('Start a new order? This will clear the current cart.')) {
                cart = [];
                updateCart();
            }
        });
        
        // Checkout button
        document.getElementById('checkoutBtn').addEventListener('click', () => {
            if (cart.length === 0) return;
            
            const checkoutModal = new bootstrap.Modal(document.getElementById('checkoutModal'));
            checkoutModal.show();
            
            document.getElementById('amountTendered').value = cartTotal.toFixed(2);
            calculateChange();
        });
        
        // Payment method change handler
        document.getElementById('paymentMethod').addEventListener('change', function() {
            const amountTenderedGroup = document.getElementById('amountTenderedGroup');
            if (this.value === 'cash') {
                amountTenderedGroup.style.display = 'block';
            } else {
                amountTenderedGroup.style.display = 'none';
            }
        });
        
        // Handle amount tendered input
        document.getElementById('amountTendered').addEventListener('input', calculateChange);
        
        function calculateChange() {
            const amount = parseFloat(document.getElementById('amountTendered').value) || 0;
            const change = amount - cartTotal;
            
            const changeElement = document.getElementById('changeAmount');
            if (change >= 0) {
                changeElement.textContent = `₱${change.toFixed(2)}`;
                changeElement.className = 'fw-bold text-success';
            } else {
                changeElement.textContent = `₱${Math.abs(change).toFixed(2)} short`;
                changeElement.className = 'fw-bold text-danger';
            }
        }
        
        // Checkout form submission
        document.getElementById('checkoutForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            if (cart.length === 0) {
                alert('Please add items to the cart before checking out.');
                return;
            }
            
            const paymentMethod = document.getElementById('paymentMethod').value;
            const amountTendered = parseFloat(document.getElementById('amountTendered').value) || 0;
            
            if (paymentMethod === 'cash' && amountTendered < cartTotal) {
                alert('Amount tendered must be greater than or equal to the total amount (₱' + cartTotal.toFixed(2) + ')');
                return;
            }
            
            const submitBtn = document.getElementById('completeOrderBtn');
            const originalBtnText = submitBtn.innerHTML;
            
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...';
            
            try {
                const orderData = {
                    customerName: document.getElementById('customerName').value.trim() || 'Walk-in Customer',
                    paymentMethod: paymentMethod,
                    amountTendered: amountTendered,
                    items: cart.map(item => ({
                        id: parseInt(item.id),
                        name: item.name,
                        price: parseFloat(item.price),
                        quantity: parseInt(item.quantity)
                    }))
                };
                
                const response = await fetch('create_order.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(orderData),
                    credentials: 'same-origin'
                });
                
                const result = await response.json();

                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                if (!result.success) {
                    throw new Error(result.message || 'Failed to process your order. Please try again.');
                }

                const modal = bootstrap.Modal.getInstance(document.getElementById('checkoutModal'));
                modal.hide();
                
                alert('Order #' + String(result.order_id).padStart(6, '0') + ' has been placed successfully!');

                document.getElementById('checkoutForm').reset();
                cart = [];
                updateCart();
                
                setTimeout(() => {
                    location.reload();
                }, 1000);
                
            } catch (err) {
                console.error('Order submission error:', err);
                alert('Error: ' + (err.message || 'An error occurred while processing your order. Please try again.'));
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            }
        });
        
        // Category filter
        document.querySelectorAll('.category-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const category = this.dataset.category;
                
                document.querySelectorAll('.category-btn').forEach(b => {
                    b.classList.remove('active', 'btn-primary');
                    b.classList.add('btn-outline-secondary');
                });
                this.classList.remove('btn-outline-secondary');
                this.classList.add('active', 'btn-primary');
                
                document.querySelectorAll('.product-item').forEach(product => {
                    if (category === 'all' || product.dataset.category === category) {
                        product.style.display = 'block';
                    } else {
                        product.style.display = 'none';
                    }
                });
            });
        });
        
        // Product search
        document.getElementById('productSearch').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            
            document.querySelectorAll('.product-item').forEach(product => {
                const productName = product.dataset.name;
                
                if (productName.includes(searchTerm)) {
                    product.style.display = 'block';
                } else {
                    product.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>