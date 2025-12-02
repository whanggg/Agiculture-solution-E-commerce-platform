<?php
require_once dirname(__DIR__, 2) . '/views/partials/customer-header.php';

// Get order ID and validate access
$orderId = $_GET['id'] ?? null;
$userId = $_SESSION['user_id'] ?? null;

if (!$orderId || !$userId) {
    header('Location: orders.php');
    exit;
}

try {
    $pdo = require dirname(__DIR__, 2) . '/src/Config/database.php';
    
    // Fetch order details with security check
    $stmt = $pdo->prepare("
        SELECT 
            o.*,
            GROUP_CONCAT(DISTINCT v.business_name) as vendors,
            GROUP_CONCAT(DISTINCT v.phone) as vendor_phones
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.id
        LEFT JOIN vendors v ON p.vendor_id = v.id
        WHERE o.id = :order_id AND o.customer_id = :customer_id
        GROUP BY o.id
    ");
    $stmt->execute([
        'order_id' => $orderId,
        'customer_id' => $userId
    ]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        throw new Exception('Order not found');
    }

    // Fetch order items with product details
    $stmt = $pdo->prepare("
        SELECT 
            oi.*,
            p.name as product_name,
            p.image_url,
            v.business_name as vendor_name
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        JOIN vendors v ON p.vendor_id = v.id
        WHERE oi.order_id = :order_id
    ");
    $stmt->execute(['order_id' => $orderId]);
    $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    error_log("Error fetching order details: " . $e->getMessage());
    $_SESSION['error'] = "Unable to load order details. Please try again later.";
    header('Location: orders.php');
    exit;
}

// Helper function to format date
function formatDate($date) {
    return date('F j, Y g:i A', strtotime($date));
}
?>

<div class="main-content">
    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <a href="orders.php">My Orders</a>
        <i class="fas fa-chevron-right"></i>
        <span>Order #<?php echo htmlspecialchars($orderId); ?></span>
    </div>

    <!-- Order Header -->
    <div class="order-header-card">
        <div class="order-title">
            <h1>Order #<?php echo htmlspecialchars($orderId); ?></h1>
            <span class="status-badge <?php echo strtolower($order['status']); ?>">
                <?php echo ucfirst($order['status']); ?>
            </span>
        </div>
        <div class="order-meta">
            <div class="meta-item">
                <i class="fas fa-calendar"></i>
                <span>Ordered on <?php echo formatDate($order['created_at']); ?></span>
            </div>
            <div class="meta-item">
                <i class="fas fa-store"></i>
                <span>From <?php echo htmlspecialchars($order['vendors']); ?></span>
            </div>
        </div>
    </div>

    <div class="order-grid">
        <!-- Order Items -->
        <div class="order-section items-section">
            <h2>Order Items</h2>
            <div class="items-list">
                <?php foreach ($orderItems as $item): ?>
                    <div class="item-card">
                        <div class="item-image">
                            <img src="<?php echo htmlspecialchars($item['image_url'] ?? '../assets/images/placeholder.jpg'); ?>" 
                                 alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                        </div>
                        <div class="item-details">
                            <h3><?php echo htmlspecialchars($item['product_name']); ?></h3>
                            <p class="vendor">Sold by <?php echo htmlspecialchars($item['vendor_name']); ?></p>
                            <div class="item-meta">
                                <span class="quantity">Qty: <?php echo $item['quantity']; ?></span>
                                <span class="price">$<?php echo number_format($item['unit_price'], 2); ?> each</span>
                            </div>
                            <div class="subtotal">
                                Subtotal: $<?php echo number_format($item['subtotal'], 2); ?>
                            </div>
                        </div>
                        <?php if ($order['status'] === 'delivered'): ?>
                            <div class="item-actions">
                                <a href="../reviews/add.php?order_id=<?php echo $orderId; ?>&product_id=<?php echo $item['product_id']; ?>" 
                                   class="btn-secondary">
                                    Write Review
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="order-section summary-section">
            <h2>Order Summary</h2>
            <div class="summary-card">
                <div class="summary-row">
                    <span>Items Total</span>
                    <span>$<?php echo number_format($order['total_amount'], 2); ?></span>
                </div>
                <div class="summary-row">
                    <span>Shipping</span>
                    <span>Free</span>
                </div>
                <div class="summary-row total">
                    <span>Total</span>
                    <span>$<?php echo number_format($order['total_amount'], 2); ?></span>
                </div>
                <div class="payment-info">
                    <h3>Payment Information</h3>
                    <p>Method: <?php echo htmlspecialchars($order['payment_method']); ?></p>
                    <p>Status: <?php echo ucfirst($order['payment_status']); ?></p>
                </div>
            </div>

            <div class="shipping-card">
                <h3>Shipping Details</h3>
                <p class="address"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                <?php if ($order['status'] === 'shipped'): ?>
                    <div class="tracking-info">
                        <h4>Tracking Information</h4>
                        <p>Carrier: [Carrier Name]</p>
                        <p>Tracking Number: [Tracking Number]</p>
                        <a href="#" class="btn-link">Track Package</a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="vendor-card">
                <h3>Vendor Information</h3>
                <?php 
                $vendorNames = explode(',', $order['vendors']);
                $vendorPhones = explode(',', $order['vendor_phones']);
                foreach ($vendorNames as $index => $vendor): 
                ?>
                    <div class="vendor-info">
                        <p class="vendor-name"><?php echo htmlspecialchars($vendor); ?></p>
                        <?php if (isset($vendorPhones[$index])): ?>
                            <p class="vendor-phone">
                                <i class="fas fa-phone"></i>
                                <?php echo htmlspecialchars($vendorPhones[$index]); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Order Timeline -->
    <div class="timeline-section">
        <h2>Order Timeline</h2>
        <div class="timeline">
            <div class="timeline-item <?php echo $order['status'] !== 'cancelled' ? 'active' : ''; ?>">
                <div class="timeline-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="timeline-content">
                    <h3>Order Placed</h3>
                    <p><?php echo formatDate($order['created_at']); ?></p>
                </div>
            </div>

            <?php if ($order['status'] !== 'cancelled'): ?>
                <div class="timeline-item <?php echo in_array($order['status'], ['processing', 'shipped', 'delivered']) ? 'active' : ''; ?>">
                    <div class="timeline-icon">
                        <i class="fas fa-cog"></i>
                    </div>
                    <div class="timeline-content">
                        <h3>Processing</h3>
                        <p>Order is being prepared</p>
                    </div>
                </div>

                <div class="timeline-item <?php echo in_array($order['status'], ['shipped', 'delivered']) ? 'active' : ''; ?>">
                    <div class="timeline-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div class="timeline-content">
                        <h3>Shipped</h3>
                        <p>Order is on the way</p>
                    </div>
                </div>

                <div class="timeline-item <?php echo $order['status'] === 'delivered' ? 'active' : ''; ?>">
                    <div class="timeline-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="timeline-content">
                        <h3>Delivered</h3>
                        <p>Order completed</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="timeline-item active cancelled">
                    <div class="timeline-icon">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="timeline-content">
                        <h3>Cancelled</h3>
                        <p>Order has been cancelled</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    .main-content {
        padding: 2rem;
        max-width: 1200px;
        margin: 0 auto;
    }

    .breadcrumb {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 2rem;
        color: #666;
    }

    .breadcrumb a {
        color: var(--primary-color);
        text-decoration: none;
    }

    .breadcrumb i {
        font-size: 0.8rem;
    }

    .order-header-card {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        margin-bottom: 2rem;
    }

    .order-title {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1rem;
    }

    .order-title h1 {
        margin: 0;
        font-size: 1.5rem;
    }

    .order-meta {
        display: flex;
        gap: 2rem;
    }

    .meta-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #666;
    }

    .order-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 2rem;
        margin-bottom: 2rem;
    }

    .order-section {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .order-section h2 {
        margin: 0 0 1.5rem 0;
        color: var(--text-color);
    }

    .items-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .item-card {
        display: flex;
        gap: 1rem;
        padding: 1rem;
        border: 1px solid #eee;
        border-radius: 8px;
    }

    .item-image {
        width: 100px;
        height: 100px;
        border-radius: 8px;
        overflow: hidden;
    }

    .item-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .item-details {
        flex: 1;
    }

    .item-details h3 {
        margin: 0 0 0.5rem 0;
        font-size: 1.1rem;
    }

    .vendor {
        color: #666;
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
    }

    .item-meta {
        display: flex;
        gap: 1rem;
        margin-bottom: 0.5rem;
    }

    .quantity, .price {
        color: #666;
    }

    .subtotal {
        font-weight: 500;
    }

    .summary-card, .shipping-card, .vendor-card {
        background: white;
        padding: 1.5rem;
        border-radius: 8px;
        margin-bottom: 1rem;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.5rem;
    }

    .summary-row.total {
        border-top: 1px solid #eee;
        padding-top: 1rem;
        margin-top: 1rem;
        font-weight: 500;
        font-size: 1.1rem;
    }

    .payment-info {
        margin-top: 1.5rem;
        padding-top: 1.5rem;
        border-top: 1px solid #eee;
    }

    .payment-info h3 {
        margin: 0 0 0.5rem 0;
        font-size: 1rem;
    }

    .payment-info p {
        color: #666;
        margin: 0.25rem 0;
    }

    .shipping-card h3, .vendor-card h3 {
        margin: 0 0 1rem 0;
        font-size: 1rem;
    }

    .address {
        color: #666;
        line-height: 1.5;
    }

    .tracking-info {
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #eee;
    }

    .tracking-info h4 {
        margin: 0 0 0.5rem 0;
        font-size: 0.9rem;
    }

    .btn-link {
        color: var(--primary-color);
        text-decoration: none;
        font-weight: 500;
    }

    .vendor-info {
        margin-bottom: 1rem;
    }

    .vendor-info:last-child {
        margin-bottom: 0;
    }

    .vendor-name {
        font-weight: 500;
        margin: 0 0 0.25rem 0;
    }

    .vendor-phone {
        color: #666;
        margin: 0;
    }

    .timeline-section {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .timeline-section h2 {
        margin: 0 0 1.5rem 0;
    }

    .timeline {
        position: relative;
        padding-left: 2rem;
    }

    .timeline::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 2px;
        background: #eee;
    }

    .timeline-item {
        position: relative;
        padding-bottom: 2rem;
        opacity: 0.5;
    }

    .timeline-item.active {
        opacity: 1;
    }

    .timeline-icon {
        position: absolute;
        left: -2.5rem;
        width: 2rem;
        height: 2rem;
        background: white;
        border: 2px solid #eee;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .timeline-item.active .timeline-icon {
        background: var(--primary-color);
        border-color: var(--primary-color);
        color: white;
    }

    .timeline-item.cancelled .timeline-icon {
        background: var(--error-color);
        border-color: var(--error-color);
    }

    .timeline-content h3 {
        margin: 0 0 0.25rem 0;
        font-size: 1rem;
    }

    .timeline-content p {
        margin: 0;
        color: #666;
    }

    @media (max-width: 768px) {
        .main-content {
            padding: 1rem;
        }

        .order-grid {
            grid-template-columns: 1fr;
        }

        .order-meta {
            flex-direction: column;
            gap: 1rem;
        }

        .item-card {
            flex-direction: column;
        }

        .item-image {
            width: 100%;
            height: 200px;
        }
    }
</style>

<?php require_once dirname(__DIR__, 2) . '/views/partials/footer.php'; ?> 