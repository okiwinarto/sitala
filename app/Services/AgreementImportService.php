<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Agreement;
use App\Models\AgreementStageLog;
use App\Models\Department;
use App\Models\Partner;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AgreementImportService
{
    /**
     * Header standar kolom spreadsheet impor data MoU eksisting.
     */
    public static function headers(): array
    {
        return [
            'no' => 'No',
            'partner_name' => 'Nama Mitra',
            'partner_category' => 'Kategori Mitra',
            'department_code' => 'Kode Unit Pengusung',
            'title' => 'Judul Kerja Sama',
            'official_no' => 'Nomor Resmi MoU RSD Sidawangi',
            'partner_official_no' => 'Nomor Resmi MoU Mitra (Opsional)',
            'start_date' => 'Tanggal Mulai (YYYY-MM-DD)',
            'end_date' => 'Tanggal Berakhir (YYYY-MM-DD)',
            'planned_duration_months' => 'Durasi (Bulan)',
            'is_auto_renewal' => 'Auto Renewal (YA/TIDAK)',
            'notice_period_days' => 'Masa Sanggah Hari',
            'scope' => 'Ruang Lingkup Ringkas',
        ];
    }

    /**
     * Unduh Template Excel (.xlsx) dengan tata letak resmi dan petunjuk pengisian.
     */
    public static function downloadExcelTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Impor MoU');

        $headers = array_values(self::headers());
        $colLetter = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($colLetter . '1', $h);
            $colLetter++;
        }

        // Baris Contoh 1
        $exampleRow = [
            1,
            'Fakultas Kedokteran Universitas Swadaya Gunung Jati',
            'pendidikan',
            'DIKLAT',
            'Kerja Sama Penyelenggaraan Stase Kepaniteraan Klinik Mahasiswa Kedokteran',
            '045/MoU/RSUD-UGJ/2024',
            'UGJ/FK/MOU/01/2024',
            '2024-01-01',
            '2026-01-01',
            24,
            'YA',
            30,
            'Stase kepaniteraan klinik dokter muda Fakultas Kedokteran di RSD Sidawangi',
        ];

        $colLetter = 'A';
        foreach ($exampleRow as $val) {
            $sheet->setCellValue($colLetter . '2', $val);
            $colLetter++;
        }

        // Baris Contoh 2
        $exampleRow2 = [
            2,
            'PT Kimia Farma Trading & Distribution',
            'vendor',
            'FARMASI',
            'Pengadaan Perbekalan Farmasi dan Bahan Medis Habis Pakai (BMHP) 2025',
            '118/PKS/RSUD-KF/2025',
            'KF/TD/2025/089',
            '2025-03-01',
            '2026-02-28',
            12,
            'TIDAK',
            30,
            'Suplai obat-obatan dan logistik BMHP farmasi RSD Sidawangi',
        ];

        $colLetter = 'A';
        foreach ($exampleRow2 as $val) {
            $sheet->setCellValue($colLetter . '3', $val);
            $colLetter++;
        }

        // Styling Header (Teal RSD Sidawangi)
        $lastCol = chr(ord('A') + count($headers) - 1);
        $headerRange = "A1:{$lastCol}1";

        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0F766E'], // Teal 700
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(28);

        // Auto width
        for ($col = 'A'; $col <= $lastCol; $col++) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'Template_Impor_MoU_RSD_Sidawangi.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Parse berkas yang diunggah (Excel atau CSV) dan validasi setiap barisnya.
     */
    public static function parseAndValidate(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $rows = [];

        if (in_array($extension, ['xlsx', 'xls'])) {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            // $calculateFormulas = false untuk mencegah evaluasi formula berbahaya dari berkas unggahan
            $data = $sheet->toArray(null, false, true, false);

            if (count($data) <= 1) {
                throw new Exception('File Excel kosong atau hanya berisi baris header.');
            }

            // Hapus baris header
            array_shift($data);
            $rows = $data;
        } elseif ($extension === 'csv' || $extension === 'txt') {
            $handle = fopen($file->getRealPath(), 'r');
            if ($handle === false) {
                throw new Exception('Gagal membaca berkas CSV.');
            }

            $firstRawLine = fgets($handle);
            $delimiter = ($firstRawLine !== false && substr_count($firstRawLine, ';') > substr_count($firstRawLine, ','))
                ? ';'
                : ',';
            rewind($handle);

            $firstLine = true;
            while (($data = fgetcsv($handle, 4096, $delimiter)) !== false) {
                if ($firstLine) {
                    $firstLine = false;
                    continue; // Skip header
                }

                if (empty(array_filter($data))) {
                    continue;
                }

                $rows[] = $data;
            }
            fclose($handle);
        } else {
            throw new Exception('Format berkas tidak didukung. Harap unggah berkas .xlsx, .xls, atau .csv.');
        }

        $existingOfficialNos = Agreement::withTrashed()
            ->whereNotNull('official_no')
            ->pluck('official_no')
            ->map(fn ($no) => mb_strtolower(trim((string) $no)))
            ->flip()
            ->all();
        $seenOfficialNos = [];

        $validRows = [];
        $invalidRows = [];

        foreach ($rows as $index => $row) {
            $rowNum = $index + 2; // Mengingat baris 1 adalah header

            // Bersihkan whitespace
            $cleanRow = array_map(function ($val) {
                return is_string($val) ? trim($val) : $val;
            }, $row);

            $isLegacy = count($cleanRow) <= 12 && (!empty($cleanRow[6]) && preg_match('/^\d{4}/', (string)$cleanRow[6]));

            $partnerName = $cleanRow[1] ?? null;
            $partnerCat = self::normalizePartnerCategory($cleanRow[2] ?? null, $cleanRow[1] ?? null);
            $deptCode = $cleanRow[3] ?? null;
            $title = $cleanRow[4] ?? null;
            $officialNo = $cleanRow[5] ?? null;

            if ($isLegacy) {
                $partnerOfficialNo = null;
                $startDateRaw = $cleanRow[6] ?? null;
                $endDateRaw = $cleanRow[7] ?? null;
                $duration = (int) ($cleanRow[8] ?? 12);
                $autoRenewalRaw = strtoupper($cleanRow[9] ?? 'TIDAK');
                $noticePeriod = (int) ($cleanRow[10] ?? 30);
                $scope = $cleanRow[11] ?? null;
            } else {
                $partnerOfficialNo = $cleanRow[6] ?? null;
                $startDateRaw = $cleanRow[7] ?? null;
                $endDateRaw = $cleanRow[8] ?? null;
                $duration = (int) ($cleanRow[9] ?? 12);
                $autoRenewalRaw = strtoupper($cleanRow[10] ?? 'TIDAK');
                $noticePeriod = (int) ($cleanRow[11] ?? 30);
                $scope = $cleanRow[12] ?? null;
            }

            // Validasi Field Wajib
            $errors = [];
            if (empty($partnerName)) {
                $errors[] = 'Nama Mitra tidak boleh kosong.';
            }
            if (empty($deptCode)) {
                $errors[] = 'Kode Unit Pengusung tidak boleh kosong.';
            }
            if (empty($title)) {
                $errors[] = 'Judul Kerja Sama tidak boleh kosong.';
            }
            if (empty($officialNo)) {
                $errors[] = 'Nomor Resmi MoU RSD Sidawangi tidak boleh kosong.';
            } else {
                $normalizedOfficialNo = mb_strtolower(trim((string) $officialNo));
                if (isset($existingOfficialNos[$normalizedOfficialNo])) {
                    $errors[] = "Nomor Resmi MoU '{$officialNo}' sudah terdaftar di sistem.";
                } elseif (isset($seenOfficialNos[$normalizedOfficialNo])) {
                    $errors[] = "Nomor Resmi MoU '{$officialNo}' duplikat di dalam berkas impor.";
                } else {
                    $seenOfficialNos[$normalizedOfficialNo] = true;
                }
            }

            // Validasi Tanggal (dukung Excel serial number & format Indonesia DD/MM/YYYY)
            $startDate = null;
            $endDate = null;

            if ($startDateRaw !== null && $startDateRaw !== '') {
                $startDate = self::parseSpreadsheetDate($startDateRaw);
                if (! $startDate) {
                    $errors[] = "Format Tanggal Mulai '{$startDateRaw}' tidak valid.";
                }
            } else {
                $errors[] = 'Tanggal Mulai wajib diisi.';
            }

            if ($endDateRaw !== null && $endDateRaw !== '') {
                $endDate = self::parseSpreadsheetDate($endDateRaw);
                if (! $endDate) {
                    $errors[] = "Format Tanggal Berakhir '{$endDateRaw}' tidak valid.";
                }
            } else {
                $errors[] = 'Tanggal Berakhir wajib diisi.';
            }

            if ($startDate && $endDate && $endDate->lt($startDate)) {
                $errors[] = 'Tanggal Berakhir harus sama atau setelah Tanggal Mulai.';
            }

            $isAutoRenewal = in_array($autoRenewalRaw, ['YA', 'YES', 'TRUE', '1']);

            if (!empty($errors)) {
                $invalidRows[] = [
                    'row' => $rowNum,
                    'title' => $title ?: '(Tanpa Judul)',
                    'partner' => $partnerName ?: '(Tanpa Mitra)',
                    'errors' => $errors,
                ];
            } else {
                $validRows[] = [
                    'row' => $rowNum,
                    'partner_name' => $partnerName,
                    'partner_category' => $partnerCat,
                    'department_code' => $deptCode,
                    'title' => $title,
                    'official_no' => $officialNo,
                    'partner_official_no' => $partnerOfficialNo,
                    'start_date' => $startDate->toDateString(),
                    'end_date' => $endDate->toDateString(),
                    'planned_duration_months' => $duration ?: 12,
                    'is_auto_renewal' => $isAutoRenewal,
                    'notice_period_days' => $noticePeriod ?: 30,
                    'scope' => $scope ?: 'Ruang lingkup kerja sama operasional RSD Sidawangi.',
                ];
            }
        }

        return [
            'total' => count($rows),
            'valid_count' => count($validRows),
            'invalid_count' => count($invalidRows),
            'valid_rows' => $validRows,
            'invalid_rows' => $invalidRows,
        ];
    }

    /**
     * Eksekusi penyimpanan massal (*batch insert*) ke basis data.
     */
    public static function executeBatchImport(array $validRows, User $actor): int
    {
        return DB::transaction(function () use ($validRows, $actor) {
            $importedCount = 0;
            $departments = Department::all()->keyBy(fn ($d) => strtoupper($d->code));
            $partners = Partner::all()->keyBy(fn ($p) => strtolower($p->name));

            foreach ($validRows as $row) {
                // 1. Cari atau buat Mitra
                $normalizedPartnerName = strtolower($row['partner_name']);
                if (isset($partners[$normalizedPartnerName])) {
                    $partner = $partners[$normalizedPartnerName];
                } else {
                    $partner = Partner::create([
                        'name' => $row['partner_name'],
                        'category' => self::normalizePartnerCategory($row['partner_category'] ?? null, $row['partner_name']),
                        'status' => 'aktif',
                    ]);
                    $partners[$normalizedPartnerName] = $partner;
                }

                // 2. Cocokkan Departemen
                $deptCodeUpper = strtoupper($row['department_code']);
                if (isset($departments[$deptCodeUpper])) {
                    $deptId = $departments[$deptCodeUpper]->id;
                } else {
                    // Cari berdasarkan kecocokan nama atau buat fallback
                    $matchedDept = Department::where('name', 'LIKE', "%{$row['department_code']}%")->first();
                    if ($matchedDept) {
                        $deptId = $matchedDept->id;
                    } else {
                        $baseCode = substr(preg_replace('/[^A-Z0-9_-]/', '', $deptCodeUpper) ?: 'UNIT', 0, 8);
                        $candidateCode = substr($deptCodeUpper, 0, 10);
                        $suffix = 1;
                        while (isset($departments[$candidateCode]) || Department::withTrashed()->where('code', $candidateCode)->exists()) {
                            $candidateCode = substr($baseCode, 0, 7) . '-' . $suffix;
                            $suffix++;
                        }

                        $newDept = Department::create([
                            'name' => 'Unit ' . $row['department_code'],
                            'code' => $candidateCode,
                            'is_active' => true,
                        ]);
                        $departments[$deptCodeUpper] = $newDept;
                        $departments[$candidateCode] = $newDept;
                        $deptId = $newDept->id;
                    }
                }

                // 3. Tentukan status awal berdasarkan tanggal akhir
                $endDate = Carbon::parse($row['end_date']);
                $today = Carbon::today();
                $status = $endDate->lt($today) ? 'kedaluwarsa' : 'aktif';

                // 4. Generate reference no unik secara berurutan tanpa scan penuh berulang
                if (! isset($nextSeqSeed)) {
                    $firstRef = AgreementStageService::generateReferenceNo();
                    $refNo = $firstRef;
                    $year = date('Y');
                    $nextSeqSeed = preg_match('/(\d+)$/', $firstRef, $m) ? ((int) $m[1]) + 1 : 1;
                } else {
                    $year = date('Y');
                    $format = \App\Models\Setting::get('reference_no_format', 'TALA/{YEAR}/{SEQ}');
                    do {
                        $seq = str_pad((string) $nextSeqSeed, 4, '0', STR_PAD_LEFT);
                        $refNo = str_replace(['{YEAR}', '{SEQ}'], [$year, $seq], $format);
                        $nextSeqSeed++;
                    } while (Agreement::withTrashed()->where('reference_no', $refNo)->exists());
                }

                // 5. Simpan Agreement
                $agreement = Agreement::create([
                    'reference_no' => $refNo,
                    'official_no' => $row['official_no'],
                    'partner_official_no' => $row['partner_official_no'] ?? null,
                    'title' => $row['title'],
                    'partner_id' => $partner->id,
                    'department_id' => $deptId,
                    'category' => ucfirst($row['partner_category']),
                    'scope' => $row['scope'],
                    'stage' => '6', // Selesai / Aktif
                    'status' => $status,
                    'start_date' => $row['start_date'],
                    'end_date' => $row['end_date'],
                    'signed_date' => $row['start_date'],
                    'planned_duration_months' => $row['planned_duration_months'],
                    'is_auto_renewal' => (bool) $row['is_auto_renewal'],
                    'notice_period_days' => $row['notice_period_days'],
                    'stage_entered_at' => now(),
                    'created_by_id' => $actor->id,
                ]);

                // 6. Buat Stage Log Migrasi
                AgreementStageLog::create([
                    'agreement_id' => $agreement->id,
                    'from_stage' => '0',
                    'to_stage' => '6',
                    'action' => 'selesai',
                    'actor_id' => $actor->id,
                    'notes' => "Data migrasi historis MoU diimpor dari file spreadsheet oleh {$actor->name}.",
                    'created_at' => now(),
                ]);

                $importedCount++;
            }

            ActivityLog::log('agreement.bulk_imported', null, [
                'count' => $importedCount,
                'imported_by' => $actor->name,
            ], $actor);

            return $importedCount;
        });
    }

    /**
     * Normalisasi kategori mitra agar sesuai standar master sistem.
     */
    public static function normalizePartnerCategory(?string $category, ?string $partnerName = null): string
    {
        $cat = strtolower(trim((string)$category));

        if ($cat !== '') {
            if (in_array($cat, ['pendidikan', 'kampus', 'universitas', 'sekolah', 'poltekkes', 'akademik', 'fakultas', 'institut'])) {
                return 'pendidikan';
            }
            if (in_array($cat, ['faskes', 'rs', 'rsud', 'rsd', 'rumah sakit', 'klinik', 'puskesmas', 'lab', 'laboratorium', 'apotek', 'kesehatan'])) {
                return 'faskes';
            }
            if (in_array($cat, ['vendor', 'penyedia', 'suplier', 'supplier', 'perusahaan', 'pt', 'cv', 'distributor'])) {
                return 'vendor';
            }
            if (in_array($cat, ['pemerintah', 'pemerintahan', 'dinas', 'kementerian', 'pemda', 'pemprov', 'pemkab', 'pemkot'])) {
                return 'pemerintah';
            }
            if (in_array($cat, ['lainnya', 'lain-lain', 'swasta', 'yayasan', 'organisasi', 'komunitas'])) {
                return 'lainnya';
            }
        }

        // Heuristik deteksi dari nama mitra jika kategori umum / kosong
        if ($partnerName) {
            $nameLower = strtolower($partnerName);
            if (preg_match('/\b(rs|rsd|rsud|rumah sakit|klinik|puskesmas|faskes|lab|laboratorium|apotek)\b/i', $nameLower)) {
                return 'faskes';
            }
            if (preg_match('/\b(universitas|poltekkes|akademi|sekolah|stikes|kampus|fakultas|institut)\b/i', $nameLower)) {
                return 'pendidikan';
            }
            if (preg_match('/\b(pt|cv|pt\.|cv\.|distributor|pharma|trading|teknologi|solusindo)\b/i', $nameLower)) {
                return 'vendor';
            }
            if (preg_match('/\b(dinas|kementerian|pemda|pemprov|badan|balai)\b/i', $nameLower)) {
                return 'pemerintah';
            }
        }

        return 'lainnya';
    }

    /**
     * Parse tanggal spreadsheet: dukung angka serial Excel maupun format DD/MM/YYYY Indonesia.
     */
    public static function parseSpreadsheetDate(mixed $raw): ?Carbon
    {
        if (is_numeric($raw)) {
            $num = (float) $raw;
            if ($num > 0 && $num < 100000) {
                try {
                    return Carbon::instance(ExcelDate::excelToDateTimeObject($num))->startOfDay();
                } catch (\Throwable) {
                    return null;
                }
            }
        }

        $str = trim((string) $raw);
        if ($str === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d', 'd.m.Y'] as $format) {
            try {
                $dt = Carbon::createFromFormat('!' . $format, $str);
                if ($dt !== false && $dt->format($format) === $str) {
                    return $dt->startOfDay();
                }
            } catch (\Throwable) {
                // Coba format berikutnya
            }
        }

        try {
            return Carbon::parse($str)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}

