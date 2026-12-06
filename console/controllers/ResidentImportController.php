<?php

namespace console\controllers;

use backend\components\ResidentImportBatch;
use yii\console\Controller;
use yii\console\ExitCode;

/** Remove expired private resident import files without accessing resident records. */
final class ResidentImportController extends Controller
{
    public function actionCleanup(): int
    {
        $removed = (new ResidentImportBatch())->cleanup();
        $this->stdout("Expired import directories removed: {$removed}\n");
        return ExitCode::OK;
    }
}
