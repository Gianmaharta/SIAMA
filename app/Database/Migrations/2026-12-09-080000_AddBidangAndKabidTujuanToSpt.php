<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBidangAndKabidTujuanToSpt extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('spt')) {
            return;
        }

        if (!$this->db->fieldExists('id_bidang', 'spt')) {
            $this->forge->addColumn('spt', [
                'id_bidang' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 36,
                    'null'       => true,
                    'after'      => 'id_opd',
                ],
            ]);
            $this->db->query('CREATE INDEX idx_spt_id_bidang ON spt (id_bidang)');
        }

        if (!$this->db->fieldExists('id_kabid_tujuan', 'spt')) {
            $this->forge->addColumn('spt', [
                'id_kabid_tujuan' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 36,
                    'null'       => true,
                    'after'      => 'id_pimpinan',
                ],
            ]);
            $this->db->query('CREATE INDEX idx_spt_id_kabid_tujuan ON spt (id_kabid_tujuan)');
        }
    }

    public function down()
    {
        if (!$this->db->tableExists('spt')) {
            return;
        }

        if ($this->db->fieldExists('id_kabid_tujuan', 'spt')) {
            $this->forge->dropColumn('spt', 'id_kabid_tujuan');
        }

        if ($this->db->fieldExists('id_bidang', 'spt')) {
            $this->forge->dropColumn('spt', 'id_bidang');
        }
    }
}
