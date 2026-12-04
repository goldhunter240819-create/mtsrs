<?php

namespace App\Controllers;

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Core\Database;
use App\Core\AcademicYear;
use App\Core\Helper;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class RdmExportController
{
    /**
     * Pastikan user sudah login
     */
    private static function checkAuth()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . Helper::url('/login'));
            exit;
        }
    }

    /**
     * Pastikan kolom rdm_id_siswa tersedia di tabel siswa dan sinkronkan token yang diketahui
     */
    private static function ensureRdmColumn($db)
    {
        try {
            $col = $db->query("SHOW COLUMNS FROM siswa LIKE 'rdm_id_siswa'")->fetch();
            if (!$col) {
                $db->exec("ALTER TABLE siswa ADD COLUMN rdm_id_siswa VARCHAR(255) NULL");
            }
        } catch (\Exception $e) {
            // Abaikan jika sudah ada atau tidak ada izin ALTER
        }
        self::syncKnownTokens($db);
    }

    /**
     * Sinkronisasi token RDM resmi yang sudah diketahui (Kelas VII.A)
     */
    private static function syncKnownTokens($db)
    {
        static $synced = false;
        if ($synced) return;
        $synced = true;

        $knownTokens = [
            ['nis' => '260001', 'nisn' => '3133293863', 'token' => 'WFZHL09XTWtvR2gza25oZWpnR2lzQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260002', 'nisn' => '0135491484', 'token' => 'NEhNZ1FTUWt3NWE5UkFnSnk0YjFkUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260003', 'nisn' => '3135482966', 'token' => 'OFJwQTZqcnM0RkVSU1pjL244THJCQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260004', 'nisn' => '0132719453', 'token' => 'RGdWRTltekxyQ2UzRHBCOVdTbGxFQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260006', 'nisn' => '3148876303', 'token' => 'ZlJ5YXIyS1VlSkVxRGJGV09JK1ljZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260007', 'nisn' => '0132055579', 'token' => 'ZDNVOFVHMml2aVZMWmxKTGV4T0c0QT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260008', 'nisn' => '3148999276', 'token' => 'Rm4yWC9ITkdoVDdKdEVnNWZ2STNVdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260009', 'nisn' => '0147363191', 'token' => 'TVpGcGtpK1JweEJOaEJRS012M28vQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260010', 'nisn' => '0134965687', 'token' => 'WHFxV2l5OHVhZFNnd084dWIzU2hWQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260011', 'nisn' => '3136114468', 'token' => 'YVV2Z3gySGRkMFJvNmhmckVOdmNOZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260013', 'nisn' => '3134496582', 'token' => 'anl2RkdFK2NLbU80KzlKNXhERWtHdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260012', 'nisn' => '3148875914', 'token' => 'd3Z2YVptVkpmM3dTUkwwNDNyVTRMdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260016', 'nisn' => '0137093465', 'token' => 'ekVOR0p3alVTTGd1R3Ztc3Y4WEpNZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260015', 'nisn' => '0147359403', 'token' => 'cWFGMTI1TTB6UGltN0dUTmFFbUJIUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260017', 'nisn' => '0141044966', 'token' => 'a1pIeVhveFlKd3dPZzE4VEVON0hKUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260019', 'nisn' => '0135472134', 'token' => 'ZVBaQ1FHRDZ2MEJuTzEwTmI2Mm0zUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260020', 'nisn' => '0136143965', 'token' => 'OExnVTZkRUhHZG5WZ2hiZzlFazFodz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260021', 'nisn' => '0134186916', 'token' => 'dFQ0R0I3SzJ6UUJKTWVDcVVEa0VYZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260022', 'nisn' => '0141561635', 'token' => 'ZSthZ0VWUjRoR2RsYVlaZXI4OXNEUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260023', 'nisn' => '0137450152', 'token' => 'VThESnhjbk1aU3hQYitXV1NCVHdudz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260024', 'nisn' => '3148899763', 'token' => 'UGlyTG9aejRkS0F1V2g1UW1iRU1Mdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260025', 'nisn' => '0131216838', 'token' => 'dWFzWDE5NVRCNHRIQlBRZmpaSERNdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260026', 'nisn' => '3147337662', 'token' => 'RnV1TXJBVE15S0QrWTliaFozd0pxZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260027', 'nisn' => '3133318852', 'token' => 'cllvUngyd29OMEVwUEc4T3A3ZTE5UT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260028', 'nisn' => '0148387016', 'token' => 'dC9uR0tZdlhsV0M0dGtqNGhjT2hrQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260029', 'nisn' => '3136555063', 'token' => 'OXNYanV6Q3dubHFybEhucVF6ZHBvZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260030', 'nisn' => '3130164418', 'token' => 'VkNrem91Nk5ndU11YktkNndJVXNNUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
        ];

        try {
            $stmt = $db->prepare("UPDATE siswa SET rdm_id_siswa = ? WHERE ((? != '' AND nisn = ?) OR (? != '' AND nis = ?)) AND (rdm_id_siswa IS NULL OR rdm_id_siswa != ?)");
            foreach ($knownTokens as $row) {
                $stmt->execute([$row['token'], $row['nisn'], $row['nisn'], $row['nis'], $row['nis'], $row['token']]);
            }
        } catch (\Exception $e) {}
    }

    /**
     * Format nama kelas dan mapel untuk tampilan header E2 di template RDM
     */
    private static function formatKelasMapel($namaKelas, $namaMapel)
    {
        return trim((string)$namaKelas) . '/' . trim((string)$namaMapel);
    }

    /**
     * Sanitasi nama file agar aman di semua OS
     */
    private static function sanitizeFilename($name)
    {
        return preg_replace('/[\\\\\/:\*\?"<>\|]/', '_', $name);
    }

    /**
     * Pisahkan prefix jenis evaluasi (PH 1, PTS, PAS, dll) dari nama materi pokok
     */
    private static function extractMateriOnly($judulMateri, $fallbackIndex = 1)
    {
        $text = trim((string)$judulMateri);
        if ($text === '') {
            return "Sumatif $fallbackIndex";
        }

        $cleaned = preg_replace(
            '/^(?:Penilaian\s+Harian\s*\([^)]+\)|(?:PH|UH|SUM|PTS|STS|PAS|SAS)\s*[-\s]*\d*)\s*[-–—:]\s*/iu',
            '',
            $text
        );
        $cleaned = trim((string)$cleaned);

        if ($cleaned !== '') {
            return $cleaned;
        }

        if (preg_match('/^(PTS|STS)$/i', $text)) {
            return 'Sumatif Tengah Semester';
        }
        if (preg_match('/^(PAS|SAS)$/i', $text)) {
            return 'Sumatif Akhir Semester';
        }
        if (preg_match('/^(?:PH|UH|SUM)\s*[-\s]*(\d*)$/i', $text, $m)) {
            $num = !empty($m[1]) ? $m[1] : $fallbackIndex;
            return "Sumatif $num";
        }

        return $text;
    }

    /**
     * Export Nilai Sumatif (PH 1 s/d PH 15 / PTS) ke Excel Resmi RDM
     */
    public static function exportSumatif()
    {
        self::checkAuth();

        $kelasId = isset($_GET['kelas_id']) ? intval($_GET['kelas_id']) : 0;
        $mapelId = isset($_GET['mapel_id']) ? intval($_GET['mapel_id']) : 0;

        if ($kelasId <= 0 || $mapelId <= 0) {
            die("Parameter kelas_id dan mapel_id wajib diisi.");
        }

        $db = Database::connect('core');
        self::ensureRdmColumn($db);

        // Data Kelas & Mapel
        $stmtK = $db->prepare("SELECT * FROM kelas WHERE id = ?");
        $stmtK->execute([$kelasId]);
        $kelas = $stmtK->fetch(\PDO::FETCH_ASSOC);

        $stmtM = $db->prepare("SELECT * FROM mapel WHERE id = ?");
        $stmtM->execute([$mapelId]);
        $mapel = $stmtM->fetch(\PDO::FETCH_ASSOC);

        if (!$kelas || !$mapel) {
            die("Data kelas atau mata pelajaran tidak ditemukan.");
        }

        // Tahun Ajaran & Semester Aktif
        $ta = AcademicYear::current();
        $taId = $ta ? $ta['id'] : 1;
        $semester = $ta ? $ta['semester'] : 'Ganjil';

        // Ambil Siswa Aktif di Kelas
        $stmtS = $db->prepare("SELECT id, nis, nisn, nama, rdm_id_siswa FROM siswa WHERE kelas_id = ? AND status = 'Aktif' ORDER BY nama ASC");
        $stmtS->execute([$kelasId]);
        $students = $stmtS->fetchAll(\PDO::FETCH_ASSOC);

        // KKTP / KKM
        $kktp = 70;
        try {
            $inst = $db->query("SELECT kkm FROM institusi LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
            if ($inst && !empty($inst['kkm'])) {
                $kktp = (int)$inst['kkm'];
            }
        } catch (\Exception $e) {}

        // Ambil Evaluasi Harian (kecualikan PAS/SAS karena masuk ke Template SAS)
        $stmtE = $db->prepare("
            SELECT jenis_evaluasi, MAX(materi) as materi, MIN(created_at) as created_at
            FROM nilai_harian
            WHERE kelas_id = ? AND mapel_id = ? AND tahun_ajaran_id = ? AND semester = ?
              AND UPPER(TRIM(jenis_evaluasi)) NOT IN ('PAS', 'SAS')
              AND UPPER(TRIM(jenis_evaluasi)) NOT LIKE 'PAS %'
              AND UPPER(TRIM(jenis_evaluasi)) NOT LIKE 'SAS %'
            GROUP BY jenis_evaluasi
        ");
        $stmtE->execute([$kelasId, $mapelId, $taId, $semester]);
        $evaluations = $stmtE->fetchAll(\PDO::FETCH_ASSOC);

        // Urutkan PH 1, PH 2, ..., PH 10, lalu PTS/STS di akhir
        usort($evaluations, function ($a, $b) {
            $ja = strtoupper(trim($a['jenis_evaluasi']));
            $jb = strtoupper(trim($b['jenis_evaluasi']));
            $aIsPts = (strpos($ja, 'PTS') === 0 || strpos($ja, 'STS') === 0);
            $bIsPts = (strpos($jb, 'PTS') === 0 || strpos($jb, 'STS') === 0);
            if ($aIsPts !== $bIsPts) {
                return $aIsPts ? 1 : -1;
            }
            return strnatcasecmp($ja, $jb);
        });

        // Load Template Master Sumatif
        $templatePath = __DIR__ . '/../../assets/templates/rdm/template_sumatif.xlsx';
        if (!file_exists($templatePath)) {
            die("File template master RDM Sumatif tidak ditemukan di server: assets/templates/rdm/template_sumatif.xlsx");
        }

        $spreadsheet = IOFactory::load($templatePath);
        $kelasMapelText = self::formatKelasMapel($kelas['nama_kelas'], $mapel['nama_mapel']);

        $stmtD = $db->prepare("
            SELECT siswa_id, nilai
            FROM nilai_harian
            WHERE kelas_id = ? AND mapel_id = ? AND tahun_ajaran_id = ? AND semester = ? AND jenis_evaluasi = ?
        ");

        // Loop 15 Sheet (SUM 1 s/d SUM 15)
        for ($sheetIdx = 1; $sheetIdx <= 15; $sheetIdx++) {
            $sheetName = "SUM $sheetIdx";
            $sheet = $spreadsheet->getSheetByName($sheetName);
            if (!$sheet) continue;

            // Set Header Sheet
            $sheet->setCellValue('E2', $kelasMapelText);
            $sheet->setCellValue('B5', null);
            $sheet->setCellValue('C5', $kktp);

            $ev = isset($evaluations[$sheetIdx - 1]) ? $evaluations[$sheetIdx - 1] : null;
            $gradesMap = [];
            if ($ev) {
                $sheet->setCellValue('B2', "SUM $sheetIdx");
                $materiSource = !empty($ev['materi']) ? $ev['materi'] : $ev['jenis_evaluasi'];
                $sheet->setCellValue('B3', self::extractMateriOnly($materiSource, $sheetIdx));

                $stmtD->execute([$kelasId, $mapelId, $taId, $semester, $ev['jenis_evaluasi']]);
                foreach ($stmtD->fetchAll(\PDO::FETCH_ASSOC) as $d) {
                    $gradesMap[$d['siswa_id']] = $d['nilai'];
                }
            } else {
                $sheet->setCellValue('B2', null);
                $sheet->setCellValue('B3', null);
            }

            // Tulis baris siswa
            $row = 7;
            $no = 1;
            foreach ($students as $s) {
                $sheet->setCellValue("A$row", $no++);
                $sheet->setCellValueExplicit("B$row", $s['rdm_id_siswa'] ?? '', DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("C$row", $s['nis'] ?? '', DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("D$row", $s['nisn'] ?? '', DataType::TYPE_STRING);
                $sheet->setCellValue("E$row", $s['nama'] ?? '');

                $gradeVal = (isset($gradesMap[$s['id']]) && $gradesMap[$s['id']] !== '' && $gradesMap[$s['id']] !== null)
                    ? round((float)$gradesMap[$s['id']])
                    : null;
                $sheet->setCellValue("F$row", $gradeVal);
                $row++;
            }

            // Kosongkan baris sisa dari template bawaan
            $highestRow = max($sheet->getHighestRow(), 110);
            for ($clearRow = $row; $clearRow <= $highestRow; $clearRow++) {
                $sheet->setCellValue("A$clearRow", null);
                $sheet->setCellValue("B$clearRow", null);
                $sheet->setCellValue("C$clearRow", null);
                $sheet->setCellValue("D$clearRow", null);
                $sheet->setCellValue("E$clearRow", null);
                $sheet->setCellValue("F$clearRow", null);
            }
        }

        $spreadsheet->setActiveSheetIndex(0);

        $filename = "Template Nilai Sumatif-" . self::sanitizeFilename($kelasMapelText) . ".xlsx";
        self::streamDownload($spreadsheet, $filename);
    }

    /**
     * Export Nilai SAS (Sumatif Akhir Semester / PAS) ke Excel Resmi RDM
     */
    public static function exportSas()
    {
        self::checkAuth();

        $kelasId = isset($_GET['kelas_id']) ? intval($_GET['kelas_id']) : 0;
        $mapelId = isset($_GET['mapel_id']) ? intval($_GET['mapel_id']) : 0;

        if ($kelasId <= 0 || $mapelId <= 0) {
            die("Parameter kelas_id dan mapel_id wajib diisi.");
        }

        $db = Database::connect('core');
        self::ensureRdmColumn($db);

        $stmtK = $db->prepare("SELECT * FROM kelas WHERE id = ?");
        $stmtK->execute([$kelasId]);
        $kelas = $stmtK->fetch(\PDO::FETCH_ASSOC);

        $stmtM = $db->prepare("SELECT * FROM mapel WHERE id = ?");
        $stmtM->execute([$mapelId]);
        $mapel = $stmtM->fetch(\PDO::FETCH_ASSOC);

        if (!$kelas || !$mapel) {
            die("Data kelas atau mata pelajaran tidak ditemukan.");
        }

        $ta = AcademicYear::current();
        $taId = $ta ? $ta['id'] : 1;
        $semester = $ta ? $ta['semester'] : 'Ganjil';

        $stmtS = $db->prepare("SELECT id, nis, nisn, nama, rdm_id_siswa FROM siswa WHERE kelas_id = ? AND status = 'Aktif' ORDER BY nama ASC");
        $stmtS->execute([$kelasId]);
        $students = $stmtS->fetchAll(\PDO::FETCH_ASSOC);

        $templatePath = __DIR__ . '/../../assets/templates/rdm/template_sas.xlsx';
        if (!file_exists($templatePath)) {
            die("File template master RDM SAS tidak ditemukan di server: assets/templates/rdm/template_sas.xlsx");
        }

        $spreadsheet = IOFactory::load($templatePath);
        $sheet = $spreadsheet->getSheetByName('SAS 1') ?? $spreadsheet->getActiveSheet();

        $kelasMapelText = self::formatKelasMapel($kelas['nama_kelas'], $mapel['nama_mapel']);

        $sheet->setCellValue('B2', 'SAS 1');
        $sheet->setCellValue('E2', $kelasMapelText);
        $sheet->setCellValue('B3', 'Sumatif Akhir Semester (SAS)');

        // Ambil nilai PAS/SAS dari nilai_harian sekaligus
        $stmtNH = $db->prepare("
            SELECT siswa_id, nilai
            FROM nilai_harian
            WHERE kelas_id = ? AND mapel_id = ? AND tahun_ajaran_id = ? AND semester = ?
              AND (UPPER(TRIM(jenis_evaluasi)) IN ('PAS', 'SAS')
                   OR UPPER(TRIM(jenis_evaluasi)) LIKE 'PAS %'
                   OR UPPER(TRIM(jenis_evaluasi)) LIKE 'SAS %')
            ORDER BY id DESC
        ");
        $stmtNH->execute([$kelasId, $mapelId, $taId, $semester]);
        $pasMap = [];
        foreach ($stmtNH->fetchAll(\PDO::FETCH_ASSOC) as $r) {
            if (!isset($pasMap[$r['siswa_id']])) {
                $pasMap[$r['siswa_id']] = $r['nilai'];
            }
        }

        $row = 7;
        $no = 1;
        foreach ($students as $s) {
            $sheet->setCellValue("A$row", $no++);
            $sheet->setCellValueExplicit("B$row", $s['rdm_id_siswa'] ?? '', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C$row", $s['nis'] ?? '', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D$row", $s['nisn'] ?? '', DataType::TYPE_STRING);
            $sheet->setCellValue("E$row", $s['nama'] ?? '');

            $score = null;
            if (isset($pasMap[$s['id']]) && $pasMap[$s['id']] !== '' && $pasMap[$s['id']] !== null) {
                $score = round((float)$pasMap[$s['id']]);
            }

            if ($score === null) {
                try {
                    $stmtU = $db->prepare("SELECT nilai FROM ujian_nilai WHERE jenis IN ('uas', 'pas', 'sas') AND mapel = ? AND nis = ? LIMIT 1");
                    $stmtU->execute([$mapel['nama_mapel'], $s['nis']]);
                    $valU = $stmtU->fetchColumn();
                    if ($valU !== false && $valU !== null && $valU !== '') {
                        $score = round((float)$valU);
                    }
                } catch (\Exception $e) {}
            }

            if ($score === null) {
                try {
                    $stmtSN = $db->prepare("SELECT nilai_uas FROM nilai WHERE siswa_id = ? AND mapel_id = ? AND tahun_ajaran_id = ? LIMIT 1");
                    $stmtSN->execute([$s['id'], $mapelId, $taId]);
                    $valSN = $stmtSN->fetchColumn();
                    if ($valSN !== false && $valSN !== null && $valSN > 0) {
                        $score = round((float)$valSN);
                    }
                } catch (\Exception $e) {}
            }

            $sheet->setCellValue("F$row", $score !== null ? $score : null);
            $row++;
        }

        $highestRow = max($sheet->getHighestRow(), 110);
        for ($clearRow = $row; $clearRow <= $highestRow; $clearRow++) {
            $sheet->setCellValue("A$clearRow", null);
            $sheet->setCellValue("B$clearRow", null);
            $sheet->setCellValue("C$clearRow", null);
            $sheet->setCellValue("D$clearRow", null);
            $sheet->setCellValue("E$clearRow", null);
            $sheet->setCellValue("F$clearRow", null);
        }

        $filename = "Template SAS-" . self::sanitizeFilename($kelasMapelText) . ".xlsx";
        self::streamDownload($spreadsheet, $filename);
    }

    /**
     * Endpoint untuk upload & sinkronisasi token RDM siswa dari satu atau banyak file template RDM
     */
    public static function syncToken()
    {
        self::checkAuth();
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['file_rdm'])) {
            echo json_encode(['success' => false, 'message' => 'File Excel RDM tidak ditemukan.']);
            exit;
        }

        $files = [];
        if (is_array($_FILES['file_rdm']['name'])) {
            for ($i = 0; $i < count($_FILES['file_rdm']['name']); $i++) {
                if (!empty($_FILES['file_rdm']['tmp_name'][$i]) && file_exists($_FILES['file_rdm']['tmp_name'][$i])) {
                    $files[] = [
                        'name' => $_FILES['file_rdm']['name'][$i],
                        'tmp'  => $_FILES['file_rdm']['tmp_name'][$i]
                    ];
                }
            }
        } else {
            if (!empty($_FILES['file_rdm']['tmp_name']) && file_exists($_FILES['file_rdm']['tmp_name'])) {
                $files[] = [
                    'name' => $_FILES['file_rdm']['name'],
                    'tmp'  => $_FILES['file_rdm']['tmp_name']
                ];
            }
        }

        if (empty($files)) {
            echo json_encode(['success' => false, 'message' => 'Upload file gagal atau file kosong.']);
            exit;
        }

        try {
            $db = Database::connect('core');
            self::ensureRdmColumn($db);
            $totalUpdated = 0;
            $totalSkipped = 0;

            $stmtFind = $db->prepare("SELECT id FROM siswa WHERE (nis = ? AND nis != '') OR (nisn = ? AND nisn != '') LIMIT 1");
            $stmtUpd = $db->prepare("UPDATE siswa SET rdm_id_siswa = ? WHERE id = ?");

            foreach ($files as $f) {
                $spreadsheet = IOFactory::load($f['tmp']);
                $sheet = $spreadsheet->getSheetByName('SUM 1')
                    ?? $spreadsheet->getSheetByName('SAS 1')
                    ?? $spreadsheet->getActiveSheet();
                $highestRow = $sheet->getHighestRow();

                for ($r = 7; $r <= $highestRow; $r++) {
                    $idSiswa = trim((string)$sheet->getCell("B$r")->getValue());
                    $nis = trim((string)$sheet->getCell("C$r")->getValue());
                    $nisn = trim((string)$sheet->getCell("D$r")->getValue());

                    if (empty($idSiswa) || strlen($idSiswa) < 15 || (empty($nis) && empty($nisn))) {
                        continue;
                    }

                    $stmtFind->execute([$nis, $nisn]);
                    $sId = $stmtFind->fetchColumn();

                    if ($sId) {
                        $stmtUpd->execute([$idSiswa, $sId]);
                        $totalUpdated++;
                    } else {
                        $totalSkipped++;
                    }
                }
            }

            echo json_encode([
                'success' => true,
                'updated' => $totalUpdated,
                'skipped' => $totalSkipped,
                'files_count' => count($files),
                'message' => "Berhasil menyinkronkan {$totalUpdated} data token siswa dari " . count($files) . " file template RDM!"
            ]);
            exit;
        } catch (\Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            exit;
        }
    }

    /**
     * Endpoint untuk mengecek status token RDM siswa pada suatu kelas
     */
    public static function checkToken()
    {
        self::checkAuth();
        header('Content-Type: application/json');

        $kelasId = isset($_GET['kelas_id']) ? intval($_GET['kelas_id']) : 0;
        if ($kelasId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Parameter kelas_id diperlukan.']);
            exit;
        }

        $db = Database::connect('core');
        self::ensureRdmColumn($db);

        $stmt = $db->prepare("
            SELECT 
                COUNT(id) as total,
                SUM(CASE WHEN rdm_id_siswa IS NOT NULL AND rdm_id_siswa != '' THEN 1 ELSE 0 END) as with_token
            FROM siswa 
            WHERE kelas_id = ? AND status = 'Aktif'
        ");
        $stmt->execute([$kelasId]);
        $res = $stmt->fetch(\PDO::FETCH_ASSOC);

        $total = intval($res['total'] ?? 0);
        $withToken = intval($res['with_token'] ?? 0);
        $missing = $total - $withToken;

        echo json_encode([
            'success' => true,
            'kelas_id' => $kelasId,
            'total' => $total,
            'with_token' => $withToken,
            'missing' => $missing,
            'all_synced' => ($missing === 0 && $total > 0)
        ]);
        exit;
    }

    /**
     * Helper stream file Excel langsung ke browser
     */
    private static function streamDownload($spreadsheet, $filename)
    {
        if (ob_get_length()) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Cache-Control: max-age=1');
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
        header('Cache-Control: cache, must-revalidate');
        header('Pragma: public');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
