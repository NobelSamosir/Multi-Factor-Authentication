<?php
require_once 'config.php';
require_once 'vendor/autoload.php';

use RobThree\Auth\TwoFactorAuth;

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];

$tfa = new TwoFactorAuth('MFA Secure App');

// Check if user already has a secret (to avoid regenerating on refresh)
$stmt = $pdo->prepare("SELECT mfa_secret FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$secret = null;
if (!empty($user['mfa_secret'])) {
    $secret = decrypt_data($user['mfa_secret']);
} else {
    // Generate new secret
    $secret = $tfa->createSecret();
    $encryptedSecret = encrypt_data($secret);
    
    // Save to database
    $updateStmt = $pdo->prepare("UPDATE users SET mfa_secret = ? WHERE id = ?");
    $updateStmt->execute([$encryptedSecret, $userId]);
}

// Generate QR Code data URI
$qrCodeDataUri = $tfa->getQRCodeImageAsDataUri($username, $secret);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup MFA - MFA System</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 100%; max-width: 400px; text-align: center; }
        h2 { color: #333; margin-bottom: 1rem; }
        p { color: #555; line-height: 1.5; margin-bottom: 1.5rem; }
        .qr-code { margin-bottom: 1.5rem; padding: 1rem; background: #f9f9f9; border-radius: 8px; display: inline-block; }
        .secret-text { font-family: monospace; background: #eee; padding: 0.5rem; border-radius: 4px; display: inline-block; margin-bottom: 1.5rem; word-break: break-all; font-weight: bold; font-size: 1.2rem; letter-spacing: 2px;}
        .btn { display: inline-block; width: 100%; padding: 0.75rem; background: #28a745; color: white; border: none; border-radius: 4px; font-size: 1rem; cursor: pointer; text-decoration: none; box-sizing: border-box; }
        .btn:hover { background: #218838; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Setup Authenticator App</h2>
        <p>Scan the QR code below with Google Authenticator, Authy, or any other TOTP app.</p>
        
        <div class="qr-code">
            <img src="<?php echo $qrCodeDataUri; ?>" alt="QR Code">
        </div>

        <p>Or enter this secret key manually:</p>
        <div class="secret-text"><?php echo htmlspecialchars($secret); ?></div>

        <a href="verify_mfa.php" class="btn">Next: Verify Code</a>
    </div>
</body>
</html>
