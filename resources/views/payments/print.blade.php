<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kuitansi Pembayaran {{ $payment->payment_number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body {
            margin: 0;
            padding: 24px 16px;
            background: #f4f4f5;
            color: #18181b;
            font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 13px;
            line-height: 1.5;
        }

        .num {
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        }

        .muted {
            color: #71717a;
        }

        .text-right { text-align: right; }
        .text-center { text-align: center; }

        /* Toolbar (layar saja) */
        .toolbar {
            max-width: 800px;
            margin: 0 auto 16px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: space-between;
            align-items: center;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            font-size: 13px;
            font-weight: 500;
            line-height: 1.25;
            border-radius: 8px;
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
            transition: background-color .15s, border-color .15s;
        }

        .btn svg { width: 16px; height: 16px; }

        .btn-primary {
            background: #059669;
            color: #fff;
        }

        .btn-primary:hover { background: #047857; }

        .btn-secondary {
            background: #fff;
            color: #3f3f46;
            border-color: #e4e4e7;
        }

        .btn-secondary:hover { background: #fafafa; color: #18181b; }

        /* Kertas */
        .sheet {
            max-width: 800px;
            margin: 0 auto;
            background: #fff;
            padding: 40px;
            border: 1px solid #e4e4e7;
            border-radius: 12px;
        }

        .head {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            padding-bottom: 20px;
            border-bottom: 1px solid #18181b;
        }

        .brand {
            font-size: 16px;
            font-weight: 600;
            letter-spacing: -0.01em;
        }

        .brand-sub {
            margin-top: 2px;
            font-size: 12px;
            color: #71717a;
        }

        .doc {
            text-align: right;
        }

        .doc-label {
            font-size: 11px;
            font-weight: 500;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #71717a;
        }

        .doc-title {
            margin-top: 2px;
            font-size: 15px;
            font-weight: 600;
        }

        .doc-number {
            margin-top: 4px;
            font-size: 13px;
            font-weight: 500;
        }

        .meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 32px;
            padding: 20px 0;
        }

        .meta h4 {
            margin: 0 0 8px;
            font-size: 11px;
            font-weight: 500;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #71717a;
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
            width: 128px;
            color: #71717a;
        }

        .meta-table td.value {
            font-weight: 500;
        }

        .note {
            margin-bottom: 20px;
            padding: 10px 12px;
            border: 1px solid #e4e4e7;
            border-radius: 8px;
            font-size: 12px;
        }

        .note strong { font-weight: 600; }

        .items {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        .items th {
            padding: 8px 10px;
            font-size: 11px;
            font-weight: 500;
            text-align: left;
            color: #52525b;
            border-top: 1px solid #e4e4e7;
            border-bottom: 1px solid #e4e4e7;
            background: #fafafa;
        }

        .items td {
            padding: 9px 10px;
            border-bottom: 1px solid #f4f4f5;
            vertical-align: top;
        }

        .items tfoot td {
            padding: 12px 10px;
            border-top: 1px solid #18181b;
            border-bottom: none;
        }

        .total-label {
            font-size: 12px;
            font-weight: 500;
            color: #52525b;
        }

        .total-value {
            font-size: 15px;
            font-weight: 600;
        }

        .signatures {
            margin-top: 48px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
            text-align: center;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .sig-role {
            font-size: 11px;
            color: #71717a;
            margin-bottom: 64px;
        }

        .sig-name {
            display: inline-block;
            min-width: 150px;
            padding-top: 6px;
            border-top: 1px solid #a1a1aa;
            font-size: 12px;
            font-weight: 500;
        }

        .foot {
            margin-top: 36px;
            padding-top: 14px;
            border-top: 1px dashed #d4d4d8;
            font-size: 11px;
            color: #71717a;
            text-align: center;
        }

        @media (max-width: 640px) {
            .sheet { padding: 24px 20px; }
            .meta { grid-template-columns: 1fr; gap: 16px; }
            .doc { text-align: left; }
            .items-wrap { overflow-x: auto; }
            .signatures { grid-template-columns: 1fr; gap: 8px; }
            .sig-role { margin-bottom: 40px; }
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
                font-size: 12px;
            }

            .sheet {
                max-width: none;
                padding: 0;
                border: none;
                border-radius: 0;
            }

            .no-print, .toolbar {
                display: none !important;
            }

            .meta { grid-template-columns: 1fr 1fr; }
            .signatures { grid-template-columns: repeat(3, 1fr); }
            .items tr { page-break-inside: avoid; break-inside: avoid; }
            .items thead { display: table-header-group; }
        }
    </style>
</head>
<body>

    <div class="toolbar no-print">
        <a href="{{ route('payments.show', $payment) }}" class="btn btn-secondary">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
            Kembali ke Detail
        </a>
        <button type="button" onclick="window.print()" class="btn btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" /></svg>
            Cetak / Simpan PDF
        </button>
    </div>

    <main class="sheet">
        <header class="head">
            <div>
                <div class="brand">{{ config('app.display_name') }}</div>
                <div class="brand-sub">Sistem Titip Jual &amp; Bagi Hasil Mitra</div>
                <div class="brand-sub">Base Operasional Pusat</div>
            </div>
            <div class="doc">
                <div class="doc-label">Kuitansi</div>
                <div class="doc-title">Bukti Pencairan Bagi Hasil</div>
                <div class="doc-number mono">{{ $payment->payment_number }}</div>
            </div>
        </header>

        <section class="meta">
            <div>
                <h4>Mitra Penerima</h4>
                <table class="meta-table">
                    <tr>
                        <td class="label">Nama Mitra</td>
                        <td class="value">{{ $payment->member?->name }}</td>
                    </tr>
                    <tr>
                        <td class="label">Kode Member</td>
                        <td class="value mono">{{ $payment->member?->member_code }}</td>
                    </tr>
                    <tr>
                        <td class="label">No. Telepon</td>
                        <td class="value">{{ $payment->member?->phone ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Alamat</td>
                        <td class="value">{{ $payment->member?->address ?? '-' }}</td>
                    </tr>
                </table>
            </div>

            <div>
                <h4>Transaksi</h4>
                <table class="meta-table">
                    <tr>
                        <td class="label">Tanggal Bayar</td>
                        <td class="value num">{{ $payment->payment_date?->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td class="label">Metode Pembayaran</td>
                        <td class="value">{{ $payment->payment_method }}</td>
                    </tr>
                    <tr>
                        <td class="label">Petugas Kasir</td>
                        <td class="value">{{ $payment->processedBy?->name ?? 'Admin Base' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Tanggal Cetak</td>
                        <td class="value num">{{ now()->format('d/m/Y H:i') }} WIB</td>
                    </tr>
                </table>
            </div>
        </section>

        @if($payment->notes)
            <div class="note">
                <strong>Catatan:</strong> {{ $payment->notes }}
            </div>
        @endif

        <div class="items-wrap">
            <table class="items">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 36px;">No</th>
                        <th>Tanggal Rekap</th>
                        <th>Lapak</th>
                        <th class="text-right">Qty</th>
                        <th class="text-right">Bagi Hasil Kotor</th>
                        <th class="text-right">Ongkir Lapak</th>
                        <th class="text-right">Dibayarkan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payment->details as $index => $detail)
                        @php $earning = $detail->memberDailyEarning; @endphp
                        <tr>
                            <td class="text-center num muted">{{ $index + 1 }}</td>
                            <td class="num">{{ $earning?->dailySale?->sale_date?->format('d/m/Y') ?? '-' }}</td>
                            <td>{{ $earning?->dailySale?->lapak?->lapak_name ?? '-' }}</td>
                            <td class="text-right num">{{ number_format($earning?->total_qty ?? 0, 0, ',', '.') }}</td>
                            <td class="text-right num">Rp{{ number_format((float) ($earning?->gross_earning ?? 0), 0, ',', '.') }}</td>
                            <td class="text-right num">
                                @if((float) ($earning?->shipping_fee ?? 0) > 0)
                                    - Rp{{ number_format((float) $earning->shipping_fee, 0, ',', '.') }}
                                @else
                                    Rp0
                                @endif
                            </td>
                            <td class="text-right num" style="font-weight: 600;">
                                Rp{{ number_format((float) $detail->amount_paid, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="6" class="text-right total-label">
                            Total Dibayarkan (Lunas)
                        </td>
                        <td class="text-right num total-value">
                            Rp{{ number_format((float) $payment->total_amount, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <section class="signatures">
            <div>
                <div class="sig-role">Penerima (Mitra Member)</div>
                <div class="sig-name">{{ $payment->member?->name }}</div>
            </div>
            <div>
                <div class="sig-role">Diserahkan oleh (Kasir Base)</div>
                <div class="sig-name">{{ $payment->processedBy?->name ?? 'Kasir Operasional' }}</div>
            </div>
            <div>
                <div class="sig-role">Mengetahui (Pimpinan / Owner)</div>
                <div class="sig-name">&nbsp;</div>
            </div>
        </section>

        <footer class="foot">
            Dokumen ini merupakan bukti sah pencairan bagi hasil penjualan titip jual yang tercatat secara elektronik dalam sistem.
        </footer>
    </main>

</body>
</html>
