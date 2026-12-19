<?php

use yii\db\Migration;

class m261201_100200_create_resident_table extends Migration
{
    private const REFERENCES = [
        'religion_id' => 'religion',
        'education_id' => 'education',
        'occupation_id' => 'occupation',
        'income_id' => 'income',
        'nationality_id' => 'nationality',
    ];
    private const ACTOR_COLUMNS = ['created_by', 'updated_by', 'deleted_by'];

    public function safeUp()
    {
        $table = '{{%resident}}';

        $this->createTable($table, [
            'id' => $this->primaryKey(),
            'identity_number' => $this->char(16)->null(),
            'resident_name' => $this->string(200)->notNull(),
            'sex_code' => $this->smallInteger()->null(),
            'birth_place' => $this->string(100)->null(),
            'birth_date' => $this->date()->null(),
            'blood_type' => $this->smallInteger()->null(),
            'religion_id' => $this->integer()->null(),
            'education_id' => $this->integer()->null(),
            'occupation_id' => $this->integer()->null(),
            'income_id' => $this->integer()->null(),
            'marital_status' => $this->smallInteger()->null(),
            'life_status' => $this->smallInteger()->notNull()->defaultValue(1),
            'domicile_status' => $this->smallInteger()->notNull()->defaultValue(1),
            'nationality_id' => $this->integer()->null(),
            'passport_number' => $this->string(50)->null(),
            'stay_permit_number' => $this->string(50)->null(),
            'father_name' => $this->string(150)->null(),
            'mother_name' => $this->string(150)->null(),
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

        $this->createIndex('ux_resident_identity_number', $table, 'identity_number', true);
        $this->createIndex('ux_resident_uuid', $table, 'uuid', true);

        foreach (self::REFERENCES as $column => $reference) {
            $this->createIndex('idx_resident_' . $column, $table, $column);
            $this->addForeignKey(
                'fk_resident_' . $column,
                $table,
                $column,
                '{{%' . $reference . '}}',
                'id',
                'RESTRICT',
                'RESTRICT'
            );
        }

        foreach (self::ACTOR_COLUMNS as $column) {
            $this->createIndex('idx_resident_' . $column, $table, $column);
            $this->addForeignKey(
                'fk_resident_' . $column,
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
        $table = '{{%resident}}';

        foreach (array_reverse(self::ACTOR_COLUMNS) as $column) {
            $this->dropForeignKey('fk_resident_' . $column, $table);
        }

        foreach (array_reverse(self::REFERENCES, true) as $column => $reference) {
            $this->dropForeignKey('fk_resident_' . $column, $table);
        }

        $this->dropTable($table);
    }
}
