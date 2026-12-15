<?php

namespace App\Controllers;

use App\Models\BeritaAcaraModel;
use App\Models\BeritaAcaraDetailModel;
use App\Models\ArsipModel;
use App\Models\SptModel;
use App\Models\WebsiteSettingModel;
use App\Services\BeritaAcaraTteService;
use Dompdf\Dompdf;
use Dompdf\Options;

class BeritaAcara extends BaseController
{
    protected $beritaAcaraModel;
    protected $beritaAcaraDetailModel;
    protected $arsipModel;
    protected $sptModel;
    protected BeritaAcaraTteService $tteService;

    public function __construct()
    {
        $this->beritaAcaraModel = new BeritaAcaraModel();
        $this->beritaAcaraDetailModel = new BeritaAcaraDetailModel();
        $this->arsipModel = new ArsipModel();
        $this->sptModel = new SptModel();
        $this->tteService = new BeritaAcaraTteService();
        helper('logger');
    }

    public function index()
    {
        $role = session()->get('nama_role');
        $id_opd = session()->get('id_opd');
        $id_user = session()->get('user_id');

        $filters = [
            'search'  => trim((string) $this->request->getGet('search')),
            'tanggal' => trim((string) $this->request->getGet('tanggal')),
            'status'  => trim((string) $this->request->getGet('status')),
        ];

        // Tarik data berita acara
        // Jika Super Admin atau Admin Pemkab, lihat semua. Jika OPD, lihat milik OPD-nya.
        if (in_array($role, ['Super_Admin', 'Admin_Pemkab'], true)) {
            $data['berita_acara'] = $this->beritaAcaraModel->getBeritaAcaraWithRelations(null, null, $filters);
        } else {
            $data['berita_acara'] = $this->beritaAcaraModel->getBeritaAcaraWithRelations(null, $id_opd, $filters);
        }

        $data['filters'] = $filters;

        return view('berita_acara/index', $data);
    }

    public function create()
    {
        $session = session();
        $role = $session->get('nama_role');
        if ($role !== 'Arsiparis') {
            return redirect()->to('/berita-acara')->with('error', 'Akses ditolak. Hanya Arsiparis yang dapat membuat Berita Acara.');
        }
        $id_opd = $session->get('id_opd');
        $user_id = $session->get('user_id');
        
        // Ambil SPT aktif milik user (atau semua SPT milik OPD)
        $sptQuery = $this->sptModel;
        if (!empty($id_opd)) {
            $sptQuery = $sptQuery->where('id_opd', $id_opd);
        }
        $data['spt_list'] = $sptQuery->where('status', 'Aktif')->findAll();

        $data['selected_spt_id'] = trim((string) $this->request->getGet('id_spt'));

        // Ambil Arsip milik OPD yang belum punya id_berita_acara beserta info nomor SPT terkait
        $arsipQuery = $this->arsipModel
            ->select('arsip.*, spt.nomor_spt')
            ->join('spt', 'spt.id_spt = arsip.id_spt', 'left');
        if (!empty($id_opd)) {
            $arsipQuery->where('arsip.id_opd', $id_opd);
        }
        $data['arsip_list'] = $arsipQuery->where('arsip.id_berita_acara', null)
            ->orderBy('COALESCE(arsip.created_at, arsip.updated_at)', 'DESC', false)
            ->orderBy('arsip.created_at', 'DESC')
            ->orderBy('arsip.id_arsip', 'DESC')
            ->findAll();
        $data['user_role'] = $role;

        return view('berita_acara/create', $data);
    }

    public function store()
    {
        $session = session();
        if ($session->get('nama_role') !== 'Arsiparis') {
            return redirect()->to('/berita-acara')->with('error', 'Akses ditolak. Hanya Arsiparis yang dapat membuat Berita Acara.');
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $nomor_ba = trim((string) $this->request->getPost('nomor_ba'));
            $tanggal_ba = trim((string) $this->request->getPost('tanggal_ba'));
            $id_spt = $this->request->getPost('id_spt');
            $arsip_ids = $this->request->getPost('arsip_ids'); // array

            if (empty($nomor_ba) || empty($tanggal_ba)) {
                $db->transRollback();
                return redirect()->back()->withInput()->with('error', 'Nomor Berita Acara dan Tanggal wajib diisi.');
            }

            if (empty($arsip_ids) || !is_array($arsip_ids)) {
                $db->transRollback();
                return redirect()->back()->withInput()->with('error', 'Pilih minimal 1 arsip yang akan dimasukkan ke dalam Berita Acara.');
            }

            // Generate UUID manually for the header to use it in details
            $data_uuid = random_bytes(16);
            $data_uuid[6] = chr(ord($data_uuid[6]) & 0x0f | 0x40);
            $data_uuid[8] = chr(ord($data_uuid[8]) & 0x3f | 0x80);
            $id_ba = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data_uuid), 4));
            
            $session = session();
            $id_opd = $session->get('id_opd');
            if (empty($id_opd)) {
                $firstArsip = $this->arsipModel->find($arsip_ids[0]);
                $id_opd = $firstArsip['id_opd'] ?? null;
            }

            // Jika id_spt tidak disertakan dari form, deteksi dari arsip yang dipilih
            if (empty($id_spt) && !empty($arsip_ids)) {
                $firstArsipWithSpt = $this->arsipModel->whereIn('id_arsip', $arsip_ids)
                    ->where('id_spt IS NOT NULL')
                    ->where('id_spt !=', '')
                    ->first();
                if ($firstArsipWithSpt) {
                    $id_spt = $firstArsipWithSpt['id_spt'];
                }
            }

            $headerData = [
                'id_berita_acara' => $id_ba,
                'id_opd' => $id_opd,
                'id_spt' => $id_spt ?: null,
                'nomor_ba' => $nomor_ba,
                'tanggal_ba' => $tanggal_ba,
                'status_persetujuan' => 'Draf_Kabid',
                'id_pelaksana' => $session->get('user_id'),
            ];

            $this->beritaAcaraModel->insert($headerData);

            // Simpan Detail
            foreach ($arsip_ids as $id_arsip) {
                $insertRes = $this->beritaAcaraDetailModel->insert([
                    'id_berita_acara' => $id_ba,
                    'id_arsip' => $id_arsip
                ]);
                
                if (!$insertRes) {
                    throw new \Exception('Gagal menyimpan rincian arsip: ' . implode(', ', $this->beritaAcaraDetailModel->errors()));
                }

                // Update status di tabel arsip agar tak dipilih lagi
                $this->arsipModel->update($id_arsip, ['id_berita_acara' => $id_ba]);
            }

            $db->transCommit();

            log_activity('Berita Acara', 'create', 'Membuat draf Berita Acara nomor: ' . $nomor_ba);
            
            // Kirim notifikasi ke Kepala Bidang di OPD
            try {
                notification_service()->notifyBaDraftCreated($id_ba, $session->get('user_id'));
            } catch (\Throwable $e) {
                log_message('error', 'Gagal mengirim notifikasi draf BA: ' . $e->getMessage());
            }

            return redirect()->to('/berita-acara')->with('success', 'Draf Berita Acara berhasil dibuat.');
        } catch (\Exception $e) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $session = session();
        if ($session->get('nama_role') !== 'Arsiparis') {
            return redirect()->to('/berita-acara')->with('error', 'Akses ditolak. Hanya Arsiparis yang dapat mengedit draf Berita Acara.');
        }

        $ba = $this->beritaAcaraModel->find($id);

        if (!$ba || !in_array($ba['status_persetujuan'], ['Draf_Kabid', 'Revisi'])) {
            return redirect()->to('/berita-acara')->with('error', 'Berita Acara ini tidak dapat diedit karena sudah diproses atau disahkan.');
        }

        $id_opd = $session->get('id_opd') ?: $ba['id_opd'];
        $data['ba'] = $ba;
        $data['spt_list'] = $this->sptModel->where('id_opd', $id_opd)
                                           ->where('status', 'Aktif')
                                           ->findAll();

        // 1. Arsip yang saat ini terlampir pada BA ini
        $arsipTerlampir = $this->beritaAcaraDetailModel->getDetailArsipByBaId($id);

        // 2. Arsip OPD yang belum terkait BA manapun (tersedia untuk ditambahkan)
        $arsipTersediaQuery = $this->arsipModel->where('id_berita_acara', null);
        if (!empty($id_opd)) {
            $arsipTersediaQuery->where('id_opd', $id_opd);
        }
        $arsipTersedia = $arsipTersediaQuery->orderBy('created_at', 'DESC')->findAll();

        // Gabungkan untuk ditampilkan: arsip terlampir (is_attached = true) + arsip tersedia (is_attached = false)
        $listArsip = [];
        foreach ($arsipTerlampir as $item) {
            $item['is_attached'] = true;
            $listArsip[] = $item;
        }
        foreach ($arsipTersedia as $item) {
            $item['is_attached'] = false;
            $listArsip[] = $item;
        }

        $data['list_arsip'] = $listArsip;
        $data['arsip_terpilih_count'] = count($arsipTerlampir);

        return view('berita_acara/edit', $data);
    }

    public function update($id)
    {
        $session = session();
        if ($session->get('nama_role') !== 'Arsiparis') {
            return redirect()->to('/berita-acara')->with('error', 'Akses ditolak. Hanya Arsiparis yang dapat mengedit draf Berita Acara.');
        }

        $ba = $this->beritaAcaraModel->find($id);

        if (!$ba || !in_array($ba['status_persetujuan'], ['Draf_Kabid', 'Revisi'])) {
            return redirect()->to('/berita-acara')->with('error', 'Berita Acara ini tidak dapat diedit karena sudah diproses atau disahkan.');
        }

        $nomor_ba = trim((string) $this->request->getPost('nomor_ba'));
        $tanggal_ba = trim((string) $this->request->getPost('tanggal_ba'));
        $id_spt = $this->request->getPost('id_spt');
        $arsip_ids = (array) $this->request->getPost('arsip_ids');

        if (empty($nomor_ba) || empty($tanggal_ba)) {
            return redirect()->back()->withInput()->with('error', 'Nomor dan Tanggal Berita Acara wajib diisi.');
        }

        if (empty($arsip_ids)) {
            return redirect()->back()->withInput()->with('error', 'Minimal satu arsip harus dipilih untuk Berita Acara ini.');
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $dataUpdate = [
                'nomor_ba'   => $nomor_ba,
                'tanggal_ba' => $tanggal_ba,
                'id_spt'     => $id_spt ?: null,
            ];

            // Jika statusnya Revisi, kembalikan ke Draf_Kabid agar dapat diverifikasi ulang oleh Kabid
            if ($ba['status_persetujuan'] === 'Revisi') {
                $dataUpdate['status_persetujuan'] = 'Draf_Kabid';
            }

            $this->beritaAcaraModel->update($id, $dataUpdate);

            // Kelola relasi arsip
            $currentDetails = $this->beritaAcaraDetailModel->where('id_berita_acara', $id)->findAll();
            $currentArsipIds = array_column($currentDetails, 'id_arsip');

            // 1. Arsip yang dilepas (ada di lama, tidak ada di baru)
            $removedIds = array_diff($currentArsipIds, $arsip_ids);
            foreach ($removedIds as $remId) {
                $this->arsipModel->update($remId, ['id_berita_acara' => null]);
                $this->beritaAcaraDetailModel->where('id_berita_acara', $id)
                                             ->where('id_arsip', $remId)
                                             ->delete();
            }

            // 2. Arsip baru yang ditambahkan (ada di baru, tidak ada di lama)
            $addedIds = array_diff($arsip_ids, $currentArsipIds);
            foreach ($addedIds as $addId) {
                $this->beritaAcaraDetailModel->insert([
                    'id_berita_acara' => $id,
                    'id_arsip'        => $addId,
                ]);
                $this->arsipModel->update($addId, ['id_berita_acara' => $id]);
            }

            $db->transCommit();

            log_activity('Berita Acara', 'UPDATE', 'Memperbarui draf Berita Acara nomor: ' . $nomor_ba, $ba, $dataUpdate);

            // Skenario G: Arsiparis mengirim ulang hasil revisi ke Kepala Bidang
            if ($ba['status_persetujuan'] === 'Revisi') {
                try {
                    notification_service()->notifyBaRevisionResubmitted($id, $session->get('user_id'));
                } catch (\Throwable $e) {
                    log_message('error', 'Gagal mengirim notifikasi revisi BA dikirim ulang: ' . $e->getMessage());
                }
            }

            return redirect()->to('/berita-acara')->with('success', 'Draf Berita Acara berhasil diperbarui.');
        } catch (\Exception $e) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Terjadi kesalahan saat memperbarui: ' . $e->getMessage());
        }
    }

    public function delete($id)
    {
        $session = session();
        if ($session->get('nama_role') !== 'Arsiparis') {
            return redirect()->to('/berita-acara')->with('error', 'Akses ditolak. Hanya Arsiparis yang dapat menghapus draf Berita Acara.');
        }

        $ba = $this->beritaAcaraModel->find($id);

        if (!$ba || !in_array($ba['status_persetujuan'], ['Draf_Kabid', 'Revisi'])) {
            return redirect()->to('/berita-acara')->with('error', 'Berita Acara ini tidak dapat dihapus.');
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            // 1. Kosongkan id_berita_acara di tabel arsip
            $arsipTerkait = $this->beritaAcaraDetailModel->where('id_berita_acara', $id)->findAll();
            foreach ($arsipTerkait as $detail) {
                $upd = $this->arsipModel->update($detail['id_arsip'], ['id_berita_acara' => null]);
                if (!$upd) {
                    throw new \Exception('Gagal mereset status arsip: ' . implode(',', $this->arsipModel->errors()));
                }
            }

            // 2. Hapus detail
            $this->beritaAcaraDetailModel->where('id_berita_acara', $id)->delete();

            // 3. Hapus header
            $this->beritaAcaraModel->delete($id);

            $db->transCommit();
            log_activity('Berita Acara', 'delete', 'Menghapus Berita Acara nomor: ' . $ba['nomor_ba']);
            
            return redirect()->to('/berita-acara')->with('success', 'Berita Acara berhasil dihapus beserta seluruh kaitannya.');
        } catch (\Exception $e) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Gagal menghapus Berita Acara: ' . $e->getMessage());
        }
    }

    public function detail($id)
    {
        $ba = $this->beritaAcaraModel->getBeritaAcaraWithRelations($id);

        if (!$ba) {
            return redirect()->to('/berita-acara')->with('error', 'Data tidak ditemukan.');
        }

        $arsipDetail = $this->beritaAcaraDetailModel->getDetailArsipByBaId($id);
        $isApproved  = (($ba['status_persetujuan'] ?? '') === 'Selesai');

        $tteVerifyUrl     = null;
        $tteKode          = null;
        $tteQrDataUri     = null;
        $tteSignedAtWita  = null;
        $bsreLogoDataUri  = null;

        if ($isApproved) {
            $ba = $this->tteService->ensureTteForApprovedBa($ba, $arsipDetail);
            if (! empty($ba['tte_token'])) {
                $tteVerifyUrl    = $this->tteService->getVerificationUrl($ba['tte_token']);
                $tteKode         = $this->tteService->formatKodeTte($ba['tte_token']);
                $tteQrDataUri    = $this->tteService->generateQrDataUri($tteVerifyUrl, 5);
                $tteSignedAtWita = $this->tteService->formatWaktuWita($ba['tte_signed_at'] ?? ($ba['updated_at'] ?? null));
                $bsreLogoDataUri = $this->tteService->getBsreLogoDataUri();
            }
        }

        $kabidVerifiedAtWita = null;
        if (in_array(($ba['status_persetujuan'] ?? ''), ['Draf_Pimpinan', 'Selesai'], true)) {
            $kabidTime = $ba['kabid_verified_at'] ?? ($ba['updated_at'] ?? null);
            $kabidVerifiedAtWita = $this->tteService->formatWaktuWita($kabidTime);
        }

        $data['ba']                    = $ba;
        $data['arsip_detail']          = $arsipDetail;
        $data['is_approved']           = $isApproved;
        $data['tte_verify_url']        = $tteVerifyUrl;
        $data['tte_kode']              = $tteKode;
        $data['tte_qr_data_uri']       = $tteQrDataUri;
        $data['tte_signed_at_wita']    = $tteSignedAtWita;
        $data['kabid_verified_at_wita'] = $kabidVerifiedAtWita;
        $data['bsre_logo_data_uri']    = $bsreLogoDataUri;

        return view('berita_acara/detail', $data);
    }

    public function verifikasiKabid($id)
    {
        $ba = $this->beritaAcaraModel->find($id);
        if (!$ba) {
            return redirect()->to('/berita-acara')->with('error', 'Berita Acara tidak ditemukan.');
        }

        // BR-08: Anti Self-Approval
        if (!empty($ba['id_pelaksana']) && $ba['id_pelaksana'] === session()->get('user_id')) {
            return redirect()->to('/berita-acara/detail/' . $id)->with('error', 'Pelanggaran aturan: Pembuat draf dilarang memverifikasi Berita Acara miliknya sendiri (Anti Self-Approval).');
        }

        // Hanya boleh verifikasi jika status Draf_Kabid atau Revisi
        if (!in_array($ba['status_persetujuan'], ['Draf_Kabid', 'Revisi'])) {
            return redirect()->to('/berita-acara/detail/' . $id)->with('error', 'Status Berita Acara tidak valid untuk diverifikasi Kepala Bidang.');
        }

        $keputusan = $this->request->getPost('keputusan');
        $catatan = $this->request->getPost('catatan_revisi');

        if ($keputusan == 'Approve') {
            $status = 'Draf_Pimpinan';
            $msg = 'menyetujui';
            $kabidVerifiedAt = date('Y-m-d H:i:s');
        } else {
            $status = 'Revisi';
            $msg = 'menolak/revisi';
            $kabidVerifiedAt = null;
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $updateData = [
                'status_persetujuan' => $status,
                'catatan_revisi'     => $catatan,
                'id_kabid'           => session()->get('user_id'),
                'kabid_verified_at'  => $kabidVerifiedAt,
            ];

            if ($keputusan != 'Approve') {
                $updateData['tte_token']     = null;
                $updateData['tte_hash']      = null;
                $updateData['tte_signed_at'] = null;
            }

            $this->beritaAcaraModel->update($id, $updateData);
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->to('/berita-acara/detail/' . $id)->with('error', 'Gagal menyimpan verifikasi: ' . $e->getMessage());
        }

        $ba = $this->beritaAcaraModel->find($id);
        log_activity('Berita Acara', 'update', "Kepala Bidang $msg Berita Acara nomor: " . $ba['nomor_ba']);

        // Kirim Notifikasi (Skenario E & F)
        try {
            notification_service()->notifyBaKabidVerified($id, $keputusan, $catatan, session()->get('user_id'));
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mengirim notifikasi verifikasi BA: ' . $e->getMessage());
        }

        return redirect()->to('/berita-acara/detail/' . $id)->with('success', 'Verifikasi berhasil disimpan.');
    }

    public function ttdPimpinan($id)
    {
        $ba = $this->beritaAcaraModel->find($id);
        if (!$ba) {
            return redirect()->to('/berita-acara')->with('error', 'Berita Acara tidak ditemukan.');
        }

        // BR-08: Bypass protection - harus melalui verifikasi Kabid terlebih dahulu
        if ($ba['status_persetujuan'] !== 'Draf_Pimpinan') {
            return redirect()->to('/berita-acara/detail/' . $id)->with('error', 'Berita Acara belum diverifikasi oleh Kepala Bidang.');
        }

        // BR-08: Anti self-approval protection - Pimpinan tidak boleh mengesahkan BA yang dibuat oleh dirinya sendiri
        if (!empty($ba['id_pelaksana']) && $ba['id_pelaksana'] === session()->get('user_id')) {
            return redirect()->to('/berita-acara/detail/' . $id)->with('error', 'Pelanggaran aturan: Pembuat draf dilarang mengesahkan Berita Acara miliknya sendiri (Anti Self-Approval).');
        }

        $keputusan = $this->request->getPost('keputusan') ?: 'Approve';
        $catatan = trim((string)$this->request->getPost('catatan_revisi'));
        $pimpinanId = session()->get('user_id');

        if ($keputusan === 'Reject') {
            $this->beritaAcaraModel->update($id, [
                'status_persetujuan' => 'Revisi',
                'catatan_revisi'     => $catatan,
                'id_pimpinan'        => $pimpinanId,
                'tte_token'          => null,
                'tte_hash'           => null,
                'tte_signed_at'      => null,
            ]);

            log_activity('Berita Acara', 'update', "Pimpinan menolak/meminta perbaikan Berita Acara nomor: " . $ba['nomor_ba']);

            // Skenario I: Pimpinan menolak atau meminta perbaikan Berita Acara → Kepala Bidang
            try {
                notification_service()->notifyBaPimpinanRejected($id, $pimpinanId, $catatan);
            } catch (\Throwable $e) {
                log_message('error', 'Gagal mengirim notifikasi penolakan BA oleh pimpinan: ' . $e->getMessage());
            }

            return redirect()->to('/berita-acara/detail/' . $id)->with('success', 'Catatan perbaikan berhasil dikirim ke Kepala Bidang.');
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $arsipInBa = $this->beritaAcaraDetailModel->getDetailArsipByBaId($id);
            $arsipIds  = array_values(array_filter(array_column($arsipInBa, 'id_arsip')));
            $now       = date('Y-m-d H:i:s');

            $baForHash = array_merge($ba, [
                'id_pimpinan' => $pimpinanId,
            ]);
            $tteMeta = $this->tteService->generateTteMetadata($baForHash, $arsipIds, $now);

            $this->beritaAcaraModel->update($id, [
                'status_persetujuan' => 'Selesai',
                'id_pimpinan'        => $pimpinanId,
                'tte_token'          => $tteMeta['tte_token'],
                'tte_hash'           => $tteMeta['tte_hash'],
                'tte_signed_at'      => $tteMeta['tte_signed_at'],
                'updated_at'         => $now,
            ]);

            // Sinkronkan status SPT terkait agar berstatus Selesai di database
            $idSpt = $ba['id_spt'] ?? null;
            if (empty($idSpt)) {
                $firstArsip = $db->table('berita_acara_detail bad')
                    ->join('arsip a', 'a.id_arsip = bad.id_arsip')
                    ->where('bad.id_berita_acara', $id)
                    ->where('a.id_spt IS NOT NULL')
                    ->where('a.id_spt !=', '')
                    ->select('a.id_spt')
                    ->get()
                    ->getRowArray();
                $idSpt = $firstArsip['id_spt'] ?? null;
            }

            if (!empty($idSpt)) {
                $this->sptModel->update($idSpt, [
                    'status'           => 'Selesai',
                    'status_penugasan' => 'selesai',
                    'updated_at'       => $now,
                ]);
            }

            foreach ($arsipInBa as $itemArsip) {
                $this->arsipModel->update($itemArsip['id_arsip'], [
                    'status_verifikasi' => 'Selesai',
                    'updated_by'        => $pimpinanId,
                ]);
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->to('/berita-acara/detail/' . $id)->with('error', 'Gagal mengesahkan Berita Acara: ' . $e->getMessage());
        }

        $ba = $this->beritaAcaraModel->find($id);

        log_activity('Berita Acara', 'update', "Pimpinan mengesahkan Berita Acara nomor: " . $ba['nomor_ba'] . ' (TTE: ' . ($ba['tte_token'] ?? '-') . ')');

        // Kirim Notifikasi (Skenario H: Pimpinan menandatangani Berita Acara)
        try {
            notification_service()->notifyBaPimpinanSigned($id, $pimpinanId);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mengirim notifikasi pengesahan BA: ' . $e->getMessage());
        }

        // Kirim Notifikasi Penilaian Arsip ke Admin Pemkab untuk arsip yang disahkan dalam BA ini
        try {
            foreach ($arsipInBa as $itemArsip) {
                notification_service()->notifyArsipDisahkanForPenilaian($itemArsip['id_arsip'], $pimpinanId, $ba['tanggal_ba'] ?? date('Y-m-d'));
            }
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mengirim notifikasi penilaian arsip ke Admin Pemkab: ' . $e->getMessage());
        }

        return redirect()->to('/berita-acara/detail/' . $id)->with('success', 'Berita Acara berhasil disahkan dan TTE Barcode telah diterbitkan.');
    }

    public function cetak($id)
    {
        $ba = $this->beritaAcaraModel->getBeritaAcaraWithRelations($id);

        if (!$ba) {
            return redirect()->to('/berita-acara')->with('error', 'Berita Acara tidak ditemukan.');
        }

        $arsipDetail = $this->beritaAcaraDetailModel->getDetailArsipByBaId($id);
        $settings    = (new WebsiteSettingModel())->getAllMap();
        $isApproved  = (($ba['status_persetujuan'] ?? '') === 'Selesai');

        $tteVerifyUrl          = null;
        $tteKode               = null;
        $tteQrDataUri          = null;
        $tteQrPelaksanaDataUri = null;
        $tteQrKabidDataUri     = null;
        $tteSignedAtWita       = null;
        $bsreLogoDataUri       = null;

        // BR-11: TTE Barcode hanya dihasilkan & ditampilkan apabila BA sudah resmi disahkan ('Selesai')
        if ($isApproved) {
            $ba = $this->tteService->ensureTteForApprovedBa($ba, $arsipDetail);
            if (! empty($ba['tte_token'])) {
                $tteVerifyUrl          = $this->tteService->getVerificationUrl($ba['tte_token']);
                $tteKode               = $this->tteService->formatKodeTte($ba['tte_token']);
                $tteQrDataUri          = $this->tteService->generateQrDataUri($tteVerifyUrl, 5);
                $tteQrPelaksanaDataUri = $this->tteService->generateQrDataUri($tteVerifyUrl . '?pihak=pelaksana', 4);
                $tteQrKabidDataUri     = $this->tteService->generateQrDataUri($tteVerifyUrl . '?pihak=kabid', 4);
                $tteSignedAtWita       = $this->tteService->formatWaktuWita($ba['tte_signed_at'] ?? ($ba['updated_at'] ?? null));
                $bsreLogoDataUri       = $this->tteService->getBsreLogoDataUri();
            }
        }

        $kabidVerifiedAtWita = null;
        if (in_array(($ba['status_persetujuan'] ?? ''), ['Draf_Pimpinan', 'Selesai'], true)) {
            $kabidVerifiedAtWita = $this->tteService->formatWaktuWita($ba['kabid_verified_at'] ?? ($ba['updated_at'] ?? null));
        }

        $namaOpd   = trim((string) ($ba['nama_opd'] ?? '')) ?: 'Organisasi Perangkat Daerah';
        $alamatOpd = trim((string) ($ba['alamat_opd'] ?? ''));
        if ($alamatOpd === '') {
            $alamatOpd = trim((string) ($settings['contact_address'] ?? 'Singaraja, Kabupaten Buleleng, Bali'));
        }

        $data = [
            'ba'                       => $ba,
            'arsip_detail'             => $arsipDetail,
            'is_approved'              => $isApproved,
            'nama_opd'                 => $namaOpd,
            'alamat_opd'               => $alamatOpd,
            'jabatan_pimpinan'         => $this->tteService->formatJabatanPimpinan($namaOpd),
            'instansi_name'            => $settings['instansi_name'] ?? 'Pemerintah Kabupaten Buleleng',
            'contact_address'          => $settings['contact_address'] ?? 'Singaraja, Kabupaten Buleleng, Bali',
            'hari_ba'                  => $this->tteService->formatHariIndonesia($ba['tanggal_ba'] ?? null),
            'tanggal_ba_id'            => $this->tteService->formatTanggalIndonesia($ba['tanggal_ba'] ?? null),
            'tanggal_ba_terbilang'     => $this->tteService->formatTanggalTerbilang($ba['tanggal_ba'] ?? null),
            'tanggal_spt_id'           => ! empty($ba['tanggal_spt']) ? $this->tteService->formatTanggalIndonesia($ba['tanggal_spt']) : '-',
            'jumlah_arsip_terbilang'   => $this->tteService->terbilang(count($arsipDetail)),
            'pelaksana_created_at_wita' => $this->tteService->formatWaktuWita($ba['created_at'] ?? null),
            'kabid_verified_at_wita'   => $kabidVerifiedAtWita,
            'tte_verify_url'            => $tteVerifyUrl,
            'tte_kode'                  => $tteKode,
            'tte_qr_data_uri'           => $tteQrDataUri,
            'tte_qr_pelaksana_data_uri' => $tteQrPelaksanaDataUri,
            'tte_qr_kabid_data_uri'     => $tteQrKabidDataUri,
            'tte_signed_at_wita'        => $tteSignedAtWita,
            'bsre_logo_data_uri'        => $bsreLogoDataUri,
        ];

        $html = view('berita_acara/cetak_pdf', $data);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'Times-Roman');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        if (defined('ENVIRONMENT') && ENVIRONMENT === 'testing') {
            return $this->response->setHeader('Content-Type', 'application/pdf')->setBody($dompdf->output());
        }

        $dompdf->stream("Berita_Acara_" . str_replace('/', '_', $ba['nomor_ba']) . ".pdf", ["Attachment" => 0]);
        exit();
    }

    /**
     * Halaman verifikasi publik keaslian TTE Barcode Berita Acara (tanpa wajib login).
     */
    public function verifikasi(string $token)
    {
        $settings = (new WebsiteSettingModel())->getAllMap();
        $ba       = $this->beritaAcaraModel->findByTteToken($token);
        $isValid  = ($ba !== null && ($ba['status_persetujuan'] ?? '') === 'Selesai' && ! empty($ba['tte_token']));

        if (! $isValid) {
            return $this->response->setStatusCode(404)->setBody(view('berita_acara/verifikasi_publik', [
                'is_valid' => false,
                'token'    => $token,
                'settings' => $settings,
            ]));
        }

        $arsipDetail = $this->beritaAcaraDetailModel->getDetailArsipByBaId($ba['id_berita_acara']);
        $ba          = $this->tteService->ensureTteForApprovedBa($ba, $arsipDetail);
        $namaOpd     = trim((string) ($ba['nama_opd'] ?? '')) ?: 'Organisasi Perangkat Daerah';
        $verifyUrl   = $this->tteService->getVerificationUrl($ba['tte_token']);

        $rawPihak         = strtolower(trim((string) $this->request->getGet('pihak')));
        $highlightedPihak = in_array($rawPihak, ['pelaksana', 'kabid', 'pimpinan'], true) ? $rawPihak : '';

        return view('berita_acara/verifikasi_publik', [
            'is_valid'               => true,
            'highlighted_pihak'      => $highlightedPihak,
            'ba'                     => $ba,
            'arsip_detail'           => $arsipDetail,
            'settings'               => $settings,
            'nama_opd'               => $namaOpd,
            'alamat_opd'             => ! empty($ba['alamat_opd']) ? $ba['alamat_opd'] : ($settings['contact_address'] ?? 'Singaraja, Kabupaten Buleleng, Bali'),
            'jabatan_pimpinan'       => $this->tteService->formatJabatanPimpinan($namaOpd),
            'tanggal_ba_id'          => $this->tteService->formatTanggalIndonesia($ba['tanggal_ba'] ?? null),
            'kabid_verified_at_wita' => $this->tteService->formatWaktuWita($ba['kabid_verified_at'] ?? ($ba['updated_at'] ?? null)),
            'tte_signed_at_wita'     => $this->tteService->formatWaktuWita($ba['tte_signed_at'] ?? ($ba['updated_at'] ?? null)),
            'tte_verify_url'         => $verifyUrl,
            'tte_kode'               => $this->tteService->formatKodeTte($ba['tte_token']),
            'tte_qr_data_uri'        => $this->tteService->generateQrDataUri($verifyUrl, 5),
            'bsre_logo_data_uri'     => $this->tteService->getBsreLogoDataUri(),
        ]);
    }
}
