<?php
require_once 'config.php';
require_once 'translations.php';

// Check if user is logged in and is a client
if (!isLoggedIn()) {
    redirect('login.php');
}

$user = getCurrentUser();
if ($user['userType'] !== 'client') {
    redirect('dashboard.php');
}

$lang = getCurrentLanguage();
$dir = $lang === 'ar' ? 'rtl' : 'ltr';
$error = '';
$success = '';

// Get service
$serviceId = isset($_GET['serviceId']) ? (int)$_GET['serviceId'] : 0;
$db = getDB();
$stmt = $db->prepare("SELECT * FROM services WHERE id = ? AND isActive = 1");
$stmt->execute([$serviceId]);
$service = $stmt->fetch();

if (!$service) {
    redirect('dashboard.php');
}

// Handle order creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $description = trim($_POST['description'] ?? '');
    
    if (empty($description)) {
        $error = $lang === 'ar' ? 'الوصف مطلوب' : 'Description is required';
    } elseif (strlen($description) < 10) {
        $error = $lang === 'ar' ? 'الوصف يجب أن يكون 10 أحرف على الأقل' : 'Description must be at least 10 characters';
    } else {
        try {
            $stmt = $db->prepare("
                INSERT INTO orders (clientId, serviceId, price, description, status)
                VALUES (?, ?, ?, ?, 'pending')
            ");
            $stmt->execute([
                $user['id'],
                $service['id'],
                $service['price'],
                $description
            ]);
            
            $orderId = $db->lastInsertId();
            // Redirect to payment page
            header("Location: payment.php?orderId=" . $orderId);
            exit;
        } catch (Exception $e) {
            error_log("Order creation error: " . $e->getMessage());
            $error = $lang === 'ar' ? 'حدث خطأ أثناء إنشاء الطلب' : 'An error occurred while creating the order';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('orders.create'); ?> - <?php echo t('landing.title'); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-content">
                <a href="index.php" class="logo"><?php echo t('landing.title'); ?></a>
                <div class="header-actions">
                    <a href="dashboard.php" class="btn btn-outline"><?php echo t('nav.dashboard'); ?></a>
                    <a href="logout.php" class="btn btn-primary"><?php echo t('nav.logout'); ?></a>
                </div>
            </div>
        </div>
    </header>

    <div class="auth-container">
        <div class="auth-card">
            <h2><?php echo t('orders.create'); ?></h2>
            
            <div class="dashboard-card" style="margin-bottom: 30px;">
                <h3><?php echo $lang === 'ar' ? $service['nameAr'] : $service['name']; ?></h3>
                <p style="color: var(--muted-foreground); margin: 10px 0;">
                    <?php echo $lang === 'ar' ? $service['descriptionAr'] : $service['description']; ?>
                </p>
                <div class="service-price">
                    <?php echo number_format($service['price'] / 100, 0); ?> <?php echo t('services.sar'); ?>
                </div>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label><?php echo t('orders.description'); ?></label>
                    <textarea name="description" class="form-control" rows="6" required style="resize: vertical;"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    <small style="color: var(--muted-foreground); display: block; margin-top: 5px;">
                        <?php echo $lang === 'ar' ? 'اشرح تفاصيل مشروعك ومتطلباتك بوضوح' : 'Explain your project details and requirements clearly'; ?>
                    </small>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;"><?php echo t('orders.submit'); ?></button>
            </form>
            
            <div class="form-text">
                <a href="dashboard.php"><?php echo t('common.back'); ?></a>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; 2024 CreativeSaudi. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
