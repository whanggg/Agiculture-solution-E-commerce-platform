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
    $category = $_GET['category'] ?? '';
    $status = $_GET['status'] ?? '';
    $sort = $_GET['sort'] ?? 'newest';
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = 12;
    $offset = ($page - 1) * $limit;

    // Base query
    $baseQuery = "
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.vendor_id = :vendor_id
    ";

    // Add filters
    $filters = ['p.vendor_id = :vendor_id'];
    $params = ['vendor_id' => $_SESSION['user_id']];

    if ($search) {
        $filters[] = "(p.name LIKE :search OR p.description LIKE :search)";
        $params['search'] = "%$search%";
    }

    if ($category) {
        $filters[] = "p.category_id = :category_id";
        $params['category_id'] = $category;
    }

    if ($status === 'active') {
        $filters[] = "p.is_active = 1";
    } elseif ($status === 'inactive') {
        $filters[] = "p.is_active = 0";
    } elseif ($status === 'low_stock') {
        $filters[] = "p.stock_quantity < 10";
    }

    $whereClause = $filters ? 'WHERE ' . implode(' AND ', $filters) : '';

    // Get total products count
    $countStmt = $pdo->prepare("SELECT COUNT(*) " . $baseQuery . $whereClause);
    $countStmt->execute($params);
    $totalProducts = $countStmt->fetchColumn();
    $totalPages = ceil($totalProducts / $limit);
    $page = min($page, $totalPages);

    // Sort options
    $sortOptions = [
        'newest' => 'p.created_at DESC',
        'oldest' => 'p.created_at ASC',
        'name_asc' => 'p.name ASC',
        'name_desc' => 'p.name DESC',
        'price_low' => 'p.price ASC',
        'price_high' => 'p.price DESC',
        'stock_low' => 'p.stock_quantity ASC',
        'stock_high' => 'p.stock_quantity DESC'
    ];

    $orderBy = $sortOptions[$sort] ?? 'p.created_at DESC';

    // Get products
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            c.name as category_name,
            (SELECT COUNT(*) FROM order_items oi WHERE oi.product_id = p.id) as total_orders,
            (SELECT AVG(rating) FROM reviews r WHERE r.product_id = p.id) as avg_rating
        " . $baseQuery . $whereClause . "
        ORDER BY " . $orderBy . "
        LIMIT :limit OFFSET :offset
    ");

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get categories for filter
    $categoryStmt = $pdo->prepare("
        SELECT DISTINCT c.* 
        FROM categories c
        JOIN products p ON c.id = p.category_id
        WHERE p.vendor_id = :vendor_id
        ORDER BY c.name
    ");
    $categoryStmt->execute(['vendor_id' => $_SESSION['user_id']]);
    $categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    error_log("Error in vendor products: " . $e->getMessage());
    $_SESSION['error'] = "Failed to load products";
}
?>

<div class="main-content">
    <div class="page-header">
        <h1>My Products</h1>
        <a href="products/create.php" class="btn-primary">
            <i class="fas fa-plus"></i> Add New Product
        </a>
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
                       placeholder="Search products..." class="search-input">
            </div>

            <div class="filter-group">
                <select name="category" class="select-input">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" 
                                <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <select name="status" class="select-input">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    <option value="low_stock" <?php echo $status === 'low_stock' ? 'selected' : ''; ?>>Low Stock</option>
                </select>
            </div>

            <div class="filter-group">
                <select name="sort" class="select-input">
                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                    <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                    <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name (A-Z)</option>
                    <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>Name (Z-A)</option>
                    <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price (Low to High)</option>
                    <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price (High to Low)</option>
                    <option value="stock_low" <?php echo $sort === 'stock_low' ? 'selected' : ''; ?>>Stock (Low to High)</option>
                    <option value="stock_high" <?php echo $sort === 'stock_high' ? 'selected' : ''; ?>>Stock (High to Low)</option>
                </select>
            </div>

            <button type="submit" class="btn-secondary">Apply Filters</button>
            <a href="products.php" class="btn-link">Clear Filters</a>
        </form>
    </div>

    <!-- Products Grid -->
    <?php if (empty($products)): ?>
        <div class="empty-state">
            <i class="fas fa-box-open"></i>
            <p>No products found</p>
            <?php if ($search || $category || $status): ?>
                <p>Try adjusting your filters</p>
            <?php else: ?>
                <p>Start by adding your first product</p>
                <a href="products/create.php" class="btn-primary">Add New Product</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <div class="product-card <?php echo $product['is_active'] ? '' : 'inactive'; ?>">
                    <div class="product-image">
                        <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php if (!$product['is_active']): ?>
                            <div class="inactive-badge">Inactive</div>
                        <?php endif; ?>
                        <?php if ($product['stock_quantity'] < 10): ?>
                            <div class="low-stock-badge">Low Stock</div>
                        <?php endif; ?>
                    </div>
                    <div class="product-content">
                        <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                        <p class="category"><?php echo htmlspecialchars($product['category_name']); ?></p>
                        <div class="product-stats">
                            <span class="price">₱<?php echo number_format($product['price'], 2); ?></span>
                            <span class="stock">Stock: <?php echo $product['stock_quantity']; ?></span>
                        </div>
                        <div class="product-meta">
                            <span class="orders" title="Total Orders">
                                <i class="fas fa-shopping-bag"></i> <?php echo $product['total_orders']; ?>
                            </span>
                            <span class="rating" title="Average Rating">
                                <i class="fas fa-star"></i> 
                                <?php echo $product['avg_rating'] ? number_format($product['avg_rating'], 1) : 'N/A'; ?>
                            </span>
                        </div>
                        <div class="product-actions">
                            <a href="products/edit.php?id=<?php echo $product['id']; ?>" 
                               class="btn-secondary btn-sm">
                                Edit
                            </a>
                            <button type="button" 
                                    class="btn-danger btn-sm"
                                    onclick="deleteProduct(<?php echo $product['id']; ?>)">
                                Delete
                            </button>
                        </div>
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
        max-width: 1400px;
        margin: 0 auto;
    }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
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
    .select-input {
        width: 100%;
        padding: 0.5rem;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 0.875rem;
    }

    .search-input:focus,
    .select-input:focus {
        border-color: var(--primary-color);
        outline: none;
    }

    /* Products Grid */
    .products-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .product-card {
        background: white;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        overflow: hidden;
        transition: transform 0.2s;
    }

    .product-card:hover {
        transform: translateY(-2px);
    }

    .product-card.inactive {
        opacity: 0.7;
    }

    .product-image {
        position: relative;
        height: 200px;
    }

    .product-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .inactive-badge,
    .low-stock-badge {
        position: absolute;
        top: 0.5rem;
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        font-size: 0.75rem;
        font-weight: 500;
    }

    .inactive-badge {
        right: 0.5rem;
        background: #f8d7da;
        color: #721c24;
    }

    .low-stock-badge {
        left: 0.5rem;
        background: #fff3cd;
        color: #856404;
    }

    .product-content {
        padding: 1rem;
    }

    .product-content h3 {
        margin: 0 0 0.25rem 0;
        font-size: 1rem;
        color: var(--text-color);
    }

    .category {
        margin: 0 0 0.5rem 0;
        font-size: 0.875rem;
        color: #666;
    }

    .product-stats {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.5rem;
    }

    .price {
        font-weight: 600;
        color: var(--text-color);
    }

    .stock {
        font-size: 0.875rem;
        color: #666;
    }

    .product-meta {
        display: flex;
        gap: 1rem;
        font-size: 0.875rem;
        color: #666;
        margin-bottom: 1rem;
    }

    .product-meta span {
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }

    .product-actions {
        display: flex;
        gap: 0.5rem;
    }

    .btn-sm {
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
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

    @media (max-width: 768px) {
        .main-content {
            padding: 1rem;
        }

        .page-header {
            flex-direction: column;
            gap: 1rem;
            text-align: center;
        }

        .filter-form {
            flex-direction: column;
        }

        .filter-group {
            width: 100%;
        }

        .products-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<script>
function deleteProduct(productId) {
    if (confirm('Are you sure you want to delete this product? This action cannot be undone.')) {
        window.location.href = `products/delete.php?id=${productId}`;
    }
}
</script>

<?php require_once dirname(__DIR__, 2) . '/views/partials/footer.php'; ?> 