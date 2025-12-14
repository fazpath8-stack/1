<?php
$page_title = 'إدارة المستخدمين';
require_once '../config.php';
if (!isLoggedIn() || getCurrentUser()['role'] !== 'admin') redirect('../login.php');
$lang = getCurrentLanguage();
$dir = $lang === 'ar' ? 'rtl' : 'ltr';
$db = getDB();
$stmt = $db->query("SELECT * FROM users ORDER BY createdAt DESC");
$users = $stmt->fetchAll();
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
                    <li><a href="users.php" style="padding: 0.5rem 1rem; border-radius: 8px; text-decoration: none; background: var(--primary); color: white;"><?php echo $lang === 'ar' ? 'المستخدمين' : 'Users'; ?></a></li>
                    <li><a href="designers.php" style="padding: 0.5rem 1rem; border-radius: 8px; text-decoration: none; color: var(--foreground);"><?php echo $lang === 'ar' ? 'المصممين' : 'Designers'; ?></a></li>
                    <li><a href="services.php" style="padding: 0.5rem 1rem; border-radius: 8px; text-decoration: none; color: var(--foreground);"><?php echo $lang === 'ar' ? 'الخدمات' : 'Services'; ?></a></li>
                    <li><a href="orders.php" style="padding: 0.5rem 1rem; border-radius: 8px; text-decoration: none; color: var(--foreground);"><?php echo $lang === 'ar' ? 'الطلبات' : 'Orders'; ?></a></li>
                    <li><a href="software.php" style="padding: 0.5rem 1rem; border-radius: 8px; text-decoration: none; color: var(--foreground);"><?php echo $lang === 'ar' ? 'البرامج' : 'Software'; ?></a></li>
                </ul>
            </nav>
            <div class="dashboard-header">
                <h1><?php echo $lang === 'ar' ? 'إدارة المستخدمين' : 'Manage Users'; ?></h1>
            </div>
            <div class="dashboard-card">
                <table class="table-auto w-full">
                    <thead>
                        <tr class="text-<?php echo $dir === 'rtl' ? 'right' : 'left'; ?>">
                            <th class="p-2"><?php echo $lang === 'ar' ? 'المعرف' : 'ID'; ?></th>
                            <th class="p-2"><?php echo $lang === 'ar' ? 'الاسم' : 'Name'; ?></th>
                            <th class="p-2"><?php echo $lang === 'ar' ? 'البريد' : 'Email'; ?></th>
                            <th class="p-2"><?php echo $lang === 'ar' ? 'النوع' : 'Type'; ?></th>
                            <th class="p-2"><?php echo $lang === 'ar' ? 'الدور' : 'Role'; ?></th>
                            <th class="p-2"><?php echo $lang === 'ar' ? 'تاريخ التسجيل' : 'Registered'; ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr class="border-t border-border">
                                <td class="p-2">#<?php echo $u['id']; ?></td>
                                <td class="p-2"><?php echo htmlspecialchars($u['name'] ?? 'N/A'); ?></td>
                                <td class="p-2"><?php echo htmlspecialchars($u['email']); ?></td>
                                <td class="p-2"><?php echo ucfirst($u['userType']); ?></td>
                                <td class="p-2"><?php echo ucfirst($u['role']); ?></td>
                                <td class="p-2"><?php echo date('Y-m-d', strtotime($u['createdAt'])); ?></td>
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
