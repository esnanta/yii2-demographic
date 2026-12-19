<?php

use yii\db\Migration;

class m261201_100550_create_resident_move_out_tables extends Migration
{
    private const HEADER_REFERENCES = [
        'applicant_id' => 'resident',
    ];
    private const DETAIL_REFERENCES = [
        'resident_move_out_id' => 'resident_move_out',
        'resident_id' => 'resident',
        'closed_family_member_id' => 'family_member',
    ];
    private const ACTOR_COLUMNS = ['created_by', 'updated_by', 'deleted_by'];

    public function safeUp()
    {
        $headerTable = '{{%resident_move_out}}';
        $detailTable = '{{%resident_move_out_detail}}';

        $this->createTable($headerTable, array_merge([
            'id' => $this->primaryKey(),
            'movement_scope' => $this->smallInteger()->notNull(),
            'document_number' => $this->string(100)->null(),
            'issued_date' => $this->date()->notNull(),
            'move_date' => $this->date()->null(),
            'applicant_id' => $this->integer()->notNull(),
            'move_reason' => $this->smallInteger()->null(),
            'move_reason_other' => $this->string(200)->null(),
            'movement_kind' => $this->smallInteger()->null(),
            'remaining_family_register_status' => $this->smallInteger()->null(),
            'moving_family_register_status' => $this->smallInteger()->null(),
            'destination_address' => $this->text()->null(),
            'destination_rt' => $this->string(3)->null(),
            'destination_rw' => $this->string(3)->null(),
            'destination_village_name' => $this->string(150)->null(),
            'destination_district_name' => $this->string(150)->null(),
            'destination_regency_name' => $this->string(150)->null(),
            'destination_province_name' => $this->string(150)->null(),
            'destination_postal_code' => $this->char(5)->null(),
            'destination_phone' => $this->string(30)->null(),
            'notes' => $this->text()->null(),
        ], $this->auditColumns(), [
            'verlock' => $this->integer()->notNull()->defaultValue(0),
            'uuid' => $this->char(36)->notNull(),
        ]));

        $this->createIndex('ux_resident_move_out_uuid', $headerTable, 'uuid', true);
        $this->createIndex('idx_resident_move_out_issued_date', $headerTable, 'issued_date');

        foreach (self::HEADER_REFERENCES as $column => $reference) {
            $this->createIndex('idx_resident_move_out_' . $column, $headerTable, $column);
            $this->addForeignKey(
                'fk_resident_move_out_' . $column,
                $headerTable,
                $column,
                '{{%' . $reference . '}}',
                'id',
                'RESTRICT',
                'RESTRICT'
            );
        }

        foreach (self::ACTOR_COLUMNS as $column) {
            $this->createIndex('idx_resident_move_out_' . $column, $headerTable, $column);
            $this->addForeignKey(
                'fk_resident_move_out_' . $column,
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
            'resident_move_out_id' => $this->integer()->notNull(),
            'resident_id' => $this->integer()->notNull(),
            'ktp_valid_until' => $this->string(50)->null(),
            'closed_family_member_id' => $this->integer()->null(),
            'notes' => $this->text()->null(),
        ], $this->auditColumns(), [
            'verlock' => $this->integer()->notNull()->defaultValue(0),
            'uuid' => $this->char(36)->notNull(),
        ]));

        $this->createIndex('ux_resident_move_out_detail_uuid', $detailTable, 'uuid', true);
        $this->createIndex(
            'ux_resident_move_out_detail_pair',
            $detailTable,
            ['resident_move_out_id', 'resident_id'],
            true
        );

        foreach (self::DETAIL_REFERENCES as $column => $reference) {
            if ($column !== 'resident_move_out_id') {
                $this->createIndex('idx_resident_move_out_detail_' . $column, $detailTable, $column);
            }
            $this->addForeignKey(
                'fk_resident_move_out_detail_' . $column,
                $detailTable,
                $column,
                '{{%' . $reference . '}}',
                'id',
                'RESTRICT',
                'RESTRICT'
            );
        }

        foreach (self::ACTOR_COLUMNS as $column) {
            $this->createIndex('idx_resident_move_out_detail_' . $column, $detailTable, $column);
            $this->addForeignKey(
                'fk_resident_move_out_detail_' . $column,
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
        $headerTable = '{{%resident_move_out}}';
        $detailTable = '{{%resident_move_out_detail}}';

        foreach (array_reverse(self::ACTOR_COLUMNS) as $column) {
            $this->dropForeignKey('fk_resident_move_out_detail_' . $column, $detailTable);
        }

        foreach (array_reverse(array_keys(self::DETAIL_REFERENCES)) as $column) {
            $this->dropForeignKey('fk_resident_move_out_detail_' . $column, $detailTable);
        }

        $this->dropTable($detailTable);

        foreach (array_reverse(self::ACTOR_COLUMNS) as $column) {
            $this->dropForeignKey('fk_resident_move_out_' . $column, $headerTable);
        }

        foreach (array_reverse(array_keys(self::HEADER_REFERENCES)) as $column) {
            $this->dropForeignKey('fk_resident_move_out_' . $column, $headerTable);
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