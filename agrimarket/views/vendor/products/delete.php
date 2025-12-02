<?php
require_once dirname(__DIR__, 3) . '/views/partials/vendor-header.php';

// Check if user is logged in and is a vendor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'vendor') {
    $_SESSION['error'] = "Unauthorized access";
    header('Location: ../../auth/login.php');
    exit;
}

try {
    $pdo = require dirname(__DIR__, 3) . '/src/Config/database.php';
    
    // Get product ID from URL
    $product_id = intval($_GET['id'] ?? 0);
    if ($product_id <= 0) {
        $_SESSION['error'] = "Invalid product ID";
        header('Location: ../products.php');
        exit;
    }

    // Begin transaction
    $pdo->beginTransaction();

    try {
        // Get product details first to check ownership and get image URL
        $stmt = $pdo->prepare("
            SELECT image_url
            FROM products
            WHERE id = :id AND vendor_id = :vendor_id
        ");
        $stmt->execute([
            'id' => $product_id,
            'vendor_id' => $_SESSION['user_id']
        ]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            throw new Exception("Product not found or unauthorized");
        }

        // Check if product has any orders
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as order_count
            FROM order_items
            WHERE product_id = :product_id
        ");
        $stmt->execute(['product_id' => $product_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result['order_count'] > 0) {
            // If product has orders, just mark it as inactive instead of deleting
            $stmt = $pdo->prepare("
                UPDATE products
                SET is_active = 0, updated_at = NOW()
                WHERE id = :id AND vendor_id = :vendor_id
            ");
            $stmt->execute([
                'id' => $product_id,
                'vendor_id' => $_SESSION['user_id']
            ]);

            $_SESSION['success'] = "Product has been deactivated because it has existing orders";
        } else {
            // Delete product
            $stmt = $pdo->prepare("
                DELETE FROM products
                WHERE id = :id AND vendor_id = :vendor_id
            ");
            $stmt->execute([
                'id' => $product_id,
                'vendor_id' => $_SESSION['user_id']
            ]);

            // Delete product image if it exists
            if ($product['image_url'] && file_exists(dirname(__DIR__, 3) . '/public' . $product['image_url'])) {
                unlink(dirname(__DIR__, 3) . '/public' . $product['image_url']);
            }

            $_SESSION['success'] = "Product deleted successfully";
        }

        $pdo->commit();
        header('Location: ../products.php');
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }

} catch (Exception $e) {
    error_log("Error deleting product: " . $e->getMessage());
    $_SESSION['error'] = "Failed to delete product";
    header('Location: ../products.php');
    exit;
}
?> 