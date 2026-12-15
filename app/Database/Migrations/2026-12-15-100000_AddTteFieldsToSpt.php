<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTteFieldsToSpt extends Migration
{
    public function up()
    {
        $fields = [];

        if (! $this->db->fieldExists('tte_token', 'spt')) {
            $fields['tte_token'] = [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
                'after'      => 'id_kabid_tujuan',
            ];
        }

        if (! $this->db->fieldExists('tte_hash', 'spt')) {
            $fields['tte_hash'] = [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
                'after'      => 'tte_token',
            ];
        }

        if (! $this->db->fieldExists('tte_signed_at', 'spt')) {
            $fields['tte_signed_at'] = [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'tte_hash',
            ];
        }

        if (! empty($fields)) {
            $this->forge->addColumn('spt', $fields);
        }

        $indexes = $this->db->query("SHOW INDEX FROM `spt` WHERE Key_name = 'idx_spt_tte_token'")->getResultArray();
        if (empty($indexes)) {
            $this->db->query('ALTER TABLE `spt` ADD UNIQUE KEY `idx_spt_tte_token` (`tte_token`)');
        }
    }

    public function down()
    {
        $indexes = $this->db->query("SHOW INDEX FROM `spt` WHERE Key_name = 'idx_spt_tte_token'")->getResultArray();
        if (! empty($indexes)) {
            $this->db->query('ALTER TABLE `spt` DROP INDEX `idx_spt_tte_token`');
        }

        foreach (['tte_signed_at', 'tte_hash', 'tte_token'] as $col) {
            if ($this->db->fieldExists($col, 'spt')) {
                $this->forge->dropColumn('spt', $col);
            }
        }
    }
}
