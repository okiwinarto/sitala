<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Partner;
use App\Services\Report\AgreementReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    protected AgreementReportService $reportService;

    public function __construct(AgreementReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    /**
     * Halaman Interaktif Laporan & Rekapitulasi MoU RSUD Sidawangi.
     */
    public function index(Request $request): View
    {
        $filters = [
            'department_id' => $request->query('department_id'),
            'status' => $request->query('status', 'all'),
            'category' => $request->query('category', 'all'),
            'partner_id' => $request->query('partner_id'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'starkes_type' => $request->query('starkes_type', 'all'),
            'search' => $request->query('search'),
        ];

        $reportData = $this->reportService->getReportData($filters);

        $departments = Department::active()->orderBy('name')->get();
        $partners = Partner::active()->orderBy('name')->get();
        $categories = [
            'Pendidikan & Penelitian',
            'Pelayanan Medis',
            'Operasional & Logistik',
            'Kemitraan Strategis Lainnya',
        ];

        return view('reports.index', array_merge($reportData, [
            'departments' => $departments,
            'partners' => $partners,
            'categories' => $categories,
            'queryParams' => $request->query(),
        ]));
    }

    /**
     * Ekspor Laporan ke Spreadsheet Excel (.xlsx).
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $filters = [
            'department_id' => $request->query('department_id'),
            'status' => $request->query('status', 'all'),
            'category' => $request->query('category', 'all'),
            'partner_id' => $request->query('partner_id'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'starkes_type' => $request->query('starkes_type', 'all'),
            'search' => $request->query('search'),
        ];

        return $this->reportService->exportExcel($filters);
    }

    /**
     * Ekspor Laporan ke Format PDF Cetak Resmi RSUD Sidawangi.
     */
    public function exportPdf(Request $request): Response
    {
        $filters = [
            'department_id' => $request->query('department_id'),
            'status' => $request->query('status', 'all'),
            'category' => $request->query('category', 'all'),
            'partner_id' => $request->query('partner_id'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'starkes_type' => $request->query('starkes_type', 'all'),
            'search' => $request->query('search'),
        ];

        return $this->reportService->exportPdf($filters);
    }
}
