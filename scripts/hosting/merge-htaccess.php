<?php

// Preserve hosting-managed directives and replace only known application routing.
[$script, $template, $destination, $scope, $output] = $argv;
$source = file_get_contents($template);
$existing = is_file($destination) ? file_get_contents($destination) : '';
if ($source === false || $existing === false) {
    fwrite(STDERR, "Cannot read Apache configuration.\n");
    exit(1);
}
$source = rtrim($source);
$existing = str_replace("\r\n", "\n", $existing);
$begin = '# BEGIN Yii2 Demographic managed routing';
$end = '# END Yii2 Demographic managed routing';
$legacyGuard = '<FilesMatch "(?i)^error_log$">' . "\n    Require all denied\n</FilesMatch>";
$guard = '<FilesMatch "(?i)^(?:error_log|php\.ini|\.user\.ini)$">' . "\n    Require all denied\n</FilesMatch>";

if (str_contains($existing, $begin) || str_contains($existing, $end)) {
    $pattern = '~^' . preg_quote($begin, '~') . '$.*?^' . preg_quote($end, '~') . '$\R?~ms';
    if (substr_count($existing, $begin) !== 1 || substr_count($existing, $end) !== 1
        || preg_match($pattern, $existing) !== 1) {
        fwrite(STDERR, "Invalid managed Apache configuration: $destination\n");
        exit(1);
    }
    $existing = preg_replace($pattern, '', $existing, 1);
} elseif (str_contains($existing, $source)) {
    $existing = str_replace($source, '', $existing);
    if ($scope === 'root') {
        $existing = str_replace($legacyGuard, '', $existing);
    }
}

// Do not silently remove unknown routing.
if (preg_match('/^\s*Rewrite(?:Rule|Cond)\b/im', $existing)) {
    fwrite(STDERR, "Review existing rewrite rules before deployment: $destination\n");
    exit(1);
}

$managed = $source;
if ($scope === 'root') {
    // Allow certificate challenges without application routing.
    $managed = str_replace('RewriteEngine On', "RewriteEngine On\nRewriteRule ^\\.well-known/ - [L]", $managed);
}
$managed .= "\n\n" . $guard;
$result = $begin . "\n" . $managed . "\n" . $end . "\n";
if (trim($existing) !== '') {
    $result .= "\n" . trim($existing) . "\n";
}
if (file_put_contents($output, $result) !== strlen($result)) {
    fwrite(STDERR, "Cannot stage Apache configuration.\n");
    exit(1);
}
