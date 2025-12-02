<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../partials/customer-header.php';

// Mark notifications as read if requested
if (isset($_POST['mark_read']) && is_array($_POST['mark_read'])) {
    $sql = "UPDATE notifications SET is_read = 1 WHERE id IN (" . 
           implode(',', array_fill(0, count($_POST['mark_read']), '?')) . 
           ") AND user_id = ?";
    
    $stmt = $pdo->prepare($sql);
    $params = array_merge($_POST['mark_read'], [$_SESSION['user']['id']]);
    $stmt->execute($params);
}

// Delete notifications if requested
if (isset($_POST['delete']) && is_array($_POST['delete'])) {
    $sql = "DELETE FROM notifications WHERE id IN (" . 
           implode(',', array_fill(0, count($_POST['delete']), '?')) . 
           ") AND user_id = ?";
    
    $stmt = $pdo->prepare($sql);
    $params = array_merge($_POST['delete'], [$_SESSION['user']['id']]);
    $stmt->execute($params);
}

// Get all notifications for the user
$sql = "SELECT * FROM notifications 
        WHERE user_id = :user_id 
        ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute(['user_id' => $_SESSION['user']['id']]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group notifications by date
$groupedNotifications = [];
foreach ($notifications as $notification) {
    $date = date('Y-m-d', strtotime($notification['created_at']));
    $groupedNotifications[$date][] = $notification;
}
?>

<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Notifications</h5>
                    <?php if (!empty($notifications)): ?>
                        <form method="POST" class="d-flex gap-2">
                            <button type="submit" name="mark_all_read" class="btn btn-outline-primary btn-sm">
                                Mark All as Read
                            </button>
                            <button type="submit" name="clear_all" class="btn btn-outline-danger btn-sm">
                                Clear All
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if (empty($notifications)): ?>
                        <p class="text-center text-muted my-5">No notifications</p>
                    <?php else: ?>
                        <form method="POST">
                            <?php foreach ($groupedNotifications as $date => $dayNotifications): ?>
                                <h6 class="text-muted mb-3">
                                    <?php
                                    $today = date('Y-m-d');
                                    $yesterday = date('Y-m-d', strtotime('-1 day'));
                                    
                                    if ($date === $today) {
                                        echo 'Today';
                                    } elseif ($date === $yesterday) {
                                        echo 'Yesterday';
                                    } else {
                                        echo date('F j, Y', strtotime($date));
                                    }
                                    ?>
                                </h6>

                                <?php foreach ($dayNotifications as $notification): ?>
                                    <div class="notification-item p-3 mb-3 rounded <?= $notification['is_read'] ? 'bg-light' : 'bg-white border' ?>">
                                        <div class="d-flex align-items-center">
                                            <div class="notification-icon me-3">
                                                <?php
                                                $iconClass = match($notification['type']) {
                                                    'order' => 'fa-shopping-cart text-primary',
                                                    'product' => 'fa-box text-success',
                                                    'system' => 'fa-bell text-warning',
                                                    'task' => 'fa-tasks text-info',
                                                    default => 'fa-info-circle text-secondary'
                                                };
                                                ?>
                                                <i class="fas <?= $iconClass ?> fa-lg"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1">
                                                    <?= htmlspecialchars($notification['title']) ?>
                                                    <?php if (!$notification['is_read']): ?>
                                                        <span class="badge bg-primary ms-2">New</span>
                                                    <?php endif; ?>
                                                </h6>
                                                <p class="mb-1"><?= htmlspecialchars($notification['message']) ?></p>
                                                <small class="text-muted">
                                                    <?= date('g:i A', strtotime($notification['created_at'])) ?>
                                                </small>
                                            </div>
                                            <div class="notification-actions ms-3">
                                                <?php if (!$notification['is_read']): ?>
                                                    <button type="submit" name="mark_read[]" 
                                                            value="<?= $notification['id'] ?>" 
                                                            class="btn btn-sm btn-outline-primary me-2">
                                                        Mark as Read
                                                    </button>
                                                <?php endif; ?>
                                                <button type="submit" name="delete[]" 
                                                        value="<?= $notification['id'] ?>" 
                                                        class="btn btn-sm btn-outline-danger"
                                                        onclick="return confirm('Are you sure you want to delete this notification?')">
                                                    Delete
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?> 