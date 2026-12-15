<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
        $siteName = ! empty($settings['site_name']) ? $settings['site_name'] : 'SIAMA';
        $instansi = ! empty($settings['instansi_name']) ? $settings['instansi_name'] : 'Pemerintah Kabupaten Buleleng';
    ?>
    <title>Verifikasi TTE Berita Acara - <?= esc($siteName) ?> | <?= esc($instansi) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f1f5f9;
            color: #0f172a;
        }
        .verify-navbar {
            background: #0f172a;
            color: #ffffff;
            padding: 14px 0;
        }
        .verify-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
        }
    </style>
</head>
<body>
    <header class="verify-navbar mb-4">
        <div class="container d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <div class="fw-bold fs-5"><?= esc($siteName) ?> &ndash; Verifikasi TTE Dokumen</div>
                <div class="small text-white-50"><?= esc($instansi) ?></div>
            </div>
            <a href="<?= base_url('/') ?>" class="btn btn-sm btn-outline-light">
                <i class="bi bi-house-door me-1"></i> Beranda SIAMA
            </a>
        </div>
    </header>

    <main class="container pb-5">
        <?php if (! empty($is_valid) && ! empty($ba)) : ?>
            <div class="alert alert-success border-success-subtle d-flex align-items-center gap-3 p-3 rounded-4 shadow-sm mb-4">
                <i class="bi bi-patch-check-fill fs-2 text-success flex-shrink-0"></i>
                <div>
                    <h1 class="h5 fw-bold mb-1 text-success">Dokumen Sah &amp; Terverifikasi Secara Elektronik</h1>
                    <div class="small text-success-emphasis">
                        Berita Acara Alih Media Arsip ini terdaftar resmi dan telah disahkan melalui Tanda Tangan Elektronik (TTE Barcode) pada sistem <?= esc($siteName) ?> <?= esc($instansi) ?>.
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-12 col-lg-8">
                    <div class="verify-card p-4 mb-4">
                        <h2 class="h6 fw-bold text-primary mb-3"><i class="bi bi-file-earmark-check me-2"></i>Informasi Berita Acara</h2>
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td class="text-secondary" style="width: 190px;">Nomor Berita Acara</td>
                                <td class="fw-semibold">: <?= esc($ba['nomor_ba'] ?? '-') ?></td>
                            </tr>
                            <tr>
                                <td class="text-secondary">Tanggal Berita Acara</td>
                                <td>: <?= esc($tanggal_ba_id ?? '-') ?></td>
                            </tr>
                            <tr>
                                <td class="text-secondary">Organisasi Perangkat Daerah</td>
                                <td class="fw-semibold">: <?= esc($nama_opd ?? ($ba['nama_opd'] ?? '-')) ?></td>
                            </tr>
                            <tr>
                                <td class="text-secondary">Alamat OPD</td>
                                <td>: <?= esc($alamat_opd ?? '-') ?></td>
                            </tr>
                            <tr>
                                <td class="text-secondary">Nomor SPT Terkait</td>
                                <td>: <?= ! empty($ba['nomor_spt']) ? esc($ba['nomor_spt']) : 'Penugasan Internal OPD' ?></td>
                            </tr>
                            <tr>
                                <td class="text-secondary">Jumlah Arsip</td>
                                <td>: <?= is_array($arsip_detail ?? null) ? count($arsip_detail) : 0 ?> arsip</td>
                            </tr>
                        </table>
                    </div>

                    <?php $hl = $highlighted_pihak ?? ''; ?>
                    <div class="verify-card p-4 mb-4">
                        <h2 class="h6 fw-bold text-primary mb-3"><i class="bi bi-people-fill me-2"></i>Pejabat Penandatangan &amp; Verifikator</h2>
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <div class="p-3 rounded-3 h-100 <?= $hl === 'pelaksana' ? 'bg-primary-subtle border border-primary border-2' : 'bg-light border' ?>">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="small text-secondary">1. Pelaksana / Arsiparis</span>
                                        <?php if ($hl === 'pelaksana') : ?>
                                            <span class="badge bg-primary" style="font-size: 10px;">QR Dipindai</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="fw-semibold"><?= esc($ba['nama_pelaksana'] ?? '-') ?></div>
                                    <div class="small text-muted mt-1">Status: Diajukan &amp; TTE</div>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="p-3 rounded-3 h-100 <?= $hl === 'kabid' ? 'bg-primary-subtle border border-primary border-2' : 'bg-light border' ?>">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="small text-secondary">2. Pemeriksa / Kepala Bidang</span>
                                        <?php if ($hl === 'kabid') : ?>
                                            <span class="badge bg-primary" style="font-size: 10px;">QR Dipindai</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="fw-semibold"><?= esc($ba['nama_kabid'] ?? '-') ?></div>
                                    <div class="small text-success mt-1">Disetujui: <?= esc($kabid_verified_at_wita ?? '-') ?></div>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="p-3 rounded-3 h-100 <?= $hl === 'pimpinan' ? 'bg-success-subtle border border-success border-2' : 'bg-success-subtle border border-success-subtle' ?>">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="small text-success-emphasis">3. Pengesah (TTE)</span>
                                        <?php if ($hl === 'pimpinan') : ?>
                                            <span class="badge bg-success" style="font-size: 10px;">QR Dipindai</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="fw-semibold text-dark"><?= esc($ba['nama_pimpinan'] ?? '-') ?></div>
                                    <div class="small text-dark"><?= esc($jabatan_pimpinan ?? '-') ?></div>
                                    <div class="small text-success mt-1">Disahkan: <?= esc($tte_signed_at_wita ?? '-') ?></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="verify-card p-4">
                        <h2 class="h6 fw-bold text-primary mb-3"><i class="bi bi-folder2-open me-2"></i>Daftar Arsip yang Dialihmediakan</h2>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 50px;" class="text-center">No</th>
                                        <th>Nomor Arsip</th>
                                        <th>Nama / Uraian Arsip</th>
                                        <th>Kurun Waktu</th>
                                        <th>Kondisi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (! empty($arsip_detail)) : ?>
                                        <?php $no = 1; foreach ($arsip_detail as $item) : ?>
                                            <tr>
                                                <td class="text-center"><?= $no++ ?></td>
                                                <td class="fw-medium"><?= esc($item['nomor_arsip'] ?? '-') ?></td>
                                                <td><?= esc($item['nama_arsip'] ?? '-') ?></td>
                                                <td><?= esc($item['kurun_waktu'] ?? '-') ?></td>
                                                <td><?= esc($item['kondisi'] ?? 'Baik') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else : ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">Tidak ada rincian arsip.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-4">
                    <div class="verify-card p-4 text-center">
                        <h2 class="h6 fw-bold text-dark mb-3">Sertifikat TTE Barcode</h2>
                        <?php if (! empty($tte_qr_data_uri)) : ?>
                            <div class="p-2 border rounded-3 d-inline-block bg-white mb-3">
                                <img src="<?= $tte_qr_data_uri ?>" alt="QR TTE" style="width: 160px; height: 160px;">
                            </div>
                        <?php endif; ?>
                        <div class="text-start small border-top pt-3">
                            <div class="text-secondary">Kode Verifikasi</div>
                            <div class="fw-bold text-dark mb-2"><?= esc($tte_kode ?? '-') ?></div>

                            <div class="text-secondary">Waktu Pengesahan</div>
                            <div class="fw-medium text-dark mb-2"><?= esc($tte_signed_at_wita ?? '-') ?></div>

                            <div class="text-secondary">Sidik Jari Dokumen (SHA-256)</div>
                            <code class="d-block text-break text-dark" style="font-size: 11px;"><?= esc($ba['tte_hash'] ?? '-') ?></code>
                        </div>
                        <?php if (! empty($bsre_logo_data_uri)) : ?>
                            <div class="mt-3 pt-3 border-top">
                                <img src="<?= $bsre_logo_data_uri ?>" alt="BSrE" style="height: 28px; width: auto;">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php else : ?>
            <div class="verify-card p-5 text-center mx-auto" style="max-width: 640px;">
                <i class="bi bi-x-octagon-fill text-danger display-4 d-block mb-3"></i>
                <h1 class="h4 fw-bold text-danger mb-2">Dokumen Tidak Valid / Tidak Ditemukan</h1>
                <p class="text-secondary mb-4">
                    Kode verifikasi TTE Barcode (<code><?= esc($token ?? '-') ?></code>) tidak terdaftar atau Berita Acara Alih Media Arsip belum disahkan secara resmi pada sistem <?= esc($siteName) ?> <?= esc($instansi) ?>.
                </p>
                <a href="<?= base_url('/') ?>" class="btn btn-primary">Kembali ke Beranda</a>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
