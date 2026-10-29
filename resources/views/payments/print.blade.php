<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kuitansi Pembayaran {{ $payment->payment_number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm;
        }

        * {
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #1f2937;
        }

        body {
            margin: 0;
            padding: 20px;
            background-color: #f3f4f6;
            font-size: 13px;
            line-height: 1.5;
        }

        .receipt-container {
            max-width: 800px;
            margin: 0 auto;
            background: #ffffff;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .no-print-bar {
            max-width: 800px;
            margin: 0 auto 20px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            border: none;
            transition: background-color 0.2s;
        }

        .btn-primary {
            background-color: #4f46e5;
            color: #ffffff;
        }

        .btn-primary:hover {
            background-color: #4338ca;
        }

        .btn-secondary {
            background-color: #e5e7eb;
            color: #374151;
        }

        .btn-secondary:hover {
            background-color: #d1d5db;
        }

        .receipt-header {
            border-bottom: 2px solid #111827;
            padding-bottom: 20px;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .brand-title {
            font-size: 20px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #111827;
        }

        .brand-sub {
            font-size: 12px;
            color: #4b5563;
            margin-top: 2px;
        }

        .doc-title-block {
            text-align: right;
        }

        .doc-title {
            font-size: 16px;
            font-weight: 800;
            text-transform: uppercase;
            color: #1e1b4b;
        }

        .doc-number {
            font-family: monospace;
            font-size: 14px;
            font-weight: 700;
            color: #4338ca;
            margin-top: 4px;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 24px;
            background: #f9fafb;
            padding: 16px;
            border-radius: 6px;
            border: 1px solid #e5e7eb;
        }

        .meta-group h4 {
            margin: 0 0 8px 0;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6b7280;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        .meta-table td {
            padding: 3px 0;
            vertical-align: top;
        }

        .meta-table td.label {
            width: 120px;
            color: #6b7280;
        }

        .meta-table td.value {
            font-weight: 600;
            color: #111827;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
            font-size: 12px;
        }

        .items-table th {
            background-color: #f3f4f6;
            color: #374151;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 10px 12px;
            border-top: 1px solid #d1d5db;
            border-bottom: 2px solid #9ca3af;
            text-align: left;
        }

        .items-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #e5e7eb;
        }

        .items-table tfoot td {
            padding: 12px;
            border-top: 2px solid #111827;
            border-bottom: 2px solid #111827;
            font-weight: 700;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-mono { font-family: monospace; }
        .font-bold { font-weight: 700; }

        .signature-section {
            margin-top: 40px;
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
            text-align: center;
            page-break-inside: avoid;
        }

        .signature-box {
            padding: 10px;
        }

        .signature-role {
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 600;
            color: #6b7280;
            margin-bottom: 60px;
        }

        .signature-name {
            font-size: 12px;
            font-weight: 700;
            color: #111827;
            border-top: 1px solid #9ca3af;
            padding-top: 6px;
            display: inline-block;
            min-width: 160px;
        }

        .footer-note {
            margin-top: 32px;
            padding-top: 16px;
            border-top: 1px dashed #d1d5db;
            font-size: 11px;
            color: #6b7280;
            text-align: center;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }

            .receipt-container {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }

            .no-print, .no-print-bar {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <div class="no-print-bar">
        <a href="{{ route('payments.show', $payment) }}" class="btn btn-secondary">
            &larr; Kembali ke Detail Pembayaran
        </a>
        <button onclick="window.print()" class="btn btn-primary">
            🖨️ Cetak Dokumen (Print / PDF)
        </button>
    </div>

    <div class="receipt-container">
        <!-- Header -->
        <div class="receipt-header">
            <div>
                <div class="brand-title">UMKM KONSINYASI BERSAMA</div>
                <div class="brand-sub">Sistem Pengelolaan Produk Titipan & Bagi Hasil Mitra</div>
                <div class="brand-sub">Base Operasional Pusat &bull; Dokumen Pembayaran Resmi</div>
            </div>
            <div class="doc-title-block">
                <div class="doc-title">BUKTI PENCAIRAN BAGI HASIL</div>
                <div class="doc-number">{{ $payment->payment_number }}</div>
            </div>
        </div>

        <!-- Meta Grid -->
        <div class="meta-grid">
            <div class="meta-group">
                <h4>Informasi Mitra Penerima</h4>
                <table class="meta-table">
                    <tr>
                        <td class="label">Nama Mitra</td>
                        <td class="value">: {{ $payment->member?->name }}</td>
                    </tr>
                    <tr>
                        <td class="label">Kode Member</td>
                        <td class="value font-mono">: {{ $payment->member?->member_code }}</td>
                    </tr>
                    <tr>
                        <td class="label">No. Telepon</td>
                        <td class="value">: {{ $payment->member?->phone ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Alamat</td>
                        <td class="value">: {{ $payment->member?->address ?? '-' }}</td>
                    </tr>
                </table>
            </div>

            <div class="meta-group">
                <h4>Informasi Transaksi</h4>
                <table class="meta-table">
                    <tr>
                        <td class="label">Tanggal Bayar</td>
                        <td class="value">: {{ $payment->payment_date?->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td class="label">Metode Pembayaran</td>
                        <td class="value">: {{ $payment->payment_method }}</td>
                    </tr>
                    <tr>
                        <td class="label">Petugas Kasir</td>
                        <td class="value">: {{ $payment->processedBy?->name ?? 'Admin Base' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Tanggal Cetak</td>
                        <td class="value font-mono">: {{ now()->format('d/m/Y H:i') }} WIB</td>
                    </tr>
                </table>
            </div>
        </div>

        @if($payment->notes)
            <div style="margin-bottom: 20px; padding: 10px 14px; background: #fffbeb; border: 1px solid #fde68a; border-radius: 6px; font-size: 12px;">
                <strong>Catatan:</strong> {{ $payment->notes }}
            </div>
        @endif

        <!-- Details Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 40px;" class="text-center">No</th>
                    <th>Tanggal Rekap</th>
                    <th>Lapak Penjualan</th>
                    <th class="text-center">Qty (Pcs)</th>
                    <th class="text-right">Bagi Hasil Kotor</th>
                    <th class="text-right">Ongkir Lapak</th>
                    <th class="text-right">Nominal Dilunasi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($payment->details as $index => $detail)
                    @php $earning = $detail->memberDailyEarning; @endphp
                    <tr>
                        <td class="text-center font-mono">{{ $index + 1 }}</td>
                        <td class="font-mono">{{ $earning?->dailySale?->sale_date?->format('d/m/Y') ?? '-' }}</td>
                        <td>{{ $earning?->dailySale?->lapak?->lapak_name ?? '-' }}</td>
                        <td class="text-center font-mono">{{ number_format($earning?->total_qty ?? 0, 0, ',', '.') }}</td>
                        <td class="text-right font-mono">Rp{{ number_format((float) ($earning?->gross_earning ?? 0), 0, ',', '.') }}</td>
                        <td class="text-right font-mono">
                            @if((float) ($earning?->shipping_fee ?? 0) > 0)
                                - Rp{{ number_format((float) $earning->shipping_fee, 0, ',', '.') }}
                            @else
                                Rp0
                            @endif
                        </td>
                        <td class="text-right font-mono font-bold">
                            Rp{{ number_format((float) $detail->amount_paid, 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="6" class="text-right" style="font-size: 13px; text-transform: uppercase;">
                        TOTAL DIBAYARKAN (LUNAS):
                    </td>
                    <td class="text-right font-mono font-bold" style="font-size: 15px; color: #047857;">
                        Rp{{ number_format((float) $payment->total_amount, 0, ',', '.') }}
                    </td>
                </tr>
            </tfoot>
        </table>

        <!-- Signatures Section -->
        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-role">Penerima (Mitra Member)</div>
                <div class="signature-name">{{ $payment->member?->name }}</div>
            </div>
            <div class="signature-box">
                <div class="signature-role">Diserahkan Oleh (Kasir Base)</div>
                <div class="signature-name">{{ $payment->processedBy?->name ?? 'Kasir Operasional' }}</div>
            </div>
            <div class="signature-box">
                <div class="signature-role">Mengetahui (Pimpinan / Owner)</div>
                <div class="signature-name">( ______________________ )</div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer-note">
            Dokumen ini merupakan bukti pencairan bagi hasil penjualan konsinyasi internal UMKM yang sah dan dicatat secara elektronik dalam sistem.<br>
            Disimpan sebagai arsip transaksi operasional UMKM.
        </div>
    </div>

</body>
</html>
