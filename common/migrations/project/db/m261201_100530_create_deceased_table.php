<?php

use yii\db\Migration;

class m261201_100530_create_deceased_table extends Migration
{
    private const REFERENCES = [
        'resident_id' => 'resident',
    ];
    private const ACTOR_COLUMNS = ['created_by', 'updated_by', 'deleted_by'];

    public function safeUp()
    {
        $table = '{{%deceased}}';

        $this->createTable($table, array_merge([
            'id' => $this->primaryKey(),
            'resident_id' => $this->integer()->notNull(),
            'death_date' => $this->date()->notNull(),
            'burial_date' => $this->date()->null(),
            'burial_place' => $this->string(200)->null(),
            'notes' => $this->text()->null(),
        ], $this->auditColumns(), [
            'verlock' => $this->integer()->notNull()->defaultValue(0),
            'uuid' => $this->char(36)->notNull(),
        ]));

        $this->createIndex('ux_deceased_uuid', $table, 'uuid', true);
        $this->createIndex('ux_deceased_resident_id', $table, 'resident_id', true);

        foreach (self::REFERENCES as $column => $reference) {
            $this->addForeignKey(
                'fk_deceased_' . $column,
                $table,
                $column,
                '{{%' . $reference . '}}',
                'id',
                'RESTRICT',
                'RESTRICT'
            );
        }

        foreach (self::ACTOR_COLUMNS as $column) {
            $this->createIndex('idx_deceased_' . $column, $table, $column);
            $this->addForeignKey(
                'fk_deceased_' . $column,
                $table,
                $column,
                '{{%user}}',
                'id',
                'SET NULL',
                'RESTRICT'
            );
        }
    }

    public function safeDown()
    {
        $table = '{{%deceased}}';

        foreach (array_reverse(self::ACTOR_COLUMNS) as $column) {
            $this->dropForeignKey('fk_deceased_' . $column, $table);
        }

        foreach (array_reverse(array_keys(self::REFERENCES)) as $column) {
            $this->dropForeignKey('fk_deceased_' . $column, $table);
        }

        $this->dropTable($table);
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
