<?php
$page_title = 'لوحة التحكم';
require_once 'includes/header.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$user = getCurrentUser();

// Define a constant for dashboard access
define('DASHBOARD_ACCESS', true);
?>

    <div class="dashboard-layout">
        <div class="sidebar">
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="active">
                    <?php echo t('nav.dashboard'); ?>
                </a>
                <?php if ($user['userType'] === 'client'): ?>
                    <a href="order.php">
                        <?php echo t('orders.create'); ?>
                    </a>
                    <a href="messages.php">
                        <?php echo t('nav.messages'); ?>
                    </a>
                    <a href="payment.php">
                        <?php echo t('nav.payments'); ?>
                    </a>
                <?php else: ?>
                    <a href="messages.php">
                        <?php echo t('nav.messages'); ?>
                    </a>
                    <a href="notifications.php">
                        <?php echo t('notifications.title'); ?>
                    </a>
                <?php endif; ?>
                <a href="settings.php">
                    <?php echo t('nav.settings'); ?>
                </a>
            </nav>
        </div>
        
        <div class="dashboard-content">
            <?php if ($user['userType'] === 'client'): ?>
                <?php require_once 'includes/dashboard_client.php'; ?>
            <?php else: ?>
                <?php require_once 'includes/dashboard_designer.php'; ?>
            <?php endif; ?>
        </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
