<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use CodeIgniter\Database\ConnectionInterface;

class BeritaAcaraTteService
{
    protected ConnectionInterface $db;

    public function __construct(?ConnectionInterface $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    /**
     * Menghasilkan token, hash SHA-256, dan timestamp TTE untuk Berita Acara yang disahkan.
     */
    public function generateTteMetadata(array $ba, array $arsipIds = [], ?string $signedAt = null): array
    {
        $signedAt = $signedAt ?: date('Y-m-d H:i:s');
        $tteToken = bin2hex(random_bytes(20));

        sort($arsipIds);
        $salt = (string) (env('encryption.key') ?: 'siama-buleleng-tte-v1');

        $canonicalPayload = implode('|', [
            (string) ($ba['id_berita_acara'] ?? ''),
            (string) ($ba['nomor_ba'] ?? ''),
            (string) ($ba['tanggal_ba'] ?? ''),
            (string) ($ba['id_opd'] ?? ''),
            (string) ($ba['id_pelaksana'] ?? ''),
            (string) ($ba['id_kabid'] ?? ''),
            (string) ($ba['id_pimpinan'] ?? ''),
            $signedAt,
            implode(',', $arsipIds),
        ]);

        $tteHash = hash('sha256', $canonicalPayload . '|' . $salt);

        return [
            'tte_token'     => $tteToken,
            'tte_hash'      => $tteHash,
            'tte_signed_at' => $signedAt,
        ];
    }

    /**
     * Memastikan BA yang sudah berstatus 'Selesai' memiliki metadata TTE.
     * Kepatuhan BR-11: jika status bukan 'Selesai', tidak pernah membuat atau mengisi token TTE.
     */
    public function ensureTteForApprovedBa(array $ba, array $arsipDetail = []): array
    {
        if (($ba['status_persetujuan'] ?? '') !== 'Selesai') {
            return $ba;
        }

        if (! empty($ba['tte_token']) && ! empty($ba['tte_hash']) && ! empty($ba['tte_signed_at'])) {
            return $ba;
        }

        $arsipIds = array_values(array_filter(array_column($arsipDetail, 'id_arsip')));
        $signedAt = ! empty($ba['tte_signed_at'])
            ? $ba['tte_signed_at']
            : (! empty($ba['updated_at']) ? $ba['updated_at'] : date('Y-m-d H:i:s'));

        $meta = $this->generateTteMetadata($ba, $arsipIds, $signedAt);

        $updateData = [
            'tte_token'     => ! empty($ba['tte_token']) ? $ba['tte_token'] : $meta['tte_token'],
            'tte_hash'      => ! empty($ba['tte_hash']) ? $ba['tte_hash'] : $meta['tte_hash'],
            'tte_signed_at' => $signedAt,
        ];

        if (! empty($ba['id_berita_acara'])) {
            $this->db->table('berita_acara')
                ->where('id_berita_acara', $ba['id_berita_acara'])
                ->update($updateData);
        }

        return array_merge($ba, $updateData);
    }

    public function getVerificationUrl(string $tteToken): string
    {
        return base_url('verifikasi-ba/' . $tteToken);
    }

    public function formatKodeTte(?string $tteToken): string
    {
        if (empty($tteToken)) {
            return '-';
        }

        return 'TTE-BA-' . strtoupper(substr($tteToken, 0, 10));
    }

    /**
     * Menghasilkan QR Code PNG dalam format Data URI Base64 (100% offline-safe untuk Dompdf & browser).
     */
    public function generateQrDataUri(string $payload, int $scale = 5): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'eccLevel'        => EccLevel::M,
            'scale'           => max(2, min(12, $scale)),
            'quietzoneSize'   => 1,
            'outputBase64'    => true,
        ]);

        return (new QRCode($options))->render($payload);
    }

    public function getBsreLogoDataUri(): ?string
    {
        $path = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'Images' . DIRECTORY_SEPARATOR . 'logo_bsre.png';
        if (! is_file($path)) {
            return null;
        }

        $content = @file_get_contents($path);
        if ($content === false) {
            return null;
        }

        return 'data:image/png;base64,' . base64_encode($content);
    }

    public function formatHariIndonesia(?string $date): string
    {
        if (empty($date)) {
            return '-';
        }

        $ts = strtotime($date);
        if ($ts === false) {
            return '-';
        }

        $hariMap = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        return $hariMap[(int) date('w', $ts)] ?? '-';
    }

    public function formatTanggalIndonesia(?string $date): string
    {
        if (empty($date)) {
            return '-';
        }

        $ts = strtotime($date);
        if ($ts === false) {
            return '-';
        }

        $bulan = [
            1  => 'Januari',
            2  => 'Februari',
            3  => 'Maret',
            4  => 'April',
            5  => 'Mei',
            6  => 'Juni',
            7  => 'Juli',
            8  => 'Agustus',
            9  => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $day   = date('d', $ts);
        $month = $bulan[(int) date('n', $ts)] ?? date('m', $ts);
        $year  = date('Y', $ts);

        return "{$day} {$month} {$year}";
    }

    public function formatTanggalTerbilang(?string $date): string
    {
        if (empty($date)) {
            return '-';
        }

        $ts = strtotime($date);
        if ($ts === false) {
            return '-';
        }

        $bulan = [
            1  => 'Januari',
            2  => 'Februari',
            3  => 'Maret',
            4  => 'April',
            5  => 'Mei',
            6  => 'Juni',
            7  => 'Juli',
            8  => 'Agustus',
            9  => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $hari         = $this->formatHariIndonesia($date);
        $tanggalWords = $this->terbilang((int) date('j', $ts));
        $bulanNama    = $bulan[(int) date('n', $ts)] ?? date('m', $ts);
        $tahunWords   = $this->terbilang((int) date('Y', $ts));

        return "{$hari}, tanggal {$tanggalWords}, bulan {$bulanNama}, tahun {$tahunWords}";
    }

    public function formatWaktuWita(?string $datetime): string
    {
        if (empty($datetime)) {
            return '-';
        }

        $ts = strtotime($datetime);
        if ($ts === false) {
            return '-';
        }

        return $this->formatTanggalIndonesia($datetime) . ', ' . date('H:i', $ts) . ' WITA';
    }

    public function terbilang(int $angka): string
    {
        if ($angka === 0) {
            return 'nol';
        }

        if ($angka < 0) {
            return 'minus ' . $this->terbilang(abs($angka));
        }

        $satuan = [
            '', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam',
            'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas',
        ];

        if ($angka < 12) {
            return $satuan[$angka];
        }
        if ($angka < 20) {
            return $this->terbilang($angka - 10) . ' belas';
        }
        if ($angka < 100) {
            $hasil = $this->terbilang(intdiv($angka, 10)) . ' puluh';
            $sisa  = $angka % 10;
            return $sisa > 0 ? $hasil . ' ' . $this->terbilang($sisa) : $hasil;
        }
        if ($angka < 200) {
            $sisa = $angka - 100;
            return $sisa > 0 ? 'seratus ' . $this->terbilang($sisa) : 'seratus';
        }
        if ($angka < 1000) {
            $hasil = $this->terbilang(intdiv($angka, 100)) . ' ratus';
            $sisa  = $angka % 100;
            return $sisa > 0 ? $hasil . ' ' . $this->terbilang($sisa) : $hasil;
        }
        if ($angka < 2000) {
            $sisa = $angka - 1000;
            return $sisa > 0 ? 'seribu ' . $this->terbilang($sisa) : 'seribu';
        }
        if ($angka < 1000000) {
            $hasil = $this->terbilang(intdiv($angka, 1000)) . ' ribu';
            $sisa  = $angka % 1000;
            return $sisa > 0 ? $hasil . ' ' . $this->terbilang($sisa) : $hasil;
        }

        return (string) $angka;
    }

    public function formatJabatanPimpinan(?string $namaOpd): string
    {
        $opd = trim((string) $namaOpd);
        if ($opd === '') {
            return 'Kepala Organisasi Perangkat Daerah';
        }

        if (stripos($opd, 'Sekretariat Daerah') === 0) {
            return 'Sekretaris Daerah Kabupaten Buleleng';
        }

        if (stripos($opd, 'Sekretariat DPRD') === 0) {
            return 'Sekretaris DPRD Kabupaten Buleleng';
        }

        if (stripos($opd, 'Inspektorat') === 0) {
            return 'Inspektur Daerah Kabupaten Buleleng';
        }

        if (stripos($opd, 'Kecamatan ') === 0) {
            $kecamatan = trim(substr($opd, strlen('Kecamatan ')));
            return 'Camat ' . $kecamatan;
        }

        if (stripos($opd, 'RSUD') === 0 || stripos($opd, 'Rumah Sakit') === 0) {
            return 'Direktur ' . $opd;
        }

        if (stripos($opd, 'Kepala ') === 0) {
            return $opd;
        }

        return 'Kepala ' . $opd;
    }
}
