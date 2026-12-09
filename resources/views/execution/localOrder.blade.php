<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Pesanan Tempatan - {{ $loNumber }}</title>
    <style>
        @page { margin: 20pt 28pt; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 8.5pt; line-height: 1.20; color: #111827; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; }
        .header { text-align: center; margin-bottom: 4pt; }
        .header-name { font-size: 11pt; font-weight: bold; text-align: center; }
        .header-sub { text-align: center; font-size: 8pt; line-height: 1.25; }
        .copy-band td { padding: 4pt; border: 1px solid #222; vertical-align: middle; }
        .copy-name { font-size: 11pt; font-weight: bold; }
        h1 { font-size: 13pt; margin: 0; text-align: center; }
        h2 { font-size: 9pt; text-align: center; margin: 0 0 4pt; }
        .status { font-weight: bold; font-size: 9pt; text-align: center; border: 1px solid #222;
            padding: 3pt; margin: 4pt 0; }
        .meta { margin-top: 4pt; margin-bottom: 5pt; }
        .meta td { padding: 3pt 6pt; border: 1px solid #222; width: 50%; line-height: 1.25; }
        .label { font-size: 8pt; color: #374151; font-weight: bold; }
        .items { table-layout: fixed; }
        .items th, .items td { border: 1px solid #222; padding: 3pt; overflow-wrap: break-word; }
        .items th { font-size: 8pt; text-align: center; background: #f2f2f2; }
        .items td { line-height: 1.25; }
        .items tr { page-break-inside: avoid; }
        .items thead { display: table-header-group; }
        .money { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .details td { padding: 2pt 6pt 2pt 0; }
        .authorization { margin-top: 5pt; border: 1px solid #222; padding: 5pt; page-break-inside: avoid; }
        .auth-table td { padding: 2pt 5pt; }
        .cert { border-top: 1px solid #222; margin-top: 5pt; padding-top: 4pt; page-break-inside: avoid; }
        .cert p { margin: 2pt 0; font-size: 8pt; line-height: 1.25; }
        .cert-box td { border: 1px solid #222; width: 50%; padding: 3pt; line-height: 1.3; font-size: 8pt; }
        .footer { border-top: 1px solid #999; padding-top: 3pt; margin-top: 6pt; font-size: 7pt; color: #4b5563; }
        .page-break { page-break-after: always; }
        .text-small { font-size: 8pt; }
    </style>
</head>
<body>
@php
    $copies = [
        ['name' => 'ASAL', 'purpose' => 'Dikembalikan bersama invois pembekal', 'color' => '#f6edb3'],
        ['name' => 'KEDUA', 'purpose' => 'Salinan pembekal atau kontraktor', 'color' => '#f6d0dd'],
        ['name' => 'KETIGA', 'purpose' => 'Salinan fail pesanan', 'color' => '#d8edcf'],
        ['name' => 'KEEMPAT', 'purpose' => 'Salinan jabatan atau fakulti', 'color' => '#d0ecf4'],
    ];
    $logoPath = public_path('images/ucpms-logo.png');
@endphp
@foreach ($copies as $copy)
    <div class="header">
        @if (is_file($logoPath))
            <img src="{{ $logoPath }}" alt="UCPMS" style="width:46pt; height:34.5pt;">
        @endif
        <div class="header-name">UNIVERSITI MALAYSIA PAHANG AL-SULTAN ABDULLAH</div>
        <div class="header-sub">University Centralised Procurement Management System (UCPMS)</div>
    </div>
    <table class="copy-band" width="100%" cellspacing="0">
        <tr>
            <td width="25%" bgcolor="{{ $copy['color'] }}" style="width:25%; background-color:{{ $copy['color'] }};">
                <div class="copy-name">{{ $copy['name'] }}</div>
                <div class="text-small">{{ $copy['purpose'] }}</div>
            </td>
            <td style="width:43%;">
                <h1>PESANAN TEMPATAN</h1>
                <div class="center text-small">LOCAL ORDER</div>
            </td>
            <td style="width:32%;">
                <div class="label">No. Pesanan</div>
                <strong>{{ $loNumber }}</strong><br>
                <div class="label">Tarikh Pesanan</div>
                {{ date('d/m/Y', strtotime($loDate)) }}
            </td>
        </tr>
    </table>
    <div class="status" style="background:{{ $authorization ? '#eef5ef' : '#fff4d9' }};">
        @if ($authorization)
            DILULUSKAN DALAM UCPMS
        @else
            DRAF - BELUM DILULUSKAN / NOT FOR ISSUE
        @endif
    </div>
    <table class="meta" width="100%" cellspacing="0">
        <tr>
            <td>
                <div class="label">KEPADA PEMBEKAL / KONTRAKTOR</div>
                <strong>{{ $details['vendor_name'] }}</strong><br>
                Kod pembekal: {{ $details['vendor_code'] ?: 'Tidak direkodkan' }}<br>
                No. SSM: {{ $details['vendor_ssm'] ?: 'Tidak direkodkan' }}<br>
                <div style="white-space: pre-line;">{{ $details['vendor_address'] ?: 'Alamat tidak direkodkan' }}</div>
            </td>
            <td>
                <div class="label">BEKALKAN KEPADA</div>
                <strong>{{ $details['department_code'] }} - {{ $details['department_name'] }}</strong><br>
                u.p.: {{ $details['requester'] }}<br>
                Pada atau sebelum:<br>
                <strong>{{ $requiredDeliveryDate ? date('d/m/Y', strtotime($requiredDeliveryDate)) : 'Tidak direkodkan' }}</strong>
            </td>
        </tr>
    </table>
    <table class="items" width="100%" cellspacing="0">
        <thead>
            <tr>
                <th style="width:6%">Bil.</th>
                <th style="width:48%">Keterangan</th>
                <th style="width:10%">Kuantiti</th>
                <th style="width:17%">Harga Seunit<br>(RM)</th>
                <th style="width:19%">Jumlah Harga<br>(RM)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($loItems as $item)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>
                        <strong>{{ $item['item_name'] }}</strong>
                        @if (!empty($item['item_description']))
                            <div style="white-space:pre-line;">{{ $item['item_description'] }}</div>
                        @endif
                    </td>
                    <td class="center">{{ $item['quantity'] }}</td>
                    <td class="money">{{ number_format((float) $item['unit_price'], 2) }}</td>
                    <td class="money">{{ number_format((float) $item['line_total'], 2) }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="4" class="money" style="font-weight:bold;">JUMLAH (RM)</td>
                <td class="money" style="font-weight:bold;">{{ number_format($totalAmount, 2) }}</td>
            </tr>
        </tbody>
    </table>
    <table class="details" style="margin-top:5pt;">
        <tr><td style="width:30%;" class="label">Ringgit Malaysia</td><td>{{ $amountWords }}</td></tr>
        <tr><td class="label">Ruj. Permintaan Jabatan</td><td>{{ $details['request_reference'] }}</td></tr>
        <tr><td class="label">Ruj. Sebut Harga</td><td>{{ $details['quotation_reference'] }}</td></tr>
        <tr><td class="label">Perihal</td><td>{{ $details['request_title'] }}</td></tr>
    </table>
    <div class="authorization">
        <h2>PENGESAHAN PESANAN TEMPATAN</h2>
        @if(!empty($details['prepared_by_name']))
            <div class="text-small" style="margin-bottom:4pt;">
                <strong>Disediakan oleh:</strong> {{ $details['prepared_by_name'] }} — {{ $details['prepared_by_role'] ?? 'Finance Officer' }}
                @if(!empty($details['prepared_at'])) | {{ $details['prepared_at'] }} @endif
            </div>
        @endif
        @if ($authorization)
            <table class="auth-table" width="100%" cellspacing="0">
                <tr>
                    <td style="width:55%;">
                        <strong>Diluluskan oleh:</strong> {{ $authorization['name'] }}<br>
                        Jawatan: {{ $authorization['designation'] }}<br>
                        Tarikh dan masa: {{ $authorization['date'] }}
                    </td>
                    <td style="width:45%; text-align:center;">
                        @if (!empty($authorization['image']))
                            <img src="{{ $authorization['image'] }}" alt="Tandatangan elektronik pelulus"
                                 style="max-width:105pt; max-height:32pt;"><br>
                            <span class="text-small">UNIVERSITI MALAYSIA PAHANG AL-SULTAN ABDULLAH</span><br>
                            <span class="text-small">Tarikh: {{ $authorization['date'] }}</span>
                        @else
                            <span class="text-small">Kelulusan direkodkan dalam UCPMS.</span>
                        @endif
                    </td>
                </tr>
            </table>
            <div class="text-small" style="margin-top:4pt;">Rekod kelulusan dan tandatangan elektronik pelulus disimpan dalam UCPMS.</div>
        @else
            <div class="center" style="padding:8pt 0;">Belum diluluskan. Tandatangan belum digunakan.</div>
        @endif
    </div>
    @if ($loop->first || $loop->index === 1)
        <div class="cert">
            <h2>PERAKUAN MENGENAI MUTU (PEMBEKAL)</h2>
            <p>Saya mengesahkan pembekalan atau pelaksanaan kerja mengikut pesanan yang dinyatakan di atas.</p>
            <p>Tarikh: __________________　 Tandatangan / Cop Pembekal: __________________</p>
        </div>
    @endif
    @if ($loop->first)
        <div class="cert">
            <h2>PERAKUAN PENERIMAAN (JABATAN)</h2>
            <p>Disahkan bahawa barang, perkhidmatan atau kerja telah diterima dan diperiksa mengikut butiran pesanan.</p>
            <table class="cert-box" width="100%" cellspacing="0">
                <tr>
                    <td><strong>Akuan Penerima / Pemohon</strong><br>
                        Tandatangan: __________________<br>Jawatan: ______________________<br>
                        Nama: _________________________<br>Tarikh: ________________________</td>
                    <td><strong>Akuan Pegawai Penerima Aset (jika berkenaan)</strong><br>
                        Tandatangan: __________________<br>Jawatan: ______________________<br>
                        Nama: _________________________<br>Tarikh: ________________________</td>
                </tr>
            </table>
        </div>
    @elseif ($loop->index === 1)
        <div class="cert">
            <h2>UNTUK KEGUNAAN PEMBEKAL / KONTRAKTOR</h2>
            <p>Barang dibekalkan atau kerja dilaksanakan: ____________________________________</p>
            <p>Invois disediakan pada: _____________________________________________________</p>
            <p>Catatan: __________________________________________________________________</p>
        </div>
    @endif
    <div class="footer">UCPMS | {{ $loNumber }} | {{ $copy['name'] }} | Salinan {{ $loop->iteration }} daripada {{ count($copies) }}. Dokumen dijana melalui UCPMS.</div>
    @unless ($loop->last)
        <div class="page-break"></div>
    @endunless
@endforeach
</body>
</html>
