<?php
require_once dirname(__DIR__, 2) . '/views/partials/customer-header.php';

// Initialize variables
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12; // Products per page
$offset = ($page - 1) * $limit;

// Get filter parameters
$category = $_GET['category'] ?? 'all';
$sort = $_GET['sort'] ?? 'newest';
$search = trim($_GET['search'] ?? '');
$minPrice = isset($_GET['min_price']) ? (float)$_GET['min_price'] : null;
$maxPrice = isset($_GET['max_price']) ? (float)$_GET['max_price'] : null;

try {
    $pdo = require dirname(__DIR__, 2) . '/src/Config/database.php';
    
    // Base query
    $baseQuery = "
        FROM products p
        JOIN users v ON p.vendor_id = v.id
        WHERE p.status = 'active'
    ";
    
    $params = [];
    
    // Add search condition
    if (!empty($search)) {
        $baseQuery .= " AND (p.name LIKE :search OR p.description LIKE :search)";
        $params['search'] = "%{$search}%";
    }
    
    // Add category filter
    if ($category !== 'all') {
        $baseQuery .= " AND p.category = :category";
        $params['category'] = $category;
    }
    
    // Add price range filter
    if ($minPrice !== null) {
        $baseQuery .= " AND p.price >= :min_price";
        $params['min_price'] = $minPrice;
    }
    if ($maxPrice !== null) {
        $baseQuery .= " AND p.price <= :max_price";
        $params['max_price'] = $maxPrice;
    }
    
    // Get total products count
    $countStmt = $pdo->prepare("SELECT COUNT(*) " . $baseQuery);
    $countStmt->execute($params);
    $totalProducts = $countStmt->fetchColumn();
    $totalPages = ceil($totalProducts / $limit);
    
    // Ensure page is within valid range
    $page = max(1, min($page, $totalPages));
    
    // Add sorting
    $orderBy = match($sort) {
        'price_low' => 'p.price ASC',
        'price_high' => 'p.price DESC',
        'oldest' => 'p.created_at ASC',
        default => 'p.created_at DESC'
    };
    
    // Get products
    $query = "
        SELECT 
            p.*,
            v.business_name as vendor_name,
            (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) as review_count,
            (SELECT AVG(rating) FROM reviews r WHERE r.product_id = p.id) as avg_rating
        " . $baseQuery . "
        ORDER BY " . $orderBy . "
        LIMIT :limit OFFSET :offset
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value);
    }
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get categories for filter
    $categoryStmt = $pdo->query("SELECT DISTINCT category FROM products WHERE status = 'active' ORDER BY category");
    $categories = $categoryStmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (Exception $e) {
    error_log("Error in products page: " . $e->getMessage());
    $_SESSION['error'] = "Failed to load products. Please try again later.";
    $products = [];
    $totalPages = 0;
    $categories = [];
}
?>

<div class="main-content">
    <!-- Search and Filters -->
    <div class="filters-section">
        <form method="GET" class="filters-form">
            <div class="search-box">
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="Search products..." class="search-input">
                <button type="submit" class="search-button">
                    <i class="fas fa-search"></i>
                </button>
            </div>

            <div class="filters-group">
                <select name="category" class="filter-select">
                    <option value="all">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>"
                                <?php echo $category === $cat ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars(ucfirst($cat)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="sort" class="filter-select">
                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                    <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                    <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                    <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                </select>

                <div class="price-range">
                    <input type="number" name="min_price" value="<?php echo $minPrice; ?>" 
                           placeholder="Min Price" class="price-input">
                    <span>to</span>
                    <input type="number" name="max_price" value="<?php echo $maxPrice; ?>" 
                           placeholder="Max Price" class="price-input">
                </div>

                <button type="submit" class="btn-primary">Apply Filters</button>
                <a href="products.php" class="btn-secondary">Clear Filters</a>
            </div>
        </form>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?php 
            echo htmlspecialchars($_SESSION['error']);
            unset($_SESSION['error']);
            ?>
        </div>
    <?php endif; ?>

    <!-- Products Grid -->
    <?php if (empty($products)): ?>
        <div class="empty-state">
            <img src="../../assets/images/empty-products.svg" alt="No products found" class="empty-image">
            <h2>No Products Found</h2>
            <p>Try adjusting your filters or search terms</p>
        </div>
    <?php else: ?>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <div class="product-image">
                        <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php if ($product['discount_percent'] > 0): ?>
                            <span class="discount-badge">-<?php echo $product['discount_percent']; ?>%</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="product-info">
                        <h3 class="product-name">
                            <a href="product-details.php?id=<?php echo $product['id']; ?>">
                                <?php echo htmlspecialchars($product['name']); ?>
                            </a>
                        </h3>
                        
                        <p class="vendor-name">by <?php echo htmlspecialchars($product['vendor_name']); ?></p>
                        
                        <div class="product-rating">
                            <?php
                            $rating = round($product['avg_rating'] ?? 0, 1);
                            for ($i = 1; $i <= 5; $i++) {
                                if ($i <= $rating) {
                                    echo '<i class="fas fa-star"></i>';
                                } elseif ($i - 0.5 <= $rating) {
                                    echo '<i class="fas fa-star-half-alt"></i>';
                                } else {
                                    echo '<i class="far fa-star"></i>';
                                }
                            }
                            ?>
                            <span>(<?php echo $product['review_count']; ?>)</span>
                        </div>
                        
                        <div class="product-price">
                            <?php if ($product['discount_percent'] > 0): ?>
                                <span class="original-price">₱<?php echo number_format($product['price'], 2); ?></span>
                                <span class="discounted-price">
                                    ₱<?php echo number_format($product['price'] * (1 - $product['discount_percent']/100), 2); ?>
                                </span>
                            <?php else: ?>
                                <span class="current-price">₱<?php echo number_format($product['price'], 2); ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-actions">
                            <button class="btn-primary add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                                Add to Cart
                            </button>
                            <button class="btn-secondary quick-view" data-product-id="<?php echo $product['id']; ?>">
                                Quick View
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
                    <a href="?page=<?php echo $page-1; ?>&category=<?php echo urlencode($category); ?>&sort=<?php echo urlencode($sort); ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                <?php endif; ?>

                <?php
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);
                
                if ($startPage > 1) {
                    echo '<a href="?page=1" class="page-link">1</a>';
                    if ($startPage > 2) {
                        echo '<span class="page-ellipsis">...</span>';
                    }
                }
                
                for ($i = $startPage; $i <= $endPage; $i++) {
                    $class = $i === $page ? 'page-link active' : 'page-link';
                    echo "<a href=\"?page=$i\" class=\"$class\">$i</a>";
                }
                
                if ($endPage < $totalPages) {
                    if ($endPage < $totalPages - 1) {
                        echo '<span class="page-ellipsis">...</span>';
                    }
                    echo "<a href=\"?page=$totalPages\" class=\"page-link\">$totalPages</a>";
                }
                ?>

                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page+1; ?>&category=<?php echo urlencode($category); ?>&sort=<?php echo urlencode($sort); ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                        Next <i class="fas fa-chevron-right"></i>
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

    /* Filters Section */
    .filters-section {
        margin-bottom: 2rem;
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .filters-form {
        display: grid;
        gap: 1rem;
    }

    .search-box {
        display: flex;
        gap: 0.5rem;
    }

    .search-input {
        flex: 1;
        padding: 0.75rem;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 1rem;
    }

    .search-button {
        padding: 0.75rem 1rem;
        background: var(--primary-color);
        color: white;
        border: none;
        border-radius: 6px;
        cursor: pointer;
    }

    .filters-group {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        align-items: center;
    }

    .filter-select {
        padding: 0.75rem;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 1rem;
        min-width: 150px;
    }

    .price-range {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .price-input {
        width: 100px;
        padding: 0.75rem;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 1rem;
    }

    /* Products Grid */
    .products-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 2rem;
        margin-bottom: 2rem;
    }

    .product-card {
        background: white;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        transition: transform 0.2s;
    }

    .product-card:hover {
        transform: translateY(-4px);
    }

    .product-image {
        position: relative;
        aspect-ratio: 1;
        overflow: hidden;
    }

    .product-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .discount-badge {
        position: absolute;
        top: 1rem;
        right: 1rem;
        background: #dc2626;
        color: white;
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        font-size: 0.875rem;
        font-weight: 500;
    }

    .product-info {
        padding: 1rem;
    }

    .product-name {
        margin: 0 0 0.5rem 0;
        font-size: 1.125rem;
    }

    .product-name a {
        color: var(--text-color);
        text-decoration: none;
    }

    .vendor-name {
        color: #666;
        font-size: 0.875rem;
        margin: 0 0 0.5rem 0;
    }

    .product-rating {
        color: #fbbf24;
        margin-bottom: 0.5rem;
    }

    .product-rating span {
        color: #666;
        margin-left: 0.25rem;
    }

    .product-price {
        margin-bottom: 1rem;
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
        font-size: 1.125rem;
    }

    .product-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.5rem;
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 3rem;
    }

    .empty-image {
        width: 200px;
        height: 200px;
        margin-bottom: 1rem;
    }

    .empty-state h2 {
        margin: 0 0 0.5rem 0;
        color: var(--text-color);
    }

    .empty-state p {
        color: #666;
        margin: 0;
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
        background: #f8f9fa;
    }

    .page-link.active {
        background: var(--primary-color);
        color: white;
        border-color: var(--primary-color);
    }

    .page-ellipsis {
        padding: 0.5rem;
        color: #666;
    }

    @media (max-width: 768px) {
        .main-content {
            padding: 1rem;
        }

        .filters-group {
            flex-direction: column;
            align-items: stretch;
        }

        .filter-select,
        .price-range {
            width: 100%;
        }

        .products-grid {
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
        }

        .product-actions {
            grid-template-columns: 1fr;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Quick view functionality
    const quickViewButtons = document.querySelectorAll('.quick-view');
    quickViewButtons.forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.dataset.productId;
            // Implement quick view modal
            console.log('Quick view for product:', productId);
        });
    });

    // Add to cart functionality
    const addToCartButtons = document.querySelectorAll('.add-to-cart');
    addToCartButtons.forEach(button => {
        button.addEventListener('click', async function() {
            const productId = this.dataset.productId;
            try {
                const response = await fetch('../api/cart/add.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        product_id: productId,
                        quantity: 1
                    })
                });

                const data = await response.json();
                if (data.success) {
                    // Show success message
                    alert('Product added to cart!');
                } else {
                    throw new Error(data.message);
                }
            } catch (error) {
                console.error('Error adding to cart:', error);
                alert('Failed to add product to cart. Please try again.');
            }
        });
    });
});
</script>

<?php require_once dirname(__DIR__, 2) . '/views/partials/footer.php'; ?> 