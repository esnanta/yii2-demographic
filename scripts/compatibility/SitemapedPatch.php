<?php

namespace project\compatibility;

use Composer\InstalledVersions;
use RuntimeException;

/**
 * PHP 8.4 compatibility patch for the locked Sitemaped 2.0.2 release.
 */
final class SitemapedPatch
{
    public static function apply(): void
    {
        $package = 'yii-starter-kit/sitemaped';
        $path = InstalledVersions::getInstallPath($package) . '/src/Sitemap.php';
        $source = file_get_contents($path);
        if ($source === false) {
            throw new RuntimeException('Cannot read Sitemaped source.');
        }

        $before = 'protected function appendElements(Element $element, \DOMNode $parentNode = null): void';
        $after = 'protected function appendElements(Element $element, ?\DOMNode $parentNode = null): void';

        if (substr_count($source, $after) === 1 && !str_contains($source, $before)) {
            return;
        }

        if (InstalledVersions::getVersion($package) !== '2.0.2.0'
            || InstalledVersions::getReference($package) !== '5c3c68c813c707b1ccfb3f54b0d8bb87429a0d03'
            || substr_count($source, $before) !== 1
            || str_contains($source, $after)) {
            throw new RuntimeException('Unexpected Sitemaped source; review the PHP 8.4 patch.');
        }

        $patched = str_replace($before, $after, $source);
        if (file_put_contents($path, $patched, LOCK_EX) !== strlen($patched)) {
            throw new RuntimeException('Cannot write Sitemaped compatibility patch.');
        }

        echo "Applied Sitemaped PHP 8.4 compatibility patch.\n";
    }
}
