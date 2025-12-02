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
    
    // Get all categories
    $categoryStmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    $categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $stock_quantity = intval($_POST['stock_quantity'] ?? 0);
        $category_id = intval($_POST['category_id'] ?? 0);
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        $errors = [];

        // Validate inputs
        if (empty($name)) {
            $errors[] = "Product name is required";
        }
        if (empty($description)) {
            $errors[] = "Product description is required";
        }
        if ($price <= 0) {
            $errors[] = "Price must be greater than 0";
        }
        if ($stock_quantity < 0) {
            $errors[] = "Stock quantity cannot be negative";
        }
        if ($category_id <= 0) {
            $errors[] = "Please select a category";
        }

        // Handle image upload
        $image_url = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];
            $file_type = $_FILES['image']['type'];
            
            if (!in_array($file_type, $allowed_types)) {
                $errors[] = "Invalid image type. Please upload a JPG, PNG, or WebP file.";
            } else {
                $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $file_name = uniqid('product_') . '.' . $file_extension;
                $upload_dir = dirname(__DIR__, 3) . '/public/uploads/products/';
                
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $upload_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $image_url = '/uploads/products/' . $file_name;
                } else {
                    $errors[] = "Failed to upload image";
                }
            }
        } else {
            $errors[] = "Product image is required";
        }

        if (empty($errors)) {
            // Begin transaction
            $pdo->beginTransaction();

            try {
                // Insert product
                $stmt = $pdo->prepare("
                    INSERT INTO products (
                        name, description, price, stock_quantity, 
                        category_id, vendor_id, image_url, is_active,
                        created_at, updated_at
                    ) VALUES (
                        :name, :description, :price, :stock_quantity,
                        :category_id, :vendor_id, :image_url, :is_active,
                        NOW(), NOW()
                    )
                ");

                $stmt->execute([
                    'name' => $name,
                    'description' => $description,
                    'price' => $price,
                    'stock_quantity' => $stock_quantity,
                    'category_id' => $category_id,
                    'vendor_id' => $_SESSION['user_id'],
                    'image_url' => $image_url,
                    'is_active' => $is_active
                ]);

                $pdo->commit();
                $_SESSION['success'] = "Product added successfully";
                header('Location: ../products.php');
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                error_log("Error creating product: " . $e->getMessage());
                $_SESSION['error'] = "Failed to create product";
            }
        }
    }

} catch (Exception $e) {
    error_log("Error in product creation: " . $e->getMessage());
    $_SESSION['error'] = "Failed to load form";
}
?>

<div class="main-content">
    <div class="page-header">
        <h1>Add New Product</h1>
        <a href="../products.php" class="btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Products
        </a>
    </div>

    <?php if (isset($errors) && !empty($errors)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?php 
            echo htmlspecialchars($_SESSION['error']);
            unset($_SESSION['error']);
            ?>
        </div>
    <?php endif; ?>

    <div class="form-container">
        <form action="" method="POST" enctype="multipart/form-data" class="product-form">
            <div class="form-grid">
                <div class="form-section">
                    <h2>Basic Information</h2>
                    
                    <div class="form-group">
                        <label for="name">Product Name *</label>
                        <input type="text" id="name" name="name" 
                               value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>"
                               required maxlength="255" class="form-input">
                    </div>

                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" rows="5" 
                                  required class="form-input"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                        <p class="help-text">Provide a detailed description of your product</p>
                    </div>

                    <div class="form-group">
                        <label for="category_id">Category *</label>
                        <select id="category_id" name="category_id" required class="form-input">
                            <option value="">Select a category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"
                                        <?php echo isset($_POST['category_id']) && $_POST['category_id'] == $category['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-section">
                    <h2>Pricing & Inventory</h2>
                    
                    <div class="form-group">
                        <label for="price">Price (₱) *</label>
                        <input type="number" id="price" name="price" 
                               value="<?php echo isset($_POST['price']) ? htmlspecialchars($_POST['price']) : ''; ?>"
                               required min="0" step="0.01" class="form-input">
                    </div>

                    <div class="form-group">
                        <label for="stock_quantity">Stock Quantity *</label>
                        <input type="number" id="stock_quantity" name="stock_quantity" 
                               value="<?php echo isset($_POST['stock_quantity']) ? htmlspecialchars($_POST['stock_quantity']) : ''; ?>"
                               required min="0" class="form-input">
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_active" value="1"
                                   <?php echo !isset($_POST['is_active']) || $_POST['is_active'] ? 'checked' : ''; ?>>
                            List product as active
                        </label>
                        <p class="help-text">Inactive products won't be visible to customers</p>
                    </div>
                </div>

                <div class="form-section">
                    <h2>Product Image</h2>
                    
                    <div class="form-group">
                        <label for="image">Product Image *</label>
                        <div class="image-upload-container">
                            <input type="file" id="image" name="image" 
                                   accept="image/jpeg,image/png,image/webp" required
                                   class="image-input" onchange="previewImage(this)">
                            <div class="image-preview" id="imagePreview">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click to upload or drag and drop</p>
                                <p class="help-text">JPG, PNG or WebP, max 5MB</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">
                    <i class="fas fa-plus"></i> Create Product
                </button>
                <a href="../products.php" class="btn-link">Cancel</a>
            </div>
        </form>
    </div>
</div>

<style>
    .main-content {
        padding: 2rem;
        max-width: 1200px;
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

    .form-container {
        background: white;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        padding: 2rem;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
        margin-bottom: 2rem;
    }

    .form-section {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .form-section h2 {
        font-size: 1.25rem;
        color: var(--text-color);
        margin: 0 0 1rem 0;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid #f0f0f0;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .form-group label {
        font-weight: 500;
        color: var(--text-color);
    }

    .form-input {
        padding: 0.75rem;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 1rem;
        transition: border-color 0.2s;
    }

    .form-input:focus {
        border-color: var(--primary-color);
        outline: none;
    }

    textarea.form-input {
        resize: vertical;
        min-height: 100px;
    }

    .help-text {
        font-size: 0.875rem;
        color: #666;
        margin: 0;
    }

    .checkbox-label {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        cursor: pointer;
    }

    .checkbox-label input[type="checkbox"] {
        width: 1rem;
        height: 1rem;
    }

    /* Image Upload */
    .image-upload-container {
        position: relative;
        width: 100%;
    }

    .image-input {
        position: absolute;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
        z-index: 2;
    }

    .image-preview {
        border: 2px dashed #ddd;
        border-radius: 10px;
        padding: 2rem;
        text-align: center;
        color: #666;
        transition: all 0.2s;
    }

    .image-preview i {
        font-size: 2rem;
        margin-bottom: 1rem;
    }

    .image-preview img {
        max-width: 100%;
        max-height: 200px;
        object-fit: contain;
        margin-top: 1rem;
    }

    .image-input:hover + .image-preview,
    .image-input:focus + .image-preview {
        border-color: var(--primary-color);
        color: var(--primary-color);
    }

    /* Form Actions */
    .form-actions {
        display: flex;
        gap: 1rem;
        align-items: center;
        padding-top: 1rem;
        border-top: 1px solid #eee;
    }

    /* Alert Styles */
    .alert {
        padding: 1rem;
        border-radius: 6px;
        margin-bottom: 1rem;
    }

    .alert-error {
        background: #f8d7da;
        color: #721c24;
    }

    .alert-error ul {
        margin: 0;
        padding-left: 1.5rem;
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

        .form-container {
            padding: 1rem;
        }

        .form-grid {
            grid-template-columns: 1fr;
        }

        .form-actions {
            flex-direction: column;
        }

        .form-actions .btn-primary,
        .form-actions .btn-link {
            width: 100%;
            text-align: center;
        }
    }
</style>

<script>
function previewImage(input) {
    const preview = document.getElementById('imagePreview');
    const file = input.files[0];

    if (file) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            preview.innerHTML = `
                <img src="${e.target.result}" alt="Preview">
                <p>${file.name}</p>
            `;
        }
        
        reader.readAsDataURL(file);
    } else {
        preview.innerHTML = `
            <i class="fas fa-cloud-upload-alt"></i>
            <p>Click to upload or drag and drop</p>
            <p class="help-text">JPG, PNG or WebP, max 5MB</p>
        `;
    }
}
</script>

<?php require_once dirname(__DIR__, 3) . '/views/partials/footer.php'; ?> 