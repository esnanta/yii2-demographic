<?php

namespace console\modules\generator;

use Yii;
use yii\base\Module as YiiModule;

/** Console-only entry point for the project's Yii Gii generators. */
class Module extends YiiModule
{
    public $defaultRoute = 'generator';

    public static function projectConfig(): array
    {
        return require Yii::getAlias('@console/config/generator.php');
    }
}
