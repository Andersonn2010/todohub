<?php
declare(strict_types=1);
function todohub_private_dir(): string {
    $candidates = [__DIR__ . "/../private", __DIR__ . "/private"];
    foreach ($candidates as $candidate) {
        if (is_file($candidate . "/bootstrap.php") && is_file($candidate . "/db.php")) return $candidate;
    }
    http_response_code(500);
    exit("TodoHub private settings are missing.");
}