<?php
$page_title = 'إنشاء حساب جديد';
require_once 'includes/header.php';

// Check if user is logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

// Get user type from URL parameter
$defaultUserType = isset($_GET['type']) && in_array($_GET['type'], ['client', 'designer']) ? $_GET['type'] : 'client';

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    $userType = $_POST['userType'] ?? 'client';
    $phoneNumber = trim($_POST['phoneNumber'] ?? '');
    
    // Validation
    if (empty($email) || empty($password) || empty($confirmPassword)) {
        $error = t('common.error.allFieldsRequired');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = t('common.error.invalidEmail');
    } elseif ($password !== $confirmPassword) {
        $error = t('common.error.passwordsMismatch');
    } elseif (strlen($password) < 6) {
        $error = t('common.error.passwordTooShort');
    } else {
        try {
            $db = getDB();
            
            // Check if email already exists
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = t('common.error.emailExists');
            } else {
                // Generate openId
                $openId = bin2hex(random_bytes(16));
                
                // Hash password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                // Get user-specific fields
                if ($userType === 'client') {
                    $firstName = trim($_POST['firstName'] ?? '');
                    $lastName = trim($_POST['lastName'] ?? '');
                    $username = null;
                    $name = "$firstName $lastName";
                } else {
                    $firstName = null;
                    $lastName = null;
                    $username = trim($_POST['username'] ?? '');
                    $name = $username;
                }
                
                // Insert user
                $stmt = $db->prepare("
                    INSERT INTO users (openId, email, password, userType, firstName, lastName, username, phoneNumber, name, loginMethod)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'email')
                ");
                
                $stmt->execute([
                    $openId,
                    $email,
                    $hashedPassword,
                    $userType,
                    $firstName,
                    $lastName,
                    $username,
                    $phoneNumber,
                    $name
                ]);
                
                $newUserId = $db->lastInsertId();

                // Handle designer software selection
                if ($userType === 'designer' && isset($_POST['software']) && is_array($_POST['software'])) {
                    $softwareIds = $_POST['software'];
                    $insertSoftware = $db->prepare("INSERT INTO designerSoftware (designerId, softwareId) VALUES (?, ?)");
                    foreach ($softwareIds as $softwareId) {
                        $insertSoftware->execute([$newUserId, (int)$softwareId]);
                    }
                }
                
                $success = t('auth.register.success');
                
                // Auto login
                $_SESSION['user_id'] = $newUserId;
                header("refresh:2;url=dashboard.php");
            }
        } catch (Exception $e) {
            error_log("Registration error: " . $e->getMessage());
            $error = t('common.error.registrationFailed');
        }
    }
}

// Get design software list
$db = getDB();
$softwareList = $db->query("SELECT * FROM designSoftware ORDER BY nameAr")->fetchAll();
?>

    <div class="auth-container">
        <div class="auth-card">
            <h2><?php echo t('auth.register.title'); ?></h2>
            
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
                
                <div class="form-group">
                    <label><?php echo t('auth.password'); ?></label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label><?php echo t('auth.confirmPassword'); ?></label>
                    <input type="password" name="confirmPassword" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label><?php echo t('auth.userType'); ?></label>
                    <select name="userType" id="userType" class="form-control" onchange="toggleUserFields()">
                        <option value="client" <?php echo $defaultUserType === 'client' ? 'selected' : ''; ?>><?php echo t('auth.userType.client'); ?></option>
                        <option value="designer" <?php echo $defaultUserType === 'designer' ? 'selected' : ''; ?>><?php echo t('auth.userType.designer'); ?></option>
                    </select>
                </div>
                
                <div id="clientFields" class="<?php echo $defaultUserType === 'designer' ? 'hidden' : ''; ?>">
                    <div class="form-group">
                        <label><?php echo t('auth.firstName'); ?></label>
                        <input type="text" name="firstName" class="form-control" value="<?php echo htmlspecialchars($_POST['firstName'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><?php echo t('auth.lastName'); ?></label>
                        <input type="text" name="lastName" class="form-control" value="<?php echo htmlspecialchars($_POST['lastName'] ?? ''); ?>">
                    </div>
                </div>
                
                <div id="designerFields" class="<?php echo $defaultUserType === 'client' ? 'hidden' : ''; ?>">
                    <div class="form-group">
                        <label><?php echo t('auth.username'); ?></label>
                        <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><?php echo t('auth.software'); ?></label>
                        <div style="max-height: 150px; overflow-y: auto; border: 1px solid var(--border); padding: 10px; border-radius: 8px;">
                            <?php foreach ($softwareList as $software): ?>
                                <div style="margin-bottom: 5px;">
                                    <input type="checkbox" id="software_<?php echo $software['id']; ?>" name="software[]" value="<?php echo $software['id']; ?>">
                                    <label for="software_<?php echo $software['id']; ?>" style="display: inline; margin-<?php echo $dir === 'rtl' ? 'right' : 'left'; ?>: 5px;"><?php echo $lang === 'ar' ? $software['nameAr'] : $software['name']; ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><?php echo t('auth.phoneNumber'); ?></label>
                    <input type="tel" name="phoneNumber" class="form-control" value="<?php echo htmlspecialchars($_POST['phoneNumber'] ?? ''); ?>">
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;"><?php echo t('auth.submit'); ?></button>
            </form>
            
            <div class="form-text">
                <?php echo t('auth.hasAccount'); ?> <a href="login.php"><?php echo t('auth.loginNow'); ?></a>
            </div>
            
            <div class="form-text">
                <a href="index.php"><?php echo t('common.back'); ?></a>
            </div>
        </div>
    </div>
    
    <script>
        function toggleUserFields() {
            const userType = document.getElementById('userType').value;
            const clientFields = document.getElementById('clientFields');
            const designerFields = document.getElementById('designerFields');
            
            if (userType === 'client') {
                clientFields.classList.remove('hidden');
                designerFields.classList.add('hidden');
            } else {
                clientFields.classList.add('hidden');
                designerFields.classList.remove('hidden');
            }
        }
        
        // Initial call to set fields based on default type
        document.addEventListener('DOMContentLoaded', toggleUserFields);
    </script>

<?php require_once 'includes/footer.php'; ?>
