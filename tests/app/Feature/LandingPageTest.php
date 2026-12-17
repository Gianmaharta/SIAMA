<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

class LandingPageTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testLandingPageRendersSuccessfully()
    {
        $result = $this->get('/');
        $result->assertOK();

        // 1. Header & Brand (Dynamic sesuai konfigurasi Super Admin)
        $result->assertSee('SIAMA Buleleng');
        $result->assertSee('Sistem Informasi Alih Media Arsip');
        $result->assertSee('Masuk');

        // 2. Hero Section (clean & classy dengan heading, deskripsi, dan tombol aksi frosted glass)
        $result->assertSee('Layanan Alih Media Arsip');
        $result->assertSee('Digital');
        $result->assertSee('Platform terpadu digitalisasi');
        $result->assertSee('Masuk ke SIAMA');
        $result->assertSee('Lihat Buku Panduan');
        $this->assertStringNotContainsString('heroSearchWidget', $result->getBody());
        $this->assertStringNotContainsString('lp-hero-glass-panel', $result->getBody());

        // 3. Workflow 5 Tahapan (Horizontal Animated Timeline Stepper)
        $result->assertSee('5 Tahapan Alih Media Arsip di SIAMA');
        $result->assertSee('Penerbitan SPT');
        $result->assertSee('Penugasan Arsiparis');
        $result->assertSee('Unggah &amp; Watermark');
        $result->assertSee('Verifikasi Hasil');
        $result->assertSee('Pengesahan &amp; Evaluasi');

        // 4. Peran & Otoritas (5 Peran: Pimpinan OPD, Kepala Bidang, Arsiparis, Admin OPD, Admin Pemkab)
        $result->assertSee('Siapa Saja yang Menggunakan Aplikasi SIAMA?');
        $result->assertSee('Pimpinan OPD');
        $result->assertSee('Kepala Bidang');
        $result->assertSee('Arsiparis Pelaksana');
        $result->assertSee('Admin OPD');
        $result->assertSee('Admin Pemkab');

        // 5. Standar Tata Kelola (Clean White Card Container)
        $result->assertSee('Tata Kelola Alih Media Arsip');
        $result->assertSee('Terstandar &amp; Teruji');
        $result->assertSee('Penugasan SPT');
        $result->assertSee('Jadwal Retensi (JRA)');
        $result->assertSee('TTE &amp; Watermark');
        $result->assertSee('Berita Acara Otentik');

        // 6. Section Cari Arsip
        $result->assertSee('Cari Arsip');
        $result->assertSee('Temukan informasi arsip berdasarkan kata kunci');

        // 7. FAQ & Footer
        $result->assertSee('Pertanyaan yang Sering Diajukan');
        $result->assertSee('FAQ');
        $result->assertSee('KONTAK &amp; ALAMAT LAYANAN');
        $result->assertSee('ANRI');
        $this->assertStringNotContainsString('BSrE BSSN', $result->getBody());
        $this->assertStringNotContainsString('logo_bsre.png', $result->getBody());
        $result->assertSee('Diskominfosanti');
    }

    public function testSearchValidationForEmptyAndShortKeyword()
    {
        // 1. Empty query
        $resEmpty = $this->get('/cari-arsip?q=');
        $resEmpty->assertOK();
        $jsonEmpty = json_decode($resEmpty->getJSON(), true);
        $this->assertEquals('error', $jsonEmpty['status']);
        $this->assertStringContainsString('Silakan masukkan', $jsonEmpty['message']);

        // 2. 1 character query
        $resShort = $this->get('/cari-arsip?q=a');
        $resShort->assertOK();
        $jsonShort = json_decode($resShort->getJSON(), true);
        $this->assertEquals('error', $jsonShort['status']);
        $this->assertStringContainsString('minimal 2 karakter', $jsonShort['message']);
    }

    public function testSearchEndpointReturnsDataSafely()
    {
        $res = $this->get('/cari-arsip?q=ARSIP');
        $res->assertOK();
        $json = json_decode($res->getJSON(), true);

        $this->assertEquals('success', $json['status']);
        $this->assertArrayHasKey('count', $json);
        $this->assertArrayHasKey('data', $json);

        if (!empty($json['data'])) {
            foreach ($json['data'] as $item) {
                $this->assertArrayHasKey('nomor_arsip', $item);
                $this->assertArrayHasKey('nama_arsip', $item);
                $this->assertArrayHasKey('nama_opd', $item);
                $this->assertArrayHasKey('tingkat_perkembangan', $item);
                $this->assertArrayHasKey('status_verifikasi', $item);
                $this->assertArrayHasKey('akses_publik', $item);
                $this->assertArrayHasKey('is_terbuka', $item);
                $this->assertSame('Selesai', $item['status_verifikasi']);
                // Ensure sensitive fields like physical file paths are NOT exposed to public
                $this->assertArrayNotHasKey('file_arsip', $item);
                $this->assertArrayNotHasKey('file_path', $item);
                $this->assertArrayNotHasKey('password', $item);
            }
        }
    }

    public function testLandingPageSearchUsesSameOriginEndpointAndSupportsSsr()
    {
        $resHome = $this->get('/');
        $resHome->assertOK();
        $body = $resHome->getBody();

        // Search fetch endpoint must use same-origin path rather than hardcoded scheme
        $this->assertStringContainsString('${SIAMA_BASE_PATH}/cari-arsip?q=', $body);
        $this->assertStringNotContainsString('fetch(`http://', $body);
        $this->assertStringNotContainsString('fetch(`https://', $body);
        $this->assertStringContainsString('id="archiveDetailModal"', $body);
        $this->assertStringContainsString('openArchiveDetailModal', $body);

        $resSsr = $this->get('/?q=ARSIP');
        $resSsr->assertOK();
        $ssrBody = $resSsr->getBody();
        $this->assertStringContainsString('value="ARSIP"', $ssrBody);

        $apiRes = json_decode($this->get('/cari-arsip?q=ARSIP')->getJSON(), true);
        if (!empty($apiRes['data'])) {
            $this->assertStringContainsString('Hasil Pencarian untuk:', $ssrBody);
            $this->assertStringContainsString('Lihat Detail', $ssrBody);
            $this->assertStringContainsString('Buka di Dashboard', $ssrBody);
            $this->assertStringContainsString($apiRes['data'][0]['nomor_arsip'], $ssrBody);
        }
    }
}
