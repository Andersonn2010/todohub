<?php
declare(strict_types=1);
require __DIR__ . "/private-path.php";
$privateDir = todohub_private_dir();
require $privateDir . "/bootstrap.php";
if ($_SERVER["REQUEST_METHOD"] !== "POST") { http_response_code(405); exit("Method not allowed."); }
require_csrf(); $_SESSION=[];
if (ini_get("session.use_cookies")) { $p=session_get_cookie_params(); setcookie(session_name(),"",time()-42000,$p["path"],$p["domain"],$p["secure"],$p["httponly"]); }
session_destroy(); header("Location: login.php");