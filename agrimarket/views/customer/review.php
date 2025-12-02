<?php
require_once dirname(__DIR__, 2) . '/views/partials/customer-header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to submit a review";
    header('Location: ../auth/login.php');
    exit;
}

// Validate order_item_id and product_id
if (!isset($_GET['order_item_id']) || !isset($_GET['product_id'])) {
    $_SESSION['error'] = "Invalid review request";
    header('Location: orders.php');
    exit;
}

try {
    $pdo = require dirname(__DIR__, 2) . '/src/Config/database.php';
    
    // Get order item and product details
    $stmt = $pdo->prepare("
        SELECT 
            oi.*,
            o.status as order_status,
            p.name as product_name,
            p.image_url,
            v.business_name as vendor_name,
            r.rating,
            r.review,
            r.created_at as review_date
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        JOIN products p ON oi.product_id = p.id
        JOIN users v ON p.vendor_id = v.id
        LEFT JOIN reviews r ON r.order_item_id = oi.id
        WHERE oi.id = :order_item_id 
        AND oi.product_id = :product_id
        AND o.customer_id = :customer_id
        AND o.status = 'delivered'
    ");

    $stmt->execute([
        'order_item_id' => $_GET['order_item_id'],
        'product_id' => $_GET['product_id'],
        'customer_id' => $_SESSION['user_id']
    ]);

    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        throw new Exception("You can only review products from delivered orders");
    }

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (empty($_POST['rating'])) {
            throw new Exception("Please select a rating");
        }

        if (empty($_POST['review'])) {
            throw new Exception("Please write a review");
        }

        // Check if review already exists
        if ($item['rating']) {
            // Update existing review
            $stmt = $pdo->prepare("
                UPDATE reviews 
                SET rating = :rating,
                    review = :review,
                    updated_at = NOW()
                WHERE order_item_id = :order_item_id
            ");
        } else {
            // Create new review
            $stmt = $pdo->prepare("
                INSERT INTO reviews (
                    order_item_id,
                    product_id,
                    customer_id,
                    rating,
                    review
                ) VALUES (
                    :order_item_id,
                    :product_id,
                    :customer_id,
                    :rating,
                    :review
                )
            ");
        }

        $stmt->execute([
            'order_item_id' => $_GET['order_item_id'],
            'product_id' => $_GET['product_id'],
            'customer_id' => $_SESSION['user_id'],
            'rating' => $_POST['rating'],
            'review' => $_POST['review']
        ]);

        $_SESSION['success'] = "Review submitted successfully!";
        header("Location: order-details.php?id=" . $item['order_id']);
        exit;
    }

} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
    header('Location: orders.php');
    exit;
}
?>

<div class="main-content">
    <div class="review-header">
        <h1>Write a Review</h1>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?php 
            echo htmlspecialchars($_SESSION['error']);
            unset($_SESSION['error']);
            ?>
        </div>
    <?php endif; ?>

    <div class="review-container">
        <div class="product-info">
            <div class="product-image">
                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                     alt="<?php echo htmlspecialchars($item['product_name']); ?>">
            </div>
            <div class="product-details">
                <h2 class="product-name">
                    <?php echo htmlspecialchars($item['product_name']); ?>
                </h2>
                <p class="vendor-name">
                    Sold by: <?php echo htmlspecialchars($item['vendor_name']); ?>
                </p>
                <p class="purchase-info">
                    Purchased: <?php echo date('F j, Y', strtotime($item['created_at'])); ?>
                </p>
            </div>
        </div>

        <form method="POST" class="review-form" id="reviewForm">
            <div class="form-group">
                <label>Your Rating</label>
                <div class="star-rating">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <input type="radio" id="star<?php echo $i; ?>" 
                               name="rating" value="<?php echo $i; ?>"
                               <?php echo ($item['rating'] == $i) ? 'checked' : ''; ?>>
                        <label for="star<?php echo $i; ?>" title="<?php echo $i; ?> stars">
                            <i class="fas fa-star"></i>
                        </label>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="review">Your Review</label>
                <textarea id="review" name="review" rows="5" required
                          placeholder="What did you like or dislike about this product?"><?php 
                    echo htmlspecialchars($item['review'] ?? ''); 
                ?></textarea>
                <div class="review-guidelines">
                    <h4>Review Guidelines:</h4>
                    <ul>
                        <li>Focus on the product and your experience with it</li>
                        <li>Provide specific details about what you liked or didn't like</li>
                        <li>Be honest and constructive in your feedback</li>
                        <li>Keep it family-friendly and avoid offensive language</li>
                    </ul>
                </div>
            </div>

            <div class="form-actions">
                <a href="order-details.php?id=<?php echo $item['order_id']; ?>" 
                   class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">
                    <?php echo $item['rating'] ? 'Update Review' : 'Submit Review'; ?>
                </button>
            </div>
        </form>
    </div>
</div>

<style>
    .main-content {
        padding: 2rem;
        max-width: 800px;
        margin: 0 auto;
    }

    .review-header {
        margin-bottom: 2rem;
    }

    .review-header h1 {
        margin: 0;
        color: var(--text-color);
    }

    .review-container {
        background: white;
        padding: 2rem;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    /* Product Info */
    .product-info {
        display: flex;
        gap: 1.5rem;
        padding-bottom: 1.5rem;
        margin-bottom: 1.5rem;
        border-bottom: 1px solid #eee;
    }

    .product-image {
        width: 120px;
        height: 120px;
        border-radius: 8px;
        overflow: hidden;
    }

    .product-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .product-details {
        flex: 1;
    }

    .product-name {
        margin: 0 0 0.5rem 0;
        color: var(--text-color);
        font-size: 1.25rem;
    }

    .vendor-name {
        color: #666;
        margin: 0 0 0.5rem 0;
    }

    .purchase-info {
        color: #666;
        margin: 0;
        font-size: 0.875rem;
    }

    /* Review Form */
    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        color: var(--text-color);
        font-weight: 500;
    }

    /* Star Rating */
    .star-rating {
        display: flex;
        flex-direction: row-reverse;
        gap: 0.25rem;
    }

    .star-rating input {
        display: none;
    }

    .star-rating label {
        cursor: pointer;
        font-size: 1.5rem;
        color: #ddd;
        transition: color 0.2s ease-in-out;
    }

    .star-rating label:hover,
    .star-rating label:hover ~ label,
    .star-rating input:checked ~ label {
        color: #ffc107;
    }

    /* Review Text */
    .review-form textarea {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 1rem;
        resize: vertical;
    }

    /* Review Guidelines */
    .review-guidelines {
        margin-top: 1rem;
        padding: 1rem;
        background: #f8f9fa;
        border-radius: 6px;
    }

    .review-guidelines h4 {
        margin: 0 0 0.5rem 0;
        color: var(--text-color);
        font-size: 0.875rem;
    }

    .review-guidelines ul {
        margin: 0;
        padding-left: 1.25rem;
        font-size: 0.875rem;
        color: #666;
    }

    .review-guidelines li {
        margin-bottom: 0.25rem;
    }

    /* Form Actions */
    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 1rem;
        margin-top: 2rem;
    }

    @media (max-width: 576px) {
        .main-content {
            padding: 1rem;
        }

        .review-container {
            padding: 1rem;
        }

        .product-info {
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .form-actions {
            flex-direction: column;
        }

        .form-actions button,
        .form-actions a {
            width: 100%;
            text-align: center;
        }
    }
</style>

<script>
document.getElementById('reviewForm').addEventListener('submit', function(e) {
    const rating = document.querySelector('input[name="rating"]:checked');
    const review = document.getElementById('review').value.trim();
    
    if (!rating) {
        e.preventDefault();
        alert('Please select a rating');
        return;
    }
    
    if (!review) {
        e.preventDefault();
        alert('Please write a review');
        return;
    }
    
    if (review.length < 10) {
        e.preventDefault();
        alert('Please write a more detailed review (minimum 10 characters)');
        return;
    }
});
</script>

<?php require_once dirname(__DIR__, 2) . '/views/partials/footer.php'; ?> 