<?php
declare(strict_types=1);
$configFile = __DIR__ . "/config.php";
if (!is_file($configFile)) { http_response_code(500); exit("Copy private/config.example.php to private/config.php and add your local database details."); }
$config = require $configFile;
$dsn = "mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4";
$pdo = new PDO($dsn, $config["db_user"], $config["db_pass"], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);