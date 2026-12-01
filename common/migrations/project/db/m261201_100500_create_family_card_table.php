<?php

use yii\db\Migration;

class m261201_100500_create_family_card_table extends Migration
{
    private const ACTOR_COLUMNS = ['created_by', 'updated_by', 'deleted_by'];

    public function safeUp()
    {
        $table = '{{%family_card}}';

        $this->createTable($table, [
            'id' => $this->primaryKey(),
            'family_id' => $this->integer()->notNull(),
            'family_card_number' => $this->char(16)->null(),
            'issued_date' => $this->date()->null(),
            'document_path' => $this->string(255)->null(),
            'notes' => $this->text()->null(),
            'created_at' => $this->dateTime()->notNull(),
            'created_by' => $this->integer()->null(),
            'updated_at' => $this->dateTime()->null(),
            'updated_by' => $this->integer()->null(),
            'is_deleted' => $this->boolean()->notNull()->defaultValue(false),
            'deleted_at' => $this->dateTime()->null(),
            'deleted_by' => $this->integer()->null(),
            'uuid' => $this->char(36)->notNull(),
        ]);

        $this->createIndex('ux_family_card_uuid', $table, 'uuid', true);
        $this->createIndex('idx_family_card_family_history', $table, [
            'family_id', 'is_deleted', 'issued_date',
        ]);
        $this->createIndex('idx_family_card_number', $table, 'family_card_number');

        $this->addForeignKey(
            'fk_family_card_family_id',
            $table,
            'family_id',
            '{{%family}}',
            'id',
            'RESTRICT',
            'RESTRICT'
        );

        foreach (self::ACTOR_COLUMNS as $column) {
            $this->createIndex('idx_family_card_' . $column, $table, $column);
            $this->addForeignKey(
                'fk_family_card_' . $column,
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
        $table = '{{%family_card}}';

        foreach (array_reverse(self::ACTOR_COLUMNS) as $column) {
            $this->dropForeignKey('fk_family_card_' . $column, $table);
        }

        $this->dropForeignKey('fk_family_card_family_id', $table);
        $this->dropTable($table);
    }
}
