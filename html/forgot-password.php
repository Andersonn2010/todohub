<?php
declare(strict_types=1);
require __DIR__ . "/private-path.php";
$privateDir = todohub_private_dir();
require $privateDir . "/bootstrap.php";
require $privateDir . "/db.php";
require $privateDir . "/mail.php";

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

$error = "";
$notice = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require_csrf();
    $email = strtolower(trim($_POST["email"] ?? ""));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Enter a valid email address.";
    } else {
        $notice = "If an account with that email exists, a password reset link will be sent shortly.";
        $stmt = $pdo->prepare("SELECT id, email FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user) {
            $recent = $pdo->prepare("SELECT COUNT(*) FROM password_reset_tokens WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 60 SECOND)");
            $recent->execute([(int)$user["id"]]);
            if ((int)$recent->fetchColumn() === 0) {
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash("sha256", $token);
                $pdo->prepare("DELETE FROM password_reset_tokens WHERE user_id = ?")->execute([(int)$user["id"]]);
                $insert = $pdo->prepare("INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))");
                $insert->execute([(int)$user["id"], $tokenHash]);
                $appUrl = rtrim((string)($config["app_url"] ?? "https://todohub.great-site.net"), "/");
                $resetUrl = $appUrl . "/reset-password.php?token=" . rawurlencode($token);
                if (!todohub_send_reset_email($config, (string)$user["email"], $resetUrl)) {
                    $error = "Password reset email is not configured or could not be sent yet. Please contact the app owner.";
                    $notice = "";
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Forgot password · TodoHub</title><link rel="stylesheet" href="auth.css"></head>
<body><main class="card">
<h1>Reset your password</h1>
<p>Enter the email address for your TodoHub account. If it matches an account, we’ll email a one-time reset link that expires in one hour.</p>
<?php if ($error): ?><p class="error" role="alert"><?=htmlspecialchars($error, ENT_QUOTES, "UTF-8")?></p><?php endif ?>
<?php if ($notice): ?><p role="status"><?=htmlspecialchars($notice, ENT_QUOTES, "UTF-8")?></p><?php endif ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8")?>"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required><button>Send reset link</button></form>
<p><a href="login.php">Back to sign in</a></p>
</main></body></html>