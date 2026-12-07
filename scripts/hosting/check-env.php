<?php

// Validate effective hosting configuration without exposing secrets.
if (PHP_VERSION_ID < 80400) { fwrite(STDERR, "PHP 8.4 or newer is required.\n"); exit(1); }
require dirname(__DIR__, 2) . "/vendor/autoload.php";
require dirname(__DIR__, 2) . "/common/env.php";
$expected = ["YII_ENV" => "prod", "YII_DEBUG" => "0", "LINK_ASSETS" => "0",
    "FRONTEND_BASE_URL" => "/demographic", "BACKEND_BASE_URL" => "/demographic/backend",
    "STORAGE_BASE_URL" => "/demographic/storage"];
foreach ($expected as $key => $value) {
    if ((string) env($key) !== $value) { fwrite(STDERR, "Invalid hosting setting: $key\n"); exit(1); }
}
$host = (string) env("FRONTEND_HOST_INFO");
$parts = parse_url($host);
if (!$parts || ($parts["scheme"] ?? "") !== "https" || empty($parts["host"]) ||
    isset($parts["path"]) || isset($parts["query"]) || isset($parts["fragment"]) ||
    isset($parts["user"]) || isset($parts["pass"]) ||
    env("BACKEND_HOST_INFO") !== $host || env("STORAGE_HOST_INFO") !== $host) {
    fwrite(STDERR, "Configure the same HTTPS host without a path for frontend, backend and storage.\n"); exit(1);
}
$allowPlaceholder = ($argv[1] ?? '') === 'install';
foreach (["FRONTEND_COOKIE_VALIDATION_KEY", "BACKEND_COOKIE_VALIDATION_KEY", "GLIDE_SIGN_KEY"] as $key) {
    $value = (string) env($key);
    if ($value === "" || (!$allowPlaceholder && $value === "<generated_key>")) { fwrite(STDERR, "Missing generated key: $key\n"); exit(1); }
}

if ($host === 'https://example.com' || !str_starts_with((string) env('DB_DSN'), 'mysql:') ||
    str_contains((string) env('DB_DSN'), 'YOUR_DATABASE_NAME') || trim((string) env('DB_USERNAME')) === '') {
    fwrite(STDERR, "Configure the actual hosting domain and database.\n");
    exit(1);
}
