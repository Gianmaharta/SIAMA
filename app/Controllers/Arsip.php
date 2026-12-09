<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\ArsipModel;
use App\Models\BidangModel;
use App\Models\SptModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Controller: Arsip
 *
 * Mengelola seluruh operasi CRUD untuk modul Pengelolaan Arsip Digital.
 *
 * Hak Akses Role:
 *   1 (Admin_Pemkab) : Dapat melihat seluruh arsip se-Kabupaten.
 *   2 (Pimpinan)     : Dapat melihat rekap & detail arsip tingkat OPD.
 *   3 (Admin_OPD)    : Dapat melihat daftar dan detail arsip di OPD-nya.
 *   4 (Kepala Bidang): Dapat melihat daftar dan detail arsip di Bidangnya.
 *   5 (Arsiparis)    : Dapat mengunggah, mengubah, dan melihat arsip miliknya.
 */
class Arsip extends BaseController
{
    protected ArsipModel $arsipModel;
    protected BidangModel $bidangModel;
    protected SptModel $sptModel;
    protected BaseConnection $db;

    /** Direktori penyimpanan file digital arsip (relatif terhadap FCPATH/public) */
    private const UPLOAD_PATH = FCPATH . 'uploads/arsip/';

    /** URL path untuk mengakses file (relatif terhadap base_url) */
    private const UPLOAD_URL  = 'uploads/arsip/';

    /** Ekstensi file yang diperbolehkan */
    private const ALLOWED_TYPES = 'pdf,jpg,jpeg,png,tiff,tif';

    /** Ukuran maksimum file: 10 MB dalam KB */
    private const MAX_FILE_SIZE_KB = 10240;

    public function __construct()
    {
        $this->db          = \Config\Database::connect();
        $this->arsipModel  = new ArsipModel();
        $this->bidangModel = new BidangModel();
        $this->sptModel    = new SptModel();
        helper('logger');

        // Pastikan folder upload tersedia
        if (! is_dir(self::UPLOAD_PATH)) {
            mkdir(self::UPLOAD_PATH, 0755, true);
        }
    }

    // =========================================================================
    // index() — Daftar Arsip
    // =========================================================================

    /**
     * Menampilkan daftar arsip berdasarkan filter role pengguna yang sedang login.
     */
    public function index()
    {
        $session  = session();
        $nama_role = $session->get('nama_role');
        $id_opd   = $session->get('id_opd');
        $id_bidang = $session->get('id_bidang');
        $user_id  = $session->get('user_id');

        switch ($nama_role) {
            case 'Super_Admin':
            case 'Admin_Pemkab': // Super_Admin & Admin_Pemkab: semua arsip se-Kabupaten
                $arsip_list = $this->arsipModel->getArsipWithRelations();
                break;

            case 'Pimpinan': // Pimpinan: semua arsip di OPD-nya
            case 'Admin_OPD': // Admin_OPD: semua arsip di OPD-nya
                $arsip_list = $this->arsipModel->getArsipWithRelations(null, $id_opd);
                break;

            case 'Kepala_Bidang': // Kepala Bidang: arsip di Bidangnya
                $arsip_list = $this->arsipModel->getArsipWithRelations(null, $id_opd, $id_bidang);
                break;

            case 'Arsiparis': // Arsiparis: arsip miliknya atau yang ditugaskan kepadanya melalui SPT
                $builder = $this->arsipModel
                    ->select('arsip.*, opd.nama_opd, bidang.nama_bidang, kode_klasifikasi.kode AS kode_klasifikasi_text, kode_klasifikasi.nama_klasifikasi, spt.nomor_spt')
                    ->join('opd',              'opd.id_opd = arsip.id_opd',                             'left')
                    ->join('bidang',           'bidang.id_bidang = arsip.id_bidang',                    'left')
                    ->join('kode_klasifikasi', 'kode_klasifikasi.id_kode_klasifikasi = arsip.id_kode_klasifikasi', 'left')
                    ->join('spt',              'spt.id_spt = arsip.id_spt',                              'left');

                if ($user_id) {
                    $escapedUser = $this->db->escape($user_id);
                    $builder->where("(arsip.created_by = {$escapedUser} OR arsip.id_user_upload = {$escapedUser} OR arsip.id_spt IN (SELECT id_spt FROM spt_assignments WHERE id_user = {$escapedUser}))");
                }
                $arsip_list = $builder->orderBy('COALESCE(arsip.created_at, arsip.updated_at)', 'DESC', false)
                    ->orderBy('arsip.created_at', 'DESC')
                    ->orderBy('arsip.id_arsip', 'DESC')
                    ->orderBy('arsip.nomor_arsip', 'DESC')
                    ->findAll();
                break;

            default:
                $arsip_list = [];
                break;
        }

        // Ambil data master bidang untuk dropdown filter (sesuai OPD user bila tersedia)
        if (!empty($id_opd)) {
            $bidang_list = $this->bidangModel->where('id_opd', $id_opd)->orderBy('nama_bidang', 'ASC')->findAll();
        } else {
            $bidang_list = $this->bidangModel->orderBy('nama_bidang', 'ASC')->findAll();
        }

        // Hitung statistik untuk informasi kartu arsip
        $totalArsip         = count($arsip_list);
        $sudahDiverifikasi  = 0;
        $menungguVerifikasi = 0;
        $sudahDinilai       = 0;
        $belumDinilai       = 0;
        $draft              = 0;

        foreach ($arsip_list as $item) {
            $statusVerif = strtolower(trim((string)($item['status_verifikasi'] ?? '')));
            if ($statusVerif === 'selesai') {
                $sudahDiverifikasi++;
            } elseif ($statusVerif === 'menunggu') {
                $menungguVerifikasi++;
            } elseif ($statusVerif === 'draft') {
                $draft++;
            }

            $skor = $item['skor_prioritas'] ?? null;
            if ($skor !== null && $skor !== '' && is_numeric($skor)) {
                $sudahDinilai++;
            } else {
                $belumDinilai++;
            }
        }

        if ($this->wantsJson()) {
            return $this->response->setJSON([
                'status'              => 'success',
                'user_role'           => $nama_role,
                'total_arsip'         => $totalArsip,
                'sudah_diverifikasi'  => $sudahDiverifikasi,
                'menunggu_verifikasi' => $menungguVerifikasi,
                'sudah_dinilai'       => $sudahDinilai,
                'belum_dinilai'       => $belumDinilai,
                'draft'               => $draft,
                'data'                => $arsip_list,
            ]);
        }

        return view('arsip/index', [
            'arsip_list'         => $arsip_list,
            'bidang_list'        => $bidang_list,
            'user_role'          => $nama_role,
            'user_id'            => $user_id,
            'totalArsip'         => $totalArsip,
            'sudahDiverifikasi'  => $sudahDiverifikasi,
            'menungguVerifikasi' => $menungguVerifikasi,
            'sudahDinilai'       => $sudahDinilai,
            'belumDinilai'       => $belumDinilai,
            'draft'              => $draft,
            'title'              => 'Pengelolaan Arsip - SIAMA',
        ]);
    }

    /**
     * Endpoint Server-Side DataTables untuk Pengelolaan Arsip (GET /arsip/datatable)
     */
    public function datatable()
    {
        $session   = session();
        $nama_role = $session->get('nama_role');
        $id_opd    = $session->get('id_opd');
        $id_bidang = $session->get('id_bidang');
        $user_id   = $session->get('user_id');

        $draw   = (int) ($this->request->getGet('draw') ?? 1);
        $length = max(1, min(100, (int) ($this->request->getGet('length') ?: $this->request->getGet('per_page') ?: 25)));
        $start  = $this->request->getGet('start') !== null
            ? max(0, (int) $this->request->getGet('start'))
            : (max(1, (int) ($this->request->getGet('page') ?: 1)) - 1) * $length;

        $searchParam = $this->request->getGet('search');
        $search = is_array($searchParam)
            ? trim((string) ($searchParam['value'] ?? ''))
            : trim((string) ($searchParam ?? ''));

        $baseBuilder = $this->db->table('arsip')
            ->select('arsip.*, opd.nama_opd, bidang.nama_bidang, kode_klasifikasi.kode AS kode_klasifikasi_text, kode_klasifikasi.nama_klasifikasi, spt.nomor_spt')
            ->join('opd', 'opd.id_opd = arsip.id_opd', 'left')
            ->join('bidang', 'bidang.id_bidang = arsip.id_bidang', 'left')
            ->join('kode_klasifikasi', 'kode_klasifikasi.id_kode_klasifikasi = arsip.id_kode_klasifikasi', 'left')
            ->join('spt', 'spt.id_spt = arsip.id_spt', 'left');

        if (in_array($nama_role, ['Pimpinan', 'Admin_OPD'], true) && !empty($id_opd)) {
            $baseBuilder->where('arsip.id_opd', $id_opd);
        } elseif ($nama_role === 'Kepala_Bidang') {
            if (!empty($id_opd)) {
                $baseBuilder->where('arsip.id_opd', $id_opd);
            }
            if (!empty($id_bidang)) {
                $baseBuilder->where('arsip.id_bidang', $id_bidang);
            }
        } elseif ($nama_role === 'Arsiparis' && !empty($user_id)) {
            $escapedUser = $this->db->escape($user_id);
            $baseBuilder->where("(arsip.created_by = {$escapedUser} OR arsip.id_user_upload = {$escapedUser} OR arsip.id_spt IN (SELECT id_spt FROM spt_assignments WHERE id_user = {$escapedUser}))", null, false);
        }

        $totalBuilder = clone $baseBuilder;
        $recordsTotal = (int) $totalBuilder->countAllResults();

        if ($search !== '') {
            $baseBuilder->groupStart()
                ->like('arsip.nomor_arsip', $search)
                ->orLike('arsip.nama_arsip', $search)
                ->orLike('opd.nama_opd', $search)
                ->orLike('bidang.nama_bidang', $search)
                ->orLike('kode_klasifikasi.kode', $search)
                ->orLike('kode_klasifikasi.nama_klasifikasi', $search)
                ->groupEnd();
        }

        $filterStatus = trim((string) ($this->request->getGet('status_verifikasi') ?? ''));
        if ($filterStatus !== '') {
            $baseBuilder->where('arsip.status_verifikasi', $filterStatus);
        }

        $filterBidang = trim((string) ($this->request->getGet('id_bidang') ?? ''));
        if ($filterBidang !== '') {
            $baseBuilder->where('arsip.id_bidang', $filterBidang);
        }

        $filteredBuilder = clone $baseBuilder;
        $recordsFiltered = (int) $filteredBuilder->countAllResults();

        $rows = $baseBuilder
            ->orderBy('arsip.created_at', 'DESC')
            ->limit($length, $start)
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'status'          => 'success',
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $rows,
        ]);
    }

    // =========================================================================
    // create() — Form Tambah Arsip
    // =========================================================================

    /**
     * Menampilkan form untuk menambah arsip baru.
     * Hanya untuk Arsiparis (id_role: 5) — dijaga filter route.
     */
    public function create()
    {
        $session = session();
        $id_opd  = $session->get('id_opd');
        $user_id = $session->get('user_id');

        // Ambil daftar SPT Aktif yang ditugaskan secara spesifik kepada Arsiparis yang sedang login
        $spt_list = $user_id ? $this->sptModel->getSptByPelaksana($user_id) : [];

        // Ambil daftar Bidang dalam OPD user (untuk dropdown)
        $bidangQuery = $this->bidangModel;
        if (!empty($id_opd)) {
            $bidangQuery = $bidangQuery->where('id_opd', $id_opd);
        }
        $bidang_list = $bidangQuery->orderBy('nama_bidang', 'ASC')->findAll();

        // Ambil seluruh Kode Klasifikasi (master data)
        $klasifikasi_list = $this->db->table('kode_klasifikasi')
            ->select('id_kode_klasifikasi, kode, nama_klasifikasi')
            ->orderBy('kode', 'ASC')
            ->get()
            ->getResultArray();

        $id_spt_query = $this->request->getGet('id_spt');
        $spt_terpilih = null;
        if (!empty($id_spt_query)) {
            $spt_terpilih = $this->sptModel->find($id_spt_query);
            if ($spt_terpilih) {
                // Perbarui status penugasan menjadi 'proses' saat arsiparis mulai bekerja
                if (!empty($user_id)) {
                    $assignmentModel = new \App\Models\SptAssignmentModel();
                    $assignment = $assignmentModel->where('id_spt', $id_spt_query)
                        ->where('id_user', $user_id)
                        ->first();
                    if ($assignment && $assignment['status'] === 'pending') {
                        $assignmentModel->update($assignment['id_assignment'], [
                            'status'     => 'proses',
                            'updated_at' => date('Y-m-d H:i:s'),
                        ]);
                        $this->sptModel->update($id_spt_query, [
                            'status_penugasan' => 'proses',
                            'updated_at'       => date('Y-m-d H:i:s'),
                        ]);
                        try {
                            notification_service()->notifyWorkStarted((string)$id_spt_query, (string)$user_id);
                        } catch (\Throwable $e) {
                            log_message('error', 'Gagal kirim notifikasi mulai kerja: ' . $e->getMessage());
                        }
                    }
                }

                $exists = false;
                foreach ($spt_list as $s) {
                    if ($s['id_spt'] === $spt_terpilih['id_spt']) {
                        $exists = true;
                        break;
                    }
                }
                if (!$exists) {
                    $spt_list[] = $spt_terpilih;
                }
            }
        }

        return view('arsip/create', [
            'title'            => 'Tambah Arsip',
            'spt_list'         => $spt_list,
            'bidang_list'      => $bidang_list,
            'klasifikasi_list' => $klasifikasi_list,
            'spt_terpilih'     => $spt_terpilih,
            'user_role'        => $session->get('nama_role'),
        ]);
    }

    // =========================================================================
    // store() — Simpan Arsip Baru
    // =========================================================================

    /**
     * Memproses penyimpanan data arsip baru beserta file digital-nya.
     * Hanya untuk Arsiparis (id_role: 5) — dijaga filter route.
     */
    public function store()
    {
        $session   = session();
        $id_opd    = $session->get('id_opd');
        $id_bidang = $session->get('id_bidang');
        $user_id   = $session->get('user_id');

        // ----- Validasi Input Form -----
        if (! $this->validate([
            'nomor_arsip'      => 'required|max_length[100]',
            'nama_arsip'       => 'required|max_length[255]',
            'id_kode_klasifikasi' => 'required',
            'id_bidang'        => 'required',
            'kurun_waktu'      => 'permit_empty|max_length[50]',
            'jumlah'           => 'permit_empty|numeric',
            'kondisi'          => 'permit_empty|max_length[50]',
        ])) {
            return redirect()->back()->withInput()->with('error', implode('<br>', $this->validator->getErrors()));
        }

        // Pastikan id_opd selalu terisi (fallback dari Bidang atau SPT jika session id_opd kosong)
        if (empty($id_opd)) {
            $postedBidang = $this->request->getPost('id_bidang');
            if (!empty($postedBidang)) {
                $bidangRow = $this->bidangModel->find($postedBidang);
                if (!empty($bidangRow['id_opd'])) {
                    $id_opd = $bidangRow['id_opd'];
                }
            }
        }
        if (empty($id_opd)) {
            $postedSpt = $this->request->getPost('id_spt');
            if (!empty($postedSpt)) {
                $sptRow = $this->sptModel->find($postedSpt);
                if (!empty($sptRow['id_opd'])) {
                    $id_opd = $sptRow['id_opd'];
                }
            }
        }

        // ----- Validasi & Upload File Digital -----
        $fileDigitalName = null;
        $fileObj = $this->request->getFile('file_arsip');
        $isTesting = defined('ENVIRONMENT') && ENVIRONMENT === 'testing';

        if ($fileObj !== null && (($fileObj->isValid() && ! $fileObj->hasMoved()) || ($isTesting && $fileObj->getError() === UPLOAD_ERR_OK))) {
            // Cek ekstensi
            $ext = strtolower($fileObj->getClientExtension() ?: pathinfo($fileObj->getName(), PATHINFO_EXTENSION));
            $allowedExt = explode(',', self::ALLOWED_TYPES);

            if (! in_array($ext, $allowedExt)) {
                return redirect()->back()->withInput()->with('error', 'Format file tidak diizinkan. Gunakan: PDF, JPG, JPEG, PNG, TIFF.');
            }

            // Cek ukuran (dalam bytes)
            if ($fileObj->getSize() > self::MAX_FILE_SIZE_KB * 1024) {
                return redirect()->back()->withInput()->with('error', 'Ukuran file melebihi batas maksimum 10 MB.');
            }

            // Generate nama file unik & pindahkan ke folder upload
            $fileDigitalName = $fileObj->getRandomName();
            if ($isTesting && !is_uploaded_file($fileObj->getTempName())) {
                copy($fileObj->getTempName(), self::UPLOAD_PATH . $fileDigitalName);
            } else {
                $fileObj->move(self::UPLOAD_PATH, $fileDigitalName);
            }
            $generateWm = $this->request->getPost('generate_watermark');
            if ($generateWm !== null) {
                $watermarkChoice = ($generateWm == '1' || $generateWm === 'on') ? 'system' : 'none';
            } else {
                $watermarkChoice = $this->request->getPost('watermark_source') ?? 'none';
            }

            if ($watermarkChoice === 'system' && $ext === 'pdf') {
                $watermarkService = new \App\Services\WatermarkService();
                $opd_name = 'DINAS/OPD TERKAIT'; // Default
                // Cari nama OPD dari database
                $db = \Config\Database::connect();
                $opd_row = $db->table('opd')->where('id_opd', $id_opd)->get()->getRow();
                if ($opd_row) {
                    $opd_name = $opd_row->nama_opd;
                }
                
                $fullPath = self::UPLOAD_PATH . $fileDigitalName;
                $watermarkedPath = self::UPLOAD_PATH . 'wm_' . $fileDigitalName;
                
                if ($watermarkService->generateWatermark($fullPath, $watermarkedPath, $opd_name)) {
                    // Hapus file asli dan ganti nama file
                    unlink($fullPath);
                    $fileDigitalName = 'wm_' . $fileDigitalName;
                    $is_watermarked = 1;
                    $watermark_source = 'system';
                }
            } elseif ($watermarkChoice === 'offline') {
                $watermark_source = 'offline';
            }
        }

        $is_watermarked = $is_watermarked ?? 0;
        $watermark_source = $watermark_source ?? ($watermarkChoice ?? 'none');
        
        // Hitung JRA
        $retensi_aktif = (int) $this->request->getPost('retensi_aktif');
        $tanggal_retensi_aktif_berakhir = null;
        if ($retensi_aktif > 0) {
            $tanggal_retensi_aktif_berakhir = date('Y-m-d', strtotime("+$retensi_aktif years"));
        }

        // ----- Susun Data untuk Disimpan -----
        $data = [
            'id_spt'            => $this->request->getPost('id_spt')          ?: null,
            'id_opd'            => $id_opd,
            'id_bidang'         => $this->request->getPost('id_bidang'),
            'id_kode_klasifikasi' => $this->request->getPost('id_kode_klasifikasi'),
            'nomor_arsip'       => $this->request->getPost('nomor_arsip'),
            'nama_arsip'        => $this->request->getPost('nama_arsip'),
            'kurun_waktu'       => $this->request->getPost('kurun_waktu') ?: null,
            'jumlah'            => (int) ($this->request->getPost('jumlah') ?: 0),
            'kondisi'           => $this->request->getPost('kondisi') ?: 'Baik',
            'file_arsip'        => $fileDigitalName,
            'status_verifikasi' => 'Menunggu',
            'status_autentikasi' => 'Belum Dinilai',
            'created_by'        => $user_id,
            'id_user_upload'    => $user_id,
            'tanggal_retensi_aktif_berakhir' => $tanggal_retensi_aktif_berakhir,
            'status_retensi_aktif'           => 'Aktif',
            'is_watermarked'                 => $is_watermarked,
            'watermark_source'               => $watermark_source,
        ];

        // Nonaktifkan validasi model sementara (sudah divalidasi manual di atas)
        $this->arsipModel->skipValidation(true)->insert($data);

        if ($this->arsipModel->errors()) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan data arsip. ' . implode(', ', $this->arsipModel->errors()));
        }

        // Tandai SPT selesai jika terkait dengan penugasan
        $id_spt_assigned = $this->request->getPost('id_spt');
        if (!empty($id_spt_assigned)) {
            $this->sptModel->update($id_spt_assigned, ['status_penugasan' => 'selesai']);
            
            $assignmentModel = new \App\Models\SptAssignmentModel();
            $assignment = $assignmentModel->where('id_spt', $id_spt_assigned)
                                          ->where('id_user', $user_id)
                                          ->first();
            if ($assignment) {
                $assignmentModel->update($assignment['id_assignment'], ['status' => 'selesai']);
            }
        }

        log_activity('Arsip', 'CREATE', 'Mengunggah berkas arsip alih media: ' . ($data['nomor_arsip'] ?? '') . ' - ' . ($data['nama_arsip'] ?? ''));

        // Kirim Notifikasi ke Kepala Bidang (Skenario B)
        try {
            $id_arsip_inserted = $this->arsipModel->getInsertID();
            notification_service()->notifyArsipUploaded((string)$id_arsip_inserted, $user_id);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mengirim notifikasi arsip: ' . $e->getMessage());
        }

        return redirect()->to('/arsip')->with('success', 'Arsip berhasil ditambahkan.');
    }

    // =========================================================================
    // detail() — Detail Arsip
    // =========================================================================

    /**
     * Menampilkan halaman rincian satu arsip beserta link berkas digitalnya.
     *
     * @param int $id id_arsip
     */
    public function detail($id)
    {
        $arsip = $this->arsipModel->getArsipWithRelations($id);

        if (! $arsip) {
            return redirect()->to('/arsip')->with('error', 'Data arsip tidak ditemukan.');
        }

        // Susun URL berkas (hanya jika berkas fisik benar-benar ada di storage alih media)
        $file_url = null;
        $has_file = false;
        if (! empty($arsip['file_arsip'])) {
            $filePath = self::UPLOAD_PATH . $arsip['file_arsip'];
            if (is_file($filePath) && file_exists($filePath)) {
                $file_url = base_url(self::UPLOAD_URL . $arsip['file_arsip']) . '?v=' . filemtime($filePath);
                $has_file = true;
            }
        }

        return view('arsip/detail', [
            'title'    => 'Detail Arsip',
            'arsip'    => $arsip,
            'file_url' => $file_url,
            'has_file' => $has_file,
        ]);
    }

    // =========================================================================
    // edit() — Form Edit Arsip
    // =========================================================================

    /**
     * Menampilkan form untuk mengubah data arsip yang sudah ada.
     * Hanya untuk Arsiparis (id_role: 5) — dijaga filter route.
     *
     * @param int $id id_arsip
     */
    public function edit($id)
    {
        $session   = session();
        $id_opd    = $session->get('id_opd');
        $nama_role = $session->get('nama_role');

        $arsip = $this->arsipModel->find($id);

        if (! $arsip) {
            return redirect()->to('/arsip')->with('error', 'Data arsip tidak ditemukan.');
        }

        $opd_id = $id_opd ?: ($arsip['id_opd'] ?? null);

        // Ambil data dropdown SPT (OPD terkait atau yang terikat pada arsip ini)
        $sptQuery = $this->sptModel;
        if (!empty($opd_id)) {
            $sptQuery = $sptQuery->where('id_opd', $opd_id);
        }
        $spt_list = $sptQuery->orderBy('created_at', 'DESC')->findAll();

        // Ambil data dropdown Bidang dalam OPD
        $bidangQuery = $this->bidangModel;
        if (!empty($opd_id)) {
            $bidangQuery = $bidangQuery->where('id_opd', $opd_id);
        }
        $bidang_list = $bidangQuery->orderBy('nama_bidang', 'ASC')->findAll();

        // Ambil master Kode Klasifikasi
        $klasifikasi_list = $this->db->table('kode_klasifikasi')
            ->select('id_kode_klasifikasi, kode, nama_klasifikasi')
            ->orderBy('kode', 'ASC')
            ->get()
            ->getResultArray();

        // Ambil data JRA existing untuk klasifikasi arsip ini
        $jraModel = new \App\Models\JraModel();
        $initial_jra = null;
        if (!empty($arsip['id_kode_klasifikasi'])) {
            $initial_jra = $jraModel->getByKlasifikasi($arsip['id_kode_klasifikasi']);
        }

        // Informasi berkas file saat ini
        $file_info = null;
        if (!empty($arsip['file_arsip'])) {
            $filePath = self::UPLOAD_PATH . $arsip['file_arsip'];
            $fileSize = file_exists($filePath) ? filesize($filePath) : null;
            $fileExt = strtoupper(pathinfo($arsip['file_arsip'], PATHINFO_EXTENSION));

            $formattedSize = '-';
            if ($fileSize !== null) {
                if ($fileSize >= 1048576) {
                    $formattedSize = round($fileSize / 1048576, 2) . ' MB';
                } elseif ($fileSize >= 1024) {
                    $formattedSize = round($fileSize / 1024, 2) . ' KB';
                } else {
                    $formattedSize = $fileSize . ' Bytes';
                }
            }

            $file_info = [
                'name'      => $arsip['file_arsip'],
                'format'    => $fileExt,
                'size'      => $formattedSize,
                'url'       => base_url(self::UPLOAD_URL . $arsip['file_arsip']),
                'is_wm'     => !empty($arsip['is_watermarked']),
                'wm_source' => $arsip['watermark_source'] ?? 'none',
            ];
        }

        return view('arsip/edit', [
            'title'            => 'Edit Arsip',
            'arsip'            => $arsip,
            'spt_list'         => $spt_list,
            'bidang_list'      => $bidang_list,
            'klasifikasi_list' => $klasifikasi_list,
            'initial_jra'      => $initial_jra,
            'file_info'        => $file_info,
            'user_role'        => $nama_role,
        ]);
    }

    // =========================================================================
    // update() — Simpan Perubahan Arsip
    // =========================================================================

    /**
     * Memproses pembaruan data arsip.
     * Jika ada file baru yang diunggah, file lama akan diganti.
     * Hanya untuk Arsiparis (id_role: 5) — dijaga filter route.
     *
     * @param int $id id_arsip
     */
    public function update($id)
    {
        $arsip = $this->arsipModel->find($id);

        if (! $arsip) {
            return redirect()->to('/arsip')->with('error', 'Data arsip tidak ditemukan.');
        }

        // ----- Validasi Input Form -----
        if (! $this->validate([
            'nomor_arsip'         => 'required|max_length[100]',
            'nama_arsip'          => 'required|max_length[255]',
            'id_kode_klasifikasi' => 'required',
            'id_bidang'           => 'required',
            'kurun_waktu'         => 'permit_empty|max_length[50]',
            'jumlah'              => 'permit_empty|numeric',
            'kondisi'             => 'permit_empty|max_length[50]',
        ])) {
            return redirect()->back()->withInput()->with('error', implode('<br>', $this->validator->getErrors()));
        }

        // ----- Cek Status Penilaian Sebelumnya (Siklus Revisi / Penolakan) -----
        $oldStatusAuten     = trim((string) ($arsip['status_autentikasi'] ?? ''));
        $isDitolakPenilaian = ($oldStatusAuten === 'Ditolak');
        $isRevisiPenilaian  = in_array($oldStatusAuten, ['Revisi Metadata', 'Perlu Revisi', 'Ditolak'], true);

        // ----- Proses File Baru (jika ada) -----
        $fileDigitalName = $arsip['file_arsip']; // Pertahankan file lama sebagai default
        $fileObj         = $this->request->getFile('file_arsip');
        $isTesting       = defined('ENVIRONMENT') && ENVIRONMENT === 'testing';
        $hasNewFile      = ($fileObj !== null && (($fileObj->isValid() && ! $fileObj->hasMoved()) || ($isTesting && $fileObj->getError() === UPLOAD_ERR_OK)));

        if ($isDitolakPenilaian && ! $hasNewFile) {
            return redirect()->back()->withInput()->with('error', 'Arsip berstatus Ditolak wajib mengunggah ulang berkas hasil alih media yang telah diperbaiki.');
        }

        $is_watermarked = $arsip['is_watermarked'];

        if ($hasNewFile) {
            $ext = strtolower($fileObj->getClientExtension() ?: pathinfo($fileObj->getName(), PATHINFO_EXTENSION));
            $allowedExt = explode(',', self::ALLOWED_TYPES);

            if (! in_array($ext, $allowedExt)) {
                return redirect()->back()->withInput()->with('error', 'Format file tidak diizinkan. Gunakan: PDF, JPG, JPEG, PNG, TIFF.');
            }

            if ($fileObj->getSize() > self::MAX_FILE_SIZE_KB * 1024) {
                return redirect()->back()->withInput()->with('error', 'Ukuran file melebihi batas maksimum 10 MB.');
            }

            // Hapus file lama jika ada
            if (! empty($arsip['file_arsip'])) {
                $oldFilePath = self::UPLOAD_PATH . $arsip['file_arsip'];
                if (file_exists($oldFilePath)) {
                    unlink($oldFilePath);
                }
            }

            // Simpan file baru
            $fileDigitalName = $fileObj->getRandomName();
            if ($isTesting && !is_uploaded_file($fileObj->getTempName())) {
                copy($fileObj->getTempName(), self::UPLOAD_PATH . $fileDigitalName);
            } else {
                $fileObj->move(self::UPLOAD_PATH, $fileDigitalName);
            }
            $is_watermarked = 0;
        }

        $generateWm = $this->request->getPost('generate_watermark');
        if ($generateWm !== null) {
            $watermark_source = ($generateWm == '1' || $generateWm === 'on') ? 'system' : 'none';
        } else {
            $watermark_source = $this->request->getPost('watermark_source') ?? ($arsip['watermark_source'] ?? 'none');
        }

        // Proses Watermark: generate ulang jika ada file baru, atau jika file lama belum di-watermark
        if ($watermark_source === 'system') {
            $ext = pathinfo((string) $fileDigitalName, PATHINFO_EXTENSION);
            $alreadyWatermarkedSameFile = ! $hasNewFile
                && (! empty($arsip['is_watermarked']) || str_starts_with(basename((string) $fileDigitalName), 'wm_'));

            if (strtolower($ext) === 'pdf' && ! $alreadyWatermarkedSameFile) {
                $watermarkService = new \App\Services\WatermarkService();
                $opd_name = 'DINAS/OPD TERKAIT';
                $db = \Config\Database::connect();
                $opd_row = $db->table('opd')->where('id_opd', $arsip['id_opd'])->get()->getRow();
                if ($opd_row) {
                    $opd_name = $opd_row->nama_opd;
                }

                $fullPath = self::UPLOAD_PATH . $fileDigitalName;
                $watermarkedPath = self::UPLOAD_PATH . 'wm_' . basename($fileDigitalName);

                if ($watermarkService->generateWatermark($fullPath, $watermarkedPath, $opd_name)) {
                    if (file_exists($fullPath)) {
                        unlink($fullPath);
                    }
                    $fileDigitalName = 'wm_' . basename($fileDigitalName);
                    $is_watermarked = 1;
                }
            }
        } elseif ($watermark_source === 'offline') {
            // Tandai sebagai offline watermark (tidak generate watermark sistem)
        } elseif ($watermark_source === 'none') {
            if ($hasNewFile) {
                $is_watermarked = 0;
            }
        }
        
        // Hitung JRA
        $retensi_aktif = (int) $this->request->getPost('retensi_aktif');
        $tanggal_retensi_aktif_berakhir = $arsip['tanggal_retensi_aktif_berakhir'];
        if ($retensi_aktif > 0) {
            $tanggal_retensi_aktif_berakhir = date('Y-m-d', strtotime("+$retensi_aktif years"));
        }

        // ----- Susun Data Update -----
        $session  = session();
        $userId   = $session->get('user_id');
        $userRole = $session->get('nama_role');

        // Arsiparis tidak diperbolehkan mengubah status_verifikasi secara manual
        $statusVerifikasiBaru = ($userRole === 'Arsiparis')
            ? ($arsip['status_verifikasi'] ?? 'Menunggu')
            : ($this->request->getPost('status_verifikasi') ?: $arsip['status_verifikasi']);

        $data = [
            'id_spt'             => $this->request->getPost('id_spt')           ?: null,
            'id_bidang'          => $this->request->getPost('id_bidang'),
            'id_kode_klasifikasi'  => $this->request->getPost('id_kode_klasifikasi'),
            'nomor_arsip'        => $this->request->getPost('nomor_arsip'),
            'nama_arsip'         => $this->request->getPost('nama_arsip'),
            'kurun_waktu'        => $this->request->getPost('kurun_waktu') ?: null,
            'jumlah'             => (int) ($this->request->getPost('jumlah') ?: 0),
            'kondisi'            => $this->request->getPost('kondisi') ?: 'Baik',
            'file_arsip'         => $fileDigitalName,
            'status_verifikasi'  => $statusVerifikasiBaru,
            'tanggal_retensi_aktif_berakhir' => $tanggal_retensi_aktif_berakhir,
            'is_watermarked'     => $is_watermarked,
            'watermark_source'   => $watermark_source,
            'updated_by'         => $userId,
        ];

        if ($isRevisiPenilaian) {
            $data['status_autentikasi'] = 'Belum Dinilai';
            $data['status_verifikasi']  = 'Menunggu';
        }

        if ($fileDigitalName !== $arsip['file_arsip'] && !empty($userId)) {
            $data['id_user_upload'] = $userId;
        }

        $this->arsipModel->skipValidation(true)->update($id, $data);

        log_activity('Arsip', 'UPDATE', 'Memperbarui data arsip: ' . ($data['nomor_arsip'] ?? $arsip['nomor_arsip']) . ' - ' . ($data['nama_arsip'] ?? $arsip['nama_arsip']), $arsip, $data);

        if ($isRevisiPenilaian) {
            try {
                notification_service()->notifyPenilaianRevisionResubmitted((string) $id, $userId, $oldStatusAuten, $hasNewFile);
            } catch (\Throwable $e) {
                log_message('error', 'Gagal mengirim notifikasi perbaikan arsip ke Admin Pemkab: ' . $e->getMessage());
            }

            return redirect()->to('/arsip')->with('success', 'Perbaikan arsip berhasil disimpan dan dikirim kembali ke Admin Pemkab untuk penilaian ulang.');
        }

        return redirect()->to('/arsip')->with('success', 'Data arsip berhasil diperbarui.');
    }

    // =========================================================================
    // delete() — Hapus Arsip
    // =========================================================================

    /**
     * Menghapus data arsip beserta file fisik digitalnya dari server.
     * Hanya untuk Arsiparis (id_role: 5) — dijaga filter route.
     *
     * @param int $id id_arsip
     */
    public function delete($id)
    {
        $arsip = $this->arsipModel->find($id);

        if (! $arsip) {
            return redirect()->to('/arsip')->with('error', 'Data arsip tidak ditemukan.');
        }

        // Catatan: Sesuai aturan sistem, file PDF fisik TIDAK dihapus dari server
        // untuk menjaga jejak audit dan pelestarian berkas digital.
        // Hanya record di database yang akan dihapus.

        // Cek jika terkait SPT, kembalikan status penugasannya
        if (!empty($arsip['id_spt'])) {
            $sptModel = new \App\Models\SptModel();
            $sptAssignmentModel = new \App\Models\SptAssignmentModel();
            
            // Kembalikan SPT ke status ditugaskan (sehingga muncul lagi di dropdown)
            $sptModel->update($arsip['id_spt'], ['status_penugasan' => 'ditugaskan']);
            
            // Kembalikan status penugasan user ke pending
            $assignment = $sptAssignmentModel->where('id_spt', $arsip['id_spt'])
                                             ->where('id_user', $arsip['created_by'])
                                             ->first();
            if ($assignment) {
                $sptAssignmentModel->update($assignment['id_assignment'], ['status' => 'pending']);
            }
        }

        // Hapus record dari database
        $this->arsipModel->delete($id);

        log_activity('Arsip', 'DELETE', 'Menghapus arsip: ' . ($arsip['nomor_arsip'] ?? '') . ' - ' . ($arsip['nama_arsip'] ?? ''));

        return redirect()->to('/arsip')->with('success', 'Data arsip berhasil dihapus secara permanen.');
    }

    // =========================================================================
    // verify() — Verifikasi Arsip oleh Kepala Bidang
    // =========================================================================

    public function verify($id)
    {
        $session = session();
        $userRole = $session->get('nama_role') ?? $session->get('role');
        if (!in_array($userRole, ['Kepala_Bidang', 'Kabid', 'Admin_Pemkab', 'Super_Admin'], true)) {
            return redirect()->to('/arsip')->with('error', 'Akses ditolak. Hanya Kepala Bidang yang dapat memverifikasi arsip.');
        }

        $arsip = $this->arsipModel->find($id);

        if (! $arsip) {
            return redirect()->to('/arsip')->with('error', 'Arsip tidak ditemukan.');
        }

        $currentStatus = strtolower(trim((string)($arsip['status_verifikasi'] ?? '')));
        if ($currentStatus !== 'menunggu' && $currentStatus !== 'draft') {
            return redirect()->to('/arsip/detail/' . $id)->with('error', 'Arsip ini sudah diverifikasi.');
        }

        // Pastikan Kabid hanya bisa memverifikasi arsip di OPD-nya
        if (!in_array($userRole, ['Admin_Pemkab', 'Super_Admin'], true) && !empty($session->get('id_opd')) && $arsip['id_opd'] != $session->get('id_opd')) {
            return redirect()->to('/arsip/detail/' . $id)->with('error', 'Anda tidak berhak memverifikasi arsip dari OPD lain.');
        }

        $this->arsipModel->update($id, [
            'status_verifikasi' => 'Selesai',
            'updated_by'        => $session->get('user_id'),
        ]);

        log_activity('Arsip', 'VERIFY', 'Memverifikasi berkas arsip: ' . ($arsip['nomor_arsip'] ?? '') . ' (Status: Selesai)');

        // Kirim Notifikasi ke Arsiparis Pembuat (Skenario C1)
        try {
            notification_service()->notifyArsipVerified((string)$id, $session->get('user_id'));
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mengirim notifikasi verifikasi arsip: ' . $e->getMessage());
        }

        // Kirim Notifikasi Penilaian Arsip ke Admin Pemkab (Pemberitahuan berkas telah disahkan/diverifikasi)
        try {
            notification_service()->notifyArsipDisahkanForPenilaian((string)$id, $session->get('user_id'), date('Y-m-d'));
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mengirim notifikasi penilaian arsip ke Admin Pemkab: ' . $e->getMessage());
        }

        return redirect()->to('/arsip/detail/' . $id)->with('success', 'Arsip berhasil diverifikasi.');
    }

    /**
     * Menyajikan file berkas fisik arsip secara aman.
     * Digunakan untuk iframe pratinjau dokumen maupun buka berkas di tab baru.
     *
     * @param string $filename Nama berkas arsip
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function serveFile(string $filename)
    {
        $safeFilename = basename($filename);
        $filePath = self::UPLOAD_PATH . $safeFilename;

        if (!file_exists($filePath) || !is_file($filePath)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("Berkas arsip {$safeFilename} tidak ditemukan pada server.");
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimeTypes = [
            'pdf'  => 'application/pdf',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'tif'  => 'image/tiff',
            'tiff' => 'image/tiff',
        ];
        $mime = $mimeTypes[$ext] ?? (mime_content_type($filePath) ?: 'application/octet-stream');

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $safeFilename . '"')
            ->setHeader('Content-Length', (string) filesize($filePath))
            ->setHeader('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->setHeader('Pragma', 'no-cache')
            ->setHeader('Expires', '0')
            ->setBody(file_get_contents($filePath));
    }
}
