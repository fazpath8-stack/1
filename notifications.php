<?php
$page_title = 'الإشعارات';
require_once 'includes/header.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$user = getCurrentUser();
$db = getDB();
$lang = getCurrentLanguage();
$error = '';
$success = '';

// Handle marking all as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    try {
        $stmt = $db->prepare("UPDATE notifications SET isRead = 1 WHERE userId = ? AND isRead = 0");
        $stmt->execute([$user['id']]);
        $success = t('notifications.markedAllRead');
    } catch (Exception $e) {
        error_log("Mark all read error: " . $e->getMessage());
        $error = t('common.error');
    }
}

// Fetch notifications
$stmt = $db->prepare("
    SELECT 
        n.*, s.name, s.nameAr
    FROM notifications n
    LEFT JOIN orders o ON n.orderId = o.id
    LEFT JOIN services s ON o.serviceId = s.id
    WHERE n.userId = ?
    ORDER BY n.createdAt DESC
");
$stmt->execute([$user['id']]);
$notifications = $stmt->fetchAll();
?>

    <div class="dashboard-layout">
        <div class="sidebar">
            <nav class="sidebar-nav">
                <a href="dashboard.php">
                    <?php echo t('nav.dashboard'); ?>
                </a>
                <?php if ($user['userType'] === 'designer'): ?>
                    <a href="messages.php">
                        <?php echo t('nav.messages'); ?>
                    </a>
                    <a href="notifications.php" class="active">
                        <?php echo t('notifications.title'); ?>
                    </a>
                <?php endif; ?>
                <a href="settings.php">
                    <?php echo t('nav.settings'); ?>
                </a>
            </nav>
        </div>
        
        <div class="dashboard-content">
            <div class="dashboard-header">
                <h1><?php echo t('notifications.title'); ?></h1>
                <p><?php echo t('notifications.subtitle'); ?></p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <div class="flex justify-<?php echo $dir === 'rtl' ? 'start' : 'end'; ?> mb-4">
                <form method="POST">
                    <button type="submit" name="mark_all_read" class="btn btn-outline btn-sm"><?php echo t('notifications.markAllRead'); ?></button>
                </form>
            </div>
            
            <?php if (empty($notifications)): ?>
                <div class="alert alert-info"><?php echo t('notifications.noNotifications'); ?></div>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($notifications as $notification): ?>
                        <?php
                        $link = 'notifications.php';
                        if ($notification['orderId']) {
                            $link = 'order_details.php?id=' . $notification['orderId'];
                            if ($notification['type'] === 'newMessage') {
                                $link = 'messages.php?orderId=' . $notification['orderId'];
                            }
                        }
                        ?>
                        <a href="<?php echo $link; ?>" class="notification-item <?php echo $notification['isRead'] ? 'read' : 'unread'; ?>">
                            <div class="notification-icon">
                                <?php if ($notification['type'] === 'newMessage'): ?>
                                    <i class="fas fa-envelope"></i>
                                <?php elseif ($notification['type'] === 'orderAccepted'): ?>
                                    <i class="fas fa-check-circle"></i>
                                <?php elseif ($notification['type'] === 'orderCompleted'): ?>
                                    <i class="fas fa-trophy"></i>
                                <?php else: ?>
                                    <i class="fas fa-bell"></i>
                                <?php endif; ?>
                            </div>
                            <div class="notification-content">
                                <p class="notification-message"><?php echo htmlspecialchars($notification['message']); ?></p>
                                <?php if ($notification['orderId']): ?>
                                    <p class="notification-meta">
                                        <?php echo t('orders.order'); ?> #<?php echo $notification['orderId']; ?> - 
                                        <?php echo $lang === 'ar' ? $notification['nameAr'] : $notification['name']; ?>
                                    </p>
                                <?php endif; ?>
                                <p class="notification-time"><?php echo date('Y-m-d H:i', strtotime($notification['createdAt'])); ?></p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
