<?php
$page_title = 'تسجيل الدخول';
require_once 'includes/header.php';

// Check if user is logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = t('common.error.allFieldsRequired');
    } else {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Update last signed in
                $updateStmt = $db->prepare("UPDATE users SET lastSignedIn = NOW() WHERE id = ?");
                $updateStmt->execute([$user['id']]);
                
                // Set session
                $_SESSION['user'] = $user;
                
                // Redirect to dashboard
                redirect('dashboard.php');
            } else {
                $error = t('common.error.invalidCredentials');
            }
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            $error = t('common.error.loginFailed');
        }
    }
}
?>
    <div class="auth-container">
        <div class="auth-card">
            <h2><?php echo t('auth.login.title'); ?></h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label><?php echo t('auth.email'); ?></label>
                    <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label><?php echo t('auth.password'); ?></label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                
                <div class="form-group text-<?php echo $dir === 'rtl' ? 'left' : 'right'; ?>">
                    <a href="forgot_password.php" class="text-sm"><?php echo t('auth.forgotPassword'); ?></a>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;"><?php echo t('auth.submit'); ?></button>
            </form>
            
            <div class="form-text">
                <?php echo t('auth.noAccount'); ?> <a href="register.php"><?php echo t('auth.registerNow'); ?></a>
            </div>
            
            <div class="form-text">
                <a href="index.php"><?php echo t('common.back'); ?></a>
            </div>
        </div>
    </div>
<?php require_once 'includes/footer.php'; ?>
