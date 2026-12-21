<?php

namespace console\modules\generator\components;

use console\modules\generator\Module;
use RuntimeException;
use Yii;

/** Check the existing project-owned foundation without replacing it. */
final class BaseGenerator
{
    public function preview(): array
    {
        $files = [];
        $contract = Module::projectConfig()['persistenceContract'] ?? [];
        foreach ($contract['foundationFiles'] ?? [] as $relative) {
            $path = Yii::getAlias($relative);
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
