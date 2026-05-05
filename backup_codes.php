<?php
require_once 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['mfa_verified'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];

// Check if user already has backup codes generated
$stmt = $pdo->prepare("SELECT backup_codes FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$codes = [];
$alreadyGenerated = false;

if (!empty($user['backup_codes'])) {
    // If they exist, we shouldn't show them again, just indicate they exist
    $alreadyGenerated = true;
} else {
    // Generate 10 random 8-character codes
    for ($i = 0; $i < 10; $i++) {
        $codes[] = bin2hex(random_bytes(4)); // 8 hex characters
    }

    // Encrypt the JSON array of codes
    $encryptedCodes = encrypt_data(json_encode($codes));

    // Save to DB
    $updateStmt = $pdo->prepare("UPDATE users SET backup_codes = ? WHERE id = ?");
    $updateStmt->execute([$encryptedCodes, $userId]);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup Codes - MFA System</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: white; padding: 2.5rem; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 100%; max-width: 500px; }
        h2 { color: #333; margin-bottom: 1rem; text-align: center; }
        p { color: #555; line-height: 1.5; margin-bottom: 1.5rem; text-align: center; }
        .codes-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 2rem; }
        .code-item { background: #f8f9fa; border: 1px solid #ddd; padding: 0.75rem; text-align: center; font-family: monospace; font-size: 1.2rem; border-radius: 4px; font-weight: bold; letter-spacing: 2px; }
        .warning { background: #fff3cd; color: #856404; padding: 1rem; border-radius: 4px; border: 1px solid #ffeeba; margin-bottom: 1.5rem; font-size: 0.9rem; }
        .btn { display: block; width: 100%; padding: 0.75rem; background: #0056b3; color: white; border: none; border-radius: 4px; font-size: 1rem; cursor: pointer; text-align: center; text-decoration: none; box-sizing: border-box; }
        .btn:hover { background: #004494; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Your Backup Codes</h2>
        
        <?php if ($alreadyGenerated): ?>
            <p>Your backup codes have already been generated and saved. For security reasons, they cannot be displayed again.</p>
            <a href="dashboard.php" class="btn">Go to Dashboard</a>
        <?php else: ?>
            <div class="warning">
                <strong>SAVE THESE CODES!</strong><br>
                These backup codes can be used to access your account if you lose your phone. Each code can only be used <strong>once</strong>. Store them in a safe place.
            </div>

            <div class="codes-grid">
                <?php foreach ($codes as $code): ?>
                    <div class="code-item"><?php echo htmlspecialchars($code); ?></div>
                <?php endforeach; ?>
            </div>

            <a href="dashboard.php" class="btn">I Have Saved My Codes</a>
        <?php endif; ?>
    </div>
</body>
</html>
