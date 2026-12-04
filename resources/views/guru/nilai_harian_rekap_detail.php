<?php use App\Core\Helper; ?>

<div class="modern-page-header" style="background: linear-gradient(135deg, #2563eb, #1d4ed8); margin-bottom: 1.5rem;">
    <div>
        <h1 class="mph-title" style="color: white; display: flex; align-items: center; gap: 10px;">
            <i data-lucide="eye" style="color: rgba(255,255,255,0.85); width: 26px; height: 26px;"></i> Detail Monitoring Nilai
        </h1>
        <p class="mph-subtitle" style="color: rgba(255,255,255,0.9);">
            Pantau progres nilai harian, sumatif tengah semester, akhir semester, dan nilai rapor siswa secara detail.
        </p>
    </div>
    <div style="display: flex; gap: 10px; align-items: center;">
        <a href="<?php echo Helper::url('/siakad/monitoring-nilai/cetak?kelas_id=' . $kelas_id . '&mapel_id=' . $mapel_id); ?>" target="_blank" class="btn" style="background: #10b981; color: white; font-weight: 700; border-radius: 10px; padding: 10px 16px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="printer" style="width: 16px; height: 16px;"></i> Cetak Rekap
        </a>
        <a href="<?php echo Helper::url('/guru/nilai-harian'); ?>" class="btn" style="background: rgba(255,255,255,0.2); color: white; font-weight: 700; border-radius: 10px; padding: 10px 16px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Kembali
        </a>
    </div>
</div>

<!-- Info Box & Keterangan Materi -->
<div class="z-card" style="padding: 1.5rem; margin-bottom: 1.5rem; display: flex; gap: 2rem; flex-wrap: wrap;">
    <div style="flex: 1; min-width: 280px;">
        <table style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
            <tr><td style="padding: 6px 0; width: 140px; color: var(--z-text-muted);">Mata Pelajaran</td><td style="padding: 6px 0; font-weight: 700; color: var(--z-text);">: <?php echo htmlspecialchars($mapel); ?></td></tr>
            <tr><td style="padding: 6px 0; color: var(--z-text-muted);">Kelas</td><td style="padding: 6px 0; font-weight: 700; color: var(--z-text);">: <?php echo htmlspecialchars($kelas); ?></td></tr>
            <tr><td style="padding: 6px 0; color: var(--z-text-muted);">Guru Pengampu</td><td style="padding: 6px 0; font-weight: 700; color: var(--z-text);">: <?php echo htmlspecialchars($guru); ?></td></tr>
            <tr><td style="padding: 6px 0; color: var(--z-text-muted);">Wali Kelas</td><td style="padding: 6px 0; font-weight: 700; color: var(--z-text);">: <?php echo htmlspecialchars($wali_kelas); ?></td></tr>
            <tr><td style="padding: 6px 0; color: var(--z-text-muted);">Tahun Ajaran</td><td style="padding: 6px 0; font-weight: 700; color: var(--z-text);">: <?php echo htmlspecialchars($tahun_ajaran); ?></td></tr>
            <tr><td style="padding: 6px 0; color: var(--z-text-muted);">Semester</td><td style="padding: 6px 0; font-weight: 700; color: var(--z-text);">: <?php echo htmlspecialchars($semester); ?></td></tr>
        </table>
    </div>
    <div style="flex: 1; min-width: 280px;">
        <div style="color: #2563eb; font-weight: 700; font-size: 0.92rem; margin-bottom: 10px; display: flex; align-items: center; gap: 6px;">
            <i data-lucide="info" style="width: 16px; height: 16px;"></i> Keterangan Materi:
        </div>
        <table class="z-table" style="font-size: 0.85rem;">
            <thead>
                <tr>
                    <th style="width: 90px;">EVALUASI</th>
                    <th>MATERI PEMBELAJARAN</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($ph_list as $ph): ?>
                <tr>
                    <td><strong style="color: var(--z-text);"><?php echo htmlspecialchars(str_replace('PH ', 'PH', $ph)); ?></strong></td>
                    <td><?php echo htmlspecialchars($ph_materi[$ph] ?? '-'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Tabel Rekap Nilai -->
<div class="z-card" style="padding: 1.5rem;">
    <div style="overflow-x: auto;">
        <table class="z-table" style="min-width: 800px; font-size: 0.9rem;">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 50px; text-align: center; vertical-align: middle;">NO</th>
                    <th rowspan="2" style="width: 100px; text-align: center; vertical-align: middle;">NIS</th>
                    <th rowspan="2" style="vertical-align: middle;">NAMA LENGKAP SISWA</th>
                    <th colspan="<?php echo count($ph_list); ?>" style="text-align: center;">PENILAIAN HARIAN (PH)</th>
                    <th colspan="2" style="text-align: center;">EVALUASI SUMATIF</th>
                    <th rowspan="2" style="width: 110px; text-align: center; vertical-align: middle;">NILAI RAPOR<br><span style="font-size: 0.72rem; color: var(--z-text-muted);">(KKM: <?php echo $kkm; ?>)</span></th>
                </tr>
                <tr>
                    <?php foreach($ph_list as $ph): ?>
                        <th style="text-align: center; width: 65px;"><?php echo htmlspecialchars(str_replace('PH ', 'PH', $ph)); ?></th>
                    <?php endforeach; ?>
                    <th style="text-align: center; width: 65px;">PTS</th>
                    <th style="text-align: center; width: 65px;">PAS</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($siswa_list)): ?>
                    <tr>
                        <td colspan="<?php echo 4 + count($ph_list) + 2; ?>" style="text-align: center; padding: 2rem;">Belum ada data siswa aktif di kelas ini.</td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; foreach($siswa_list as $s):
                        $sid = $s['id'];
                        $sum_ph = 0;
                        $count_komponen = count($ph_list) + 1;
                    ?>
                    <tr>
                        <td style="text-align: center;"><?php echo $no++; ?></td>
                        <td style="text-align: center; font-family: monospace;"><?php echo htmlspecialchars($s['nis'] ?? '-'); ?></td>
                        <td style="font-weight: 700; color: var(--z-text); text-transform: uppercase; font-size: 0.84rem;"><?php echo htmlspecialchars($s['nama']); ?></td>
                        <?php foreach($ph_list as $ph):
                            $val = $nilai_grouped[$sid][$ph] ?? '';
                            if ($val !== '') $sum_ph += (float)$val;
                            $color = ($val !== '' && (float)$val < $kkm) ? 'color: #ef4444;' : ($val !== '' ? 'color: var(--z-text);' : 'color: #cbd5e1;');
                        ?>
                            <td style="text-align: center; font-weight: 700; <?php echo $color; ?>">
                                <?php echo $val !== '' ? round((float)$val) : '-'; ?>
                            </td>
                        <?php endforeach; ?>
                        <?php
                            $pts = $nilai_grouped[$sid]['PTS'] ?? '';
                            $pas = $nilai_grouped[$sid]['PAS'] ?? '';
                            if ($pts !== '') $sum_ph += (float)$pts;

                            $rata_rata = $count_komponen > 0 ? ($sum_ph / $count_komponen) : 0;
                            $pas_val = $pas !== '' ? (float)$pas : 0;
                            $rapor = $nilai_grouped[$sid]['RAPOR'] ?? round(($rata_rata * $bobot_harian) + ($pas_val * $bobot_pas));

                            $pts_color = ($pts !== '' && (float)$pts < $kkm) ? 'color: #ef4444;' : ($pts !== '' ? 'color: var(--z-text);' : 'color: #cbd5e1;');
                            $pas_color = ($pas !== '' && (float)$pas < $kkm) ? 'color: #ef4444;' : ($pas !== '' ? 'color: var(--z-text);' : 'color: #cbd5e1;');
                            $rapor_color = ((float)$rapor < $kkm) ? 'color: #ef4444;' : 'color: #059669;';
                        ?>
                        <td style="text-align: center; font-weight: 700; <?php echo $pts_color; ?>"><?php echo $pts !== '' ? round((float)$pts) : '-'; ?></td>
                        <td style="text-align: center; font-weight: 700; <?php echo $pas_color; ?>"><?php echo $pas !== '' ? round((float)$pas) : '-'; ?></td>
                        <td style="text-align: center; font-weight: 800; <?php echo $rapor_color; ?>"><?php echo $rapor; ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
