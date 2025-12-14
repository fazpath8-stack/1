<?php
$page_title = 'الرسائل';
require_once 'includes/header.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$user = getCurrentUser();
$db = getDB();
$lang = getCurrentLanguage();
$error = '';
$success = '';

// Get the current order ID from URL or first active order
$orderId = (int)($_GET['orderId'] ?? 0);

// Fetch active orders for the current user
$stmt = $db->prepare("
    SELECT 
        o.id, s.name, s.nameAr, o.clientId, o.designerId
    FROM orders o
    JOIN services s ON o.serviceId = s.id
    WHERE o.clientId = ? OR o.designerId = ?
    ORDER BY o.updatedAt DESC
");
$stmt->execute([$user['id'], $user['id']]);
$activeOrders = $stmt->fetchAll();

// If no orderId is set, use the first active order
if ($orderId === 0 && !empty($activeOrders)) {
    $orderId = $activeOrders[0]['id'];
}

$currentOrder = null;
$messages = [];
$recipient = null;

if ($orderId > 0) {
    // Find the current order details
    foreach ($activeOrders as $order) {
        if ($order['id'] === $orderId) {
            $currentOrder = $order;
            break;
        }
    }
    
    if ($currentOrder) {
        // Determine the recipient
        $recipientId = $currentOrder['clientId'] === $user['id'] ? $currentOrder['designerId'] : $currentOrder['clientId'];
	        
	        // Ensure recipientId is not null before proceeding
	        if (!$recipientId) {
	            $error = t('messages.error.noRecipient');
	            $currentOrder = null; // Prevent chat display
	            goto end_messages_logic;
	        }
        
        if ($recipientId) {
            $stmt = $db->prepare("SELECT id, name, userType FROM users WHERE id = ?");
            $stmt->execute([$recipientId]);
            $recipient = $stmt->fetch();
        }
        
        // Fetch messages for the current order
        $stmt = $db->prepare("
            SELECT 
                m.*, u.name AS senderName, u.userType AS senderType
            FROM messages m
            JOIN users u ON m.senderId = u.id
            WHERE m.orderId = ?
            ORDER BY m.createdAt ASC
        ");
        $stmt->execute([$orderId]);
        $messages = $stmt->fetchAll();
    }
}

// Handle new message submission
if ($currentOrder && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $messageText = trim($_POST['messageText'] ?? '');
    $fileUrl = null;
    
    // File upload logic (Simplified for now, actual file upload to S3/local storage is complex)
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        // In a real application, this would upload to S3 or a secure local folder
        // For this project, we'll simulate the upload and store the original file name
        $fileName = basename($_FILES['attachment']['name']);
        $fileUrl = "uploads/" . time() . "_" . $fileName; // Placeholder URL
        
        // You would move the file here: move_uploaded_file($_FILES['attachment']['tmp_name'], $target_path);
        // For now, we just log the file name
        error_log("Simulated file upload: " . $fileUrl);
    }
    
    if (!empty($messageText) || $fileUrl) {
        try {
            $db->beginTransaction();
            
            $stmt = $db->prepare("
                INSERT INTO messages (orderId, senderId, receiverId, message, fileUrl)
                VALUES (?, ?, ?, ?, ?)
            ");
        $stmt->execute([$orderId, $user['id'], $recipientId, $messageText, $fileUrl]);
            
            // Add notification for the recipient
           addNotification($orderId, 'newMessage', $recipientId);          
            $db->commit();
            $success = t('messages.sent');
            
            // Redirect to clear POST data and show new message
            redirect('messages.php?orderId=' . $orderId);
            
        } catch (Exception $e) {
            $db->rollBack();
            error_log("Message send error: " . $e->getMessage());
            $error = t('common.error');
        }
    } else {
        $error = t('messages.emptyMessage');
    }
}
?>

    <div class="dashboard-layout">
        <div class="sidebar">
            <nav class="sidebar-nav">
                <a href="dashboard.php">
                    <?php echo t('nav.dashboard'); ?>
                </a>
                <a href="messages.php" class="active">
                    <?php echo t('nav.messages'); ?>
                </a>
                <a href="settings.php">
                    <?php echo t('nav.settings'); ?>
                </a>
            </nav>
            
            <div class="sidebar-orders">
                <h3 class="text-lg font-bold mb-2"><?php echo t('orders.activeOrders'); ?></h3>
                <?php if (empty($activeOrders)): ?>
                    <p class="text-sm text-muted-foreground"><?php echo t('orders.noActiveOrders'); ?></p>
                <?php else: ?>
                    <?php foreach ($activeOrders as $order): ?>
                        <a href="messages.php?orderId=<?php echo $order['id']; ?>" class="sidebar-order-item <?php echo $order['id'] === $orderId ? 'active' : ''; ?>">
                            #<?php echo $order['id']; ?> - <?php echo $lang === 'ar' ? $order['nameAr'] : $order['name']; ?>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="dashboard-content">
            <div class="dashboard-header">
                <h1><?php echo t('nav.messages'); ?></h1>
                <p>
                    <?php if ($currentOrder): ?>
                        <?php echo t('messages.chatWith'); ?>: <?php echo htmlspecialchars($recipient['name'] ?? t('common.unknown')); ?>
                    <?php else: ?>
                        <?php echo t('messages.selectOrder'); ?>
                    <?php endif; ?>
                </p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($currentOrder): ?>
                <div class="message-container">
                    <div class="message-list">
                        <?php if (empty($messages)): ?>
                            <div class="alert alert-info text-center"><?php echo t('messages.noMessages'); ?></div>
                        <?php else: ?>
                            <?php foreach ($messages as $message): ?>
                                <div class="message-bubble <?php echo $message['senderId'] === $user['id'] ? 'sent' : 'received'; ?>">
                                    <div class="message-header">
                                        <strong><?php echo htmlspecialchars($message['senderName']); ?></strong>
                                        <span class="text-xs text-muted-foreground"><?php echo date('Y-m-d H:i', strtotime($message['createdAt'])); ?></span>
                                    </div>
                                    <?php if (!empty($message['message'])): ?>
                                        <p><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($message['fileUrl'])): ?>
                                        <div class="message-attachment">
                                            <a href="<?php echo htmlspecialchars($message['fileUrl']); ?>" target="_blank" class="text-blue-500 hover:underline">
                                                <i class="fas fa-paperclip"></i> <?php echo t('messages.attachment'); ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="message-input">
                        <form method="POST" action="messages.php?orderId=<?php echo $orderId; ?>" enctype="multipart/form-data">
                            <textarea name="messageText" class="form-control" rows="3" placeholder="<?php echo t('messages.typeMessage'); ?>"></textarea>
                            <div class="flex items-center justify-between mt-2">
                                <input type="file" name="attachment" id="attachment" class="hidden">
                                <label for="attachment" class="btn btn-outline cursor-pointer">
                                    <i class="fas fa-paperclip"></i> <?php echo t('messages.attachFile'); ?>
                                </label>
                                <button type="submit" name="send_message" class="btn btn-primary"><?php echo t('messages.send'); ?></button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning"><?php echo t('messages.noActiveOrders'); ?></div>
            <?php endif; ?>
        </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
<?php end_messages_logic: ?>
