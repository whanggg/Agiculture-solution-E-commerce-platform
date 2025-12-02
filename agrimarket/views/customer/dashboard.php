<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../partials/customer-header.php';

// Get customer's recent orders
$sql = "SELECT o.*, COUNT(oi.id) as total_items 
        FROM orders o 
        LEFT JOIN order_items oi ON o.id = oi.order_id 
        WHERE o.customer_id = :customer_id 
        GROUP BY o.id 
        ORDER BY o.created_at DESC 
        LIMIT 5";
$stmt = $pdo->prepare($sql);
$stmt->execute(['customer_id' => $_SESSION['user']['id']]);
$recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get order statistics
$sql = "SELECT 
            COUNT(*) as total_orders,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
            SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing_orders,
            SUM(CASE WHEN status = 'shipped' THEN 1 ELSE 0 END) as shipped_orders,
            SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
            COALESCE(SUM(total_amount), 0) as total_spent
        FROM orders 
        WHERE customer_id = :customer_id";
$stmt = $pdo->prepare($sql);
$stmt->execute(['customer_id' => $_SESSION['user']['id']]);
$orderStats = $stmt->fetch(PDO::FETCH_ASSOC);

// Initialize stats to 0 if null
$orderStats['total_orders'] = $orderStats['total_orders'] ?? 0;
$orderStats['pending_orders'] = $orderStats['pending_orders'] ?? 0;
$orderStats['processing_orders'] = $orderStats['processing_orders'] ?? 0;
$orderStats['shipped_orders'] = $orderStats['shipped_orders'] ?? 0;
$orderStats['delivered_orders'] = $orderStats['delivered_orders'] ?? 0;
$orderStats['total_spent'] = $orderStats['total_spent'] ?? 0;

// Get recent reviews
$sql = "SELECT r.*, p.name as product_name, p.image_url 
        FROM reviews r 
        JOIN products p ON r.product_id = p.id 
        WHERE r.customer_id = :customer_id 
        ORDER BY r.created_at DESC 
        LIMIT 3";
$stmt = $pdo->prepare($sql);
$stmt->execute(['customer_id' => $_SESSION['user']['id']]);
$recentReviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unread notifications
$sql = "SELECT * FROM notifications 
        WHERE user_id = :user_id 
        AND is_read = 0 
        ORDER BY created_at DESC 
        LIMIT 5";
$stmt = $pdo->prepare($sql);
$stmt->execute(['user_id' => $_SESSION['user']['id']]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Add custom styles for the dashboard -->
<style>
    :root {
        --primary-color: #2E7D32;
        --secondary-color: #4CAF50;
        --text-color: #333;
        --light-bg: #F5F5F5;
        --error-color: #D32F2F;
        --success-color: #388E3C;
        --header-height: 60px;
        --sidebar-width: 280px;
        --border-radius: 8px;
        --box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .dashboard-wrapper {
        display: flex;
        min-height: 100vh;
        background-color: var(--light-bg);
    }

    .dashboard-main {
        flex: 1;
        margin-left: var(--sidebar-width);
        padding: 1.5rem;
        margin-top: var(--header-height);
    }

    /* Welcome Section */
    .welcome-section {
        background: white;
        padding: 1.5rem;
        border-radius: var(--border-radius);
        margin-bottom: 1.5rem;
        box-shadow: var(--box-shadow);
    }

    .welcome-section h1 {
        color: var(--primary-color);
        font-size: 1.5rem;
        margin-bottom: 0.5rem;
    }

    .welcome-section p {
        color: var(--text-color);
        margin-bottom: 0;
    }

    /* Stats Grid */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 1.5rem;
    }

    .stats-card {
        background: white;
        padding: 1.5rem;
        border-radius: var(--border-radius);
        box-shadow: var(--box-shadow);
    }

    .stat-header {
        color: var(--text-color);
        font-size: 0.9rem;
        font-weight: 500;
        margin-bottom: 0.5rem;
    }

    .stat-value {
        color: var(--primary-color);
        font-size: 1.75rem;
        font-weight: bold;
        margin-bottom: 0.5rem;
    }

    .stat-label {
        color: var(--text-color);
        font-size: 0.9rem;
    }

    /* Content Grid */
    .content-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.5rem;
    }

    .content-card {
        background: white;
        border-radius: var(--border-radius);
        box-shadow: var(--box-shadow);
        overflow: hidden;
    }

    .card-header {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid var(--light-bg);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .card-title {
        color: var(--primary-color);
        font-size: 1.1rem;
        font-weight: 600;
        margin: 0;
    }

    .card-body {
        padding: 1.5rem;
    }

    /* Table Styles */
    .table {
        margin-bottom: 0;
    }

    .table th {
        background-color: var(--light-bg);
        color: var(--text-color);
        font-weight: 600;
        border-bottom: 2px solid var(--light-bg);
    }

    .table td {
        vertical-align: middle;
    }

    /* Status Badges */
    .status-badge {
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 500;
    }

    .status-pending {
        background-color: #FFF3E0;
        color: #E65100;
    }

    .status-processing {
        background-color: #E3F2FD;
        color: #1565C0;
    }

    .status-shipped {
        background-color: #E8F5E9;
        color: var(--success-color);
    }

    .status-delivered {
        background-color: #E8F5E9;
        color: var(--success-color);
    }

    /* Buttons */
    .btn-view-all {
        color: var(--primary-color);
        text-decoration: none;
        font-size: 0.9rem;
        font-weight: 500;
        padding: 0.5rem 1rem;
        border-radius: var(--border-radius);
        transition: background-color 0.3s ease;
    }

    .btn-view-all:hover {
        background-color: var(--light-bg);
        color: var(--primary-color);
    }

    /* Review Items */
    .review-item {
        padding: 1rem;
        border-bottom: 1px solid var(--light-bg);
    }

    .review-item:last-child {
        border-bottom: none;
    }

    .review-product {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 0.5rem;
    }

    .review-product img {
        width: 50px;
        height: 50px;
        object-fit: cover;
        border-radius: var(--border-radius);
    }

    .review-rating {
        color: #FFC107;
    }

    /* Notification Items */
    .notification-item {
        padding: 1rem;
        border-bottom: 1px solid var(--light-bg);
        transition: background-color 0.3s ease;
    }

    .notification-item:hover {
        background-color: var(--light-bg);
    }

    .notification-item:last-child {
        border-bottom: none;
    }

    .notification-time {
        color: var(--text-color);
        font-size: 0.8rem;
        margin-top: 0.25rem;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .dashboard-main {
            margin-left: 0;
            padding: 1rem;
        }

        .stats-grid {
            grid-template-columns: 1fr;
        }

        .content-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="dashboard-wrapper">
    <!-- Sidebar -->
    <aside class="dashboard-sidebar">
        <nav class="sidebar-nav">
            <a href="/agrimarket/views/customer/dashboard.php" class="nav-item active">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="/agrimarket/views/customer/products.php" class="nav-item">
                <i class="fas fa-shopping-basket"></i>
                <span>Shop</span>
            </a>
            <a href="/agrimarket/views/customer/orders.php" class="nav-item">
                <i class="fas fa-shopping-cart"></i>
                <span>My Orders</span>
            </a>
            <a href="/agrimarket/views/customer/profile.php" class="nav-item">
                <i class="fas fa-user"></i>
                <span>My Profile</span>
            </a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="dashboard-main">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <h1>Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>!</h1>
            <p>Here's what's happening with your orders today.</p>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stats-card">
                <div class="stat-header">Total Orders</div>
                <div class="stat-value"><?php echo $orderStats['total_orders']; ?></div>
                <div class="stat-label">All time orders</div>
            </div>
            <div class="stats-card">
                <div class="stat-header">Total Spent</div>
                <div class="stat-value">₱<?php echo number_format($orderStats['total_spent'], 2); ?></div>
                <div class="stat-label">Total amount spent</div>
            </div>
            <div class="stats-card">
                <div class="stat-header">Active Orders</div>
                <div class="stat-value"><?php echo $orderStats['pending_orders'] + $orderStats['processing_orders']; ?></div>
                <div class="stat-label">Orders in progress</div>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Recent Orders -->
            <div class="content-card">
                <div class="card-header">
                    <h3 class="card-title">Recent Orders</h3>
                    <a href="/agrimarket/views/customer/orders.php" class="btn-view-all">View All</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Date</th>
                                    <th>Items</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                    <td><?php echo $order['total_items']; ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower($order['status']); ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Recent Reviews -->
            <div class="content-card">
                <div class="card-header">
                    <h3 class="card-title">Recent Reviews</h3>
                    <a href="/agrimarket/views/customer/reviews.php" class="btn-view-all">View All</a>
                </div>
                <div class="card-body">
                    <?php foreach ($recentReviews as $review): ?>
                    <div class="review-item">
                        <div class="review-product">
                            <img src="<?php echo htmlspecialchars($review['image_url']); ?>" alt="<?php echo htmlspecialchars($review['product_name']); ?>">
                            <div>
                                <div class="fw-bold"><?php echo htmlspecialchars($review['product_name']); ?></div>
                                <div class="review-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star<?php echo $i <= $review['rating'] ? '' : '-o'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </div>
                        <p class="mb-0"><?php echo htmlspecialchars($review['comment']); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Notifications -->
            <div class="content-card">
                <div class="card-header">
                    <h3 class="card-title">Notifications</h3>
                    <a href="/agrimarket/views/customer/notifications.php" class="btn-view-all">View All</a>
                </div>
                <div class="card-body">
                    <?php foreach ($notifications as $notification): ?>
                    <div class="notification-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="mb-0"><?php echo htmlspecialchars($notification['message']); ?></p>
                                <small class="notification-time">
                                    <?php echo date('M d, Y h:i A', strtotime($notification['created_at'])); ?>
                                </small>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<?php
function getStatusColor($status) {
    return match($status) {
        'pending' => 'warning',
        'processing' => 'info',
        'shipped' => 'primary',
        'delivered' => 'success',
        'cancelled' => 'danger',
        default => 'secondary'
    };
}

require_once __DIR__ . '/../partials/footer.php';
?> 