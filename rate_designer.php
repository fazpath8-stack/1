<?php
$page_title = 'تقييم المصمم';
require_once 'includes/header.php';

// Check if user is logged in and is a client
if (!isLoggedIn() || getCurrentUser()['userType'] !== 'client') {
    redirect('login.php');
}

$user = getCurrentUser();
$orderId = (int)($_GET['orderId'] ?? 0);

if ($orderId === 0) {
    redirect('dashboard.php');
}

$db = getDB();
$error = '';
$success = '';

// Fetch order details
$stmt = $db->prepare("
    SELECT 
        o.id, o.status, o.clientId, o.designerId, o.isRated,
        s.name, s.nameAr, 
        d.name AS designerName
    FROM orders o
    JOIN services s ON o.serviceId = s.id
    JOIN users d ON o.designerId = d.id
    WHERE o.id = ? AND o.clientId = ?
");
$stmt->execute([$orderId, $user['id']]);
$order = $stmt->fetch();

if (!$order || $order['status'] !== 'completed' || $order['isRated']) {
    redirect('dashboard.php');
}

// Handle rating submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_rating'])) {
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    
    if ($rating < 1 || $rating > 5) {
        $error = t('rating.error.invalidRating');
    } else {
        try {
            $db->beginTransaction();
            
            // 1. Insert the rating
            $stmt = $db->prepare("
                INSERT INTO ratings (orderId, clientId, designerId, rating, comment)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$orderId, $user['id'], $order['designerId'], $rating, $comment]);
            
            // 2. Mark the order as rated
            $stmt = $db->prepare("UPDATE orders SET isRated = 1 WHERE id = ?");
            $stmt->execute([$orderId]);
            
            // 3. Update designer's average rating (simplified logic for now)
            // This should be done via a trigger or a more complex function in a real app
            
            $db->commit();
            $success = t('rating.success');
            
            // Redirect after success
            redirect('order_details.php?id=' . $orderId . '&success=' . urlencode($success));
            
        } catch (Exception $e) {
            $db->rollBack();
            error_log("Rating submission error: " . $e->getMessage());
            $error = t('common.error');
        }
    }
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
                <h1><?php echo t('rating.title'); ?></h1>
                <p><?php echo t('rating.subtitle', ['designer' => htmlspecialchars($order['designerName'])]); ?></p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <div class="auth-card mx-auto">
                <h2><?php echo t('rating.rateDesigner'); ?></h2>
                <form method="POST" action="rate_designer.php?orderId=<?php echo $orderId; ?>">
                    <input type="hidden" name="submit_rating" value="1">
                    
                    <div class="form-group text-center">
                        <label class="block mb-2"><?php echo t('rating.yourRating'); ?></label>
                        <div class="rating-input">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" required>
                                <label for="star<?php echo $i; ?>" title="<?php echo $i; ?> stars">★</label>
                            <?php endfor; ?>
                        </div>
                    </div>
                    
                    <div class="form-group mt-4">
                        <label for="comment"><?php echo t('rating.comment'); ?></label>
                        <textarea id="comment" name="comment" class="form-control" rows="4" placeholder="<?php echo t('rating.commentPlaceholder'); ?>"></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;"><?php echo t('rating.submit'); ?></button>
                </form>
            </div>
        </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
