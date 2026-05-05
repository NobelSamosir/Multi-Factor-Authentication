<?php
require_once 'config.php';
require_once 'vendor/autoload.php';

use RobThree\Auth\TwoFactorAuth;

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];
$error = '';

$tfa = new TwoFactorAuth('MFA Secure App');

// Get user secret
$stmt = $pdo->prepare("SELECT mfa_secret FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (empty($user['mfa_secret'])) {
    header("Location: qrcode.php");
    exit;
}

$secret = decrypt_data($user['mfa_secret']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['mfa_code'] ?? '');
    
    if (empty($code)) {
        $error = 'Please enter the 6-digit code.';
    } else {
        // Verify the code
        $result = $tfa->verifyCode($secret, $code);
        
        if ($result === true) {
            $_SESSION['mfa_verified'] = true;
            header("Location: backup_codes.php");
            exit;
        } else {
            $error = 'Invalid code. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify MFA - MFA System</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 100%; max-width: 400px; text-align: center; }
        h2 { color: #333; margin-bottom: 1rem; }
        p { color: #555; line-height: 1.5; margin-bottom: 1.5rem; }
        .form-group { margin-bottom: 1rem; text-align: left; }
        label { display: block; margin-bottom: 0.5rem; color: #555; }
        input[type="text"] { width: 100%; padding: 0.75rem; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; text-align: center; font-size: 1.5rem; letter-spacing: 5px; font-family: monospace; }
        button { width: 100%; padding: 0.75rem; background: #0056b3; color: white; border: none; border-radius: 4px; font-size: 1rem; cursor: pointer; margin-top: 1rem; }
        button:hover { background: #004494; }
        .error { color: #dc3545; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Verify Authentication Code</h2>
        <p>Enter the 6-digit code from your authenticator app to verify the setup.</p>
        
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <input type="text" name="mfa_code" maxlength="6" pattern="\d{6}" placeholder="000000" autocomplete="off" required>
            </div>
            <button type="submit">Verify Code</button>
        </form>
    </div>
</body>
</html>
