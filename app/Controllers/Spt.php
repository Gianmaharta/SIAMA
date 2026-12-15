<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\SptModel;
use App\Models\SptPelaksanaModel; // TODO: Can be removed later
use App\Models\UserModel;
use App\Models\SptAssignmentModel;
use App\Models\WebsiteSettingModel;
use App\Services\BeritaAcaraTteService;
use App\Services\SptPdfGeneratorService;

class Spt extends BaseController
{
    protected $sptModel;
    protected $sptPelaksanaModel;
    protected $userModel;
    protected $sptAssignmentModel;
    protected SptPdfGeneratorService $sptPdfGenerator;

    public function __construct()
    {
        $this->sptModel = new SptModel();
        $this->sptPelaksanaModel = new SptPelaksanaModel();
        $this->userModel = new UserModel();
        $this->sptAssignmentModel = new SptAssignmentModel();
        $this->sptPdfGenerator = new SptPdfGeneratorService();
        helper('logger');
    }

    /**
     * Mengambil daftar Kepala Bidang aktif di suatu OPD (beserta nama bidangnya).
     */
    protected function getActiveKabidListByOpd(?string $id_opd): array
    {
        $db = \Config\Database::connect();
        $builder = $db->table('users u')
            ->select('u.id_user, u.nama, u.email, u.id_bidang, b.nama_bidang')
            ->join('user_roles ur', 'ur.id_user = u.id_user')
            ->join('roles r', 'r.id_role = ur.id_role')
            ->join('bidang b', 'b.id_bidang = u.id_bidang', 'left')
            ->whereIn('r.nama_role', ['Kepala_Bidang', 'Kepala Bidang', 'Kabid'])
            ->where('u.is_active', 1);

        if ($id_opd !== null) {
            $builder->where('u.id_opd', $id_opd);
        }

        $rows = $builder
            ->orderBy('b.nama_bidang', 'ASC')
            ->orderBy('u.nama', 'ASC')
            ->get()
            ->getResultArray();

        $unique = [];
        foreach ($rows as $row) {
            $uid = $row['id_user'] ?? '';
            if ($uid !== '' && !isset($unique[$uid])) {
                $unique[$uid] = $row;
            }
        }

        return array_values($unique);
    }

    /**
     * Memeriksa apakah Kepala Bidang yang login berhak mengakses / menugaskan SPT ini.
     */
    protected function canKabidAccessSpt(array $spt, ?string $userId, ?string $idBidang, ?string $idOpd): bool
    {
        if ($idOpd !== null && ($spt['id_opd'] ?? null) !== $idOpd) {
            return false;
        }

        if (!empty($spt['id_kabid_tujuan'])) {
            return $spt['id_kabid_tujuan'] === $userId;
        }

        if (!empty($spt['id_bidang'])) {
            return empty($idBidang) || $spt['id_bidang'] === $idBidang;
        }

        return true;
    }

    public function index()
    {
        $session = session();
        $nama_role = $session->get('nama_role');
        $id_opd  = $session->get('id_opd');
        $user_id = $session->get('user_id');

        // Jika Kepala Bidang -> Tampilkan hanya SPT yang ditujukan kepadanya / bidangnya (+ SPT lama tanpa tujuan)
        if (in_array($nama_role, ['Kepala_Bidang', 'Kepala Bidang', 'Kabid'], true)) {
            $data['spt_list'] = $this->sptModel->getSptByOpd($id_opd, $session->get('id_bidang'), $user_id);
        }
        // Jika Pimpinan atau Admin OPD -> Tampilkan semua SPT di OPD tersebut (Terbaru paling atas)
        elseif (in_array($nama_role, ['Pimpinan', 'Kepala_Dinas', 'Kepala Dinas', 'Admin_OPD', 'Administrator OPD'], true)) {
            $data['spt_list'] = $this->sptModel->getSptByOpd($id_opd);
        } 
        // Jika Arsiparis -> Tampilkan hanya penugasan SPT miliknya (Terbaru paling atas)
        elseif ($nama_role === 'Arsiparis') {
            $data['spt_list'] = $this->sptModel->getSptByPelaksana($user_id);
        }
        // Jika Admin Pemkab -> Bisa lihat semua data secara global
        else {
            $data['spt_list'] = $this->sptModel->getAllSptWithArsipCount();
        }

        // Hitung Statistik Informasi SPT & Tetapkan Status Pekerjaan Dinamis
        $totalSpt = count($data['spt_list'] ?? []);
        $belumDitugaskan = 0; // atau Belum Dimulai untuk Arsiparis
        $ditugaskan = 0;      // atau Sedang Diproses untuk Arsiparis
        $selesai = 0;

        foreach ($data['spt_list'] as &$item) {
            $countArsip = (int)($item['jumlah_arsip'] ?? 0);
            $assignStatus = strtolower(trim($item['assignment_status'] ?? ''));
            $sptStatusPenugasan = strtolower(trim($item['status_penugasan'] ?? ''));

            if ($nama_role === 'Arsiparis') {
                if ($assignStatus === 'selesai' || $sptStatusPenugasan === 'selesai') {
                    $item['status_pekerjaan'] = 'Selesai';
                    $selesai++;
                } elseif ($assignStatus === 'proses' || $countArsip > 0) {
                    $item['status_pekerjaan'] = 'Sedang Diproses';
                    $ditugaskan++;
                } else {
                    $item['status_pekerjaan'] = 'Belum Dimulai';
                    $belumDitugaskan++;
                }
            } else {
                if ($sptStatusPenugasan === 'selesai') {
                    $selesai++;
                } elseif (in_array($sptStatusPenugasan, ['ditugaskan', 'proses', 'dalam proses'])) {
                    $ditugaskan++;
                } else {
                    $belumDitugaskan++;
                }
            }
        }
        unset($item);

        $data['totalSpt'] = $totalSpt;
        $data['belumDitugaskan'] = $belumDitugaskan;
        $data['ditugaskan'] = $ditugaskan;
        $data['selesai'] = $selesai;
        $data['user_role'] = $nama_role;
        $data['kabid_list'] = in_array($nama_role, ['Pimpinan', 'Kepala_Dinas', 'Kepala Dinas'], true)
            ? $this->getActiveKabidListByOpd($id_opd)
            : [];

        return view('spt/index', $data);
    }

    public function create()
    {
        $session = session();
        
        // Proteksi: Hanya Pimpinan / Kepala Dinas yang boleh
        if (!in_array($session->get('nama_role'), ['Pimpinan', 'Kepala_Dinas', 'Kepala Dinas'])) {
            return redirect()->to('/spt')->with('error', 'Akses ditolak. Hanya Pimpinan yang dapat menerbitkan SPT.');
        }

        $id_opd  = $session->get('id_opd');

        // Ambil daftar pengguna dengan role Arsiparis (id_role = 5) di OPD yang sama
        // Query builder untuk mendapatkan user arsiparis
        $db = \Config\Database::connect();
        $builder = $db->table('users');
        $builder->select('users.*');
        $builder->join('user_roles', 'user_roles.id_user = users.id_user');
        $builder->join('roles', 'roles.id_role = user_roles.id_role');
        $builder->where('roles.nama_role', 'Arsiparis');
        
        if ($id_opd !== null) {
            $builder->where('users.id_opd', $id_opd);
        }
        
        $data['arsiparis_list'] = $builder->get()->getResultArray();
        $data['kabid_list'] = $this->getActiveKabidListByOpd($id_opd);

        return view('spt/create', $data);
    }

    public function store()
    {
        $session = session();

        // Proteksi: Hanya Pimpinan / Kepala Dinas yang boleh
        if (!in_array($session->get('nama_role'), ['Pimpinan', 'Kepala_Dinas', 'Kepala Dinas'])) {
            return redirect()->to('/spt')->with('error', 'Akses ditolak. Hanya Pimpinan yang dapat menerbitkan SPT.');
        }

        // Validasi input manual wajib
        $nomorSpt       = trim((string) $this->request->getPost('nomor_spt'));
        $tanggalSpt     = trim((string) $this->request->getPost('tanggal_spt'));
        $perihal        = trim((string) $this->request->getPost('perihal'));
        $tanggalMulai   = trim((string) $this->request->getPost('tanggal_mulai'));
        $tanggalSelesai = trim((string) $this->request->getPost('tanggal_selesai'));
        $idKabidTujuan  = trim((string) $this->request->getPost('id_kabid_tujuan'));

        if ($nomorSpt === '' || $tanggalSpt === '' || $perihal === '' || $tanggalMulai === '' || $tanggalSelesai === '') {
            return redirect()->back()->withInput()->with('error', 'Nomor SPT, tanggal terbit, perihal, tanggal mulai, dan tanggal selesai wajib diisi secara manual.');
        }

        if ($idKabidTujuan === '') {
            return redirect()->back()->withInput()->with('error', 'Kepala Bidang tujuan wajib dipilih.');
        }

        $db = \Config\Database::connect();
        $targetKabid = $db->table('users u')
            ->select('u.id_user, u.id_opd, u.id_bidang, u.nama')
            ->join('user_roles ur', 'ur.id_user = u.id_user')
            ->join('roles r', 'r.id_role = ur.id_role')
            ->where('u.id_user', $idKabidTujuan)
            ->where('u.is_active', 1)
            ->whereIn('r.nama_role', ['Kepala_Bidang', 'Kepala Bidang', 'Kabid'])
            ->get()
            ->getRowArray();

        $pimpinanOpd = $session->get('id_opd');
        if (!$targetKabid || ($pimpinanOpd !== null && ($targetKabid['id_opd'] ?? null) !== $pimpinanOpd)) {
            return redirect()->back()->withInput()->with('error', 'Kepala Bidang tujuan tidak valid atau bukan berasal dari OPD Anda.');
        }

        $tsSpt     = strtotime($tanggalSpt);
        $tsMulai   = strtotime($tanggalMulai);
        $tsSelesai = strtotime($tanggalSelesai);

        if ($tsSpt === false || $tsMulai === false || $tsSelesai === false) {
            return redirect()->back()->withInput()->with('error', 'Format tanggal SPT atau periode pelaksanaan tidak valid.');
        }

        if ($tsSelesai < $tsMulai) {
            return redirect()->back()->withInput()->with('error', 'Tanggal selesai pelaksanaan tidak boleh lebih awal dari tanggal mulai pelaksanaan.');
        }

        $id_spt = function_exists('generate_uuidv4') ? generate_uuidv4() : vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex(random_bytes(16)), 4));
        $now    = date('Y-m-d H:i:s');

        // Data Utama SPT
        $sptData = [
            'id_spt'           => $id_spt,
            'nomor_spt'        => $nomorSpt,
            'tanggal_spt'      => $tanggalSpt,
            'perihal'          => $perihal,
            'tanggal_mulai'    => $tanggalMulai,
            'tanggal_selesai'  => $tanggalSelesai,
            'status'           => 'Aktif',
            'status_penugasan' => 'belum_ditugaskan',
            'id_opd'           => $pimpinanOpd,
            'id_bidang'        => $targetKabid['id_bidang'] ?? null,
            'id_pimpinan'      => $session->get('user_id'), // Yang menerbitkan
            'id_kabid_tujuan'  => $targetKabid['id_user'],
            'file_spt'         => null,
            'created_at'       => $now,
            'updated_at'       => $now
        ];

        $tteMeta  = $this->sptPdfGenerator->generateTteMetadata($sptData, $now);
        $sptData  = array_merge($sptData, $tteMeta);

        $uploadDir       = FCPATH . 'uploads/spt';
        $modeDokumen     = strtolower(trim((string) ($this->request->getPost('mode_dokumen') ?? '')));
        $fileSpt         = $this->request->getFile('file_spt');
        $hasUploadedFile = $fileSpt !== null && $fileSpt->getError() !== UPLOAD_ERR_NO_FILE;
        $isTesting       = defined('ENVIRONMENT') && ENVIRONMENT === 'testing';
        $isAutoPdf       = false;
        $fileName        = null;

        if ($modeDokumen === 'upload' || ($modeDokumen === '' && $hasUploadedFile)) {
            if (!$hasUploadedFile) {
                return redirect()->back()->withInput()->with('error', 'File SPT wajib diunggah jika memilih mode unggah manual.');
            }

            if ((!$isTesting && !$fileSpt->isValid()) || ($isTesting && $fileSpt->getError() !== UPLOAD_ERR_OK)) {
                return redirect()->back()->withInput()->with('error', 'Gagal mengunggah file. ' . $fileSpt->getErrorString());
            }

            // Cek ekstensi dan ukuran (format PDF, maks 5MB)
            $ext = strtolower($fileSpt->getClientExtension() ?: $fileSpt->getExtension());
            if ($ext !== 'pdf' && $fileSpt->getClientMimeType() !== 'application/pdf') {
                return redirect()->back()->withInput()->with('error', 'Format file harus PDF.');
            }

            if ($fileSpt->getSize() > 5 * 1024 * 1024) {
                return redirect()->back()->withInput()->with('error', 'Ukuran file melebihi batas maksimal 5MB.');
            }

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $fileName = $fileSpt->getRandomName();
            if ($isTesting && !is_uploaded_file($fileSpt->getTempName())) {
                copy($fileSpt->getTempName(), $uploadDir . '/' . $fileName);
            } else {
                $fileSpt->move($uploadDir, $fileName);
            }
        } else {
            try {
                $fileName  = $this->sptPdfGenerator->generateAndSave($sptData);
                $isAutoPdf = true;
            } catch (\Throwable $e) {
                log_message('error', 'Gagal generate PDF SPT otomatis: ' . $e->getMessage());
                return redirect()->back()->withInput()->with('error', 'Gagal membuat dokumen PDF SPT otomatis. Silakan coba lagi.');
            }
        }

        $sptData['file_spt'] = $fileName;

        // Validasi dan Insert SPT
        if (!$this->sptModel->insert($sptData)) {
            if (!empty($fileName) && is_file($uploadDir . '/' . $fileName)) {
                @unlink($uploadDir . '/' . $fileName);
            }
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan data SPT. Periksa kembali inputan Anda.');
        }

        $logPrefix = $isAutoPdf
            ? 'Menerbitkan Surat Perintah Tugas baru (PDF otomatis): '
            : 'Menerbitkan Surat Perintah Tugas baru: ';
        log_activity('SPT', 'CREATE', $logPrefix . $sptData['nomor_spt']);

        // Skenario A: Kirim Notifikasi ke Kepala Bidang terkait di OPD
        try {
            notification_service()->notifySptCreated((string)$id_spt, $session->get('user_id'));
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mengirim notifikasi penerbitan SPT: ' . $e->getMessage());
        }

        $successMessage = $isAutoPdf
            ? 'SPT berhasil diterbitkan dan dokumen PDF resmi telah dibuat otomatis. Menunggu penugasan oleh Kepala Bidang.'
            : 'SPT berhasil diterbitkan. Menunggu penugasan oleh Kepala Bidang.';

        return redirect()->to('/spt')->with('success', $successMessage);
    }

    public function detail($id)
    {
        $session = session();
        $data['spt'] = $this->sptModel->find($id);

        if (!$data['spt']) {
            return redirect()->to('/spt')->with('error', 'SPT tidak ditemukan.');
        }

        $db = \Config\Database::connect();

        // Ambil nama pimpinan penerbit jika ada
        $pimpinan = null;
        if (!empty($data['spt']['id_pimpinan'])) {
            $pimpinan = $db->table('users')->where('id_user', $data['spt']['id_pimpinan'])->get()->getRowArray();
        }
        $data['pimpinan'] = $pimpinan;

        // Ambil data OPD jika ada
        $opd = null;
        if (!empty($data['spt']['id_opd'])) {
            $opd = $db->table('opd')->where('id_opd', $data['spt']['id_opd'])->get()->getRowArray();
        }
        $data['opd'] = $opd;

        // Ambil data Kepala Bidang & Bidang tujuan jika ada
        $kabidTujuan = null;
        if (!empty($data['spt']['id_kabid_tujuan'])) {
            $kabidTujuan = $db->table('users')->where('id_user', $data['spt']['id_kabid_tujuan'])->get()->getRowArray();
        }
        $bidangTujuan = null;
        if (!empty($data['spt']['id_bidang'])) {
            $bidangTujuan = $db->table('bidang')->where('id_bidang', $data['spt']['id_bidang'])->get()->getRowArray();
        }
        $data['kabid_tujuan']  = $kabidTujuan;
        $data['bidang_tujuan'] = $bidangTujuan;

        // Ambil daftar pelaksana dari tabel spt_assignments
        $builder = $db->table('spt_assignments');
        $builder->select('users.id_user, users.nama, users.email, bidang.nama_bidang, spt_assignments.status, spt_assignments.created_at as tgl_ditugaskan, assigner.nama as nama_assigner');
        $builder->join('users', 'users.id_user = spt_assignments.id_user');
        $builder->join('bidang', 'bidang.id_bidang = users.id_bidang', 'left');
        $builder->join('users as assigner', 'assigner.id_user = spt_assignments.assigned_by', 'left');
        $builder->where('spt_assignments.id_spt', $id);
        
        $data['spt'] = $this->sptPdfGenerator->ensureTteForSpt($data['spt']);
        $tteService = new BeritaAcaraTteService($db);

        $data['pelaksana_list']  = $builder->get()->getResultArray();
        $data['user_role']       = $session->get('nama_role');
        $data['can_kabid_assign'] = in_array($data['user_role'], ['Kepala_Bidang', 'Kepala Bidang', 'Kabid'], true)
            && $this->canKabidAccessSpt($data['spt'], $session->get('user_id'), $session->get('id_bidang'), $session->get('id_opd'));
        $data['tte_verify_url']     = ! empty($data['spt']['tte_token']) ? $this->sptPdfGenerator->getVerificationUrl($data['spt']['tte_token']) : null;
        $data['tte_kode']           = $this->sptPdfGenerator->formatKodeTte($data['spt']['tte_token'] ?? null);
        $data['tte_qr_data_uri']    = $data['tte_verify_url'] ? $tteService->generateQrDataUri($data['tte_verify_url'], 5) : null;
        $data['tte_signed_at_wita'] = $tteService->formatWaktuWita($data['spt']['tte_signed_at'] ?? ($data['spt']['created_at'] ?? null));
        $data['bsre_logo_data_uri'] = $tteService->getBsreLogoDataUri();

        return view('spt/detail', $data);
    }

    public function delete($id)
    {
        $session = session();

        // Proteksi: Hanya Pimpinan yang boleh
        if (!in_array($session->get('nama_role'), ['Pimpinan', 'Kepala_Dinas', 'Kepala Dinas'], true)) {
            return redirect()->to('/spt')->with('error', 'Akses ditolak. Hanya Pimpinan yang dapat menghapus SPT.');
        }

        $spt = $this->sptModel->find($id);

        if (!$spt) {
            return redirect()->to('/spt')->with('error', 'SPT tidak ditemukan.');
        }

        // Pastikan pimpinan hanya bisa hapus SPT di OPD-nya
        if (($spt['id_opd'] ?? null) !== $session->get('id_opd')) {
            return redirect()->to('/spt')->with('error', 'Anda tidak berhak menghapus SPT dari OPD lain.');
        }

        $db = \Config\Database::connect();

        // Pengaman integritas: cegah penghapusan jika SPT sudah terhubung ke arsip atau berita acara
        if ($db->tableExists('arsip')) {
            $arsipCount = $db->table('arsip')->where('id_spt', $id)->countAllResults();
            if ($arsipCount > 0) {
                return redirect()->to('/spt')->with('error', 'SPT tidak dapat dihapus karena sudah terhubung dengan ' . $arsipCount . ' arsip digital.');
            }
        }

        if ($db->tableExists('berita_acara')) {
            $baCount = $db->table('berita_acara')->where('id_spt', $id)->countAllResults();
            if ($baCount > 0) {
                return redirect()->to('/spt')->with('error', 'SPT tidak dapat dihapus karena sudah dijadikan dasar Berita Acara.');
            }
        }

        $db->transBegin();

        try {
            if ($db->tableExists('spt_assignments')) {
                $db->table('spt_assignments')->where('id_spt', $id)->delete();
            }

            if ($db->tableExists('spt_pelaksana')) {
                $this->sptPelaksanaModel->where('id_spt', $id)->delete();
            }

            if ($db->tableExists('notifications')) {
                $db->table('notifications')
                    ->where('reference_id', $id)
                    ->where('reference_type', 'spt')
                    ->delete();
            }

            $this->sptModel->delete($id);
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Gagal menghapus SPT: ' . $e->getMessage());
            return redirect()->to('/spt')->with('error', 'Terjadi kesalahan saat menghapus data SPT.');
        }

        // Hapus file fisik PDF setelah transaksi database berhasil commit
        if (!empty($spt['file_spt'])) {
            $filePath = FCPATH . 'uploads/spt/' . basename((string) $spt['file_spt']);
            if (is_file($filePath)) {
                @unlink($filePath);
            }
        }

        log_activity('SPT', 'DELETE', 'Menghapus Surat Perintah Tugas: ' . ($spt['nomor_spt'] ?? $id));

        return redirect()->to('/spt')->with('success', 'Data SPT dan file PDF lampirannya berhasil dihapus.');
    }

    public function assign($id_spt)
    {
        $session = session();
        $nama_role = $session->get('nama_role');
        $id_opd  = $session->get('id_opd');
        $id_bidang = $session->get('id_bidang');

        if (!in_array($nama_role, ['Kepala_Bidang', 'Kepala Bidang', 'Kabid'])) {
            return redirect()->to('/spt')->with('error', 'Akses ditolak. Hanya Kepala Bidang yang dapat menugaskan Arsiparis.');
        }

        $spt = $this->sptModel->find($id_spt);
        if (!$spt || $spt['status_penugasan'] !== 'belum_ditugaskan') {
            return redirect()->to('/spt')->with('error', 'SPT tidak valid atau sudah ditugaskan.');
        }

        if (!$this->canKabidAccessSpt($spt, $session->get('user_id'), $id_bidang, $id_opd)) {
            return redirect()->to('/spt')->with('error', 'Akses ditolak. SPT ini ditujukan kepada Kepala Bidang lain.');
        }

        $db = \Config\Database::connect();

        // Ambil data Kepala Bidang & Bidang tujuan jika ada
        $kabidTujuan = !empty($spt['id_kabid_tujuan'])
            ? $db->table('users')->where('id_user', $spt['id_kabid_tujuan'])->get()->getRowArray()
            : null;
        $bidangTujuan = !empty($spt['id_bidang'])
            ? $db->table('bidang')->where('id_bidang', $spt['id_bidang'])->get()->getRowArray()
            : null;

        // Ambil nama bidang jika login sebagai Kepala Bidang
        $nama_bidang = null;
        if ($id_bidang) {
            $bidangRow = $db->table('bidang')->where('id_bidang', $id_bidang)->get()->getRowArray();
            $nama_bidang = $bidangRow['nama_bidang'] ?? null;
        }

        // Ambil daftar Arsiparis
        $builder = $db->table('users');
        $builder->select('users.*, bidang.nama_bidang');
        $builder->join('user_roles', 'user_roles.id_user = users.id_user');
        $builder->join('roles', 'roles.id_role = user_roles.id_role');
        $builder->join('bidang', 'bidang.id_bidang = users.id_bidang', 'left');
        $builder->where('roles.nama_role', 'Arsiparis');
        $builder->where('users.is_active', 1);

        if ($id_opd !== null) {
            $builder->where('users.id_opd', $id_opd);
        }

        // Jika Kepala Bidang: Filter HANYA Arsiparis di bidangnya
        if ($nama_role === 'Kepala_Bidang' && $id_bidang) {
            $builder->where('users.id_bidang', $id_bidang);
        }
        
        $data['arsiparis_list'] = $builder->get()->getResultArray();
        $data['spt']            = $spt;
        $data['id_bidang']      = $id_bidang;
        $data['nama_bidang']    = $nama_bidang;
        $data['kabid_tujuan']   = $kabidTujuan;
        $data['bidang_tujuan']  = $bidangTujuan;
        $data['user_role']      = $nama_role;

        return view('spt/assign', $data);
    }

    public function processAssign($id_spt)
    {
        $session = session();
        $nama_role = $session->get('nama_role');
        if (!in_array($nama_role, ['Kepala_Bidang', 'Kepala Bidang', 'Kabid'])) {
            return redirect()->to('/spt')->with('error', 'Akses ditolak. Hanya Kepala Bidang yang berhak menugaskan Arsiparis.');
        }

        $spt = $this->sptModel->find($id_spt);
        if (!$spt || $spt['status_penugasan'] !== 'belum_ditugaskan') {
            return redirect()->to('/spt')->with('error', 'SPT tidak valid atau sudah ditugaskan.');
        }

        if (!$this->canKabidAccessSpt($spt, $session->get('user_id'), $session->get('id_bidang'), $session->get('id_opd'))) {
            return redirect()->to('/spt')->with('error', 'Akses ditolak. SPT ini ditujukan kepada Kepala Bidang lain.');
        }

        $id_user = $this->request->getPost('id_user');
        if (empty($id_user)) {
            return redirect()->back()->with('error', 'Silakan pilih Arsiparis.');
        }

        // Validasi: jika Kepala_Bidang, pastikan arsiparis yang dipilih benar-benar di bidangnya
        if ($nama_role === 'Kepala_Bidang') {
            $id_bidang = $session->get('id_bidang');
            $targetUser = $this->userModel->find($id_user);
            if (!$targetUser || ($id_bidang && $targetUser['id_bidang'] !== $id_bidang)) {
                return redirect()->back()->with('error', 'Arsiparis yang dipilih bukan berada di bidang Anda.');
            }
        }

        // Simpan ke spt_assignments
        $assignmentData = [
            'id_assignment' => function_exists('generate_uuidv4') ? generate_uuidv4() : vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex(random_bytes(16)), 4)),
            'id_spt'        => $id_spt,
            'id_user'       => $id_user,
            'assigned_by'   => $session->get('user_id'),
            'status'        => 'pending',
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s')
        ];

        if (!$this->sptAssignmentModel->insert($assignmentData)) {
            return redirect()->back()->with('error', 'Gagal menugaskan Arsiparis.');
        }

        // Update status SPT
        $this->sptModel->update($id_spt, ['status_penugasan' => 'ditugaskan']);

        $spt = $this->sptModel->find($id_spt);
        if ($spt && $this->sptPdfGenerator->isAutoGeneratedFile($spt['file_spt'] ?? null)) {
            try {
                $newFile = $this->sptPdfGenerator->generateAndSave($spt, $spt['file_spt']);
                $this->sptModel->update($id_spt, ['file_spt' => $newFile]);
            } catch (\Throwable $e) {
                log_message('warning', 'Gagal memperbarui PDF SPT otomatis setelah penugasan: ' . $e->getMessage());
            }
        }

        $arsiparis = $this->userModel->find($id_user);
        $namaArsiparis = $arsiparis['nama'] ?? 'Arsiparis';
        $nomorSpt = $spt['nomor_spt'] ?? $id_spt;
        log_activity('SPT', 'ASSIGN', "Menugaskan pelaksana {$namaArsiparis} pada SPT: " . $nomorSpt);

        // Kirim Notifikasi ke Arsiparis
        try {
            notification_service()->notifySptAssigned($id_spt, $id_user, $session->get('user_id'));
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mengirim notifikasi SPT: ' . $e->getMessage());
        }

        return redirect()->to('/spt')->with('success', "SPT {$nomorSpt} berhasil ditugaskan kepada {$namaArsiparis}.");
    }

    public function startProcess($id_spt)
    {
        $session = session();
        if ($session->get('nama_role') !== 'Arsiparis') {
            return redirect()->to('/spt')->with('error', 'Akses ditolak.');
        }

        // Cari assignment terkait
        $assignment = $this->sptAssignmentModel->where('id_spt', $id_spt)
                                               ->where('id_user', $session->get('user_id'))
                                               ->first();

        if (!$assignment) {
            return redirect()->to('/spt')->with('error', 'Tugas tidak ditemukan.');
        }

        // Ubah status assignment ke proses
        $this->sptAssignmentModel->update($assignment['id_assignment'], ['status' => 'proses']);

        log_activity('SPT', 'START', 'Memulai pelaksanaan pekerjaan SPT: ' . $id_spt);

        // Skenario C: Kirim Notifikasi ke Kepala Bidang yang menugaskan bahwa pekerjaan telah dimulai
        try {
            notification_service()->notifySptStarted((string)$id_spt, $session->get('user_id'));
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mengirim notifikasi pekerjaan SPT dimulai: ' . $e->getMessage());
        }

        // Redirect ke halaman buat arsip dengan param spt_id
        return redirect()->to('/arsip/create?id_spt=' . $id_spt);
    }

    /**
     * Mencetak / men-stream PDF SPT resmi langsung dari template sistem.
     */
    public function cetak($id)
    {
        $session = session();
        $spt = $this->sptModel->find($id);

        if (!$spt) {
            return redirect()->to('/spt')->with('error', 'SPT tidak ditemukan.');
        }

        $namaRole = $session->get('nama_role');
        $userOpd  = $session->get('id_opd');
        $userId   = $session->get('user_id');

        if (!in_array($namaRole, ['Super_Admin', 'Admin_Pemkab'], true)) {
            if ($namaRole === 'Arsiparis') {
                $assigned = $this->sptAssignmentModel
                    ->where('id_spt', $id)
                    ->where('id_user', $userId)
                    ->first();
                if (!$assigned) {
                    return redirect()->to('/spt')->with('error', 'Akses ditolak. Anda tidak berhak mencetak dokumen SPT ini.');
                }
            } elseif (in_array($namaRole, ['Kepala_Bidang', 'Kepala Bidang', 'Kabid'], true)) {
                if (!$this->canKabidAccessSpt($spt, $userId, $session->get('id_bidang'), $userOpd)) {
                    return redirect()->to('/spt')->with('error', 'Akses ditolak. SPT ini ditujukan kepada Kepala Bidang lain.');
                }
            } elseif (($spt['id_opd'] ?? null) !== $userOpd) {
                return redirect()->to('/spt')->with('error', 'Akses ditolak. Anda tidak berhak mencetak dokumen SPT OPD lain.');
            }
        }

        $pdfBinary = $this->sptPdfGenerator->renderPdfBinary($spt);
        $safeName  = 'SPT_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) ($spt['nomor_spt'] ?? $id)) . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $safeName . '"')
            ->setHeader('Content-Length', (string) strlen($pdfBinary))
            ->setBody($pdfBinary);
    }

    /**
     * Memperbarui file PDF SPT otomatis (mis. setelah daftar pelaksana berubah).
     */
    public function regeneratePdf($id)
    {
        $session = session();

        if (!in_array($session->get('nama_role'), ['Pimpinan', 'Kepala_Dinas', 'Kepala Dinas'], true)) {
            return redirect()->to('/spt')->with('error', 'Akses ditolak. Hanya Pimpinan yang dapat memperbarui PDF SPT.');
        }

        $spt = $this->sptModel->find($id);
        if (!$spt) {
            return redirect()->to('/spt')->with('error', 'SPT tidak ditemukan.');
        }

        if (($spt['id_opd'] ?? null) !== $session->get('id_opd')) {
            return redirect()->to('/spt')->with('error', 'Anda tidak berhak memperbarui SPT dari OPD lain.');
        }

        try {
            $newFile = $this->sptPdfGenerator->generateAndSave($spt, $spt['file_spt'] ?? null);
            $this->sptModel->update($id, [
                'file_spt'   => $newFile,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal memperbarui dokumen PDF SPT otomatis: ' . $e->getMessage());
            return redirect()->to('/spt/detail/' . $id)->with('error', 'Gagal memperbarui dokumen PDF SPT otomatis.');
        }

        log_activity('SPT', 'UPDATE', 'Memperbarui dokumen PDF otomatis SPT: ' . ($spt['nomor_spt'] ?? $id));

        return redirect()->to('/spt/detail/' . $id)->with('success', 'Dokumen PDF SPT otomatis berhasil diperbarui.');
    }

    /**
     * Menyajikan file dokumen fisik SPT secara aman.
     * Digunakan untuk unduhan dan pratinjau berkas SPT.
     *
     * @param string $filename Nama berkas SPT
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function serveFile(string $filename)
    {
        $safeFilename = basename($filename);
        $filePath = FCPATH . 'uploads/spt/' . $safeFilename;

        if (!file_exists($filePath) || !is_file($filePath)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("Berkas SPT {$safeFilename} tidak ditemukan pada server.");
        }

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $safeFilename . '"')
            ->setHeader('Content-Length', (string) filesize($filePath))
            ->setBody(file_get_contents($filePath));
    }

    /**
     * Halaman verifikasi publik keaslian TTE Barcode Surat Perintah Tugas (tanpa wajib login).
     */
    public function verifikasi(string $token)
    {
        $settings = (new WebsiteSettingModel())->getAllMap();
        $spt      = $this->sptModel->findByTteToken($token);

        if (! $spt || empty($spt['tte_token'])) {
            return $this->response->setStatusCode(404)->setBody(view('spt/verifikasi_publik', [
                'is_valid' => false,
                'token'    => $token,
                'settings' => $settings,
            ]));
        }

        $db         = \Config\Database::connect();
        $tteService = new BeritaAcaraTteService($db);
        $spt        = $this->sptPdfGenerator->ensureTteForSpt($spt);

        $pelaksanaList = [];
        if ($db->tableExists('spt_assignments')) {
            $pelaksanaList = $db->table('spt_assignments')
                ->select('users.nama, users.email, bidang.nama_bidang, spt_assignments.status')
                ->join('users', 'users.id_user = spt_assignments.id_user')
                ->join('bidang', 'bidang.id_bidang = users.id_bidang', 'left')
                ->where('spt_assignments.id_spt', $spt['id_spt'])
                ->orderBy('spt_assignments.created_at', 'ASC')
                ->get()
                ->getResultArray();
        }

        $namaOpd   = trim((string) ($spt['nama_opd'] ?? '')) ?: 'Organisasi Perangkat Daerah';
        $verifyUrl = $this->sptPdfGenerator->getVerificationUrl($spt['tte_token']);

        return view('spt/verifikasi_publik', [
            'is_valid'           => true,
            'spt'                => $spt,
            'pelaksana_list'     => $pelaksanaList,
            'settings'           => $settings,
            'nama_opd'           => $namaOpd,
            'alamat_opd'         => ! empty($spt['alamat_opd']) ? $spt['alamat_opd'] : ($settings['contact_address'] ?? 'Singaraja, Kabupaten Buleleng, Bali'),
            'jabatan_pimpinan'   => $tteService->formatJabatanPimpinan($namaOpd),
            'tanggal_spt_id'     => $this->sptPdfGenerator->formatTanggalIndonesia($spt['tanggal_spt'] ?? null),
            'tanggal_mulai_id'   => $this->sptPdfGenerator->formatTanggalIndonesia($spt['tanggal_mulai'] ?? null),
            'tanggal_selesai_id' => $this->sptPdfGenerator->formatTanggalIndonesia($spt['tanggal_selesai'] ?? null),
            'tte_signed_at_wita' => $tteService->formatWaktuWita($spt['tte_signed_at'] ?? ($spt['created_at'] ?? null)),
            'tte_verify_url'     => $verifyUrl,
            'tte_kode'           => $this->sptPdfGenerator->formatKodeTte($spt['tte_token']),
            'tte_qr_data_uri'    => $tteService->generateQrDataUri($verifyUrl, 5),
            'bsre_logo_data_uri' => $tteService->getBsreLogoDataUri(),
        ]);
    }
}
