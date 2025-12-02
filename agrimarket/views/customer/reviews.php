<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../partials/customer-header.php';

// Handle review deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_review'])) {
    $reviewId = (int)$_POST['review_id'];
    
    // Verify the review belongs to the user
    $sql = "DELETE FROM reviews 
            WHERE id = :review_id AND customer_id = :customer_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'review_id' => $reviewId,
        'customer_id' => $_SESSION['user']['id']
    ]);
    
    if ($stmt->rowCount() > 0) {
        $_SESSION['success'] = "Review deleted successfully";
    } else {
        $_SESSION['error'] = "Failed to delete review";
    }
    
    header("Location: /customer/reviews.php");
    exit;
}

// Get all reviews by the customer
$sql = "SELECT r.*, p.name as product_name, p.image_url, v.business_name as vendor_name
        FROM reviews r
        JOIN products p ON r.product_id = p.id
        JOIN vendors v ON p.vendor_id = v.id
        WHERE r.customer_id = :customer_id
        ORDER BY r.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute(['customer_id' => $_SESSION['user']['id']]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get review statistics
$sql = "SELECT 
            COUNT(*) as total_reviews,
            AVG(rating) as avg_rating,
            SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
            SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
            SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
            SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
            SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star
        FROM reviews
        WHERE customer_id = :customer_id";
$stmt = $pdo->prepare($sql);
$stmt->execute(['customer_id' => $_SESSION['user']['id']]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<div class="container py-4">
    <!-- Review Statistics -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title">Review Summary</h5>
                    <div class="text-center my-3">
                        <h2 class="mb-0"><?= number_format($stats['avg_rating'], 1) ?></h2>
                        <div class="text-warning mb-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star<?= $i <= round($stats['avg_rating']) ? '' : '-o' ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <p class="text-muted mb-0">Based on <?= $stats['total_reviews'] ?> reviews</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-8 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title">Rating Distribution</h5>
                    <?php
                    $ratings = [
                        5 => $stats['five_star'],
                        4 => $stats['four_star'],
                        3 => $stats['three_star'],
                        2 => $stats['two_star'],
                        1 => $stats['one_star']
                    ];
                    
                    foreach ($ratings as $stars => $count):
                        $percentage = $stats['total_reviews'] > 0 
                            ? ($count / $stats['total_reviews']) * 100 
                            : 0;
                    ?>
                        <div class="d-flex align-items-center mb-2">
                            <div class="text-warning me-2" style="width: 70px;">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star<?= $i <= $stars ? '' : '-o' ?>" style="font-size: 0.8rem;"></i>
                                <?php endfor; ?>
                            </div>
                            <div class="progress flex-grow-1" style="height: 8px;">
                                <div class="progress-bar bg-warning" 
                                     role="progressbar" 
                                     style="width: <?= $percentage ?>%"
                                     aria-valuenow="<?= $percentage ?>" 
                                     aria-valuemin="0" 
                                     aria-valuemax="100">
                                </div>
                            </div>
                            <span class="ms-2" style="width: 40px;">
                                <?= $count ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Reviews List -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">My Reviews</h5>
        </div>
        <div class="card-body">
            <?php if (empty($reviews)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-star text-muted mb-3" style="font-size: 3rem;"></i>
                    <h5 class="text-muted">No reviews yet</h5>
                    <p class="mb-4">You haven't reviewed any products</p>
                    <a href="/customer/orders.php" class="btn btn-primary">
                        View My Orders
                    </a>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($reviews as $review): ?>
                        <div class="col-12 mb-4">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex">
                                        <img src="<?= $review['image_url'] ?: '/assets/images/placeholder.png' ?>" 
                                             alt="<?= htmlspecialchars($review['product_name']) ?>"
                                             class="rounded" 
                                             style="width: 100px; height: 100px; object-fit: cover;">
                                        <div class="ms-3 flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h5 class="mb-1">
                                                        <?= htmlspecialchars($review['product_name']) ?>
                                                    </h5>
                                                    <p class="text-muted mb-2">
                                                        Sold by <?= htmlspecialchars($review['vendor_name']) ?>
                                                    </p>
                                                </div>
                                                <div class="text-end">
                                                    <div class="text-warning mb-1">
                                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                                            <i class="fas fa-star<?= $i <= $review['rating'] ? '' : '-o' ?>"></i>
                                                        <?php endfor; ?>
                                                    </div>
                                                    <small class="text-muted">
                                                        <?= date('M d, Y', strtotime($review['created_at'])) ?>
                                                    </small>
                                                </div>
                                            </div>
                                            <p class="mb-2"><?= nl2br(htmlspecialchars($review['comment'])) ?></p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="badge bg-<?= getStatusColor($review['status']) ?>">
                                                    <?= ucfirst($review['status']) ?>
                                                </span>
                                                <form method="POST" 
                                                      onsubmit="return confirm('Are you sure you want to delete this review?');">
                                                    <input type="hidden" name="review_id" value="<?= $review['id'] ?>">
                                                    <button type="submit" 
                                                            name="delete_review" 
                                                            class="btn btn-sm btn-outline-danger">
                                                        Delete Review
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
function getStatusColor($status) {
    return match($status) {
        'pending' => 'warning',
        'approved' => 'success',
        'rejected' => 'danger',
        default => 'secondary'
    };
}

require_once __DIR__ . '/../partials/footer.php';
?> 