<?php

namespace App\Models;

use App\Models\BaseModel;

class BeritaAcaraModel extends BaseModel
{
    protected $table            = 'berita_acara';
    protected $primaryKey       = 'id_berita_acara';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_berita_acara',
        'id_opd',
        'id_spt',
        'nomor_ba',
        'tanggal_ba',
        'status_persetujuan',
        'file_ba_pdf',
        'id_pelaksana',
        'id_kabid',
        'kabid_verified_at',
        'id_pimpinan',
        'tte_token',
        'tte_hash',
        'tte_signed_at',
        'catatan_revisi',
        'created_by',
        'updated_by'
    ];

    // Gunakan useTimestamps agar created_at dan updated_at terisi otomatis
    protected $useTimestamps = true;

    public function countAllGlobal()
    {
        return $this->countAllResults();
    }

    public function countMenungguVerifikasiKabid($id_kabid)
    {
        return $this->where('id_kabid', $id_kabid)
                    ->where('status_persetujuan', 'Draf_Kabid')
                    ->countAllResults();
    }

    public function countMenungguTtdPimpinan($id_pimpinan)
    {
        return $this->where('id_pimpinan', $id_pimpinan)
                    ->where('status_persetujuan', 'Draf_Pimpinan')
                    ->countAllResults();
    }

    protected function buildBaseRelationQuery()
    {
        $builder = $this->db->table('berita_acara');
        $builder->select('berita_acara.*, 
                          opd.nama_opd, 
                          opd.alamat as alamat_opd,
                          opd.kode_opd,
                          opd.nama_jenis as jenis_opd,
                          spt.nomor_spt, 
                          spt.tanggal_spt,
                          spt.perihal as perihal_spt,
                          spt.tanggal_mulai as spt_tanggal_mulai,
                          spt.tanggal_selesai as spt_tanggal_selesai,
                          pelaksana.nama as nama_pelaksana,
                          pelaksana.email as email_pelaksana,
                          bp.nama_bidang as bidang_pelaksana,
                          kabid.nama as nama_kabid,
                          kabid.email as email_kabid,
                          bk.nama_bidang as bidang_kabid,
                          pimpinan.nama as nama_pimpinan,
                          pimpinan.email as email_pimpinan');
        $builder->join('opd', 'opd.id_opd = berita_acara.id_opd', 'left');
        $builder->join('spt', 'spt.id_spt = berita_acara.id_spt', 'left');
        $builder->join('users pelaksana', 'pelaksana.id_user = berita_acara.id_pelaksana', 'left');
        $builder->join('bidang bp', 'bp.id_bidang = pelaksana.id_bidang', 'left');
        $builder->join('users kabid', 'kabid.id_user = berita_acara.id_kabid', 'left');
        $builder->join('bidang bk', 'bk.id_bidang = kabid.id_bidang', 'left');
        $builder->join('users pimpinan', 'pimpinan.id_user = berita_acara.id_pimpinan', 'left');

        return $builder;
    }

    public function getBeritaAcaraWithRelations($id = null, $id_opd = null, $filters = [])
    {
        $builder = $this->buildBaseRelationQuery();

        if ($id) {
            $builder->where('berita_acara.id_berita_acara', $id);
            return $builder->get()->getRowArray();
        }

        if ($id_opd) {
            $builder->where('berita_acara.id_opd', $id_opd);
        }

        if (!empty($filters['search'])) {
            $builder->groupStart()
                    ->like('berita_acara.nomor_ba', $filters['search'])
                    ->orLike('pelaksana.nama', $filters['search'])
                    ->orLike('spt.nomor_spt', $filters['search'])
                    ->groupEnd();
        }

        if (!empty($filters['tanggal'])) {
            $builder->where('berita_acara.tanggal_ba', $filters['tanggal']);
        }

        if (!empty($filters['status'])) {
            $builder->where('berita_acara.status_persetujuan', $filters['status']);
        }

        $builder->orderBy('berita_acara.created_at', 'DESC');
        return $builder->get()->getResultArray();
    }

    public function findByTteToken(string $token): ?array
    {
        $cleanToken = trim($token);
        if ($cleanToken === '') {
            return null;
        }

        $builder = $this->buildBaseRelationQuery();
        $builder->where('berita_acara.tte_token', $cleanToken);

        return $builder->get()->getRowArray() ?: null;
    }
}
