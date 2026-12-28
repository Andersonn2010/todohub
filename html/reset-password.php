<?php
declare(strict_types=1);
require __DIR__ . "/private-path.php";
$privateDir = todohub_private_dir();
require $privateDir . "/bootstrap.php";
require $privateDir . "/db.php";

$pdo->exec("CREATE TABLE IF NOT EXISTS password_reset_tokens (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 token_hash CHAR(64) NOT NULL,
 expires_at DATETIME NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_password_reset_user_created (user_id, created_at),
 UNIQUE KEY uq_password_reset_token_hash (token_hash),
 CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB");

$token = (string)($_POST["token"] ?? $_GET["token"] ?? "");
$tokenHash = hash("sha256", $token);
$error = "";
$valid = false;
if (strlen($token) === 64 && ctype_xdigit($token)) {
    $check = $pdo->prepare("SELECT user_id FROM password_reset_tokens WHERE token_hash = ? AND expires_at > NOW() LIMIT 1");
    $check->execute([$tokenHash]);
    $valid = (bool)$check->fetch();
}
if ($_SERVER["REQUEST_METHOD"] === "POST" && $valid) {
    require_csrf();
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";
    if (strlen($password) < 8) {
        $error = "Choose a password with at least 8 characters.";
    } elseif (!hash_equals($password, $confirmPassword)) {
        $error = "The passwords do not match. Please check both fields.";
    } else {
        $check->execute([$tokenHash]);
        $userId = $check->fetchColumn();
        if ($userId) {
            $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([password_hash($password, PASSWORD_DEFAULT), (int)$userId]);
            $pdo->prepare("DELETE FROM password_reset_tokens WHERE user_id = ?")->execute([(int)$userId]);
            header("Location: login.php?reset=1");
            exit;
        }
        $valid = false;
    }
}
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Choose a new password · TodoHub</title><link rel="stylesheet" href="auth.css?v=20261228-eye3"><script src="password-toggle.js?v=20261228-eye3" defer></script></head>
<body><main class="card">
<?php if (!$valid): ?>
<h1>Reset link unavailable</h1><p>This link may have expired or already been used. Request a new one from the sign-in page.</p><p><a href="forgot-password.php">Request another reset link</a></p>
<?php else: ?>
<h1>Choose a new password</h1>
<?php if ($error): ?><p class="error" role="alert"><?=htmlspecialchars($error, ENT_QUOTES, "UTF-8")?></p><?php endif ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8")?>"><input type="hidden" name="token" value="<?=htmlspecialchars($token, ENT_QUOTES, "UTF-8")?>"><label for="password">New password</label><div class="password-field"><input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required><button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-pressed="false" aria-label="Show password"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle><path class="eye-slash" d="m3 3 18 18"></path></svg></button></div><label for="confirm_password">Confirm new password</label><div class="password-field"><input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" minlength="8" required><button class="password-toggle" type="button" data-password-toggle aria-controls="confirm_password" aria-pressed="false" aria-label="Show confirm password"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle><path class="eye-slash" d="m3 3 18 18"></path></svg></button></div><button>Save new password</button></form>
<?php endif ?>
</main></body></html>