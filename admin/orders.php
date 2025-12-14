<?php
$page_title = 'إدارة الطلبات';
require_once '../config.php';
if (!isLoggedIn() || getCurrentUser()['role'] !== 'admin') redirect('../login.php');
$lang = getCurrentLanguage();
$dir = $lang === 'ar' ? 'rtl' : 'ltr';
$db = getDB();
$stmt = $db->query("
    SELECT o.*, s.name, s.nameAr, c.email as clientEmail, d.email as designerEmail
    FROM orders o
    JOIN services s ON o.serviceId = s.id
    JOIN users c ON o.clientId = c.id
    LEFT JOIN users d ON o.designerId = d.id
    ORDER BY o.createdAt DESC
");
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo $page_title; ?> - CreativeSaudi</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <a href="../index.php" class="logo">CreativeSaudi Admin</a>
                <div class="header-actions">
                    <a href="../logout.php" class="btn btn-primary"><?php echo $lang === 'ar' ? 'تسجيل الخروج' : 'Logout'; ?></a>
                </div>
            </div>
        </div>
    </header>
    <main>
        <div class="container">
            <nav style="background: var(--card); border-bottom: 1px solid var(--border); padding: 1rem 0; margin-bottom: 2rem;">
                <ul style="list-style: none; display: flex; gap: 1rem; flex-wrap: wrap;">
                    <li><a href="index.php" style="padding: 0.5rem 1rem; border-radius: 8px; text-decoration: none; color: var(--foreground);"><?php echo $lang === 'ar' ? 'لوحة التحكم' : 'Dashboard'; ?></a></li>
                    <li><a href="users.php" style="padding: 0.5rem 1rem; border-radius: 8px; text-decoration: none; color: var(--foreground);"><?php echo $lang === 'ar' ? 'المستخدمين' : 'Users'; ?></a></li>
                    <li><a href="designers.php" style="padding: 0.5rem 1rem; border-radius: 8px; text-decoration: none; color: var(--foreground);"><?php echo $lang === 'ar' ? 'المصممين' : 'Designers'; ?></a></li>
                    <li><a href="services.php" style="padding: 0.5rem 1rem; border-radius: 8px; text-decoration: none; color: var(--foreground);"><?php echo $lang === 'ar' ? 'الخدمات' : 'Services'; ?></a></li>
                    <li><a href="orders.php" style="padding: 0.5rem 1rem; border-radius: 8px; text-decoration: none; background: var(--primary); color: white;"><?php echo $lang === 'ar' ? 'الطلبات' : 'Orders'; ?></a></li>
                    <li><a href="software.php" style="padding: 0.5rem 1rem; border-radius: 8px; text-decoration: none; color: var(--foreground);"><?php echo $lang === 'ar' ? 'البرامج' : 'Software'; ?></a></li>
                </ul>
            </nav>
            <div class="dashboard-header">
                <h1><?php echo $lang === 'ar' ? 'إدارة الطلبات' : 'Manage Orders'; ?></h1>
            </div>
            <div class="dashboard-card">
                <table class="table-auto w-full">
                    <thead>
                        <tr class="text-<?php echo $dir === 'rtl' ? 'right' : 'left'; ?>">
                            <th class="p-2"><?php echo $lang === 'ar' ? 'المعرف' : 'ID'; ?></th>
                            <th class="p-2"><?php echo $lang === 'ar' ? 'الخدمة' : 'Service'; ?></th>
                            <th class="p-2"><?php echo $lang === 'ar' ? 'العميل' : 'Client'; ?></th>
                            <th class="p-2"><?php echo $lang === 'ar' ? 'المصمم' : 'Designer'; ?></th>
                            <th class="p-2"><?php echo $lang === 'ar' ? 'الحالة' : 'Status'; ?></th>
                            <th class="p-2"><?php echo $lang === 'ar' ? 'السعر' : 'Price'; ?></th>
                            <th class="p-2"><?php echo $lang === 'ar' ? 'التاريخ' : 'Date'; ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr class="border-t border-border">
                                <td class="p-2">#<?php echo $order['id']; ?></td>
                                <td class="p-2"><?php echo $lang === 'ar' ? htmlspecialchars($order['nameAr']) : htmlspecialchars($order['name']); ?></td>
                                <td class="p-2"><?php echo htmlspecialchars($order['clientEmail']); ?></td>
                                <td class="p-2"><?php echo $order['designerEmail'] ? htmlspecialchars($order['designerEmail']) : 'N/A'; ?></td>
                                <td class="p-2"><span class="order-status status-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span></td>
                                <td class="p-2"><?php echo number_format($order['price'] / 100, 0); ?> SAR</td>
                                <td class="p-2"><?php echo date('Y-m-d', strtotime($order['createdAt'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <footer>
        <div class="container">
            <p>&copy; 2024 CreativeSaudi. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
