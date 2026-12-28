<?php
declare(strict_types=1);
$path = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH) ?: "/";
if ($path === "/") { require __DIR__ . "/index.php"; return true; }
if ($path === "/lesson-26-todo-app.html") { require __DIR__ . "/dashboard.php"; return true; }
$file = realpath(__DIR__ . $path);
$root = realpath(__DIR__);
if ($file !== false && $root !== false && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && is_file($file)) return false;
http_response_code(404);
echo "Not found.";
return true;