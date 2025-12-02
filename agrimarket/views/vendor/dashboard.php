<?php
require_once dirname(__DIR__, 2) . '/bootstrap.php';

use App\Config\Database;

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is a vendor
if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'vendor') {
    $_SESSION['error'] = "Please log in as a vendor to access this page.";
    header('Location: /agrimarket/views/auth/login.php');
    exit();
}

// Get user data
$user = $_SESSION['user'];

// Get vendor statistics
try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Get total products
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM products WHERE vendor_id = :vendor_id");
    $stmt->execute(['vendor_id' => $user['id']]);
    $totalProducts = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Get total orders
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM orders o 
        JOIN order_items oi ON o.id = oi.order_id 
        JOIN products p ON oi.product_id = p.id 
        WHERE p.vendor_id = :vendor_id
    ");
    $stmt->execute(['vendor_id' => $user['id']]);
    $totalOrders = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Get total revenue
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(oi.quantity * oi.price), 0) as total 
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        WHERE p.vendor_id = :vendor_id
    ");
    $stmt->execute(['vendor_id' => $user['id']]);
    $totalRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get recent orders
    $stmt = $pdo->prepare("
        SELECT o.*, COUNT(oi.id) as total_items 
        FROM orders o 
        JOIN order_items oi ON o.id = oi.order_id 
        JOIN products p ON oi.product_id = p.id 
        WHERE p.vendor_id = :vendor_id 
        GROUP BY o.id 
        ORDER BY o.created_at DESC 
        LIMIT 5
    ");
    $stmt->execute(['vendor_id' => $user['id']]);
    $recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get low stock products
    $stmt = $pdo->prepare("
        SELECT * FROM products 
        WHERE vendor_id = :vendor_id 
        AND stock_quantity <= 10 
        ORDER BY stock_quantity ASC 
        LIMIT 5
    ");
    $stmt->execute(['vendor_id' => $user['id']]);
    $lowStockProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get recent reviews
    $stmt = $pdo->prepare("
        SELECT r.*, p.name as product_name, p.image_url 
        FROM reviews r 
        JOIN products p ON r.product_id = p.id 
        WHERE p.vendor_id = :vendor_id 
        ORDER BY r.created_at DESC 
        LIMIT 3
    ");
    $stmt->execute(['vendor_id' => $user['id']]);
    $recentReviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    error_log("Error fetching vendor statistics: " . $e->getMessage());
    $_SESSION['error'] = "An error occurred while fetching your dashboard data.";
    header('Location: /agrimarket/views/vendor/dashboard.php');
    exit();
}

require_once dirname(__DIR__, 2) . '/views/partials/vendor-header.php';
?>

<div class="main-content">
    <div class="page-header">
        <div class="welcome-section">
            <h1>Welcome back, <?php echo htmlspecialchars($user['business_name']); ?>!</h1>
            <p class="last-login">Dashboard overview as of <?php echo date('F j, Y g:i A'); ?></p>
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

    <!-- Quick Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-shopping-bag"></i>
            </div>
            <div class="stat-content">
                <h3>Total Products</h3>
                <div class="stat-value"><?php echo $totalProducts; ?></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-box"></i>
            </div>
            <div class="stat-content">
                <h3>Total Orders</h3>
                <div class="stat-value"><?php echo $totalOrders; ?></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-content">
                <h3>Total Sales</h3>
                <div class="stat-value">₱<?php echo number_format($totalRevenue, 2); ?></div>
            </div>
        </div>
    </div>

    <div class="dashboard-grid">
        <!-- Recent Orders -->
        <div class="dashboard-card orders-card">
            <div class="card-header">
                <h2>Recent Orders</h2>
                <a href="orders.php" class="btn-link">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($recentOrders)): ?>
                    <div class="empty-state">
                        <p>No orders yet</p>
                    </div>
                <?php else: ?>
                    <div class="orders-list">
                        <?php foreach ($recentOrders as $order): ?>
                            <div class="order-item">
                                <div class="order-info">
                                    <h4>Order #<?php echo str_pad($order['id'], 8, '0', STR_PAD_LEFT); ?></h4>
                                    <p class="customer-name">
                                        <?php echo htmlspecialchars($order['customer_name']); ?>
                                    </p>
                                    <p class="order-meta">
                                        <?php echo $order['total_items']; ?> items •
                                        ₱<?php echo number_format($order['total'], 2); ?>
                                    </p>
                                </div>
                                <div class="order-status">
                                    <span class="status-badge status-<?php echo $order['status']; ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                    <p class="order-date">
                                        <?php echo date('M j, g:i A', strtotime($order['created_at'])); ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Low Stock Alert -->
        <div class="dashboard-card stock-card">
            <div class="card-header">
                <h2>Low Stock Alert</h2>
                <a href="products.php" class="btn-link">Manage Products</a>
            </div>
            <div class="card-body">
                <?php if (empty($lowStockProducts)): ?>
                    <div class="empty-state">
                        <p>All products are well stocked</p>
                    </div>
                <?php else: ?>
                    <div class="stock-list">
                        <?php foreach ($lowStockProducts as $product): ?>
                            <div class="stock-item">
                                <div class="product-info">
                                    <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                                    <p class="price">₱<?php echo number_format($product['price'], 2); ?></p>
                                </div>
                                <div class="stock-status">
                                    <span class="stock-badge <?php echo $product['stock_quantity'] === 0 ? 'out' : 'low'; ?>">
                                        <?php echo $product['stock_quantity']; ?> left
                                    </span>
                                    <a href="products/edit.php?id=<?php echo $product['id']; ?>" 
                                       class="btn-link">Update Stock</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="dashboard-card actions-card">
            <div class="card-header">
                <h2>Quick Actions</h2>
            </div>
            <div class="card-body">
                <div class="quick-actions">
                    <a href="products/create.php" class="action-button">
                        <i class="fas fa-plus"></i>
                        <span>Add New Product</span>
                    </a>
                    <a href="orders.php?status=pending" class="action-button">
                        <i class="fas fa-clock"></i>
                        <span>View Pending Orders</span>
                    </a>
                    <a href="products.php" class="action-button">
                        <i class="fas fa-box"></i>
                        <span>Manage Products</span>
                    </a>
                    <a href="profile.php" class="action-button">
                        <i class="fas fa-user-cog"></i>
                        <span>Update Profile</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .main-content {
        padding: 2rem;
        max-width: 1200px;
        margin: 0 auto;
    }

    .welcome-section {
        margin-bottom: 2rem;
    }

    .welcome-section h1 {
        margin: 0;
        color: var(--text-color);
        font-size: 1.75rem;
    }

    .last-login {
        margin: 0.5rem 0 0 0;
        color: #666;
        font-size: 0.875rem;
    }

    /* Stats Grid */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: white;
        border-radius: 10px;
        padding: 1.5rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: var(--primary-color);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
    }

    .stat-content {
        flex: 1;
    }

    .stat-content h3 {
        margin: 0;
        font-size: 0.875rem;
        color: #666;
    }

    .stat-value {
        font-size: 1.5rem;
        font-weight: 600;
        color: var(--text-color);
        margin: 0.25rem 0;
    }

    /* Dashboard Grid */
    .dashboard-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.5rem;
    }

    .dashboard-card {
        background: white;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        overflow: hidden;
    }

    .card-header {
        padding: 1.5rem;
        border-bottom: 1px solid #eee;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .card-header h2 {
        margin: 0;
        font-size: 1.25rem;
        color: var(--text-color);
    }

    .card-body {
        padding: 1.5rem;
    }

    /* Orders List */
    .orders-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .order-item {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        padding: 1rem;
        border: 1px solid #eee;
        border-radius: 6px;
    }

    .order-info h4 {
        margin: 0 0 0.25rem 0;
        color: var(--text-color);
    }

    .customer-name {
        margin: 0 0 0.25rem 0;
        color: #666;
    }

    .order-meta {
        margin: 0;
        font-size: 0.875rem;
        color: #666;
    }

    .order-status {
        text-align: right;
    }

    .order-date {
        margin: 0.25rem 0 0 0;
        font-size: 0.75rem;
        color: #666;
    }

    /* Stock List */
    .stock-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .stock-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem;
        border: 1px solid #eee;
        border-radius: 6px;
    }

    .product-info h4 {
        margin: 0 0 0.25rem 0;
        color: var(--text-color);
    }

    .price {
        margin: 0;
        color: #666;
    }

    .stock-status {
        text-align: right;
    }

    .stock-badge {
        display: inline-block;
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        font-size: 0.75rem;
        font-weight: 500;
        margin-bottom: 0.5rem;
    }

    .stock-badge.out {
        background: #f8d7da;
        color: #721c24;
    }

    .stock-badge.low {
        background: #fff3cd;
        color: #856404;
    }

    /* Quick Actions */
    .quick-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        gap: 1rem;
    }

    .action-button {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 1.5rem;
        border: 1px solid #eee;
        border-radius: 6px;
        text-decoration: none;
        color: var(--text-color);
        transition: all 0.2s;
    }

    .action-button:hover {
        background: #f5f5f5;
        border-color: #ddd;
    }

    .action-button i {
        font-size: 1.5rem;
        margin-bottom: 0.5rem;
        color: var(--primary-color);
    }

    .action-button span {
        font-size: 0.875rem;
        text-align: center;
    }

    /* Empty States */
    .empty-state {
        text-align: center;
        padding: 2rem;
        color: #666;
    }

    .empty-state p {
        margin: 0;
    }

    /* Status Badges */
    .status-badge {
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        font-size: 0.75rem;
        font-weight: 500;
    }

    .status-pending {
        background: #fff3cd;
        color: #856404;
    }

    .status-processing {
        background: #cce5ff;
        color: #004085;
    }

    .status-shipped {
        background: #d4edda;
        color: #155724;
    }

    .status-delivered {
        background: #d1e7dd;
        color: #0f5132;
    }

    .status-cancelled {
        background: #f8d7da;
        color: #721c24;
    }

    @media (max-width: 768px) {
        .main-content {
            padding: 1rem;
        }

        .stats-grid {
            grid-template-columns: 1fr;
        }

        .dashboard-grid {
            grid-template-columns: 1fr;
        }

        .quick-actions {
            grid-template-columns: repeat(2, 1fr);
        }

        .order-item,
        .stock-item {
            flex-direction: column;
            gap: 1rem;
            text-align: center;
        }

        .order-status,
        .stock-status {
            text-align: center;
        }
    }
</style>

<?php require_once dirname(__DIR__, 2) . '/views/partials/footer.php'; ?> 