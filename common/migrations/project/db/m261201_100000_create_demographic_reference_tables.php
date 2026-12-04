<?php

use yii\db\Migration;

class m261201_100000_create_demographic_reference_tables extends Migration
{
    private const TABLES = ['religion', 'education', 'occupation', 'nationality', 'income', 'disability'];
    private const ACTOR_COLUMNS = ['created_by', 'updated_by', 'deleted_by'];

    public function safeUp()
    {
        foreach (self::TABLES as $name) {
            $table = '{{%' . $name . '}}';

            $columns = [
                'id' => $this->primaryKey(),
                'title' => $this->string(200)->notNull(),
                'description' => $this->text()->null(),
            ];

            if ($name === 'income') {
                $columns['min_amount'] = $this->bigInteger()->notNull();
                $columns['max_amount'] = $this->bigInteger()->null();
            }

            $this->createTable($table, array_merge($columns, $this->auditColumns(), [
                'verlock' => $this->integer()->notNull()->defaultValue(0),
                'uuid' => $this->char(36)->notNull(),
            ]));

            $this->createIndex('ux_' . $name . '_uuid', $table, 'uuid', true);

            foreach (self::ACTOR_COLUMNS as $column) {
                $this->createIndex('idx_' . $name . '_' . $column, $table, $column);
                $this->addForeignKey(
                    'fk_' . $name . '_' . $column,
                    $table,
                    $column,
                    '{{%user}}',
                    'id',
                    'SET NULL',
                    'RESTRICT'
                );
            }
        }
    }

    public function safeDown()
    {
        foreach (array_reverse(self::TABLES) as $name) {
            $table = '{{%' . $name . '}}';

            foreach (array_reverse(self::ACTOR_COLUMNS) as $column) {
                $this->dropForeignKey('fk_' . $name . '_' . $column, $table);
            }

            $this->dropTable($table);
        }
    }

    private function auditColumns(): array
    {
        return [
            'created_at' => $this->dateTime()->notNull(),
            'created_by' => $this->integer()->null(),
            'updated_at' => $this->dateTime()->null(),
            'updated_by' => $this->integer()->null(),
            'is_deleted' => $this->boolean()->notNull()->defaultValue(false),
            'deleted_at' => $this->dateTime()->null(),
            'deleted_by' => $this->integer()->null(),
        ];
    }
}
