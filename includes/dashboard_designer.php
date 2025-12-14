<?php
// Designer Dashboard Content
if (!defined('DASHBOARD_ACCESS')) {
    die('Access Denied');
}

$db = getDB();
$user = getCurrentUser();
$lang = getCurrentLanguage();

// Handle order acceptance/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $orderId = (int)($_POST['orderId'] ?? 0);
    $action = $_POST['action'];
    
    try {
        $db->beginTransaction();
        
        $stmt = $db->prepare("SELECT status, designerId FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        
        if ($order && $order['status'] === 'pending') {
            if ($action === 'accept') {
                // Check if order is still pending (not accepted by another designer)
                $checkStmt = $db->prepare("SELECT status FROM orders WHERE id = ?");
                $checkStmt->execute([$orderId]);
                $currentOrder = $checkStmt->fetch();
                
                if ($currentOrder && $currentOrder['status'] === 'pending') {
                    // Assign and change status to assigned
                    $updateStmt = $db->prepare("UPDATE orders SET designerId = ?, status = 'assigned' WHERE id = ? AND status = 'pending'");
                    $updateStmt->execute([$user['id'], $orderId]);
                    
                    // Get client ID for notification
                    $clientStmt = $db->prepare("SELECT clientId FROM orders WHERE id = ?");
                    $clientStmt->execute([$orderId]);
                    $orderData = $clientStmt->fetch();
                    
                    // Add notification for client
                    addNotification($orderId, 'orderAccepted', $orderData['clientId']);
                    
                    $success = t('orders.accept.success');
                } else {
                    $error = $lang === 'ar' ? 'عذراً، تم قبول هذا الطلب من قبل مصمم آخر' : 'Sorry, this order was already accepted by another designer';
                }
            } elseif ($action === 'reject') {
                // Just change status to cancelled (or rejected, but using cancelled for simplicity)
                $updateStmt = $db->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ? AND status = 'pending'");
                $updateStmt->execute([$orderId]);
                
                // Add notification for client
                addNotification($orderId, 'orderRejected', $order['clientId']);
                
                $success = t('orders.reject.success');
            }
        }
        
        $db->commit();
    } catch (Exception $e) {
        $db->rollBack();
        error_log("Designer order action error: " . $e->getMessage());
        $error = t('common.error');
    }
}

// Fetch designer's orders (assigned or in progress)
$stmt = $db->prepare("
    SELECT 
        o.id, o.status, o.price, o.description, o.createdAt,
        s.name, s.nameAr,
        c.name AS clientName, c.id AS clientId
    FROM orders o
    JOIN services s ON o.serviceId = s.id
    JOIN users c ON o.clientId = c.id
    WHERE o.designerId = ? AND o.status IN ('assigned', 'in_progress')
    ORDER BY o.createdAt DESC
");
$stmt->execute([$user['id']]);
$activeOrders = $stmt->fetchAll();

// Fetch designer's software IDs
$stmt = $db->prepare("
    SELECT softwareId FROM designerSoftware WHERE designerId = ?
");
$stmt->execute([$user['id']]);
$designerSoftwareIds = array_column($stmt->fetchAll(), 'softwareId');

// Fetch pending orders that match designer's skills
$pendingOrders = [];
if (!empty($designerSoftwareIds)) {
    $stmt = $db->prepare("
        SELECT 
            o.id, o.price, o.description, o.createdAt,
            s.name, s.nameAr, s.category, s.requiredSoftwareIds
        FROM orders o
        JOIN services s ON o.serviceId = s.id
        WHERE o.status = 'pending'
        ORDER BY o.createdAt DESC
    ");
    $stmt->execute();
    $allPendingOrders = $stmt->fetchAll();
    
    // Filter orders based on designer's software skills
    foreach ($allPendingOrders as $order) {
        if (empty($order['requiredSoftwareIds'])) {
            // If no required software specified, show to all designers
            $pendingOrders[] = $order;
        } else {
            $requiredIds = array_map('intval', explode(',', $order['requiredSoftwareIds']));
            // Check if designer has at least one of the required software
            if (array_intersect($designerSoftwareIds, $requiredIds)) {
                $pendingOrders[] = $order;
            }
        }
    }
}

// Fetch designer's software skills
$stmt = $db->prepare("
    SELECT ds.name, ds.nameAr
    FROM designerSoftware dso
    JOIN designSoftware ds ON dso.softwareId = ds.id
    WHERE dso.designerId = ?
");
$stmt->execute([$user['id']]);
$softwareSkills = $stmt->fetchAll();
?>

<div class="dashboard-header">
    <h1><?php echo t('common.welcome'); ?>, <?php echo htmlspecialchars($user['username']); ?>!</h1>
    <p><?php echo t('dashboard.designer.subtitle'); ?></p>
</div>

<!-- Designer Profile Summary -->
<div class="dashboard-card mb-4">
    <h3><?php echo t('dashboard.designer.profileSummary'); ?></h3>
    <div class="flex justify-between items-center mt-4">
        <div>
            <p class="text-lg font-bold"><?php echo t('common.rating'); ?>:</p>
            <div class="rating">
                <?php 
                // Placeholder for actual rating calculation
                $rating = getDesignerRating($user['id']); 
                for ($i = 1; $i <= 5; $i++): ?>
                    <span class="star <?php echo $i <= floor($rating) ? 'filled' : 'empty'; ?>">★</span>
                <?php endfor; ?>
                <span class="text-sm text-muted-foreground">(<?php echo number_format($rating, 1); ?>)</span>
            </div>
        </div>
        <div>
            <p class="text-lg font-bold"><?php echo t('settings.software'); ?>:</p>
            <p class="text-sm text-muted-foreground">
                <?php 
                $skills = array_map(function($s) use ($lang) {
                    return $lang === 'ar' ? $s['nameAr'] : $s['name'];
                }, $softwareSkills);
                echo implode(', ', $skills);
                ?>
            </p>
        </div>
    </div>
    <div class="mt-4 text-<?php echo $dir === 'rtl' ? 'left' : 'right'; ?>">
        <a href="settings.php?tab=software" class="btn btn-outline btn-sm"><?php echo t('settings.software'); ?></a>
    </div>
</div>

<!-- Active Orders Section -->
<div class="dashboard-card mb-4">
    <h3><?php echo t('dashboard.designer.activeOrders'); ?></h3>
    <?php if (empty($activeOrders)): ?>
        <div class="alert alert-info"><?php echo t('dashboard.designer.noActiveOrders'); ?></div>
    <?php else: ?>
        <table class="table-auto w-full mt-4">
            <thead>
                <tr class="text-<?php echo $dir === 'rtl' ? 'right' : 'left'; ?>">
                    <th class="p-2"><?php echo t('orders.id'); ?></th>
                    <th class="p-2"><?php echo t('services.title'); ?></th>
                    <th class="p-2"><?php echo t('orders.client'); ?></th>
                    <th class="p-2"><?php echo t('orders.status'); ?></th>
                    <th class="p-2"><?php echo t('common.actions'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($activeOrders as $order): ?>
                    <tr class="border-t border-border">
                        <td class="p-2">#<?php echo $order['id']; ?></td>
                        <td class="p-2"><?php echo $lang === 'ar' ? $order['nameAr'] : $order['name']; ?></td>
                        <td class="p-2"><?php echo htmlspecialchars($order['clientName']); ?></td>
                        <td class="p-2"><span class="order-status status-<?php echo $order['status']; ?>"><?php echo t('orders.' . $order['status']); ?></span></td>
                        <td class="p-2">
                            <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn btn-outline btn-sm"><?php echo t('orders.viewDetails'); ?></a>
                            <a href="messages.php?orderId=<?php echo $order['id']; ?>" class="btn btn-info btn-sm"><?php echo t('nav.messages'); ?></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<!-- Pending Orders Section -->
<div class="dashboard-card">
    <h3><?php echo t('nav.pendingOrders'); ?></h3>
    <?php if (empty($pendingOrders)): ?>
        <div class="alert alert-info"><?php echo t('dashboard.designer.noPendingOrders'); ?></div>
    <?php else: ?>
        <table class="table-auto w-full mt-4">
            <thead>
                <tr class="text-<?php echo $dir === 'rtl' ? 'right' : 'left'; ?>">
                    <th class="p-2"><?php echo t('orders.id'); ?></th>
                    <th class="p-2"><?php echo t('services.title'); ?></th>
                    <th class="p-2"><?php echo t('orders.description'); ?></th>
                    <th class="p-2"><?php echo t('services.price'); ?></th>
                    <th class="p-2"><?php echo t('common.actions'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pendingOrders as $order): ?>
                    <tr class="border-t border-border">
                        <td class="p-2">#<?php echo $order['id']; ?></td>
                        <td class="p-2"><?php echo $lang === 'ar' ? $order['nameAr'] : $order['name']; ?></td>
                        <td class="p-2"><?php echo substr(htmlspecialchars($order['description']), 0, 50) . '...'; ?></td>
                        <td class="p-2"><?php echo number_format($order['price'] / 100, 0); ?> <?php echo t('services.sar'); ?></td>
                        <td class="p-2">
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="orderId" value="<?php echo $order['id']; ?>">
                                <button type="submit" name="action" value="accept" class="btn btn-success btn-sm"><?php echo t('orders.accept'); ?></button>
                                <button type="submit" name="action" value="reject" class="btn btn-error btn-sm"><?php echo t('orders.reject'); ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
