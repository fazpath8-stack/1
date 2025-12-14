<?php
$page_title = 'إعادة تعيين كلمة المرور';
require_once 'includes/header.php';

// Check if user is logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';
$token = $_GET['token'] ?? '';
$db = getDB();
$tokenData = null;

// Check if using new code-based system (from session)
if (isset($_SESSION['reset_token_id']) && isset($_SESSION['reset_email'])) {
    try {
        // Get user by email
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$_SESSION['reset_email']]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Verify token is still valid
            $stmt = $db->prepare("
                SELECT * FROM passwordResetTokens 
                WHERE id = ? AND userId = ? AND expiresAt > NOW() AND used = 0
            ");
            $stmt->execute([$_SESSION['reset_token_id'], $user['id']]);
            $tokenData = $stmt->fetch();
            
            if (!$tokenData) {
                $error = t('common.error.invalidToken');
            }
        } else {
            $error = t('common.error.invalidToken');
        }
    } catch (Exception $e) {
        error_log("Token validation error: " . $e->getMessage());
        $error = t('common.error');
    }
}
// Old token-based system (for backward compatibility)
elseif (!empty($token)) {
    try {
        $stmt = $db->prepare("
            SELECT * FROM passwordResetTokens 
            WHERE token = ? AND expiresAt > NOW() AND used = 0
        ");
        $stmt->execute([$token]);
        $tokenData = $stmt->fetch();
        
        if (!$tokenData) {
            $error = t('common.error.invalidToken');
        }
    } catch (Exception $e) {
        error_log("Token validation error: " . $e->getMessage());
        $error = t('common.error');
    }
} else {
    // No token or session, redirect to forgot password
    redirect('forgot_password.php');
}

// 2. Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $newPassword = $_POST['newPassword'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    
    if (empty($newPassword) || empty($confirmPassword)) {
        $error = t('common.error.allFieldsRequired');
    } elseif ($newPassword !== $confirmPassword) {
        $error = t('common.error.passwordsMismatch');
    } elseif (strlen($newPassword) < 6) {
        $error = t('common.error.passwordTooShort');
    } else {
        try {
            // Update user password
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $updateUser = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $updateUser->execute([$hashedPassword, $tokenData['userId']]);
            
            // Mark token as used
            $markUsed = $db->prepare("UPDATE passwordResetTokens SET used = 1 WHERE id = ?");
            $markUsed->execute([$tokenData['id']]);
            
            // Clear session if using new system
            if (isset($_SESSION['reset_token_id'])) {
                unset($_SESSION['reset_token_id']);
                unset($_SESSION['reset_email']);
            }
            
            $success = t('auth.reset.success');
            header("refresh:3;url=login.php");
        } catch (Exception $e) {
            error_log("Password reset error: " . $e->getMessage());
            $error = t('common.error');
        }
    }
}
?>
    <div class="auth-container">
        <div class="auth-card">
            <h2><?php echo t('auth.reset.title'); ?></h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
                <div class="form-text"><a href="forgot_password.php"><?php echo t('auth.forgotPassword'); ?></a></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (!$error && !$success): ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label><?php echo t('auth.reset.newPassword'); ?></label>
                        <input type="password" name="newPassword" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label><?php echo t('auth.confirmPassword'); ?></label>
                        <input type="password" name="confirmPassword" class="form-control" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;"><?php echo t('auth.reset.submit'); ?></button>
                </form>
            <?php endif; ?>
            
            <div class="form-text">
                <a href="index.php"><?php echo t('common.back'); ?></a>
            </div>
        </div>
    </div>
<?php require_once 'includes/footer.php'; ?>
