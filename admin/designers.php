<?php
$page_title = 'إدارة المصممين';
require_once '../config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || getCurrentUser()['role'] !== 'admin') {
    redirect('../login.php');
}

$user = getCurrentUser();
$lang = getCurrentLanguage();
$dir = $lang === 'ar' ? 'rtl' : 'ltr';
$db = getDB();
$success = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $designerId = (int)($_POST['designerId'] ?? 0);
    
    try {
        if ($action === 'approve') {
            $stmt = $db->prepare("UPDATE users SET isApproved = 1 WHERE id = ? AND userType = 'designer'");
            $stmt->execute([$designerId]);
            $success = $lang === 'ar' ? 'تم تفعيل حساب المصمم بنجاح' : 'Designer approved successfully';
        } elseif ($action === 'disapprove') {
            $stmt = $db->prepare("UPDATE users SET isApproved = 0 WHERE id = ? AND userType = 'designer'");
            $stmt->execute([$designerId]);
            $success = $lang === 'ar' ? 'تم تعطيل حساب المصمم بنجاح' : 'Designer disapproved successfully';
        } elseif ($action === 'delete') {
            $stmt = $db->prepare("DELETE FROM users WHERE id = ? AND userType = 'designer'");
            $stmt->execute([$designerId]);
            $success = $lang === 'ar' ? 'تم حذف المصمم بنجاح' : 'Designer deleted successfully';
        }
    } catch (Exception $e) {
        error_log("Admin designer action error: " . $e->getMessage());
        $error = $lang === 'ar' ? 'حدث خطأ أثناء تنفيذ العملية' : 'An error occurred';
    }
}

// Get filter
$filter = $_GET['filter'] ?? 'all';

// Fetch designers
$query = "
    SELECT 
        u.id, u.name, u.email, u.username, u.isApproved, u.createdAt,
        COUNT(DISTINCT o.id) as totalOrders,
        COUNT(DISTINCT ds.softwareId) as softwareCount
    FROM users u
    LEFT JOIN orders o ON u.id = o.designerId
    LEFT JOIN designerSoftware ds ON u.id = ds.designerId
    WHERE u.userType = 'designer'
";

if ($filter === 'pending') {
    $query .= " AND u.isApproved = 0";
} elseif ($filter === 'approved') {
    $query .= " AND u.isApproved = 1";
}

$query .= " GROUP BY u.id ORDER BY u.createdAt DESC";

$stmt = $db->query($query);
$designers = $stmt->fetchAll();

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
        .filter-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
        }
        .filter-tab {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            text-decoration: none;
            color: var(--foreground);
            border: 1px solid var(--border);
            transition: all 0.3s;
        }
        .filter-tab.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        .badge-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }
        .badge-warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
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
                    <li><a href="index.php"><?php echo $lang === 'ar' ? 'لوحة التحكم' : 'Dashboard'; ?></a></li>
                    <li><a href="users.php"><?php echo $lang === 'ar' ? 'المستخدمين' : 'Users'; ?></a></li>
                    <li><a href="designers.php" class="active"><?php echo $lang === 'ar' ? 'المصممين' : 'Designers'; ?></a></li>
                    <li><a href="services.php"><?php echo $lang === 'ar' ? 'الخدمات' : 'Services'; ?></a></li>
                    <li><a href="orders.php"><?php echo $lang === 'ar' ? 'الطلبات' : 'Orders'; ?></a></li>
                    <li><a href="software.php"><?php echo $lang === 'ar' ? 'البرامج' : 'Software'; ?></a></li>
                </ul>
            </nav>

            <!-- Dashboard Header -->
            <div class="dashboard-header">
                <h1><?php echo $lang === 'ar' ? 'إدارة المصممين' : 'Manage Designers'; ?></h1>
                <p><?php echo $lang === 'ar' ? 'تفعيل وتعطيل حسابات المصممين' : 'Approve and manage designer accounts'; ?></p>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Filter Tabs -->
            <div class="filter-tabs">
                <a href="designers.php?filter=all" class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">
                    <?php echo $lang === 'ar' ? 'الكل' : 'All'; ?>
                </a>
                <a href="designers.php?filter=pending" class="filter-tab <?php echo $filter === 'pending' ? 'active' : ''; ?>">
                    <?php echo $lang === 'ar' ? 'قيد الانتظار' : 'Pending'; ?>
                </a>
                <a href="designers.php?filter=approved" class="filter-tab <?php echo $filter === 'approved' ? 'active' : ''; ?>">
                    <?php echo $lang === 'ar' ? 'معتمدين' : 'Approved'; ?>
                </a>
            </div>

            <!-- Designers Table -->
            <div class="dashboard-card">
                <?php if (empty($designers)): ?>
                    <div class="alert alert-info"><?php echo $lang === 'ar' ? 'لا يوجد مصممين' : 'No designers found'; ?></div>
                <?php else: ?>
                    <table class="table-auto w-full">
                        <thead>
                            <tr class="text-<?php echo $dir === 'rtl' ? 'right' : 'left'; ?>">
                                <th class="p-2"><?php echo $lang === 'ar' ? 'المعرف' : 'ID'; ?></th>
                                <th class="p-2"><?php echo $lang === 'ar' ? 'الاسم' : 'Name'; ?></th>
                                <th class="p-2"><?php echo $lang === 'ar' ? 'البريد الإلكتروني' : 'Email'; ?></th>
                                <th class="p-2"><?php echo $lang === 'ar' ? 'اسم المستخدم' : 'Username'; ?></th>
                                <th class="p-2"><?php echo $lang === 'ar' ? 'البرامج' : 'Software'; ?></th>
                                <th class="p-2"><?php echo $lang === 'ar' ? 'الطلبات' : 'Orders'; ?></th>
                                <th class="p-2"><?php echo $lang === 'ar' ? 'الحالة' : 'Status'; ?></th>
                                <th class="p-2"><?php echo $lang === 'ar' ? 'الإجراءات' : 'Actions'; ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($designers as $designer): ?>
                                <tr class="border-t border-border">
                                    <td class="p-2">#<?php echo $designer['id']; ?></td>
                                    <td class="p-2"><?php echo htmlspecialchars($designer['name'] ?? 'N/A'); ?></td>
                                    <td class="p-2"><?php echo htmlspecialchars($designer['email']); ?></td>
                                    <td class="p-2"><?php echo htmlspecialchars($designer['username'] ?? 'N/A'); ?></td>
                                    <td class="p-2"><?php echo $designer['softwareCount']; ?></td>
                                    <td class="p-2"><?php echo $designer['totalOrders']; ?></td>
                                    <td class="p-2">
                                        <?php if ($designer['isApproved']): ?>
                                            <span class="badge badge-success"><?php echo $lang === 'ar' ? 'معتمد' : 'Approved'; ?></span>
                                        <?php else: ?>
                                            <span class="badge badge-warning"><?php echo $lang === 'ar' ? 'قيد الانتظار' : 'Pending'; ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-2">
                                        <form method="POST" style="display: inline-flex; gap: 0.5rem;">
                                            <input type="hidden" name="designerId" value="<?php echo $designer['id']; ?>">
                                            <?php if ($designer['isApproved']): ?>
                                                <button type="submit" name="action" value="disapprove" class="btn btn-warning btn-sm" onclick="return confirm('<?php echo $lang === 'ar' ? 'هل أنت متأكد من تعطيل هذا المصمم؟' : 'Are you sure you want to disapprove this designer?'; ?>')">
                                                    <?php echo $lang === 'ar' ? 'تعطيل' : 'Disapprove'; ?>
                                                </button>
                                            <?php else: ?>
                                                <button type="submit" name="action" value="approve" class="btn btn-success btn-sm">
                                                    <?php echo $lang === 'ar' ? 'تفعيل' : 'Approve'; ?>
                                                </button>
                                            <?php endif; ?>
                                            <button type="submit" name="action" value="delete" class="btn btn-error btn-sm" onclick="return confirm('<?php echo $lang === 'ar' ? 'هل أنت متأكد من حذف هذا المصمم؟ هذا الإجراء لا يمكن التراجع عنه.' : 'Are you sure you want to delete this designer? This action cannot be undone.'; ?>')">
                                                <?php echo $lang === 'ar' ? 'حذف' : 'Delete'; ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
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
