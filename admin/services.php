<?php
$page_title = 'إدارة الخدمات';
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
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'add') {
            $name = trim($_POST['name'] ?? '');
            $nameAr = trim($_POST['nameAr'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $descriptionAr = trim($_POST['descriptionAr'] ?? '');
            $price = (int)($_POST['price'] ?? 0) * 100; // Convert to cents
            $category = $_POST['category'] ?? '';
            $requiredSoftwareIds = implode(',', $_POST['requiredSoftwareIds'] ?? []);
            
            $stmt = $db->prepare("
                INSERT INTO services (name, nameAr, description, descriptionAr, price, category, requiredSoftwareIds, isActive)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1)
            ");
            $stmt->execute([$name, $nameAr, $description, $descriptionAr, $price, $category, $requiredSoftwareIds]);
            $success = $lang === 'ar' ? 'تم إضافة الخدمة بنجاح' : 'Service added successfully';
            
        } elseif ($action === 'edit') {
            $serviceId = (int)($_POST['serviceId'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $nameAr = trim($_POST['nameAr'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $descriptionAr = trim($_POST['descriptionAr'] ?? '');
            $price = (int)($_POST['price'] ?? 0) * 100;
            $category = $_POST['category'] ?? '';
            $requiredSoftwareIds = implode(',', $_POST['requiredSoftwareIds'] ?? []);
            
            $stmt = $db->prepare("
                UPDATE services 
                SET name = ?, nameAr = ?, description = ?, descriptionAr = ?, price = ?, category = ?, requiredSoftwareIds = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $nameAr, $description, $descriptionAr, $price, $category, $requiredSoftwareIds, $serviceId]);
            $success = $lang === 'ar' ? 'تم تحديث الخدمة بنجاح' : 'Service updated successfully';
            
        } elseif ($action === 'toggle') {
            $serviceId = (int)($_POST['serviceId'] ?? 0);
            $stmt = $db->prepare("UPDATE services SET isActive = NOT isActive WHERE id = ?");
            $stmt->execute([$serviceId]);
            $success = $lang === 'ar' ? 'تم تحديث حالة الخدمة' : 'Service status updated';
            
        } elseif ($action === 'delete') {
            $serviceId = (int)($_POST['serviceId'] ?? 0);
            $stmt = $db->prepare("DELETE FROM services WHERE id = ?");
            $stmt->execute([$serviceId]);
            $success = $lang === 'ar' ? 'تم حذف الخدمة بنجاح' : 'Service deleted successfully';
        }
    } catch (Exception $e) {
        error_log("Admin service action error: " . $e->getMessage());
        $error = $lang === 'ar' ? 'حدث خطأ أثناء تنفيذ العملية' : 'An error occurred';
    }
}

// Fetch services
$stmt = $db->query("SELECT * FROM services ORDER BY id DESC");
$services = $stmt->fetchAll();

// Fetch software for dropdown
$stmt = $db->query("SELECT * FROM designSoftware ORDER BY category, name");
$allSoftware = $stmt->fetchAll();

// Get action for form
$formAction = $_GET['action'] ?? '';
$editService = null;
if ($formAction === 'edit' && isset($_GET['id'])) {
    $stmt = $db->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $editService = $stmt->fetch();
}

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
        .badge-error {
            background: rgba(239, 68, 68, 0.1);
            color: var(--error);
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1rem;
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
                    <li><a href="designers.php"><?php echo $lang === 'ar' ? 'المصممين' : 'Designers'; ?></a></li>
                    <li><a href="services.php" class="active"><?php echo $lang === 'ar' ? 'الخدمات' : 'Services'; ?></a></li>
                    <li><a href="orders.php"><?php echo $lang === 'ar' ? 'الطلبات' : 'Orders'; ?></a></li>
                    <li><a href="software.php"><?php echo $lang === 'ar' ? 'البرامج' : 'Software'; ?></a></li>
                </ul>
            </nav>

            <!-- Dashboard Header -->
            <div class="dashboard-header">
                <h1><?php echo $lang === 'ar' ? 'إدارة الخدمات' : 'Manage Services'; ?></h1>
                <p><?php echo $lang === 'ar' ? 'إضافة وتعديل وحذف الخدمات' : 'Add, edit and delete services'; ?></p>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Add/Edit Service Form -->
            <?php if ($formAction === 'add' || $formAction === 'edit'): ?>
                <div class="dashboard-card mb-4">
                    <h3><?php echo $formAction === 'add' ? ($lang === 'ar' ? 'إضافة خدمة جديدة' : 'Add New Service') : ($lang === 'ar' ? 'تعديل الخدمة' : 'Edit Service'); ?></h3>
                    <form method="POST" action="services.php">
                        <input type="hidden" name="action" value="<?php echo $formAction; ?>">
                        <?php if ($editService): ?>
                            <input type="hidden" name="serviceId" value="<?php echo $editService['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label><?php echo $lang === 'ar' ? 'الاسم (English)' : 'Name (English)'; ?></label>
                                <input type="text" name="name" class="form-control" required value="<?php echo htmlspecialchars($editService['name'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label><?php echo $lang === 'ar' ? 'الاسم (عربي)' : 'Name (Arabic)'; ?></label>
                                <input type="text" name="nameAr" class="form-control" required value="<?php echo htmlspecialchars($editService['nameAr'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label><?php echo $lang === 'ar' ? 'الوصف (English)' : 'Description (English)'; ?></label>
                            <textarea name="description" class="form-control" rows="3" required><?php echo htmlspecialchars($editService['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label><?php echo $lang === 'ar' ? 'الوصف (عربي)' : 'Description (Arabic)'; ?></label>
                            <textarea name="descriptionAr" class="form-control" rows="3" required><?php echo htmlspecialchars($editService['descriptionAr'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label><?php echo $lang === 'ar' ? 'السعر (ريال)' : 'Price (SAR)'; ?></label>
                                <input type="number" name="price" class="form-control" required min="1" value="<?php echo $editService ? ($editService['price'] / 100) : ''; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label><?php echo $lang === 'ar' ? 'الفئة' : 'Category'; ?></label>
                                <select name="category" class="form-control" required>
                                    <option value="photo" <?php echo ($editService['category'] ?? '') === 'photo' ? 'selected' : ''; ?>>Photo/Graphics</option>
                                    <option value="video" <?php echo ($editService['category'] ?? '') === 'video' ? 'selected' : ''; ?>>Video</option>
                                    <option value="ui" <?php echo ($editService['category'] ?? '') === 'ui' ? 'selected' : ''; ?>>UI/UX</option>
                                    <option value="3d" <?php echo ($editService['category'] ?? '') === '3d' ? 'selected' : ''; ?>>3D</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label><?php echo $lang === 'ar' ? 'البرامج المطلوبة' : 'Required Software'; ?></label>
                            <select name="requiredSoftwareIds[]" class="form-control" multiple size="8">
                                <?php 
                                $selectedSoftware = $editService ? explode(',', $editService['requiredSoftwareIds']) : [];
                                $currentCategory = '';
                                foreach ($allSoftware as $software): 
                                    if ($currentCategory !== $software['category']):
                                        if ($currentCategory !== '') echo '</optgroup>';
                                        $currentCategory = $software['category'];
                                        echo '<optgroup label="' . ucfirst($currentCategory) . '">';
                                    endif;
                                ?>
                                    <option value="<?php echo $software['id']; ?>" <?php echo in_array($software['id'], $selectedSoftware) ? 'selected' : ''; ?>>
                                        <?php echo $lang === 'ar' ? $software['nameAr'] : $software['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                                <?php if ($currentCategory !== '') echo '</optgroup>'; ?>
                            </select>
                            <small style="color: var(--muted-foreground); display: block; margin-top: 5px;">
                                <?php echo $lang === 'ar' ? 'اضغط Ctrl/Cmd لاختيار أكثر من برنامج' : 'Hold Ctrl/Cmd to select multiple'; ?>
                            </small>
                        </div>
                        
                        <div style="display: flex; gap: 1rem;">
                            <button type="submit" class="btn btn-primary"><?php echo $formAction === 'add' ? ($lang === 'ar' ? 'إضافة' : 'Add') : ($lang === 'ar' ? 'تحديث' : 'Update'); ?></button>
                            <a href="services.php" class="btn btn-outline"><?php echo $lang === 'ar' ? 'إلغاء' : 'Cancel'; ?></a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="mb-4">
                    <a href="services.php?action=add" class="btn btn-primary"><?php echo $lang === 'ar' ? 'إضافة خدمة جديدة' : 'Add New Service'; ?></a>
                </div>
            <?php endif; ?>

            <!-- Services Table -->
            <div class="dashboard-card">
                <h3><?php echo $lang === 'ar' ? 'جميع الخدمات' : 'All Services'; ?></h3>
                <?php if (empty($services)): ?>
                    <div class="alert alert-info"><?php echo $lang === 'ar' ? 'لا توجد خدمات' : 'No services found'; ?></div>
                <?php else: ?>
                    <table class="table-auto w-full mt-4">
                        <thead>
                            <tr class="text-<?php echo $dir === 'rtl' ? 'right' : 'left'; ?>">
                                <th class="p-2"><?php echo $lang === 'ar' ? 'المعرف' : 'ID'; ?></th>
                                <th class="p-2"><?php echo $lang === 'ar' ? 'الاسم' : 'Name'; ?></th>
                                <th class="p-2"><?php echo $lang === 'ar' ? 'السعر' : 'Price'; ?></th>
                                <th class="p-2"><?php echo $lang === 'ar' ? 'الفئة' : 'Category'; ?></th>
                                <th class="p-2"><?php echo $lang === 'ar' ? 'الحالة' : 'Status'; ?></th>
                                <th class="p-2"><?php echo $lang === 'ar' ? 'الإجراءات' : 'Actions'; ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($services as $service): ?>
                                <tr class="border-t border-border">
                                    <td class="p-2">#<?php echo $service['id']; ?></td>
                                    <td class="p-2"><?php echo $lang === 'ar' ? htmlspecialchars($service['nameAr']) : htmlspecialchars($service['name']); ?></td>
                                    <td class="p-2"><?php echo number_format($service['price'] / 100, 0); ?> <?php echo $lang === 'ar' ? 'ريال' : 'SAR'; ?></td>
                                    <td class="p-2"><?php echo ucfirst($service['category']); ?></td>
                                    <td class="p-2">
                                        <?php if ($service['isActive']): ?>
                                            <span class="badge badge-success"><?php echo $lang === 'ar' ? 'نشط' : 'Active'; ?></span>
                                        <?php else: ?>
                                            <span class="badge badge-error"><?php echo $lang === 'ar' ? 'غير نشط' : 'Inactive'; ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-2">
                                        <form method="POST" style="display: inline-flex; gap: 0.5rem;">
                                            <input type="hidden" name="serviceId" value="<?php echo $service['id']; ?>">
                                            <a href="services.php?action=edit&id=<?php echo $service['id']; ?>" class="btn btn-info btn-sm"><?php echo $lang === 'ar' ? 'تعديل' : 'Edit'; ?></a>
                                            <button type="submit" name="action" value="toggle" class="btn btn-warning btn-sm">
                                                <?php echo $service['isActive'] ? ($lang === 'ar' ? 'تعطيل' : 'Deactivate') : ($lang === 'ar' ? 'تفعيل' : 'Activate'); ?>
                                            </button>
                                            <button type="submit" name="action" value="delete" class="btn btn-error btn-sm" onclick="return confirm('<?php echo $lang === 'ar' ? 'هل أنت متأكد من حذف هذه الخدمة؟' : 'Are you sure you want to delete this service?'; ?>')">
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
