<?php
require_once dirname(__DIR__, 2) . '/views/partials/customer-header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to view your cart";
    header('Location: ../auth/login.php');
    exit;
}

try {
    $pdo = require dirname(__DIR__, 2) . '/src/Config/database.php';
    
    // Get cart items with product and vendor details
    $stmt = $pdo->prepare("
        SELECT 
            c.*,
            p.name as product_name,
            p.image_url,
            p.price,
            p.discount_percent,
            p.stock_quantity,
            v.business_name as vendor_name
        FROM cart_items c
        JOIN products p ON c.product_id = p.id
        JOIN users v ON p.vendor_id = v.id
        WHERE c.customer_id = :customer_id
        ORDER BY c.created_at DESC
    ");
    $stmt->execute(['customer_id' => $_SESSION['user_id']]);
    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate totals
    $subtotal = 0;
    $discount = 0;
    $shipping = 0;
    
    foreach ($cartItems as &$item) {
        $originalPrice = $item['price'] * $item['quantity'];
        $item['total'] = $originalPrice;
        
        if ($item['discount_percent'] > 0) {
            $discountAmount = $originalPrice * ($item['discount_percent'] / 100);
            $item['total'] -= $discountAmount;
            $discount += $discountAmount;
        }
        
        $subtotal += $item['total'];
    }
    
    // Calculate shipping (free if subtotal > 1000)
    $shipping = $subtotal > 1000 ? 0 : 100;
    $total = $subtotal + $shipping;

} catch (Exception $e) {
    error_log("Error in cart: " . $e->getMessage());
    $_SESSION['error'] = "Failed to load cart items. Please try again later.";
    $cartItems = [];
    $subtotal = $discount = $shipping = $total = 0;
}
?>

<div class="main-content">
    <div class="cart-header">
        <h1>Shopping Cart</h1>
        <span class="item-count"><?php echo count($cartItems); ?> items</span>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?php 
            echo htmlspecialchars($_SESSION['error']);
            unset($_SESSION['error']);
            ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?php 
            echo htmlspecialchars($_SESSION['success']);
            unset($_SESSION['success']);
            ?>
        </div>
    <?php endif; ?>

    <?php if (empty($cartItems)): ?>
        <div class="empty-cart">
            <img src="../../assets/images/empty-cart.svg" alt="Empty Cart" class="empty-image">
            <h2>Your cart is empty</h2>
            <p>Browse our products and add items to your cart</p>
            <a href="products.php" class="btn-primary">Continue Shopping</a>
        </div>
    <?php else: ?>
        <div class="cart-grid">
            <!-- Cart Items -->
            <div class="cart-items">
                <?php foreach ($cartItems as $item): ?>
                    <div class="cart-item" data-product-id="<?php echo $item['product_id']; ?>">
                        <div class="item-image">
                            <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                        </div>
                        
                        <div class="item-details">
                            <div class="item-info">
                                <h3 class="item-name">
                                    <a href="product-details.php?id=<?php echo $item['product_id']; ?>">
                                        <?php echo htmlspecialchars($item['product_name']); ?>
                                    </a>
                                </h3>
                                <p class="vendor-name">Sold by: <?php echo htmlspecialchars($item['vendor_name']); ?></p>
                                
                                <?php if ($item['stock_quantity'] < 5): ?>
                                    <p class="stock-warning">
                                        Only <?php echo $item['stock_quantity']; ?> items left in stock
                                    </p>
                                <?php endif; ?>
                            </div>
                            
                            <div class="item-price">
                                <?php if ($item['discount_percent'] > 0): ?>
                                    <span class="original-price">
                                        ₱<?php echo number_format($item['price'], 2); ?>
                                    </span>
                                    <span class="discounted-price">
                                        ₱<?php echo number_format($item['price'] * (1 - $item['discount_percent']/100), 2); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="current-price">
                                        ₱<?php echo number_format($item['price'], 2); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="item-actions">
                            <div class="quantity-selector">
                                <button type="button" class="qty-btn minus" 
                                        onclick="updateCartQuantity(<?php echo $item['product_id']; ?>, -1)">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <input type="number" class="quantity-input" 
                                       value="<?php echo $item['quantity']; ?>" 
                                       min="1" max="<?php echo $item['stock_quantity']; ?>"
                                       onchange="updateCartQuantity(<?php echo $item['product_id']; ?>, 0, this.value)">
                                <button type="button" class="qty-btn plus" 
                                        onclick="updateCartQuantity(<?php echo $item['product_id']; ?>, 1)">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            
                            <div class="item-total">
                                ₱<?php echo number_format($item['total'], 2); ?>
                            </div>
                            
                            <button type="button" class="btn-remove" 
                                    onclick="removeFromCart(<?php echo $item['product_id']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Order Summary -->
            <div class="order-summary">
                <h2>Order Summary</h2>
                
                <div class="summary-items">
                    <div class="summary-item">
                        <span>Subtotal</span>
                        <span>₱<?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    
                    <?php if ($discount > 0): ?>
                        <div class="summary-item discount">
                            <span>Discount</span>
                            <span>-₱<?php echo number_format($discount, 2); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="summary-item">
                        <span>Shipping</span>
                        <?php if ($shipping > 0): ?>
                            <span>₱<?php echo number_format($shipping, 2); ?></span>
                        <?php else: ?>
                            <span class="free-shipping">FREE</span>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($shipping > 0): ?>
                        <div class="shipping-note">
                            Add ₱<?php echo number_format(1000 - $subtotal, 2); ?> more to get FREE shipping
                        </div>
                    <?php endif; ?>
                    
                    <div class="summary-total">
                        <span>Total</span>
                        <span>₱<?php echo number_format($total, 2); ?></span>
                    </div>
                </div>
                
                <button class="btn-primary checkout-btn" onclick="proceedToCheckout()">
                    Proceed to Checkout
                </button>
                
                <a href="products.php" class="btn-secondary continue-shopping">
                    Continue Shopping
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
    .main-content {
        padding: 2rem;
        max-width: 1200px;
        margin: 0 auto;
    }

    .cart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
    }

    .cart-header h1 {
        margin: 0;
        color: var(--text-color);
    }

    .item-count {
        color: #666;
        font-size: 0.875rem;
    }

    /* Empty Cart */
    .empty-cart {
        text-align: center;
        padding: 3rem;
    }

    .empty-image {
        width: 200px;
        height: 200px;
        margin-bottom: 1rem;
    }

    .empty-cart h2 {
        margin: 0 0 0.5rem 0;
        color: var(--text-color);
    }

    .empty-cart p {
        color: #666;
        margin: 0 0 1.5rem 0;
    }

    /* Cart Grid */
    .cart-grid {
        display: grid;
        grid-template-columns: 1fr 300px;
        gap: 2rem;
    }

    /* Cart Items */
    .cart-items {
        display: grid;
        gap: 1rem;
    }

    .cart-item {
        display: grid;
        grid-template-columns: auto 1fr auto;
        gap: 1.5rem;
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .item-image {
        width: 100px;
        height: 100px;
        border-radius: 6px;
        overflow: hidden;
    }

    .item-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .item-details {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .item-name {
        margin: 0 0 0.5rem 0;
        font-size: 1.125rem;
    }

    .item-name a {
        color: var(--text-color);
        text-decoration: none;
    }

    .vendor-name {
        color: #666;
        font-size: 0.875rem;
        margin: 0;
    }

    .stock-warning {
        color: #dc2626;
        font-size: 0.875rem;
        margin: 0.5rem 0 0 0;
    }

    .item-price {
        margin-top: 0.5rem;
    }

    .original-price {
        color: #666;
        text-decoration: line-through;
        font-size: 0.875rem;
        margin-right: 0.5rem;
    }

    .discounted-price,
    .current-price {
        color: var(--primary-color);
        font-weight: 600;
    }

    .item-actions {
        display: flex;
        align-items: center;
        gap: 1.5rem;
    }

    .quantity-selector {
        display: flex;
        align-items: center;
        border: 1px solid #ddd;
        border-radius: 6px;
        overflow: hidden;
    }

    .qty-btn {
        background: #f8f9fa;
        border: none;
        padding: 0.5rem;
        cursor: pointer;
        color: #666;
    }

    .qty-btn:hover {
        background: #e9ecef;
    }

    .quantity-input {
        width: 50px;
        text-align: center;
        border: none;
        border-left: 1px solid #ddd;
        border-right: 1px solid #ddd;
        font-size: 0.875rem;
    }

    .item-total {
        font-weight: 600;
        color: var(--text-color);
        min-width: 80px;
        text-align: right;
    }

    .btn-remove {
        background: none;
        border: none;
        color: #dc2626;
        cursor: pointer;
        padding: 0.5rem;
    }

    .btn-remove:hover {
        color: #991b1b;
    }

    /* Order Summary */
    .order-summary {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        position: sticky;
        top: 2rem;
    }

    .order-summary h2 {
        margin: 0 0 1.5rem 0;
        color: var(--text-color);
    }

    .summary-items {
        display: grid;
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    .summary-item {
        display: flex;
        justify-content: space-between;
        color: #666;
    }

    .summary-item.discount {
        color: #059669;
    }

    .free-shipping {
        color: #059669;
        font-weight: 600;
    }

    .shipping-note {
        font-size: 0.875rem;
        color: #666;
        text-align: center;
        padding: 0.75rem;
        background: #f8f9fa;
        border-radius: 6px;
        margin: 1rem 0;
    }

    .summary-total {
        display: flex;
        justify-content: space-between;
        font-weight: 600;
        color: var(--text-color);
        font-size: 1.125rem;
        padding-top: 1rem;
        border-top: 1px solid #eee;
    }

    .checkout-btn {
        width: 100%;
        margin-bottom: 1rem;
    }

    .continue-shopping {
        display: block;
        text-align: center;
        text-decoration: none;
    }

    @media (max-width: 768px) {
        .main-content {
            padding: 1rem;
        }

        .cart-grid {
            grid-template-columns: 1fr;
        }

        .cart-item {
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .item-image {
            width: 100%;
            height: 200px;
        }

        .item-actions {
            flex-wrap: wrap;
            justify-content: space-between;
        }

        .order-summary {
            position: static;
        }
    }
</style>

<script>
async function updateCartQuantity(productId, change, newValue = null) {
    const quantityInput = document.querySelector(`.cart-item[data-product-id="${productId}"] .quantity-input`);
    const currentQuantity = parseInt(quantityInput.value);
    const maxQuantity = parseInt(quantityInput.max);
    
    let quantity;
    if (newValue !== null) {
        quantity = parseInt(newValue);
    } else {
        quantity = currentQuantity + change;
    }
    
    // Validate quantity
    if (quantity < 1 || quantity > maxQuantity) {
        return;
    }

    try {
        const response = await fetch('../api/cart/update.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                product_id: productId,
                quantity: quantity
            })
        });

        const data = await response.json();
        if (data.success) {
            // Refresh the page to update totals
            window.location.reload();
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        console.error('Error updating cart:', error);
        alert('Failed to update cart. Please try again.');
    }
}

async function removeFromCart(productId) {
    if (!confirm('Are you sure you want to remove this item from your cart?')) {
        return;
    }

    try {
        const response = await fetch('../api/cart/remove.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                product_id: productId
            })
        });

        const data = await response.json();
        if (data.success) {
            // Remove the item from DOM and refresh totals
            const item = document.querySelector(`.cart-item[data-product-id="${productId}"]`);
            item.remove();
            
            // Refresh the page if cart is empty
            if (document.querySelectorAll('.cart-item').length === 0) {
                window.location.reload();
            } else {
                // Update totals without refreshing
                updateOrderSummary();
            }
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        console.error('Error removing from cart:', error);
        alert('Failed to remove item from cart. Please try again.');
    }
}

function proceedToCheckout() {
    window.location.href = 'checkout.php';
}

// Update order summary without refreshing
async function updateOrderSummary() {
    try {
        const response = await fetch('../api/cart/summary.php');
        const data = await response.json();
        
        if (data.success) {
            document.querySelector('.summary-item:first-child span:last-child').textContent = 
                `₱${data.subtotal.toFixed(2)}`;
            
            if (data.discount > 0) {
                document.querySelector('.summary-item.discount span:last-child').textContent = 
                    `-₱${data.discount.toFixed(2)}`;
            }
            
            const shippingElement = document.querySelector('.summary-item:nth-child(3) span:last-child');
            if (data.shipping > 0) {
                shippingElement.textContent = `₱${data.shipping.toFixed(2)}`;
                document.querySelector('.shipping-note').textContent = 
                    `Add ₱${(1000 - data.subtotal).toFixed(2)} more to get FREE shipping`;
            } else {
                shippingElement.textContent = 'FREE';
                document.querySelector('.shipping-note').style.display = 'none';
            }
            
            document.querySelector('.summary-total span:last-child').textContent = 
                `₱${data.total.toFixed(2)}`;
        }
    } catch (error) {
        console.error('Error updating summary:', error);
    }
}
</script>

<?php require_once dirname(__DIR__, 2) . '/views/partials/footer.php'; ?> 