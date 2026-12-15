<?php

namespace App\Models;

use App\Models\BaseModel;

class BeritaAcaraDetailModel extends BaseModel
{
    protected $table            = 'berita_acara_detail';
    protected $primaryKey       = 'id_berita_acara'; // No single PK exists, using one of the composite keys
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = false; // Tabel ini tidak punya created_at & updated_at
    protected $protectFields    = true;
    protected $beforeInsert     = []; // Tidak perlu generateUuid & setCreatedBy
    protected $beforeUpdate     = []; // Tidak perlu setUpdatedBy
    protected $allowedFields    = [
        'id_berita_acara',
        'id_arsip'
    ];

    public function getDetailArsipByBaId($id_berita_acara)
    {
        $builder = $this->db->table('berita_acara_detail');
        $builder->select('berita_acara_detail.*, arsip.*, kode_klasifikasi.kode as kode_klasifikasi, kode_klasifikasi.nama_klasifikasi, bidang.nama_bidang');
        $builder->join('arsip', 'arsip.id_arsip = berita_acara_detail.id_arsip');
        $builder->join('kode_klasifikasi', 'kode_klasifikasi.id_kode_klasifikasi = arsip.id_kode_klasifikasi', 'left');
        $builder->join('bidang', 'bidang.id_bidang = arsip.id_bidang', 'left');
        $builder->where('berita_acara_detail.id_berita_acara', $id_berita_acara);
        $builder->orderBy('arsip.nomor_arsip', 'ASC');
        
        return $builder->get()->getResultArray();
    }
}
