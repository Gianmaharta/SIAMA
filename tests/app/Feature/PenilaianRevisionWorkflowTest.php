<?php

namespace Tests\App\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

class PenilaianRevisionWorkflowTest extends CIUnitTestCase
{
    use FeatureTestTrait;
    use DatabaseTestTrait;

    protected $DBGroup     = 'tests';
    protected $migrate     = false;
    protected $migrateOnce = false;
    protected $refresh     = false;
    protected $seed        = '';

    protected array $createdArsipIds   = [];
    protected array $createdUserIds    = [];
    protected array $createdOpdIds     = [];
    protected array $createdBidangIds  = [];
    protected array $createdKlasIds    = [];
    protected array $createdFiles      = [];
    protected array $tempFiles         = [];

    protected function db()
    {
        return \Config\Database::connect('tests');
    }

    protected function uuidv7(): string
    {
        helper('uuid');
        return generate_uuidv7();
    }

    protected function uuidv4(): string
    {
        return $this->uuidv7();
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

    protected function sess(string $userId, string $role, int|string|null $opdId = null, int|string|null $bidangId = null): array
    {
        return [
            'user_id'             => $userId,
            'email'               => 'u_' . substr($userId, -8) . '@buleleng.go.id',
            'nama_lengkap'        => 'User Uji',
            'nama'                => 'User Uji',
            'nama_role'           => $role,
            'id_role'             => '1',
            'id_opd'              => $opdId,
            'id_bidang'           => $bidangId,
            'isLoggedIn'          => true,
            'is_default_password' => 0,
        ];
    }

    protected function createValidPdfTempFile(string $label = 'Test PDF'): string
    {
        $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'siama_test_' . uniqid() . '.pdf';
        $pdf     = new \FPDF();
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Cell(0, 10, $label);
        $pdf->Output('F', $tmpPath);
        $this->tempFiles[] = $tmpPath;

        return $tmpPath;
    }

    protected function seedFixture(): array
    {
        $db           = $this->db();
        $idAdminPem   = $this->uuidv7();
        $idArsiparis  = $this->uuidv7();
        $idArsip      = $this->uuidv7();
        $adminRoleId  = $this->getOrCreateRoleId('Admin_Pemkab');
        $arsipRoleId  = $this->getOrCreateRoleId('Arsiparis');

        $db->table('opd')->insert([
            'kode_opd' => 'OPD_REV_' . substr(uniqid(), -4),
            'nama_opd' => 'Dinas Kominfosanti Uji Revisi',
        ]);
        $idOpd = (int) $db->insertID();

        $db->table('bidang')->insert([
            'id_opd'      => $idOpd,
            'nama_bidang' => 'Bidang Pengelolaan Arsip',
        ]);
        $idBidang = (int) $db->insertID();

        $db->table('kode_klasifikasi')->insert([
            'kode'             => '400.' . substr(uniqid(), -4),
            'nama_klasifikasi' => 'Klasifikasi Uji',
        ]);
        $idKlas = (int) $db->insertID();

        $this->createdOpdIds[]    = $idOpd;
        $this->createdBidangIds[] = $idBidang;
        $this->createdKlasIds[]   = $idKlas;
        $this->createdUserIds[]   = $idAdminPem;
        $this->createdUserIds[]   = $idArsiparis;
        $this->createdArsipIds[]  = $idArsip;

        $db->table('users')->insertBatch([
            [
                'id_user'   => $idAdminPem,
                'nama'      => 'Admin Pemkab Uji',
                'email'     => 'admpem_' . substr($idAdminPem, -8) . '@buleleng.go.id',
                'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
                'id_opd'    => null,
                'id_bidang' => null,
                'is_active' => 1,
            ],
            [
                'id_user'   => $idArsiparis,
                'nama'      => 'Arsiparis Uji',
                'email'     => 'arsip_' . substr($idArsiparis, -8) . '@buleleng.go.id',
                'password'  => password_hash('Pass123!', PASSWORD_DEFAULT),
                'id_opd'    => $idOpd,
                'id_bidang' => $idBidang,
                'is_active' => 1,
            ],
        ]);
        $db->table('user_roles')->insertBatch([
            ['id_user' => $idAdminPem, 'id_role' => $adminRoleId],
            ['id_user' => $idArsiparis, 'id_role' => $arsipRoleId],
        ]);

        $uploadDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'arsip' . DIRECTORY_SEPARATOR;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $existingFile = 'wm_existing_' . substr($idArsip, 0, 8) . '.pdf';
        copy($this->createValidPdfTempFile('Existing Watermarked PDF'), $uploadDir . $existingFile);
        $this->createdFiles[] = $existingFile;

        $db->table('arsip')->insert([
            'id_arsip'            => $idArsip,
            'id_opd'              => $idOpd,
            'id_bidang'           => $idBidang,
            'id_kode_klasifikasi' => $idKlas,
            'nomor_arsip'         => 'ARS/REV/' . substr(uniqid(), -5),
            'nama_arsip'          => 'Dokumen Uji Revisi',
            'kurun_waktu'         => '2026',
            'jumlah'              => 1,
            'kondisi'             => 'Baik',
            'file_arsip'          => $existingFile,
            'is_watermarked'      => 1,
            'watermark_source'    => 'system',
            'id_user_upload'      => $idArsiparis,
            'created_by'          => $idArsiparis,
            'status_verifikasi'   => 'Selesai',
            'status_autentikasi'  => 'Belum Dinilai',
            'created_at'          => date('Y-m-d H:i:s'),
        ]);

        return [
            'id_opd'       => $idOpd,
            'id_bidang'    => $idBidang,
            'id_klas'      => $idKlas,
            'id_admin'     => $idAdminPem,
            'id_arsiparis' => $idArsiparis,
            'id_arsip'     => $idArsip,
            'file_arsip'   => $existingFile,
        ];
    }

    protected function tearDown(): void
    {
        $_FILES = [];
        \Config\Services::resetSingle('superglobals');
        $db = $this->db();

        if (!empty($this->createdArsipIds)) {
            if ($db->tableExists('notifications')) {
                $db->table('notifications')->whereIn('reference_id', $this->createdArsipIds)->delete();
            }
            $db->table('arsip')->whereIn('id_arsip', $this->createdArsipIds)->delete();
        }
        if (!empty($this->createdUserIds)) {
            $db->table('user_roles')->whereIn('id_user', $this->createdUserIds)->delete();
            $db->table('users')->whereIn('id_user', $this->createdUserIds)->delete();
        }
        if (!empty($this->createdBidangIds)) {
            $db->table('bidang')->whereIn('id_bidang', $this->createdBidangIds)->delete();
        }
        if (!empty($this->createdKlasIds)) {
            $db->table('kode_klasifikasi')->whereIn('id_kode_klasifikasi', $this->createdKlasIds)->delete();
        }
        if (!empty($this->createdOpdIds)) {
            $db->table('opd')->whereIn('id_opd', $this->createdOpdIds)->delete();
        }

        foreach ($this->createdFiles as $f) {
            if (!empty($f)) {
                $p = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'arsip' . DIRECTORY_SEPARATOR . basename($f);
                if (is_file($p)) {
                    @unlink($p);
                }
            }
        }
        foreach ($this->tempFiles as $tmp) {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }

        parent::tearDown();
    }

    public function testRevisiMetadataUpdatesStatusNotifiesArsiparisAndResetsOnUpdate(): void
    {
        $fx = $this->seedFixture();
        $db = $this->db();

        // 1. Admin Pemkab gives 'Revisi Metadata'
        $resPenilaian = $this->withSession($this->sess($fx['id_admin'], 'Admin_Pemkab'))
            ->post('/penilaian/store/' . $fx['id_arsip'], [
                'skor_prioritas'     => 65,
                'status_autentikasi' => 'Revisi Metadata',
                'catatan_penilaian'  => 'Perbaiki kode klasifikasi dan judul arsip',
            ]);
        $resPenilaian->assertRedirectTo('/penilaian');

        $this->seeInDatabase('arsip', [
            'id_arsip'           => $fx['id_arsip'],
            'status_autentikasi' => 'Revisi Metadata',
            'status_verifikasi'  => 'Revisi',
        ]);
        $this->seeInDatabase('notifications', [
            'id_user'      => $fx['id_arsiparis'],
            'reference_id' => $fx['id_arsip'],
            'type'         => 'penilaian',
        ]);

        // 2. Arsiparis opens edit page and sees revision banner & notes, and Status Verifikasi is read-only (no <select name="status_verifikasi">)
        $sessArsiparis = $this->sess($fx['id_arsiparis'], 'Arsiparis', $fx['id_opd'], $fx['id_bidang']);
        $resEdit = $this->withSession($sessArsiparis)->get('/arsip/edit/' . $fx['id_arsip']);
        $resEdit->assertOK();
        $resEdit->assertSee('Permintaan Revisi Metadata oleh Admin Pemkab');
        $resEdit->assertSee('Perbaiki kode klasifikasi dan judul arsip');
        $this->assertStringNotContainsString('name="status_verifikasi"', $resEdit->getBody());

        // 3. Arsiparis updates metadata WITHOUT re-uploading file (even if trying to forge status_verifikasi = Selesai)
        $resUpdate = $this->withSession($sessArsiparis)->post('/arsip/update/' . $fx['id_arsip'], [
            'nomor_arsip'         => 'ARS/REV/FIXED',
            'nama_arsip'          => 'Dokumen Uji Revisi (Diperbaiki)',
            'id_kode_klasifikasi' => $fx['id_klas'],
            'id_bidang'           => $fx['id_bidang'],
            'kurun_waktu'         => '2026',
            'kondisi'             => 'Baik',
            'status_verifikasi'   => 'Selesai',
            'generate_watermark'  => '1',
        ]);
        $resUpdate->assertRedirectTo('/arsip');

        $updated = $db->table('arsip')->where('id_arsip', $fx['id_arsip'])->get()->getRowArray();
        $this->assertSame('Belum Dinilai', $updated['status_autentikasi']);
        $this->assertSame('Menunggu', $updated['status_verifikasi']);
        // Must NOT double-watermark existing file
        $this->assertSame($fx['file_arsip'], $updated['file_arsip']);
        $this->assertSame(1, (int) $updated['is_watermarked']);

        // Admin Pemkab receives re-evaluation notification
        $this->seeInDatabase('notifications', [
            'id_user'      => $fx['id_admin'],
            'reference_id' => $fx['id_arsip'],
            'type'         => 'penilaian',
        ]);
    }

    public function testDitolakRequiresReuploadRegeneratesWatermarkAndResetsStatus(): void
    {
        $fx = $this->seedFixture();
        $db = $this->db();

        // 1. Admin Pemkab sets 'Ditolak'
        $resPenilaian = $this->withSession($this->sess($fx['id_admin'], 'Admin_Pemkab'))
            ->post('/penilaian/store/' . $fx['id_arsip'], [
                'skor_prioritas'     => 30,
                'status_autentikasi' => 'Ditolak',
                'catatan_penilaian'  => 'Hasil scan buram, harap pindai ulang',
            ]);
        $resPenilaian->assertRedirectTo('/penilaian');

        $this->seeInDatabase('arsip', [
            'id_arsip'           => $fx['id_arsip'],
            'status_autentikasi' => 'Ditolak',
            'status_verifikasi'  => 'Ditolak',
        ]);

        // 2. Arsiparis tries to update WITHOUT uploading a new file -> blocked
        $sessArsiparis = $this->sess($fx['id_arsiparis'], 'Arsiparis', $fx['id_opd'], $fx['id_bidang']);
        $resNoFile = $this->withSession($sessArsiparis)->post('/arsip/update/' . $fx['id_arsip'], [
            'nomor_arsip'         => 'ARS/REV/NOFILE',
            'nama_arsip'          => 'Dokumen Tanpa Upload Ulang',
            'id_kode_klasifikasi' => $fx['id_klas'],
            'id_bidang'           => $fx['id_bidang'],
            'kurun_waktu'         => '2026',
            'kondisi'             => 'Baik',
            'generate_watermark'  => '1',
        ]);
        $resNoFile->assertStatus(302);
        $resNoFile->assertSessionHas('error');
        $this->seeInDatabase('arsip', [
            'id_arsip'           => $fx['id_arsip'],
            'status_autentikasi' => 'Ditolak',
        ]);

        // 3. Arsiparis uploads a fresh valid PDF with generate_watermark = '1'
        $newPdfPath = $this->createValidPdfTempFile('Rescanned Clean PDF');
        $_FILES = [
            'file_arsip' => [
                'name'     => 'rescan_clean.pdf',
                'type'     => 'application/pdf',
                'size'     => filesize($newPdfPath),
                'tmp_name' => $newPdfPath,
                'error'    => UPLOAD_ERR_OK,
            ],
        ];
        \Config\Services::resetSingle('superglobals');
        \Config\Services::resetSingle('incomingrequest');
        \Config\Services::resetSingle('request');

        $resReupload = $this->withSession($sessArsiparis)->post('/arsip/update/' . $fx['id_arsip'], [
            'nomor_arsip'         => 'ARS/REV/RESCAN',
            'nama_arsip'          => 'Dokumen Hasil Pindai Ulang',
            'id_kode_klasifikasi' => $fx['id_klas'],
            'id_bidang'           => $fx['id_bidang'],
            'kurun_waktu'         => '2026',
            'kondisi'             => 'Baik',
            'generate_watermark'  => '1',
        ]);
        $this->assertNull(session()->getFlashdata('error'), (string) session()->getFlashdata('error'));
        $resReupload->assertRedirectTo('/arsip');

        $updated = $db->table('arsip')->where('id_arsip', $fx['id_arsip'])->get()->getRowArray();
        $this->createdFiles[] = $updated['file_arsip'];

        $this->assertSame('Belum Dinilai', $updated['status_autentikasi']);
        $this->assertSame('Menunggu', $updated['status_verifikasi']);
        $this->assertNotSame($fx['file_arsip'], $updated['file_arsip']);
        $this->assertStringStartsWith('wm_', $updated['file_arsip']);
        $this->assertSame(1, (int) $updated['is_watermarked']);
        $this->assertSame('system', $updated['watermark_source']);

        $newStoredPath = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'arsip' . DIRECTORY_SEPARATOR . $updated['file_arsip'];
        $this->assertFileExists($newStoredPath);
        $this->assertStringStartsWith('%PDF-', (string) file_get_contents($newStoredPath));

        // Old rejected file should be removed
        $oldStoredPath = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'arsip' . DIRECTORY_SEPARATOR . $fx['file_arsip'];
        $this->assertFileDoesNotExist($oldStoredPath);

        // Admin Pemkab receives re-evaluation notification
        $this->seeInDatabase('notifications', [
            'id_user'      => $fx['id_admin'],
            'reference_id' => $fx['id_arsip'],
            'type'         => 'penilaian',
        ]);
    }

    public function testMenungguVerifikasiLanjutanAndLolosEvaluasiSyncStatusAndNotify(): void
    {
        $fx = $this->seedFixture();

        // 1. Menunggu Verifikasi Lanjutan -> status_verifikasi = 'Menunggu'
        $this->withSession($this->sess($fx['id_admin'], 'Admin_Pemkab'))
            ->post('/penilaian/store/' . $fx['id_arsip'], [
                'skor_prioritas'     => 75,
                'status_autentikasi' => 'Menunggu Verifikasi Lanjutan',
                'catatan_penilaian'  => 'Perlu pengecekan dokumen asli',
            ])
            ->assertRedirectTo('/penilaian');

        $this->seeInDatabase('arsip', [
            'id_arsip'           => $fx['id_arsip'],
            'status_autentikasi' => 'Menunggu Verifikasi Lanjutan',
            'status_verifikasi'  => 'Menunggu',
        ]);
        $this->seeInDatabase('notifications', [
            'id_user'      => $fx['id_arsiparis'],
            'reference_id' => $fx['id_arsip'],
            'type'         => 'penilaian',
        ]);

        // 2. Lolos Evaluasi -> status_verifikasi = 'Selesai'
        $this->withSession($this->sess($fx['id_admin'], 'Admin_Pemkab'))
            ->post('/penilaian/store/' . $fx['id_arsip'], [
                'skor_prioritas'     => 92,
                'status_autentikasi' => 'Lolos Evaluasi',
                'catatan_penilaian'  => 'Dokumen lengkap dan jelas',
            ])
            ->assertRedirectTo('/penilaian');

        $this->seeInDatabase('arsip', [
            'id_arsip'           => $fx['id_arsip'],
            'status_autentikasi' => 'Lolos Evaluasi',
            'status_verifikasi'  => 'Selesai',
        ]);
    }
}
