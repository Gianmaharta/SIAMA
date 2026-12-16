<?php

namespace Tests\App\Feature;

use App\Services\BeritaAcaraTteService;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\SiamaTestCase;

class BeritaAcaraTteBarcodeTest extends SiamaTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected array $roleIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->roleIds = $this->seedCoreRoles();
    }

    private function createOpdRecord(string $namaOpd, string $alamat): string
    {
        $idOpd = $this->uuidv4();
        $this->db()->table('opd')->insert([
            'id_opd'           => $idOpd,
            'kode_opd'         => 'OPD-' . substr(bin2hex(random_bytes(3)), 0, 6),
            'nama_opd'         => $namaOpd,
            'alamat'           => $alamat,
            'kuota_storage_mb' => 1000,
            'is_active'        => 1,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);

        return $idOpd;
    }

    private function createUserRecord(string $idOpd, string $nama, string $emailPrefix): string
    {
        $idUser = $this->uuidv4();
        $this->db()->table('users')->insert([
            'id_user'             => $idUser,
            'email'               => $emailPrefix . '.' . substr($idUser, 0, 6) . '@buleleng.test',
            'password'            => password_hash('Secret123!', PASSWORD_BCRYPT),
            'nama'                => $nama,
            'id_opd'              => $idOpd,
            'is_active'           => 1,
            'is_default_password' => 0,
            'created_at'          => date('Y-m-d H:i:s'),
        ]);

        return $idUser;
    }

    private function createFullBaSeed(string $namaOpd, string $alamatOpd, string $status = 'Draf_Kabid', string $nomorBa = '001/BA/TEST/2026'): array
    {
        $db          = $this->db();
        $idOpd       = $this->createOpdRecord($namaOpd, $alamatOpd);
        $idPelaksana = $this->createUserRecord($idOpd, 'Ni Luh Arsiparis', 'arsiparis');
        $idKabid     = $this->createUserRecord($idOpd, 'Made Kabid Verifikator', 'kabid');
        $idPimpinan  = $this->createUserRecord($idOpd, 'Drs. Ketut Pimpinan', 'pimpinan');

        $idBa    = $this->uuidv4();
        $idArsip = $this->uuidv4();
        $idKlas  = $this->uuidv4();

        $db->table('kode_klasifikasi')->insert([
            'id_kode_klasifikasi' => $idKlas,
            'kode'                => '400.1.' . substr(bin2hex(random_bytes(2)), 0, 3),
            'nama_klasifikasi'    => 'Kearsipan Umum',
        ]);

        $db->table('arsip')->insert([
            'id_arsip'            => $idArsip,
            'id_opd'              => $idOpd,
            'id_kode_klasifikasi' => $idKlas,
            'nomor_arsip'         => 'ARS/' . substr($idArsip, 0, 6) . '/2026',
            'nama_arsip'          => 'Dokumen Alih Media ' . $namaOpd,
            'kurun_waktu'         => '2026',
            'jumlah'              => 3,
            'kondisi'             => 'Baik',
            'is_watermarked'      => 1,
            'status_verifikasi'   => 'Selesai',
            'id_user_upload'      => $idPelaksana,
            'created_by'          => $idPelaksana,
            'created_at'          => date('Y-m-d H:i:s'),
        ]);

        $db->table('berita_acara')->insert([
            'id_berita_acara'    => $idBa,
            'id_opd'             => $idOpd,
            'nomor_ba'           => $nomorBa,
            'tanggal_ba'         => '2026-12-15',
            'status_persetujuan' => $status,
            'id_pelaksana'       => $idPelaksana,
            'id_kabid'           => in_array($status, ['Draf_Pimpinan', 'Selesai'], true) ? $idKabid : null,
            'kabid_verified_at'  => in_array($status, ['Draf_Pimpinan', 'Selesai'], true) ? '2026-12-15 09:15:00' : null,
            'id_pimpinan'        => $status === 'Selesai' ? $idPimpinan : null,
            'created_at'         => '2026-12-15 08:30:00',
            'updated_at'         => '2026-12-15 09:15:00',
        ]);

        $db->table('berita_acara_detail')->insert([
            'id_berita_acara' => $idBa,
            'id_arsip'        => $idArsip,
        ]);

        $db->table('arsip')->where('id_arsip', $idArsip)->update(['id_berita_acara' => $idBa]);

        return [
            'id_ba'        => $idBa,
            'id_opd'       => $idOpd,
            'id_arsip'     => $idArsip,
            'id_pelaksana' => $idPelaksana,
            'id_kabid'     => $idKabid,
            'id_pimpinan'  => $idPimpinan,
            'nomor_ba'     => $nomorBa,
        ];
    }

    public function testTteServiceFormattersAndQrPngGeneration(): void
    {
        $service = new BeritaAcaraTteService();

        $this->assertSame('Selasa, tanggal lima belas, bulan Desember, tahun dua ribu dua puluh enam', $service->formatTanggalTerbilang('2026-12-15'));
        $this->assertSame('Kepala Dinas Pariwisata', $service->formatJabatanPimpinan('Dinas Pariwisata'));
        $this->assertSame('Camat Banjar', $service->formatJabatanPimpinan('Kecamatan Banjar'));
        $this->assertSame('Inspektur Daerah Kabupaten Buleleng', $service->formatJabatanPimpinan('Inspektorat Daerah'));
        $this->assertSame('Sekretaris DPRD Kabupaten Buleleng', $service->formatJabatanPimpinan('Sekretariat DPRD'));

        $qrUri = $service->generateQrDataUri('https://siama.test/verifikasi-ba/abc123');
        $this->assertStringStartsWith('data:image/png;base64,', $qrUri);

        $rawPng = base64_decode(substr($qrUri, strlen('data:image/png;base64,')));
        $this->assertNotFalse($rawPng);
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $rawPng);
    }

    public function testBr11UnapprovedBaHasNoTteBarcodeInDbDetailAndPdf(): void
    {
        $seed = $this->createFullBaSeed(
            'Dinas Pariwisata',
            'Jl. Veteran No. 23 Singaraja',
            'Draf_Pimpinan',
            '010/BA/DISPAR/2026'
        );

        $row = $this->db()->table('berita_acara')->where('id_berita_acara', $seed['id_ba'])->get()->getRowArray();
        $this->assertNull($row['tte_token']);
        $this->assertNull($row['tte_hash']);
        $this->assertNull($row['tte_signed_at']);

        $sessionPimpinan = $this->sess($seed['id_pimpinan'], 'pim@dispar.test', 'Drs. Ketut Pimpinan', 'Pimpinan', $seed['id_opd']);

        $detailRes = $this->withSession($sessionPimpinan)->get('/berita-acara/detail/' . $seed['id_ba']);
        $detailRes->assertOK();
        $detailBody = $detailRes->getBody();
        $this->assertStringNotContainsString('Terverifikasi TTE Elektronik', $detailBody);
        $this->assertStringNotContainsString('QR Barcode TTE Berita Acara', $detailBody);

        $pdfRes = $this->withSession($sessionPimpinan)->get('/berita-acara/cetak/' . $seed['id_ba']);
        $pdfRes->assertStatus(200);
        $pdfBinary = (string) $pdfRes->response()->getBody();
        $this->assertStringStartsWith('%PDF-', $pdfBinary);

        // Render view HTML untuk memastikan penanda draf tampil & tidak ada teks TTE
        $baModel = new \App\Models\BeritaAcaraModel();
        $baData  = $baModel->getBeritaAcaraWithRelations($seed['id_ba']);
        $html    = view('berita_acara/cetak_pdf', [
            'ba'              => $baData,
            'arsip_detail'    => [],
            'is_approved'     => false,
            'nama_opd'        => 'Dinas Pariwisata',
            'alamat_opd'      => 'Jl. Veteran No. 23 Singaraja',
            'jabatan_pimpinan' => 'Kepala Dinas Pariwisata',
        ]);
        $this->assertStringContainsString('BELUM DISAHKAN SECARA ELEKTRONIK', $html);
        $this->assertStringNotContainsString('Ditandatangani Secara Elektronik', $html);
    }

    public function testPimpinanApprovalGeneratesTteBarcodeDetailPdfAndPublicVerification(): void
    {
        $seed = $this->createFullBaSeed(
            'Dinas Pariwisata',
            'Jl. Veteran No. 23 Singaraja',
            'Draf_Pimpinan',
            '025/BA/DISPAR/2026'
        );

        $sessionPimpinan = $this->sess($seed['id_pimpinan'], 'pim@dispar.test', 'Drs. Ketut Pimpinan', 'Pimpinan', $seed['id_opd']);

        $approveRes = $this->withSession($sessionPimpinan)->post('/berita-acara/ttd-pimpinan/' . $seed['id_ba'], [
            'keputusan' => 'Approve',
        ]);
        $approveRes->assertRedirectTo('/berita-acara/detail/' . $seed['id_ba']);

        $updatedBa = $this->db()->table('berita_acara')->where('id_berita_acara', $seed['id_ba'])->get()->getRowArray();
        $this->assertSame('Selesai', $updatedBa['status_persetujuan']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{40}$/', (string) $updatedBa['tte_token']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $updatedBa['tte_hash']);
        $this->assertNotEmpty($updatedBa['tte_signed_at']);

        // Halaman detail menampilkan TTE Barcode & tautan verifikasi publik
        $detailRes = $this->withSession($sessionPimpinan)->get('/berita-acara/detail/' . $seed['id_ba']);
        $detailRes->assertOK();
        $detailBody = $detailRes->getBody();
        $this->assertStringContainsString('Terverifikasi TTE Elektronik', $detailBody);
        $this->assertStringContainsString('data:image/png;base64,', $detailBody);
        $this->assertStringContainsString('/verifikasi-ba/' . $updatedBa['tte_token'], $detailBody);
        $this->assertStringContainsString($updatedBa['tte_hash'], $detailBody);

        // Cetak PDF menghasilkan binary PDF valid
        $pdfRes = $this->withSession($sessionPimpinan)->get('/berita-acara/cetak/' . $seed['id_ba']);
        $pdfRes->assertStatus(200);
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $pdfBinary = (string) $pdfRes->response()->getBody();
        $this->assertStringStartsWith('%PDF-', $pdfBinary);

        // Halaman verifikasi publik (tanpa login) mengembalikan 200 & info lengkap OPD
        $publicRes = $this->withSession([])->get('/verifikasi-ba/' . $updatedBa['tte_token']);
        $publicRes->assertOK();
        $publicBody = $publicRes->getBody();
        $this->assertStringContainsString('Dokumen Sah &amp; Terverifikasi Secara Elektronik', $publicBody);
        $this->assertStringContainsString('025/BA/DISPAR/2026', $publicBody);
        $this->assertStringContainsString('Dinas Pariwisata', $publicBody);
        $this->assertStringContainsString('Drs. Ketut Pimpinan', $publicBody);
        $this->assertStringContainsString($updatedBa['tte_hash'], $publicBody);

        // Token invalid mengembalikan 404
        $invalidRes = $this->withSession([])->get('/verifikasi-ba/token-palsu-tidak-ada');
        $invalidRes->assertStatus(404);
        $this->assertStringContainsString('Dokumen Tidak Valid', $invalidRes->getBody());

        // Highlight pihak saat QR Pelaksana atau Kabid dipindai
        $kabidPublicRes = $this->withSession([])->get('/verifikasi-ba/' . $updatedBa['tte_token'] . '?pihak=kabid');
        $kabidPublicRes->assertOK();
        $this->assertStringContainsString('QR Dipindai', $kabidPublicRes->getBody());

        $pelaksanaPublicRes = $this->withSession([])->get('/verifikasi-ba/' . $updatedBa['tte_token'] . '?pihak=pelaksana');
        $pelaksanaPublicRes->assertOK();
        $this->assertStringContainsString('QR Dipindai', $pelaksanaPublicRes->getBody());
    }

    public function testDynamicOpdHeaderInOfficialBeritaAcaraTemplateForMultipleOpds(): void
    {
        $seedBpkpd = $this->createFullBaSeed(
            'Badan Pengelolaan Keuangan dan Pendapatan Daerah',
            'Jl. Ngurah Rai No. 1 Singaraja',
            'Selesai',
            '088/BA/BPKPD/2026'
        );

        $sessionPim = $this->sess($seedBpkpd['id_pimpinan'], 'pim@bpkpd.test', 'Drs. Ketut Pimpinan', 'Pimpinan', $seedBpkpd['id_opd']);
        $pdfRes     = $this->withSession($sessionPim)->get('/berita-acara/cetak/' . $seedBpkpd['id_ba']);
        $pdfRes->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->response()->getBody());

        $baModel    = new \App\Models\BeritaAcaraModel();
        $detailMod  = new \App\Models\BeritaAcaraDetailModel();
        $tteService = new BeritaAcaraTteService();

        $baData = $baModel->getBeritaAcaraWithRelations($seedBpkpd['id_ba']);
        $arsip  = $detailMod->getDetailArsipByBaId($seedBpkpd['id_ba']);
        $baData = $tteService->ensureTteForApprovedBa($baData, $arsip);

        $html = view('berita_acara/cetak_pdf', [
            'ba'                        => $baData,
            'arsip_detail'              => $arsip,
            'is_approved'               => true,
            'nama_opd'                  => $baData['nama_opd'],
            'alamat_opd'                => $baData['alamat_opd'],
            'jabatan_pimpinan'          => $tteService->formatJabatanPimpinan($baData['nama_opd']),
            'instansi_name'             => 'Pemerintah Kabupaten Buleleng',
            'tanggal_ba_id'             => $tteService->formatTanggalIndonesia($baData['tanggal_ba']),
            'tanggal_ba_terbilang'      => $tteService->formatTanggalTerbilang($baData['tanggal_ba']),
            'jumlah_arsip_terbilang'    => $tteService->terbilang(count($arsip)),
            'pelaksana_created_at_wita' => $tteService->formatWaktuWita($baData['created_at']),
            'kabid_verified_at_wita'    => $tteService->formatWaktuWita($baData['kabid_verified_at']),
            'tte_verify_url'            => $tteService->getVerificationUrl($baData['tte_token']),
            'tte_kode'                  => $tteService->formatKodeTte($baData['tte_token']),
            'tte_qr_data_uri'           => $tteService->generateQrDataUri($tteService->getVerificationUrl($baData['tte_token'])),
            'tte_qr_pelaksana_data_uri' => $tteService->generateQrDataUri($tteService->getVerificationUrl($baData['tte_token']) . '?pihak=pelaksana', 4),
            'tte_qr_kabid_data_uri'     => $tteService->generateQrDataUri($tteService->getVerificationUrl($baData['tte_token']) . '?pihak=kabid', 4),
            'tte_signed_at_wita'        => $tteService->formatWaktuWita($baData['tte_signed_at']),
            'bsre_logo_data_uri'        => $tteService->getBsreLogoDataUri(),
        ]);

        $this->assertStringContainsString('BADAN PENGELOLAAN KEUANGAN DAN PENDAPATAN DAERAH', $html);
        $this->assertStringContainsString('Jl. Ngurah Rai No. 1 Singaraja', $html);
        $this->assertStringContainsString('Kepala Badan Pengelolaan Keuangan dan Pendapatan Daerah', $html);
        $this->assertStringContainsString('Ditandatangani Secara Elektronik', $html);
        $this->assertStringContainsString('QR Code TTE Pelaksana', $html);
        $this->assertStringContainsString('QR Code TTE Kepala Bidang', $html);
        $this->assertStringContainsString('QR Code TTE Berita Acara', $html);
        $this->assertStringNotContainsString('Kode TTE:', $html);
        $this->assertStringNotContainsString('SHA-256:', $html);
        $this->assertStringNotContainsString('alt="BSrE"', $html);
        $this->assertStringNotContainsString('Tidak Tersertifikasi', $html);
        $this->assertStringContainsString('TTE Internal SIAMA', $html);
        $this->assertStringNotContainsString('-P1', $html);
        $this->assertStringNotContainsString('-P2', $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);
    }
}
