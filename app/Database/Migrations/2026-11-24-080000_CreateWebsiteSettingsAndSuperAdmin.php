<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWebsiteSettingsAndSuperAdmin extends Migration
{
    private function uuidv7(): string
    {
        if (function_exists('generate_uuidv7')) {
            return generate_uuidv7();
        }
        $ms = floor(microtime(true) * 1000.0);
        $high16 = (int) floor($ms / 4294967296.0);
        $rem32  = $ms - ($high16 * 4294967296.0);
        $mid16  = (int) floor($rem32 / 65536.0);
        $low16  = (int) fmod($rem32, 65536.0);
        $timeBytes = pack('n3', $high16 & 0xffff, $mid16 & 0xffff, $low16 & 0xffff);
        $seq = random_int(0, 0x0fff);
        $verAndSeq = chr(0x70 | (($seq >> 8) & 0x0f)) . chr($seq & 0xff);
        $randB = random_bytes(8);
        $randB[0] = chr((ord($randB[0]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($timeBytes . $verAndSeq . $randB), 4));
    }

    public function up()
    {
        if (!$this->db->tableExists('website_settings')) {
            $this->forge->addField([
                'id_setting' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'setting_key' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                ],
                'setting_value' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id_setting', true);
            $this->forge->addUniqueKey('setting_key');
            $this->forge->createTable('website_settings', true);
        }

        $now = date('Y-m-d H:i:s');
        $defaults = [
            'site_name'         => 'SIAMA',
            'site_tagline'      => 'Sistem Informasi Alih Media Arsip',
            'instansi_name'     => 'Pemerintah Kabupaten Buleleng',
            'site_description'  => 'Platform terpadu digitalisasi, autentikasi watermark, verifikasi berjenjang, dan manajemen Jadwal Retensi Arsip (JRA) dinamis di lingkungan Pemerintah Kabupaten Buleleng.',
            'site_logo'         => 'logo siama1.png',
            'contact_address'   => 'Jl. Pahlawan No. 1, Singaraja, Kabupaten Buleleng, Bali 81113',
            'contact_phone'     => '(0362) 21985',
            'contact_email'     => 'kominfosanti@bulelengkab.go.id',
            'social_instagram'  => 'https://instagram.com/pemkabbuleleng',
            'social_facebook'   => 'https://facebook.com/pemkabbuleleng',
            'social_youtube'    => 'https://youtube.com/@pemkabbuleleng',
            'social_website'    => 'https://bulelengkab.go.id',
            'login_mode'        => 'both',
            'default_password'  => 'Admin123!',
            'password_mode'     => 'default',
        ];

        foreach ($defaults as $key => $val) {
            $exists = $this->db->table('website_settings')->where('setting_key', $key)->countAllResults();
            if ($exists === 0) {
                $this->db->table('website_settings')->insert([
                    'setting_key'   => $key,
                    'setting_value' => $val,
                    'updated_at'    => $now,
                ]);
            }
        }

        // Pastikan role Super_Admin tersedia
        if ($this->db->tableExists('roles')) {
            $superRole = $this->db->table('roles')->where('nama_role', 'Super_Admin')->get()->getRowArray();
            if (!$superRole) {
                $roleIdCol = $this->db->query(
                    'SELECT DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                    [$this->db->getDatabase(), 'roles', 'id_role']
                )->getRowArray();
                $isIntRole = in_array(strtolower((string) ($roleIdCol['DATA_TYPE'] ?? '')), ['int', 'bigint'], true);

                if ($isIntRole) {
                    $this->db->table('roles')->insert(['nama_role' => 'Super_Admin']);
                    $idRoleSuper = (int) $this->db->insertID();
                } else {
                    $idRoleSuper = $this->uuidv7();
                    $this->db->table('roles')->insert([
                        'id_role'   => $idRoleSuper,
                        'nama_role' => 'Super_Admin',
                    ]);
                }
            } else {
                $idRoleSuper = $superRole['id_role'];
            }

            // Pastikan akun default Super Admin tersedia
            if ($this->db->tableExists('users') && $this->db->tableExists('user_roles')) {
                $superUser = $this->db->table('users')->where('email', 'superadmin@siama.test')->get()->getRowArray();
                if (!$superUser) {
                    $idUserSuper = $this->uuidv7();
                    $this->db->table('users')->insert([
                        'id_user'             => $idUserSuper,
                        'email'               => 'superadmin@siama.test',
                        'password'            => password_hash('Admin123!', PASSWORD_DEFAULT),
                        'nama'                => 'Super Administrator',
                        'id_opd'              => null,
                        'id_bidang'           => null,
                        'is_active'           => 1,
                        'is_default_password' => 0,
                        'created_at'          => $now,
                    ]);
                    $this->db->table('user_roles')->insert([
                        'id_user' => $idUserSuper,
                        'id_role' => $idRoleSuper,
                    ]);
                }
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('website_settings', true);
    }
}
