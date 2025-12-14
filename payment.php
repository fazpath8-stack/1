<?php
$page_title = 'الدفع';
require_once 'includes/header.php';

// Check if user is logged in and is a client
if (!isLoggedIn() || getCurrentUser()['userType'] !== 'client') {
    redirect('login.php');
}

$user = getCurrentUser();
$db = getDB();
$lang = getCurrentLanguage();
$error = '';
$success = '';

$orderId = (int)($_GET['orderId'] ?? 0);

// Fetch order details
$stmt = $db->prepare("
    SELECT 
        o.id, o.status, o.price, 
        s.name, s.nameAr
    FROM orders o
    JOIN services s ON o.serviceId = s.id
    WHERE o.id = ? AND o.clientId = ? AND o.status = 'pending'
");
$stmt->execute([$orderId, $user['id']]);
$order = $stmt->fetch();

if (!$order) {
    redirect('dashboard.php');
}

// Handle payment submission (Simulated)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_payment'])) {
    $cardNumber = trim($_POST['cardNumber'] ?? '');
    $expiryDate = trim($_POST['expiryDate'] ?? '');
    $cvv = trim($_POST['cvv'] ?? '');
    
    if (empty($cardNumber) || empty($expiryDate) || empty($cvv)) {
        $error = t('common.error.allFieldsRequired');
    } else {
        // --- SIMULATED PAYMENT GATEWAY ---
        // In a real application, this would call a payment gateway API (e.g., Stripe, HyperPay)
        $isPaymentSuccessful = true; // Always successful for the demo
        
        if ($isPaymentSuccessful) {
            try {
                $db->beginTransaction();
                
                // 1. Update order status to pending (waiting for designer to accept)
                // Payment is done, but order stays pending until a designer accepts it
                $stmt = $db->prepare("UPDATE orders SET status = 'pending' WHERE id = ?");
                $stmt->execute([$orderId]);
                
                // 2. Record the payment (simplified)
                // In a real app, you'd have a 'payments' table
                
                // 3. Add notification for the client
                addNotification($orderId, 'paymentSuccess', $user['id']);
                
                $db->commit();
                $success = t('payment.success');
                
                // Redirect to order details
                redirect('order_details.php?id=' . $orderId . '&success=' . urlencode($success));
                
            } catch (Exception $e) {
                $db->rollBack();
                error_log("Payment update error: " . $e->getMessage());
                $error = t('common.error');
            }
        } else {
            $error = t('payment.error.failed');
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
                <a href="payment.php" class="active">
                    <?php echo t('nav.payments'); ?>
                </a>
                <a href="settings.php">
                    <?php echo t('nav.settings'); ?>
                </a>
            </nav>
        </div>
        
        <div class="dashboard-content">
            <div class="dashboard-header">
                <h1><?php echo t('payment.title'); ?></h1>
                <p><?php echo t('payment.subtitle'); ?></p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <div class="auth-card mx-auto">
                <h2><?php echo t('payment.payForOrder'); ?> #<?php echo $order['id']; ?></h2>
                <p class="text-lg font-bold mb-4">
                    <?php echo t('payment.amount'); ?>: 
                    <?php echo number_format($order['price'] / 100, 0); ?> <?php echo t('services.sar'); ?>
                </p>
                
                <form method="POST" action="payment.php?orderId=<?php echo $orderId; ?>">
                    <input type="hidden" name="submit_payment" value="1">
                    
                    <div class="form-group">
                        <label for="cardNumber"><?php echo t('payment.cardNumber'); ?></label>
                        <input type="text" id="cardNumber" name="cardNumber" class="form-control" required placeholder="0000 0000 0000 0000">
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div class="form-group">
                            <label for="expiryDate"><?php echo t('payment.expiryDate'); ?></label>
                            <input type="text" id="expiryDate" name="expiryDate" class="form-control" required placeholder="MM/YY">
                        </div>
                        <div class="form-group">
                            <label for="cvv"><?php echo t('payment.cvv'); ?></label>
                            <input type="text" id="cvv" name="cvv" class="form-control" required placeholder="123">
                        </div>
                    </div>
                    
                    <div class="alert alert-warning mt-4">
                        <?php echo t('payment.warning'); ?>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;"><?php echo t('payment.payNow'); ?></button>
                </form>
            </div>
        </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
