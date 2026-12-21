<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use console\modules\generator\_gii\model\Generator;
use console\modules\generator\components\ReferenceCrudGenerator;
use RuntimeException;
use Yii;
use yii\db\ColumnSchema;

class ConsoleModuleGeneratorDefaultsTest extends Unit
{
    protected function _before(): void
    {
        if (!class_exists(Generator::class)
            || !is_file(Yii::getAlias('@console/modules/generator/config/generator.php'))) {
            $this->markTestSkipped('The optional local console generator is not installed.');
        }
    }

    public function testBatchSelectionDefaultsToDiscoveryAndHonorsExplicitSelections(): void
    {
        $generator = new Generator();
        $tables = $generator->selectTables(null, null);

        $this->assertSame($generator->listTables(), $tables);
        $this->assertContains('district', $tables);
        foreach (['user', 'article', 'rbac_auth_item', 'widget_menu'] as $excluded) {
            $this->assertNotContains($excluded, $tables);
        }
        $this->assertSame(['district'], $generator->selectTables(null, 'district'));
    }

    public function testAutomaticCrudBatchReportsTablesWithoutModels(): void
    {
        $generator = new Generator(['modelNamespace' => 'tests\\generatorMissingModels']);
        $messages = [];
        $report = static function (string $message) use (&$messages): void {
            $messages[] = $message;
        };

        foreach (['master', 'transaction'] as $mode) {
            $messages = [];
            $groups = (new ReferenceCrudGenerator())->renderBackend($generator, null, $mode, $report);

            $this->assertSame([], $groups);
            $this->assertContains(
                'Skipping table district. Generate and review the District model first.',
                $messages
            );
        }
    }

    public function testMasterCrudRejectsAnExplicitEmptyTableSelection(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Select at least one table.');

        (new ReferenceCrudGenerator())->renderBackend(new Generator(), '', 'master');
    }

    public function testMasterCrudRejectsAnUnknownSchemaTable(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Unknown, ineligible, or ambiguous table selection: 'missing_master_table_for_test'.");

        (new ReferenceCrudGenerator())->renderBackend(new Generator(), 'missing_master_table_for_test', 'master');
    }

    public function testMasterCrudRendersSchemaFieldsAndKeepsTechnicalExclusions(): void
    {
        $groups = (new ReferenceCrudGenerator())->renderBackend(
            new Generator(),
            'district',
            'master'
        );

        $form = $groups['Backend CRUD District'][Yii::getAlias('@backend/views/district/_form.php')];
        $this->assertStringContainsString("field(\$model, 'regency_id')", $form);
        foreach (['id', 'created_at', 'is_deleted', 'uuid', 'verlock'] as $column) {
            $this->assertStringNotContainsString("field(\$model, '$column')", $form);
        }
        $this->assertStringContainsString("Html::hiddenInput('verlock'", $form);
    }

    public function testScalarDefaultsSurviveRepeatedValues(): void
    {
        $schema = Yii::$app->db->getTableSchema('{{%resident}}', true);
        $this->assertNotNull($schema, 'Apply the project migrations to the dedicated test database.');
        $this->assertArrayHasKey('domicile_status', $schema->columns);
        $schema = clone $schema;
        $column = new ColumnSchema();
        $column->name = 'synthetic_label';
        $column->type = 'string';
        $column->phpType = 'string';
        $column->size = 50;
        $column->allowNull = false;
        $column->defaultValue = "O'Reilly";
        $schema->columns[$column->name] = $column;

        $rules = (new Generator())->generateRules($schema);

        $this->assertContains("[['life_status'], 'default', 'value' => 1]", $rules);
        $this->assertContains("[['domicile_status'], 'default', 'value' => 1]", $rules);
        $this->assertContains("[['synthetic_label'], 'default', 'value' => 'O\\'Reilly']", $rules);
        $defaults = implode("\n", array_filter($rules, static fn (string $rule): bool => str_contains($rule, "'default'")));
        $this->assertStringContainsString("'birth_place'", $defaults);
        $this->assertStringNotContainsString("'is_deleted'", $defaults);
        $this->assertStringNotContainsString("'verlock'", $defaults);
    }

    public function testInternalDefaultsDoNotHideBusinessDefaults(): void
    {
        $schema = Yii::$app->db->getTableSchema('{{%resident_move_in_detail}}', true);
        $this->assertNotNull($schema, 'Apply the project migrations to the dedicated test database.');
        $rules = (new Generator())->generateRules($schema);

        $this->assertContains("[['is_new_resident'], 'default', 'value' => 0]", $rules);
        $defaults = implode("\n", array_filter($rules, static fn (string $rule): bool => str_contains($rule, "'default'")));
        $this->assertStringNotContainsString("'is_deleted'", $defaults);
        $this->assertStringNotContainsString("'verlock'", $defaults);
    }
}
