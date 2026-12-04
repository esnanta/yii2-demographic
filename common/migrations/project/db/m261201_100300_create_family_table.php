<?php

use yii\db\Migration;

class m261201_100300_create_family_table extends Migration
{
    private const REFERENCES = [
        'head_id' => 'resident',
        'province_id' => 'province',
        'regency_id' => 'regency',
        'district_id' => 'district',
        'village_id' => 'village',
    ];
    private const ACTOR_COLUMNS = ['created_by', 'updated_by', 'deleted_by'];

    public function safeUp()
    {
        $table = '{{%family}}';

        $this->createTable($table, [
            'id' => $this->primaryKey(),
            'head_id' => $this->integer()->null(),
            'family_register_number' => $this->char(16)->null(),
            'address' => $this->text()->null(),
            'rt' => $this->string(3)->null(),
            'rw' => $this->string(3)->null(),
            'province_id' => $this->integer()->null(),
            'regency_id' => $this->integer()->null(),
            'district_id' => $this->integer()->null(),
            'village_id' => $this->integer()->null(),
            'postal_code' => $this->char(5)->null(),
            'issued_date' => $this->date()->null(),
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

        $this->createIndex('ux_family_family_register_number', $table, 'family_register_number', true);
        $this->createIndex('ux_family_uuid', $table, 'uuid', true);

        foreach (self::REFERENCES as $column => $reference) {
            $this->createIndex('idx_family_' . $column, $table, $column);
            $this->addForeignKey(
                'fk_family_' . $column,
                $table,
                $column,
                '{{%' . $reference . '}}',
                'id',
                'RESTRICT',
                'RESTRICT'
            );
        }

        foreach (self::ACTOR_COLUMNS as $column) {
            $this->createIndex('idx_family_' . $column, $table, $column);
            $this->addForeignKey(
                'fk_family_' . $column,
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
        $table = '{{%family}}';

        foreach (array_reverse(self::ACTOR_COLUMNS) as $column) {
            $this->dropForeignKey('fk_family_' . $column, $table);
        }

        foreach (array_reverse(array_keys(self::REFERENCES)) as $column) {
            $this->dropForeignKey('fk_family_' . $column, $table);
        }

        $this->dropTable($table);
    }
}
