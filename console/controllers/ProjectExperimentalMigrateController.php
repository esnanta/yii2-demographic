<?php

namespace console\controllers;

use yii\console\controllers\MigrateController;
use yii\console\Exception;

/**
 * Runs disposable experimental data migrations without exposing schema reset actions.
 */
class ProjectExperimentalMigrateController extends MigrateController
{
    private const ALLOWED_ACTIONS = ['up', 'down', 'history', 'new'];
    private const FIXED_OPTIONS = ['migrationPath', 'migrationNamespaces', 'migrationTable', 'db'];

    public function options($actionID)
    {
        return array_values(array_diff(parent::options($actionID), self::FIXED_OPTIONS));
    }

    public function optionAliases()
    {
        return array_diff(parent::optionAliases(), self::FIXED_OPTIONS);
    }

    public function beforeAction($action)
    {
        if (!YII_ENV_DEV && !YII_ENV_TEST) {
            throw new Exception('Experimental migrations are available only in dev or test environments.');
        }

        if (!in_array($action->id, self::ALLOWED_ACTIONS, true)) {
            throw new Exception('Only up, down, history and new are allowed for experimental migrations.');
        }

        return parent::beforeAction($action);
    }
}
