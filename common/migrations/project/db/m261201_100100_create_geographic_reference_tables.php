<?php

use yii\db\Migration;

class m261201_100100_create_geographic_reference_tables extends Migration
{
    private const TABLES = [
        'province' => null,
        'regency' => 'province',
        'district' => 'regency',
        'village' => 'district',
    ];
    private const ACTOR_COLUMNS = ['created_by', 'updated_by', 'deleted_by'];

    public function safeUp()
    {
        foreach (self::TABLES as $name => $parent) {
            $table = '{{%' . $name . '}}';
            $columns = [
                'id' => $this->primaryKey(),
                'title' => $this->string(200)->notNull(),
                'description' => $this->text()->null(),
            ];

            if ($parent !== null) {
                $columns[$parent . '_id'] = $this->integer()->notNull();
            }

            $this->createTable($table, array_merge($columns, $this->auditColumns(), [
                'verlock' => $this->integer()->notNull()->defaultValue(0),
                'uuid' => $this->char(36)->notNull(),
            ]));

            $this->createIndex('ux_' . $name . '_uuid', $table, 'uuid', true);

            if ($parent !== null) {
                $column = $parent . '_id';
                $this->createIndex('idx_' . $name . '_' . $column, $table, $column);
                $this->addForeignKey(
                    'fk_' . $name . '_' . $column,
                    $table,
                    $column,
                    '{{%' . $parent . '}}',
                    'id',
                    'RESTRICT',
                    'RESTRICT'
                );
            }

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
        foreach (array_reverse(self::TABLES, true) as $name => $parent) {
            $table = '{{%' . $name . '}}';

            foreach (array_reverse(self::ACTOR_COLUMNS) as $column) {
                $this->dropForeignKey('fk_' . $name . '_' . $column, $table);
            }

            if ($parent !== null) {
                $this->dropForeignKey('fk_' . $name . '_' . $parent . '_id', $table);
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
