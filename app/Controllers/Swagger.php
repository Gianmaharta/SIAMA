<?php

namespace App\Controllers;

use OpenApi\Generator;
use OpenApi\Attributes as OA;

class Swagger extends BaseController
{
    public function index()
    {
        return view('swagger/index');
    }

    public function json()
    {
        // Scan direktori Controllers untuk anotasi PHP 8 Attributes OpenAPI
        $generator = new Generator();

        // validate: false => Mencegah trigger_error dari CI4 saat anotasi belum lengkap 100%
        $openapi = $generator->generate([APPPATH . 'Controllers'], validate: false);

        if ($openapi === null) {
            return $this->response
                ->setStatusCode(500)
                ->setContentType('application/json')
                ->setBody(json_encode(['error' => 'Gagal generate spesifikasi OpenAPI. Pastikan anotasi #[OA\Info] sudah ada.']));
        }

        $spec = json_decode($openapi->toJson(), true);
        if (is_array($spec)) {
            $activeBase = rtrim(base_url(), '/');
            $spec['servers'] = [
                [
                    'url'         => $activeBase !== '' ? $activeBase : '/',
                    'description' => 'Server Aktif SIAMA (Same-Origin)',
                ],
            ];
            $jsonBody = json_encode($spec, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } else {
            $jsonBody = $openapi->toJson();
        }

        return $this->response
            ->setStatusCode(200)
            ->setContentType('application/json')
            ->setHeader('Access-Control-Allow-Origin', '*')
            ->setBody($jsonBody);
    }
}

// ========================
// CONTOH ANOTASI ENDPOINT
// ========================

/**
 * Kelas ini menyimpan anotasi endpoint sebagai contoh dokumentasi API.
 * Letakkan anotasi endpoint aktual di dalam Controller masing-masing.
 */
class AuthApiDocs
{
    #[OA\Post(
        path: '/login/process',
        operationId: 'loginProcess',
        summary: 'Proses login pengguna',
        description: 'Memvalidasi email & password, lalu membuat session login. Kirim header Accept: application/json untuk memperoleh respons JSON.',
        tags: ['Auth'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'application/x-www-form-urlencoded',
                schema: new OA\Schema(
                    required: ['email', 'password'],
                    properties: [
                        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'superadmin@buleleng.go.id'),
                        new OA\Property(property: 'password', type: 'string', format: 'password', example: 'Admin123!'),
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Login berhasil (JSON jika Accept: application/json)'),
            new OA\Response(response: 302, description: 'Login berhasil, redirect ke /dashboard (HTML)'),
            new OA\Response(response: 400, description: 'Email atau password kosong (JSON)'),
            new OA\Response(response: 401, description: 'Email tidak ditemukan atau password salah (JSON)'),
        ]
    )]
    public function loginProcess(): void {}

    #[OA\Get(
        path: '/logout',
        operationId: 'logout',
        summary: 'Logout pengguna',
        description: 'Menghapus session aktif dan redirect ke halaman login.',
        tags: ['Auth'],
        responses: [
            new OA\Response(response: 302, description: 'Redirect ke /login setelah logout berhasil'),
        ]
    )]
    public function logout(): void {}
}

class DashboardApiDocs
{
    #[OA\Get(
        path: '/dashboard',
        operationId: 'getDashboard',
        summary: 'Halaman dashboard pengguna',
        description: 'Menampilkan dashboard. Hanya dapat diakses oleh pengguna yang sudah login (protected by AuthFilter).',
        tags: ['Dashboard'],
        security: [['sessionAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Halaman dashboard berhasil ditampilkan'),
            new OA\Response(response: 302, description: 'Redirect ke /login jika belum terautentikasi'),
        ]
    )]
    public function getDashboard(): void {}
}

class UserApiDocs
{
    #[OA\Get(
        path: '/users',
        operationId: 'getUsers',
        summary: 'Daftar Pengguna',
        description: 'Mendapatkan daftar seluruh pengguna SIAMA (Akses dibatasi sesuai Role).',
        tags: ['Users'],
        security: [['sessionAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Menampilkan halaman tabel pengguna'),
        ]
    )]
    public function getUsers(): void {}

    #[OA\Post(
        path: '/users/store',
        operationId: 'storeUser',
        summary: 'Tambah Pengguna Baru',
        tags: ['Users'],
        security: [['sessionAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'application/x-www-form-urlencoded',
                schema: new OA\Schema(
                    required: ['nama', 'email', 'id_role'],
                    properties: [
                        new OA\Property(property: 'nama', type: 'string', example: 'Budi Santoso'),
                        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'budi@buleleng.go.id'),
                        new OA\Property(property: 'id_role', type: 'integer', description: 'ID role Auto Increment dari tabel roles'),
                        new OA\Property(property: 'id_opd', type: 'integer', description: 'ID OPD Auto Increment (wajib untuk peran tingkat OPD)'),
                        new OA\Property(property: 'id_bidang', type: 'integer', description: 'ID Bidang Auto Increment (untuk Kepala_Bidang / Arsiparis)'),
                        new OA\Property(property: 'password_option', type: 'string', enum: ['default', 'random'], default: 'default'),
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(response: 302, description: 'Redirect setelah sukses menyimpan'),
        ]
    )]
    public function storeUser(): void {}
}

class ArsipApiDocs
{
    #[OA\Get(
        path: '/arsip',
        operationId: 'getArsip',
        summary: 'Daftar Arsip',
        tags: ['Arsip'],
        security: [['sessionAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Halaman daftar arsip'),
        ]
    )]
    public function getArsip(): void {}
    
    #[OA\Post(
        path: '/arsip/store',
        operationId: 'storeArsip',
        summary: 'Upload Arsip Baru (Arsiparis)',
        tags: ['Arsip'],
        security: [['sessionAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['nomor_arsip', 'nama_arsip', 'id_kode_klasifikasi', 'id_bidang'],
                    properties: [
                        new OA\Property(property: 'nomor_arsip', type: 'string', example: 'ARS/001/2026'),
                        new OA\Property(property: 'nama_arsip', type: 'string', example: 'Laporan Keuangan Tahun 2026'),
                        new OA\Property(property: 'id_kode_klasifikasi', type: 'integer'),
                        new OA\Property(property: 'id_bidang', type: 'integer'),
                        new OA\Property(property: 'id_spt', type: 'string', description: 'UUID v7 SPT'),
                        new OA\Property(property: 'kurun_waktu', type: 'string', example: '2026'),
                        new OA\Property(property: 'jumlah', type: 'integer', example: 1),
                        new OA\Property(property: 'kondisi', type: 'string', enum: ['Baik', 'Rusak Ringan', 'Rusak Berat']),
                        new OA\Property(property: 'file_arsip', type: 'string', format: 'binary', description: 'PDF/JPG/JPEG/PNG/TIFF maks. 10 MB'),
                        new OA\Property(property: 'generate_watermark', type: 'string', enum: ['1', '0'], default: '1'),
                        new OA\Property(property: 'retensi_aktif', type: 'integer', example: 2),
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(response: 302, description: 'Redirect setelah sukses upload'),
        ]
    )]
    public function storeArsip(): void {}
}

class BeritaAcaraApiDocs
{
    #[OA\Get(
        path: '/berita-acara',
        operationId: 'getBA',
        summary: 'Daftar Berita Acara',
        tags: ['Berita Acara'],
        security: [['sessionAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Halaman Berita Acara'),
        ]
    )]
    public function getBA(): void {}
}

class PengawasanOpdApiDocs
{
    #[OA\Get(
        path: '/pengawasan',
        operationId: 'getPengawasan',
        summary: 'Dashboard Pengawasan OPD',
        tags: ['Pengawasan OPD'],
        security: [['sessionAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Menampilkan persentase capaian OPD'),
        ]
    )]
    public function getPengawasan(): void {}
}
