<?php

use yii\db\Migration;

class m261201_100520_create_marriage_table extends Migration
{
    private const REFERENCES = [
        'groom_id' => 'resident',
        'bride_id' => 'resident',
    ];
    private const ACTOR_COLUMNS = ['created_by', 'updated_by', 'deleted_by'];

    public function safeUp()
    {
        $table = '{{%marriage}}';

        $this->createTable($table, array_merge([
            'id' => $this->primaryKey(),
            'groom_id' => $this->integer()->null(),
            'bride_id' => $this->integer()->null(),
            'groom_name' => $this->string(200)->notNull(),
            'bride_name' => $this->string(200)->notNull(),
            'proposal_date' => $this->date()->null(),
            'proposal_place' => $this->string(200)->null(),
            'engagement_date' => $this->date()->null(),
            'engagement_place' => $this->string(200)->null(),
            'marriage_date' => $this->date()->null(),
            'reception_date' => $this->date()->null(),
            'reception_place' => $this->string(200)->null(),
            'divorce_date' => $this->date()->null()->defaultValue(null),
            'notes' => $this->text()->null(),
        ], $this->auditColumns(), [
            'verlock' => $this->integer()->notNull()->defaultValue(0),
            'uuid' => $this->char(36)->notNull(),
        ]));

        $this->createIndex('ux_marriage_uuid', $table, 'uuid', true);

        foreach (self::REFERENCES as $column => $reference) {
            $this->createIndex('idx_marriage_' . $column, $table, $column);
            $this->addForeignKey(
                'fk_marriage_' . $column,
                $table,
                $column,
                '{{%' . $reference . '}}',
                'id',
                'RESTRICT',
                'RESTRICT'
            );
        }

        foreach (self::ACTOR_COLUMNS as $column) {
            $this->createIndex('idx_marriage_' . $column, $table, $column);
            $this->addForeignKey(
                'fk_marriage_' . $column,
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
        $table = '{{%marriage}}';

        foreach (array_reverse(self::ACTOR_COLUMNS) as $column) {
            $this->dropForeignKey('fk_marriage_' . $column, $table);
        }

        foreach (array_reverse(array_keys(self::REFERENCES)) as $column) {
            $this->dropForeignKey('fk_marriage_' . $column, $table);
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
