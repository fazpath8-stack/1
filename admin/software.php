<?php
$page_title = 'إدارة البرامج';
require_once '../config.php';
if (!isLoggedIn() || getCurrentUser()['role'] !== 'admin') redirect('../login.php');
$lang = getCurrentLanguage();
$dir = $lang === 'ar' ? 'rtl' : 'ltr';
$db = getDB();

// Handle add software
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name = trim($_POST['name'] ?? '');
    $nameAr = trim($_POST['nameAr'] ?? '');
    $category = $_POST['category'] ?? '';
    if ($name && $nameAr && $category) {
        $stmt = $db->prepare("INSERT INTO designSoftware (name, nameAr, category) VALUES (?, ?, ?)");
        $stmt->execute([$name, $nameAr, $category]);
        $success = $lang === 'ar' ? 'تم إضافة البرنامج بنجاح' : 'Software added successfully';
    }
}

$stmt = $db->query("SELECT * FROM designSoftware ORDER BY category, name");
$software = $stmt->fetchAll();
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
                    <li><a href="orders.php" style="padding: 0.5rem 1rem; border-radius: 8px; text-decoration: none; color: var(--foreground);"><?php echo $lang === 'ar' ? 'الطلبات' : 'Orders'; ?></a></li>
                    <li><a href="software.php" style="padding: 0.5rem 1rem; border-radius: 8px; text-decoration: none; background: var(--primary); color: white;"><?php echo $lang === 'ar' ? 'البرامج' : 'Software'; ?></a></li>
                </ul>
            </nav>
            <div class="dashboard-header">
                <h1><?php echo $lang === 'ar' ? 'إدارة البرامج' : 'Manage Software'; ?></h1>
            </div>
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($_GET['action']) && $_GET['action'] === 'add'): ?>
                <div class="dashboard-card mb-4">
                    <h3><?php echo $lang === 'ar' ? 'إضافة برنامج جديد' : 'Add New Software'; ?></h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="add">
                        <div class="form-group">
                            <label><?php echo $lang === 'ar' ? 'الاسم (English)' : 'Name (English)'; ?></label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label><?php echo $lang === 'ar' ? 'الاسم (عربي)' : 'Name (Arabic)'; ?></label>
                            <input type="text" name="nameAr" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label><?php echo $lang === 'ar' ? 'الفئة' : 'Category'; ?></label>
                            <select name="category" class="form-control" required>
                                <option value="photo">Photo/Graphics</option>
                                <option value="video">Video</option>
                                <option value="ui">UI/UX</option>
                                <option value="3d">3D</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary"><?php echo $lang === 'ar' ? 'إضافة' : 'Add'; ?></button>
                        <a href="software.php" class="btn btn-outline"><?php echo $lang === 'ar' ? 'إلغاء' : 'Cancel'; ?></a>
                    </form>
                </div>
            <?php else: ?>
                <div class="mb-4">
                    <a href="software.php?action=add" class="btn btn-primary"><?php echo $lang === 'ar' ? 'إضافة برنامج جديد' : 'Add New Software'; ?></a>
                </div>
            <?php endif; ?>
            <div class="dashboard-card">
                <table class="table-auto w-full">
                    <thead>
                        <tr class="text-<?php echo $dir === 'rtl' ? 'right' : 'left'; ?>">
                            <th class="p-2"><?php echo $lang === 'ar' ? 'المعرف' : 'ID'; ?></th>
                            <th class="p-2"><?php echo $lang === 'ar' ? 'الاسم' : 'Name'; ?></th>
                            <th class="p-2"><?php echo $lang === 'ar' ? 'الاسم بالعربي' : 'Arabic Name'; ?></th>
                            <th class="p-2"><?php echo $lang === 'ar' ? 'الفئة' : 'Category'; ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($software as $sw): ?>
                            <tr class="border-t border-border">
                                <td class="p-2">#<?php echo $sw['id']; ?></td>
                                <td class="p-2"><?php echo htmlspecialchars($sw['name']); ?></td>
                                <td class="p-2"><?php echo htmlspecialchars($sw['nameAr']); ?></td>
                                <td class="p-2"><?php echo ucfirst($sw['category']); ?></td>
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
