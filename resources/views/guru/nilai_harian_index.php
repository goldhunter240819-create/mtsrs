<?php
use App\Core\Helper;

$guru_id = $_SESSION['guru_id'] ?? 0;

// Grouping Riwayat by Kelas -> Mapel
$riwayatGrouped = [];
$total_evaluasi = count($riwayat);
$total_siswa_dinilai = 0;
$sum_rata = 0;
foreach ($riwayat as $r) {
    $kelasNama = $r['nama_kelas'];
    $mapelNama = $r['nama_mapel'];
    if (!isset($riwayatGrouped[$kelasNama])) $riwayatGrouped[$kelasNama] = [];
    if (!isset($riwayatGrouped[$kelasNama][$mapelNama])) $riwayatGrouped[$kelasNama][$mapelNama] = [];
    $riwayatGrouped[$kelasNama][$mapelNama][] = $r;
    $total_siswa_dinilai += (int)$r['jumlah_siswa'];
    $sum_rata += (float)$r['rata_rata'];
}
$rata_rata_semua = $total_evaluasi > 0 ? round($sum_rata / $total_evaluasi, 1) : 0;
?>

<style>
    .nh-card { background: var(--z-bg); border: 1px solid var(--z-border); border-radius: 16px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.03); margin-bottom: 1.5rem; }
    .nh-card-head { padding: 1.15rem 1.5rem; border-bottom: 1px solid var(--z-border); display: flex; align-items: center; justify-content: space-between; background: rgba(248, 250, 252, 0.7); }
    .nh-card-head h3 { margin: 0; font-size: 1rem; font-weight: 800; color: var(--z-text); display: flex; align-items: center; gap: 8px; }
    .nh-table { width: 100%; border-collapse: collapse; }
    .nh-table th { padding: 10px 16px; background: rgba(248, 250, 252, 0.8); font-size: 0.74rem; font-weight: 800; color: var(--z-text-muted); text-transform: uppercase; letter-spacing: 0.7px; border-bottom: 2px solid var(--z-border); white-space: nowrap; text-align: left; }
    .nh-table td { padding: 12px 16px; border-bottom: 1px solid var(--z-border); font-size: 0.88rem; vertical-align: middle; color: var(--z-text); }
    .nh-table tr:last-child td { border-bottom: none; }
    .nilai-badge { font-weight: 800; font-size: 1rem; color: #059669; }
    .siswa-badge { background: #eff6ff; color: #1d4ed8; padding: 4px 10px; border-radius: 50px; font-weight: 700; font-size: 0.8rem; }
    .mapel-header-bar { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid var(--z-border); padding-bottom: 10px; margin-bottom: 12px; flex-wrap: wrap; gap: 10px; }
    .mapel-actions { display: flex; gap: 8px; flex-wrap: wrap; }
    .btn-nh { padding: 6px 12px; font-size: 0.8rem; border-radius: 8px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; border: none; cursor: pointer; color: white; transition: opacity 0.15s; }
    .btn-nh:hover { opacity: 0.9; }
</style>

<!-- Banner Header -->
<div class="modern-page-header" style="background: linear-gradient(135deg, #10b981, #059669); margin-bottom: 1.75rem; display: block; padding: 1.75rem 2rem;">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px; margin-bottom: 1.25rem;">
        <div>
            <h1 class="mph-title" style="color: white; margin-bottom: 6px;">
                <i data-lucide="bar-chart-2" style="color: rgba(255,255,255,0.85);"></i> Rekap Nilai Harian
            </h1>
            <p class="mph-subtitle" style="color: #d1fae5; margin: 0;">
                Riwayat pengisian nilai harian, ulangan, tugas siswa, cetak rekap, dan export resmi format RDM.
            </p>
        </div>
        <button type="button" onclick="document.getElementById('modalTambahNilai').style.display='flex'" class="btn" style="background: white; color: #059669; font-weight: 700; padding: 10px 18px; border-radius: 10px; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.12);">
            <i data-lucide="plus" style="width: 18px; height: 18px;"></i> Tambah Nilai
        </button>
    </div>

    <div style="display: flex; gap: 15px; flex-wrap: wrap;">
        <div style="background: rgba(255,255,255,0.14); backdrop-filter: blur(8px); padding: 14px 20px; border-radius: 12px; flex: 1; min-width: 140px; border: 1px solid rgba(255,255,255,0.2);">
            <div style="font-size: 0.82rem; color: #d1fae5; margin-bottom: 4px;">Total Evaluasi</div>
            <div style="font-size: 1.55rem; font-weight: 800; color: white;"><?php echo $total_evaluasi; ?></div>
        </div>
        <div style="background: rgba(255,255,255,0.14); backdrop-filter: blur(8px); padding: 14px 20px; border-radius: 12px; flex: 1; min-width: 140px; border: 1px solid rgba(255,255,255,0.2);">
            <div style="font-size: 0.82rem; color: #d1fae5; margin-bottom: 4px;">Siswa Dinilai</div>
            <div style="font-size: 1.55rem; font-weight: 800; color: white;"><?php echo $total_siswa_dinilai; ?></div>
        </div>
        <div style="background: rgba(255,255,255,0.14); backdrop-filter: blur(8px); padding: 14px 20px; border-radius: 12px; flex: 1; min-width: 140px; border: 1px solid rgba(255,255,255,0.2);">
            <div style="font-size: 0.82rem; color: #d1fae5; margin-bottom: 4px;">Rata-rata Kelas</div>
            <div style="font-size: 1.55rem; font-weight: 800; color: white;"><?php echo $rata_rata_semua; ?></div>
        </div>
    </div>
</div>

<?php if (isset($_SESSION['guru_msg'])): ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            icon: '<?php echo ($_SESSION['guru_msg_type'] ?? 'success') === 'success' ? 'success' : 'error'; ?>',
            title: '<?php echo ($_SESSION['guru_msg_type'] ?? 'success') === 'success' ? 'Berhasil' : 'Gagal'; ?>',
            text: '<?php echo addslashes($_SESSION['guru_msg']); ?>',
            timer: 2000,
            showConfirmButton: false
        });
    });
</script>
<?php unset($_SESSION['guru_msg'], $_SESSION['guru_msg_type']); endif; ?>

<?php if (empty($riwayatGrouped)): ?>
    <div class="z-card" style="padding: 3.5rem 2rem; text-align: center; border-radius: 16px;">
        <i data-lucide="inbox" style="width: 48px; height: 48px; color: #cbd5e1; margin-bottom: 12px;"></i>
        <h3 style="margin: 0 0 8px 0; color: var(--z-text);">Belum Ada Data Nilai Harian</h3>
        <p style="margin: 0 0 18px 0; color: var(--z-text-muted); font-size: 0.9rem;">
            Klik tombol <strong>+ Tambah Nilai</strong> di atas untuk mulai menginput nilai PH, PTS, atau PAS siswa.
        </p>
        <button type="button" onclick="document.getElementById('modalTambahNilai').style.display='flex'" class="btn btn-primary" style="background: #059669; border-color: #059669;">
            <i data-lucide="plus" style="width: 16px; height: 16px;"></i> Tambah Nilai Sekarang
        </button>
    </div>
<?php else: ?>
    <?php foreach ($riwayatGrouped as $kelasNama => $mapels): ?>
        <div class="nh-card">
            <div class="nh-card-head">
                <h3><i data-lucide="users" style="width: 18px; height: 18px; color: #3b82f6;"></i> Kelas <?php echo htmlspecialchars($kelasNama); ?></h3>
            </div>

            <div style="padding: 1.25rem 1.5rem;">
                <?php foreach ($mapels as $mapelNama => $items):
                    $first = $items[0];
                    $kId = (int)$first['kelas_id'];
                    $mId = (int)$first['mapel_id'];
                ?>
                    <div style="margin-bottom: 1.5rem;">
                        <div class="mapel-header-bar">
                            <div style="font-weight: 700; font-size: 0.98rem; color: var(--z-text); display: flex; align-items: center; gap: 8px;">
                                <i data-lucide="book-open" style="width: 17px; height: 17px; color: #8b5cf6;"></i>
                                <?php echo htmlspecialchars($mapelNama); ?>
                            </div>

                            <div class="mapel-actions">
                                <a href="<?php echo Helper::url('/guru/nilai-harian/rekap-detail?kelas_id=' . $kId . '&mapel_id=' . $mId); ?>" class="btn-nh" style="background: #3b82f6;">
                                    <i data-lucide="eye" style="width: 14px; height: 14px;"></i> Detail
                                </a>
                                <a href="<?php echo Helper::url('/siakad/monitoring-nilai/cetak?kelas_id=' . $kId . '&mapel_id=' . $mId); ?>" target="_blank" class="btn-nh" style="background: #10b981;">
                                    <i data-lucide="printer" style="width: 14px; height: 14px;"></i> Rekap Nilai
                                </a>
                                <button type="button" onclick="cetakBlankoKosong(<?php echo $kId; ?>, <?php echo $mId; ?>, <?php echo (int)$guru_id; ?>)" class="btn-nh" style="background: #8b5cf6;">
                                    <i data-lucide="file" style="width: 14px; height: 14px;"></i> Blanko Kosong
                                </button>
                                <button type="button" onclick="pilihExportRdm(<?php echo $kId; ?>, <?php echo $mId; ?>, '<?php echo htmlspecialchars($mapelNama, ENT_QUOTES); ?>', '<?php echo htmlspecialchars($kelasNama, ENT_QUOTES); ?>')" class="btn-nh" style="background: linear-gradient(135deg, #059669, #047857); font-weight: 700; box-shadow: 0 2px 6px rgba(5,150,105,0.25);">
                                    <i data-lucide="file-spreadsheet" style="width: 14px; height: 14px;"></i> Export RDM
                                </button>
                            </div>
                        </div>

                        <div style="overflow-x: auto;">
                            <table class="nh-table">
                                <thead>
                                    <tr>
                                        <th width="140">Tanggal</th>
                                        <th>Nama Materi / Ujian</th>
                                        <th style="text-align: center;" width="130">Siswa Dinilai</th>
                                        <th style="text-align: center;" width="110">Rata-rata</th>
                                        <th style="text-align: center;" width="140">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $r):
                                        $jenis = trim($r['jenis_evaluasi'] ?? '');
                                        $materi = trim($r['materi'] ?? '');
                                        $upperJenis = strtoupper($jenis);
                                        $badgeStyle = 'background:#dbeafe; color:#1d4ed8; border:1px solid #bfdbfe;';
                                        if (strpos($upperJenis, 'PAS') !== false || strpos($upperJenis, 'SAS') !== false) {
                                            $badgeStyle = 'background:#f3e8ff; color:#7e22ce; border:1px solid #e9d5ff;';
                                            if ($materi === '') $materi = 'Penilaian Akhir Semester (Masuk Template SAS)';
                                        } elseif (strpos($upperJenis, 'PTS') !== false || strpos($upperJenis, 'STS') !== false) {
                                            $badgeStyle = 'background:#fef3c7; color:#b45309; border:1px solid #fde68a;';
                                            if ($materi === '') $materi = 'Penilaian Tengah Semester';
                                        }
                                        $editUrl = Helper::url('/guru/nilai-harian/input?kelas_id=' . $kId . '&mapel_id=' . $mId . '&jenis_evaluasi=' . urlencode($jenis));
                                    ?>
                                    <tr>
                                        <td style="white-space: nowrap;"><?php echo !empty($r['tanggal']) ? date('d/m/Y', strtotime($r['tanggal'])) : '-'; ?></td>
                                        <td style="font-weight: 600;">
                                            <span style="display: inline-block; padding: 2px 8px; border-radius: 6px; font-size: 0.74rem; font-weight: 800; margin-right: 6px; <?php echo $badgeStyle; ?>">
                                                <?php echo htmlspecialchars($jenis); ?>
                                            </span>
                                            <span><?php echo htmlspecialchars($materi !== '' ? $materi : $jenis); ?></span>
                                        </td>
                                        <td style="text-align: center;"><span class="siswa-badge"><?php echo (int)$r['jumlah_siswa']; ?> Siswa</span></td>
                                        <td style="text-align: center;" class="nilai-badge"><?php echo number_format((float)$r['rata_rata'], 1); ?></td>
                                        <td style="text-align: center; white-space: nowrap;">
                                            <a href="<?php echo $editUrl; ?>" class="btn-nh" style="background: #2563eb; padding: 5px 10px; font-size: 0.76rem;">
                                                <i data-lucide="pencil" style="width: 13px; height: 13px;"></i> Edit
                                            </a>
                                            <button type="button" onclick="hapusNilai(<?php echo $kId; ?>, <?php echo $mId; ?>, '<?php echo htmlspecialchars($jenis, ENT_QUOTES); ?>')" class="btn-nh" style="background: #fef2f2; color: #dc2626; padding: 5px 9px; margin-left: 4px;">
                                                <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<!-- Hidden Form Hapus Nilai -->
<form id="formDeleteNilai" action="<?php echo Helper::url('/guru/nilai-harian/delete'); ?>" method="POST" style="display: none;">
    <input type="hidden" name="kelas_id" id="del_kelas_id">
    <input type="hidden" name="mapel_id" id="del_mapel_id">
    <input type="hidden" name="jenis_evaluasi" id="del_jenis_evaluasi">
</form>

<!-- Modal Tambah Nilai Harian -->
<div id="modalTambahNilai" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.6); z-index: 9999; align-items: center; justify-content: center; padding: 20px; backdrop-filter: blur(4px);">
    <div class="z-card" style="width: 100%; max-width: 500px; border-radius: 16px; overflow: hidden; padding: 0; box-shadow: 0 20px 40px rgba(0,0,0,0.2);">
        <div style="padding: 18px 24px; border-bottom: 1px solid var(--z-border); display: flex; justify-content: space-between; align-items: center; background: rgba(248,250,252,0.8);">
            <h3 style="margin: 0; font-size: 1.08rem; font-weight: 800; color: var(--z-text); display: flex; align-items: center; gap: 8px;">
                <i data-lucide="file-plus" style="color: #10b981; width: 20px; height: 20px;"></i> Tambah Nilai Harian Baru
            </h3>
            <button type="button" onclick="document.getElementById('modalTambahNilai').style.display='none'" style="background: none; border: none; color: var(--z-text-muted); cursor: pointer;">
                <i data-lucide="x" style="width: 20px; height: 20px;"></i>
            </button>
        </div>

        <form action="<?php echo Helper::url('/guru/nilai-harian/input'); ?>" method="GET" style="padding: 24px;">
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 6px; font-weight: 700; color: var(--z-text); font-size: 0.88rem;">Kelas</label>
                <select name="kelas_id" id="modal_kelas_id" required onchange="updateMapelList()" style="width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid var(--z-border); background: var(--z-bg); color: var(--z-text); outline: none;">
                    <option value="">-- Pilih Kelas --</option>
                    <?php foreach ($kelas_mengajar as $k): ?>
                        <option value="<?php echo $k['id']; ?>"><?php echo htmlspecialchars($k['nama_kelas']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 6px; font-weight: 700; color: var(--z-text); font-size: 0.88rem;">Mata Pelajaran</label>
                <select name="mapel_id" id="modal_mapel_id" required style="width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid var(--z-border); background: var(--z-bg); color: var(--z-text); outline: none;">
                    <option value="">-- Pilih Mapel --</option>
                </select>
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 6px; font-weight: 700; color: var(--z-text); font-size: 0.88rem;">Jenis Evaluasi</label>
                <select name="jenis_evaluasi" required style="width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid var(--z-border); background: var(--z-bg); color: var(--z-text); outline: none;">
                    <option value="PH">Penilaian Harian (Auto PH 1, PH 2, dst)</option>
                    <option value="PTS">Penilaian Tengah Semester (PTS)</option>
                    <option value="PAS">Penilaian Akhir Semester (PAS)</option>
                </select>
            </div>

            <div style="margin-bottom: 22px;">
                <label style="display: block; margin-bottom: 6px; font-weight: 700; color: var(--z-text); font-size: 0.88rem;">Materi Pokok (Opsional)</label>
                <input type="text" name="materi" placeholder="Cth: Bab 1 Al-Qur'an dan Hadis..." style="width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid var(--z-border); background: var(--z-bg); color: var(--z-text); outline: none;">
            </div>

            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('modalTambahNilai').style.display='none'" class="btn btn-outline">Batal</button>
                <button type="submit" class="btn btn-primary" style="background: #10b981; border-color: #10b981; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                    <i data-lucide="arrow-right" style="width: 16px; height: 16px;"></i> Lanjut Input Nilai
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const mengajarData = <?php echo json_encode($mengajar_data ?? []); ?>;

    function updateMapelList() {
        const kelasId = document.getElementById('modal_kelas_id').value;
        const mapelSelect = document.getElementById('modal_mapel_id');
        mapelSelect.innerHTML = '<option value="">-- Pilih Mapel --</option>';

        if (!kelasId) return;

        const mapels = mengajarData.filter(m => m.kelas_id == kelasId);
        const seen = new Set();
        mapels.forEach(m => {
            if (!seen.has(m.mapel_id)) {
                seen.add(m.mapel_id);
                const opt = document.createElement('option');
                opt.value = m.mapel_id;
                opt.textContent = m.nama_mapel;
                mapelSelect.appendChild(opt);
            }
        });
    }

    function cetakBlankoKosong(kelasId, mapelId, guruId) {
        Swal.fire({
            title: 'Blanko Kosong',
            text: 'Masukkan jumlah kolom Penilaian Harian (PH) yang diinginkan:',
            input: 'number',
            inputValue: 5,
            showCancelButton: true,
            confirmButtonText: 'Cetak',
            cancelButtonText: 'Batal',
            inputAttributes: { min: 1, max: 15, step: 1 },
            inputValidator: (value) => {
                if (!value || value <= 0) {
                    return 'Jumlah kolom harus lebih dari 0!';
                }
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const jumlah = parseInt(result.value) || 5;
                const url = `<?php echo Helper::url('/siakad/monitoring-nilai/cetak-blanko'); ?>?kelas_id=${kelasId}&mapel_id=${mapelId}&guru_id=${guruId}&jumlah_ph=${jumlah}`;
                window.open(url, '_blank');
            }
        });
    }

    function hapusNilai(kelasId, mapelId, jenisEvaluasi) {
        Swal.fire({
            title: 'Hapus Evaluasi?',
            text: `Yakin ingin menghapus data ${jenisEvaluasi} beserta seluruh nilai siswanya? Data tidak dapat dikembalikan.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('del_kelas_id').value = kelasId;
                document.getElementById('del_mapel_id').value = mapelId;
                document.getElementById('del_jenis_evaluasi').value = jenisEvaluasi;
                document.getElementById('formDeleteNilai').submit();
            }
        });
    }

    function pilihExportRdm(kelasId, mapelId, mapelNama, kelasNama) {
        fetch(`<?php echo Helper::url('/rdm/check-token'); ?>?kelas_id=${kelasId}`)
            .then(res => res.json())
            .then(tokenInfo => {
                let tokenAlertHtml = '';
                if (tokenInfo.success) {
                    if (tokenInfo.all_synced) {
                        tokenAlertHtml = `
                            <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:8px 12px; margin-bottom:14px; font-size:0.8rem; color:#166534; display:flex; align-items:center; justify-content:space-between; gap:8px;">
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <i data-lucide="check-circle" style="width:16px; height:16px; color:#16a34a; flex-shrink:0;"></i>
                                    <div><strong>Siap Ekspor!</strong> Seluruh ${tokenInfo.total} siswa telah terhubung token RDM.</div>
                                </div>
                                <button type="button" onclick="modalSyncRdm()" style="background:#ffffff; color:#059669; border:1px solid #86efac; padding:4px 10px; border-radius:6px; font-weight:700; font-size:0.72rem; cursor:pointer; display:inline-flex; align-items:center; gap:4px; white-space:nowrap;">
                                    <i data-lucide="refresh-cw" style="width:11px; height:11px;"></i> Update Token
                                </button>
                            </div>
                        `;
                    } else {
                        tokenAlertHtml = `
                            <div style="background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:10px 12px; margin-bottom:14px; font-size:0.82rem; color:#92400e;">
                                <div style="display:flex; align-items:center; gap:6px; font-weight:700; margin-bottom:4px;">
                                    <i data-lucide="alert-triangle" style="width:16px; height:16px; color:#d97706; flex-shrink:0;"></i>
                                    Perhatian: Token RDM Belum Lengkap (${tokenInfo.with_token}/${tokenInfo.total} Siswa)
                                </div>
                                <div style="color:#78350f; font-size:0.78rem; line-height:1.4;">
                                    Ada ${tokenInfo.missing} siswa belum punya token RDM. Di RDM, unduh <strong>Template Nilai Sumatif / SAS (.xlsx)</strong> kelas ini, lalu sinkronkan di bawah agar ID Siswa sesuai dengan RDM.
                                </div>
                                <div style="margin-top:8px;">
                                    <button type="button" onclick="modalSyncRdm()" style="background:#059669; color:white; border:none; padding:6px 12px; border-radius:6px; font-weight:700; font-size:0.75rem; cursor:pointer; display:inline-flex; align-items:center; gap:4px;">
                                        <i data-lucide="refresh-cw" style="width:12px; height:12px;"></i> Sinkronkan Token Template RDM Sekarang
                                    </button>
                                </div>
                            </div>
                        `;
                    }
                }

                Swal.fire({
                    title: '<div style="font-size:1.15rem; font-weight:800; color:#0f172a; display:flex; align-items:center; justify-content:center; gap:8px;"><i data-lucide="file-spreadsheet" style="color:#059669; width:22px; height:22px;"></i> 1-Klik Export Nilai ke Format RDM</div>',
                    html: `
                        <div style="text-align:left; margin-top:10px; font-size:0.9rem; color:#475569;">
                            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:10px 14px; margin-bottom:12px;">
                                <div style="font-weight:700; color:#1e293b; font-size:0.95rem;">${mapelNama}</div>
                                <div style="font-size:0.85rem; color:#64748b;">Kelas ${kelasNama} &bull; Kurikulum Merdeka (Kemenag)</div>
                            </div>
                            ${tokenAlertHtml}
                            <p style="margin-bottom:12px; font-size:0.85rem; color:#64748b;">
                                Pilih format template Excel resmi RDM yang ingin Anda unduh:
                            </p>
                            <div style="display:flex; flex-direction:column; gap:10px;">
                                <a href="<?php echo Helper::url('/rdm/export/sumatif'); ?>?kelas_id=${kelasId}&mapel_id=${mapelId}" target="_blank" onclick="Swal.close()" style="text-decoration:none; display:flex; align-items:center; gap:12px; padding:12px 16px; border:1.5px solid #10b981; border-radius:10px; background:#ffffff; color:#0f172a;" onmouseover="this.style.background='#f0fdf4'" onmouseout="this.style.background='#ffffff'">
                                    <div style="width:38px; height:38px; border-radius:8px; background:#dcfce7; display:flex; align-items:center; justify-content:center; color:#15803d; font-size:1.2rem; flex-shrink:0;">
                                        📘
                                    </div>
                                    <div style="flex:1;">
                                        <div style="font-weight:700; color:#15803d; font-size:0.9rem;">Template Nilai Sumatif (SUM 1 - 15)</div>
                                        <div style="font-size:0.75rem; color:#64748b;">15 Sheet (SUM 1 s/d 15) untuk asesmen bab / ulangan harian</div>
                                    </div>
                                    <div style="color:#10b981; font-weight:700; font-size:0.8rem;">Unduh &rarr;</div>
                                </a>

                                <a href="<?php echo Helper::url('/rdm/export/sas'); ?>?kelas_id=${kelasId}&mapel_id=${mapelId}" target="_blank" onclick="Swal.close()" style="text-decoration:none; display:flex; align-items:center; gap:12px; padding:12px 16px; border:1.5px solid #3b82f6; border-radius:10px; background:#ffffff; color:#0f172a;" onmouseover="this.style.background='#eff6ff'" onmouseout="this.style.background='#ffffff'">
                                    <div style="width:38px; height:38px; border-radius:8px; background:#dbeafe; display:flex; align-items:center; justify-content:center; color:#1d4ed8; font-size:1.2rem; flex-shrink:0;">
                                        🎓
                                    </div>
                                    <div style="flex:1;">
                                        <div style="font-weight:700; color:#1d4ed8; font-size:0.9rem;">Template SAS (Sumatif Akhir Semester)</div>
                                        <div style="font-size:0.75rem; color:#64748b;">Sheet SAS 1 untuk nilai asesmen akhir semester</div>
                                    </div>
                                    <div style="color:#3b82f6; font-weight:700; font-size:0.8rem;">Unduh &rarr;</div>
                                </a>
                            </div>
                        </div>
                    `,
                    showConfirmButton: false,
                    showCloseButton: true,
                    width: 530,
                    didOpen: () => {
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    }
                });
            })
            .catch(() => {
                window.location.href = `<?php echo Helper::url('/rdm/export/sumatif'); ?>?kelas_id=${kelasId}&mapel_id=${mapelId}`;
            });
    }

    function modalSyncRdm() {
        Swal.fire({
            title: '<div style="font-size:1.15rem; font-weight:800; color:#0f172a; display:flex; align-items:center; justify-content:center; gap:8px;"><i data-lucide="refresh-cw" style="color:#059669; width:22px; height:22px;"></i> Sinkronisasi Token ID Siswa RDM</div>',
            html: `
                <div style="text-align:left; font-size:0.88rem; color:#475569; margin-top:8px;">
                    <p style="margin-bottom:12px;">
                        Unggah satu atau beberapa file <strong>Template Excel (.xlsx)</strong> hasil klik tombol <strong>'Template Excel'</strong> di RDM (<code>Template Nilai Sumatif-...xlsx</code> atau <code>Template SAS-...xlsx</code>). Sistem akan mengekstrak token enkripsi <code>ID Siswa</code> dan mencocokkannya dengan NIS/NISN siswa.
                    </p>
                    <div style="border:2px dashed #cbd5e1; border-radius:10px; padding:20px; text-align:center; background:#f8fafc; cursor:pointer;" onclick="document.getElementById('inputRdmFile').click()">
                        <i data-lucide="upload-cloud" style="width:36px; height:36px; color:#059669; margin-bottom:8px;"></i>
                        <div style="font-weight:700; color:#1e293b;" id="rdmFileName">Pilih File Excel Template RDM (.xlsx)</div>
                        <div style="font-size:0.75rem; color:#64748b; margin-top:4px;">Bisa pilih lebih dari satu file sekaligus</div>
                    </div>
                    <input type="file" id="inputRdmFile" accept=".xlsx" multiple style="display:none;" onchange="
                        const count = this.files.length;
                        document.getElementById('rdmFileName').innerText = count > 1 ? count + ' file template dipilih' : (this.files[0] ? this.files[0].name : 'Pilih File Excel Template RDM (.xlsx)');
                    ">
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Mulai Sinkronisasi',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#059669',
            didOpen: () => {
                if (typeof lucide !== 'undefined') lucide.createIcons();
            },
            preConfirm: () => {
                const fileInput = document.getElementById('inputRdmFile');
                if (!fileInput.files || fileInput.files.length === 0) {
                    Swal.showValidationMessage('Silakan pilih minimal satu file Excel template RDM!');
                    return false;
                }
                const formData = new FormData();
                for (let i = 0; i < fileInput.files.length; i++) {
                    formData.append('file_rdm[]', fileInput.files[i]);
                }

                return fetch('<?php echo Helper::url('/rdm/sync-token'); ?>', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .catch(err => {
                    Swal.showValidationMessage('Gagal menghubungi server: ' + err);
                });
            }
        }).then((result) => {
            if (result.isConfirmed && result.value) {
                if (result.value.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Sinkronisasi Sukses!',
                        text: result.value.message,
                        confirmButtonColor: '#059669'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Sinkronisasi Gagal',
                        text: result.value.message || 'Terjadi kesalahan saat memproses file.',
                        confirmButtonColor: '#dc2626'
                    });
                }
            }
        });
    }
</script>
