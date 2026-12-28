<?php
declare(strict_types=1);
$isHttps = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
session_set_cookie_params(["lifetime"=>0,"path"=>"/","secure"=>$isHttps,"httponly"=>true,"samesite"=>"Lax"]);
session_start();
function csrf_token(): string { if (empty($_SESSION["csrf_token"])) $_SESSION["csrf_token"] = bin2hex(random_bytes(32)); return $_SESSION["csrf_token"]; }
function require_csrf(): void { $sent=$_SERVER["HTTP_X_CSRF_TOKEN"]??$_POST["csrf_token"]??""; if(!is_string($sent)||!hash_equals(csrf_token(),$sent)){http_response_code(403);exit("Invalid security token.");} }
function require_user(): int { if(empty($_SESSION["user_id"])){http_response_code(401);exit("Please sign in.");} return (int)$_SESSION["user_id"]; }
function json_response(array $data,int $status=200): never { http_response_code($status);header("Content-Type: application/json; charset=utf-8");header("Cache-Control: no-store");echo json_encode($data);exit; }