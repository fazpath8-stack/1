<?php
$page_title = 'لوحة تحكم الأدمن';
require_once '../config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || getCurrentUser()['role'] !== 'admin') {
    redirect('../login.php');
}

$user = getCurrentUser();
$lang = getCurrentLanguage();
$dir = $lang === 'ar' ? 'rtl' : 'ltr';
$db = getDB();

// Get statistics
$stats = [];

// Total users
$stmt = $db->query("SELECT COUNT(*) FROM users");
$stats['totalUsers'] = $stmt->fetchColumn();

// Total clients
$stmt = $db->query("SELECT COUNT(*) FROM users WHERE userType = 'client'");
$stats['totalClients'] = $stmt->fetchColumn();

// Total designers
$stmt = $db->query("SELECT COUNT(*) FROM users WHERE userType = 'designer'");
$stats['totalDesigners'] = $stmt->fetchColumn();

// Approved designers
$stmt = $db->query("SELECT COUNT(*) FROM users WHERE userType = 'designer' AND isApproved = 1");
$stats['approvedDesigners'] = $stmt->fetchColumn();

// Pending designers
$stats['pendingDesigners'] = $stats['totalDesigners'] - $stats['approvedDesigners'];

// Total orders
$stmt = $db->query("SELECT COUNT(*) FROM orders");
$stats['totalOrders'] = $stmt->fetchColumn();

// Pending orders
$stmt = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'");
$stats['pendingOrders'] = $stmt->fetchColumn();

// Completed orders
$stmt = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'completed'");
$stats['completedOrders'] = $stmt->fetchColumn();

// Total services
$stmt = $db->query("SELECT COUNT(*) FROM services");
$stats['totalServices'] = $stmt->fetchColumn();

// Active services
$stmt = $db->query("SELECT COUNT(*) FROM services WHERE isActive = 1");
$stats['activeServices'] = $stmt->fetchColumn();

// Total revenue (in SAR)
$stmt = $db->query("SELECT SUM(price) FROM orders WHERE status = 'completed'");
$stats['totalRevenue'] = $stmt->fetchColumn() / 100; // Convert from cents to SAR

?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - CreativeSaudi</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .admin-nav {
            background: var(--card);
            border-bottom: 1px solid var(--border);
            padding: 1rem 0;
            margin-bottom: 2rem;
        }
        .admin-nav ul {
            list-style: none;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .admin-nav a {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            text-decoration: none;
            color: var(--foreground);
            transition: all 0.3s;
        }
        .admin-nav a:hover, .admin-nav a.active {
            background: var(--primary);
            color: white;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
        }
        .stat-value {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary);
            margin: 0.5rem 0;
        }
        .stat-label {
            color: var(--muted-foreground);
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-content">
                <a href="../index.php" class="logo">CreativeSaudi Admin</a>
                <div class="header-actions">
                    <a href="../dashboard.php" class="btn btn-outline"><?php echo $lang === 'ar' ? 'الموقع الرئيسي' : 'Main Site'; ?></a>
                    <a href="../logout.php" class="btn btn-primary"><?php echo $lang === 'ar' ? 'تسجيل الخروج' : 'Logout'; ?></a>
                </div>
            </div>
        </div>
    </header>

    <main>
        <div class="container">
            <!-- Admin Navigation -->
            <nav class="admin-nav">
                <ul>
                    <li><a href="index.php" class="active"><?php echo $lang === 'ar' ? 'لوحة التحكم' : 'Dashboard'; ?></a></li>
                    <li><a href="users.php"><?php echo $lang === 'ar' ? 'المستخدمين' : 'Users'; ?></a></li>
                    <li><a href="designers.php"><?php echo $lang === 'ar' ? 'المصممين' : 'Designers'; ?></a></li>
                    <li><a href="services.php"><?php echo $lang === 'ar' ? 'الخدمات' : 'Services'; ?></a></li>
                    <li><a href="orders.php"><?php echo $lang === 'ar' ? 'الطلبات' : 'Orders'; ?></a></li>
                    <li><a href="software.php"><?php echo $lang === 'ar' ? 'البرامج' : 'Software'; ?></a></li>
                </ul>
            </nav>

            <!-- Dashboard Header -->
            <div class="dashboard-header">
                <h1><?php echo $lang === 'ar' ? 'مرحباً، ' . htmlspecialchars($user['name']) : 'Welcome, ' . htmlspecialchars($user['name']); ?></h1>
                <p><?php echo $lang === 'ar' ? 'إحصائيات المنصة' : 'Platform Statistics'; ?></p>
            </div>

            <!-- Statistics Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label"><?php echo $lang === 'ar' ? 'إجمالي المستخدمين' : 'Total Users'; ?></div>
                    <div class="stat-value"><?php echo number_format($stats['totalUsers']); ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-label"><?php echo $lang === 'ar' ? 'العملاء' : 'Clients'; ?></div>
                    <div class="stat-value"><?php echo number_format($stats['totalClients']); ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-label"><?php echo $lang === 'ar' ? 'المصممين' : 'Designers'; ?></div>
                    <div class="stat-value"><?php echo number_format($stats['totalDesigners']); ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-label"><?php echo $lang === 'ar' ? 'مصممين معتمدين' : 'Approved Designers'; ?></div>
                    <div class="stat-value" style="color: var(--success);"><?php echo number_format($stats['approvedDesigners']); ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-label"><?php echo $lang === 'ar' ? 'مصممين قيد الانتظار' : 'Pending Designers'; ?></div>
                    <div class="stat-value" style="color: var(--warning);"><?php echo number_format($stats['pendingDesigners']); ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-label"><?php echo $lang === 'ar' ? 'إجمالي الطلبات' : 'Total Orders'; ?></div>
                    <div class="stat-value"><?php echo number_format($stats['totalOrders']); ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-label"><?php echo $lang === 'ar' ? 'طلبات معلقة' : 'Pending Orders'; ?></div>
                    <div class="stat-value" style="color: var(--warning);"><?php echo number_format($stats['pendingOrders']); ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-label"><?php echo $lang === 'ar' ? 'طلبات مكتملة' : 'Completed Orders'; ?></div>
                    <div class="stat-value" style="color: var(--success);"><?php echo number_format($stats['completedOrders']); ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-label"><?php echo $lang === 'ar' ? 'الخدمات النشطة' : 'Active Services'; ?></div>
                    <div class="stat-value"><?php echo number_format($stats['activeServices']); ?> / <?php echo number_format($stats['totalServices']); ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-label"><?php echo $lang === 'ar' ? 'إجمالي الإيرادات' : 'Total Revenue'; ?></div>
                    <div class="stat-value" style="color: var(--success);"><?php echo number_format($stats['totalRevenue']); ?> <?php echo $lang === 'ar' ? 'ريال' : 'SAR'; ?></div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="dashboard-card">
                <h3><?php echo $lang === 'ar' ? 'إجراءات سريعة' : 'Quick Actions'; ?></h3>
                <div style="display: flex; gap: 1rem; flex-wrap: wrap; margin-top: 1rem;">
                    <a href="designers.php?filter=pending" class="btn btn-warning">
                        <?php echo $lang === 'ar' ? 'مراجعة المصممين المعلقين' : 'Review Pending Designers'; ?>
                        <?php if ($stats['pendingDesigners'] > 0): ?>
                            <span style="background: white; color: var(--warning); padding: 0.2rem 0.5rem; border-radius: 50%; margin-inline-start: 0.5rem; font-size: 0.8rem;">
                                <?php echo $stats['pendingDesigners']; ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    <a href="services.php?action=add" class="btn btn-primary"><?php echo $lang === 'ar' ? 'إضافة خدمة جديدة' : 'Add New Service'; ?></a>
                    <a href="software.php?action=add" class="btn btn-info"><?php echo $lang === 'ar' ? 'إضافة برنامج جديد' : 'Add New Software'; ?></a>
                    <a href="orders.php" class="btn btn-outline"><?php echo $lang === 'ar' ? 'عرض جميع الطلبات' : 'View All Orders'; ?></a>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; 2024 CreativeSaudi. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
