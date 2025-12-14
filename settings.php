<?php
$page_title = 'إعدادات الحساب';
require_once 'includes/header.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$user = getCurrentUser();
$error = '';
$success = '';
$active_tab = $_GET['tab'] ?? 'profile';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $email = trim($_POST['email'] ?? '');
    $phoneNumber = trim($_POST['phoneNumber'] ?? '');
    
    if ($user['userType'] === 'client') {
        $firstName = trim($_POST['firstName'] ?? '');
        $lastName = trim($_POST['lastName'] ?? '');
        $name = "$firstName $lastName";
    } else {
        $username = trim($_POST['username'] ?? '');
        $name = $username;
    }
    
    if (empty($email) || empty($phoneNumber) || ($user['userType'] === 'client' && (empty($firstName) || empty($lastName))) || ($user['userType'] === 'designer' && empty($username))) {
        $error = t('common.error.allFieldsRequired');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = t('common.error.invalidEmail');
    } else {
        try {
            $db = getDB();
            
            // Check if email already exists for another user
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user['id']]);
            if ($stmt->fetch()) {
                $error = t('common.error.emailExists');
            } else {
                if ($user['userType'] === 'client') {
                    $stmt = $db->prepare("
                        UPDATE users SET email = ?, phoneNumber = ?, firstName = ?, lastName = ?, name = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$email, $phoneNumber, $firstName, $lastName, $name, $user['id']]);
                } else {
                    // Check if username already exists for another user
                    $stmt = $db->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
                    $stmt->execute([$username, $user['id']]);
                    if ($stmt->fetch()) {
                        $error = t('common.error.usernameExists');
                    } else {
                        $stmt = $db->prepare("
                            UPDATE users SET email = ?, phoneNumber = ?, username = ?, name = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([$email, $phoneNumber, $username, $name, $user['id']]);
                    }
                }
                
                if (!$error) {
                    // Update session user data
                    $_SESSION['user'] = getCurrentUser(true);
                    $success = t('settings.profileUpdated');
                }
            }
        } catch (Exception $e) {
            error_log("Profile update error: " . $e->getMessage());
            $error = t('common.error.profileUpdateFailed');
        }
    }
    $active_tab = 'profile';
}

// Handle password update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $currentPassword = $_POST['currentPassword'] ?? '';
    $newPassword = $_POST['newPassword'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    
    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $error = t('common.error.allFieldsRequired');
    } elseif ($newPassword !== $confirmPassword) {
        $error = t('common.error.passwordsMismatch');
    } elseif (strlen($newPassword) < 6) {
        $error = t('common.error.passwordTooShort');
    } elseif (!password_verify($currentPassword, $user['password'])) {
        $error = t('common.error.passwordUpdateFailed');
    } else {
        try {
            $db = getDB();
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $user['id']]);
            
            $success = t('settings.passwordUpdated');
        } catch (Exception $e) {
            error_log("Password update error: " . $e->getMessage());
            $error = t('common.error');
        }
    }
    $active_tab = 'password';
}

// Handle designer software update
if ($user['userType'] === 'designer' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_software'])) {
    $softwareIds = $_POST['software'] ?? [];
    
    try {
        $db = getDB();
        
        // Delete existing software
        $db->prepare("DELETE FROM designerSoftware WHERE designerId = ?")->execute([$user['id']]);
        
        // Insert new software
        if (!empty($softwareIds)) {
            $insertSoftware = $db->prepare("INSERT INTO designerSoftware (designerId, softwareId) VALUES (?, ?)");
            foreach ($softwareIds as $softwareId) {
                $insertSoftware->execute([$user['id'], (int)$softwareId]);
            }
        }
        
        $success = t('settings.profileUpdated');
    } catch (Exception $e) {
        error_log("Software update error: " . $e->getMessage());
        $error = t('common.error.profileUpdateFailed');
    }
    $active_tab = 'software';
}

// Re-fetch user data after update
$user = getCurrentUser(true);

// Get design software list and current designer software
$softwareList = [];
$designerSoftwareIds = [];
if ($user['userType'] === 'designer') {
    $db = getDB();
    $softwareList = $db->query("SELECT * FROM designSoftware ORDER BY nameAr")->fetchAll();
    $stmt = $db->prepare("SELECT softwareId FROM designerSoftware WHERE designerId = ?");
    $stmt->execute([$user['id']]);
    $designerSoftwareIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
}
?>

    <div class="dashboard-layout">
        <div class="sidebar">
            <nav class="sidebar-nav">
                <a href="settings.php?tab=profile" class="<?php echo $active_tab === 'profile' ? 'active' : ''; ?>">
                    <?php echo t('settings.profile'); ?>
                </a>
                <a href="settings.php?tab=password" class="<?php echo $active_tab === 'password' ? 'active' : ''; ?>">
                    <?php echo t('settings.password'); ?>
                </a>
                <?php if ($user['userType'] === 'designer'): ?>
                    <a href="settings.php?tab=software" class="<?php echo $active_tab === 'software' ? 'active' : ''; ?>">
                        <?php echo t('settings.software'); ?>
                    </a>
                <?php endif; ?>
            </nav>
        </div>
        
        <div class="dashboard-content">
            <div class="dashboard-header">
                <h1><?php echo t('settings.title'); ?></h1>
                <p><?php echo t('settings.profile'); ?></p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($active_tab === 'profile'): ?>
                <div class="auth-card mx-auto">
                    <h2><?php echo t('settings.profile'); ?></h2>
                    <form method="POST" action="settings.php?tab=profile">
                        <input type="hidden" name="update_profile" value="1">
                        
                        <div class="form-group">
                            <label><?php echo t('auth.email'); ?></label>
                            <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($user['email']); ?>">
                        </div>
                        
                        <?php if ($user['userType'] === 'client'): ?>
                            <div class="form-group">
                                <label><?php echo t('auth.firstName'); ?></label>
                                <input type="text" name="firstName" class="form-control" required value="<?php echo htmlspecialchars($user['firstName']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label><?php echo t('auth.lastName'); ?></label>
                                <input type="text" name="lastName" class="form-control" required value="<?php echo htmlspecialchars($user['lastName']); ?>">
                            </div>
                        <?php else: ?>
                            <div class="form-group">
                                <label><?php echo t('auth.username'); ?></label>
                                <input type="text" name="username" class="form-control" required value="<?php echo htmlspecialchars($user['username']); ?>">
                            </div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label><?php echo t('auth.phoneNumber'); ?></label>
                            <input type="tel" name="phoneNumber" class="form-control" required value="<?php echo htmlspecialchars($user['phoneNumber']); ?>">
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width: 100%;"><?php echo t('settings.updateProfile'); ?></button>
                    </form>
                </div>
            <?php elseif ($active_tab === 'password'): ?>
                <div class="auth-card mx-auto">
                    <h2><?php echo t('settings.password'); ?></h2>
                    <form method="POST" action="settings.php?tab=password">
                        <input type="hidden" name="update_password" value="1">
                        
                        <div class="form-group">
                            <label><?php echo t('settings.currentPassword'); ?></label>
                            <input type="password" name="currentPassword" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label><?php echo t('settings.newPassword'); ?></label>
                            <input type="password" name="newPassword" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label><?php echo t('auth.confirmPassword'); ?></label>
                            <input type="password" name="confirmPassword" class="form-control" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width: 100%;"><?php echo t('settings.updatePassword'); ?></button>
                    </form>
                </div>
            <?php elseif ($active_tab === 'software' && $user['userType'] === 'designer'): ?>
                <div class="auth-card mx-auto">
                    <h2><?php echo t('settings.software'); ?></h2>
                    <form method="POST" action="settings.php?tab=software">
                        <input type="hidden" name="update_software" value="1">
                        
                        <div class="form-group">
                            <label><?php echo t('auth.software'); ?></label>
                            <div style="max-height: 300px; overflow-y: auto; border: 1px solid var(--border); padding: 10px; border-radius: 8px;">
                                <?php foreach ($softwareList as $software): ?>
                                    <div style="margin-bottom: 5px;">
                                        <input type="checkbox" id="software_<?php echo $software['id']; ?>" name="software[]" value="<?php echo $software['id']; ?>"
                                            <?php echo in_array($software['id'], $designerSoftwareIds) ? 'checked' : ''; ?>>
                                        <label for="software_<?php echo $software['id']; ?>" style="display: inline; margin-<?php echo $dir === 'rtl' ? 'right' : 'left'; ?>: 5px;"><?php echo $lang === 'ar' ? $software['nameAr'] : $software['name']; ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width: 100%;"><?php echo t('settings.updateProfile'); ?></button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
