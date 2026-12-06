<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Reimbursement #{{ $data['id'] }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm
        }

        body {
            font: 12px Arial;
            color: #111;
            margin: 15px
        }

        table {
            border-collapse: collapse;
            width: 100%;
            margin: 12px 0
        }

        td,
        th {
            border: 1px solid #444;
            padding: 6px;
            text-align: left;
            overflow-wrap: anywhere
        }

        tr {
            break-inside: avoid
        }

        .right {
            text-align: right
        }

        .head {
            display: flex;
            justify-content: space-between;
            align-items: center
        }

        .sign {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 24px
        }

        .sign>div {
            flex: 1;
            text-align: center;
            min-height: 90px;
            break-inside: avoid
        }

        .summary {
            margin-left: auto;
            width: 270px;
            text-align: right
        }

        @media print {
            .no-print {
                display: none
            }

            body {
                margin: 0
            }
        }
    </style>
</head>

<body>
    @php($d = $data['director_payload'] ?? [])
    @php($rows = $d['items'] ?? [])
    @php($money = fn($n) => 'Rp ' . number_format($n, 0, ',', '.'))
    <button class="no-print" onclick="window.print()">Print / Save as PDF</button>
    <div class="head">
        <div><img src="{{ asset('/assets/images/NEWWICKER WHITE.png') }}" height="80" alt="NewWicker"
                style="max-width:100%;object-fit:contain"><br>Req. #{{ $data['id'] }}</div>
        <h2>Reimbursement</h2>
        <div style="border:1px solid;padding:8px;text-align:center">Requisition Date<br>{{ $d['date'] ?? '-' }}</div>
    </div>
    <table>
        <tr>
            <td>Need by Date: {{ $d['need'] ?? '-' }}</td>
            <td>Payment Terms: —</td>
            <td>Department: {{ $data['divisi']['nama'] ?? '-' }}</td>
        </tr>
        <tr>
            <td>Vendor: {{ $d['vendor'] ?? '-' }}</td>
            <td>No. Rek: {{ $d['account'] ?? '-' }}</td>
            <td>A/N: {{ $d['account_name'] ?? '-' }}</td>
        </tr>
        <tr>
            <td colspan="3" style="white-space:pre-wrap;overflow-wrap:anywhere">Keterangan:
                {{ $data['keterangan'] ?? '-' }}</td>
        </tr>
    </table>
    <table>
        <thead>
            <tr>@foreach(['No', 'Category', 'Attachment', 'Description', 'Quantity', 'Unit', 'Unit Price', 'Total', 'Keterangan'] as $h)
            <th>{{ $h }}</th>@endforeach
            </tr>
        </thead>
        <tbody>@foreach($rows as $i => $r)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $r['category'] ?? '-' }}</td>
                <td>@foreach($data['files'] ?? [] as $f)
                    @if($f['type'] === 'image' && !empty($r['id']) && ($f['pengajuan_divisi_id'] ?? null) == $r['id'])
                    <a href="{{ $f['director_url'] }}" target="_blank"><img src="{{ $f['director_url'] }}" style="width:48px;height:48px;object-fit:contain" alt="Attachment"></a>
                    @endif
                @endforeach</td>
                <td>{{ $r['description'] ?? '-' }}</td>
                <td>{{ rtrim(rtrim(number_format((float)($r['qty'] ?? 0), 2, '.', ''), '0'), '.') }}</td>
                <td>{{ $r['unit'] ?? '-' }}</td>
                <td class="right">{{ $money($r['price'] ?? 0) }}</td>
                <td class="right">{{ $money($r['total'] ?? 0) }}</td>
                <td>{{ $r['keterangan'] ?? '-' }}</td>
        </tr>@endforeach<tr>
                <td colspan="7" class="right"><b>Total</b></td>
                <td class="right"><b>{{ $money(collect($rows)->sum('total')) }}</b></td>
                <td></td>
            </tr>
        </tbody>
    </table>
    @if(!empty($data['record_payments']))
    <b>Record Finance</b>
    <table><thead><tr><th>Tanggal</th><th>Amount</th><th>Keterangan</th><th>Status</th><th>Finance Submission</th></tr></thead><tbody>
    @foreach($data['record_payments'] as $payment)
    <tr><td>{{ $payment['tanggal'] }}</td><td class="right">{{ $money($payment['nominal']) }}</td><td>{{ $payment['keterangan'] ?? '-' }}</td><td>{{ $payment['status'] === 'posted' ? 'Transferred' : ($payment['status'] === 'hold' ? 'Hold' : (!empty($payment['finance_pengajuan_id']) ? 'Submitted' : 'Draft Finance')) }}</td><td>{{ !empty($payment['finance_pengajuan_id']) ? '#'.$payment['finance_pengajuan_id'] : '-' }}</td></tr>
    @endforeach
    </tbody></table>
    @endif
    <div class="sign">@foreach($data['approval_steps'] ?? [] as $step)
        <div><b>{{ $step['step_name'] }}</b>
            <p>{{ $step['status'] === 'approved' ? 'Approved · ' . ($step['approved_at'] ?? '') : 'Pending' }}</p>
            @if($step['status'] === 'approved' && !empty($step['dynamic_signature'] ?? $step['director_signature'] ?? null))<img
                src="{{ $step['dynamic_signature'] ?? $step['director_signature'] }}" alt="Signature"
            style="width:100px;height:80px;object-fit:contain"><br>@elseif($step['status'] === 'approved')<small>Gambar TTD tidak tersedia</small><br>@endif<strong>{{ $step['user_name'] }}</strong><br>{{ $step['director_divisi'] ?? '' }}
            <div style="font-size:11px;text-align:left;overflow-wrap:anywhere">@foreach(preg_split('/\r?\n/', $step['approval_note'] ?? $step['director_note'] ?? '') as $line) @if(trim($line) !== '')<div>• {{ preg_replace('/^\s*•\s*/u', '', $line) }}</div>@endif @endforeach</div>
    </div>@endforeach
    </div>
    @foreach($data['files'] ?? [] as $f)@if($f['type'] === 'image' && empty($f['pengajuan_divisi_id']))<img src="{{ $f['director_url'] }}"
    style="max-width:130px;max-height:110px;object-fit:contain;margin:5px">@endif @endforeach
</body>

</html>
