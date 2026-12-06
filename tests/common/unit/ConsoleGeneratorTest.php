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
            $viewPath = Yii::getAlias('@backend/views/' . \yii\helpers\Inflector::camel2id($name));
            $protected[] = Yii::getAlias('@backend/controllers/' . $name . 'Controller.php');
            foreach (glob($viewPath . '/*.php') as $path) {
                $protected[] = $path;
            }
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
            $rendered = [];
            foreach ($full as $file) {
                $rendered[basename($file->path)] = $file->content;
                $this->assertSame('', (string) $this->syntaxError($file->content), $file->path);
            }
            $modelLabel = \yii\helpers\Inflector::camel2words($name);
            $translations = require Yii::getAlias('@common/messages/id/backend.php');
            $this->assertNotEmpty($translations[$modelLabel] ?? null, $modelLabel);
            foreach (['index.php', 'create.php', 'update.php'] as $page) {
                $this->assertStringContainsString(
                    "'modelClass' => Yii::t('backend', " . var_export($modelLabel, true) . ")",
                    $rendered[$page],
                    $table . ': ' . $page
                );
            }
            foreach ([$rendered['view.php'], file_get_contents($viewPath . '/view.php')] as $detail) {
                $this->assertStringContainsString('table-layout: fixed; white-space: normal; overflow-wrap: anywhere;', $detail);
                $this->assertStringContainsString('<div class="card-body">', $detail);
            }
            foreach ([$rendered['index.php'], file_get_contents($viewPath . '/index.php')] as $listing) {
                $this->assertStringContainsString("'w-100', 'text-wrap', 'text-break'", $listing);
                $this->assertStringContainsString('table-layout: fixed;', $listing);
                $this->assertStringNotContainsString('grid-wrap', $listing);
                $this->assertStringNotContainsString('text-nowrap', $listing);
                $this->assertStringNotContainsString('table-responsive', $listing);
                $this->assertStringNotContainsString('table-layout: auto;', $listing);
                $this->assertStringNotContainsString('min-width:', $listing);
                $this->assertStringNotContainsString('white-space: nowrap', $listing);
            }
            $controller = $rendered[$name . 'Controller.php'];
            $this->assertSame(3, substr_count($controller, '$this->flashSuccess('));
            foreach (['saved', 'updated', 'deleted'] as $operation) {
                $message = 'Data ' . $operation . ' successfully.';
                $this->assertNotEmpty($translations[$message] ?? null);
                $this->assertStringContainsString(
                    "\$this->flashSuccess(Yii::t('backend', " . var_export($message, true) . "));",
                    $controller
                );
            }
            $existingController = file_get_contents(Yii::getAlias('@backend/controllers/' . $name . 'Controller.php'));
            foreach (['saved', 'updated', 'deleted', 'restored'] as $operation) {
                $message = 'Data ' . $operation . ' successfully.';
                $this->assertSame(1, substr_count(
                    $existingController,
                    "\$this->flashSuccess(Yii::t('backend', " . var_export($message, true) . "));"
                ), $name . ': ' . $operation);
            }
            $this->assertStringNotContainsString("setFlash('success'", $existingController);
            // Full CRUD previews must preserve all existing application-owned files.
            foreach ($full as $file) {
                $this->assertArrayHasKey($file->path, $before);
            }
            $this->assertSame(2, substr_count($controller, 'requireExpectedVersion($model,'));
            $this->assertSame(2, substr_count($controller, "select('verlock')->scalar()"));
            $this->assertStringNotContainsString("->field(\$model, 'verlock')", $rendered['_form.php']);
            $this->assertSame(1, substr_count($rendered['_form.php'], 'verlock'));
            $this->assertSame(2, substr_count($rendered['index.php'], 'verlock'));
            $this->assertSame(2, substr_count($rendered['view.php'], 'verlock'));
            $this->assertStringContainsString('requireExpectedVersion($model,', $controller);
            $this->assertStringContainsString('catch (StaleObjectException', $controller);
            $this->assertStringNotContainsString('function requireExpectedVersion(', $controller);
            $this->assertStringNotContainsString('NumberValidator', $controller);
            $this->assertStringContainsString("select('verlock')->scalar()", $controller);
            $this->assertStringContainsString("Html::activeHiddenInput(\$model, 'verlock')", $rendered['_form.php']);
            $this->assertStringContainsString('if (!$model->isNewRecord)', $rendered['_form.php']);
            $this->assertStringContainsString("'data-params' => ['verlock' => \$model->verlock]", $rendered['index.php']);
            $this->assertStringContainsString("'params' => ['verlock' => \$model->verlock]", $rendered['view.php']);
            $this->assertStringNotContainsString('verlock', $rendered['_search.php']);

            foreach ($before as $path => $hash) {
                $this->assertSame($hash, hash_file('sha256', $path));
            }
        }
    }

    public function testSharedSchemaContractRejectsIncompatibleTables(): void
    {
        $db = Yii::$app->db;
        $table = $db->tablePrefix . 'religion';
        $schema = $db->getTableSchema($table, true);
        $check = [\console\components\generator\_gii\model\Generator::class, 'assertCompatibleSchema'];
        $check($schema, $table);
        $this->assertNotNull($schema);
        foreach (['uuid', 'verlock', 'is_deleted', 'created_by'] as $column) {
            $invalid = clone $schema;
            unset($invalid->columns[$column]);
            try {
                $check($invalid, $table);
                $this->fail('Missing column was accepted: ' . $column);
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString($column, $exception->getMessage());
            }
        }
        $invalid = clone $schema;
        $invalid->primaryKey = ['id', 'uuid'];
        try {
            $check($invalid, $table);
            $this->fail('Composite primary key was accepted.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('primary key', $exception->getMessage());
        }
    }

    /** Parse generated PHP without executing it or writing application files. */
    private function syntaxError(string $content): ?string
    {
        try {
            token_get_all($content, TOKEN_PARSE);
            return null;
        } catch (\ParseError $e) {
            return $e->getMessage();
        }
    }
}
