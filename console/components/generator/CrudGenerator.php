<?php

namespace console\components\generator;

use common\base\BaseActiveRecord;
use InvalidArgumentException;
use RuntimeException;
use Yii;
use yii\base\InvalidConfigException;
use yii\gii\CodeFile;
use yii\gii\Generator;
use yii\helpers\Inflector;
use yii\helpers\StringHelper;

readonly class CrudGenerator
{
    public function __construct(private array $settings)
    {
    }

    /**
     * @throws InvalidConfigException
     */
    public function previewCrud(string $modelClass, bool $searchOnly = false): array
    {
        $modelClass = ltrim($modelClass, '\\');
        if (!str_contains($modelClass, '\\')) {
            $modelClass = 'common\\models\\' . $modelClass;
        }

        $models = new ModelGenerator($this->settings);
        $allowed = array_map([$models, 'modelClass'], $models->listTables());
        if (!in_array($modelClass, $allowed, true) || !is_subclass_of($modelClass, BaseActiveRecord::class)) {
            throw new InvalidArgumentException('Generate the configured demographic model first: ' . $modelClass);
        }

        $masterClasses = array_map([$models, 'modelClass'], $models->listTables('master'));
        $name = StringHelper::basename($modelClass);
        $config = array_merge($this->settings['crud'], [
            'modelClass' => $modelClass,
            'showAuditFields' => in_array($modelClass, $masterClasses, true),
            'searchModelClass' => 'backend\\models\\search\\' . $name . 'Search',
            'controllerClass' => 'backend\\controllers\\' . $name . 'Controller',
            'viewPath' => '@backend/views/' . Inflector::camel2id($name),
        ]);
        /** @var Generator $generator */
        $generator = Yii::createObject($config);
        if (!$generator->validate()) {
            throw new RuntimeException(implode('; ', $generator->getFirstErrors()));
        }
        if ($searchOnly) {
            $path = Yii::getAlias('@' . str_replace('\\', '/', $generator->searchModelClass) . '.php');
            return [new CodeFile($path, $generator->render('search.php'))];
        }
        $base = ltrim((string) $generator->baseControllerClass, '\\');
        if (in_array($base, ['', 'yii\\web\\Controller', 'Controller'], true)) {
            $base = 'common\\base\\BaseController';
        }
        if (!is_a($base, \common\base\BaseController::class, true)) {
            throw new RuntimeException('CRUD base controller must extend common\\base\\BaseController and provide its notification and access contracts: ' . $base);
        }
        return $generator->generate();
    }
}
