<?php
require_once dirname(__DIR__, 2) . '/views/partials/customer-header.php';

// Get user data
$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    header('Location: ../auth/login.php');
    exit;
}

try {
    $pdo = require dirname(__DIR__, 2) . '/src/Config/database.php';
    
    // Fetch user details
    $stmt = $pdo->prepare("
        SELECT 
            u.*,
            COUNT(DISTINCT o.id) as total_orders,
            COUNT(DISTINCT r.id) as total_reviews
        FROM users u
        LEFT JOIN orders o ON u.id = o.customer_id
        LEFT JOIN reviews r ON u.id = r.customer_id
        WHERE u.id = :user_id
        GROUP BY u.id
    ");
    $stmt->execute(['user_id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $errors = [];

        // Validate inputs
        if (empty($fullName)) {
            $errors[] = "Full name is required";
        }
        if (empty($email)) {
            $errors[] = "Email is required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format";
        }
        if (!empty($phone) && !preg_match("/^[0-9]{10}$/", $phone)) {
            $errors[] = "Invalid phone number format";
        }

        // Handle password change if requested
        if (!empty($currentPassword)) {
            if (empty($newPassword)) {
                $errors[] = "New password is required when changing password";
            } elseif (strlen($newPassword) < 8) {
                $errors[] = "New password must be at least 8 characters long";
            } elseif ($newPassword !== $confirmPassword) {
                $errors[] = "New passwords do not match";
            }

            // Verify current password
            if (!password_verify($currentPassword, $user['password'])) {
                $errors[] = "Current password is incorrect";
            }
        }

        if (empty($errors)) {
            // Begin transaction
            $pdo->beginTransaction();

            try {
                // Update basic info
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET full_name = :full_name,
                        email = :email,
                        phone = :phone,
                        updated_at = NOW()
                    WHERE id = :user_id
                ");
                $stmt->execute([
                    'full_name' => $fullName,
                    'email' => $email,
                    'phone' => $phone,
                    'user_id' => $userId
                ]);

                // Update password if provided
                if (!empty($newPassword)) {
                    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("
                        UPDATE users 
                        SET password = :password 
                        WHERE id = :user_id
                    ");
                    $stmt->execute([
                        'password' => $hashedPassword,
                        'user_id' => $userId
                    ]);
                }

                $pdo->commit();
                $_SESSION['success'] = "Profile updated successfully";
                header("Location: profile.php");
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                error_log("Error updating profile: " . $e->getMessage());
                $_SESSION['error'] = "Failed to update profile. Please try again.";
            }
        }
    }

} catch (Exception $e) {
    error_log("Error fetching user data: " . $e->getMessage());
    $_SESSION['error'] = "Unable to load profile data. Please try again later.";
    header('Location: dashboard.php');
    exit;
}
?>

<div class="main-content">
    <div class="profile-header">
        <h1>My Profile</h1>
        <p class="last-updated">Last updated: <?php echo date('F j, Y', strtotime($user['updated_at'])); ?></p>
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

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="profile-grid">
        <!-- Profile Statistics -->
        <div class="profile-card stats-card">
            <h2>Account Overview</h2>
            <div class="stats-grid">
                <div class="stat-item">
                    <span class="stat-value"><?php echo $user['total_orders']; ?></span>
                    <span class="stat-label">Orders</span>
                </div>
                <div class="stat-item">
                    <span class="stat-value"><?php echo $user['total_reviews']; ?></span>
                    <span class="stat-label">Reviews</span>
                </div>
                <div class="stat-item">
                    <span class="stat-value"><?php echo date('M Y', strtotime($user['created_at'])); ?></span>
                    <span class="stat-label">Member Since</span>
                </div>
            </div>
        </div>

        <!-- Profile Form -->
        <div class="profile-card form-card">
            <h2>Personal Information</h2>
            <form method="POST" action="" class="profile-form">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" 
                           value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" 
                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                           pattern="[0-9]{10}" title="Please enter a valid 10-digit phone number">
                    <small>Format: 10 digits without spaces or special characters</small>
                </div>

                <h3>Change Password</h3>
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password">
                </div>

                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" 
                           minlength="8" 
                           pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}" 
                           title="Must contain at least one number, one uppercase and lowercase letter, and at least 8 characters">
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password">
                </div>

                <div class="password-requirements">
                    <h4>Password Requirements:</h4>
                    <ul>
                        <li>At least 8 characters long</li>
                        <li>Contains at least one uppercase letter</li>
                        <li>Contains at least one lowercase letter</li>
                        <li>Contains at least one number</li>
                    </ul>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary">Save Changes</button>
                    <a href="dashboard.php" class="btn-secondary">Cancel</a>
                </div>
            </form>
        </div>

        <!-- Account Settings -->
        <div class="profile-card settings-card">
            <h2>Account Settings</h2>
            <div class="settings-list">
                <div class="setting-item">
                    <div class="setting-info">
                        <h3>Email Notifications</h3>
                        <p>Receive updates about your orders and account</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox" checked>
                        <span class="slider round"></span>
                    </label>
                </div>

                <div class="setting-item">
                    <div class="setting-info">
                        <h3>SMS Notifications</h3>
                        <p>Get order status updates via SMS</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox">
                        <span class="slider round"></span>
                    </label>
                </div>

                <div class="setting-item danger-zone">
                    <div class="setting-info">
                        <h3>Delete Account</h3>
                        <p>Permanently delete your account and all data</p>
                    </div>
                    <button class="btn-danger">Delete Account</button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .main-content {
        padding: 2rem;
        max-width: 1200px;
        margin: 0 auto;
    }

    .profile-header {
        margin-bottom: 2rem;
    }

    .profile-header h1 {
        margin: 0;
        color: var(--text-color);
    }

    .last-updated {
        color: #666;
        margin: 0.5rem 0 0 0;
    }

    .profile-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
    }

    .profile-card {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .profile-card h2 {
        margin: 0 0 1.5rem 0;
        color: var(--text-color);
    }

    /* Stats Card */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
        gap: 1rem;
        text-align: center;
    }

    .stat-item {
        padding: 1rem;
        background: #f8f9fa;
        border-radius: 8px;
    }

    .stat-value {
        display: block;
        font-size: 1.5rem;
        font-weight: 600;
        color: var(--primary-color);
    }

    .stat-label {
        display: block;
        color: #666;
        margin-top: 0.25rem;
    }

    /* Form Card */
    .profile-form {
        display: grid;
        gap: 1.5rem;
    }

    .form-group {
        display: grid;
        gap: 0.5rem;
    }

    .form-group label {
        font-weight: 500;
        color: var(--text-color);
    }

    .form-group input {
        padding: 0.75rem;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 1rem;
    }

    .form-group input:focus {
        border-color: var(--primary-color);
        outline: none;
        box-shadow: 0 0 0 2px rgba(var(--primary-color-rgb), 0.1);
    }

    .form-group small {
        color: #666;
        font-size: 0.875rem;
    }

    .password-requirements {
        background: #f8f9fa;
        padding: 1rem;
        border-radius: 6px;
        margin: 1rem 0;
    }

    .password-requirements h4 {
        margin: 0 0 0.5rem 0;
        font-size: 0.875rem;
        color: var(--text-color);
    }

    .password-requirements ul {
        margin: 0;
        padding-left: 1.25rem;
        font-size: 0.875rem;
        color: #666;
    }

    .form-actions {
        display: flex;
        gap: 1rem;
        margin-top: 1rem;
    }

    /* Settings Card */
    .settings-list {
        display: grid;
        gap: 1.5rem;
    }

    .setting-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-bottom: 1.5rem;
        border-bottom: 1px solid #eee;
    }

    .setting-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .setting-info h3 {
        margin: 0 0 0.25rem 0;
        font-size: 1rem;
    }

    .setting-info p {
        margin: 0;
        color: #666;
        font-size: 0.875rem;
    }

    /* Switch Toggle */
    .switch {
        position: relative;
        display: inline-block;
        width: 50px;
        height: 24px;
    }

    .switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }

    .slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #ccc;
        transition: .4s;
    }

    .slider:before {
        position: absolute;
        content: "";
        height: 16px;
        width: 16px;
        left: 4px;
        bottom: 4px;
        background-color: white;
        transition: .4s;
    }

    input:checked + .slider {
        background-color: var(--primary-color);
    }

    input:checked + .slider:before {
        transform: translateX(26px);
    }

    .slider.round {
        border-radius: 24px;
    }

    .slider.round:before {
        border-radius: 50%;
    }

    /* Danger Zone */
    .danger-zone {
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #fee2e2;
    }

    .btn-danger {
        background: #dc2626;
        color: white;
        border: none;
        padding: 0.5rem 1rem;
        border-radius: 6px;
        cursor: pointer;
        font-size: 0.875rem;
    }

    .btn-danger:hover {
        background: #b91c1c;
    }

    /* Alert Messages */
    .alert {
        padding: 1rem;
        border-radius: 6px;
        margin-bottom: 2rem;
    }

    .alert-error {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }

    .alert-success {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;
    }

    .alert ul {
        margin: 0;
        padding-left: 1.25rem;
    }

    @media (max-width: 768px) {
        .main-content {
            padding: 1rem;
        }

        .profile-grid {
            grid-template-columns: 1fr;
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

<?php require_once dirname(__DIR__, 2) . '/views/partials/footer.php'; ?> 