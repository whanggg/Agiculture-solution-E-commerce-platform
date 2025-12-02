<?php
require_once dirname(__DIR__, 2) . '/views/partials/customer-header.php';

use App\Config\Database;

// Get current user
$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header('Location: /login.php');
    exit;
}

// Get filter parameters
$status = $_GET['status'] ?? 'all';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

try {
    // Build the base query
    $baseQuery = "
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.id
        LEFT JOIN vendors v ON p.vendor_id = v.id
        WHERE o.customer_id = :customer_id
    ";

    // Add status filter if not 'all'
    $statusFilter = "";
    $params = ['customer_id' => $userId];
    if ($status !== 'all') {
        $statusFilter = " AND o.status = :status";
        $params['status'] = $status;
    }

    // Get total orders count
    $countStmt = $pdo->prepare("SELECT COUNT(DISTINCT o.id) as total " . $baseQuery . $statusFilter);
    $countStmt->execute($params);
    $totalOrders = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    $totalPages = ceil($totalOrders / $perPage);

    // Fetch orders with pagination
    $query = "
        SELECT 
            o.*, 
            COUNT(DISTINCT oi.id) as total_items,
            GROUP_CONCAT(DISTINCT v.business_name) as vendors
        " . $baseQuery . $statusFilter . "
        GROUP BY o.id
        ORDER BY o.created_at DESC
        LIMIT :offset, :limit
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $orders = [];
    $totalPages = 0;
}

// Helper function to get status badge class
function getStatusBadgeClass($status) {
    return match($status) {
        'pending' => 'pending',
        'processing' => 'processing',
        'shipped' => 'shipped',
        'delivered' => 'delivered',
        'cancelled' => 'cancelled',
        default => 'default'
    };
}
?>

<div class="main-content">
    <div class="page-header">
        <h1>My Orders</h1>
        <p class="text-muted">Track and manage your orders</p>
    </div>

    <!-- Order Filters -->
    <div class="filters">
        <div class="filter-buttons">
            <a href="?status=all" class="filter-btn <?php echo $status === 'all' ? 'active' : ''; ?>">
                All Orders
            </a>
            <a href="?status=pending" class="filter-btn <?php echo $status === 'pending' ? 'active' : ''; ?>">
                Pending
            </a>
            <a href="?status=processing" class="filter-btn <?php echo $status === 'processing' ? 'active' : ''; ?>">
                Processing
            </a>
            <a href="?status=shipped" class="filter-btn <?php echo $status === 'shipped' ? 'active' : ''; ?>">
                Shipped
            </a>
            <a href="?status=delivered" class="filter-btn <?php echo $status === 'delivered' ? 'active' : ''; ?>">
                Delivered
            </a>
            <a href="?status=cancelled" class="filter-btn <?php echo $status === 'cancelled' ? 'active' : ''; ?>">
                Cancelled
            </a>
        </div>
    </div>

    <!-- Orders List -->
    <div class="orders-container">
        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <i class="fas fa-shopping-bag"></i>
                <p>No orders found</p>
                <a href="../products/index.php" class="btn">Start Shopping</a>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div class="order-info">
                            <h3>Order #<?php echo htmlspecialchars($order['id']); ?></h3>
                            <span class="order-date">
                                <?php echo date('F j, Y', strtotime($order['created_at'])); ?>
                            </span>
                        </div>
                        <div class="order-status">
                            <span class="status-badge <?php echo getStatusBadgeClass($order['status']); ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>
                    </div>

                    <div class="order-details">
                        <div class="detail-row">
                            <span class="detail-label">Items:</span>
                            <span class="detail-value"><?php echo $order['total_items']; ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Total Amount:</span>
                            <span class="detail-value">$<?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Vendors:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($order['vendors']); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Shipping Address:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($order['shipping_address']); ?></span>
                        </div>
                    </div>

                    <div class="order-actions">
                        <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn-primary">
                            View Details
                        </a>
                        <?php if ($order['status'] === 'delivered'): ?>
                            <a href="../reviews/add.php?order_id=<?php echo $order['id']; ?>" class="btn-secondary">
                                Write Review
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo ($page - 1); ?>&status=<?php echo $status; ?>" class="page-link">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>&status=<?php echo $status; ?>" 
                           class="page-link <?php echo $page === $i ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo ($page + 1); ?>&status=<?php echo $status; ?>" class="page-link">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<style>
    .main-content {
        padding: 2rem;
        max-width: 1200px;
        margin: 0 auto;
    }

    .page-header {
        margin-bottom: 2rem;
    }

    .page-header h1 {
        color: var(--text-color);
        margin-bottom: 0.5rem;
    }

    .text-muted {
        color: #666;
    }

    .filters {
        background: white;
        padding: 1rem;
        border-radius: 10px;
        margin-bottom: 2rem;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .filter-buttons {
        display: flex;
        gap: 1rem;
        overflow-x: auto;
        padding-bottom: 0.5rem;
    }

    .filter-btn {
        padding: 0.5rem 1rem;
        border-radius: 20px;
        color: var(--text-color);
        text-decoration: none;
        transition: all 0.3s ease;
        white-space: nowrap;
    }

    .filter-btn:hover {
        background: var(--light-bg);
    }

    .filter-btn.active {
        background: var(--primary-color);
        color: white;
    }

    .orders-container {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .order-card {
        background: white;
        border-radius: 10px;
        padding: 1.5rem;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .order-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #eee;
    }

    .order-info h3 {
        margin: 0;
        color: var(--text-color);
    }

    .order-date {
        color: #666;
        font-size: 0.9rem;
    }

    .status-badge {
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.9rem;
        font-weight: 500;
    }

    .status-badge.pending {
        background: #fff3e0;
        color: #f57c00;
    }

    .status-badge.processing {
        background: #e3f2fd;
        color: #1976d2;
    }

    .status-badge.shipped {
        background: #e8f5e9;
        color: #388e3c;
    }

    .status-badge.delivered {
        background: #e8f5e9;
        color: #388e3c;
    }

    .status-badge.cancelled {
        background: #ffebee;
        color: #d32f2f;
    }

    .order-details {
        margin-bottom: 1rem;
    }

    .detail-row {
        display: flex;
        margin-bottom: 0.5rem;
    }

    .detail-label {
        width: 150px;
        color: #666;
    }

    .detail-value {
        flex: 1;
        color: var(--text-color);
    }

    .order-actions {
        display: flex;
        gap: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #eee;
    }

    .btn-primary,
    .btn-secondary {
        padding: 0.5rem 1rem;
        border-radius: 5px;
        text-decoration: none;
        font-weight: 500;
        transition: background-color 0.3s ease;
    }

    .btn-primary {
        background: var(--primary-color);
        color: white;
    }

    .btn-primary:hover {
        background: var(--secondary-color);
    }

    .btn-secondary {
        background: var(--light-bg);
        color: var(--text-color);
    }

    .btn-secondary:hover {
        background: #e0e0e0;
    }

    .empty-state {
        text-align: center;
        padding: 3rem;
        background: white;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .empty-state i {
        font-size: 3rem;
        color: #ddd;
        margin-bottom: 1rem;
    }

    .empty-state p {
        color: #666;
        margin-bottom: 1rem;
    }

    .empty-state .btn {
        display: inline-block;
        padding: 0.5rem 1rem;
        background: var(--primary-color);
        color: white;
        text-decoration: none;
        border-radius: 5px;
        font-weight: 500;
    }

    .pagination {
        display: flex;
        justify-content: center;
        gap: 0.5rem;
        margin-top: 2rem;
    }

    .page-link {
        padding: 0.5rem 1rem;
        border-radius: 5px;
        background: white;
        color: var(--text-color);
        text-decoration: none;
        transition: all 0.3s ease;
    }

    .page-link:hover {
        background: var(--light-bg);
    }

    .page-link.active {
        background: var(--primary-color);
        color: white;
    }

    @media (max-width: 768px) {
        .main-content {
            padding: 1rem;
        }

        .filter-buttons {
            padding-bottom: 1rem;
        }

        .order-header {
            flex-direction: column;
            gap: 1rem;
        }

        .detail-row {
            flex-direction: column;
            margin-bottom: 1rem;
        }

        .detail-label {
            width: auto;
            margin-bottom: 0.25rem;
        }

        .order-actions {
            flex-direction: column;
        }

        .btn-primary,
        .btn-secondary {
            text-align: center;
        }
    }
</style>

<?php require_once dirname(__DIR__, 2) . '/views/partials/footer.php'; ?> 