<?php

namespace Tests\App\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

class SptAutoGeneratePdfTest extends CIUnitTestCase
{
    use FeatureTestTrait;
    use DatabaseTestTrait;

    protected $DBGroup     = 'tests';
    protected $migrate     = false;
    protected $migrateOnce = false;
    protected $refresh     = false;
    protected $seed        = '';

    protected array $createdSptIds    = [];
    protected array $createdUserIds   = [];
    protected array $createdOpdIds    = [];
    protected array $createdBidangIds = [];
    protected array $createdFiles     = [];

    protected function db()
    {
        return \Config\Database::connect('tests');
    }

    protected function uuidv4(): string
    {
        helper('uuid');
        return generate_uuidv7();
    }

    protected function sess(
        string $userId,
        string $role,
        int|string|null $opdId = null,
        int|string|null $bidangId = null,
        string $nama = 'Pengguna Uji'
    ): array {
        return [
            'user_id'             => $userId,
            'email'               => 'test_' . substr($userId, -8) . '@buleleng.go.id',
            'nama_lengkap'        => $nama,
            'nama'                => $nama,
            'nama_role'           => $role,
            'id_role'             => '1',
            'id_opd'              => $opdId,
            'id_bidang'           => $bidangId,
            'isLoggedIn'          => true,
            'is_default_password' => 0,
        ];
    }

    protected function tearDown(): void
    {
        $db = $this->db();

        if (!empty($this->createdSptIds)) {
            if ($db->tableExists('notifications')) {
                $db->table('notifications')->whereIn('reference_id', $this->createdSptIds)->delete();
            }
            $db->table('spt_assignments')->whereIn('id_spt', $this->createdSptIds)->delete();
            $db->table('spt_pelaksana')->whereIn('id_spt', $this->createdSptIds)->delete();
            $db->table('spt')->whereIn('id_spt', $this->createdSptIds)->delete();
        }
        if (!empty($this->createdUserIds)) {
            $db->table('user_roles')->whereIn('id_user', $this->createdUserIds)->delete();
            $db->table('users')->whereIn('id_user', $this->createdUserIds)->delete();
        }
        if (!empty($this->createdBidangIds)) {
            $db->table('bidang')->whereIn('id_bidang', $this->createdBidangIds)->delete();
        }
        if (!empty($this->createdOpdIds)) {
            $db->table('opd')->whereIn('id_opd', $this->createdOpdIds)->delete();
        }

        foreach ($this->createdFiles as $fileName) {
            if (!empty($fileName)) {
                $path = FCPATH . 'uploads/spt/' . basename($fileName);
                if (is_file($path)) {
                    @unlink($path);
                }
            }
        }

        parent::tearDown();
    }

    protected function getOrCreateRoleId(string $roleName): int
    {
        $db  = $this->db();
        $row = $db->table('roles')->where('nama_role', $roleName)->get()->getRowArray();
        if ($row && !empty($row['id_role'])) {
            return (int) $row['id_role'];
        }

        $db->table('roles')->insert([
            'nama_role' => $roleName,
        ]);

        return (int) $db->insertID();
    }

    protected function createOpd(string $kode, string $nama, ?string $alamat = null): int
    {
        $db   = $this->db();
        $data = ['kode_opd' => $kode, 'nama_opd' => $nama];
        if ($alamat !== null) {
            $data['alamat'] = $alamat;
        }
        $db->table('opd')->insert($data);
        $id = (int) $db->insertID();
        $this->createdOpdIds[] = $id;
        return $id;
    }

    protected function createBidang(int $idOpd, string $nama): int
    {
        $db = $this->db();
        $db->table('bidang')->insert(['id_opd' => $idOpd, 'nama_bidang' => $nama]);
        $id = (int) $db->insertID();
        $this->createdBidangIds[] = $id;
        return $id;
    }

    public function testPimpinanCanAutoGenerateSptPdfWithManualFields(): void
    {
        $db          = $this->db();
        $idOpd       = $this->createOpd('OPD_AUTO_' . substr(uniqid(), -4), 'Dinas Kominfosanti Uji', 'Jl. Pahlawan No. 1 Singaraja');
        $idBidang    = $this->createBidang($idOpd, 'Bidang Persandian dan Statistik');
        $idPimpinan  = $this->uuidv4();
        $idKabid     = $this->uuidv4();
        $kabidRoleId = $this->getOrCreateRoleId('Kepala_Bidang');

        $this->createdUserIds[]   = $idPimpinan;
        $this->createdUserIds[]   = $idKabid;
        $db->table('users')->insertBatch([
            [
                'id_user'   => $idPimpinan,
                'nama'      => 'Drs. Pimpinan Uji, M.Si',
                'email'     => 'pimpinan_' . substr($idPimpinan, -8) . '@buleleng.go.id',
                'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
                'id_opd'    => $idOpd,
                'id_bidang' => null,
                'is_active' => 1,
            ],
            [
                'id_user'   => $idKabid,
                'nama'      => 'Made Kabid Tujuan, S.Kom',
                'email'     => 'kabid_' . substr($idKabid, 0, 6) . '@buleleng.go.id',
                'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
                'id_opd'    => $idOpd,
                'id_bidang' => $idBidang,
                'is_active' => 1,
            ],
        ]);
        $db->table('user_roles')->insert([
            'id_user' => $idKabid,
            'id_role' => $kabidRoleId,
        ]);

        $nomorSpt = '800/SPT-MAN/' . substr(uniqid(), -5) . '/2026';
        $session  = $this->sess($idPimpinan, 'Pimpinan', $idOpd, null, 'Drs. Pimpinan Uji, M.Si');

        $result = $this->withSession($session)->post('/spt/store', [
            'nomor_spt'       => $nomorSpt,
            'id_kabid_tujuan' => $idKabid,
            'tanggal_spt'     => '2026-12-09',
            'perihal'         => 'Pelaksanaan alih media arsip inaktif tahun 2026',
            'tanggal_mulai'   => '2026-12-10',
            'tanggal_selesai' => '2026-12-20',
            'mode_dokumen'    => 'auto',
        ]);

        $result->assertRedirectTo('/spt');

        $row = $db->table('spt')->where('nomor_spt', $nomorSpt)->get()->getRowArray();
        $this->assertNotNull($row);
        $this->createdSptIds[] = $row['id_spt'];
        $this->createdFiles[]  = $row['file_spt'];

        $this->assertSame($nomorSpt, $row['nomor_spt']);
        $this->assertSame($idKabid, $row['id_kabid_tujuan']);
        $this->assertSame((string) $idBidang, (string) $row['id_bidang']);
        $this->assertSame('2026-12-09', $row['tanggal_spt']);
        $this->assertSame('Pelaksanaan alih media arsip inaktif tahun 2026', $row['perihal']);
        $this->assertSame('2026-12-10', $row['tanggal_mulai']);
        $this->assertSame('2026-12-20', $row['tanggal_selesai']);
        $this->assertStringStartsWith('spt_auto_', $row['file_spt']);
        $this->assertStringEndsWith('.pdf', $row['file_spt']);

        $filePath = FCPATH . 'uploads/spt/' . $row['file_spt'];
        $this->assertFileExists($filePath);
        $content = file_get_contents($filePath);
        $this->assertIsString($content);
        $this->assertStringStartsWith('%PDF-', $content);
    }

    public function testStoreRejectsMissingManualNomorSptOrInvalidDateRange(): void
    {
        $idOpd      = $this->createOpd('OPD_ERR_' . substr(uniqid(), -4), 'Dinas Validasi');
        $idPimpinan = $this->uuidv4();
        $session    = $this->sess($idPimpinan, 'Pimpinan', $idOpd);

        // 1. Missing nomor_spt
        $resMissing = $this->withSession($session)->post('/spt/store', [
            'nomor_spt'       => '',
            'tanggal_spt'     => '2026-12-09',
            'perihal'         => 'Uji validasi kosong',
            'tanggal_mulai'   => '2026-12-10',
            'tanggal_selesai' => '2026-12-15',
            'mode_dokumen'    => 'auto',
        ]);
        $resMissing->assertStatus(302);
        $resMissing->assertSessionHas('error');

        // 2. Invalid date range (tanggal_selesai < tanggal_mulai)
        $idKabid     = $this->uuidv4();
        $kabidRoleId = $this->getOrCreateRoleId('Kepala_Bidang');
        $this->createdUserIds[] = $idKabid;
        $db = $this->db();
        $db->table('users')->insert([
            'id_user'   => $idKabid,
            'nama'      => 'Kabid Validasi',
            'email'     => 'kabval_' . substr($idKabid, -8) . '@buleleng.go.id',
            'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
            'id_opd'    => $idOpd,
            'is_active' => 1,
        ]);
        $db->table('user_roles')->insert(['id_user' => $idKabid, 'id_role' => $kabidRoleId]);

        $badNomor = '800/SPT-ERR/' . substr(uniqid(), -5) . '/2026';
        $resDate  = $this->withSession($session)->post('/spt/store', [
            'nomor_spt'       => $badNomor,
            'id_kabid_tujuan' => $idKabid,
            'tanggal_spt'     => '2026-12-09',
            'perihal'         => 'Uji tanggal terbalik',
            'tanggal_mulai'   => '2026-12-20',
            'tanggal_selesai' => '2026-12-10',
            'mode_dokumen'    => 'auto',
        ]);
        $resDate->assertStatus(302);
        $resDate->assertSessionHas('error');

        $this->dontSeeInDatabase('spt', ['nomor_spt' => $badNomor]);
    }

    public function testStoreRejectsMissingOrInvalidKabidTujuan(): void
    {
        $db          = $this->db();
        $idOpdA      = $this->createOpd('OPDKA_' . substr(uniqid(), -4), 'Dinas A');
        $idOpdB      = $this->createOpd('OPDKB_' . substr(uniqid(), -4), 'Dinas B');
        $idPimpinan  = $this->uuidv4();
        $idKabidB    = $this->uuidv4();
        $idNonKabid  = $this->uuidv4();
        $kabidRoleId = $this->getOrCreateRoleId('Kepala_Bidang');
        $arsipRoleId = $this->getOrCreateRoleId('Arsiparis');

        $this->createdUserIds[] = $idPimpinan;
        $this->createdUserIds[] = $idKabidB;
        $this->createdUserIds[] = $idNonKabid;

        $db->table('users')->insertBatch([
            [
                'id_user'   => $idPimpinan,
                'nama'      => 'Pimpinan A',
                'email'     => 'pima_' . substr($idPimpinan, -8) . '@buleleng.go.id',
                'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
                'id_opd'    => $idOpdA,
                'is_active' => 1,
            ],
            [
                'id_user'   => $idKabidB,
                'nama'      => 'Kabid OPD Lain',
                'email'     => 'kab_b_' . substr($idKabidB, -8) . '@buleleng.go.id',
                'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
                'id_opd'    => $idOpdB,
                'is_active' => 1,
            ],
            [
                'id_user'   => $idNonKabid,
                'nama'      => 'Bukan Kabid',
                'email'     => 'nonkab_' . substr($idNonKabid, -8) . '@buleleng.go.id',
                'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
                'id_opd'    => $idOpdA,
                'is_active' => 1,
            ],
        ]);
        $db->table('user_roles')->insertBatch([
            ['id_user' => $idKabidB, 'id_role' => $kabidRoleId],
            ['id_user' => $idNonKabid, 'id_role' => $arsipRoleId],
        ]);

        $session = $this->sess($idPimpinan, 'Pimpinan', $idOpdA);

        // 1. Empty id_kabid_tujuan
        $nomor1 = '800/NOKAB/' . substr(uniqid(), -5) . '/2026';
        $res1 = $this->withSession($session)->post('/spt/store', [
            'nomor_spt'       => $nomor1,
            'id_kabid_tujuan' => '',
            'tanggal_spt'     => '2026-12-09',
            'perihal'         => 'Tanpa Kabid',
            'tanggal_mulai'   => '2026-12-09',
            'tanggal_selesai' => '2026-12-12',
            'mode_dokumen'    => 'auto',
        ]);
        $res1->assertStatus(302);
        $res1->assertSessionHas('error');
        $this->dontSeeInDatabase('spt', ['nomor_spt' => $nomor1]);

        // 2. Non-Kabid user
        $nomor2 = '800/NONKAB/' . substr(uniqid(), -5) . '/2026';
        $res2 = $this->withSession($session)->post('/spt/store', [
            'nomor_spt'       => $nomor2,
            'id_kabid_tujuan' => $idNonKabid,
            'tanggal_spt'     => '2026-12-09',
            'perihal'         => 'Bukan Kabid',
            'tanggal_mulai'   => '2026-12-09',
            'tanggal_selesai' => '2026-12-12',
            'mode_dokumen'    => 'auto',
        ]);
        $res2->assertStatus(302);
        $res2->assertSessionHas('error');
        $this->dontSeeInDatabase('spt', ['nomor_spt' => $nomor2]);

        // 3. Kabid from another OPD
        $nomor3 = '800/OTHEROPD/' . substr(uniqid(), -5) . '/2026';
        $res3 = $this->withSession($session)->post('/spt/store', [
            'nomor_spt'       => $nomor3,
            'id_kabid_tujuan' => $idKabidB,
            'tanggal_spt'     => '2026-12-09',
            'perihal'         => 'Kabid OPD Lain',
            'tanggal_mulai'   => '2026-12-09',
            'tanggal_selesai' => '2026-12-12',
            'mode_dokumen'    => 'auto',
        ]);
        $res3->assertStatus(302);
        $res3->assertSessionHas('error');
        $this->dontSeeInDatabase('spt', ['nomor_spt' => $nomor3]);
    }

    public function testAssignArsiparisRefreshesAutoGeneratedSptPdf(): void
    {
        $db          = $this->db();
        $idOpd       = $this->createOpd('OPD_ASG_' . substr(uniqid(), -4), 'Dinas Arsip Uji');
        $idBidang    = $this->createBidang($idOpd, 'Bidang Pengelolaan Arsip');
        $idPimpinan  = $this->uuidv4();
        $idKabid     = $this->uuidv4();
        $idArsiparis = $this->uuidv4();

        $this->createdUserIds[]   = $idPimpinan;
        $this->createdUserIds[]   = $idKabid;
        $this->createdUserIds[]   = $idArsiparis;

        $db->table('users')->insertBatch([
            [
                'id_user'   => $idPimpinan,
                'nama'      => 'Pimpinan Dinas Arsip',
                'email'     => 'pim_' . substr($idPimpinan, -8) . '@buleleng.go.id',
                'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
                'id_opd'    => $idOpd,
                'id_bidang' => null,
                'is_active' => 1,
            ],
            [
                'id_user'   => $idKabid,
                'nama'      => 'Kabid Pengelolaan',
                'email'     => 'kab_' . substr($idKabid, -8) . '@buleleng.go.id',
                'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
                'id_opd'    => $idOpd,
                'id_bidang' => $idBidang,
                'is_active' => 1,
            ],
            [
                'id_user'   => $idArsiparis,
                'nama'      => 'Arsiparis Handal',
                'email'     => 'ars_' . substr($idArsiparis, -8) . '@buleleng.go.id',
                'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
                'id_opd'    => $idOpd,
                'id_bidang' => $idBidang,
                'is_active' => 1,
            ],
        ]);

        $db->table('user_roles')->insert([
            'id_user' => $idKabid,
            'id_role' => $this->getOrCreateRoleId('Kepala_Bidang'),
        ]);

        $nomorSpt = '800/SPT-ASG/' . substr(uniqid(), -5) . '/2026';
        $this->withSession($this->sess($idPimpinan, 'Pimpinan', $idOpd))->post('/spt/store', [
            'nomor_spt'       => $nomorSpt,
            'id_kabid_tujuan' => $idKabid,
            'tanggal_spt'     => '2026-12-09',
            'perihal'         => 'Alih media arsip kepegawaian',
            'tanggal_mulai'   => '2026-12-09',
            'tanggal_selesai' => '2026-12-15',
            'mode_dokumen'    => 'auto',
        ]);

        $sptBefore = $db->table('spt')->where('nomor_spt', $nomorSpt)->get()->getRowArray();
        $this->assertNotNull($sptBefore);
        $this->createdSptIds[] = $sptBefore['id_spt'];
        $oldFile = $sptBefore['file_spt'];
        $this->createdFiles[] = $oldFile;

        $resAssign = $this->withSession($this->sess($idKabid, 'Kepala_Bidang', $idOpd, $idBidang))
            ->post('/spt/process-assign/' . $sptBefore['id_spt'], [
                'id_user' => $idArsiparis,
            ]);

        $resAssign->assertRedirectTo('/spt');

        $sptAfter = $db->table('spt')->where('id_spt', $sptBefore['id_spt'])->get()->getRowArray();
        $this->assertSame('ditugaskan', $sptAfter['status_penugasan']);
        $this->assertStringStartsWith('spt_auto_', $sptAfter['file_spt']);
        $this->createdFiles[] = $sptAfter['file_spt'];

        $newFilePath = FCPATH . 'uploads/spt/' . $sptAfter['file_spt'];
        $this->assertFileExists($newFilePath);
        $this->assertStringStartsWith('%PDF-', (string) file_get_contents($newFilePath));
    }

    public function testCetakSptStreamsValidPdfForAuthorizedOpdAndBlocksOtherOpd(): void
    {
        $db         = $this->db();
        $idOpdA     = $this->createOpd('OPDA_' . substr(uniqid(), -4), 'Dinas A');
        $idOpdB     = $this->createOpd('OPDB_' . substr(uniqid(), -4), 'Dinas B');
        $idPimpinan = $this->uuidv4();
        $idSpt      = $this->uuidv4();

        $this->createdUserIds[] = $idPimpinan;
        $this->createdSptIds[]  = $idSpt;

        $db->table('users')->insert([
            'id_user'   => $idPimpinan,
            'nama'      => 'Pimpinan Dinas A',
            'email'     => 'pima_' . substr($idPimpinan, -8) . '@buleleng.go.id',
            'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
            'id_opd'    => $idOpdA,
            'is_active' => 1,
        ]);
        $db->table('spt')->insert([
            'id_spt'           => $idSpt,
            'id_opd'           => $idOpdA,
            'id_pimpinan'      => $idPimpinan,
            'nomor_spt'        => '800/CETAK/01/2026',
            'tanggal_spt'      => '2026-12-09',
            'perihal'          => 'Cetak SPT Uji',
            'tanggal_mulai'    => '2026-12-09',
            'tanggal_selesai'  => '2026-12-12',
            'status'           => 'Aktif',
            'status_penugasan' => 'belum_ditugaskan',
        ]);

        // Authorized same OPD
        $resOk = $this->withSession($this->sess($idPimpinan, 'Pimpinan', $idOpdA))
            ->get('/spt/cetak/' . $idSpt);
        $resOk->assertOK();
        $resOk->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $resOk->response()->getBody());

        // Blocked other OPD
        $resOther = $this->withSession($this->sess($this->uuidv4(), 'Pimpinan', $idOpdB))
            ->get('/spt/cetak/' . $idSpt);
        $resOther->assertRedirectTo('/spt');
        $resOther->assertSessionHas('error');
    }

    public function testRegeneratePdfAllowedForSameOpdPimpinanAndBlockedForNonPimpinan(): void
    {
        $db         = $this->db();
        $idOpd      = $this->createOpd('OPDR_' . substr(uniqid(), -4), 'Dinas Regenerate Uji');
        $idPimpinan = $this->uuidv4();
        $idSpt      = $this->uuidv4();

        $this->createdUserIds[] = $idPimpinan;
        $this->createdSptIds[]  = $idSpt;

        $db->table('users')->insert([
            'id_user'   => $idPimpinan,
            'nama'      => 'Pimpinan Regenerate',
            'email'     => 'pimr_' . substr($idPimpinan, -8) . '@buleleng.go.id',
            'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
            'id_opd'    => $idOpd,
            'is_active' => 1,
        ]);
        $db->table('spt')->insert([
            'id_spt'           => $idSpt,
            'id_opd'           => $idOpd,
            'id_pimpinan'      => $idPimpinan,
            'nomor_spt'        => '800/REGEN/01/2026',
            'tanggal_spt'      => '2026-12-09',
            'perihal'          => 'Regenerate PDF Uji',
            'tanggal_mulai'    => '2026-12-09',
            'tanggal_selesai'  => '2026-12-14',
            'status'           => 'Aktif',
            'status_penugasan' => 'belum_ditugaskan',
        ]);

        // Non-Pimpinan blocked by RoleFilter
        $resNonPimpinan = $this->withSession($this->sess($this->uuidv4(), 'Admin_OPD', $idOpd))
            ->post('/spt/regenerate-pdf/' . $idSpt);
        $resNonPimpinan->assertRedirect();

        // Same-OPD Pimpinan succeeds
        $resOk = $this->withSession($this->sess($idPimpinan, 'Pimpinan', $idOpd))
            ->post('/spt/regenerate-pdf/' . $idSpt);
        $resOk->assertRedirectTo('/spt/detail/' . $idSpt);

        $updatedSpt = $db->table('spt')->where('id_spt', $idSpt)->get()->getRowArray();
        $this->assertNotEmpty($updatedSpt['file_spt']);
        $this->assertStringStartsWith('spt_auto_', $updatedSpt['file_spt']);
        $this->createdFiles[] = $updatedSpt['file_spt'];

        $filePath = FCPATH . 'uploads/spt/' . $updatedSpt['file_spt'];
        $this->assertFileExists($filePath);
        $this->assertStringStartsWith('%PDF-', (string) file_get_contents($filePath));
    }

    public function testKabidScopingOnlyTargetedKabidSeesNotifiedAndCanAssignSpt(): void
    {
        $db          = $this->db();
        $idOpd       = $this->createOpd('OPD_SCP_' . substr(uniqid(), -4), 'Dinas Multi Bidang');
        $idBidangA   = $this->createBidang($idOpd, 'Bidang A (Tujuan)');
        $idBidangB   = $this->createBidang($idOpd, 'Bidang B (Lain)');
        $idPimpinan  = $this->uuidv4();
        $idKabidA    = $this->uuidv4();
        $idKabidB    = $this->uuidv4();
        $idArsiparis = $this->uuidv4();
        $kabidRoleId = $this->getOrCreateRoleId('Kepala_Bidang');

        $this->createdUserIds[]   = $idPimpinan;
        $this->createdUserIds[]   = $idKabidA;
        $this->createdUserIds[]   = $idKabidB;
        $this->createdUserIds[]   = $idArsiparis;

        $db->table('users')->insertBatch([
            [
                'id_user'   => $idPimpinan,
                'nama'      => 'Pimpinan Multi Bidang',
                'email'     => 'pim_mb_' . substr($idPimpinan, -8) . '@buleleng.go.id',
                'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
                'id_opd'    => $idOpd,
                'id_bidang' => null,
                'is_active' => 1,
            ],
            [
                'id_user'   => $idKabidA,
                'nama'      => 'Kabid Bidang A',
                'email'     => 'kaba_' . substr($idKabidA, -8) . '@buleleng.go.id',
                'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
                'id_opd'    => $idOpd,
                'id_bidang' => $idBidangA,
                'is_active' => 1,
            ],
            [
                'id_user'   => $idKabidB,
                'nama'      => 'Kabid Bidang B',
                'email'     => 'kabb_' . substr($idKabidB, -8) . '@buleleng.go.id',
                'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
                'id_opd'    => $idOpd,
                'id_bidang' => $idBidangB,
                'is_active' => 1,
            ],
            [
                'id_user'   => $idArsiparis,
                'nama'      => 'Arsiparis Bidang A',
                'email'     => 'arsa_' . substr($idArsiparis, -8) . '@buleleng.go.id',
                'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
                'id_opd'    => $idOpd,
                'id_bidang' => $idBidangA,
                'is_active' => 1,
            ],
        ]);
        $db->table('user_roles')->insertBatch([
            ['id_user' => $idKabidA, 'id_role' => $kabidRoleId],
            ['id_user' => $idKabidB, 'id_role' => $kabidRoleId],
        ]);

        $nomorSpt = '800/TARGET-A/' . substr(uniqid(), -5) . '/2026';
        $this->withSession($this->sess($idPimpinan, 'Pimpinan', $idOpd))->post('/spt/store', [
            'nomor_spt'       => $nomorSpt,
            'id_kabid_tujuan' => $idKabidA,
            'tanggal_spt'     => '2026-12-09',
            'perihal'         => 'Penugasan Khusus Bidang A',
            'tanggal_mulai'   => '2026-12-09',
            'tanggal_selesai' => '2026-12-16',
            'mode_dokumen'    => 'auto',
        ]);

        $spt = $db->table('spt')->where('nomor_spt', $nomorSpt)->get()->getRowArray();
        $this->assertNotNull($spt);
        $this->createdSptIds[] = $spt['id_spt'];
        $this->createdFiles[]  = $spt['file_spt'];

        // Notification sent ONLY to Kabid A, NOT Kabid B
        $this->seeInDatabase('notifications', ['id_user' => $idKabidA, 'reference_id' => $spt['id_spt']]);
        $this->dontSeeInDatabase('notifications', ['id_user' => $idKabidB, 'reference_id' => $spt['id_spt']]);

        // SPT Index visibility: Kabid A sees it, Kabid B does not
        $resIndexA = $this->withSession($this->sess($idKabidA, 'Kepala_Bidang', $idOpd, $idBidangA))->get('/spt');
        $resIndexA->assertOK();
        $resIndexA->assertSee($nomorSpt);

        $resIndexB = $this->withSession($this->sess($idKabidB, 'Kepala_Bidang', $idOpd, $idBidangB))->get('/spt');
        $resIndexB->assertOK();
        $this->assertStringNotContainsString($nomorSpt, $resIndexB->getBody());

        // Kabid B cannot access assign or process-assign
        $resAssignB = $this->withSession($this->sess($idKabidB, 'Kepala_Bidang', $idOpd, $idBidangB))
            ->get('/spt/assign/' . $spt['id_spt']);
        $resAssignB->assertRedirectTo('/spt');
        $resAssignB->assertSessionHas('error');

        $resProcB = $this->withSession($this->sess($idKabidB, 'Kepala_Bidang', $idOpd, $idBidangB))
            ->post('/spt/process-assign/' . $spt['id_spt'], ['id_user' => $idArsiparis]);
        $resProcB->assertRedirectTo('/spt');
        $resProcB->assertSessionHas('error');

        // Kabid A CAN access assign and process-assign
        $resProcA = $this->withSession($this->sess($idKabidA, 'Kepala_Bidang', $idOpd, $idBidangA))
            ->post('/spt/process-assign/' . $spt['id_spt'], ['id_user' => $idArsiparis]);
        $resProcA->assertRedirectTo('/spt');
        $this->seeInDatabase('spt', ['id_spt' => $spt['id_spt'], 'status_penugasan' => 'ditugaskan']);

        $sptAfter = $db->table('spt')->where('id_spt', $spt['id_spt'])->get()->getRowArray();
        $this->createdFiles[] = $sptAfter['file_spt'];
    }

    public function testAutoGeneratedSptHasTteBarcodePdfAndPublicVerification(): void
    {
        $db         = $this->db();
        $idOpd      = $this->createOpd('OPD_TTE_' . substr(uniqid(), -4), 'Dinas Pariwisata', 'Jl. Veteran No. 23 Singaraja');
        $idBidang   = $this->createBidang($idOpd, 'Bidang Destinasi Pariwisata');
        $idPimpinan = $this->uuidv4();
        $idKabid    = $this->uuidv4();
        $kabidRole  = $this->getOrCreateRoleId('Kepala_Bidang');

        $this->createdUserIds[]   = $idPimpinan;
        $this->createdUserIds[]   = $idKabid;

        $db->table('users')->insertBatch([
            [
                'id_user'   => $idPimpinan,
                'nama'      => 'Gede Pimpinan Dispar',
                'email'     => 'pimtte_' . substr($idPimpinan, -8) . '@buleleng.go.id',
                'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
                'id_opd'    => $idOpd,
                'id_bidang' => null,
                'is_active' => 1,
            ],
            [
                'id_user'   => $idKabid,
                'nama'      => 'Kadek Kabid Dispar',
                'email'     => 'kabtte_' . substr($idKabid, -8) . '@buleleng.go.id',
                'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
                'id_opd'    => $idOpd,
                'id_bidang' => $idBidang,
                'is_active' => 1,
            ],
        ]);
        $db->table('user_roles')->insert(['id_user' => $idKabid, 'id_role' => $kabidRole]);

        $nomorSpt = '800/SPT-TTE/' . substr(uniqid(), -5) . '/2026';
        $resStore = $this->withSession($this->sess($idPimpinan, 'Pimpinan', $idOpd))
            ->post('/spt/store', [
                'nomor_spt'       => $nomorSpt,
                'id_kabid_tujuan' => $idKabid,
                'tanggal_spt'     => '2026-12-15',
                'perihal'         => 'Digitalisasi arsip destinasi wisata 2026',
                'tanggal_mulai'   => '2026-12-15',
                'tanggal_selesai' => '2026-12-20',
                'mode_dokumen'    => 'auto',
            ]);
        $resStore->assertRedirectTo('/spt');

        $spt = $db->table('spt')->where('nomor_spt', $nomorSpt)->get()->getRowArray();
        $this->assertNotNull($spt);
        $this->createdSptIds[] = $spt['id_spt'];
        $this->createdFiles[]  = $spt['file_spt'];

        $this->assertMatchesRegularExpression('/^[a-f0-9]{40}$/', (string) $spt['tte_token']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $spt['tte_hash']);
        $this->assertNotEmpty($spt['tte_signed_at']);

        // Render HTML template SPT untuk memastikan QR TTE tampil & Kode TTE / SHA-256 tidak tercetak di kotak TTE
        $generator = new \App\Services\SptPdfGeneratorService($db);
        $html      = view('spt/pdf_template', $generator->buildViewData($spt));
        $this->assertStringContainsString('QR Code TTE SPT', $html);
        $this->assertStringContainsString('Ditandatangani Secara Elektronik', $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringContainsString('DINAS PARIWISATA', $html);
        $this->assertStringNotContainsString('Kode TTE:', $html);
        $this->assertStringNotContainsString('SHA-256:', $html);
        $this->assertStringNotContainsString('alt="BSrE"', $html);
        $this->assertStringNotContainsString('Tidak Tersertifikasi', $html);
        $this->assertStringContainsString('TTE Internal SIAMA', $html);

        // Detail page menampilkan tombol Verifikasi TTE
        $detailRes = $this->withSession($this->sess($idPimpinan, 'Pimpinan', $idOpd))
            ->get('/spt/detail/' . $spt['id_spt']);
        $detailRes->assertOK();
        $this->assertStringContainsString('/verifikasi-spt/' . $spt['tte_token'], $detailRes->getBody());

        // Verifikasi publik tanpa login mengembalikan 200 dengan info lengkap
        $publicRes = $this->withSession([])->get('/verifikasi-spt/' . $spt['tte_token']);
        $publicRes->assertOK();
        $publicBody = $publicRes->getBody();
        $this->assertStringContainsString('Dokumen SPT Sah &amp; Terverifikasi Secara Elektronik', $publicBody);
        $this->assertStringContainsString($nomorSpt, $publicBody);
        $this->assertStringContainsString('Dinas Pariwisata', $publicBody);
        $this->assertStringContainsString('Gede Pimpinan Dispar', $publicBody);
        $this->assertStringContainsString($spt['tte_hash'], $publicBody);

        // Token invalid mengembalikan 404
        $invalidRes = $this->withSession([])->get('/verifikasi-spt/token-spt-tidak-valid');
        $invalidRes->assertStatus(404);
        $this->assertStringContainsString('Dokumen SPT Tidak Valid', $invalidRes->getBody());
    }

    public function testPimpinanCanDeleteSptAndNonPimpinanOrLinkedSptIsBlocked(): void
    {
        $db         = $this->db();
        $idOpdA     = $this->createOpd('OPDDA_' . substr(uniqid(), -4), 'Dinas Hapus A');
        $idOpdB     = $this->createOpd('OPDDB_' . substr(uniqid(), -4), 'Dinas Hapus B');
        $idBidang   = $this->createBidang($idOpdA, 'Bidang Hapus');
        $idPimpinan = $this->uuidv4();
        $idKabid    = $this->uuidv4();
        $kabidRole  = $this->getOrCreateRoleId('Kepala_Bidang');

        $this->createdUserIds[]   = $idPimpinan;
        $this->createdUserIds[]   = $idKabid;

        $db->table('users')->insertBatch([
            [
                'id_user'   => $idPimpinan,
                'nama'      => 'Pimpinan Hapus',
                'email'     => 'pimdel_' . substr($idPimpinan, -8) . '@buleleng.go.id',
                'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
                'id_opd'    => $idOpdA,
                'id_bidang' => null,
                'is_active' => 1,
            ],
            [
                'id_user'   => $idKabid,
                'nama'      => 'Kabid Hapus',
                'email'     => 'kabdel_' . substr($idKabid, -8) . '@buleleng.go.id',
                'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
                'id_opd'    => $idOpdA,
                'id_bidang' => $idBidang,
                'is_active' => 1,
            ],
        ]);
        $db->table('user_roles')->insert(['id_user' => $idKabid, 'id_role' => $kabidRole]);

        $nomorSpt = '800/SPT-DEL/' . substr(uniqid(), -5) . '/2026';
        $this->withSession($this->sess($idPimpinan, 'Pimpinan', $idOpdA))
            ->post('/spt/store', [
                'nomor_spt'       => $nomorSpt,
                'id_kabid_tujuan' => $idKabid,
                'tanggal_spt'     => '2026-12-15',
                'perihal'         => 'SPT Uji Hapus',
                'tanggal_mulai'   => '2026-12-15',
                'tanggal_selesai' => '2026-12-18',
                'mode_dokumen'    => 'auto',
            ]);

        $spt = $db->table('spt')->where('nomor_spt', $nomorSpt)->get()->getRowArray();
        $this->assertNotNull($spt);
        $this->createdSptIds[] = $spt['id_spt'];
        $this->createdFiles[]  = $spt['file_spt'];

        $pdfPath = FCPATH . 'uploads/spt/' . $spt['file_spt'];
        $this->assertFileExists($pdfPath);

        // 1. Pimpinan melihat tombol hapus di index & detail, sedangkan Kabid tidak
        $resIdxPim = $this->withSession($this->sess($idPimpinan, 'Pimpinan', $idOpdA))->get('/spt');
        $resIdxPim->assertOK();
        $this->assertStringContainsString('confirmDeleteSpt', $resIdxPim->getBody());
        $this->assertStringContainsString('formDeleteSpt', $resIdxPim->getBody());

        $resDetPim = $this->withSession($this->sess($idPimpinan, 'Pimpinan', $idOpdA))->get('/spt/detail/' . $spt['id_spt']);
        $resDetPim->assertOK();
        $this->assertStringContainsString('Hapus SPT', $resDetPim->getBody());

        $resDetKabid = $this->withSession($this->sess($idKabid, 'Kepala_Bidang', $idOpdA, $idBidang))->get('/spt/detail/' . $spt['id_spt']);
        $resDetKabid->assertOK();
        $this->assertStringNotContainsString('Hapus SPT', $resDetKabid->getBody());

        // 2. Non-Pimpinan & Pimpinan OPD lain ditolak
        $resKabidDel = $this->withSession($this->sess($idKabid, 'Kepala_Bidang', $idOpdA, $idBidang))
            ->post('/spt/delete/' . $spt['id_spt']);
        $resKabidDel->assertRedirect();
        $this->seeInDatabase('spt', ['id_spt' => $spt['id_spt']]);

        $resOtherOpdDel = $this->withSession($this->sess($this->uuidv4(), 'Pimpinan', $idOpdB))
            ->post('/spt/delete/' . $spt['id_spt']);
        $resOtherOpdDel->assertRedirectTo('/spt');
        $resOtherOpdDel->assertSessionHas('error');
        $this->seeInDatabase('spt', ['id_spt' => $spt['id_spt']]);

        // 3. Pimpinan OPD yang sama berhasil menghapus SPT + file PDF fisiknya
        $resDelOk = $this->withSession($this->sess($idPimpinan, 'Pimpinan', $idOpdA))
            ->post('/spt/delete/' . $spt['id_spt']);
        $resDelOk->assertRedirectTo('/spt');
        $resDelOk->assertSessionHas('success');
        $this->dontSeeInDatabase('spt', ['id_spt' => $spt['id_spt']]);
        $this->assertFileDoesNotExist($pdfPath);
    }
}
