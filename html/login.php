<?php
declare(strict_types=1);
require __DIR__ . "/private-path.php";
$privateDir = todohub_private_dir();
require $privateDir . "/bootstrap.php";
require $privateDir . "/db.php";
if(!empty($_SESSION["user_id"])){header("Location: dashboard.php");exit;}
$error="";
if($_SERVER["REQUEST_METHOD"]==="POST"){
 require_csrf();$email=strtolower(trim($_POST["email"]??""));$password=$_POST["password"]??"";$stmt=$pdo->prepare("SELECT id,name,password_hash FROM users WHERE email=?");$stmt->execute([$email]);$user=$stmt->fetch();
 if($user&&password_verify($password,$user["password_hash"])){session_regenerate_id(true);$_SESSION["user_id"]=(int)$user["id"];$_SESSION["user_name"]=$user["name"];header("Location: dashboard.php");exit;}$error="Email or password was not recognised.";
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign in · TodoHub</title><link rel="stylesheet" href="auth.css?v=20261228-eye3"><script src="password-toggle.js?v=20261228-eye3" defer></script></head><body><main class="card"><h1>Welcome back</h1><p>Sign in to continue to your tasks.</p><?php if(isset($_GET["reset"])):?><p role="status">Your password has been changed. You can sign in now.</p><?php endif?><?php if($error):?><p class="error" role="alert"><?=htmlspecialchars($error,ENT_QUOTES,"UTF-8")?></p><?php endif?><form method="post"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars(csrf_token(),ENT_QUOTES,"UTF-8")?>"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required><label for="password">Password</label><div class="password-field"><input id="password" name="password" type="password" autocomplete="current-password" required><button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-pressed="false" aria-label="Show password"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle><path class="eye-slash" d="m3 3 18 18"></path></svg></button></div><button>Sign in</button></form><p><a href="forgot-password.php">Forgot password?</a></p><p>New to TodoHub? <a href="register.php">Create an account</a></p></main></body></html>