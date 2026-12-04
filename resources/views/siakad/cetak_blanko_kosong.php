<?php use App\Core\Helper; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Blanko Penilaian - <?php echo htmlspecialchars($inst['nama'] ?? 'MTs RS'); ?></title>
    <?php
        $logoUrl = !empty($inst['logo']) ? Helper::url('/uploads/logo/' . $inst['logo']) : Helper::url('/assets/images/logo.png');
    ?>
    <link rel="icon" type="image/png" href="<?php echo $logoUrl; ?>">
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; color: #000; margin: 0; padding: 20px; }
        .kop-surat { display: flex; align-items: center; justify-content: center; border-bottom: 3px solid #000; padding-bottom: 10px; margin-bottom: 20px; position: relative; }
        .kop-surat img { width: 80px; height: 80px; object-fit: contain; position: absolute; left: 0; }
        .kop-text { text-align: center; flex: 1; font-family: 'Times New Roman', Times, serif; color: #000; }
        .kop-text h1 { margin: 0; font-size: <?php echo intval($inst['kop_font_yayasan'] ?? 16); ?>px; font-weight: bold; text-transform: uppercase; line-height: 1.2; }
        .kop-text h2 { margin: 2px 0; font-size: <?php echo intval($inst['kop_font_nama'] ?? 18); ?>px; font-weight: bold; text-transform: uppercase; line-height: 1.2; }
        .kop-text p { margin: 0; font-size: 11px; line-height: 1.4; }
        .title { text-align: center; font-weight: bold; margin-bottom: 10px; font-size: 12pt; text-transform: uppercase; }
        .info-table { width: 100%; margin-bottom: 6px; font-size: 10pt; }
        .info-table td { padding: 2px 0; vertical-align: top; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 10.5pt; }
        .data-table th, .data-table td { border: 1px solid #000; padding: 5px 7px; }
        .data-table th { text-align: center; font-weight: bold; padding: 5px 4px; background: #f8fafc; }
        .btn-print { display: block; margin: 12px auto; padding: 10px 22px; background: #3b82f6; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: bold; }
        .print-alert { text-align: center; font-size: 12px; color: #64748b; margin-bottom: 16px; font-family: sans-serif; }
        @media print {
            .no-print { display: none !important; }
            @page { size: landscape; margin: 10mm; }
            body { padding: 0; font-size: 9pt; }
            .data-table { font-size: 7.5pt; }
            .data-table th, .data-table td { padding: 2px 3px; }
            .kop-surat { margin-bottom: 4px; padding-bottom: 4px; border-bottom: 2px solid #000; }
            .kop-surat img { width: 60px; height: 60px; }
            .kop-text h1 { font-size: 12px; }
            .kop-text h2 { font-size: 14px; margin: 0; }
            .kop-text p { font-size: 9px; line-height: 1.2; }
            .title { margin-bottom: 4px; font-size: 10pt; }
            .info-table { margin-bottom: 4px; font-size: 9pt; }
            .signature-table { font-size: 9pt; margin-top: 8px; }
        }
    </style>
</head>
<body>

    <button onclick="window.print()" class="btn-print no-print">Cetak Blanko</button>
    <div class="print-alert no-print">Gunakan pengaturan kertas F4 (Folio) / Legal dan nonaktifkan Header &amp; Footer pada pengaturan printer Anda.</div>

    <div class="kop-surat">
        <img src="<?php echo $logoUrl; ?>" alt="Logo">
        <div class="kop-text">
            <?php $yayasan = $inst['yayasan'] ?? $inst['nama_yayasan'] ?? ''; ?>
            <?php if(!empty($yayasan)): ?>
            <h1><?php echo htmlspecialchars($yayasan); ?></h1>
            <?php endif; ?>
            <h2><?php echo htmlspecialchars($inst['nama'] ?? 'MTs ROUDLOTUS SHOLIHIN'); ?></h2>
            <?php 
                $alamatParts = [];
                if(!empty($inst['alamat'])) $alamatParts[] = $inst['alamat'];
                if(!empty($inst['desa'])) $alamatParts[] = 'Ds. ' . $inst['desa'];
                if(!empty($inst['kecamatan'])) $alamatParts[] = 'Kec. ' . $inst['kecamatan'];
                if(!empty($inst['kota'])) $alamatParts[] = $inst['kota'];
                if(!empty($inst['provinsi'])) $alamatParts[] = 'Prov. ' . $inst['provinsi'];
                if(!empty($inst['kodepos'])) $alamatParts[] = 'KP. ' . $inst['kodepos'];
            ?>
            <p><?php echo htmlspecialchars(implode(', ', $alamatParts)); ?></p>
            <p>Website: <?php echo htmlspecialchars($inst['website'] ?? '-'); ?> | Email: <?php echo htmlspecialchars($inst['email'] ?? '-'); ?></p>
        </div>
    </div>

    <div class="title">BLANKO PENILAIAN SISWA</div>

    <table class="info-table">
        <tr>
            <td style="width: 120px;">Mata Pelajaran</td>
            <td style="width: 10px;">:</td>
            <td><strong><?php echo htmlspecialchars($mapel); ?></strong></td>
            <td style="width: 60px;">Kelas</td>
            <td style="width: 10px;">:</td>
            <td style="width: 150px; text-align: right;"><strong><?php echo htmlspecialchars($kelas); ?></strong></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 30px;">No</th>
                <th rowspan="2" style="width: 80px;">NIS</th>
                <th rowspan="2">Nama Lengkap Siswa</th>
                <?php if($jumlah_ph > 0): ?>
                    <th colspan="<?php echo $jumlah_ph; ?>">Penilaian Harian (PH)</th>
                <?php endif; ?>
                <th colspan="2">Evaluasi Sumatif</th>
                <th rowspan="2" style="width: 70px;">Nilai Rapor</th>
            </tr>
            <tr>
                <?php for($i=1; $i<=$jumlah_ph; $i++): ?>
                    <th style="width: 40px;">PH<?php echo $i; ?></th>
                <?php endfor; ?>
                <th style="width: 40px;">PTS</th>
                <th style="width: 40px;">PAS</th>
            </tr>
        </thead>
        <tbody>
            <?php $no=1; foreach($siswa_list as $s): ?>
            <tr>
                <td style="text-align: center;"><?php echo $no++; ?></td>
                <td style="text-align: center;"><?php echo htmlspecialchars($s['nis'] ?? '-'); ?></td>
                <td style="text-transform: uppercase;"><?php echo htmlspecialchars($s['nama']); ?></td>
                
                <?php for($i=1; $i<=$jumlah_ph; $i++): ?>
                    <td></td>
                <?php endfor; ?>
                
                <td></td>
                <td></td>
                <td></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <table class="signature-table" style="width: 100%; margin-top: 15px; text-align: center; font-size: 11pt;">
        <tr>
            <td style="width: 50%;">
                Mengetahui,<br>
                Kepala Madrasah<br><br><br><br>
                <strong><u><?php echo htmlspecialchars($inst['nama_kepala'] ?? '.............................'); ?></u></strong>
                <?php if(!empty($inst['nip_kepala'])): ?>
                <br>NIP. <?php echo htmlspecialchars($inst['nip_kepala']); ?>
                <?php endif; ?>
            </td>
            <td style="width: 50%;">
                <?php echo htmlspecialchars($inst['kota'] ?? '..................'); ?>, ..............................<br>
                Guru Mata Pelajaran<br><br><br><br>
                <strong><u><?php echo htmlspecialchars($guru); ?></u></strong>
            </td>
        </tr>
    </table>

</body>
</html>
