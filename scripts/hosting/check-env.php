<?php

// Validate effective hosting configuration without exposing secrets.
if (PHP_VERSION_ID < 80400) { fwrite(STDERR, "PHP 8.4 or newer is required.\n"); exit(1); }
require dirname(__DIR__, 2) . "/vendor/autoload.php";
require dirname(__DIR__, 2) . "/common/env.php";
$expected = ["YII_ENV" => "prod", "YII_DEBUG" => "0", "LINK_ASSETS" => "0"];
foreach ($expected as $key => $value) {
    if ((string) env($key) !== $value) { fwrite(STDERR, "Invalid hosting setting: $key\n"); exit(1); }
}
$base = (string) env('FRONTEND_BASE_URL');
if (($base !== '' && !preg_match('~^/[A-Za-z0-9_-][A-Za-z0-9._-]*(?:/[A-Za-z0-9_-][A-Za-z0-9._-]*)*$~D', $base))
    || env('BACKEND_BASE_URL') !== $base . '/backend'
    || env('STORAGE_BASE_URL') !== $base . '/storage') {
    fwrite(STDERR, "Invalid hosting base URLs. Use an empty frontend base URL for a root domain, or a path without a trailing slash; append /backend and /storage for the other applications.\n");
    exit(1);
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
    str_contains((string) env('DB_DSN'), 'YOUR_DATABASE_NAME') || trim((string) env('DB_USERNAME')) === '' || (string) env('DB_PASSWORD') === '') {
    fwrite(STDERR, "Configure the actual hosting domain and database.\n");
    exit(1);
}

// Check the manually provisioned database before any Yii console command.
if ($allowPlaceholder) {
    $dsn = (string) env('DB_DSN');
    if (!preg_match('/(?:^mysql:|;)dbname=[^;]+(?:;|$)/', $dsn)) {
        fwrite(STDERR, "DB_DSN must specify the manually created database name.\n");
        exit(1);
    }
    try {
        $pdo = new PDO($dsn, (string) env('DB_USERNAME'), (string) env('DB_PASSWORD'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        if (!$pdo->query('SELECT DATABASE()')->fetchColumn()) {
            throw new RuntimeException('No database selected');
        }
        // Server version is advisory; connectivity and migrations remain authoritative.
        try {
            $version = (string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
            echo "Database server: ", $version, PHP_EOL;
            if (stripos($version, 'MariaDB') !== false
                || !preg_match('/^([0-9]+\\.[0-9]+(?:\\.[0-9]+)?)/', $version, $matches)
                || version_compare($matches[1], '8.4', '<')) {
                fwrite(STDERR, "Warning: MySQL 8.4+ is the reference database; compatibility with this server is not fully verified. Continuing.\n");
            }
        } catch (Throwable $e) {
            fwrite(STDERR, "Warning: Cannot determine database server version. Continuing.\n");
        }
    } catch (Throwable $e) {
        fwrite(STDERR, "Database connection failed. Create the database and user in the hosting panel, grant access, and check DB_DSN, DB_USERNAME and DB_PASSWORD in .env.\n");
        exit(1);
    }
    echo "Database connection verified.\n";
}
