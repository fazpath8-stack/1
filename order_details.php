<?php
$page_title = 'تفاصيل الطلب';
require_once 'includes/header.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$user = getCurrentUser();
$orderId = (int)($_GET['id'] ?? 0);

if ($orderId === 0) {
    redirect('dashboard.php');
}

$db = getDB();
$lang = getCurrentLanguage();
$error = '';
$success = '';

// Fetch order details
$stmt = $db->prepare("
    SELECT 
        o.*, 
        s.name, s.nameAr, 
        c.name AS clientName, c.id AS clientId,
        d.name AS designerName, d.id AS designerId
    FROM orders o
    JOIN services s ON o.serviceId = s.id
    JOIN users c ON o.clientId = c.id
    LEFT JOIN users d ON o.designerId = d.id
    WHERE o.id = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    redirect('dashboard.php');
}

// Check if user is authorized to view this order
if ($order['clientId'] !== $user['id'] && $order['designerId'] !== $user['id']) {
    // If designer, check if order is pending and in their category (simple check for now)
    if ($user['userType'] === 'designer' && $order['status'] === 'pending') {
        // Allow viewing of pending orders for all designers for now, as category matching is complex
    } else {
        redirect('dashboard.php');
    }
}

// Handle designer actions (Mark as In Progress, Mark as Completed)
if ($user['userType'] === 'designer' && $order['designerId'] === $user['id'] && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    try {
        $db->beginTransaction();
        
        if ($action === 'start' && $order['status'] === 'assigned') {
            $updateStmt = $db->prepare("UPDATE orders SET status = 'in_progress' WHERE id = ?");
            $updateStmt->execute([$orderId]);
            $success = t('orders.start.success');
            addNotification($orderId, 'orderStarted', $order['clientId']);
        } elseif ($action === 'complete' && $order['status'] === 'in_progress') {
            $updateStmt = $db->prepare("UPDATE orders SET status = 'completed' WHERE id = ?");
            $updateStmt->execute([$orderId]);
            $success = t('orders.complete.success');
            addNotification($orderId, 'orderCompleted', $order['clientId']);
        }
        
        $db->commit();
        // Refresh order data
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
    } catch (Exception $e) {
        $db->rollBack();
        error_log("Designer order action error: " . $e->getMessage());
        $error = t('common.error');
    }
}

// Handle client actions (Pay, Rate)
if ($user['userType'] === 'client' && $order['clientId'] === $user['id'] && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'pay' && $order['status'] === 'pending') {
        // Redirect to payment page (will be created in phase 5)
        redirect('payment.php?orderId=' . $orderId);
    }
    // Rating will be handled in a separate page (rate_designer.php)
}

?>

    <div class="dashboard-layout">
        <div class="sidebar">
            <nav class="sidebar-nav">
                <a href="dashboard.php">
                    <?php echo t('nav.dashboard'); ?>
                </a>
                <a href="settings.php">
                    <?php echo t('nav.settings'); ?>
                </a>
            </nav>
        </div>
        
        <div class="dashboard-content">
            <div class="dashboard-header">
                <h1><?php echo t('orders.details'); ?> #<?php echo $order['id']; ?></h1>
                <p><?php echo $lang === 'ar' ? $order['nameAr'] : $order['name']; ?></p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Order Details Card -->
                <div class="dashboard-card md:col-span-2">
                    <h3 class="text-xl font-bold mb-4"><?php echo t('orders.orderInfo'); ?></h3>
                    <div class="space-y-3">
                        <p><strong><?php echo t('services.title'); ?>:</strong> <?php echo $lang === 'ar' ? $order['nameAr'] : $order['name']; ?></p>
                        <p><strong><?php echo t('orders.client'); ?>:</strong> <?php echo htmlspecialchars($order['clientName']); ?></p>
                        <p><strong><?php echo t('orders.designer'); ?>:</strong> <?php echo $order['designerName'] ? htmlspecialchars($order['designerName']) : t('common.notAssigned'); ?></p>
                        <p><strong><?php echo t('services.price'); ?>:</strong> <?php echo number_format($order['price'] / 100, 0); ?> <?php echo t('services.sar'); ?></p>
                        <p><strong><?php echo t('orders.status'); ?>:</strong> <span class="order-status status-<?php echo $order['status']; ?>"><?php echo t('orders.' . $order['status']); ?></span></p>
                        <p><strong><?php echo t('orders.date'); ?>:</strong> <?php echo date('Y-m-d H:i', strtotime($order['createdAt'])); ?></p>
                        <p><strong><?php echo t('orders.description'); ?>:</strong></p>
                        <div class="p-3 border rounded-lg bg-background-light dark:bg-background-dark">
                            <?php echo nl2br(htmlspecialchars($order['description'])); ?>
                        </div>
                    </div>
                </div>
                
                <!-- Actions Card -->
                <div class="dashboard-card">
                    <h3 class="text-xl font-bold mb-4"><?php echo t('common.actions'); ?></h3>
                    <div class="space-y-3">
                        <?php if ($user['userType'] === 'client' && $order['clientId'] === $user['id']): ?>
                            <?php if ($order['status'] === 'pending'): ?>
                                <form method="POST">
                                    <input type="hidden" name="action" value="pay">
                                    <button type="submit" class="btn btn-success w-full"><?php echo t('orders.payNow'); ?></button>
                                </form>
                            <?php elseif ($order['status'] === 'completed' && !$order['isRated']): ?>
                                <a href="rate_designer.php?orderId=<?php echo $order['id']; ?>" class="btn btn-primary w-full"><?php echo t('common.rate'); ?></a>
                            <?php endif; ?>
                            <a href="messages.php?orderId=<?php echo $order['id']; ?>" class="btn btn-info w-full"><?php echo t('nav.messages'); ?></a>
                        <?php elseif ($user['userType'] === 'designer' && $order['designerId'] === $user['id']): ?>
                            <?php if ($order['status'] === 'assigned'): ?>
                                <form method="POST">
                                    <input type="hidden" name="action" value="start">
                                    <button type="submit" class="btn btn-primary w-full"><?php echo t('orders.markInProgress'); ?></button>
                                </form>
                            <?php elseif ($order['status'] === 'in_progress'): ?>
                                <form method="POST">
                                    <input type="hidden" name="action" value="complete">
                                    <button type="submit" class="btn btn-success w-full"><?php echo t('orders.markCompleted'); ?></button>
                                </form>
                            <?php endif; ?>
                            <a href="messages.php?orderId=<?php echo $order['id']; ?>" class="btn btn-info w-full"><?php echo t('nav.messages'); ?></a>
                        <?php elseif ($user['userType'] === 'designer' && $order['status'] === 'pending'): ?>
                            <form method="POST" action="dashboard.php">
                                <input type="hidden" name="orderId" value="<?php echo $order['id']; ?>">
                                <button type="submit" name="action" value="accept" class="btn btn-success w-full mb-2"><?php echo t('orders.accept'); ?></button>
                                <button type="submit" name="action" value="reject" class="btn btn-error w-full"><?php echo t('orders.reject'); ?></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
