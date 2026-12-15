<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTteFieldsToBeritaAcara extends Migration
{
    public function up()
    {
        $fields = [];

        if (! $this->db->fieldExists('kabid_verified_at', 'berita_acara')) {
            $fields['kabid_verified_at'] = [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'id_kabid',
            ];
        }

        if (! $this->db->fieldExists('tte_token', 'berita_acara')) {
            $fields['tte_token'] = [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
                'after'      => 'id_pimpinan',
            ];
        }

        if (! $this->db->fieldExists('tte_hash', 'berita_acara')) {
            $fields['tte_hash'] = [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
                'after'      => 'tte_token',
            ];
        }

        if (! $this->db->fieldExists('tte_signed_at', 'berita_acara')) {
            $fields['tte_signed_at'] = [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'tte_hash',
            ];
        }

        if (! empty($fields)) {
            $this->forge->addColumn('berita_acara', $fields);
        }

        $indexes = $this->db->query("SHOW INDEX FROM `berita_acara` WHERE Key_name = 'idx_berita_acara_tte_token'")->getResultArray();
        if (empty($indexes)) {
            $this->db->query('ALTER TABLE `berita_acara` ADD UNIQUE KEY `idx_berita_acara_tte_token` (`tte_token`)');
        }
    }

    public function down()
    {
        $indexes = $this->db->query("SHOW INDEX FROM `berita_acara` WHERE Key_name = 'idx_berita_acara_tte_token'")->getResultArray();
        if (! empty($indexes)) {
            $this->db->query('ALTER TABLE `berita_acara` DROP INDEX `idx_berita_acara_tte_token`');
        }

        foreach (['tte_signed_at', 'tte_hash', 'tte_token', 'kabid_verified_at'] as $col) {
            if ($this->db->fieldExists($col, 'berita_acara')) {
                $this->forge->dropColumn('berita_acara', $col);
            }
        }
    }
}
