<?php
require_once dirname(__DIR__, 2) . '/views/partials/customer-header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to track your order";
    header('Location: ../auth/login.php');
    exit;
}

// Validate order ID
if (!isset($_GET['id'])) {
    $_SESSION['error'] = "Invalid order ID";
    header('Location: orders.php');
    exit;
}

try {
    $pdo = require dirname(__DIR__, 2) . '/src/Config/database.php';
    
    // Get order details with status history
    $stmt = $pdo->prepare("
        SELECT 
            o.*,
            u.full_name as customer_name,
            u.phone_number as customer_phone,
            os.status,
            os.notes,
            os.created_at as status_date
        FROM orders o
        JOIN users u ON o.customer_id = u.id
        LEFT JOIN order_status_history os ON o.id = os.order_id
        WHERE o.id = :order_id 
        AND o.customer_id = :customer_id
        ORDER BY os.created_at DESC
    ");

    $stmt->execute([
        'order_id' => $_GET['id'],
        'customer_id' => $_SESSION['user_id']
    ]);

    $statusHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($statusHistory)) {
        throw new Exception("Order not found");
    }

    // Get order items
    $stmt = $pdo->prepare("
        SELECT 
            oi.*,
            p.name as product_name,
            p.image_url,
            v.business_name as vendor_name
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        JOIN users v ON p.vendor_id = v.id
        WHERE oi.order_id = :order_id
    ");

    $stmt->execute(['order_id' => $_GET['id']]);
    $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Current order status is the most recent one
    $currentStatus = $statusHistory[0]['status'];
    $order = $statusHistory[0];

    // Define status steps and their order
    $statusSteps = [
        'pending' => ['icon' => 'fa-clock', 'label' => 'Order Placed'],
        'processing' => ['icon' => 'fa-box', 'label' => 'Processing'],
        'shipped' => ['icon' => 'fa-shipping-fast', 'label' => 'Shipped'],
        'delivered' => ['icon' => 'fa-check-circle', 'label' => 'Delivered'],
        'cancelled' => ['icon' => 'fa-times-circle', 'label' => 'Cancelled']
    ];

    // Get the current step index
    $currentStepIndex = array_search($currentStatus, array_keys($statusSteps));

} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
    header('Location: orders.php');
    exit;
}
?>

<div class="main-content">
    <div class="tracking-header">
        <h1>Order Tracking</h1>
        <div class="order-info">
            <span>Order #<?php echo str_pad($order['id'], 8, '0', STR_PAD_LEFT); ?></span>
            <span class="separator">•</span>
            <span>Placed on <?php echo date('F j, Y', strtotime($order['created_at'])); ?></span>
        </div>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?php 
            echo htmlspecialchars($_SESSION['error']);
            unset($_SESSION['error']);
            ?>
        </div>
    <?php endif; ?>

    <div class="tracking-grid">
        <!-- Status Timeline -->
        <div class="tracking-status">
            <div class="status-timeline">
                <?php 
                $isActive = true;
                foreach ($statusSteps as $status => $info):
                    if ($status === 'cancelled' && $currentStatus !== 'cancelled') {
                        continue;
                    }
                    $stepClass = '';
                    if ($status === $currentStatus) {
                        $stepClass = 'current';
                        $isActive = false;
                    } elseif ($isActive) {
                        $stepClass = 'completed';
                    }
                ?>
                    <div class="timeline-step <?php echo $stepClass; ?>">
                        <div class="step-icon">
                            <i class="fas <?php echo $info['icon']; ?>"></i>
                        </div>
                        <div class="step-label"><?php echo $info['label']; ?></div>
                        <?php if ($status === $currentStatus): ?>
                            <div class="step-date">
                                <?php echo date('M j, Y g:i A', strtotime($order['status_date'])); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($currentStatus === 'shipped'): ?>
                <div class="shipping-info">
                    <h3>Shipping Information</h3>
                    <div class="tracking-details">
                        <div class="detail-item">
                            <span class="label">Tracking Number:</span>
                            <span class="value"><?php echo $order['tracking_number'] ?? 'Not available'; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Courier:</span>
                            <span class="value"><?php echo $order['courier'] ?? 'Not specified'; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Estimated Delivery:</span>
                            <span class="value">
                                <?php 
                                if (isset($order['estimated_delivery'])) {
                                    echo date('F j, Y', strtotime($order['estimated_delivery']));
                                } else {
                                    echo '2-3 business days';
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="delivery-address">
                <h3>Delivery Address</h3>
                <p><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                <p class="contact">
                    Contact: <?php echo htmlspecialchars($order['contact_number']); ?>
                </p>
            </div>
        </div>

        <!-- Order Details -->
        <div class="order-details">
            <h2>Order Summary</h2>
            
            <div class="order-items">
                <?php foreach ($orderItems as $item): ?>
                    <div class="order-item">
                        <div class="item-image">
                            <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                        </div>
                        <div class="item-details">
                            <h3 class="item-name">
                                <?php echo htmlspecialchars($item['product_name']); ?>
                            </h3>
                            <p class="vendor-name">
                                Sold by: <?php echo htmlspecialchars($item['vendor_name']); ?>
                            </p>
                            <div class="item-meta">
                                <span class="quantity">Qty: <?php echo $item['quantity']; ?></span>
                                <span class="price">₱<?php echo number_format($item['subtotal'], 2); ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="order-summary">
                <div class="summary-item">
                    <span>Subtotal</span>
                    <span>₱<?php echo number_format($order['subtotal'], 2); ?></span>
                </div>
                
                <?php if ($order['discount'] > 0): ?>
                    <div class="summary-item discount">
                        <span>Discount</span>
                        <span>-₱<?php echo number_format($order['discount'], 2); ?></span>
                    </div>
                <?php endif; ?>
                
                <div class="summary-item">
                    <span>Shipping Fee</span>
                    <?php if ($order['shipping_fee'] > 0): ?>
                        <span>₱<?php echo number_format($order['shipping_fee'], 2); ?></span>
                    <?php else: ?>
                        <span class="free-shipping">FREE</span>
                    <?php endif; ?>
                </div>
                
                <div class="summary-total">
                    <span>Total</span>
                    <span>₱<?php echo number_format($order['total'], 2); ?></span>
                </div>
            </div>

            <div class="order-actions">
                <a href="orders.php" class="btn-secondary">Back to Orders</a>
                <?php if ($currentStatus === 'delivered'): ?>
                    <a href="order-details.php?id=<?php echo $order['id']; ?>" 
                       class="btn-primary">Write a Review</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Status History -->
    <div class="status-history">
        <h2>Order Status History</h2>
        <div class="history-timeline">
            <?php foreach ($statusHistory as $status): ?>
                <div class="history-item">
                    <div class="history-icon">
                        <i class="fas <?php echo $statusSteps[$status['status']]['icon']; ?>"></i>
                    </div>
                    <div class="history-content">
                        <div class="history-header">
                            <span class="status-label">
                                <?php echo $statusSteps[$status['status']]['label']; ?>
                            </span>
                            <span class="status-date">
                                <?php echo date('M j, Y g:i A', strtotime($status['status_date'])); ?>
                            </span>
                        </div>
                        <?php if (!empty($status['notes'])): ?>
                            <p class="status-notes">
                                <?php echo htmlspecialchars($status['notes']); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<style>
    .main-content {
        padding: 2rem;
        max-width: 1200px;
        margin: 0 auto;
    }

    .tracking-header {
        margin-bottom: 2rem;
    }

    .tracking-header h1 {
        margin: 0 0 0.5rem 0;
        color: var(--text-color);
    }

    .order-info {
        color: #666;
        font-size: 0.875rem;
    }

    .separator {
        margin: 0 0.5rem;
    }

    .tracking-grid {
        display: grid;
        grid-template-columns: 1fr 400px;
        gap: 2rem;
        margin-bottom: 2rem;
    }

    /* Status Timeline */
    .tracking-status {
        background: white;
        padding: 2rem;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .status-timeline {
        display: flex;
        justify-content: space-between;
        margin-bottom: 2rem;
        position: relative;
    }

    .status-timeline::before {
        content: '';
        position: absolute;
        top: 24px;
        left: 40px;
        right: 40px;
        height: 2px;
        background: #ddd;
        z-index: 1;
    }

    .timeline-step {
        position: relative;
        z-index: 2;
        text-align: center;
        flex: 1;
    }

    .step-icon {
        width: 48px;
        height: 48px;
        background: white;
        border: 2px solid #ddd;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 0.5rem;
        color: #666;
        font-size: 1.25rem;
    }

    .timeline-step.completed .step-icon {
        background: var(--primary-color);
        border-color: var(--primary-color);
        color: white;
    }

    .timeline-step.current .step-icon {
        background: white;
        border-color: var(--primary-color);
        color: var(--primary-color);
    }

    .step-label {
        color: #666;
        font-size: 0.875rem;
        font-weight: 500;
    }

    .timeline-step.current .step-label {
        color: var(--primary-color);
    }

    .step-date {
        font-size: 0.75rem;
        color: #666;
        margin-top: 0.25rem;
    }

    /* Shipping Info */
    .shipping-info,
    .delivery-address {
        margin-top: 2rem;
        padding-top: 2rem;
        border-top: 1px solid #eee;
    }

    .shipping-info h3,
    .delivery-address h3 {
        margin: 0 0 1rem 0;
        color: var(--text-color);
    }

    .tracking-details {
        display: grid;
        gap: 1rem;
    }

    .detail-item {
        display: flex;
        justify-content: space-between;
    }

    .detail-item .label {
        color: #666;
    }

    .detail-item .value {
        font-weight: 500;
        color: var(--text-color);
    }

    .delivery-address p {
        margin: 0 0 0.5rem 0;
        color: var(--text-color);
    }

    .delivery-address .contact {
        color: #666;
        font-size: 0.875rem;
    }

    /* Order Details */
    .order-details {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .order-details h2 {
        margin: 0 0 1.5rem 0;
        color: var(--text-color);
    }

    .order-items {
        margin-bottom: 1.5rem;
    }

    .order-item {
        display: flex;
        gap: 1rem;
        padding-bottom: 1rem;
        margin-bottom: 1rem;
        border-bottom: 1px solid #eee;
    }

    .order-item:last-child {
        border-bottom: none;
        margin-bottom: 0;
        padding-bottom: 0;
    }

    .item-image {
        width: 80px;
        height: 80px;
        border-radius: 6px;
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

    .item-name {
        margin: 0 0 0.25rem 0;
        font-size: 1rem;
        color: var(--text-color);
    }

    .vendor-name {
        color: #666;
        font-size: 0.875rem;
        margin: 0 0 0.5rem 0;
    }

    .item-meta {
        display: flex;
        justify-content: space-between;
        color: #666;
        font-size: 0.875rem;
    }

    .item-meta .price {
        font-weight: 500;
        color: var(--text-color);
    }

    /* Order Summary */
    .order-summary {
        padding: 1rem 0;
        margin: 1.5rem 0;
        border-top: 1px solid #eee;
        border-bottom: 1px solid #eee;
    }

    .summary-item {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.5rem;
        color: #666;
    }

    .summary-item.discount {
        color: #059669;
    }

    .free-shipping {
        color: #059669;
        font-weight: 600;
    }

    .summary-total {
        display: flex;
        justify-content: space-between;
        font-weight: 600;
        color: var(--text-color);
        font-size: 1.125rem;
        margin-top: 1rem;
    }

    /* Order Actions */
    .order-actions {
        display: flex;
        gap: 1rem;
    }

    /* Status History */
    .status-history {
        background: white;
        padding: 2rem;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .status-history h2 {
        margin: 0 0 1.5rem 0;
        color: var(--text-color);
    }

    .history-timeline {
        display: grid;
        gap: 1.5rem;
    }

    .history-item {
        display: flex;
        gap: 1rem;
    }

    .history-icon {
        width: 32px;
        height: 32px;
        background: #f8f9fa;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #666;
    }

    .history-content {
        flex: 1;
    }

    .history-header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.25rem;
    }

    .status-label {
        font-weight: 500;
        color: var(--text-color);
    }

    .status-date {
        color: #666;
        font-size: 0.875rem;
    }

    .status-notes {
        margin: 0;
        color: #666;
        font-size: 0.875rem;
    }

    @media (max-width: 768px) {
        .main-content {
            padding: 1rem;
        }

        .tracking-grid {
            grid-template-columns: 1fr;
        }

        .status-timeline {
            flex-direction: column;
            gap: 1.5rem;
        }

        .status-timeline::before {
            top: 0;
            bottom: 0;
            left: 24px;
            right: auto;
            width: 2px;
            height: auto;
        }

        .timeline-step {
            text-align: left;
            padding-left: 48px;
        }

        .step-icon {
            position: absolute;
            left: 0;
            margin: 0;
        }

        .order-actions {
            flex-direction: column;
        }

        .order-actions a {
            width: 100%;
            text-align: center;
        }
    }
</style>

<?php require_once dirname(__DIR__, 2) . '/views/partials/footer.php'; ?> 