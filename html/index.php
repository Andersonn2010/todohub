<?php
require __DIR__ . "/private-path.php";
$privateDir = todohub_private_dir();
require $privateDir . "/bootstrap.php";
header("Location: " . (!empty($_SESSION["user_id"]) ? "dashboard.php" : "login.php")); exit;