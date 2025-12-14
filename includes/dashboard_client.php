<?php
// Client Dashboard Content
if (!defined('DASHBOARD_ACCESS')) {
    die('Access Denied');
}

$db = getDB();
$user = getCurrentUser();
$lang = getCurrentLanguage();

// Fetch client's orders
$stmt = $db->prepare("
    SELECT 
        o.id, o.status, o.price, o.createdAt,
        s.name, s.nameAr,
        d.name AS designerName
    FROM orders o
    JOIN services s ON o.serviceId = s.id
    LEFT JOIN users d ON o.designerId = d.id
    WHERE o.clientId = ?
    ORDER BY o.createdAt DESC
");
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll();

// Fetch available services for ordering
$stmt = $db->query("SELECT * FROM services WHERE isActive = 1 ORDER BY id LIMIT 8");
$services = $stmt->fetchAll();
?>

<div class="dashboard-header">
    <h1><?php echo t('common.welcome'); ?>, <?php echo htmlspecialchars($user['firstName']); ?>!</h1>
    <p><?php echo t('dashboard.client.subtitle'); ?></p>
</div>

<!-- Client Orders Section -->
<div class="dashboard-card mb-4">
    <h3><?php echo t('orders.myOrders'); ?></h3>
    <?php if (empty($orders)): ?>
        <div class="alert alert-info"><?php echo t('orders.noOrders'); ?></div>
    <?php else: ?>
        <table class="table-auto w-full mt-4">
            <thead>
                <tr class="text-<?php echo $dir === 'rtl' ? 'right' : 'left'; ?>">
                    <th class="p-2"><?php echo t('orders.id'); ?></th>
                    <th class="p-2"><?php echo t('services.title'); ?></th>
                    <th class="p-2"><?php echo t('orders.designer'); ?></th>
                    <th class="p-2"><?php echo t('orders.status'); ?></th>
                    <th class="p-2"><?php echo t('services.price'); ?></th>
                    <th class="p-2"><?php echo t('common.actions'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr class="border-t border-border">
                        <td class="p-2">#<?php echo $order['id']; ?></td>
                        <td class="p-2"><?php echo $lang === 'ar' ? $order['nameAr'] : $order['name']; ?></td>
                        <td class="p-2"><?php echo $order['designerName'] ? htmlspecialchars($order['designerName']) : t('common.notAssigned'); ?></td>
                        <td class="p-2"><span class="order-status status-<?php echo $order['status']; ?>"><?php echo t('orders.' . $order['status']); ?></span></td>
                        <td class="p-2"><?php echo number_format($order['price'] / 100, 0); ?> <?php echo t('services.sar'); ?></td>
                        <td class="p-2">
                            <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn btn-outline btn-sm"><?php echo t('orders.viewDetails'); ?></a>
                            <?php if ($order['status'] === 'completed'): ?>
                                <a href="rate_designer.php?orderId=<?php echo $order['id']; ?>" class="btn btn-primary btn-sm"><?php echo t('common.rate'); ?></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<!-- Services Section for Ordering -->
<div class="dashboard-card">
    <h3><?php echo t('services.title'); ?></h3>
    <div class="services-grid mt-4">
        <?php foreach ($services as $service): ?>
            <div class="service-card">
                <h4><?php echo $lang === 'ar' ? $service['nameAr'] : $service['name']; ?></h4>
                <p><?php echo $lang === 'ar' ? $service['descriptionAr'] : $service['description']; ?></p>
                <div class="service-price mb-4">
                    <?php echo number_format($service['price'] / 100, 0); ?> <?php echo t('services.sar'); ?>
                </div>
                <a href="order.php?serviceId=<?php echo $service['id']; ?>" class="btn btn-primary w-full"><?php echo t('services.orderNow'); ?></a>
            </div>
        <?php endforeach; ?>
    </div>
</div>
