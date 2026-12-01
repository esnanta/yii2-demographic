<?php

namespace console\components\generator;

use common\base\BaseActiveRecord;
use Yii;
use yii\base\InvalidConfigException;
use yii\gii\Generator;
use yii\helpers\Inflector;
use yii\helpers\StringHelper;

class CrudGenerator
{
    public function __construct(private array $settings)
    {
    }

    public function previewCrud(string $modelClass): array
    {
        $modelClass = ltrim($modelClass, '\\');
        if (!str_contains($modelClass, '\\')) {
            $modelClass = 'common\\models\\' . $modelClass;
        }

        $models = new ModelGenerator($this->settings);
        $allowed = array_map([$models, 'modelClass'], $models->listTables());
        if (!in_array($modelClass, $allowed, true) || !is_subclass_of($modelClass, BaseActiveRecord::class)) {
            throw new \InvalidArgumentException('Generate the configured demographic model first: ' . $modelClass);
        }

        $name = StringHelper::basename($modelClass);
        $config = array_merge($this->settings['crud'], [
            'modelClass' => $modelClass,
            'searchModelClass' => 'backend\\models\\search\\' . $name . 'Search',
            'controllerClass' => 'backend\\controllers\\' . $name . 'Controller',
            'viewPath' => '@backend/views/' . Inflector::camel2id($name),
        ]);
        $generator = Yii::createObject($config);
        if (!$generator instanceof Generator) {
            throw new InvalidConfigException('The CRUD generator must extend ' . Generator::class . '.');
        }
        if (!$generator->validate()) {
            throw new \RuntimeException(implode('; ', $generator->getFirstErrors()));
        }
        return $generator->generate();
    }
}
