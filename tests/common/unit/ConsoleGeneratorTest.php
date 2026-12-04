<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use console\components\generator\CrudGenerator;
use console\components\generator\ModelGenerator;
use Yii;

class ConsoleGeneratorTest extends Unit
{
    public function testProjectModelAndSearchPreviewsPreserveCustomFiles(): void
    {
        $settings = require Yii::getAlias('@console/components/generator/config/config.php');
        $models = new ModelGenerator($settings);
        $crud = new CrudGenerator($settings);
        $tables = $models->listTables();
        $this->assertCount(16, $tables);
        foreach ($tables as $table) {
            $class = $models->modelClass($table);
            $name = \yii\helpers\StringHelper::basename($class);
            $basePath = Yii::getAlias('@common/models/base/' . $name . '.php');
            $searchPath = Yii::getAlias('@backend/models/search/' . $name . 'Search.php');
            $protected = [
                Yii::getAlias('@common/models/' . $name . '.php'),
                Yii::getAlias('@common/models/query/' . $name . 'Query.php'),
                $searchPath,
            ];
            $before = [];
            foreach (array_merge([$basePath], $protected) as $path) {
                $this->assertFileExists($path);
                $before[$path] = hash_file('sha256', $path);
            }

            $files = $models->previewTable($table);
            $this->assertCount(1, $files, $table);
            $this->assertSame($basePath, $files[0]->path);
            $this->assertStringContainsString('@property int $verlock', $files[0]->content);
            $this->assertStringContainsString('class ' . $name . ' extends BaseActiveRecord', $files[0]->content);
            // Preserve existing relation names and definitions while refreshing schema metadata.
            $pattern = '/public function get\w+\(\): ActiveQuery\s*\{\s*return [^;]+;/';
            preg_match_all($pattern, file_get_contents($basePath), $existingRelations);
            preg_match_all($pattern, $files[0]->content, $generatedRelations);
            $this->assertNotEmpty($existingRelations[0], $table);
            $this->assertSame($existingRelations[0], $generatedRelations[0], $table);
            $rulesStart = strpos($files[0]->content, 'public function rules()');
            $labelsStart = strpos($files[0]->content, 'public function attributeLabels()');
            $this->assertNotFalse($rulesStart);
            $this->assertNotFalse($labelsStart);
            $this->assertStringNotContainsString('verlock', substr($files[0]->content, $rulesStart, $labelsStart - $rulesStart));

            $search = $crud->previewCrud($class, true);
            $this->assertCount(1, $search);
            $this->assertSame($searchPath, $search[0]->path);
            $this->assertStringNotContainsString('verlock', $search[0]->content);
            $full = $crud->previewCrud($class);
            $matching = array_values(array_filter($full, static fn ($file) => $file->path === $searchPath));
            $this->assertCount(1, $matching);
            $this->assertSame($matching[0]->content, $search[0]->content);

            foreach ($before as $path => $hash) {
                $this->assertSame($hash, hash_file('sha256', $path));
            }
        }
    }
}
