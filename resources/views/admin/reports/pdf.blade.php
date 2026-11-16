<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Laporan Peminjaman - Sistem Informasi Perpustakaan</title>
    <style>
        @page {
            margin: 20mm 15mm 20mm 15mm;
            size: a4 landscape;
        }

        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #333333;
            line-height: 1.3;
        }

        .header {
            border-bottom: 2px solid #2563eb;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .title {
            font-size: 16px;
            font-weight: bold;
            color: #1e3a8a;
            margin: 0 0 4px 0;
            text-transform: uppercase;
        }

        .subtitle {
            font-size: 11px;
            color: #4b5563;
            margin: 0;
        }

        .meta-table {
            width: 100%;
            margin-bottom: 12px;
            font-size: 9px;
        }

        .meta-table td {
            padding: 2px 4px;
            vertical-align: top;
        }

        .meta-label {
            color: #6b7280;
            width: 120px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 9px;
        }

        .data-table th {
            background-color: #f1f5f9;
            color: #1e293b;
            font-weight: bold;
            text-align: left;
            padding: 6px 4px;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
        }

        .data-table td {
            padding: 5px 4px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .font-mono {
            font-family: monospace;
        }

        .badge {
            display: inline-block;
            padding: 2px 4px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: bold;
        }

        .badge-success {
            background-color: #dcfce7;
            color: #166534;
        }

        .badge-primary {
            background-color: #dbeafe;
            color: #1e40af;
        }

        .badge-danger {
            background-color: #fee2e2;
            color: #991b1b;
        }

        .summary-box {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        .summary-box td {
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
            background-color: #f8fafc;
            font-size: 9px;
        }

        .summary-value {
            font-weight: bold;
            font-size: 11px;
            color: #0f172a;
        }

        .footer {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            height: 8mm;
            font-size: 8px;
            color: #9ca3af;
            border-top: 1px solid #e5e7eb;
            padding-top: 4px;
        }

        .page-number:before {
            content: "Halaman " counter(page);
        }
    </style>
</head>
<body>
    <div class="header">
        <h1 class="title">Sistem Informasi Perpustakaan</h1>
        <p class="subtitle">Laporan Rekapitulasi Sirkulasi Peminjaman & Pengembalian Buku</p>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Periode Laporan:</td>
            <td>
                @if ($startDate && $endDate)
                    {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}
                @elseif ($startDate)
                    Mulai {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }}
                @elseif ($endDate)
                    Sampai {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}
                @else
                    Semua Periode Transaksi
                @endif
            </td>
            <td class="meta-label">Waktu Cetak:</td>
            <td>{{ $generatedAt }} WIB</td>
        </tr>
        <tr>
            <td class="meta-label">Filter Anggota:</td>
            <td>{{ $selectedMember ? $selectedMember->user->name . ' (' . $selectedMember->student_number . ')' : 'Semua Anggota' }}</td>
            <td class="meta-label">Petugas Administrator:</td>
            <td><strong>{{ $adminName }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">Filter Status:</td>
            <td>
                @if ($statusFilter === 'borrowed')
                    Sedang Dipinjam (Aktif)
                @elseif ($statusFilter === 'returned')
                    Selesai (Dikembalikan)
                @elseif ($statusFilter === 'overdue')
                    Peminjaman Terlambat
                @else
                    Semua Status
                @endif
            </td>
            <td class="meta-label">Total Transaksi:</td>
            <td><strong>{{ $totalTransactions }} Transaksi</strong></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 25px;">No.</th>
                <th style="width: 85px;">Kode Transaksi</th>
                <th style="width: 140px;">Nama Anggota & NIM</th>
                <th>Kode & Judul Buku</th>
                <th style="width: 65px;">Tgl Pinjam</th>
                <th style="width: 65px;">Jatuh Tempo</th>
                <th style="width: 65px;">Tgl Kembali</th>
                <th class="text-center" style="width: 70px;">Status</th>
                <th class="text-center" style="width: 60px;">Terlambat</th>
                <th class="text-right" style="width: 75px;">Denda</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="font-mono">{{ $item->loan->loan_code }}</td>
                    <td>
                        <strong>{{ $item->loan->member->user->name ?? '—' }}</strong><br/>
                        <span style="color: #6b7280;">NIM: {{ $item->loan->member->student_number ?? '—' }}</span>
                    </td>
                    <td>
                        <strong>{{ $item->book->title ?? '—' }}</strong><br/>
                        <span style="color: #6b7280; font-family: monospace;">{{ $item->book->book_code ?? '' }}</span>
                    </td>
                    <td>{{ $item->borrowed_at ? $item->borrowed_at->format('d/m/Y') : '—' }}</td>
                    <td>{{ $item->due_on ? $item->due_on->format('d/m/Y') : '—' }}</td>
                    <td>{{ $item->returned_at ? $item->returned_at->format('d/m/Y') : '—' }}</td>
                    <td class="text-center">
                        @if ($item->status === 'returned')
                            <span class="badge badge-success">Dikembalikan</span>
                        @elseif ($item->is_overdue)
                            <span class="badge badge-danger">Terlambat</span>
                        @else
                            <span class="badge badge-primary">Dipinjam</span>
                        @endif
                    </td>
                    <td class="text-center">
                        {{ $item->days_late > 0 ? $item->days_late . ' hari' : '—' }}
                    </td>
                    <td class="text-right">
                        @php
                            $fine = $item->calculated_fine;
                        @endphp
                        @if ($fine > 0)
                            <span style="color: #b91c1c; font-weight: bold;">Rp {{ number_format($fine, 0, ',', '.') }}</span>
                        @else
                            Rp 0
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding: 20px; color: #6b7280;">
                        Tidak ada transaksi peminjaman yang sesuai dengan filter yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="summary-box">
        <tr>
            <td style="width: 33%;">
                <span style="color: #64748b;">Jumlah Transaksi:</span><br/>
                <span class="summary-value">{{ $totalTransactions }} data</span>
            </td>
            <td style="width: 33%;">
                <span style="color: #64748b;">Total Denda Final (Selesai):</span><br/>
                <span class="summary-value" style="color: #15803d;">Rp {{ number_format($totalFinalFine, 0, ',', '.') }}</span>
            </td>
            <td style="width: 34%;">
                <span style="color: #64748b;">Estimasi Denda Berjalan (Aktif):</span><br/>
                <span class="summary-value" style="color: #b45309;">Rp {{ number_format($totalOngoingEstimatedFine, 0, ',', '.') }}</span>
            </td>
        </tr>
    </table>

    <div class="footer">
        <table style="width: 100%;">
            <tr>
                <td>Sistem Informasi Perpustakaan &bull; Dicetak secara otomatis oleh sistem</td>
                <td style="text-align: right;"><span class="page-number"></span></td>
            </tr>
        </table>
    </div>
</body>
</html>
