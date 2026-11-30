<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Purchase Request #{{ $data['id'] }}</title>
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
        <h2>Purchase Request</h2>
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
            <tr>@foreach(['No', 'PO', 'Supplier', 'Category', 'Description', 'Quantity', 'Unit', 'Unit Price', 'Total', 'Keterangan'] as $h)
            <th>{{ $h }}</th>@endforeach
            </tr>
        </thead>
        <tbody>@foreach($rows as $i => $r)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $r['po'] ?? '-' }}</td>
                <td>{{ $r['supplier'] ?? '-' }}</td>
                <td>{{ $r['category'] ?? '-' }}</td>
                <td>{{ $r['description'] ?? '-' }}</td>
                <td>{{ $r['qty'] ?? 0 }}</td>
                <td>{{ $r['unit'] ?? '-' }}</td>
                <td class="right">{{ $money($r['price'] ?? 0) }}</td>
                <td class="right">{{ $money($r['total'] ?? 0) }}</td>
                <td>{{ $r['keterangan'] ?? '-' }}</td>
        </tr>@endforeach<tr>
                <td colspan="8" class="right"><b>Total</b></td>
                <td class="right"><b>{{ $money(collect($rows)->sum('total')) }}</b></td>
                <td></td>
            </tr>
        </tbody>
    </table>
    <div style="display:flex;justify-content:space-between;gap:20px">
        <div class="summary"><b>Payment Summary</b>
            <p>Paid: {{ $money($data['vendor_summary']['paid'] ?? 0) }}<br>Outstanding:
                {{ $money($data['vendor_summary']['remaining'] ?? 0) }}</p>
        </div>
    </div>
    <div class="sign">@foreach($data['approval_steps'] ?? [] as $step)
        <div><b>{{ $step['step_name'] }}</b>
            <p>{{ $step['status'] === 'approved' ? 'Approved · ' . ($step['approved_at'] ?? '') : 'Pending' }}</p>
            @if($step['status'] === 'approved' && !empty($step['director_signature']))<img
                src="{{ $step['director_signature'] }}" alt="Signature"
            style="width:100px;height:80px;object-fit:contain"><br>@endif<strong>{{ $step['user_name'] }}</strong><br>{{ $step['director_divisi'] ?? '' }}
            <p>{{ $step['director_note'] ?? '' }}</p>
    </div>@endforeach
    </div>
    @foreach($data['files'] ?? [] as $f)@if($f['type'] === 'image')<img src="{{ $f['director_url'] }}"
    style="max-width:130px;max-height:110px;object-fit:contain;margin:5px">@endif @endforeach
</body>

</html>
