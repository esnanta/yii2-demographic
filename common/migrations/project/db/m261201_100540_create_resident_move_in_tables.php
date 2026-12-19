<?php

use yii\db\Migration;

class m261201_100540_create_resident_move_in_tables extends Migration
{
    private const HEADER_REFERENCES = [
        'destination_family_id' => 'family',
        'destination_village_id' => 'village',
    ];
    private const DETAIL_REFERENCES = [
        'resident_move_in_id' => 'resident_move_in',
        'created_family_member_id' => 'family_member',
    ];
    private const ACTOR_COLUMNS = ['created_by', 'updated_by', 'deleted_by'];

    public function safeUp()
    {
        $headerTable = '{{%resident_move_in}}';
        $detailTable = '{{%resident_move_in_detail}}';

        $this->createTable($headerTable, array_merge([
            'id' => $this->primaryKey(),
            'movement_scope' => $this->smallInteger()->notNull(),
            'document_number' => $this->string(100)->null(),
            'issued_date' => $this->date()->notNull(),
            'arrival_date' => $this->date()->null(),
            'applicant_identity_number' => $this->char(16)->null(),
            'applicant_name' => $this->string(200)->notNull(),
            'origin_family_register_number' => $this->char(16)->null(),
            'origin_head_name' => $this->string(200)->null(),
            'origin_address' => $this->text()->null(),
            'origin_rt' => $this->string(3)->null(),
            'origin_rw' => $this->string(3)->null(),
            'origin_village_name' => $this->string(150)->null(),
            'origin_district_name' => $this->string(150)->null(),
            'origin_regency_name' => $this->string(150)->null(),
            'origin_province_name' => $this->string(150)->null(),
            'origin_postal_code' => $this->char(5)->null(),
            'origin_phone' => $this->string(30)->null(),
            'destination_family_register_status' => $this->smallInteger()->null(),
            'destination_family_id' => $this->integer()->null(),
            'destination_family_register_number' => $this->char(16)->null(),
            'destination_head_identity_number' => $this->char(16)->null(),
            'destination_head_name' => $this->string(200)->null(),
            'destination_address' => $this->text()->null(),
            'destination_rt' => $this->string(3)->null(),
            'destination_rw' => $this->string(3)->null(),
            'destination_village_id' => $this->integer()->null(),
            'notes' => $this->text()->null(),
        ], $this->auditColumns(), [
            'verlock' => $this->integer()->notNull()->defaultValue(0),
            'uuid' => $this->char(36)->notNull(),
        ]));

        $this->createIndex('ux_resident_move_in_uuid', $headerTable, 'uuid', true);
        $this->createIndex('idx_resident_move_in_issued_date', $headerTable, 'issued_date');

        foreach (self::HEADER_REFERENCES as $column => $reference) {
            $this->createIndex('idx_resident_move_in_' . $column, $headerTable, $column);
            $this->addForeignKey(
                'fk_resident_move_in_' . $column,
                $headerTable,
                $column,
                '{{%' . $reference . '}}',
                'id',
                'RESTRICT',
                'RESTRICT'
            );
        }

        foreach (self::ACTOR_COLUMNS as $column) {
            $this->createIndex('idx_resident_move_in_' . $column, $headerTable, $column);
            $this->addForeignKey(
                'fk_resident_move_in_' . $column,
                $headerTable,
                $column,
                '{{%user}}',
                'id',
                'SET NULL',
                'RESTRICT'
            );
        }

        $this->createTable($detailTable, array_merge([
            'id' => $this->primaryKey(),
            'resident_move_in_id' => $this->integer()->notNull(),
            'identity_number' => $this->char(16)->notNull(),
            'resident_name' => $this->string(200)->notNull(),
            'family_relationship' => $this->smallInteger()->null(),
            'ktp_valid_until' => $this->string(50)->null(),
            'is_new_resident' => $this->boolean()->notNull()->defaultValue(false),
            'created_family_member_id' => $this->integer()->null(),
            'notes' => $this->text()->null(),
        ], $this->auditColumns(), [
            'verlock' => $this->integer()->notNull()->defaultValue(0),
            'uuid' => $this->char(36)->notNull(),
        ]));

        $this->createIndex('ux_resident_move_in_detail_uuid', $detailTable, 'uuid', true);
        $this->createIndex(
            'ux_resident_move_in_detail_pair',
            $detailTable,
            ['resident_move_in_id', 'identity_number'],
            true
        );
        $this->createIndex('idx_resident_move_in_detail_identity_number', $detailTable, 'identity_number');

        foreach (self::DETAIL_REFERENCES as $column => $reference) {
            if ($column !== 'resident_move_in_id') {
                $this->createIndex('idx_resident_move_in_detail_' . $column, $detailTable, $column);
            }
            $this->addForeignKey(
                'fk_resident_move_in_detail_' . $column,
                $detailTable,
                $column,
                '{{%' . $reference . '}}',
                'id',
                'RESTRICT',
                'RESTRICT'
            );
        }

        foreach (self::ACTOR_COLUMNS as $column) {
            $this->createIndex('idx_resident_move_in_detail_' . $column, $detailTable, $column);
            $this->addForeignKey(
                'fk_resident_move_in_detail_' . $column,
                $detailTable,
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
        $headerTable = '{{%resident_move_in}}';
        $detailTable = '{{%resident_move_in_detail}}';

        foreach (array_reverse(self::ACTOR_COLUMNS) as $column) {
            $this->dropForeignKey('fk_resident_move_in_detail_' . $column, $detailTable);
        }

        foreach (array_reverse(array_keys(self::DETAIL_REFERENCES)) as $column) {
            $this->dropForeignKey('fk_resident_move_in_detail_' . $column, $detailTable);
        }

        $this->dropTable($detailTable);

        foreach (array_reverse(self::ACTOR_COLUMNS) as $column) {
            $this->dropForeignKey('fk_resident_move_in_' . $column, $headerTable);
        }

        foreach (array_reverse(array_keys(self::HEADER_REFERENCES)) as $column) {
            $this->dropForeignKey('fk_resident_move_in_' . $column, $headerTable);
        }

        $this->dropTable($headerTable);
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