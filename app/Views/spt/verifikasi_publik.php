<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
        $siteName = ! empty($settings['site_name']) ? $settings['site_name'] : 'SIAMA';
        $instansi = ! empty($settings['instansi_name']) ? $settings['instansi_name'] : 'Pemerintah Kabupaten Buleleng';
    ?>
    <title>Verifikasi TTE SPT - <?= esc($siteName) ?> | <?= esc($instansi) ?></title>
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
                <div class="fw-bold fs-5"><?= esc($siteName) ?> &ndash; Verifikasi TTE Surat Perintah Tugas</div>
                <div class="small text-white-50"><?= esc($instansi) ?></div>
            </div>
            <a href="<?= base_url('/') ?>" class="btn btn-sm btn-outline-light">
                <i class="bi bi-house-door me-1"></i> Beranda SIAMA
            </a>
        </div>
    </header>

    <main class="container pb-5">
        <?php if (! empty($is_valid) && ! empty($spt)) : ?>
            <div class="alert alert-success border-success-subtle d-flex align-items-center gap-3 p-3 rounded-4 shadow-sm mb-4">
                <i class="bi bi-patch-check-fill fs-2 text-success flex-shrink-0"></i>
                <div>
                    <h1 class="h5 fw-bold mb-1 text-success">Dokumen SPT Sah &amp; Terverifikasi Secara Elektronik</h1>
                    <div class="small text-success-emphasis">
                        Surat Perintah Tugas (SPT) ini terdaftar resmi dan diterbitkan dengan Tanda Tangan Elektronik (TTE Barcode) pada sistem <?= esc($siteName) ?> <?= esc($instansi) ?>.
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-12 col-lg-8">
                    <div class="verify-card p-4 mb-4">
                        <h2 class="h6 fw-bold text-primary mb-3"><i class="bi bi-file-earmark-text me-2"></i>Informasi Surat Perintah Tugas</h2>
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td class="text-secondary" style="width: 210px;">Nomor SPT</td>
                                <td class="fw-semibold">: <?= esc($spt['nomor_spt'] ?? '-') ?></td>
                            </tr>
                            <tr>
                                <td class="text-secondary">Tanggal Terbit SPT</td>
                                <td>: <?= esc($tanggal_spt_id ?? '-') ?></td>
                            </tr>
                            <tr>
                                <td class="text-secondary">Periode Pelaksanaan</td>
                                <td>: <?= esc($tanggal_mulai_id ?? '-') ?> s.d. <?= esc($tanggal_selesai_id ?? '-') ?></td>
                            </tr>
                            <tr>
                                <td class="text-secondary">Organisasi Perangkat Daerah</td>
                                <td class="fw-semibold">: <?= esc($nama_opd ?? '-') ?></td>
                            </tr>
                            <tr>
                                <td class="text-secondary">Alamat OPD</td>
                                <td>: <?= esc($alamat_opd ?? '-') ?></td>
                            </tr>
                            <tr>
                                <td class="text-secondary">Bidang / Kabid Tujuan</td>
                                <td>: <?= esc($spt['nama_bidang_tujuan'] ?? '-') ?><?= ! empty($spt['nama_kabid_tujuan']) ? ' &mdash; ' . esc($spt['nama_kabid_tujuan']) : '' ?></td>
                            </tr>
                            <tr>
                                <td class="text-secondary">Pejabat Penerbit</td>
                                <td class="fw-semibold">: <?= esc($spt['nama_pimpinan'] ?? 'Pimpinan OPD') ?> (<?= esc($jabatan_pimpinan ?? '-') ?>)</td>
                            </tr>
                            <tr>
                                <td class="text-secondary">Perihal / Tugas</td>
                                <td>: <?= nl2br(esc($spt['perihal'] ?? '-')) ?></td>
                            </tr>
                        </table>
                    </div>

                    <div class="verify-card p-4">
                        <h2 class="h6 fw-bold text-primary mb-3"><i class="bi bi-people-fill me-2"></i>Daftar Arsiparis Pelaksana</h2>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 50px;" class="text-center">No</th>
                                        <th>Nama Pelaksana</th>
                                        <th>Bidang</th>
                                        <th>Email</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (! empty($pelaksana_list)) : ?>
                                        <?php $no = 1; foreach ($pelaksana_list as $pel) : ?>
                                            <tr>
                                                <td class="text-center"><?= $no++ ?></td>
                                                <td class="fw-medium"><?= esc($pel['nama'] ?? '-') ?></td>
                                                <td><?= esc($pel['nama_bidang'] ?? '-') ?></td>
                                                <td><?= esc($pel['email'] ?? '-') ?></td>
                                                <td><?= esc(ucfirst((string) ($pel['status'] ?? 'Ditugaskan'))) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else : ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">Menunggu penugasan Arsiparis oleh Kepala Bidang.</td>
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
                                <img src="<?= $tte_qr_data_uri ?>" alt="QR TTE SPT" style="width: 160px; height: 160px;">
                            </div>
                        <?php endif; ?>
                        <div class="text-start small border-top pt-3">
                            <div class="text-secondary">Kode Verifikasi</div>
                            <div class="fw-bold text-dark mb-2"><?= esc($tte_kode ?? '-') ?></div>

                            <div class="text-secondary">Waktu Pengesahan</div>
                            <div class="fw-medium text-dark mb-2"><?= esc($tte_signed_at_wita ?? '-') ?></div>

                            <div class="text-secondary">Sidik Jari Dokumen (SHA-256)</div>
                            <code class="d-block text-break text-dark" style="font-size: 11px;"><?= esc($spt['tte_hash'] ?? '-') ?></code>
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
                <h1 class="h4 fw-bold text-danger mb-2">Dokumen SPT Tidak Valid / Tidak Ditemukan</h1>
                <p class="text-secondary mb-4">
                    Kode verifikasi TTE Barcode (<code><?= esc($token ?? '-') ?></code>) tidak terdaftar pada sistem <?= esc($siteName) ?> <?= esc($instansi) ?>.
                </p>
                <a href="<?= base_url('/') ?>" class="btn btn-primary">Kembali ke Beranda</a>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
