<?php

// Run in a fresh PHP process: already loaded project classes must not mask missing generated classes.
require dirname(__DIR__) . '/_bootstrap.php';

use console\components\generator\CrudGenerator;
use console\controllers\GeneratorController;
use PHPUnit\Framework\Assert;
use yii\console\ExitCode;
use yii\helpers\FileHelper;

$root = sys_get_temp_dir() . '/gii-clean-target-' . bin2hex(random_bytes(12));
Assert::assertTrue(mkdir($root, 0700));
try {
    foreach (['common/models/query', 'backend/controllers', 'backend/models/search', 'backend/views'] as $directory) {
        FileHelper::createDirectory($root . '/' . $directory);
    }
    Yii::setAlias('@common', $root . '/common');
    Yii::setAlias('@backend', $root . '/backend');
    $controller = new class('generator', Yii::$app) extends GeneratorController {
        public int $prompts = 0;
        public function confirm($message, $default = false)
        {
            ++$this->prompts;
            return true;
        }
    };
    $controller->interactive = true;
    $controller->dryRun = true;
    Assert::assertSame(ExitCode::OK, $controller->actionModel('religion'));
    Assert::assertFileDoesNotExist($root . '/common/base/BaseController.php');
    Assert::assertFileDoesNotExist($root . '/common/models/Religion.php');
    Assert::assertSame(0, $controller->prompts);

    $controller->dryRun = false;
    Assert::assertSame(ExitCode::OK, $controller->actionModel('religion'));
    $classes = [
        'common\behaviors\AuditBehavior', 'common\behaviors\UuidBehavior',
        'common\base\BaseActiveRecord', 'common\base\BaseQuery', 'common\base\BaseController',
        'common\models\base\Religion', 'common\models\Religion', 'common\models\query\ReligionQuery',
        'backend\models\search\ReligionSearch',
    ];
    foreach ($classes as $class) {
        $path = $root . '/' . str_replace('\\', '/', $class) . '.php';
        Assert::assertFileExists($path);
        Assert::assertTrue(class_exists($class), $class);
        Assert::assertSame($path, (new ReflectionClass($class))->getFileName(), $class);
    }
    $model = new \common\models\Religion();
    Assert::assertInstanceOf(\common\base\BaseActiveRecord::class, $model);
    Assert::assertInstanceOf(\common\base\BaseQuery::class, $model::find());
    Assert::assertSame('verlock', $model->optimisticLock());
    Assert::assertNotContains('verlock', $model->safeAttributes());

    $controller->modelClass = 'Religion';
    $controller->dryRun = true;
    Assert::assertSame(ExitCode::OK, $controller->actionCrud());
    Assert::assertFileDoesNotExist($root . '/backend/controllers/ReligionController.php');
    $controller->dryRun = false;
    Assert::assertSame(ExitCode::OK, $controller->actionCrud());
    $path = $root . '/backend/controllers/ReligionController.php';
    Assert::assertFileExists($path);
    Assert::assertTrue(is_subclass_of(\backend\controllers\ReligionController::class, \common\base\BaseController::class));
    Assert::assertSame($path, (new ReflectionClass(\backend\controllers\ReligionController::class))->getFileName());
    Assert::assertSame(3, substr_count(file_get_contents($path), '$this->flashSuccess('));
    foreach (['_form', '_search', 'create', 'index', 'update', 'view'] as $view) {
        Assert::assertFileExists($root . '/backend/views/religion/' . $view . '.php');
    }

    $snapshot = static function () use ($root): array {
        $hashes = [];
        foreach (FileHelper::findFiles($root, ['only' => ['*.php']]) as $file) {
            token_get_all(file_get_contents($file), TOKEN_PARSE);
            $hashes[$file] = hash_file('sha256', $file);
        }
        ksort($hashes);
        return $hashes;
    };
    Assert::assertCount(16, $snapshot());
    $before = $snapshot();
    $prompts = $controller->prompts;
    Assert::assertSame(ExitCode::OK, $controller->actionModel('religion'));
    Assert::assertSame(ExitCode::OK, $controller->actionCrud());
    Assert::assertSame($before, $snapshot());
    Assert::assertSame($prompts, $controller->prompts);

    foreach (['common/base/BaseController.php', 'common/models/Religion.php',
        'common/models/query/ReligionQuery.php', 'backend/models/search/ReligionSearch.php',
        'backend/controllers/ReligionController.php'] as $relative) {
        file_put_contents($root . '/' . $relative, "\n// Target-owned customization.\n", FILE_APPEND);
    }
    $before = $snapshot();
    Assert::assertSame(ExitCode::OK, $controller->actionModel('religion'));
    Assert::assertSame(ExitCode::OK, $controller->actionCrud());
    Assert::assertSame($before, $snapshot());

    $settings = require Yii::getAlias('@console/components/generator/config/config.php');
    $custom = $root . '/backend/controllers/CustomBaseController.php';
    file_put_contents($custom, '<?php namespace backend\controllers; class CustomBaseController extends \common\base\BaseController {}');
    $settings['crud']['baseControllerClass'] = 'backend\controllers\CustomBaseController';
    $files = (new CrudGenerator($settings))->previewCrud('Religion');
    $generated = array_values(array_filter($files, static fn ($file) => $file->path === $path));
    Assert::assertCount(1, $generated);
    Assert::assertStringContainsString('extends CustomBaseController', $generated[0]->content);
    Assert::assertStringContainsString('$this->flashSuccess(', $generated[0]->content);
    file_put_contents($root . '/backend/controllers/IncompatibleBaseController.php',
        '<?php namespace backend\controllers; class IncompatibleBaseController extends \yii\web\Controller {}');
    $settings['crud']['baseControllerClass'] = 'backend\controllers\IncompatibleBaseController';
    $before = $snapshot();
    try {
        (new CrudGenerator($settings))->previewCrud('Religion');
        Assert::fail('Incompatible base controller was accepted.');
    } catch (RuntimeException $exception) {
        Assert::assertStringContainsString('CRUD base controller must extend', $exception->getMessage());
    }
    Assert::assertSame($before, $snapshot());
    echo "Clean target generation, preservation and custom base compatibility passed.\n";
} finally {
    FileHelper::removeDirectory($root);
}
