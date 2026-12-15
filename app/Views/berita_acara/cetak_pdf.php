<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Alih Media Arsip - <?= esc($ba['nomor_ba'] ?? '-') ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.7cm 1.9cm 2.1cm 2.1cm;
        }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11pt;
            line-height: 1.42;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .kop-wrapper {
            border-bottom: 3px solid #000000;
            padding-bottom: 2px;
            margin-bottom: 14px;
        }
        .kop-inner {
            border-bottom: 1px solid #000000;
            padding-bottom: 7px;
            text-align: center;
        }
        .kop-instansi {
            font-size: 13.5pt;
            font-weight: bold;
            letter-spacing: 0.6px;
            margin: 0;
            line-height: 1.25;
        }
        .kop-opd {
            font-size: 14.5pt;
            font-weight: bold;
            margin: 2px 0 3px 0;
            line-height: 1.22;
        }
        .kop-alamat {
            font-size: 9.5pt;
            margin: 0;
            line-height: 1.3;
        }
        .draft-banner {
            border: 1.5px dashed #b45309;
            background-color: #fef3c7;
            color: #92400e;
            text-align: center;
            font-weight: bold;
            font-size: 9.5pt;
            padding: 5px 8px;
            margin-bottom: 12px;
            letter-spacing: 0.5px;
        }
        .judul-surat {
            text-align: center;
            font-size: 12.5pt;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 0.6px;
            margin: 4px 0 2px 0;
        }
        .nomor-surat {
            text-align: center;
            font-size: 11pt;
            margin: 0 0 14px 0;
        }
        p.naskah {
            margin: 0 0 9px 0;
            text-align: justify;
        }
        p.indent {
            text-indent: 28px;
        }
        .section-heading {
            font-weight: bold;
            font-size: 10.8pt;
            margin: 10px 0 5px 0;
        }
        table.pihak-table {
            width: 100%;
            border-collapse: collapse;
            margin: 4px 0 10px 0;
        }
        table.pihak-table td {
            vertical-align: top;
            padding: 2px 3px;
            font-size: 10.5pt;
        }
        table.pihak-table td.pihak-no {
            width: 4%;
            font-weight: bold;
        }
        table.pihak-table td.pihak-label {
            width: 18%;
        }
        table.pihak-table td.pihak-sep {
            width: 3%;
            text-align: center;
        }
        table.pihak-table td.pihak-val {
            width: 75%;
        }
        ol.klausul-list {
            margin: 3px 0 10px 0;
            padding-left: 18px;
        }
        ol.klausul-list li {
            margin-bottom: 4px;
            padding-left: 3px;
            text-align: justify;
        }
        table.ringkasan-table {
            width: 100%;
            border-collapse: collapse;
            margin: 4px 0 12px 0;
            page-break-inside: avoid;
        }
        table.ringkasan-table td {
            border: 1px solid #444444;
            padding: 4px 7px;
            font-size: 10pt;
            vertical-align: top;
        }
        table.ringkasan-table td.rk-label {
            width: 30%;
            background-color: #f4f5f7;
            font-weight: bold;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 12px 0;
            table-layout: fixed;
        }
        table.data-table thead {
            display: table-header-group;
        }
        table.data-table th,
        table.data-table td {
            border: 1px solid #000000;
            padding: 4px 5px;
            font-size: 9.2pt;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        table.data-table th {
            background-color: #ededed;
            font-weight: bold;
            text-align: center;
        }
        .ttd-wrapper {
            width: 100%;
            margin-top: 14px;
            page-break-inside: avoid;
        }
        .ttd-tempat-tgl {
            text-align: right;
            font-size: 10.5pt;
            margin-bottom: 10px;
        }
        table.ttd-grid {
            width: 100%;
            border-collapse: collapse;
        }
        table.ttd-grid td.ttd-col {
            width: 50%;
            vertical-align: top;
            text-align: center;
            padding: 0 8px;
            font-size: 10.5pt;
        }
        .ttd-role-title {
            line-height: 1.3;
            margin-bottom: 6px;
        }
        .ttd-space {
            height: 54px;
        }
        .ttd-verified-note {
            display: inline-block;
            border: 1px solid #94a3b8;
            background-color: #f8fafc;
            padding: 5px 8px;
            margin: 4px auto 8px auto;
            font-size: 8.5pt;
            color: #1e293b;
            line-height: 1.3;
        }
        .ttd-nama {
            font-weight: bold;
            text-decoration: underline;
        }
        .ttd-sub {
            font-size: 9.5pt;
        }
        .pimpinan-block {
            margin-top: 16px;
            text-align: center;
            page-break-inside: avoid;
        }
        table.tte-box {
            width: 390px;
            margin: 6px auto 6px auto;
            border: 1px solid #1e3a8a;
            background-color: #f8fafc;
            border-collapse: collapse;
        }
        table.tte-box td {
            padding: 6px 8px;
            vertical-align: middle;
        }
        table.tte-box td.tte-qr-cell {
            width: 96px;
            text-align: center;
            border-right: 1px solid #cbd5e1;
            background-color: #ffffff;
            padding: 4px;
        }
        table.tte-box td.tte-info-cell {
            width: 294px;
            text-align: left;
            font-size: 8.3pt;
            line-height: 1.35;
            color: #0f172a;
            padding: 6px 10px;
        }
        .tte-label-top {
            font-size: 8pt;
            font-weight: bold;
            color: #1e3a8a;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-bottom: 2px;
        }
        .tte-signer-name {
            font-size: 9.5pt;
            font-weight: bold;
            color: #000000;
            margin-bottom: 2px;
        }
        table.tte-box-sm {
            width: 98%;
            margin: 5px auto 7px auto;
            border: 1px solid #1e3a8a;
            background-color: #f8fafc;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.tte-box-sm td {
            padding: 4px 6px;
            vertical-align: middle;
        }
        table.tte-box-sm td.tte-qr-cell-sm {
            width: 34%;
            text-align: center;
            border-right: 1px solid #cbd5e1;
            background-color: #ffffff;
            padding: 3px;
        }
        table.tte-box-sm td.tte-info-cell-sm {
            width: 66%;
            text-align: left;
            font-size: 7.3pt;
            line-height: 1.28;
            color: #0f172a;
            padding: 5px 7px;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .tte-label-top-sm {
            font-size: 6.9pt;
            font-weight: bold;
            color: #1e3a8a;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            margin-bottom: 2px;
        }
        .tte-signer-name-sm {
            font-size: 8pt;
            font-weight: bold;
            color: #000000;
            margin-bottom: 1px;
        }
        .doc-footer {
            position: fixed;
            bottom: -1.35cm;
            left: 0;
            right: 0;
            border-top: 1px solid #94a3b8;
            padding-top: 4px;
            font-size: 7.8pt;
            color: #334155;
        }
        table.footer-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.footer-table td {
            vertical-align: middle;
            padding: 0;
        }
    </style>
</head>
<body>
    <?php
        $namaInstansi = trim((string) ($instansi_name ?? 'Pemerintah Kabupaten Buleleng'));
        $namaOpd      = trim((string) ($nama_opd ?? ($ba['nama_opd'] ?? 'Organisasi Perangkat Daerah')));
        $alamatOpd    = trim((string) ($alamat_opd ?? ($ba['alamat_opd'] ?? ($contact_address ?? 'Singaraja, Kabupaten Buleleng, Bali'))));
        $isApproved   = ! empty($is_approved);
        $jumlahArsip  = is_array($arsip_detail ?? null) ? count($arsip_detail) : 0;
        $jabatanPim   = $jabatan_pimpinan ?? ('Kepala ' . $namaOpd);
        $bidangKabid  = trim((string) ($ba['bidang_kabid'] ?? ''));
        $bidangPelaks = trim((string) ($ba['bidang_pelaksana'] ?? ''));
        $hasKabidVerif = in_array(($ba['status_persetujuan'] ?? ''), ['Draf_Pimpinan', 'Selesai'], true) && ! empty($ba['nama_kabid']);
    ?>

    <!-- KOP SURAT DINAMIS OPD PEMKAB BULELENG -->
    <div class="kop-wrapper">
        <div class="kop-inner">
            <div class="kop-instansi"><?= esc(strtoupper($namaInstansi)) ?></div>
            <div class="kop-opd"><?= esc(strtoupper($namaOpd)) ?></div>
            <div class="kop-alamat"><?= esc($alamatOpd) ?></div>
        </div>
    </div>

    <?php if (! $isApproved) : ?>
        <div class="draft-banner">
            DOKUMEN DRAF &ndash; BELUM DISAHKAN SECARA ELEKTRONIK (STATUS: <?= esc(strtoupper(str_replace('_', ' ', (string) ($ba['status_persetujuan'] ?? 'DRAF')))) ?>)
        </div>
    <?php endif; ?>

    <!-- JUDUL & NOMOR SURAT -->
    <div class="judul-surat">BERITA ACARA ALIH MEDIA ARSIP</div>
    <div class="nomor-surat">Nomor : <?= esc($ba['nomor_ba'] ?? '-') ?></div>

    <!-- PARAGRAF PEMBUKA RESMI -->
    <p class="naskah indent">
        Pada hari ini <strong><?= esc($tanggal_ba_terbilang ?? '-') ?></strong> (<?= ! empty($ba['tanggal_ba']) ? date('d-m-Y', strtotime($ba['tanggal_ba'])) : '-' ?>), bertempat di lingkungan <strong><?= esc($namaOpd) ?></strong>, <?= esc($namaInstansi) ?>, kami yang bertanda tangan di bawah ini:
    </p>

    <!-- IDENTITAS PARA PIHAK -->
    <table class="pihak-table">
        <tr>
            <td class="pihak-no">1.</td>
            <td class="pihak-label">Nama</td>
            <td class="pihak-sep">:</td>
            <td class="pihak-val"><strong><?= esc($ba['nama_pelaksana'] ?? '-') ?></strong></td>
        </tr>
        <tr>
            <td></td>
            <td class="pihak-label">Jabatan</td>
            <td class="pihak-sep">:</td>
            <td class="pihak-val">Arsiparis / Pelaksana Alih Media<?= $bidangPelaks !== '' ? ' (' . esc($bidangPelaks) . ')' : '' ?></td>
        </tr>
        <tr>
            <td></td>
            <td class="pihak-label">Unit Kerja</td>
            <td class="pihak-sep">:</td>
            <td class="pihak-val"><?= esc($namaOpd) ?>, selanjutnya disebut sebagai <strong>PIHAK PERTAMA</strong>.</td>
        </tr>

        <tr>
            <td class="pihak-no" style="padding-top: 5px;">2.</td>
            <td class="pihak-label" style="padding-top: 5px;">Nama</td>
            <td class="pihak-sep" style="padding-top: 5px;">:</td>
            <td class="pihak-val" style="padding-top: 5px;"><strong><?= ! empty($ba['nama_kabid']) ? esc($ba['nama_kabid']) : '(Menunggu Verifikasi Kepala Bidang)' ?></strong></td>
        </tr>
        <tr>
            <td></td>
            <td class="pihak-label">Jabatan</td>
            <td class="pihak-sep">:</td>
            <td class="pihak-val">Kepala Bidang<?= $bidangKabid !== '' ? ' ' . esc($bidangKabid) : '' ?> (Pemeriksa / Verifikator)</td>
        </tr>
        <tr>
            <td></td>
            <td class="pihak-label">Unit Kerja</td>
            <td class="pihak-sep">:</td>
            <td class="pihak-val"><?= esc($namaOpd) ?>, selanjutnya disebut sebagai <strong>PIHAK KEDUA</strong>.</td>
        </tr>

        <tr>
            <td class="pihak-no" style="padding-top: 5px;">3.</td>
            <td class="pihak-label" style="padding-top: 5px;">Nama</td>
            <td class="pihak-sep" style="padding-top: 5px;">:</td>
            <td class="pihak-val" style="padding-top: 5px;"><strong><?= ! empty($ba['nama_pimpinan']) ? esc($ba['nama_pimpinan']) : '(Menunggu Pengesahan Pimpinan)' ?></strong></td>
        </tr>
        <tr>
            <td></td>
            <td class="pihak-label">Jabatan</td>
            <td class="pihak-sep">:</td>
            <td class="pihak-val"><?= esc($jabatanPim) ?> (Pengesah)</td>
        </tr>
        <tr>
            <td></td>
            <td class="pihak-label">Unit Kerja</td>
            <td class="pihak-sep">:</td>
            <td class="pihak-val"><?= esc($namaOpd) ?>, selanjutnya disebut sebagai <strong>PIHAK KETIGA</strong>.</td>
        </tr>
    </table>

    <!-- DASAR HUKUM & PERNYATAAN PELAKSANAAN -->
    <div class="section-heading">MENERANGKAN BAHWA:</div>
    <ol class="klausul-list">
        <li>
            Berdasarkan Undang-Undang Nomor 43 Tahun 2009 tentang Kearsipan, Peraturan Pemerintah Nomor 28 Tahun 2012 tentang Pelaksanaan Undang-Undang Nomor 43 Tahun 2009, Peraturan Arsip Nasional Republik Indonesia Nomor 6 Tahun 2021 tentang Pengelolaan Arsip Elektronik, serta Peraturan Bupati Buleleng Nomor 31 Tahun 2024 tentang Alih Media Arsip Dinamis<?= ! empty($ba['nomor_spt']) ? ' dan Surat Perintah Tugas Nomor <strong>' . esc($ba['nomor_spt']) . '</strong> tanggal ' . esc($tanggal_spt_id ?? '-') : '' ?>, telah dilaksanakan kegiatan alih media arsip dari media konvensional/kertas ke dalam bentuk arsip elektronik/digital (format PDF) pada <strong><?= esc($namaOpd) ?></strong> melalui Sistem Informasi Alih Media Arsip (SIAMA).
        </li>
        <li>
            Kegiatan alih media arsip dilakukan terhadap <strong><?= $jumlahArsip ?> (<?= esc($jumlah_arsip_terbilang ?? 'nol') ?>)</strong> berkas/item arsip sebagaimana tercantum dalam Daftar Arsip pada Berita Acara ini dengan tetap menjaga keutuhan isi informasi, struktur, konteks, serta keautentikan arsip.
        </li>
        <li>
            Terhadap hasil alih media arsip digital telah dilakukan pemeriksaan kelengkapan metadata, penetapan Jadwal Retensi Arsip (JRA), serta pembubuhan tanda autentikasi berupa <em>digital watermark</em> resmi <strong><?= esc(strtoupper($namaOpd)) ?></strong>.
        </li>
        <li>
            Daftar Arsip yang Dialihmediakan merupakan satu kesatuan dan bagian yang tidak terpisahkan dari Berita Acara Alih Media Arsip ini.
        </li>
    </ol>

    <!-- RINGKASAN TEKNIS ALIH MEDIA -->
    <table class="ringkasan-table">
        <tr>
            <td class="rk-label">Pencipta Arsip / OPD</td>
            <td><?= esc($namaOpd) ?></td>
        </tr>
        <tr>
            <td class="rk-label">Dasar Penugasan (SPT)</td>
            <td><?= ! empty($ba['nomor_spt']) ? esc($ba['nomor_spt']) . ' (Tanggal: ' . esc($tanggal_spt_id ?? '-') . ')' : 'Penugasan Alih Media Internal OPD' ?></td>
        </tr>
        <tr>
            <td class="rk-label">Media Semula / Media Hasil</td>
            <td>Konvensional (Kertas) menjadi Elektronik / Digital (PDF Terautentikasi Watermark)</td>
        </tr>
        <tr>
            <td class="rk-label">Jumlah Arsip Dialihmediakan</td>
            <td><?= $jumlahArsip ?> (<?= esc($jumlah_arsip_terbilang ?? 'nol') ?>) berkas/item</td>
        </tr>
    </table>

    <!-- DAFTAR ARSIP YANG DIALIHMEDIAKAN -->
    <div class="section-heading">DAFTAR ARSIP YANG DIALIHMEDIAKAN</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 13%;">Kode Klasifikasi</th>
                <th style="width: 16.5%;">Nomor Arsip</th>
                <th style="width: 28%;">Uraian / Nama Arsip</th>
                <th style="width: 10%;">Kurun Waktu</th>
                <th style="width: 8.5%;">Jumlah</th>
                <th style="width: 19%;">Kondisi &amp; Autentikasi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (! empty($arsip_detail)) : ?>
                <?php $i = 1; foreach ($arsip_detail as $arsip) : ?>
                    <tr>
                        <td style="text-align: center;"><?= $i++ ?></td>
                        <td style="text-align: center;"><?= esc(! empty($arsip['kode_klasifikasi']) ? $arsip['kode_klasifikasi'] : '-') ?></td>
                        <td><?= esc($arsip['nomor_arsip'] ?? '-') ?></td>
                        <td><?= esc($arsip['nama_arsip'] ?? '-') ?></td>
                        <td style="text-align: center;"><?= esc($arsip['kurun_waktu'] ?? '-') ?></td>
                        <td style="text-align: center;"><?= esc(! empty($arsip['jumlah']) ? $arsip['jumlah'] : '1') ?></td>
                        <td>
                            Fisik: <?= esc($arsip['kondisi'] ?? 'Baik') ?><br>
                            <span style="font-size: 8.3pt; color: #334155;">
                                <?= ! empty($arsip['is_watermarked']) ? 'Digital PDF (Watermark OPD)' : 'Digital PDF' ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr>
                    <td colspan="7" style="text-align: center;">Tidak ada data arsip terlampir.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <p class="naskah indent">
        Demikian Berita Acara Alih Media Arsip ini dibuat dengan sesungguhnya untuk dipergunakan sebagai bukti sah pertanggungjawaban pelaksanaan alih media arsip di lingkungan <strong><?= esc($namaOpd) ?></strong>, <?= esc($namaInstansi) ?>.
    </p>

    <!-- BLOK PENANDATANGANAN 3 PIHAK -->
    <div class="ttd-wrapper">
        <div class="ttd-tempat-tgl">
            Singaraja, <?= esc($tanggal_ba_id ?? '-') ?>
        </div>

        <table class="ttd-grid">
            <tr>
                <td class="ttd-col">
                    <div class="ttd-role-title">
                        Diverifikasi Oleh,<br>
                        <strong>PIHAK KEDUA</strong><br>
                        Kepala Bidang<?= $bidangKabid !== '' ? ' ' . esc($bidangKabid) : '' ?>
                    </div>
                    <?php $kabidQr = $tte_qr_kabid_data_uri ?? $tte_qr_data_uri ?? null; ?>
                    <?php if ($isApproved && ! empty($kabidQr)) : ?>
                        <table class="tte-box-sm">
                            <tr>
                                <td class="tte-qr-cell-sm">
                                    <img src="<?= $kabidQr ?>" alt="QR Code TTE Kepala Bidang" style="width: 76px; height: 76px; display: block; margin: 0 auto;">
                                </td>
                                <td class="tte-info-cell-sm">
                                    <div class="tte-label-top-sm">Ditandatangani Secara Elektronik</div>
                                    <div class="tte-signer-name-sm"><?= esc($ba['nama_kabid'] ?? 'Kepala Bidang') ?></div>
                                    <div>Kepala Bidang<?= $bidangKabid !== '' ? ' ' . esc($bidangKabid) : '' ?></div>
                                    <div>Waktu: <?= esc(! empty($kabid_verified_at_wita) ? $kabid_verified_at_wita : ($tte_signed_at_wita ?? '-')) ?></div>
                                </td>
                            </tr>
                        </table>
                    <?php elseif ($hasKabidVerif) : ?>
                        <div class="ttd-verified-note">
                            Diverifikasi secara elektronik melalui SIAMA<br>
                            <?= ! empty($kabid_verified_at_wita) ? esc($kabid_verified_at_wita) : '-' ?>
                        </div>
                    <?php else : ?>
                        <div class="ttd-space"></div>
                    <?php endif; ?>
                    <div class="ttd-nama"><?= ! empty($ba['nama_kabid']) ? esc($ba['nama_kabid']) : '(....................................)' ?></div>
                </td>

                <td class="ttd-col">
                    <div class="ttd-role-title">
                        Dibuat Oleh,<br>
                        <strong>PIHAK PERTAMA</strong><br>
                        Pelaksana / Arsiparis
                    </div>
                    <?php $pelaksanaQr = $tte_qr_pelaksana_data_uri ?? $tte_qr_data_uri ?? null; ?>
                    <?php if ($isApproved && ! empty($pelaksanaQr)) : ?>
                        <table class="tte-box-sm">
                            <tr>
                                <td class="tte-qr-cell-sm">
                                    <img src="<?= $pelaksanaQr ?>" alt="QR Code TTE Pelaksana" style="width: 76px; height: 76px; display: block; margin: 0 auto;">
                                </td>
                                <td class="tte-info-cell-sm">
                                    <div class="tte-label-top-sm">Ditandatangani Secara Elektronik</div>
                                    <div class="tte-signer-name-sm"><?= esc($ba['nama_pelaksana'] ?? '-') ?></div>
                                    <div>Pelaksana / Arsiparis</div>
                                    <div>Waktu: <?= esc(! empty($pelaksana_created_at_wita) ? $pelaksana_created_at_wita : ($tte_signed_at_wita ?? '-')) ?></div>
                                </td>
                            </tr>
                        </table>
                    <?php else : ?>
                        <div class="ttd-verified-note">
                            Diajukan melalui SIAMA<br>
                            <?= ! empty($pelaksana_created_at_wita) ? esc($pelaksana_created_at_wita) : '-' ?>
                        </div>
                    <?php endif; ?>
                    <div class="ttd-nama"><?= esc($ba['nama_pelaksana'] ?? '-') ?></div>
                </td>
            </tr>
        </table>

        <!-- PENGESAHAN PIMPINAN + TTE BARCODE -->
        <div class="pimpinan-block">
            <div class="ttd-role-title">
                Mengetahui / Mengesahkan,<br>
                <strong>PIHAK KETIGA</strong><br>
                <?= esc($jabatanPim) ?>
            </div>

            <?php if ($isApproved && ! empty($tte_qr_data_uri)) : ?>
                <table class="tte-box">
                    <tr>
                        <td class="tte-qr-cell">
                            <img src="<?= $tte_qr_data_uri ?>" alt="QR Code TTE Berita Acara" style="width: 88px; height: 88px; display: block; margin: 0 auto;">
                        </td>
                        <td class="tte-info-cell">
                            <div class="tte-label-top">Ditandatangani Secara Elektronik</div>
                            <div class="tte-signer-name"><?= esc($ba['nama_pimpinan'] ?? 'Pimpinan OPD') ?></div>
                            <div><?= esc($jabatanPim) ?></div>
                            <div>Waktu TTE: <?= esc($tte_signed_at_wita ?? '-') ?></div>
                            <div>SHA-256: <?= esc(substr((string) ($ba['tte_hash'] ?? ''), 0, 24)) ?>...</div>
                        </td>
                    </tr>
                </table>
                <div class="ttd-nama"><?= esc($ba['nama_pimpinan'] ?? '-') ?></div>
            <?php else : ?>
                <div class="ttd-space"></div>
                <div class="ttd-nama"><?= ! empty($ba['nama_pimpinan']) ? esc($ba['nama_pimpinan']) : '(....................................)' ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- FOOTER RESMI -->
    <div class="doc-footer">
        <?php if ($isApproved && ! empty($tte_verify_url)) : ?>
            <table class="footer-table">
                <tr>
                    <?php if (! empty($bsre_logo_data_uri)) : ?>
                        <td style="width: 115px; padding-right: 8px;">
                            <img src="<?= $bsre_logo_data_uri ?>" alt="BSrE" style="height: 24px; width: auto;">
                        </td>
                    <?php endif; ?>
                    <td style="text-align: left; line-height: 1.3;">
                        Dokumen ini telah ditandatangani secara elektronik melalui Sistem Informasi Alih Media Arsip (SIAMA) <?= esc($namaInstansi) ?>.
                        Verifikasi keaslian dokumen dapat dilakukan dengan memindai QR Code TTE atau mengunjungi:
                        <strong><?= esc($tte_verify_url) ?></strong>
                    </td>
                </tr>
            </table>
        <?php else : ?>
            <div style="text-align: center;">
                Draf Berita Acara Alih Media Arsip &ndash; SIAMA <?= esc($namaInstansi) ?> (Belum Disahkan Secara Elektronik)
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
