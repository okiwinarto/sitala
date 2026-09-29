<?php

namespace App\Services\Report;

use App\Models\Agreement;
use App\Models\Department;
use App\Models\Partner;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AgreementReportService
{
    /**
     * Dapatkan query yang telah difilter beserta metrik ringkasannya.
     */
    public function getReportData(array $filters): array
    {
        $query = Agreement::with(['partner', 'department', 'pic'])->latest('created_at');

        // Filter Bagian / Unit Pengusung
        $selectedDepartment = null;
        if (!empty($filters['department_id'])) {
            $query->where('department_id', $filters['department_id']);
            $selectedDepartment = Department::find($filters['department_id']);
        }

        // Filter Status (Semua, aktif, proses, batal, kedaluwarsa)
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        // Filter Kategori
        if (!empty($filters['category']) && $filters['category'] !== 'all') {
            $query->where('category', $filters['category']);
        }

        // Filter Mitra
        if (!empty($filters['partner_id'])) {
            $query->where('partner_id', $filters['partner_id']);
        }

        // Filter Rentang Tanggal Mulai / Berakhir
        if (!empty($filters['start_date'])) {
            $query->whereDate('start_date', '>=', Carbon::parse($filters['start_date']));
        }
        if (!empty($filters['end_date'])) {
            $query->whereDate('end_date', '<=', Carbon::parse($filters['end_date']));
        }

        // Filter Pencarian Teks
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('reference_no', 'like', "%{$search}%")
                  ->orWhere('official_no', 'like', "%{$search}%")
                  ->orWhere('partner_official_no', 'like', "%{$search}%")
                  ->orWhereHas('partner', fn ($pq) => 
                      $pq->where('name', 'like', "%{$search}%")
                         ->orWhere('pic_name', 'like', "%{$search}%")
                         ->orWhere('pic_phone', 'like', "%{$search}%")
                         ->orWhere('pic_email', 'like', "%{$search}%")
                  );
            });
        }

        // Filter Klasifikasi Akreditasi STARKES (Fase 2)
        if (!empty($filters['starkes_type']) && $filters['starkes_type'] !== 'all') {
            $query->where('starkes_contract_type', $filters['starkes_type']);
        }

        // Ambil seluruh data hasil filter dengan relasi evaluations dan pks
        $agreements = $query->with(['evaluations', 'pks'])->get();

        $evaluatedCount = $agreements->filter(fn ($a) => $a->evaluations->isNotEmpty())->count();

        // Kalkulasi Statistik Ringkasan & STARKES
        $stats = [
            'total' => $agreements->count(),
            'aktif' => $agreements->where('status', 'aktif')->count(),
            'proses' => $agreements->where('status', 'proses')->count(),
            'batal' => $agreements->where('status', 'batal')->count(),
            'kedaluwarsa' => $agreements->where('status', 'kedaluwarsa')->count(),
            'starkes_klinis' => $agreements->where('starkes_contract_type', 'klinis')->count(),
            'starkes_manajemen' => $agreements->where('starkes_contract_type', 'manajemen')->count(),
            'evaluated_count' => $evaluatedCount,
            'not_evaluated_count' => $agreements->count() - $evaluatedCount,
            'total_pks' => $agreements->sum(fn ($a) => $a->pks->count()),
        ];

        // Sebaran per Unit Pengusung
        $byDepartment = $agreements->groupBy(fn ($item) => $item->department?->name ?? 'Tanpa Unit')
            ->map(fn ($group) => [
                'total' => $group->count(),
                'aktif' => $group->where('status', 'aktif')->count(),
                'proses' => $group->where('status', 'proses')->count(),
                'batal' => $group->where('status', 'batal')->count(),
                'kedaluwarsa' => $group->where('status', 'kedaluwarsa')->count(),
            ]);

        return [
            'agreements' => $agreements,
            'stats' => $stats,
            'byDepartment' => $byDepartment,
            'selectedDepartment' => $selectedDepartment,
            'filters' => $filters,
            'generatedAt' => Carbon::now(),
        ];
    }

    /**
     * Ekspor Laporan ke Spreadsheet Excel (.xlsx).
     */
    public function exportExcel(array $filters): StreamedResponse
    {
        $report = $this->getReportData($filters);
        $agreements = $report['agreements'];
        $stats = $report['stats'];
        $deptName = $report['selectedDepartment'] ? $report['selectedDepartment']->name : 'Seluruh Unit / RSUD Sidawangi';
        $statusLabel = !empty($filters['status']) && $filters['status'] !== 'all' ? strtoupper($filters['status']) : 'SEMUA STATUS';

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan MoU RSUD');

        // Font standar
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        // Header RSUD Sidawangi (KOP)
        $sheet->mergeCells('A1:M1');
        $sheet->setCellValue('A1', 'PEMERINTAH DAERAH PROVINSI JAWA BARAT');
        $sheet->getStyle('A1')->getFont()->setSize(12)->setBold(true);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:M2');
        $sheet->setCellValue('A2', 'RUMAH SAKIT UMUM DAERAH SIDAWANGI');
        $sheet->getStyle('A2')->getFont()->setSize(14)->setBold(true)->getColor()->setRGB('0F766E');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A3:M3');
        $sheet->setCellValue('A3', 'LAPORAN REKAPITULASI DOKUMEN KERJA SAMA (MoU)');
        $sheet->getStyle('A3')->getFont()->setSize(11)->setBold(true);
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A4:M4');
        $sheet->setCellValue('A4', "Unit Pengusung: {$deptName} | Status: {$statusLabel} | Tanggal Cetak: " . now()->translatedFormat('d F Y H:i') . " WIB");
        $sheet->getStyle('A4')->getFont()->setSize(9)->setItalic(true)->getColor()->setRGB('64748B');
        $sheet->getStyle('A4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Block Metrik Ringkasan (Baris 6-7)
        $sheet->setCellValue('B6', 'TOTAL MOU');
        $sheet->setCellValue('C6', 'AKTIF');
        $sheet->setCellValue('D6', 'DALAM PROSES');
        $sheet->setCellValue('E6', 'KEDALUWARSA');
        $sheet->setCellValue('F6', 'DIBATALKAN');

        $sheet->setCellValue('B7', $stats['total']);
        $sheet->setCellValue('C7', $stats['aktif']);
        $sheet->setCellValue('D7', $stats['proses']);
        $sheet->setCellValue('E7', $stats['kedaluwarsa']);
        $sheet->setCellValue('F7', $stats['batal']);

        $sheet->getStyle('B6:F6')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 9],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle('B7:F7')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '0F766E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);

        // Header Tabel Data (Baris 9)
        $startRow = 9;
        $headers = [
            'A' => 'NO',
            'B' => 'NO. REGISTRASI',
            'C' => 'NO. RESMI RSUD SIDAWANGI',
            'D' => 'NO. RESMI MITRA',
            'E' => 'JUDUL KERJA SAMA',
            'F' => 'MITRA KERJA SAMA',
            'G' => 'PIC MITRA',
            'H' => 'KONTAK PIC MITRA',
            'I' => 'UNIT PENGUSUNG',
            'J' => 'KATEGORI',
            'K' => 'TGL MULAI',
            'L' => 'TGL BERAKHIR',
            'M' => 'STATUS & TAHAP',
        ];

        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}{$startRow}", $label);
        }

        $sheet->getStyle("A{$startRow}:M{$startRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0D9488']]],
        ]);
        $sheet->getRowDimension($startRow)->setRowHeight(26);

        // Isi Tabel Data
        $row = $startRow + 1;
        $no = 1;

        foreach ($agreements as $agr) {
            $sheet->setCellValue("A{$row}", $no++);
            $sheet->setCellValue("B{$row}", $agr->reference_no);
            $sheet->setCellValue("C{$row}", $agr->official_no ?: '-');
            $sheet->setCellValue("D{$row}", $agr->partner_official_no ?: '-');
            $sheet->setCellValue("E{$row}", $agr->title);
            $sheet->setCellValue("F{$row}", $agr->partner?->name ?? '-');
            $sheet->setCellValue("G{$row}", $agr->partner?->pic_name ?? '-');

            $picContacts = [];
            if (!empty($agr->partner?->pic_phone)) {
                $picContacts[] = $agr->partner->pic_phone;
            }
            if (!empty($agr->partner?->pic_email)) {
                $picContacts[] = $agr->partner->pic_email;
            }
            $sheet->setCellValue("H{$row}", !empty($picContacts) ? implode(' / ', $picContacts) : '-');

            $sheet->setCellValue("I{$row}", $agr->department?->name ?? '-');
            $sheet->setCellValue("J{$row}", $agr->category);
            $sheet->setCellValue("K{$row}", $agr->start_date ? $agr->start_date->format('d/m/Y') : '-');
            $sheet->setCellValue("L{$row}", $agr->end_date ? $agr->end_date->format('d/m/Y') : '-');
            
            $statusText = strtoupper($agr->status);
            if ($agr->status === 'proses') {
                $statusText .= " ({$agr->stage_name})";
            }
            $sheet->setCellValue("M{$row}", $statusText);

            // Styling Alignment
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("K{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("L{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("M{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Zebra Stripe
            if ($row % 2 === 0) {
                $sheet->getStyle("A{$row}:M{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
            }

            // Status Color Text
            if ($agr->status === 'aktif') {
                $sheet->getStyle("M{$row}")->getFont()->setBold(true)->getColor()->setRGB('059669');
            } elseif ($agr->status === 'batal') {
                $sheet->getStyle("M{$row}")->getFont()->setBold(true)->getColor()->setRGB('DC2626');
            } elseif ($agr->status === 'kedaluwarsa') {
                $sheet->getStyle("M{$row}")->getFont()->setBold(true)->getColor()->setRGB('D97706');
            }

            $row++;
        }

        $lastDataRow = max($startRow + 1, $row - 1);
        $sheet->getStyle("A{$startRow}:M{$lastDataRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        // Auto-fit kolom
        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'Laporan_MoU_RSUD_Sidawangi_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Ekspor Laporan ke Format Dokumen PDF Cetak Resmi.
     */
    public function exportPdf(array $filters): Response
    {
        $report = $this->getReportData($filters);

        $pdf = Pdf::loadView('reports.pdf', $report);
        $pdf->setPaper('A4', 'landscape');
        $pdf->setOption([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'sans-serif',
        ]);

        $filename = 'Laporan_MoU_RSUD_Sidawangi_' . date('Ymd_His') . '.pdf';

        return $pdf->download($filename);
    }
}
