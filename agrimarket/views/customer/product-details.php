<?php
require_once dirname(__DIR__, 2) . '/views/partials/customer-header.php';

// Get product ID from URL
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$productId) {
    header('Location: products.php');
    exit;
}

try {
    $pdo = require dirname(__DIR__, 2) . '/src/Config/database.php';
    
    // Get product details with vendor information
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            v.business_name as vendor_name,
            v.phone as vendor_phone,
            v.email as vendor_email,
            (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) as review_count,
            (SELECT AVG(rating) FROM reviews r WHERE r.product_id = p.id) as avg_rating
        FROM products p
        JOIN users v ON p.vendor_id = v.id
        WHERE p.id = :product_id AND p.status = 'active'
    ");
    $stmt->execute(['product_id' => $productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        throw new Exception('Product not found');
    }

    // Get product reviews
    $reviewStmt = $pdo->prepare("
        SELECT 
            r.*,
            u.full_name as customer_name,
            u.profile_image as customer_image
        FROM reviews r
        JOIN users u ON r.customer_id = u.id
        WHERE r.product_id = :product_id
        ORDER BY r.created_at DESC
        LIMIT 5
    ");
    $reviewStmt->execute(['product_id' => $productId]);
    $reviews = $reviewStmt->fetchAll(PDO::FETCH_ASSOC);

    // Get rating distribution
    $ratingDistStmt = $pdo->prepare("
        SELECT 
            rating,
            COUNT(*) as count
        FROM reviews
        WHERE product_id = :product_id
        GROUP BY rating
        ORDER BY rating DESC
    ");
    $ratingDistStmt->execute(['product_id' => $productId]);
    $ratingDistribution = $ratingDistStmt->fetchAll(PDO::FETCH_KEY_PAIR);

    // Get related products
    $relatedStmt = $pdo->prepare("
        SELECT 
            p.*,
            v.business_name as vendor_name,
            (SELECT AVG(rating) FROM reviews r WHERE r.product_id = p.id) as avg_rating
        FROM products p
        JOIN users v ON p.vendor_id = v.id
        WHERE p.category = :category 
        AND p.id != :product_id 
        AND p.status = 'active'
        LIMIT 4
    ");
    $relatedStmt->execute([
        'category' => $product['category'],
        'product_id' => $productId
    ]);
    $relatedProducts = $relatedStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    error_log("Error in product details: " . $e->getMessage());
    $_SESSION['error'] = "Failed to load product details. Please try again later.";
    header('Location: products.php');
    exit;
}

// Calculate discounted price
$finalPrice = $product['price'];
if ($product['discount_percent'] > 0) {
    $finalPrice = $product['price'] * (1 - $product['discount_percent']/100);
}
?>

<div class="main-content">
    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <a href="products.php">Products</a>
        <i class="fas fa-chevron-right"></i>
        <a href="products.php?category=<?php echo urlencode($product['category']); ?>">
            <?php echo htmlspecialchars(ucfirst($product['category'])); ?>
        </a>
        <i class="fas fa-chevron-right"></i>
        <span><?php echo htmlspecialchars($product['name']); ?></span>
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

    <div class="product-details">
        <!-- Product Images -->
        <div class="product-images">
            <div class="main-image">
                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                     id="main-product-image">
                <?php if ($product['discount_percent'] > 0): ?>
                    <span class="discount-badge">-<?php echo $product['discount_percent']; ?>%</span>
                <?php endif; ?>
            </div>
            <div class="image-thumbnails">
                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                     alt="Thumbnail 1" class="thumbnail active"
                     onclick="updateMainImage(this.src)">
                <!-- Add more thumbnails here when gallery feature is implemented -->
            </div>
        </div>

        <!-- Product Info -->
        <div class="product-info">
            <h1 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h1>
            
            <div class="product-meta">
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
                    <span class="rating-value"><?php echo number_format($rating, 1); ?></span>
                    <span class="review-count">(<?php echo $product['review_count']; ?> reviews)</span>
                </div>
                
                <div class="product-vendor">
                    <span>Sold by:</span>
                    <a href="#vendor-section" class="vendor-link">
                        <?php echo htmlspecialchars($product['vendor_name']); ?>
                    </a>
                </div>
            </div>

            <div class="product-price">
                <?php if ($product['discount_percent'] > 0): ?>
                    <span class="original-price">₱<?php echo number_format($product['price'], 2); ?></span>
                    <span class="discounted-price">
                        ₱<?php echo number_format($finalPrice, 2); ?>
                    </span>
                    <span class="discount-label">
                        Save ₱<?php echo number_format($product['price'] - $finalPrice, 2); ?>
                    </span>
                <?php else: ?>
                    <span class="current-price">₱<?php echo number_format($product['price'], 2); ?></span>
                <?php endif; ?>
            </div>

            <div class="product-description">
                <h2>Description</h2>
                <div class="description-content">
                    <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                </div>
            </div>

            <div class="product-actions">
                <div class="quantity-selector">
                    <button type="button" onclick="updateQuantity(-1)" class="qty-btn">
                        <i class="fas fa-minus"></i>
                    </button>
                    <input type="number" id="quantity" value="1" min="1" 
                           max="<?php echo $product['stock_quantity']; ?>">
                    <button type="button" onclick="updateQuantity(1)" class="qty-btn">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>

                <button class="btn-primary add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                    <i class="fas fa-shopping-cart"></i>
                    Add to Cart
                </button>
            </div>

            <div class="product-meta-info">
                <div class="meta-item">
                    <i class="fas fa-box"></i>
                    <span>
                        <?php echo $product['stock_quantity'] > 0 
                            ? $product['stock_quantity'] . ' items in stock'
                            : 'Out of stock'; ?>
                    </span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-shipping-fast"></i>
                    <span>Free shipping on orders over ₱1000</span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-shield-alt"></i>
                    <span>Secure payment</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Vendor Information -->
    <div id="vendor-section" class="vendor-section">
        <h2>About the Vendor</h2>
        <div class="vendor-card">
            <div class="vendor-info">
                <h3><?php echo htmlspecialchars($product['vendor_name']); ?></h3>
                <div class="vendor-contact">
                    <p>
                        <i class="fas fa-phone"></i>
                        <?php echo htmlspecialchars($product['vendor_phone']); ?>
                    </p>
                    <p>
                        <i class="fas fa-envelope"></i>
                        <?php echo htmlspecialchars($product['vendor_email']); ?>
                    </p>
                </div>
            </div>
            <a href="#" class="btn-secondary">View Store</a>
        </div>
    </div>

    <!-- Reviews Section -->
    <div class="reviews-section">
        <h2>Customer Reviews</h2>
        
        <div class="rating-summary">
            <div class="rating-average">
                <div class="average-score">
                    <?php echo number_format($rating, 1); ?>
                    <span class="out-of">/5</span>
                </div>
                <div class="star-rating">
                    <?php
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
                </div>
                <div class="total-reviews">
                    Based on <?php echo $product['review_count']; ?> reviews
                </div>
            </div>

            <div class="rating-bars">
                <?php
                for ($i = 5; $i >= 1; $i--) {
                    $count = $ratingDistribution[$i] ?? 0;
                    $percentage = $product['review_count'] > 0 
                        ? ($count / $product['review_count']) * 100 
                        : 0;
                    ?>
                    <div class="rating-bar-item">
                        <span class="star-label"><?php echo $i; ?> stars</span>
                        <div class="progress-bar">
                            <div class="progress" style="width: <?php echo $percentage; ?>%"></div>
                        </div>
                        <span class="count-label"><?php echo $count; ?></span>
                    </div>
                <?php } ?>
            </div>
        </div>

        <?php if (!empty($reviews)): ?>
            <div class="reviews-list">
                <?php foreach ($reviews as $review): ?>
                    <div class="review-card">
                        <div class="review-header">
                            <div class="reviewer-info">
                                <img src="<?php echo htmlspecialchars($review['customer_image'] ?? '../../assets/images/default-avatar.png'); ?>" 
                                     alt="<?php echo htmlspecialchars($review['customer_name']); ?>"
                                     class="reviewer-avatar">
                                <div class="reviewer-details">
                                    <h4><?php echo htmlspecialchars($review['customer_name']); ?></h4>
                                    <div class="review-rating">
                                        <?php
                                        for ($i = 1; $i <= 5; $i++) {
                                            echo $i <= $review['rating'] 
                                                ? '<i class="fas fa-star"></i>' 
                                                : '<i class="far fa-star"></i>';
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>
                            <div class="review-date">
                                <?php echo date('M d, Y', strtotime($review['created_at'])); ?>
                            </div>
                        </div>
                        <div class="review-content">
                            <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-reviews">
                <p>No reviews yet. Be the first to review this product!</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Related Products -->
    <?php if (!empty($relatedProducts)): ?>
        <div class="related-products">
            <h2>Related Products</h2>
            <div class="products-grid">
                <?php foreach ($relatedProducts as $related): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <img src="<?php echo htmlspecialchars($related['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($related['name']); ?>">
                            <?php if ($related['discount_percent'] > 0): ?>
                                <span class="discount-badge">-<?php echo $related['discount_percent']; ?>%</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-info">
                            <h3 class="product-name">
                                <a href="product-details.php?id=<?php echo $related['id']; ?>">
                                    <?php echo htmlspecialchars($related['name']); ?>
                                </a>
                            </h3>
                            
                            <p class="vendor-name">by <?php echo htmlspecialchars($related['vendor_name']); ?></p>
                            
                            <div class="product-rating">
                                <?php
                                $relatedRating = round($related['avg_rating'] ?? 0, 1);
                                for ($i = 1; $i <= 5; $i++) {
                                    if ($i <= $relatedRating) {
                                        echo '<i class="fas fa-star"></i>';
                                    } elseif ($i - 0.5 <= $relatedRating) {
                                        echo '<i class="fas fa-star-half-alt"></i>';
                                    } else {
                                        echo '<i class="far fa-star"></i>';
                                    }
                                }
                                ?>
                            </div>
                            
                            <div class="product-price">
                                <?php if ($related['discount_percent'] > 0): ?>
                                    <span class="original-price">₱<?php echo number_format($related['price'], 2); ?></span>
                                    <span class="discounted-price">
                                        ₱<?php echo number_format($related['price'] * (1 - $related['discount_percent']/100), 2); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="current-price">₱<?php echo number_format($related['price'], 2); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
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

    /* Breadcrumb */
    .breadcrumb {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 2rem;
        font-size: 0.875rem;
    }

    .breadcrumb a {
        color: var(--primary-color);
        text-decoration: none;
    }

    .breadcrumb i {
        color: #666;
        font-size: 0.75rem;
    }

    .breadcrumb span {
        color: #666;
    }

    /* Product Details */
    .product-details {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
        margin-bottom: 3rem;
    }

    /* Product Images */
    .product-images {
        position: relative;
    }

    .main-image {
        position: relative;
        aspect-ratio: 1;
        border-radius: 10px;
        overflow: hidden;
        background: white;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .main-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .image-thumbnails {
        display: flex;
        gap: 1rem;
        margin-top: 1rem;
    }

    .thumbnail {
        width: 80px;
        height: 80px;
        border-radius: 6px;
        cursor: pointer;
        object-fit: cover;
        border: 2px solid transparent;
        transition: all 0.2s;
    }

    .thumbnail.active,
    .thumbnail:hover {
        border-color: var(--primary-color);
    }

    /* Product Info */
    .product-info {
        background: white;
        padding: 2rem;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .product-name {
        margin: 0 0 1rem 0;
        font-size: 1.5rem;
        color: var(--text-color);
    }

    .product-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }

    .product-rating {
        color: #fbbf24;
    }

    .rating-value,
    .review-count {
        color: #666;
        margin-left: 0.5rem;
    }

    .product-vendor {
        color: #666;
    }

    .vendor-link {
        color: var(--primary-color);
        text-decoration: none;
        margin-left: 0.25rem;
    }

    .product-price {
        margin-bottom: 1.5rem;
    }

    .original-price {
        color: #666;
        text-decoration: line-through;
        font-size: 1rem;
        margin-right: 0.5rem;
    }

    .discounted-price,
    .current-price {
        color: var(--primary-color);
        font-size: 1.5rem;
        font-weight: 600;
    }

    .discount-label {
        background: #dcfce7;
        color: #166534;
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        font-size: 0.875rem;
        margin-left: 0.5rem;
    }

    .product-description {
        margin-bottom: 1.5rem;
    }

    .product-description h2 {
        font-size: 1.25rem;
        margin: 0 0 1rem 0;
    }

    .description-content {
        color: #666;
        line-height: 1.6;
    }

    /* Product Actions */
    .product-actions {
        display: flex;
        gap: 1rem;
        margin-bottom: 1.5rem;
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
        padding: 0.75rem;
        cursor: pointer;
        color: #666;
    }

    .qty-btn:hover {
        background: #e9ecef;
    }

    #quantity {
        width: 60px;
        text-align: center;
        border: none;
        border-left: 1px solid #ddd;
        border-right: 1px solid #ddd;
        font-size: 1rem;
    }

    .product-meta-info {
        display: grid;
        gap: 1rem;
        padding-top: 1.5rem;
        border-top: 1px solid #eee;
    }

    .meta-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #666;
    }

    .meta-item i {
        color: var(--primary-color);
    }

    /* Vendor Section */
    .vendor-section {
        margin-bottom: 3rem;
    }

    .vendor-card {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .vendor-info h3 {
        margin: 0 0 1rem 0;
        color: var(--text-color);
    }

    .vendor-contact {
        display: grid;
        gap: 0.5rem;
        color: #666;
    }

    .vendor-contact p {
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    /* Reviews Section */
    .reviews-section {
        margin-bottom: 3rem;
    }

    .rating-summary {
        display: grid;
        grid-template-columns: auto 1fr;
        gap: 2rem;
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        margin-bottom: 2rem;
    }

    .rating-average {
        text-align: center;
    }

    .average-score {
        font-size: 3rem;
        font-weight: 600;
        color: var(--text-color);
        line-height: 1;
    }

    .out-of {
        font-size: 1.5rem;
        color: #666;
    }

    .star-rating {
        color: #fbbf24;
        margin: 0.5rem 0;
    }

    .total-reviews {
        color: #666;
        font-size: 0.875rem;
    }

    .rating-bars {
        display: grid;
        gap: 0.5rem;
    }

    .rating-bar-item {
        display: grid;
        grid-template-columns: 60px 1fr 40px;
        align-items: center;
        gap: 1rem;
    }

    .star-label {
        color: #666;
        font-size: 0.875rem;
    }

    .progress-bar {
        height: 8px;
        background: #f1f5f9;
        border-radius: 4px;
        overflow: hidden;
    }

    .progress {
        height: 100%;
        background: var(--primary-color);
        border-radius: 4px;
    }

    .count-label {
        color: #666;
        font-size: 0.875rem;
        text-align: right;
    }

    .reviews-list {
        display: grid;
        gap: 1rem;
    }

    .review-card {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .review-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1rem;
    }

    .reviewer-info {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .reviewer-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
    }

    .reviewer-details h4 {
        margin: 0 0 0.25rem 0;
        color: var(--text-color);
    }

    .review-rating {
        color: #fbbf24;
    }

    .review-date {
        color: #666;
        font-size: 0.875rem;
    }

    .review-content {
        color: #666;
        line-height: 1.6;
    }

    .no-reviews {
        text-align: center;
        padding: 3rem;
        color: #666;
    }

    /* Related Products */
    .related-products {
        margin-bottom: 3rem;
    }

    .related-products h2 {
        margin-bottom: 1.5rem;
    }

    @media (max-width: 768px) {
        .main-content {
            padding: 1rem;
        }

        .product-details {
            grid-template-columns: 1fr;
        }

        .product-actions {
            flex-direction: column;
        }

        .rating-summary {
            grid-template-columns: 1fr;
            text-align: center;
        }

        .rating-bars {
            max-width: 400px;
            margin: 0 auto;
        }
    }
</style>

<script>
function updateMainImage(src) {
    document.getElementById('main-product-image').src = src;
    document.querySelectorAll('.thumbnail').forEach(thumb => {
        thumb.classList.remove('active');
        if (thumb.src === src) {
            thumb.classList.add('active');
        }
    });
}

function updateQuantity(change) {
    const input = document.getElementById('quantity');
    const newValue = Math.max(1, Math.min(parseInt(input.value) + change, parseInt(input.max)));
    input.value = newValue;
}

document.addEventListener('DOMContentLoaded', function() {
    const addToCartButton = document.querySelector('.add-to-cart');
    if (addToCartButton) {
        addToCartButton.addEventListener('click', async function() {
            const productId = this.dataset.productId;
            const quantity = document.getElementById('quantity').value;

            try {
                const response = await fetch('../api/cart/add.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        product_id: productId,
                        quantity: parseInt(quantity)
                    })
                });

                const data = await response.json();
                if (data.success) {
                    alert('Product added to cart!');
                } else {
                    throw new Error(data.message);
                }
            } catch (error) {
                console.error('Error adding to cart:', error);
                alert('Failed to add product to cart. Please try again.');
            }
        });
    }
});
</script>

<?php require_once dirname(__DIR__, 2) . '/views/partials/footer.php'; ?> 