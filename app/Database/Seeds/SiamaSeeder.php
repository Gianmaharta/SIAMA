<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SiamaSeeder extends Seeder
{
    public function run()
    {
        helper('uuid');

        // ============================================================
        // 1. SEED TABEL MASTER (Auto Increment): opd, bidang, roles, kode_klasifikasi
        // ============================================================
        $opds = [
            ['kode_opd' => 'OPD-001', 'nama_opd' => 'Dinas Komunikasi, Informatika, Persandian dan Statistik'],
            ['kode_opd' => 'OPD-002', 'nama_opd' => 'Dinas Pendidikan, Pemuda dan Olahraga'],
            ['kode_opd' => 'OPD-003', 'nama_opd' => 'Dinas Kesehatan'],
            ['kode_opd' => 'OPD-004', 'nama_opd' => 'Dinas Pekerjaan Umum, Penataan Ruang, Perumahan dan Kawasan Permukiman'],
            ['kode_opd' => 'OPD-005', 'nama_opd' => 'Dinas Arsip dan Perpustakaan Daerah'],
            ['kode_opd' => 'OPD-006', 'nama_opd' => 'Dinas Lingkungan Hidup'],
            ['kode_opd' => 'OPD-007', 'nama_opd' => 'Dinas Sosial, Pemberdayaan Perempuan dan Perlindungan Anak'],
            ['kode_opd' => 'OPD-008', 'nama_opd' => 'Dinas Pertanian, Ketahanan Pangan dan Perikanan'],
            ['kode_opd' => 'OPD-009', 'nama_opd' => 'Dinas Perhubungan'],
            ['kode_opd' => 'OPD-010', 'nama_opd' => 'Dinas Pariwisata'],
            ['kode_opd' => 'OPD-011', 'nama_opd' => 'Dinas Kebudayaan'],
            ['kode_opd' => 'OPD-012', 'nama_opd' => 'Dinas Perdagangan, Perindustrian dan Koperasi, UKM'],
            ['kode_opd' => 'OPD-013', 'nama_opd' => 'Dinas Tenaga Kerja'],
            ['kode_opd' => 'OPD-014', 'nama_opd' => 'Dinas Kependudukan dan Pencatatan Sipil'],
            ['kode_opd' => 'OPD-015', 'nama_opd' => 'Dinas Pemadam Kebakaran dan Penyelamatan'],
            ['kode_opd' => 'OPD-016', 'nama_opd' => 'Badan Perencanaan Pembangunan Daerah'],
            ['kode_opd' => 'OPD-017', 'nama_opd' => 'Badan Pengelolaan Keuangan dan Pendapatan Daerah'],
            ['kode_opd' => 'OPD-018', 'nama_opd' => 'Badan Kepegawaian dan Pengembangan Sumber Daya Manusia'],
            ['kode_opd' => 'OPD-019', 'nama_opd' => 'Badan Penanggulangan Bencana Daerah'],
            ['kode_opd' => 'OPD-020', 'nama_opd' => 'Satuan Polisi Pamong Praja'],
            ['kode_opd' => 'OPD-021', 'nama_opd' => 'Inspektorat Daerah'],
            ['kode_opd' => 'OPD-022', 'nama_opd' => 'Sekretariat Daerah'],
        ];
        foreach ($opds as $o) {
            $exists = $this->db->table('opd')->where('kode_opd', $o['kode_opd'])->get()->getRowArray();
            if (!$exists) {
                $this->db->table('opd')->insert($o);
            }
        }
        $opdKominfo   = $this->db->table('opd')->where('kode_opd', 'OPD-001')->get()->getRowArray();
        $idOpdKominfo = (int) $opdKominfo['id_opd'];

        $bidangRow = $this->db->table('bidang')
            ->where('id_opd', $idOpdKominfo)
            ->where('nama_bidang', 'Bidang Pengelolaan Arsip Dinamis')
            ->get()
            ->getRowArray();
        if (!$bidangRow) {
            $this->db->table('bidang')->insert([
                'id_opd'      => $idOpdKominfo,
                'nama_bidang' => 'Bidang Pengelolaan Arsip Dinamis',
            ]);
            $idBidangArsip = (int) $this->db->insertID();
        } else {
            $idBidangArsip = (int) $bidangRow['id_bidang'];
        }

        $roleNames = ['Admin_Pemkab', 'Pimpinan', 'Admin_OPD', 'Kepala_Bidang', 'Arsiparis'];
        $roleIds   = [];
        foreach ($roleNames as $rName) {
            $rRow = $this->db->table('roles')->where('nama_role', $rName)->get()->getRowArray();
            if (!$rRow) {
                $this->db->table('roles')->insert(['nama_role' => $rName]);
                $roleIds[$rName] = (int) $this->db->insertID();
            } else {
                $roleIds[$rName] = (int) $rRow['id_role'];
            }
        }

        $klasifikasiDefs = [
            ['kode' => '000', 'nama_klasifikasi' => 'Umum', 'deskripsi' => 'Arsip Fasilitatif Umum'],
            ['kode' => '100', 'nama_klasifikasi' => 'Pemerintahan', 'deskripsi' => 'Arsip Pemerintahan'],
            ['kode' => '800', 'nama_klasifikasi' => 'Kepegawaian', 'deskripsi' => 'Arsip Kepegawaian'],
        ];
        $klasIds = [];
        foreach ($klasifikasiDefs as $k) {
            $kRow = $this->db->table('kode_klasifikasi')->where('kode', $k['kode'])->get()->getRowArray();
            if (!$kRow) {
                $this->db->table('kode_klasifikasi')->insert($k + ['created_at' => date('Y-m-d H:i:s')]);
                $klasIds[$k['kode']] = (int) $this->db->insertID();
            } else {
                $klasIds[$k['kode']] = (int) $kRow['id_kode_klasifikasi'];
            }
        }

        // ============================================================
        // 2. SEED TABEL UUID v7: users, spt, arsip
        // ============================================================
        $hashedPassword = password_hash('Admin123!', PASSWORD_DEFAULT);

        $userDefs = [
            ['email' => 'admin.pemkab@siama.test', 'nama' => 'Administrator Pemkab', 'id_opd' => null, 'id_bidang' => null, 'role' => 'Admin_Pemkab'],
            ['email' => 'pimpinan@siama.test', 'nama' => 'Kepala Dinas (Pimpinan)', 'id_opd' => $idOpdKominfo, 'id_bidang' => null, 'role' => 'Pimpinan'],
            ['email' => 'admin.opd@siama.test', 'nama' => 'Administrator OPD', 'id_opd' => $idOpdKominfo, 'id_bidang' => null, 'role' => 'Admin_OPD'],
            ['email' => 'kabid@siama.test', 'nama' => 'Kepala Bidang', 'id_opd' => $idOpdKominfo, 'id_bidang' => $idBidangArsip, 'role' => 'Kepala_Bidang'],
            ['email' => 'arsiparis@siama.test', 'nama' => 'Budi Santoso (Arsiparis)', 'id_opd' => $idOpdKominfo, 'id_bidang' => $idBidangArsip, 'role' => 'Arsiparis'],
        ];
        $userIds = [];
        foreach ($userDefs as $u) {
            $existingU = $this->db->table('users')->where('email', $u['email'])->get()->getRowArray();
            if (!$existingU) {
                $uid = generate_uuidv7();
                $this->db->table('users')->insert([
                    'id_user'             => $uid,
                    'email'               => $u['email'],
                    'password'            => $hashedPassword,
                    'nama'                => $u['nama'],
                    'id_opd'              => $u['id_opd'],
                    'id_bidang'           => $u['id_bidang'],
                    'is_active'           => 1,
                    'is_default_password' => 1,
                ]);
                $this->db->table('user_roles')->insert([
                    'id_user' => $uid,
                    'id_role' => $roleIds[$u['role']],
                ]);
                $userIds[$u['email']] = $uid;
            } else {
                $userIds[$u['email']] = $existingU['id_user'];
            }
        }

        $idPimpinan  = $userIds['pimpinan@siama.test'];
        $idArsiparis = $userIds['arsiparis@siama.test'];

        $idSpt1 = generate_uuidv7();
        $idSpt2 = generate_uuidv7();
        $spt = [
            [
                'id_spt'          => $idSpt1,
                'id_opd'          => $idOpdKominfo,
                'nomor_spt'       => '090/01/SPT/KOMINFO/2026',
                'tanggal_spt'     => '2026-01-10',
                'id_pimpinan'     => $idPimpinan,
                'perihal'         => 'Tugas Alih Media Arsip Triwulan I',
                'tanggal_mulai'   => '2026-01-15',
                'tanggal_selesai' => '2026-03-31',
                'file_spt'        => '1789959872_0d82256beb96a483ad2a.pdf',
                'status'          => 'Aktif',
                'created_at'      => date('Y-m-d H:i:s'),
            ],
            [
                'id_spt'          => $idSpt2,
                'id_opd'          => $idOpdKominfo,
                'nomor_spt'       => '090/02/SPT/KOMINFO/2026',
                'tanggal_spt'     => '2026-04-05',
                'id_pimpinan'     => $idPimpinan,
                'perihal'         => 'Tugas Alih Media Arsip Kepegawaian',
                'tanggal_mulai'   => '2026-04-10',
                'tanggal_selesai' => '2026-06-30',
                'file_spt'        => '1789959872_0d82256beb96a483ad2a.pdf',
                'status'          => 'Aktif',
                'created_at'      => date('Y-m-d H:i:s'),
            ],
        ];
        $this->db->table('spt')->ignore(true)->insertBatch($spt);

        $arsip = [
            [
                'id_arsip'            => generate_uuidv7(),
                'id_spt'              => $idSpt1,
                'id_opd'              => $idOpdKominfo,
                'id_bidang'           => $idBidangArsip,
                'id_kode_klasifikasi' => $klasIds['000'],
                'nomor_arsip'         => '001/ARSIP/KOMINFO/2026',
                'nama_arsip'          => 'Laporan Akhir Tahun 2025',
                'kurun_waktu'         => '2025',
                'kondisi'             => 'Baik',
                'id_user_upload'      => $idArsiparis,
                'status_verifikasi'   => 'Selesai',
                'created_at'          => date('Y-m-d H:i:s'),
                'created_by'          => $idArsiparis,
            ],
            [
                'id_arsip'            => generate_uuidv7(),
                'id_spt'              => $idSpt1,
                'id_opd'              => $idOpdKominfo,
                'id_bidang'           => $idBidangArsip,
                'id_kode_klasifikasi' => $klasIds['100'],
                'nomor_arsip'         => '002/ARSIP/KOMINFO/2026',
                'nama_arsip'          => 'SK Kepala Dinas Kominfo 2026',
                'kurun_waktu'         => '2026',
                'kondisi'             => 'Baik',
                'id_user_upload'      => $idArsiparis,
                'status_verifikasi'   => 'Selesai',
                'created_at'          => date('Y-m-d H:i:s'),
                'created_by'          => $idArsiparis,
            ],
            [
                'id_arsip'            => generate_uuidv7(),
                'id_spt'              => $idSpt2,
                'id_opd'              => $idOpdKominfo,
                'id_bidang'           => $idBidangArsip,
                'id_kode_klasifikasi' => $klasIds['800'],
                'nomor_arsip'         => '003/ARSIP/KOMINFO/2026',
                'nama_arsip'          => 'Daftar Aset Bidang SPBE',
                'kurun_waktu'         => '2026',
                'kondisi'             => 'Rusak Ringan',
                'id_user_upload'      => $idArsiparis,
                'status_verifikasi'   => 'Selesai',
                'created_at'          => date('Y-m-d H:i:s'),
                'created_by'          => $idArsiparis,
            ],
        ];
        $this->db->table('arsip')->ignore(true)->insertBatch($arsip);
    }
}
