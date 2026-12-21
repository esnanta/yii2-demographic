<?php

namespace console\modules\generator\components;

use RuntimeException;
use Yii;

/** Check the existing project-owned foundation without replacing it. */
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
        $root = Yii::getAlias('@common');
        foreach (self::FILES as $relative) {
            $path = "$root/$relative";
            if (!is_file($path)) {
                throw new RuntimeException("Missing project foundation $relative. Restore it before generation.");
            }
            $content = file_get_contents($path);
            if ($content === false) {
                throw new RuntimeException("Cannot read foundation template $relative.");
            }
            $files[$path] = $content;
        }
        return $files;
    }
}
