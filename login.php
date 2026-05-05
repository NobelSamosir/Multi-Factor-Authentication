<?php
require_once 'config.php';
require_once 'vendor/autoload.php';

use RobThree\Auth\TwoFactorAuth;

$error = '';
$step = 1; // 1 = Password, 2 = MFA

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

if (isset($_SESSION['temp_login_id'])) {
    $step = 2;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step === 1 && isset($_POST['username']) && isset($_POST['password'])) {
        $username = trim($_POST['username']);
        $password = $_POST['password'];

        $stmt = $pdo->prepare("SELECT id, username, password FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['temp_login_id'] = $user['id'];
            $_SESSION['temp_username'] = $user['username'];
            $step = 2;
        } else {
            $error = 'Invalid username or password.';
        }
    } 
    elseif ($step === 2 && isset($_POST['mfa_code'])) {
        $code = trim($_POST['mfa_code']);
        $userId = $_SESSION['temp_login_id'];

        $stmt = $pdo->prepare("SELECT mfa_secret, backup_codes FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        $secret = decrypt_data($user['mfa_secret']);
        $backupCodesStr = decrypt_data($user['backup_codes']);
        $backupCodes = $backupCodesStr ? json_decode($backupCodesStr, true) : [];

        $tfa = new TwoFactorAuth('MFA Secure App');
        $validCode = false;
        
        // 1. Check if it's a valid TOTP code
        if (strlen($code) === 6 && is_numeric($code)) {
            $validCode = $tfa->verifyCode($secret, $code);
        }

        // 2. Check if it's a valid Backup Code (if TOTP failed)
        if (!$validCode && is_array($backupCodes) && in_array($code, $backupCodes)) {
            $validCode = true;
            // Remove the used backup code
            $backupCodes = array_values(array_diff($backupCodes, [$code]));
            $newEncryptedCodes = encrypt_data(json_encode($backupCodes));
            $updateStmt = $pdo->prepare("UPDATE users SET backup_codes = ? WHERE id = ?");
            $updateStmt->execute([$newEncryptedCodes, $userId]);
        }

        if ($validCode) {
            $_SESSION['user_id'] = $userId;
            $_SESSION['username'] = $_SESSION['temp_username'];
            $_SESSION['mfa_verified'] = true;
            
            // Clean up temp session
            unset($_SESSION['temp_login_id']);
            unset($_SESSION['temp_username']);
            
            header("Location: dashboard.php");
            exit;
        } else {
            $error = 'Invalid MFA or Backup code.';
        }
    }
}

// Allow user to cancel MFA step and go back to login
if (isset($_GET['cancel_mfa'])) {
    unset($_SESSION['temp_login_id']);
    unset($_SESSION['temp_username']);
    header("Location: login.php");
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - MFA System</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 100%; max-width: 400px; }
        h2 { text-align: center; margin-bottom: 1.5rem; color: #333; }
        .form-group { margin-bottom: 1rem; }
        label { display: block; margin-bottom: 0.5rem; color: #555; }
        input[type="text"], input[type="password"] { width: 100%; padding: 0.75rem; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .mfa-input { text-align: center; font-size: 1.5rem; letter-spacing: 3px; font-family: monospace; }
        button { width: 100%; padding: 0.75rem; background: #0056b3; color: white; border: none; border-radius: 4px; font-size: 1rem; cursor: pointer; }
        button:hover { background: #004494; }
        .error { color: #dc3545; text-align: center; margin-bottom: 1rem; }
        .link { text-align: center; margin-top: 1rem; font-size: 0.9rem;}
        .help-text { text-align: center; color: #666; font-size: 0.9rem; margin-bottom: 1.5rem; }
    </style>
</head>
<body>
    <div class="card">
        <h2><?php echo $step === 1 ? 'Login' : 'Two-Factor Authentication'; ?></h2>
        
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        
        <?php if ($step === 1): ?>
            <form method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit">Continue</button>
            </form>
            <div class="link">
                Don't have an account? <a href="register.php">Register here</a>
            </div>
        <?php else: ?>
            <div class="help-text">
                Enter the 6-digit code from your authenticator app, or enter one of your 8-character backup codes.
            </div>
            <form method="POST">
                <div class="form-group">
                    <input type="text" name="mfa_code" class="mfa-input" placeholder="Code" autocomplete="off" required>
                </div>
                <button type="submit">Verify & Login</button>
            </form>
            <div class="link">
                <a href="login.php?cancel_mfa=1">Cancel and go back</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
