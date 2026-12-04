<?php

use yii\db\Migration;

class m261201_100400_create_family_member_table extends Migration
{
    private const REFERENCES = [
        'family_id' => 'family',
        'resident_id' => 'resident',
    ];
    private const ACTOR_COLUMNS = ['created_by', 'updated_by', 'deleted_by'];

    public function safeUp()
    {
        $table = '{{%family_member}}';

        $this->createTable($table, [
            'id' => $this->primaryKey(),
            'family_id' => $this->integer()->notNull(),
            'resident_id' => $this->integer()->notNull(),
            'family_relationship' => $this->smallInteger()->null(),
            'start_date' => $this->date()->null(),
            'end_date' => $this->date()->null(),
            'notes' => $this->text()->null(),
            'created_at' => $this->dateTime()->notNull(),
            'created_by' => $this->integer()->null(),
            'updated_at' => $this->dateTime()->null(),
            'updated_by' => $this->integer()->null(),
            'is_deleted' => $this->boolean()->notNull()->defaultValue(false),
            'deleted_at' => $this->dateTime()->null(),
            'deleted_by' => $this->integer()->null(),
            'verlock' => $this->integer()->notNull()->defaultValue(0),
            'uuid' => $this->char(36)->notNull(),
        ]);

        $this->createIndex('ux_family_member_uuid', $table, 'uuid', true);
        $this->createIndex('idx_family_member_family_period', $table, [
            'family_id', 'is_deleted', 'end_date', 'start_date',
        ]);
        $this->createIndex('idx_family_member_resident_period', $table, [
            'resident_id', 'is_deleted', 'end_date', 'start_date',
        ]);

        foreach (self::REFERENCES as $column => $reference) {
            $this->addForeignKey(
                'fk_family_member_' . $column,
                $table,
                $column,
                '{{%' . $reference . '}}',
                'id',
                'RESTRICT',
                'RESTRICT'
            );
        }

        foreach (self::ACTOR_COLUMNS as $column) {
            $this->createIndex('idx_family_member_' . $column, $table, $column);
            $this->addForeignKey(
                'fk_family_member_' . $column,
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
        $table = '{{%family_member}}';

        foreach (array_reverse(self::ACTOR_COLUMNS) as $column) {
            $this->dropForeignKey('fk_family_member_' . $column, $table);
        }

        foreach (array_reverse(array_keys(self::REFERENCES)) as $column) {
            $this->dropForeignKey('fk_family_member_' . $column, $table);
        }

        $this->dropTable($table);
    }
}
