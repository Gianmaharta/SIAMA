<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Perintah Tugas - <?= esc($spt['nomor_spt'] ?? '') ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.8cm 2cm 2cm 2.2cm;
        }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11.5pt;
            line-height: 1.45;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .kop-wrapper {
            border-bottom: 3px solid #000000;
            padding-bottom: 2px;
            margin-bottom: 18px;
        }
        .kop-inner {
            border-bottom: 1px solid #000000;
            padding-bottom: 8px;
            text-align: center;
        }
        .kop-instansi {
            font-size: 14pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin: 0;
            line-height: 1.25;
        }
        .kop-opd {
            font-size: 15pt;
            font-weight: bold;
            margin: 2px 0 3px 0;
            line-height: 1.25;
        }
        .kop-alamat {
            font-size: 10pt;
            margin: 0;
            line-height: 1.3;
        }
        .judul-surat {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 0.8px;
            margin: 8px 0 2px 0;
        }
        .nomor-surat {
            text-align: center;
            font-size: 11.5pt;
            margin: 0 0 18px 0;
        }
        table.naskah-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        table.naskah-table td {
            vertical-align: top;
            padding: 3px 0;
            font-size: 11.5pt;
        }
        td.col-label {
            width: 14%;
            font-weight: normal;
            white-space: nowrap;
        }
        td.col-sep {
            width: 3%;
            text-align: center;
        }
        td.col-isi {
            width: 83%;
            text-align: justify;
        }
        ol.naskah-list {
            margin: 0;
            padding-left: 18px;
        }
        ol.naskah-list li {
            margin-bottom: 4px;
            padding-left: 4px;
            text-align: justify;
        }
        .memerintahkan-heading {
            text-align: center;
            font-weight: bold;
            font-size: 12pt;
            letter-spacing: 2px;
            margin: 12px 0 10px 0;
        }
        table.pelaksana-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            margin-bottom: 4px;
        }
        table.pelaksana-table th,
        table.pelaksana-table td {
            border: 1px solid #000000;
            padding: 4px 6px;
            font-size: 10.5pt;
            vertical-align: top;
        }
        table.pelaksana-table th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-align: center;
        }
        .penutup {
            margin-top: 14px;
            text-align: justify;
            text-indent: 32px;
        }
        .ttd-wrapper {
            width: 100%;
            margin-top: 22px;
            page-break-inside: avoid;
        }
        table.ttd-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.ttd-table td.ttd-spacer {
            width: 38%;
        }
        table.ttd-table td.ttd-box {
            width: 62%;
            vertical-align: top;
            text-align: left;
        }
        table.ttd-meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        table.ttd-meta td {
            padding: 1px 0;
            font-size: 11pt;
        }
        .ttd-jabatan {
            font-weight: bold;
            margin-top: 4px;
            line-height: 1.35;
        }
        .ttd-space {
            height: 60px;
        }
        .ttd-nama {
            font-weight: bold;
            text-decoration: underline;
        }
        table.tte-box {
            width: 100%;
            margin: 6px 0 6px 0;
            border: 1px solid #1e3a8a;
            background-color: #f8fafc;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.tte-box td {
            vertical-align: middle;
        }
        table.tte-box td.tte-qr-cell {
            width: 34%;
            text-align: center;
            border-right: 1px solid #cbd5e1;
            background-color: #ffffff;
            padding: 3px;
        }
        table.tte-box td.tte-info-cell {
            width: 66%;
            text-align: left;
            font-size: 8.2pt;
            line-height: 1.35;
            color: #0f172a;
            padding: 6px 8px;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .tte-label-top {
            font-size: 7.8pt;
            font-weight: bold;
            color: #1e3a8a;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-bottom: 2px;
        }
        .tte-signer-name {
            font-size: 9.2pt;
            font-weight: bold;
            color: #000000;
            margin-bottom: 2px;
        }
        .doc-footer {
            position: fixed;
            bottom: -1.15cm;
            left: 0;
            right: 0;
            font-size: 8pt;
            color: #334155;
            border-top: 1px solid #94a3b8;
            padding-top: 4px;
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
        $namaOpd      = trim((string) ($opd['nama_opd'] ?? 'Organisasi Perangkat Daerah'));
        $alamatOpd    = trim((string) ($opd['alamat'] ?? ''));
        if ($alamatOpd === '') {
            $alamatOpd = trim((string) ($contact_address ?? 'Singaraja, Kabupaten Buleleng, Bali'));
        }

        $jabatanPimpinan = ! empty($jabatan_pimpinan)
            ? $jabatan_pimpinan
            : (stripos($namaOpd, 'Kepala') === 0 ? $namaOpd : 'Kepala ' . $namaOpd);
    ?>

    <div class="kop-wrapper">
        <div class="kop-inner">
            <div class="kop-instansi"><?= esc(strtoupper($namaInstansi)) ?></div>
            <div class="kop-opd"><?= esc(strtoupper($namaOpd)) ?></div>
            <div class="kop-alamat"><?= esc($alamatOpd) ?></div>
        </div>
    </div>

    <div class="judul-surat">SURAT PERINTAH TUGAS</div>
    <div class="nomor-surat">Nomor : <?= esc($spt['nomor_spt'] ?? '-') ?></div>

    <table class="naskah-table">
        <tr>
            <td class="col-label">Dasar</td>
            <td class="col-sep">:</td>
            <td class="col-isi">
                <ol class="naskah-list">
                    <li>Peraturan Arsip Nasional Republik Indonesia tentang Pedoman Alih Media Arsip;</li>
                    <li>Penyelenggaraan digitalisasi dan pengelolaan arsip pada Sistem Informasi Alih Media Arsip (SIAMA) di lingkungan <?= esc($namaInstansi) ?>;</li>
                    <li>Kebutuhan pelaksanaan alih media arsip pada <?= esc($namaOpd) ?>.</li>
                </ol>
            </td>
        </tr>
    </table>

    <div class="memerintahkan-heading">MEMERINTAHKAN</div>

    <table class="naskah-table">
        <tr>
            <td class="col-label">Kepada</td>
            <td class="col-sep">:</td>
            <td class="col-isi">
                <?php if (!empty($pelaksana_list)) : ?>
                    <?php if (!empty($kabid_tujuan) || !empty($bidang_tujuan)) : ?>
                        <div style="margin-bottom: 5px;">
                            Bidang / Kepala Bidang Tujuan: <strong><?= esc($bidang_tujuan['nama_bidang'] ?? '-') ?></strong><?= !empty($kabid_tujuan['nama']) ? ' (' . esc($kabid_tujuan['nama']) . ')' : '' ?>
                        </div>
                    <?php endif; ?>
                    <table class="pelaksana-table">
                        <thead>
                            <tr>
                                <th style="width: 7%;">No</th>
                                <th style="width: 30%;">Nama</th>
                                <th style="width: 21%;">Jabatan</th>
                                <th style="width: 22%;">Bidang</th>
                                <th style="width: 20%;">Email</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($pelaksana_list as $pelaksana) : ?>
                                <tr>
                                    <td style="text-align: center;"><?= $no++ ?></td>
                                    <td><?= esc($pelaksana['nama'] ?? '-') ?></td>
                                    <td>Arsiparis Pelaksana</td>
                                    <td><?= esc($pelaksana['nama_bidang'] ?? '-') ?></td>
                                    <td><?= esc($pelaksana['email'] ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php elseif (!empty($kabid_tujuan) || !empty($bidang_tujuan)) : ?>
                    <table class="ttd-meta" style="margin-bottom: 4px;">
                        <tr>
                            <td style="width: 18%;">Nama</td>
                            <td style="width: 4%;">:</td>
                            <td style="width: 78%;"><strong><?= esc($kabid_tujuan['nama'] ?? '-') ?></strong></td>
                        </tr>
                        <tr>
                            <td>Jabatan</td>
                            <td>:</td>
                            <td>Kepala Bidang <?= esc($bidang_tujuan['nama_bidang'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td>Unit Kerja</td>
                            <td>:</td>
                            <td><?= esc($namaOpd) ?></td>
                        </tr>
                    </table>
                    <div style="font-style: italic; font-size: 10.5pt;">
                        (untuk selanjutnya menugaskan Arsiparis Pelaksana pada bidang terkait melalui sistem SIAMA).
                    </div>
                <?php else : ?>
                    Kepala Bidang terkait beserta Arsiparis Pelaksana yang ditunjuk pada lingkungan <?= esc($namaOpd) ?> sebagaimana tercatat pada sistem SIAMA.
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="col-label">Untuk</td>
            <td class="col-sep">:</td>
            <td class="col-isi">
                <ol class="naskah-list">
                    <li><?= nl2br(esc($spt['perihal'] ?? '-')) ?>;</li>
                    <li>Melaksanakan penugasan terhitung mulai tanggal <?= esc($tanggal_mulai_id ?? '-') ?> sampai dengan <?= esc($tanggal_selesai_id ?? '-') ?>;</li>
                    <li>Melakukan digitalisasi/alih media arsip sesuai prosedur pada aplikasi SIAMA dan menyampaikan laporan hasil pelaksanaan dalam bentuk Berita Acara Alih Media Arsip kepada Pimpinan.</li>
                </ol>
            </td>
        </tr>
    </table>

    <p class="penutup">
        Demikian Surat Perintah Tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab.
    </p>

    <div class="ttd-wrapper">
        <table class="ttd-table">
            <tr>
                <td class="ttd-spacer"></td>
                <td class="ttd-box">
                    <table class="ttd-meta">
                        <tr>
                            <td style="width: 38%;">Ditetapkan di</td>
                            <td style="width: 6%;">:</td>
                            <td style="width: 56%;">Singaraja</td>
                        </tr>
                        <tr>
                            <td>Pada tanggal</td>
                            <td>:</td>
                            <td><?= esc($tanggal_spt_id ?? '-') ?></td>
                        </tr>
                    </table>
                    <div class="ttd-jabatan"><?= esc($jabatanPimpinan) ?>,</div>
                    <?php if (! empty($tte_qr_data_uri)) : ?>
                        <table class="tte-box">
                            <tr>
                                <td class="tte-qr-cell">
                                    <img src="<?= $tte_qr_data_uri ?>" alt="QR Code TTE SPT" style="width: 96px; height: 96px; display: block; margin: 0 auto;">
                                </td>
                                <td class="tte-info-cell">
                                    <div class="tte-label-top">Ditandatangani Secara Elektronik</div>
                                    <div class="tte-signer-name"><?= esc($pimpinan['nama'] ?? 'Pimpinan OPD') ?></div>
                                    <div><?= esc($jabatanPimpinan) ?></div>
                                    <div>Waktu TTE: <?= esc($tte_signed_at_wita ?? '-') ?></div>
                                </td>
                            </tr>
                        </table>
                    <?php else : ?>
                        <div class="ttd-space"></div>
                    <?php endif; ?>
                    <div class="ttd-nama"><?= esc($pimpinan['nama'] ?? 'Pimpinan OPD') ?></div>
                </td>
            </tr>
        </table>
    </div>

    <div class="doc-footer">
        <?php if (! empty($tte_verify_url)) : ?>
            <table class="footer-table">
                <tr>
                    <?php if (! empty($bsre_logo_data_uri)) : ?>
                        <td style="width: 110px; padding-right: 8px;">
                            <img src="<?= $bsre_logo_data_uri ?>" alt="BSrE" style="height: 22px; width: auto;">
                        </td>
                    <?php endif; ?>
                    <td style="text-align: left; line-height: 1.3;">
                        Dokumen Surat Perintah Tugas ini telah ditandatangani secara elektronik melalui SIAMA <?= esc($namaInstansi) ?>.
                        Verifikasi keaslian: <strong><?= esc($tte_verify_url) ?></strong>
                    </td>
                </tr>
            </table>
        <?php else : ?>
            <div style="text-align: center;">
                Dokumen Surat Perintah Tugas ini dihasilkan secara otomatis oleh SIAMA (<?= esc($spt['nomor_spt'] ?? '-') ?> | Ref: <?= esc(substr((string) ($spt['id_spt'] ?? ''), 0, 8)) ?>)
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
