<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Rekapitulasi MoU - RSUD Sidawangi</title>
    <style>
        @page {
            margin: 1.5cm 1.5cm 1.5cm 1.5cm;
            size: a4 landscape;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 9pt;
            color: #1e293b;
            line-height: 1.35;
        }

        /* Kop Surat Resmi */
        .kop-table {
            width: 100%;
            border-bottom: 2.5px solid #0f766e;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .kop-table td {
            vertical-align: middle;
        }
        .kop-logo {
            width: 70px;
            text-align: center;
        }
        .kop-text {
            text-align: center;
        }
        .kop-text h4 {
            margin: 0;
            font-size: 10pt;
            font-weight: 600;
            letter-spacing: 0.5px;
            color: #334155;
            text-transform: uppercase;
        }
        .kop-text h2 {
            margin: 2px 0;
            font-size: 14pt;
            font-weight: 800;
            color: #0f766e;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .kop-text p {
            margin: 0;
            font-size: 8pt;
            color: #64748b;
        }

        /* Judul Laporan */
        .report-title {
            text-align: center;
            margin: 10px 0 14px 0;
        }
        .report-title h3 {
            margin: 0;
            font-size: 12pt;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
        }
        .report-title .subtitle {
            margin-top: 3px;
            font-size: 8.5pt;
            color: #475569;
        }

        /* Metadata & KPI Stats Grid */
        .meta-table {
            width: 100%;
            margin-bottom: 14px;
        }
        .meta-table td {
            vertical-align: top;
        }
        .meta-box {
            font-size: 8.5pt;
            color: #334155;
        }
        .meta-box td {
            padding: 1.5px 4px;
        }
        .stats-badge-table {
            border-collapse: collapse;
            float: right;
        }
        .stats-badge-table td {
            border: 1px solid #cbd5e1;
            padding: 4px 8px;
            text-align: center;
            font-size: 8pt;
        }
        .stats-header {
            background-color: #f1f5f9;
            font-weight: bold;
            color: #475569;
        }
        .stats-value {
            font-weight: 800;
            font-size: 10pt;
            color: #0f766e;
        }

        /* Tabel Data MoU */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            font-size: 8pt;
        }
        .data-table th {
            background-color: #0f766e;
            color: #ffffff;
            font-weight: 700;
            text-align: center;
            padding: 6px 4px;
            border: 1px solid #0d9488;
            text-transform: uppercase;
            font-size: 7.5pt;
            letter-spacing: 0.3px;
        }
        .data-table td {
            padding: 5px 4px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }

        /* Status Badges */
        .badge {
            display: inline-block;
            padding: 2px 5px;
            font-size: 7pt;
            font-weight: bold;
            border-radius: 3px;
            text-align: center;
            text-transform: uppercase;
        }
        .badge-aktif {
            background-color: #d1fae5;
            color: #065f46;
        }
        .badge-proses {
            background-color: #fef3c7;
            color: #92400e;
        }
        .badge-batal {
            background-color: #fee2e2;
            color: #991b1b;
        }
        .badge-kedaluwarsa {
            background-color: #ffedd5;
            color: #9a3412;
        }

        /* Footer & Tanda Tangan */
        .footer-table {
            width: 100%;
            margin-top: 24px;
            page-break-inside: avoid;
        }
        .footer-table td {
            vertical-align: top;
            font-size: 8.5pt;
        }
        .signature-box {
            text-align: center;
            width: 250px;
            float: right;
        }
        .signature-space {
            height: 55px;
        }
        .system-note {
            font-size: 7pt;
            color: #94a3b8;
            margin-top: 20px;
            border-top: 1px dashed #cbd5e1;
            padding-top: 4px;
        }
    </style>
</head>
<body>

    <!-- Kop Surat RSUD Sidawangi -->
    <table class="kop-table">
        <tr>
            <td class="kop-text">
                <h4>Pemerintah Daerah Provinsi Jawa Barat · Dinas Kesehatan</h4>
                <h2>RUMAH SAKIT UMUM DAERAH SIDAWANGI</h2>
                <p>Jl. Raya Siliwangi No. 128, Sidawangi, Cirebon, Jawa Barat 45611 · Telp: (0231) 830303 · Email: rsud.sidawangi@jabarprov.go.id</p>
            </td>
        </tr>
    </table>

    <!-- Judul Laporan -->
    <div class="report-title">
        <h3>Laporan Rekapitulasi Dokumen Kerja Sama (MoU)</h3>
        <div class="subtitle">
            Unit Pengusung: <strong>{{ $selectedDepartment ? $selectedDepartment->name : 'Seluruh Unit / RSUD Sidawangi' }}</strong>
            &nbsp;·&nbsp;
            Status: <strong>{{ !empty($filters['status']) && $filters['status'] !== 'all' ? strtoupper($filters['status']) : 'SEMUA STATUS' }}</strong>
        </div>
    </div>

    <!-- Metadata & Statistik Ringkasan -->
    <table class="meta-table">
        <tr>
            <td style="width: 55%;">
                <table class="meta-box">
                    <tr>
                        <td style="width: 110px;">Tanggal Dicetak</td>
                        <td style="width: 10px;">:</td>
                        <td><strong>{{ $generatedAt->translatedFormat('d F Y H:i') }} WIB</strong></td>
                    </tr>
                    <tr>
                        <td>Petugas Pencetak</td>
                        <td>:</td>
                        <td>{{ auth()->check() ? auth()->user()->name . ' (' . ucfirst(auth()->user()->role) . ')' : 'Sistem SI TALA' }}</td>
                    </tr>
                    <tr>
                        <td>Jumlah Rekod</td>
                        <td>:</td>
                        <td><strong>{{ $stats['total'] }}</strong> dokumen kerja sama</td>
                    </tr>
                </table>
            </td>
            <td style="width: 45%;">
                <table class="stats-badge-table">
                    <tr>
                        <td class="stats-header">TOTAL</td>
                        <td class="stats-header">AKTIF</td>
                        <td class="stats-header">PROSES</td>
                        <td class="stats-header">KEDALUWARSA</td>
                        <td class="stats-header">BATAL</td>
                    </tr>
                    <tr>
                        <td class="stats-value">{{ $stats['total'] }}</td>
                        <td class="stats-value" style="color: #059669;">{{ $stats['aktif'] }}</td>
                        <td class="stats-value" style="color: #d97706;">{{ $stats['proses'] }}</td>
                        <td class="stats-value" style="color: #ea580c;">{{ $stats['kedaluwarsa'] }}</td>
                        <td class="stats-value" style="color: #dc2626;">{{ $stats['batal'] }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Tabel Rincian Data MoU -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 25px;">No</th>
                <th style="width: 90px;">No. Registrasi</th>
                <th style="width: 110px;">No. Resmi MoU</th>
                <th>Judul Kerja Sama</th>
                <th style="width: 140px;">Mitra & PIC Mitra</th>
                <th style="width: 95px;">Unit Pengusung</th>
                <th style="width: 75px;">Kategori</th>
                <th style="width: 65px;">Tgl Mulai</th>
                <th style="width: 65px;">Tgl Selesai</th>
                <th style="width: 85px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($agreements as $index => $agr)
                <tr>
                    <td style="text-align: center;">{{ $index + 1 }}</td>
                    <td style="font-family: monospace; font-size: 7.5pt; text-align: center;">{{ $agr->reference_no }}</td>
                    <td style="font-size: 7pt; text-align: left; line-height: 1.3;">
                        @if($agr->official_no)
                            <div><strong style="color: #0f766e;">RSUD:</strong><br><span style="font-family: monospace;">{{ $agr->official_no }}</span></div>
                        @endif
                        @if($agr->partner_official_no)
                            <div style="margin-top: 3px;"><strong style="color: #4338ca;">Mitra:</strong><br><span style="font-family: monospace;">{{ $agr->partner_official_no }}</span></div>
                        @endif
                        @if(!$agr->official_no && !$agr->partner_official_no)
                            <span style="color: #94a3b8; text-align: center; display: block;">-</span>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $agr->title }}</strong>
                        <div style="font-size: 6.5pt; color: #475569; margin-top: 2px;">
                            STARKES: <strong>{{ strtoupper($agr->starkes_contract_type) }}</strong>
                            @if($agr->evaluations->isNotEmpty())
                                · <span style="color: #059669; font-weight: bold;">[Evaluasi Mutu: Terpenuhi]</span>
                            @else
                                · <span style="color: #d97706; font-weight: bold;">[Belum Evaluasi Mutu]</span>
                            @endif
                            @if($agr->pks->isNotEmpty())
                                · <span>({{ $agr->pks->count() }} PKS)</span>
                            @endif
                        </div>
                        @if($agr->is_auto_renewal)
                            <div style="font-size: 6.5pt; color: #0284c7; margin-top: 2px;">⚡ Auto-Renewal (Notice: {{ $agr->notice_period_days }}h)</div>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $agr->partner?->name ?? '-' }}</strong>
                        @if($agr->partner?->pic_name)
                            <div style="font-size: 6.5pt; color: #334155; margin-top: 2px;">
                                <span style="color: #0f766e; font-weight: bold;">PIC:</span> {{ $agr->partner->pic_name }}
                                @if($agr->partner->pic_phone)
                                    <span style="color: #64748b;">({{ $agr->partner->pic_phone }})</span>
                                @endif
                            </div>
                        @endif
                    </td>
                    <td style="text-align: center;">{{ $agr->department?->code ?? $agr->department?->name ?? '-' }}</td>
                    <td style="text-align: center; font-size: 7pt;">{{ $agr->category }}</td>
                    <td style="text-align: center;">{{ $agr->start_date ? $agr->start_date->format('d/m/Y') : '-' }}</td>
                    <td style="text-align: center;">{{ $agr->end_date ? $agr->end_date->format('d/m/Y') : '-' }}</td>
                    <td style="text-align: center;">
                        <span class="badge badge-{{ $agr->status }}">
                            {{ $agr->status }}
                        </span>
                        @if($agr->status === 'proses')
                            <div style="font-size: 6.5pt; color: #64748b; margin-top: 1px;">{{ $agr->stage_name }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="text-align: center; padding: 20px; color: #94a3b8;">
                        Tidak ada dokumen kerja sama yang memenuhi kriteria penyaringan laporan ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Tanda Tangan Pengesahan -->
    <table class="footer-table">
        <tr>
            <td style="width: 60%; vertical-align: bottom;">
                <div class="system-note">
                    Dokumen ini di-generate secara elektronik melalui Sistem Informasi Tindak Lanjut Kerja Sama (SI TALA) RSUD Sidawangi.<br>
                    ID Cetak: TALA-REP-{{ strtoupper(substr(md5(now()), 0, 8)) }} · Waktu: {{ now()->toIso8601String() }}
                </div>
            </td>
            <td style="width: 40%;">
                <div class="signature-box">
                    <div>Sidawangi, {{ $generatedAt->translatedFormat('d F Y') }}</div>
                    <div style="font-weight: bold; margin-top: 3px;">Mengetahui,<br>Subbag Hukum & Kemitraan RSUD Sidawangi</div>
                    <div class="signature-space"></div>
                    <div style="font-weight: bold; text-decoration: underline;">( ...................................................... )</div>
                    <div style="font-size: 7.5pt; color: #64748b;">NIP. ...................................................</div>
                </div>
            </td>
        </tr>
    </table>

</body>
</html>
