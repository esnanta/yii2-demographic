<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use console\modules\generator\_gii\model\Generator;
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
