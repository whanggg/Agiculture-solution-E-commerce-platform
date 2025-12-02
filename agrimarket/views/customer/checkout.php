<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../partials/customer-header.php';

// Check if cart is empty
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    $_SESSION['error'] = "Your cart is empty";
    header('Location: /customer/cart.php');
    exit;
}

// Get cart items with product details
$cartItems = [];
$total = 0;

$sql = "SELECT p.*, v.business_name as vendor_name 
        FROM products p 
        JOIN vendors v ON p.vendor_id = v.id 
        WHERE p.id = :id";
$stmt = $pdo->prepare($sql);

foreach ($_SESSION['cart'] as $productId => $quantity) {
    $stmt->execute(['id' => $productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($product) {
        $subtotal = $product['price'] * $quantity;
        $cartItems[] = [
            'product' => $product,
            'quantity' => $quantity,
            'subtotal' => $subtotal
        ];
        $total += $subtotal;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    // Validate shipping address
    if (empty($_POST['shipping_address'])) {
        $errors['shipping_address'] = "Shipping address is required";
    }
    
    // Validate payment method
    if (empty($_POST['payment_method'])) {
        $errors['payment_method'] = "Payment method is required";
    }
    
    if (empty($errors)) {
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Create order
            $sql = "INSERT INTO orders (customer_id, total_amount, shipping_address, payment_method) 
                    VALUES (:customer_id, :total_amount, :shipping_address, :payment_method)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'customer_id' => $_SESSION['user']['id'],
                'total_amount' => $total,
                'shipping_address' => $_POST['shipping_address'],
                'payment_method' => $_POST['payment_method']
            ]);
            
            $orderId = $pdo->lastInsertId();
            
            // Create order items
            $sql = "INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) 
                    VALUES (:order_id, :product_id, :quantity, :unit_price, :subtotal)";
            $stmt = $pdo->prepare($sql);
            
            foreach ($cartItems as $item) {
                $stmt->execute([
                    'order_id' => $orderId,
                    'product_id' => $item['product']['id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['product']['price'],
                    'subtotal' => $item['subtotal']
                ]);
                
                // Update product stock
                $sql = "UPDATE products 
                        SET stock_quantity = stock_quantity - :quantity 
                        WHERE id = :id";
                $updateStmt = $pdo->prepare($sql);
                $updateStmt->execute([
                    'quantity' => $item['quantity'],
                    'id' => $item['product']['id']
                ]);
            }
            
            // Create notification for customer
            $sql = "INSERT INTO notifications (user_id, title, message, type) 
                    VALUES (:user_id, :title, :message, :type)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'user_id' => $_SESSION['user']['id'],
                'title' => 'Order Placed Successfully',
                'message' => "Your order #$orderId has been placed and is being processed.",
                'type' => 'order'
            ]);
            
            // Commit transaction
            $pdo->commit();
            
            // Clear cart
            unset($_SESSION['cart']);
            
            // Redirect to order confirmation
            $_SESSION['success'] = "Order placed successfully!";
            header("Location: /customer/order-details.php?id=$orderId");
            exit;
            
        } catch (\Exception $e) {
            // Rollback transaction on error
            $pdo->rollBack();
            error_log("Failed to place order: " . $e->getMessage());
            $_SESSION['error'] = "Failed to place order. Please try again.";
        }
    }
}
?>

<div class="container py-4">
    <div class="row">
        <!-- Checkout Form -->
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Checkout</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <!-- Shipping Address -->
                        <div class="mb-4">
                            <h6>Shipping Address</h6>
                            <div class="form-group">
                                <textarea name="shipping_address" class="form-control <?= isset($errors['shipping_address']) ? 'is-invalid' : '' ?>" 
                                          rows="3" placeholder="Enter your complete shipping address"><?= $_POST['shipping_address'] ?? '' ?></textarea>
                                <?php if (isset($errors['shipping_address'])): ?>
                                    <div class="invalid-feedback"><?= $errors['shipping_address'] ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Payment Method -->
                        <div class="mb-4">
                            <h6>Payment Method</h6>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="payment_method" 
                                       id="cod" value="cod" <?= ($_POST['payment_method'] ?? '') === 'cod' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="cod">
                                    Cash on Delivery
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="payment_method" 
                                       id="gcash" value="gcash" <?= ($_POST['payment_method'] ?? '') === 'gcash' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="gcash">
                                    GCash
                                </label>
                            </div>
                            <?php if (isset($errors['payment_method'])): ?>
                                <div class="text-danger small"><?= $errors['payment_method'] ?></div>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="btn btn-primary">Place Order</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Order Summary</h5>
                </div>
                <div class="card-body">
                    <?php foreach ($cartItems as $item): ?>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h6 class="mb-0"><?= htmlspecialchars($item['product']['name']) ?></h6>
                                <small class="text-muted">
                                    <?= $item['quantity'] ?> x ₱<?= number_format($item['product']['price'], 2) ?>
                                </small>
                            </div>
                            <span>₱<?= number_format($item['subtotal'], 2) ?></span>
                        </div>
                    <?php endforeach; ?>

                    <hr>
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Total</h6>
                        <h5 class="mb-0">₱<?= number_format($total, 2) ?></h5>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?> 