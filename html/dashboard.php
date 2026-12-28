<?php
declare(strict_types=1);
require __DIR__ . "/private-path.php";
$privateDir = todohub_private_dir();
require $privateDir . "/bootstrap.php";
if (empty($_SESSION["user_id"])) { header("Location: login.php"); exit; }
header("Cache-Control: no-store, private");
header("X-Content-Type-Options: nosniff");
$account = json_encode(["userId"=>(int)$_SESSION["user_id"], "name"=>$_SESSION["user_name"]??"", "csrfToken"=>csrf_token()], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
$html = file_get_contents(__DIR__ . "/lesson-26-todo-app.html");
$banner = '<div style="padding:8px 16px;background:#e8f5e9;display:flex;justify-content:flex-end;gap:12px;align-items:center;font:14px Arial,sans-serif"><span>Signed in as ' . htmlspecialchars($_SESSION["user_name"]??"TodoHub user", ENT_QUOTES, "UTF-8") . '</span><form method="post" action="logout.php" style="margin:0"><input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8") . '"><button style="border:0;background:#2563eb;color:#fff;padding:7px 12px;border-radius:6px;cursor:pointer">Sign out</button></form></div>';
$html = str_replace("<head>", "<head><script>window.todoHubAccount=$account;</script>", $html);
$html = str_replace("<body>", "<body>" . $banner, $html);
echo $html;