<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../partials/customer-header.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    // Profile update
    if (isset($_POST['update_profile'])) {
        // Validate full name
        if (empty($_POST['full_name'])) {
            $errors['full_name'] = "Full name is required";
        } elseif (strlen($_POST['full_name']) > 255) {
            $errors['full_name'] = "Full name cannot exceed 255 characters";
        }
        
        // Validate email
        if (empty($_POST['email'])) {
            $errors['email'] = "Email is required";
        } elseif (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "Invalid email format";
        } else {
            // Check if email is already taken by another user
            $sql = "SELECT id FROM users WHERE email = :email AND id != :user_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'email' => $_POST['email'],
                'user_id' => $_SESSION['user']['id']
            ]);
            if ($stmt->fetch()) {
                $errors['email'] = "Email is already taken";
            }
        }
        
        if (empty($errors)) {
            $sql = "UPDATE users SET 
                    full_name = :full_name,
                    email = :email,
                    updated_at = CURRENT_TIMESTAMP
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'full_name' => $_POST['full_name'],
                'email' => $_POST['email'],
                'id' => $_SESSION['user']['id']
            ]);
            
            // Update session data
            $_SESSION['user']['full_name'] = $_POST['full_name'];
            $_SESSION['user']['email'] = $_POST['email'];
            
            $_SESSION['success'] = "Profile updated successfully";
            header("Location: /customer/settings.php");
            exit;
        }
    }
    
    // Password change
    if (isset($_POST['change_password'])) {
        // Validate current password
        if (empty($_POST['current_password'])) {
            $errors['current_password'] = "Current password is required";
        } else {
            // Verify current password
            $sql = "SELECT password FROM users WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id' => $_SESSION['user']['id']]);
            $user = $stmt->fetch();
            
            if (!password_verify($_POST['current_password'], $user['password'])) {
                $errors['current_password'] = "Current password is incorrect";
            }
        }
        
        // Validate new password
        if (empty($_POST['new_password'])) {
            $errors['new_password'] = "New password is required";
        } elseif (strlen($_POST['new_password']) < 8) {
            $errors['new_password'] = "Password must be at least 8 characters long";
        }
        
        // Validate confirm password
        if ($_POST['new_password'] !== $_POST['confirm_password']) {
            $errors['confirm_password'] = "Passwords do not match";
        }
        
        if (empty($errors)) {
            $sql = "UPDATE users SET 
                    password = :password,
                    updated_at = CURRENT_TIMESTAMP
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'password' => password_hash($_POST['new_password'], PASSWORD_DEFAULT),
                'id' => $_SESSION['user']['id']
            ]);
            
            $_SESSION['success'] = "Password changed successfully";
            header("Location: /customer/settings.php");
            exit;
        }
    }
    
    // Notification preferences
    if (isset($_POST['update_preferences'])) {
        // Create notifications_settings table if it doesn't exist
        $sql = "CREATE TABLE IF NOT EXISTS notification_settings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL UNIQUE,
            email_notifications BOOLEAN DEFAULT 1,
            order_updates BOOLEAN DEFAULT 1,
            product_updates BOOLEAN DEFAULT 1,
            promotional_emails BOOLEAN DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )";
        $pdo->exec($sql);
        
        // Update or insert notification preferences
        $sql = "INSERT INTO notification_settings 
                (user_id, email_notifications, order_updates, product_updates, promotional_emails)
                VALUES (:user_id, :email_notifications, :order_updates, :product_updates, :promotional_emails)
                ON DUPLICATE KEY UPDATE
                email_notifications = VALUES(email_notifications),
                order_updates = VALUES(order_updates),
                product_updates = VALUES(product_updates),
                promotional_emails = VALUES(promotional_emails)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'user_id' => $_SESSION['user']['id'],
            'email_notifications' => isset($_POST['email_notifications']) ? 1 : 0,
            'order_updates' => isset($_POST['order_updates']) ? 1 : 0,
            'product_updates' => isset($_POST['product_updates']) ? 1 : 0,
            'promotional_emails' => isset($_POST['promotional_emails']) ? 1 : 0
        ]);
        
        $_SESSION['success'] = "Notification preferences updated successfully";
        header("Location: /customer/settings.php");
        exit;
    }
}

// Get current user data
$sql = "SELECT * FROM users WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute(['id' => $_SESSION['user']['id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get notification preferences
$sql = "SELECT * FROM notification_settings WHERE user_id = :user_id";
$stmt = $pdo->prepare($sql);
$stmt->execute(['user_id' => $_SESSION['user']['id']]);
$preferences = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
    'email_notifications' => 1,
    'order_updates' => 1,
    'product_updates' => 1,
    'promotional_emails' => 1
];
?>

<div class="container py-4">
    <div class="row">
        <div class="col-md-3">
            <div class="card mb-4">
                <div class="card-body">
                    <div class="nav flex-column nav-pills">
                        <a class="nav-link active" href="#profile" data-bs-toggle="pill">Profile</a>
                        <a class="nav-link" href="#security" data-bs-toggle="pill">Security</a>
                        <a class="nav-link" href="#notifications" data-bs-toggle="pill">Notifications</a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-9">
            <div class="tab-content">
                <!-- Profile Settings -->
                <div class="tab-pane fade show active" id="profile">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Profile Settings</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="full_name" class="form-label">Full Name</label>
                                    <input type="text" 
                                           class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>" 
                                           id="full_name" 
                                           name="full_name" 
                                           value="<?= htmlspecialchars($user['full_name']) ?>">
                                    <?php if (isset($errors['full_name'])): ?>
                                        <div class="invalid-feedback"><?= $errors['full_name'] ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" 
                                           class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" 
                                           id="email" 
                                           name="email" 
                                           value="<?= htmlspecialchars($user['email']) ?>">
                                    <?php if (isset($errors['email'])): ?>
                                        <div class="invalid-feedback"><?= $errors['email'] ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    Update Profile
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Security Settings -->
                <div class="tab-pane fade" id="security">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Change Password</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="current_password" class="form-label">Current Password</label>
                                    <input type="password" 
                                           class="form-control <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>" 
                                           id="current_password" 
                                           name="current_password">
                                    <?php if (isset($errors['current_password'])): ?>
                                        <div class="invalid-feedback"><?= $errors['current_password'] ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="new_password" class="form-label">New Password</label>
                                    <input type="password" 
                                           class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>" 
                                           id="new_password" 
                                           name="new_password">
                                    <?php if (isset($errors['new_password'])): ?>
                                        <div class="invalid-feedback"><?= $errors['new_password'] ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                                    <input type="password" 
                                           class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" 
                                           id="confirm_password" 
                                           name="confirm_password">
                                    <?php if (isset($errors['confirm_password'])): ?>
                                        <div class="invalid-feedback"><?= $errors['confirm_password'] ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <button type="submit" name="change_password" class="btn btn-primary">
                                    Change Password
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Notification Settings -->
                <div class="tab-pane fade" id="notifications">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Notification Preferences</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" 
                                               type="checkbox" 
                                               id="email_notifications" 
                                               name="email_notifications"
                                               <?= $preferences['email_notifications'] ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="email_notifications">
                                            Email Notifications
                                        </label>
                                    </div>
                                    <small class="text-muted d-block">
                                        Receive notifications via email
                                    </small>
                                </div>
                                
                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" 
                                               type="checkbox" 
                                               id="order_updates" 
                                               name="order_updates"
                                               <?= $preferences['order_updates'] ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="order_updates">
                                            Order Updates
                                        </label>
                                    </div>
                                    <small class="text-muted d-block">
                                        Get notified about your order status
                                    </small>
                                </div>
                                
                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" 
                                               type="checkbox" 
                                               id="product_updates" 
                                               name="product_updates"
                                               <?= $preferences['product_updates'] ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="product_updates">
                                            Product Updates
                                        </label>
                                    </div>
                                    <small class="text-muted d-block">
                                        Receive updates about products you're interested in
                                    </small>
                                </div>
                                
                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" 
                                               type="checkbox" 
                                               id="promotional_emails" 
                                               name="promotional_emails"
                                               <?= $preferences['promotional_emails'] ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="promotional_emails">
                                            Promotional Emails
                                        </label>
                                    </div>
                                    <small class="text-muted d-block">
                                        Receive promotional offers and newsletters
                                    </small>
                                </div>
                                
                                <button type="submit" name="update_preferences" class="btn btn-primary">
                                    Save Preferences
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?> 