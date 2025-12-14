<?php
require_once 'config.php';
require_once 'send_reset_email.php';

// Check if user is logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$lang = getCurrentLanguage();
$dir = $lang === 'ar' ? 'rtl' : 'ltr';
$error = '';
$success = '';

// Handle forgot password request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = t('common.error.allFieldsRequired');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = t('common.error.invalidEmail');
    } else {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generate a 6-digit verification code
                $code = generateVerificationCode();
                $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Store code in database
                $stmt = $db->prepare("
                    INSERT INTO passwordResetTokens (userId, token, expiresAt, used)
                    VALUES (?, ?, ?, 0)
                ");
                $stmt->execute([$user['id'], $code, $expiresAt]);
                
                // Send email with verification code
                sendPasswordResetEmail($email, $code, $lang);
                
                // Store email in session for verification page
                $_SESSION['reset_email'] = $email;
                
                // Redirect to verification page
                header("Location: verify_reset_code.php");
                exit;
            } else {
                // Do not reveal if the email exists for security reasons
                $success = t('auth.forgot.emailSent');
            }
        } catch (Exception $e) {
            error_log("Forgot password error: " . $e->getMessage());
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
    <title><?php echo t('auth.forgot.title'); ?> - <?php echo t('landing.title'); ?></title>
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
            <h2><?php echo t('auth.forgot.title'); ?></h2>
            <p style="color: var(--muted-foreground); margin-bottom: 20px;">
                <?php echo $lang === 'ar' ? 'أدخل بريدك الإلكتروني وسنرسل لك رمز التحقق' : 'Enter your email and we will send you a verification code'; ?>
            </p>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label><?php echo t('auth.email'); ?></label>
                    <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;"><?php echo t('auth.forgot.sendLink'); ?></button>
            </form>
            
            <div class="form-text">
                <a href="login.php"><?php echo t('auth.loginNow'); ?></a>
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
    </script>
</body>
</html>
