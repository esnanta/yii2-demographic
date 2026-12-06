<?php

namespace console\components\generator;

use RuntimeException;
use Yii;
use yii\gii\CodeFile;

/** Preview the shared foundation without loading or modifying target classes. */
final class BaseGenerator
{
    private const FILES = [
        'behaviors/AuditBehavior.php',
        'behaviors/UuidBehavior.php',
        'base/BaseQuery.php',
        'base/BaseActiveRecord.php',
        'base/BaseController.php',
    ];

    public function preview(): array
    {
        $files = [];
        foreach (self::FILES as $relative) {
            $path = Yii::getAlias('@common') . '/' . $relative;
            self::assertSafeTarget($path);
            $content = file_get_contents(__DIR__ . '/_gii/base/templates/' . $relative);
            if ($content === false) {
                throw new RuntimeException('Unable to read foundation template: ' . $relative);
            }
            $files[] = new CodeFile($path, $content);
        }
        return $files;
    }

    /** Reject symlink components and non-regular targets before preview or write. */
    public static function assertSafeTarget(string $path): void
    {
        $directory = dirname($path);
        while (true) {
            if (is_link($directory) || (file_exists($directory) && !is_dir($directory))) {
                throw new RuntimeException('Unsafe foundation directory: ' . $directory);
            }
            $parent = dirname($directory);
            if ($parent === $directory) {
                break;
            }
            $directory = $parent;
        }
        if (is_link($path) || (file_exists($path) && !is_file($path))) {
            throw new RuntimeException('Unsafe foundation target: ' . $path);
        }
    }
}
