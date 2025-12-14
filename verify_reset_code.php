<?php
require_once 'config.php';

// Check if user is logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

// Check if email is in session
if (!isset($_SESSION['reset_email'])) {
    redirect('forgot_password.php');
}

$lang = getCurrentLanguage();
$dir = $lang === 'ar' ? 'rtl' : 'ltr';
$error = '';
$success = '';

// Handle verification code submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    
    if (empty($code)) {
        $error = t('common.error.allFieldsRequired');
    } else {
        try {
            $db = getDB();
            
            // Get user by email
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$_SESSION['reset_email']]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Check if code is valid
                $stmt = $db->prepare("
                    SELECT id FROM passwordResetTokens 
                    WHERE userId = ? AND token = ? AND expiresAt > NOW() AND used = 0
                    ORDER BY createdAt DESC LIMIT 1
                ");
                $stmt->execute([$user['id'], $code]);
                $tokenRecord = $stmt->fetch();
                
                if ($tokenRecord) {
                    // Code is valid, store token ID in session
                    $_SESSION['reset_token_id'] = $tokenRecord['id'];
                    
                    // Redirect to reset password page
                    header("Location: reset_password.php");
                    exit;
                } else {
                    $error = $lang === 'ar' ? 'رمز التحقق غير صحيح أو منتهي الصلاحية' : 'Invalid or expired verification code';
                }
            } else {
                $error = t('common.error');
            }
        } catch (Exception $e) {
            error_log("Verify code error: " . $e->getMessage());
            $error = t('common.error');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $lang === 'ar' ? 'التحقق من الرمز' : 'Verify Code'; ?> - <?php echo t('landing.title'); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-content">
                <a href="index.php" class="logo"><?php echo t('landing.title'); ?></a>
                <div class="header-actions">
                    <a href="login.php" class="btn btn-outline"><?php echo t('nav.login'); ?></a>
                    <a href="register.php" class="btn btn-primary"><?php echo t('nav.register'); ?></a>
                </div>
            </div>
        </div>
    </header>

    <div class="auth-container">
        <div class="auth-card">
            <h2><?php echo $lang === 'ar' ? 'التحقق من الرمز' : 'Verify Code'; ?></h2>
            <p style="color: var(--muted-foreground); margin-bottom: 20px;">
                <?php echo $lang === 'ar' ? 'تم إرسال رمز التحقق إلى بريدك الإلكتروني' : 'A verification code has been sent to your email'; ?>
                <br>
                <strong><?php echo htmlspecialchars($_SESSION['reset_email']); ?></strong>
            </p>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label><?php echo $lang === 'ar' ? 'رمز التحقق (6 أرقام)' : 'Verification Code (6 digits)'; ?></label>
                    <input 
                        type="text" 
                        name="code" 
                        class="form-control" 
                        required 
                        pattern="[0-9]{6}" 
                        maxlength="6"
                        placeholder="000000"
                        style="text-align: center; font-size: 1.5rem; letter-spacing: 0.5rem;"
                        autofocus
                    >
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <?php echo $lang === 'ar' ? 'تحقق' : 'Verify'; ?>
                </button>
            </form>
            
            <div class="form-text" style="text-align: center; margin-top: 20px;">
                <?php echo $lang === 'ar' ? 'لم تستلم الرمز؟' : "Didn't receive the code?"; ?>
                <a href="forgot_password.php"><?php echo $lang === 'ar' ? 'إعادة الإرسال' : 'Resend'; ?></a>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; 2024 CreativeSaudi. All rights reserved.</p>
        </div>
    </footer>

    <script>
        function toggleLanguage() {
            const currentLang = '<?php echo $lang; ?>';
            const newLang = currentLang === 'ar' ? 'en' : 'ar';
            const url = new URL(window.location.href);
            url.searchParams.set('lang', newLang);
            window.location.href = url.toString();
        }
        
        // Auto-submit when 6 digits are entered
        document.querySelector('input[name="code"]').addEventListener('input', function(e) {
            if (e.target.value.length === 6) {
                e.target.form.submit();
            }
        });
    </script>
</body>
</html>
