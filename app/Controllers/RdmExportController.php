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
            // VII.A (27)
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
            // VII.B (30)
            ['nis' => '260031', 'nisn' => '3132418645', 'token' => 'SWg1am5OcVJIN25iZ0JWWlczc2M2QT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260032', 'nisn' => '3137928957', 'token' => 'eVNNSksxS3ExMXoydHJJdjVmZ3NEdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260033', 'nisn' => '3144410846', 'token' => 'SklpTk9xNDV5cXpkQmZDQUcwV2twUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260035', 'nisn' => '3134248588', 'token' => 'bTBPem1FN0NqT1VjRGlJMFUzMGt3UT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260036', 'nisn' => '0133123290', 'token' => 'TngrNzFLa0FPNEJHWlBmSnBkMGhxdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260034', 'nisn' => '0148805775', 'token' => 'UzQreS95ZlBSeXAxZzl6V1R2OUlXdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260037', 'nisn' => '0132929991', 'token' => 'bXRXVmlvcm1Gc1ZKeUVmY3JWYWZ6dz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260038', 'nisn' => '0139588089', 'token' => 'bDNyZDRhV3NSa201cGRkUUM3MS96Zz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260039', 'nisn' => '3132347154', 'token' => 'bnZHSjZRY2VlQ1FPQUlCMU5ybWM0UT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260041', 'nisn' => '0135921176', 'token' => 'UkVuSXlmY0NPVTlSS2RMK2pKblhmdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260042', 'nisn' => '0138408353', 'token' => 'QU1XaTFvYWlZYVNoUzV2N3FmMGtiUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260043', 'nisn' => '3133831315', 'token' => 'Q1NPeVpWYld6UzhxUGYrVDAwM0RqZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260045', 'nisn' => '0128589978', 'token' => 'cUlOc3FCaG9VUTlNR2RMQUFKVEdoQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260046', 'nisn' => '3140633190', 'token' => 'dEk2NUVIMktKbzdpTUtjVFo5bWwwUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260047', 'nisn' => '0127533998', 'token' => 'SVllcW5NOGg0UUxKRjBzQ1hlN0xDUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260044', 'nisn' => '3145913236', 'token' => 'QjFqeDFoYUFUemYwZHZ1bE1kNDhvdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260048', 'nisn' => '3142073169', 'token' => 'V24vL0JuWnB4YlFvY3VDVURZWGhpZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260049', 'nisn' => '3133196789', 'token' => 'blRVM0RRQjhlcTVLTHM1U0svZzVrQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260050', 'nisn' => '3131663966', 'token' => 'R3NETzN6dVF5N05UeEljOFpNVlZZQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260051', 'nisn' => '3147431884', 'token' => 'Nmt6aUlPZkVCejNPUjg1emdScU9qdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260052', 'nisn' => '0136972533', 'token' => 'S2E5dnZJaVRVUTQ3NjRtV0NDMCszUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260053', 'nisn' => '3135176322', 'token' => 'c2lMWGp3Y0pWYTd4YnJtTFQ5Q1NMdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260054', 'nisn' => '3135156607', 'token' => 'RVpiWjVVL3p5NXVVZTB4NkhwZGx2UT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260055', 'nisn' => '0141622561', 'token' => 'b3NIOFQ0bGFib1pycDM3YlF4ejNadz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260056', 'nisn' => '0139612561', 'token' => 'ZkcyejRXVmd0K1FESWE3OXNTLzBoQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260057', 'nisn' => '0131074261', 'token' => 'a2pUSmFKUGxHd2RyZWJCRzZTU3NsZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260058', 'nisn' => '0131562874', 'token' => 'YUxid3gvUFBLa0svSzFpdVhnUDZ5Zz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260060', 'nisn' => '0133990748', 'token' => 'QVBCTFU3SXRkUUhFZTcxb1hYY1lVZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260061', 'nisn' => '0131561909', 'token' => 'OTQwdUN5eUZlSC9OZUgyTEJvSWV2QT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260059', 'nisn' => '3138721594', 'token' => 'SXBmTjJIcXQ1cWxRMlVJdEVRR29qQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            // VII.C (28)
            ['nis' => '260062', 'nisn' => '0127254296', 'token' => 'K3V2N1M1eWRQSkdiMThhL0lIdVpRUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260063', 'nisn' => '0137489854', 'token' => 'Mk1hQ21HcGs3bkhoeVZ5eEo5MG83QT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260064', 'nisn' => '3130117581', 'token' => 'd3ZOMGtZL3hLaVZ0Wk1tTGtqbDlVZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260065', 'nisn' => '3142026217', 'token' => 'Z3pZMldzdW9xM1h6UmdDZ1ZIMGpLQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260066', 'nisn' => '3141548946', 'token' => 'bDZkOEVjZlRTZWtmMHc2R2xFMFBidz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260067', 'nisn' => '0132635797', 'token' => 'SWlkN0plUXNUVmE2ZUpBWjM5Z0x3Zz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260068', 'nisn' => '3139490645', 'token' => 'OHNLQXJyZ3BEMDhPeDA0OXMrQmp4QT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260069', 'nisn' => '3132552273', 'token' => 'M0U1dy8zRUxPdXlqUC9sYS8xYy9oQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260070', 'nisn' => '3153009679', 'token' => 'bHdpMDMwd0hTUDhTRVlDOUdsTHVmZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260071', 'nisn' => '3138561677', 'token' => 'L3RPUXFBdllBQUUxWW9rRVBJWEo5UT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260073', 'nisn' => '0142823255', 'token' => 'TGlhWVE1QUFxcG1LcVYzQXNzRnF3Zz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260072', 'nisn' => '0148903191', 'token' => 'ZE9QbVJ6aVc4WVJTcXM1VDNUV1ZSZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260074', 'nisn' => '0133517184', 'token' => 'RW1JT29qdzBIWTRhK242clpCdzBIdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260075', 'nisn' => '3145449598', 'token' => 'L3k3bGszdllGVjFHeEpUMGw0eVNkQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260076', 'nisn' => '3131637002', 'token' => 'TWYrdXppdVQyZFRSanFxS3dlMVliUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260078', 'nisn' => '0138454887', 'token' => 'Wm5MNFA4QzErSGtOTTBCd3R3bUVmdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260077', 'nisn' => '0135200115', 'token' => 'VTN1REtnc2duOXVwL3JoVzFTWmRjdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260080', 'nisn' => '3135367617', 'token' => 'TEtUVzJGdEFlT0FhRnZReEsvajFtQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260081', 'nisn' => '0132572799', 'token' => 'YnoxRzR6ZGtYaWVxUVVyM1BtUG1Odz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260082', 'nisn' => '0137527530', 'token' => 'R0JnUEpjRzJ0KyttcVZRbkxIUm9xdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260083', 'nisn' => '3142211984', 'token' => 'ZkVEYnY5ZWJpQTJxQzN1K0NieVhYUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260084', 'nisn' => '0146569318', 'token' => 'c3ZYTXJxNXZFRXNWb0VSTG1JcTJQdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260085', 'nisn' => '3134609356', 'token' => 'TVFIU0NPVC9EVFBZU1hvODdpMExFUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260086', 'nisn' => '0144954184', 'token' => 'ei9FWWVVK2lBb0VYVURtK2FkTTlzQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260087', 'nisn' => '3128308531', 'token' => 'VVc4Mzg2ZlNCLzBGM0pZMGJydVdFQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260088', 'nisn' => '3149404644', 'token' => 'T2dPRUl6N2taTDc4T1ViT2RkSjFTdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260089', 'nisn' => '0133489889', 'token' => 'bEdWU0FkMHFaWnZVMU5TSE1BYWdlZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260090', 'nisn' => '0133102233', 'token' => 'UDBMWkk2SCs3dVR0c2tEbDloV3NhQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            // VII.D (28)
            ['nis' => '260092', 'nisn' => '0137326697', 'token' => 'VWpreXlyc00vQlJpeHcxYlNKUVN3dz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260093', 'nisn' => '0133427499', 'token' => 'M3gyT2NsRFRLU1M5YjdVTkxNSEU0Zz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260094', 'nisn' => '0133935670', 'token' => 'Mi9QUGFKZFQ5dG5lT21hbkpJdnJVdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260095', 'nisn' => '3135642014', 'token' => 'UU9MQjVzTUhEUjZPQm4vZmtIMnZoQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260096', 'nisn' => '0133854787', 'token' => 'Ni85ZmU0RVhPek5lNGUySE1QZHJ3dz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260091', 'nisn' => '0136886853', 'token' => 'L2JQNC9LYVJVSXl2MjlhOGZDR2NuZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260097', 'nisn' => '3138513560', 'token' => 'U1JSUDRGYkJ5ckw0TDM3ZXRWRWlKQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260098', 'nisn' => '3135912500', 'token' => 'TWhhbzNMa1dFV2RXaVlTaCtzM0R6dz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260099', 'nisn' => '3147951072', 'token' => 'Y3VjOUhRdHQrVmFiWUc4cTJYRDVnQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260100', 'nisn' => '0133030669', 'token' => 'Wml2bXdjenZ1NjNVVS81eXFjck1BZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260101', 'nisn' => '3130934356', 'token' => 'eWFlMURxd1hZRUdVM0w0Rmc3UTFSdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260102', 'nisn' => '3143203967', 'token' => 'dDRnVmF2TGF4TiswRk95d1B0U3JQUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260103', 'nisn' => '3130459957', 'token' => 'Q0t1NHJYU1hFcFh0Qk5odjRsclJUQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260104', 'nisn' => '0143498360', 'token' => 'YkkvYnArT1JTNTU5aFREM3NKYUZKUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260105', 'nisn' => '3127924744', 'token' => 'TkVpU1pjNkp0R0xxVGl4YUk0L3FIdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260108', 'nisn' => '0132704570', 'token' => 'THliMCtCZjJCd1g2RXErcGhERTlKQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260109', 'nisn' => '3135161426', 'token' => 'bnVIam9VOVZkQ0VFNW42Y29pcktiZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260106', 'nisn' => '0143727743', 'token' => 'eEJaRmNtRjc3YkhtcTJ4TjdZendRUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260107', 'nisn' => '3134169047', 'token' => 'Y2F3bmI1NjREUmJNZGd6YlhLU3VmZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260110', 'nisn' => '3139153665', 'token' => 'eEk1M1NmTGtZalRaYWhyWko1SkJMQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260111', 'nisn' => '3137584485', 'token' => 'STJHS3hRZ2Z4Q2txeG5zQWJwMjR1Zz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260112', 'nisn' => '0148528433', 'token' => 'SFB0U1ZJaHdrUVl5a1YvVndqVXBOUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260113', 'nisn' => '0142402915', 'token' => 'VkdLVERiTjRCWm9XSXQ0R3R0QWliZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260114', 'nisn' => '0134444553', 'token' => 'dEp6UnZ1R2tWb1lGZm9GdDZwSURpQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260116', 'nisn' => '0135633823', 'token' => 'clFSTXhWUWtHTmhKYTJaVlRWSk9zdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260117', 'nisn' => '0134800956', 'token' => 'Rm9wYkhXTWpRc25TMDU5ZnBXOW15dz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260118', 'nisn' => '3131306205', 'token' => 'bnBvTXFFZU91b09nd3hNd0kyMk5jZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260119', 'nisn' => '0148585569', 'token' => 'dlZnZVQyd3dBY3pBMFhLMjUxai9ndz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            // VIII.A (25)
            ['nis' => '250001', 'nisn' => '3124426259', 'token' => 'TTRMbXhLWldneUoyYVhybkw1bFQwZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250003', 'nisn' => '3121593251', 'token' => 'aWlzNno2TFhQb3BGS0Z2dFNoWW5adz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250004', 'nisn' => '3127715144', 'token' => 'WFlJRHBINVpXbzRRZWNuaHhPQnBSQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250009', 'nisn' => '0126238731', 'token' => 'KzlIUHlUeG1NWDcwMWl2NFlyNnc4Zz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250005', 'nisn' => '3133111359', 'token' => 'TnM2ZjJVYnl0aW50dmtFc3J4M29xUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250008', 'nisn' => '3123971162', 'token' => 'cnUzWllSQ3RNaU93eXIwRGRUR3lYUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250010', 'nisn' => '0135945369', 'token' => 'VXVrRDg0K1JvYU8wVzhnVGMxL3M5dz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250011', 'nisn' => '3134071191', 'token' => 'VU92MUVTblV2c3pVd0M0UnZabHZ6UT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250012', 'nisn' => '0121416891', 'token' => 'MS9OQjZQUXpvSm1IaG5zWWpsNXFLQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250015', 'nisn' => '3137832830', 'token' => 'bXIvL1F6cGxlV0IvVWhvY1BhV01kdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250016', 'nisn' => '0121035887', 'token' => 'MXltRFN4RDc0NzBjeCtCZjRFb0dyZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250017', 'nisn' => '0134929355', 'token' => 'QnZwdytrMm9NM25XdzRWVVdHaHpDQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250019', 'nisn' => '3121900390', 'token' => 'UkRoaDRONlgzOHJpSXVpak9LbEJPZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250022', 'nisn' => '0125007145', 'token' => 'dm1pNTJLR3NJdVZuSHJuTVY3Z0Rwdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250021', 'nisn' => '0136643699', 'token' => 'VjhSUWJVbkp1WmNVc3ZjNkdUaHZ2QT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250034', 'nisn' => '3127370029', 'token' => 'cUowU2RrOHo1VGEwU25QVit0eDkxUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250023', 'nisn' => '3124799142', 'token' => 'UDVyQTRQN0EyZXZJbnVrVlRxYnI1dz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260124', 'nisn' => '3117418380', 'token' => 'SGNtT3QyTkgvYVBMTFhVM1lLWm53Zz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250025', 'nisn' => '3130911976', 'token' => 'YlBSV0pIU2NNUWZrNi9jV2Y3VDdxQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250027', 'nisn' => '3124455647', 'token' => 'dlVIRlRTSXFWejQyTGRPSFFOMXhaQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250029', 'nisn' => '0125603979', 'token' => 'TmE1Z3R6bHdJcVA1MlEvZk5KcnMzQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250028', 'nisn' => '0137482172', 'token' => 'anFwOWxzOHUycURLWWRTRkJxeGdqZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250030', 'nisn' => '0124863856', 'token' => 'ZkJ5d1dIV3ZoTU1VMW14cWorTXIvdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250031', 'nisn' => '3122883978', 'token' => 'TUlLZTJ1RVVLczd6NWwrdWhJaHZudz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250032', 'nisn' => '3123970091', 'token' => 'cEF6SzE4QitVMTRGdnpoWEJsR3BtZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            // VIII.B (30)
            ['nis' => '250062', 'nisn' => '3129420532', 'token' => 'bnlub05HUkpDRk1FcXpyQkJNNitCQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250036', 'nisn' => '3135851885', 'token' => 'em9sNDVxd1REbGREbjUrVFZiQW14dz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250037', 'nisn' => '3133643938', 'token' => 'VUJ1UlZRNTFSOWNpMFNBMG5IVkJGdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250038', 'nisn' => '0127997202', 'token' => 'WEtVMGIvL2plL1l2Tm1zUnczZmZCQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250035', 'nisn' => '3135258069', 'token' => 'ZG5TYm5Pc2ZXRDNkcWRjTVpXMUt2dz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260122', 'nisn' => '3131854745', 'token' => 'NGtZNzZHZGpzRGNJcjROeUdxNHY5UT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250039', 'nisn' => '0127052759', 'token' => 'WW85eE9jcUJKWWk3TWhkenlRMXE2QT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250040', 'nisn' => '3134049040', 'token' => 'OFUrWHF6RVN0WHRVRitmL2k2THRHQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250066', 'nisn' => '3139117360', 'token' => 'TmJGd1hIS3JVM1dpR3RmVVlHN1dQUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250041', 'nisn' => '0119512036', 'token' => 'aThhZVJMQmhaUWJ6MmdYU1piWWEvQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250042', 'nisn' => '3128049770', 'token' => 'WGV0NFgzcjA3enR5ZE5KcDh4QU1Qdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250043', 'nisn' => '3129628025', 'token' => 'eDhKMUNIWDNxa3h3UzBra2RTZE9wQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250046', 'nisn' => '0113353475', 'token' => 'VlB5SHRYSmNMY2c4eHJmdUlUQmh6Zz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260123', 'nisn' => '3120749695', 'token' => 'bWp4VGhSc2w0NUhlMXpyc3QrNytYdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250047', 'nisn' => '3126298091', 'token' => 'UnEzZ3NSR3pLRkRvRzFxcm1DUzBvZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250048', 'nisn' => '0132125960', 'token' => 'dFZETGpOdUUxZkJNRnM5ZG1jbi9wdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250049', 'nisn' => '3132378076', 'token' => 'S0tXMWpCU0dwS1pzT3JQSGZFU0VWUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250060', 'nisn' => '0129713925', 'token' => 'NmR2bHI1b0xSQXZXaldVa3Y4ZVlXQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250102', 'nisn' => '0125669052', 'token' => 'c3Jxc25ET3FMOWdSQWdBdlg0NE5xdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250063', 'nisn' => '3121184762', 'token' => 'NUtYNDJzclh1bmh3RXVmUGpHd0tVdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250051', 'nisn' => '0124775264', 'token' => 'a3UxalkwSUtsLzBhOFE1QlpxbVR2Zz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '191924', 'nisn' => '3121600586', 'token' => 'U1lZNjVrQ3pGNmJIQTQvYUtFdU00QT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250050', 'nisn' => '0132946970', 'token' => 'dmlRcGxzcUhFd3FrTmIzSzNWREtPQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250053', 'nisn' => '3139313764', 'token' => 'RDJmMjZjTjhpR1hoWHJYSHY5aXdrZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250054', 'nisn' => '3119266459', 'token' => 'ZHlCU3B0VmllU0xncFF3cTQ2SVNpQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250055', 'nisn' => '3125231480', 'token' => 'eW9hWWtwZy9jMi9iQUU5RmR5UXZGUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250061', 'nisn' => '3131931960', 'token' => 'em1oeGp3WTRHR0d5bmtwY1NwOWtHUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '190381', 'nisn' => '3136947001', 'token' => 'UzlGR3ZIQ1EvZU5qc0dGaFBMMngrdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250057', 'nisn' => '0125850134', 'token' => 'VS9Pc2dIS2xHNm0wSVcvWTB6Sm0vUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250065', 'nisn' => '3128819443', 'token' => 'aUFvYTVjaWw2MDVRUjVUeW4rTlBvdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            // VIII.C (29)
            ['nis' => '260120', 'nisn' => '0114446736', 'token' => 'V3FKWnNIWm13RG1WNW1iOTdFOEY1UT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250067', 'nisn' => '0129193657', 'token' => 'K1JOeXYxRHFzN1hIaHN1YlN5ZjluUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250068', 'nisn' => '3127400932', 'token' => 'SXVRM3hscDVpYzVYdXRhV3FNNS9UZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250069', 'nisn' => '3136358806', 'token' => 'Nld0RFUvYlFhQ1lwOEdLdzZCNG12Zz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250071', 'nisn' => '3132125949', 'token' => 'Z1N0TXVPSjQvN1JjV0NXaFNJb3hyZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250072', 'nisn' => '3139894128', 'token' => 'dXhPazdJV3NQODhQMnVkZFFUQmdjQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250073', 'nisn' => '3133175822', 'token' => 'TWJDSVh1VHkyNVhzNml2a1N1SDRIdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250074', 'nisn' => '3124864596', 'token' => 'dkNna0pTY3JKVWtxVkhYQituUmc5dz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250075', 'nisn' => '3135659489', 'token' => 'Yk1JRVZ0bVdPZytHa3JBR2JFTG82dz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250077', 'nisn' => '0117818604', 'token' => 'RElJSFF5c2hwbEpjNDF5b0J6UlQ4UT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250078', 'nisn' => '3121648268', 'token' => 'TncxcTBraVFxYU1wdGhzb3FjaFluUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250079', 'nisn' => '3133934576', 'token' => 'VWUyWDluSG1JdzRhckpUOUd0WXI1UT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250080', 'nisn' => '3123107052', 'token' => 'NnZtYmcrZW1pZDZTVDZQNFBnNHNhdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250081', 'nisn' => '3124934280', 'token' => 'Tjc2d2ZOcW9lZXIyZ1VHek1uaUtnUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250082', 'nisn' => '0125781999', 'token' => 'ZGtsSWJwcjVJYmtldHBOR1FVS1dUUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250083', 'nisn' => '3135523142', 'token' => 'SkQzaEkyTDRzdmU3dHFNdVkvc2NkZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250084', 'nisn' => '3124241088', 'token' => 'ZDZIOFZqZjNzTDJ2NzVuUFpHWGc0QT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250085', 'nisn' => '0123081429', 'token' => 'ckRad1N2c3VXSEo0Y1pDWXJSTWdIdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250086', 'nisn' => '3129580150', 'token' => 'dXhkTjliZ0F0aW0wRWZ1Ukk1VjluQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '244025', 'nisn' => '0128834880', 'token' => 'TXQ1Mm9MaVhKZTRLR1ErendSdHZOZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250088', 'nisn' => '0104366551', 'token' => 'RmpKRklWSFVRakQ3cG1Eczh6ajBKZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250089', 'nisn' => '0129972431', 'token' => 'VG1Nd05IMTF1bUZVakllYnZ0c1M1Zz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250052', 'nisn' => '3132539445', 'token' => 'ZUxvbFZqZDRPQU1NUE0vWElqYVZtQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250091', 'nisn' => '3136564555', 'token' => 'UEFTRGtRMEpzZnRvR0ExMWFZcnBSdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250093', 'nisn' => '0128766775', 'token' => 'YWVCWnhKYUh5b2swd0NmdWV1OU5zdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250094', 'nisn' => '3122268770', 'token' => 'YVVGTjk3MTM3K2N1dis3Wi9zd1l2Zz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250096', 'nisn' => '0126341819', 'token' => 'YXdydERoQXNoL2pkSUtHVVZrV0dXUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '260121', 'nisn' => '0138060916', 'token' => 'WEQrazdDZUprMkU4cDhSVGE1bEw1dz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250097', 'nisn' => '3135929264', 'token' => 'MUtyMzZuSWtFNy9DUDBGZUJNK1BnZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            // IX.A (33)
            ['nis' => '240001', 'nisn' => '3114694740', 'token' => 'bHFoaWU3aEVrTHJGdVdHL21kY0lXQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240002', 'nisn' => '3127345252', 'token' => 'ZjY3WTRUQVN2ekg3d0N4M21oK2lTQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240003', 'nisn' => '0125275392', 'token' => 'SHlQUEVJdTdUQWk4bnllMDBXY0NJZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240004', 'nisn' => '0124466350', 'token' => 'QzNxcmNqd1NOMUovTkZuWklOb1ZKZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240005', 'nisn' => '3113462843', 'token' => 'VGFvNzVVTnBBcjJSOGQ5SmFFLzgwdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240006', 'nisn' => '0116844644', 'token' => 'aEZCTVdKZWE5MCtCV2RmU3pnVi92UT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240007', 'nisn' => '0116526995', 'token' => 'NUlHMkxha2tCcCtxVEJVcXY2VUFZUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240008', 'nisn' => '3129667786', 'token' => 'RGhMUWcwYTlUZEVERzdaTTdOeHovUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240009', 'nisn' => '0119977878', 'token' => 'eHdXSEF4UHFPQkFMM3lFT2xVU0NGdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240010', 'nisn' => '0113510625', 'token' => 'R0F5S2pFWWJWR09Bemc0RHZjMlAzdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240012', 'nisn' => '0116331478', 'token' => 'OGN2anRaSnVjeVZub2g5anRKdUVzQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240013', 'nisn' => '3129180194', 'token' => 'OG53S0hWaWE3U0RYR3VzSERGbkFldz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240014', 'nisn' => '0127637951', 'token' => 'NnRZbGMzbWtEc2NoZUIvTlFrODNKZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240016', 'nisn' => '0114004402', 'token' => 'cXNuRXFoU01lUlBPYkZlWXpWdDFpdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240017', 'nisn' => '0118948862', 'token' => 'MXhOL3lBcTBaVnRSM3piZ3k5SXBqZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240020', 'nisn' => '0116098960', 'token' => 'UHFxdjlueFlUdWszd2tzdHBZM3NlUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240021', 'nisn' => '0129129224', 'token' => 'ZFdxV2Y1QldqZisvTXhTQURyNjJWZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240022', 'nisn' => '3115808125', 'token' => 'RWMxZ1pTc0hUek1CQjdseDNEMGxrZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240023', 'nisn' => '0124947794', 'token' => 'VU9DUUZWc1Z0aGFPN2RPeDZKcC9VQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240024', 'nisn' => '0128799654', 'token' => 'YVRPZVNDYVJsWU9XcFJDc2daaGYvUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240026', 'nisn' => '0128883193', 'token' => 'Z1lYeGRCRUxpQVd6ckRuODVmNlp4QT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240028', 'nisn' => '3110223920', 'token' => 'MUhCZ3hzenJiNjMyWVUyR2pXK0lhQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240029', 'nisn' => '3125070253', 'token' => 'VThSWDJONjVOQWFZSkRVOHB1cDh1Zz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240030', 'nisn' => '0117165463', 'token' => 'TktPWXZoSXBGVXJ5d3ZWc0xmMThuQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240031', 'nisn' => '0119471189', 'token' => 'TVZsTTk2eUJTaVhZREZxM2dvVGh2UT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240032', 'nisn' => '0111783394', 'token' => 'YWRPTjdiZDFtaVBpSWx4d2o0Qm4wQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240033', 'nisn' => '0117703947', 'token' => 'NllYUzVQeG5hcWthTzVWMXZwbkQvZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240034', 'nisn' => '0128535755', 'token' => 'Yk92bmhsQmx4TDJGdThKWmFkZFFMUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240035', 'nisn' => '0111081874', 'token' => 'Mm5zaGRuNFIrSU94MnVyckE0cXlyQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240036', 'nisn' => '3119161217', 'token' => 'dFZFS1JwTUFCZ2NEUmtzN0FPbFpNZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240037', 'nisn' => '0129101665', 'token' => 'U2t5b3ArODg3YmdaL09SWUFTYU5nUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240038', 'nisn' => '0128081598', 'token' => 'Y25rQlNBU1NIZHNFdklQeDhKdzVoUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240040', 'nisn' => '0129040594', 'token' => 'V2IyZkhzQzJ3OE9zNlhSbmdSYS9rZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            // IX.B (28)
            ['nis' => '240041', 'nisn' => '0127423942', 'token' => 'SmFKUmNZNzdTUGErSFpRWFR3SW91dz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240042', 'nisn' => '0127224251', 'token' => 'cG1MNjdDTldveUx0RzJQNmx1UzhVZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250104', 'nisn' => '3118400880', 'token' => 'MW5vMnNzZzRPeG14b2QwaHUyR2Radz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240045', 'nisn' => '0126087675', 'token' => 'd2FhVWJOcUlSSzdWSENyWnYzbENvZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240046', 'nisn' => '3114892099', 'token' => 'elgwaTVDclVXQTU0d29GTnBxUWN6Zz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240047', 'nisn' => '3129680203', 'token' => 'N0dlRUc0SEdBa2Rtaks0MW0vdUZGUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240049', 'nisn' => '0125665608', 'token' => 'NGozSXFDN3dZSERxM3JEV0dFb25GZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240051', 'nisn' => '0113275684', 'token' => 'd3VraW9GYjRPTG9lOFJuVit1ekxhZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240052', 'nisn' => '0122095956', 'token' => 'SEpEM3B5clJvRU40eXFSUDlEZFp1Zz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240054', 'nisn' => '0116496882', 'token' => 'YXFOQ1gwL00wNllVbVUrWUpZREtVdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240056', 'nisn' => '0112226736', 'token' => 'R3p2aTRyZk0yaHo4aHJRVzNiV0k0QT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240057', 'nisn' => '3129280918', 'token' => 'cjMzUzNnQkYwWHo4WkVaTVoyUTJydz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240058', 'nisn' => '0117315348', 'token' => 'YnY4aXV0ZW8waTRPSGpIUDFpNnJlUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240060', 'nisn' => '3129226418', 'token' => 'RXVHV3pWNXFiVXpxQjJ3ZHdVSUNmQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240061', 'nisn' => '0124173552', 'token' => 'bmtDTSsySzVydlRqU3ZHYTNMczlkUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240062', 'nisn' => '0116133425', 'token' => 'UCtFK29IZG9KSkkwb3NoampOUDhvUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240066', 'nisn' => '0115801468', 'token' => 'TE9TcVU3ZDdJOHZIdW9adEp6UnFVdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240064', 'nisn' => '0118536561', 'token' => 'Ym1mcG11Z2l6c0FETHdPL013Yk9pUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240063', 'nisn' => '0118854380', 'token' => 'S1h1ZWc3MFVvMkFsR1RHcWpoaWtjdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240068', 'nisn' => '3128503345', 'token' => 'YlE3M0dMaitCNWhQb1pUQ2V0c1FUdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240070', 'nisn' => '0114794690', 'token' => 'a1dEcmFBMkwyZXB3Z2NQT1NsWWlqQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240071', 'nisn' => '0116894187', 'token' => 'NkQwMnBVVGl2SThJRFR1SFptV1JIUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240072', 'nisn' => '0121763021', 'token' => 'UmxPV0JCVU5wK1FEYW9qRm43eXhlQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240074', 'nisn' => '0111204160', 'token' => 'dVBaTVBiOTBPdVF5MjBQUDI5UTdPUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240075', 'nisn' => '0118031423', 'token' => 'YzcrOGJCY2FiOHJOUjhoVDAvcG1Pdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240076', 'nisn' => '0124035959', 'token' => 'aVAyZzZzTHgwVWUzbUNVNjZ2SkdOUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240078', 'nisn' => '0128115590', 'token' => 'eXluL3lJTk9aZlRWK1MrTUVURW9WQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240077', 'nisn' => '0124704850', 'token' => 'eVVwTWZjOFZ2ektLM0RLeGtlUDBOdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            // IX.C (26)
            ['nis' => '240080', 'nisn' => '0123807390', 'token' => 'Z1kwNG9UWEo4c1VPWjJrVFpwNFFUQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240081', 'nisn' => '0137236670', 'token' => 'Q2VpOXVESm9SekpIR3poOTVWZ2hZdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240083', 'nisn' => '3122778787', 'token' => 'ZGJvcnp3RlMzOHZZVVhUV01RRnhEQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240084', 'nisn' => '0129897282', 'token' => 'S01tYmdwN1cwMXB0Sm4vU1RTcVBCdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240086', 'nisn' => '0121988733', 'token' => 'd2RLUWpWN2d1QjI0a2dsSW5yZVdvQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240088', 'nisn' => '0116412006', 'token' => 'SmFlbVhHRTJnaU00eFp2bmhqK3oxdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240089', 'nisn' => '0129579974', 'token' => 'V3Z6KzZKK3h6ajRwbHN4Z3hhMTBRUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240090', 'nisn' => '0117133350', 'token' => 'UkZYckp2OXQrcEJucEtsMmF4UEwwdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '250101', 'nisn' => '0116715904', 'token' => 'TU9RVmdpamRieGNleHJ3V3h2SWxPUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240091', 'nisn' => '0128449318', 'token' => 'ZEJlbXVDd0RjcWJia1NESmtwYkcxZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240093', 'nisn' => '0113375528', 'token' => 'T3kvK2JrRWlaMStOa2xzc0VUdTE0UT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240094', 'nisn' => '3129466429', 'token' => 'MDlobTUwNGNqZFBZM1JxSStOdVcrZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240095', 'nisn' => '0127850862', 'token' => 'RnFQK2NVUkFHWUg3ZU91MkgyUWtuUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240096', 'nisn' => '0113895381', 'token' => 'YWE5bXprY0lJNmNDVVMyWlpYNGhXdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240098', 'nisn' => '0112164073', 'token' => 'aVc4Ri9nSlRoeVhycmdtckl2ZEhnZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240100', 'nisn' => '0119647512', 'token' => 'bTJ6dmJCQUl0RWU0VGNmcTRxRnY5dz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240101', 'nisn' => '0129947564', 'token' => 'Yk1wUjhxUHVRWnlkYzI1MWh6d3NmUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240103', 'nisn' => '0113653800', 'token' => 'WjFBUEkrdHFBbjZJejhJcVNNdVI1UT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240104', 'nisn' => '3111861235', 'token' => 'b0N5QUgxRWpIK3g0Rjg5SCtsU1JTZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240105', 'nisn' => '0113946623', 'token' => 'Q2dNS0JuY3FSeW5GNTZuZHY5K2svZz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240106', 'nisn' => '0116428715', 'token' => 'bU5jRzFSKytXZGpHTDJ2eTYrb3Jjdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240108', 'nisn' => '0117330164', 'token' => 'QnpjT2pMWFFlTnJQSTdYV0FPeE4rdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240110', 'nisn' => '0124344946', 'token' => 'NEVLUGI5M2Z1UzlMa2NJcExEYWdZUT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240112', 'nisn' => '0123826301', 'token' => 'cUp1Y1d3K3FKZmlsRkNLOUt6enFEQT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240113', 'nisn' => '0113479955', 'token' => 'NHBKSmlJeVJ6UVBLQk0rbjdOYVl0UT09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
            ['nis' => '240114', 'nisn' => '0129949764', 'token' => 'MEZiQXgvZmNRS0daQ2VhVVdpM1Fhdz09OmJUUmtjalJ6TkdoaU1YTTBaREJ1T1E9PQ'],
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
