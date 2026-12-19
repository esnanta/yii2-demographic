<?php

use yii\db\Migration;

class m261201_100560_create_birth_table extends Migration
{
    private const REFERENCES = [
        'resident_id' => 'resident',
        'family_id' => 'family',
        'family_member_id' => 'family_member',
        'mother_id' => 'resident',
        'father_id' => 'resident',
        'informant_id' => 'resident',
    ];
    private const ACTOR_COLUMNS = ['created_by', 'updated_by', 'deleted_by'];

    public function safeUp()
    {
        $table = '{{%birth}}';

        $this->createTable($table, array_merge([
            'id' => $this->primaryKey(),
            'document_number' => $this->string(100)->null(),
            'issued_date' => $this->date()->notNull(),
            'family_id' => $this->integer()->null(),
            'head_of_family_name' => $this->string(200)->null(),
            'resident_id' => $this->integer()->notNull(),
            'family_member_id' => $this->integer()->null(),
            'birth_time' => $this->time()->null(),
            'birth_type' => $this->smallInteger()->null(),
            'birth_weight' => $this->decimal(5, 2)->null(),
            'birth_length' => $this->decimal(5, 2)->null(),
            'birth_order' => $this->smallInteger()->null(),
            'mother_id' => $this->integer()->null(),
            'mother_name' => $this->string(200)->null(),
            'mother_identity_number' => $this->char(16)->null(),
            'mother_birth_date' => $this->date()->null(),
            'mother_occupation' => $this->string(150)->null(),
            'mother_address' => $this->text()->null(),
            'father_id' => $this->integer()->null(),
            'father_name' => $this->string(200)->null(),
            'father_identity_number' => $this->char(16)->null(),
            'father_birth_date' => $this->date()->null(),
            'father_occupation' => $this->string(150)->null(),
            'father_address' => $this->text()->null(),
            'informant_id' => $this->integer()->null(),
            'informant_name' => $this->string(200)->null(),
            'informant_identity_number' => $this->char(16)->null(),
            'informant_birth_date' => $this->date()->null(),
            'informant_occupation' => $this->string(150)->null(),
            'informant_address' => $this->text()->null(),
            'notes' => $this->text()->null(),
        ], $this->auditColumns(), [
            'verlock' => $this->integer()->notNull()->defaultValue(0),
            'uuid' => $this->char(36)->notNull(),
        ]));

        $this->createIndex('ux_birth_uuid', $table, 'uuid', true);
        $this->createIndex('ux_birth_resident_id', $table, 'resident_id', true);
        $this->createIndex('idx_birth_issued_date', $table, 'issued_date');

        foreach (self::REFERENCES as $column => $reference) {
            if ($column !== 'resident_id') {
                $this->createIndex('idx_birth_' . $column, $table, $column);
            }
            $this->addForeignKey(
                'fk_birth_' . $column,
                $table,
                $column,
                '{{%' . $reference . '}}',
                'id',
                'RESTRICT',
                'RESTRICT'
            );
        }

        foreach (self::ACTOR_COLUMNS as $column) {
            $this->createIndex('idx_birth_' . $column, $table, $column);
            $this->addForeignKey(
                'fk_birth_' . $column,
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
        $table = '{{%birth}}';

        foreach (array_reverse(self::ACTOR_COLUMNS) as $column) {
            $this->dropForeignKey('fk_birth_' . $column, $table);
        }

        foreach (array_reverse(array_keys(self::REFERENCES)) as $column) {
            $this->dropForeignKey('fk_birth_' . $column, $table);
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