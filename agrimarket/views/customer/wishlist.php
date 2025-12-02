<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../partials/customer-header.php';

// First, let's add a wishlist table if it doesn't exist in the database
$sql = "CREATE TABLE IF NOT EXISTS wishlists (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist (user_id, product_id)
)";
$pdo->exec($sql);

// Handle adding/removing items from wishlist
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_to_wishlist'])) {
        $productId = (int)$_POST['product_id'];
        try {
            $sql = "INSERT INTO wishlists (user_id, product_id) VALUES (:user_id, :product_id)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'user_id' => $_SESSION['user']['id'],
                'product_id' => $productId
            ]);
            $_SESSION['success'] = "Product added to wishlist";
        } catch (\PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate entry
                $_SESSION['error'] = "Product is already in your wishlist";
            } else {
                $_SESSION['error'] = "Failed to add product to wishlist";
            }
        }
    } elseif (isset($_POST['remove_from_wishlist'])) {
        $productId = (int)$_POST['product_id'];
        $sql = "DELETE FROM wishlists WHERE user_id = :user_id AND product_id = :product_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'user_id' => $_SESSION['user']['id'],
            'product_id' => $productId
        ]);
        $_SESSION['success'] = "Product removed from wishlist";
    }
    
    // Redirect to remove POST data
    header("Location: /customer/wishlist.php");
    exit;
}

// Get wishlist items with product details
$sql = "SELECT p.*, v.business_name as vendor_name, w.created_at as added_on
        FROM wishlists w
        JOIN products p ON w.product_id = p.id
        JOIN vendors v ON p.vendor_id = v.id
        WHERE w.user_id = :user_id
        ORDER BY w.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute(['user_id' => $_SESSION['user']['id']]);
$wishlistItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">My Wishlist</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($wishlistItems)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-heart text-muted mb-3" style="font-size: 3rem;"></i>
                            <h5 class="text-muted">Your wishlist is empty</h5>
                            <p class="mb-4">Save items you'd like to buy later</p>
                            <a href="/customer/products.php" class="btn btn-primary">
                                Browse Products
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                            <?php foreach ($wishlistItems as $item): ?>
                                <div class="col">
                                    <div class="card h-100">
                                        <img src="<?= $item['image_url'] ?: '/assets/images/placeholder.png' ?>" 
                                             class="card-img-top" alt="<?= htmlspecialchars($item['name']) ?>"
                                             style="height: 200px; object-fit: cover;">
                                        <div class="card-body">
                                            <h5 class="card-title"><?= htmlspecialchars($item['name']) ?></h5>
                                            <p class="card-text text-muted mb-1">
                                                Sold by: <?= htmlspecialchars($item['vendor_name']) ?>
                                            </p>
                                            <p class="card-text mb-2">
                                                <strong class="text-primary">
                                                    ₱<?= number_format($item['price'], 2) ?>
                                                </strong>
                                                <small class="text-muted">per <?= htmlspecialchars($item['unit']) ?></small>
                                            </p>
                                            <p class="card-text">
                                                <small class="text-muted">
                                                    Added on <?= date('M d, Y', strtotime($item['added_on'])) ?>
                                                </small>
                                            </p>
                                        </div>
                                        <div class="card-footer bg-white">
                                            <div class="d-flex gap-2">
                                                <?php if ($item['stock_quantity'] > 0): ?>
                                                    <form method="POST" action="/customer/cart.php" class="flex-grow-1">
                                                        <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                                        <input type="hidden" name="quantity" value="1">
                                                        <button type="submit" name="add_to_cart" 
                                                                class="btn btn-primary w-100">
                                                            Add to Cart
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <button class="btn btn-secondary w-100" disabled>
                                                        Out of Stock
                                                    </button>
                                                <?php endif; ?>
                                                <form method="POST" onsubmit="return confirm('Remove this item from wishlist?');">
                                                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                                    <button type="submit" name="remove_from_wishlist" 
                                                            class="btn btn-outline-danger">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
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
    </div>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?> 