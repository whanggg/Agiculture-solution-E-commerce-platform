<?php
require_once dirname(__DIR__, 2) . '/views/partials/vendor-header.php';

// Check if user is logged in and is a vendor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'vendor') {
    $_SESSION['error'] = "Unauthorized access";
    header('Location: ../auth/login.php');
    exit;
}

try {
    $pdo = require dirname(__DIR__, 2) . '/src/Config/database.php';
    
    // Get filter parameters
    $search = $_GET['search'] ?? '';
    $status = $_GET['status'] ?? '';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';
    $sort = $_GET['sort'] ?? 'newest';
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = 10;
    $offset = ($page - 1) * $limit;

    // Base query
    $baseQuery = "
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        JOIN users u ON o.customer_id = u.id
        WHERE p.vendor_id = :vendor_id
    ";

    // Add filters
    $filters = ['p.vendor_id = :vendor_id'];
    $params = ['vendor_id' => $_SESSION['user_id']];

    if ($search) {
        $filters[] = "(o.id LIKE :search OR u.full_name LIKE :search)";
        $params['search'] = "%$search%";
    }

    if ($status) {
        $filters[] = "o.status = :status";
        $params['status'] = $status;
    }

    if ($date_from) {
        $filters[] = "DATE(o.created_at) >= :date_from";
        $params['date_from'] = $date_from;
    }

    if ($date_to) {
        $filters[] = "DATE(o.created_at) <= :date_to";
        $params['date_to'] = $date_to;
    }

    $whereClause = $filters ? 'WHERE ' . implode(' AND ', $filters) : '';

    // Get total orders count
    $countStmt = $pdo->prepare("
        SELECT COUNT(DISTINCT o.id) 
        " . $baseQuery . $whereClause
    );
    $countStmt->execute($params);
    $totalOrders = $countStmt->fetchColumn();
    $totalPages = ceil($totalOrders / $limit);
    $page = min($page, $totalPages);

    // Sort options
    $sortOptions = [
        'newest' => 'o.created_at DESC',
        'oldest' => 'o.created_at ASC',
        'total_high' => 'o.total DESC',
        'total_low' => 'o.total ASC'
    ];

    $orderBy = $sortOptions[$sort] ?? 'o.created_at DESC';

    // Get orders
    $stmt = $pdo->prepare("
        SELECT DISTINCT
            o.id,
            o.created_at,
            o.status,
            o.total,
            o.shipping_address,
            o.contact_number,
            u.full_name as customer_name,
            (
                SELECT COUNT(*)
                FROM order_items oi2
                JOIN products p2 ON oi2.product_id = p2.id
                WHERE oi2.order_id = o.id AND p2.vendor_id = :vendor_id
            ) as item_count,
            (
                SELECT GROUP_CONCAT(p2.name SEPARATOR ', ')
                FROM order_items oi2
                JOIN products p2 ON oi2.product_id = p2.id
                WHERE oi2.order_id = o.id AND p2.vendor_id = :vendor_id
                LIMIT 3
            ) as product_names
        " . $baseQuery . $whereClause . "
        GROUP BY o.id
        ORDER BY " . $orderBy . "
        LIMIT :limit OFFSET :offset
    ");

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Handle order status update
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['new_status'])) {
        $order_id = intval($_POST['order_id']);
        $new_status = $_POST['new_status'];
        $allowed_statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

        if (in_array($new_status, $allowed_statuses)) {
            $stmt = $pdo->prepare("
                UPDATE orders o
                JOIN order_items oi ON o.id = oi.order_id
                JOIN products p ON oi.product_id = p.id
                SET o.status = :new_status,
                    o.updated_at = NOW()
                WHERE o.id = :order_id
                AND p.vendor_id = :vendor_id
            ");

            $stmt->execute([
                'new_status' => $new_status,
                'order_id' => $order_id,
                'vendor_id' => $_SESSION['user_id']
            ]);

            $_SESSION['success'] = "Order status updated successfully";
            header('Location: ' . $_SERVER['PHP_SELF'] . '?' . http_build_query($_GET));
            exit;
        }
    }

} catch (Exception $e) {
    error_log("Error in vendor orders: " . $e->getMessage());
    $_SESSION['error'] = "Failed to load orders";
}
?>

<div class="main-content">
    <div class="page-header">
        <h1>Manage Orders</h1>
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

    <!-- Filters -->
    <div class="filters">
        <form action="" method="GET" class="filter-form">
            <div class="filter-group">
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="Search orders..." class="search-input">
            </div>

            <div class="filter-group">
                <select name="status" class="select-input">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="processing" <?php echo $status === 'processing' ? 'selected' : ''; ?>>Processing</option>
                    <option value="shipped" <?php echo $status === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                    <option value="delivered" <?php echo $status === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                    <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>

            <div class="filter-group">
                <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>" 
                       class="date-input" placeholder="From Date">
            </div>

            <div class="filter-group">
                <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>" 
                       class="date-input" placeholder="To Date">
            </div>

            <div class="filter-group">
                <select name="sort" class="select-input">
                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                    <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                    <option value="total_high" <?php echo $sort === 'total_high' ? 'selected' : ''; ?>>Total (High to Low)</option>
                    <option value="total_low" <?php echo $sort === 'total_low' ? 'selected' : ''; ?>>Total (Low to High)</option>
                </select>
            </div>

            <button type="submit" class="btn-secondary">Apply Filters</button>
            <a href="orders.php" class="btn-link">Clear Filters</a>
        </form>
    </div>

    <!-- Orders List -->
    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <i class="fas fa-box-open"></i>
            <p>No orders found</p>
            <?php if ($search || $status || $date_from || $date_to): ?>
                <p>Try adjusting your filters</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="orders-list">
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div class="order-info">
                            <h3>Order #<?php echo str_pad($order['id'], 8, '0', STR_PAD_LEFT); ?></h3>
                            <span class="order-date">
                                <?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?>
                            </span>
                        </div>
                        <div class="order-status">
                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>
                    </div>

                    <div class="order-body">
                        <div class="customer-info">
                            <h4>Customer Details</h4>
                            <p>
                                <i class="fas fa-user"></i>
                                <?php echo htmlspecialchars($order['customer_name']); ?>
                            </p>
                            <p>
                                <i class="fas fa-phone"></i>
                                <?php echo htmlspecialchars($order['contact_number']); ?>
                            </p>
                            <p>
                                <i class="fas fa-map-marker-alt"></i>
                                <?php echo htmlspecialchars($order['shipping_address']); ?>
                            </p>
                        </div>

                        <div class="order-details">
                            <h4>Order Summary</h4>
                            <p class="items">
                                <strong><?php echo $order['item_count']; ?></strong> items:
                                <?php echo htmlspecialchars($order['product_names']); ?>
                            </p>
                            <p class="total">
                                Total Amount: <strong>₱<?php echo number_format($order['total'], 2); ?></strong>
                            </p>
                        </div>

                        <?php if ($order['status'] !== 'delivered' && $order['status'] !== 'cancelled'): ?>
                            <div class="order-actions">
                                <form action="" method="POST" class="status-form">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <select name="new_status" class="status-select" onchange="this.form.submit()">
                                        <option value="">Update Status</option>
                                        <?php if ($order['status'] === 'pending'): ?>
                                            <option value="processing">Mark as Processing</option>
                                            <option value="cancelled">Cancel Order</option>
                                        <?php elseif ($order['status'] === 'processing'): ?>
                                            <option value="shipped">Mark as Shipped</option>
                                            <option value="cancelled">Cancel Order</option>
                                        <?php elseif ($order['status'] === 'shipped'): ?>
                                            <option value="delivered">Mark as Delivered</option>
                                        <?php endif; ?>
                                    </select>
                                </form>
                                <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn-link">
                                    View Details
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                       class="page-link">
                        Previous
                    </a>
                <?php endif; ?>

                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                       class="page-link <?php echo $i === $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                       class="page-link">
                        Next
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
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
        margin: 0;
        color: var(--text-color);
    }

    /* Filters */
    .filters {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        margin-bottom: 2rem;
    }

    .filter-form {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        align-items: flex-end;
    }

    .filter-group {
        flex: 1;
        min-width: 200px;
    }

    .search-input,
    .select-input,
    .date-input {
        width: 100%;
        padding: 0.5rem;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 0.875rem;
    }

    /* Orders List */
    .orders-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .order-card {
        background: white;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        overflow: hidden;
    }

    .order-header {
        padding: 1rem;
        border-bottom: 1px solid #eee;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .order-info h3 {
        margin: 0 0 0.25rem 0;
        color: var(--text-color);
    }

    .order-date {
        font-size: 0.875rem;
        color: #666;
    }

    .status-badge {
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        font-size: 0.875rem;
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

    .order-body {
        padding: 1rem;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1rem;
    }

    .customer-info,
    .order-details {
        padding: 1rem;
    }

    .customer-info h4,
    .order-details h4 {
        margin: 0 0 1rem 0;
        color: var(--text-color);
    }

    .customer-info p {
        margin: 0 0 0.5rem 0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #666;
    }

    .order-details .items {
        margin: 0 0 0.5rem 0;
        color: #666;
    }

    .order-details .total {
        font-size: 1.125rem;
        color: var(--text-color);
    }

    .order-actions {
        padding: 1rem;
        border-top: 1px solid #eee;
        display: flex;
        justify-content: flex-end;
        gap: 1rem;
    }

    .status-select {
        padding: 0.5rem;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 0.875rem;
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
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
        margin: 0 0 1rem 0;
        color: #666;
    }

    /* Pagination */
    .pagination {
        display: flex;
        justify-content: center;
        gap: 0.5rem;
        margin-top: 2rem;
    }

    .page-link {
        padding: 0.5rem 1rem;
        border: 1px solid #ddd;
        border-radius: 6px;
        color: var(--text-color);
        text-decoration: none;
        transition: all 0.2s;
    }

    .page-link:hover {
        background: #f5f5f5;
    }

    .page-link.active {
        background: var(--primary-color);
        color: white;
        border-color: var(--primary-color);
    }

    @media (max-width: 768px) {
        .main-content {
            padding: 1rem;
        }

        .filter-form {
            flex-direction: column;
        }

        .filter-group {
            width: 100%;
        }

        .order-body {
            grid-template-columns: 1fr;
        }

        .order-actions {
            flex-direction: column;
        }

        .order-actions .btn-primary,
        .order-actions .btn-link {
            width: 100%;
            text-align: center;
        }
    }
</style>

<?php require_once dirname(__DIR__, 2) . '/views/partials/footer.php'; ?> 