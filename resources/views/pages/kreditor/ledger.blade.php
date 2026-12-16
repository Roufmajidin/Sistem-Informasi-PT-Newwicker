@extends('master.master')
@section('content')
    <style>
        #kl {
            background: white;
            padding: 12px;
            color: #17283a;
            font: 13px Arial
        }

        #kl .tools {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
            margin: 10px 0
        }

        #kl .sheet {
            overflow: auto;
            max-height: 72vh;
            border: 1px solid #aab5c0
        }

        #kl .topscroll {
            overflow-x: auto;
            height: 18px
        }

        #kl .topscroll div {
            height: 1px
        }

        #kl .canvas {
            display: flex;
            align-items: flex-start;
            gap: 20px;
            width: max-content;
            min-width: 100%
        }

        #kl table {
            border-collapse: separate;
            border-spacing: 0;
            table-layout: fixed
        }

        #kl td,
        #kl th {
            padding: 7px;
            border-right: 1px solid #b9c4ce;
            border-bottom: 1px solid #b9c4ce;
            overflow-wrap: anywhere
        }

        #kl th {
            background: #405064;
            color: white;
            position: sticky;
            top: 0;
            z-index: 3
        }

        #kl .ledger td:first-child,
        #kl .ledger th:first-child {
            position: sticky;
            left: 0;
            background: #eef2f6;
            z-index: 2
        }

        #kl .ledger th:first-child {
            background: #405064;
            z-index: 4
        }

        #kl .ledger tr:nth-child(even) {
            background: #f5f7fa
        }

        #kl .ledger tr.selected {
            background: #dbeafe
        }

        #kl .num {
            text-align: right;
            white-space: nowrap
        }

        #kl [data-field] {
            cursor: cell
        }

        #kl .timeline {
            width: 850px;
            padding: 10px;
            position: sticky;
            top: 0
        }

        #kl .timeline table {
            width: 100%
        }

        #kl input,
        #kl select,
        #kl button {
            font: inherit;
            padding: 5px
        }

        #kl .edit {
            width: 100%;
            min-width: 0
        }

        #kl [hidden] {
            display: none !important
        }

        #kl .muted {
            color: #64748b
        }

        #kl .balance {
            color: #b42318
        }

        #kl .timeline form {
            margin: 6px 0
        }

        #kl .timeline h4 {
            margin: 0 0 10px
        }

        #kl tfoot td {
            position: sticky;
            bottom: 0;
            background: #405064;
            color: white;
            font-weight: bold
        }

        /* Excel-style layout: keep cell content inside its own column. */
        #kl {
            font: 12px/1.4 Arial, sans-serif;
            color: #243447;
        }

        #kl .ledger {
            flex: 0 0 auto;
            width: 2800px !important;
            min-width: 2800px;
            max-width: none;
        }

        #kl .ledger th,
        #kl .ledger td {
            box-sizing: border-box;
            padding: 5px 8px;
            font-size: 12px;
            line-height: 1.4;
            vertical-align: middle;
            white-space: normal !important;
            overflow-wrap: anywhere;
            word-break: normal;
            height: auto;
        }

        #kl .ledger tbody td {
            background: #fff;
            overflow: hidden;
        }

        #kl .ledger tbody tr:hover td {
            background: #f1f5f9;
        }

        #kl .ledger tbody tr.selected td {
            background: #e3edfa;
        }

        #kl .ledger td.num {
            white-space: nowrap !important;
            text-align: right;
            font-variant-numeric: tabular-nums;
        }

        #kl .ledger th {
            font-weight: 600;
            text-align: left;
        }

        #kl .ledger td:first-child {
            background: #fff;
        }

        #kl .ledger tfoot td:first-child {
            background: #405064;
            color: white;
        }

        #kl .ledger tfoot td {
            white-space: nowrap !important;
        }

        #kl .timeline {
            flex: 0 0 850px;
            box-sizing: border-box;
        }

        #kl .timeline td,
        #kl .timeline th {
            white-space: normal;
            overflow-wrap: anywhere;
        }

        #kl .ledger button {
            padding: 3px 6px;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #24578a;
            border-radius: 3px;
        }

        #kl .edit {
            box-sizing: border-box;
            max-width: 100%;
        }

        #kl .tools button,
        #kl .tools input {
            border: 1px solid #cbd5e1;
            background: white;
            border-radius: 3px;
            padding: 5px 8px;
        }

        #kl .ledger {
            width: 2050px !important;
            min-width: 2050px
        }

        #kl .canvas {
            display: block
        }

        #kl dialog {
            width: 95vw;
            max-width: 1500px;
            max-height: 90vh;
            border: 1px solid #b9c4ce;
            border-radius: 8px;
            padding: 0;
            color: #243447;
            background: white;
            box-shadow: 0 12px 50px #0003
        }

        #kl dialog::backdrop {
            background: #17283a80
        }

        #kl .modal-head {
            position: sticky;
            top: 0;
            background: #405064;
            color: white;
            padding: 12px 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 5
        }

        #kl .timeline {
            width: auto;
            position: static;
            padding: 18px
        }

        #kl .summary,
        #kl .info-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            margin: 12px 0
        }

        #kl .summary>div,
        #kl .info-grid>form {
            border: 1px solid #d4dce5;
            padding: 8px;
            min-width: 0
        }

        #kl .summary strong {
            display: block;
            font-size: 16px
        }

        #kl .info-grid label {
            display: block;
            margin-bottom: 4px
        }

        #kl .info-grid input {
            width: 100%;
            box-sizing: border-box;
            margin-bottom: 4px
        }

        #kl .history-wrap {
            overflow: auto
        }

        #kl .timeline table {
            min-width: 850px
        }

        #kl .timeline button {
            border: 1px solid #aab5c0;
            background: white;
            border-radius: 3px;
            color: #24578a
        }

        #kl .modal-head button {
            color: white;
            background: transparent;
            border: 1px solid white
        }

        @media(max-width:700px) {

            #kl .summary,
            #kl .info-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr))
            }
        }

        /* Single scrolling viewport; fixed widths keep sticky offsets stable. */
        #kl .sheet {
            position: relative;
            overflow: auto;
            scroll-behavior: auto !important;
            overflow-anchor: none;
            overscroll-behavior: contain;
            max-height: 72vh;
            isolation: isolate
        }

        #kl .topscroll {
            overflow-x: auto;
            overflow-y: hidden;
            scroll-behavior: auto !important;
            overflow-anchor: none;
            box-sizing: content-box;
            max-width: 100%;
            height: 18px
        }

        #kl .canvas {
            display: block;
            width: max-content;
            min-width: 0
        }

        #kl .ledger {
            width: 2140px !important;
            min-width: 2140px;
            max-width: 2140px;
            margin: 0;
            table-layout: fixed
        }

        #kl .ledger thead th {
            position: sticky;
            top: 0;
            z-index: 5;
            background: #405064
        }

        #kl .ledger tbody td:nth-child(-n+4) {
            position: sticky;
            z-index: 3;
            background: #fff
        }

        #kl .ledger thead th:nth-child(-n+4) {
            z-index: 7;
            background: #405064
        }

        #kl .ledger tr>:nth-child(1) {
            left: 0
        }

        #kl .ledger tr>:nth-child(2) {
            left: 100px
        }

        #kl .ledger tr>:nth-child(3) {
            left: 210px
        }

        #kl .ledger tr>:nth-child(4) {
            left: 420px;
            box-shadow: 2px 0 3px #17283a22
        }

        #kl .ledger tbody tr:hover td:nth-child(-n+4) {
            background: #f1f5f9
        }

        #kl .ledger tbody tr.selected td:nth-child(-n+4) {
            background: #e3edfa
        }

        #kl .ledger tfoot td {
            z-index: 4;
            left: auto !important;
            box-shadow: none !important
        }

        #kl .ledger tfoot td:first-child {
            position: sticky;
            left: 0 !important;
            z-index: 6
        }

        #kl.kl-narrow .ledger tbody td:nth-child(n+2):nth-child(-n+4) {
            position: static
        }

        #kl.kl-narrow .ledger thead th:nth-child(n+2):nth-child(-n+4) {
            left: auto;
            z-index: 5
        }

        #kl.kl-narrow .ledger tr>:nth-child(4) {
            box-shadow: none
        }

        #kl .ledger tbody td.kl-draft {
            background: #e1f4e7 !important;
            color: #166534
        }

        #kl .ledger tbody td.kl-payment {
            background: #b7e2c3 !important;
            color: #14532d
        }

        #kl .ledger tbody td {
            overflow-wrap: anywhere;
            white-space: normal
        }

        #kl .ledger tbody td.num {
            white-space: nowrap !important
        }

        #kl .ledger tbody tr {
            cursor: pointer
        }

        #kl .ledger a {
            color: #1766a3;
            text-decoration: underline
        }

        .kl-mode {
            padding: 5px 10px;
            border: 1px solid #aab5c0;
            border-radius: 3px
        }

        .kl-mode.active {
            background: #405064;
            color: white
        }

        #kl-group-nav {
            margin-bottom: 20px
        }
        #kl.kl-item .ledger { width:2300px !important; min-width:2300px; max-width:2300px; }
        #kl.kl-item .ledger tr>:nth-child(2) { left:100px; }
        #kl.kl-item .ledger tr>:nth-child(3) { left:260px; }
        #kl.kl-item .ledger tr>:nth-child(4) { left:370px; }
        #kl.kl-item .ledger tbody td:nth-child(5) { position:sticky; left:580px; z-index:3; background:white; }
        #kl.kl-item .ledger thead th:nth-child(5) { left:580px; z-index:7; }
        #kl.kl-item.kl-narrow .ledger tbody td:nth-child(5) { position:static; }
        #kl.kl-item.kl-narrow .ledger thead th:nth-child(5) { left:auto; z-index:5; }
        #kl #kl-link-modal { max-width:520px; padding:18px; }
        #kl #kl-link-modal input, #kl #kl-link-modal select { width:100%; box-sizing:border-box; margin:6px 0; }
    </style>
    <div id="kl" class="mt-4 {{ $mode === 'item' ? 'kl-item' : '' }}">
        <h3>Kreditor DB</h3><a href="{{ route('kreditor.index') }}">← Submission Approved</a> · <a
            href="{{ route('hutang.index') }}">Laporan Hutang SPK</a>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        <div class="tools">
            <form method="GET"><input type="hidden" name="mode" value="{{ $mode }}"><input name="q"
                    value="{{ request('q') }}" placeholder="Supplier / PO / Invoice / ID"><button>Search</button></form>
            <button type="button" data-zoom="-10">−</button><span id="kl-zoom">100%</span><button type="button"
                data-zoom="10">+</button><button type="button" data-zoom="reset">Reset zoom</button><a
                href="{{ request()->fullUrlWithQuery(['mode' => 'group', 'page' => 1]) }}"
                class="kl-mode {{ $mode === 'group' ? 'active' : '' }}">Klasifikasi</a><a
                href="{{ request()->fullUrlWithQuery(['mode' => 'item', 'page' => 1]) }}"
                class="kl-mode {{ $mode === 'item' ? 'active' : '' }}">Per Item</a><span class="muted">Klik baris untuk detail,
                edit dan payment history</span>
        </div>
        @php
            $ref = fn($m) => $vendors->get($m->pengajuan_vendor_id)->finance_pengajuan_id ??
                ($m->finance_pengajuan_id ?? null);
            $bucket = fn($m) => $m->status === 'posted'
                ? 'Paid'
                : ($m->status === 'hold'
                    ? 'Hold'
                    : ($m->status === 'pending'
                        ? ($ref($m)
                            ? 'In Payment'
                            : 'In Draft')
                        : $m->status));
            $fields = [
                'kategori' => 'Category',
                'tgl_invoice' => 'Tgl Invoice',
                'no_invoice_spk' => 'Invoice / SPK',
                'no_po' => 'No PO',
                'tgl_jt' => 'Jatuh Tempo',
                'supplier' => 'Supplier / Vendor',
                'description' => 'Description',
                'bank_account' => 'No Rekening',
                'account_name' => 'Nama Rekening',
                'finance_remark' => 'Finance Remark',
                'pembelian' => 'Pembelian',
            ];
            $visibleFields = array_intersect_key($fields, array_flip(['tgl_jt', 'supplier', 'description']));
            $visibleFields += array_diff_key(
                $fields,
                array_flip(['tgl_jt', 'supplier', 'description', 'bank_account', 'account_name', 'finance_remark']),
            );
            $groupKey = fn($k) => $k->pengajuan_id ? 'p-' . $k->pengajuan_id : 'k-' . $k->id;
            $groups = collect($mode === 'item' ? $rows->items() : $rows->all())->groupBy($groupKey);
            $fmt = fn($n) => number_format($n, 2, ',', '.');
            $totals = ['purchase' => 0, 'draft' => 0, 'payment' => 0, 'hold' => 0, 'paid' => 0, 'balance' => 0];
        @endphp
        <div class="topscroll" tabindex="0" aria-label="Horizontal scroll">
            <div></div>
        </div>
        <div class="sheet">
            <div class="canvas">
                <table class="ledger">
                    <colgroup>
                        <col style="width:100px">
                        @if($mode === 'item')<col style="width:160px">@endif
                        @foreach ($visibleFields as $f => $label)
                            <col
                                style="width:{{ ['supplier' => 210, 'description' => 260, 'finance_remark' => 200, 'no_po' => 180, 'account_name' => 180, 'bank_account' => 150, 'kategori' => 100, 'tgl_invoice' => 110, 'tgl_jt' => 110, 'no_invoice_spk' => 160, 'pembelian' => 130][$f] ?? 130 }}px">
                            @endforeach @foreach (range(1, 6) as $i)
                                <col style="width:130px">
                            @endforeach
                    </colgroup>
                    <thead>
                        <tr>
                            <th>ID</th>
                            @if($mode === 'item')<th>Finance Submission</th>@endif
                            @foreach ($visibleFields as $label)
                                <th>{{ $label }}</th>
                            @endforeach
                            <th>
                                In Draft</th>
                            <th>In Payment</th>
                            <th>Paid</th>
                            <th>Saldo</th>
                            <th>Available</th>
                            <th>Term</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($mode === 'group')
                            @foreach ($groups as $key => $items)
                                @php
                                    $k = $items->first();
                                    $h = $items->flatMap(fn($item) => $history->get($item->id, collect()));
                                    $purchase = $items->sum('pembelian');
                                    $draft = $h->filter(fn($m) => $bucket($m) === 'In Draft')->sum('nominal');
                                    $pay = $h->filter(fn($m) => $bucket($m) === 'In Payment')->sum('nominal');
                                    $hold = $h->where('status', 'hold')->sum('nominal');
                                    $paid = $h->where('status', 'posted')->sum('nominal');
                                    $balance = $purchase - $paid;
                                    $available = $items->sum(
                                        fn($item) => max(
                                            0,
                                            round(
                                                $item->pembelian -
                                                    $history
                                                        ->get($item->id, collect())
                                                        ->whereIn('status', ['pending', 'hold', 'posted'])
                                                        ->sum('nominal'),
                                                2,
                                            ),
                                        ),
                                    );
                                    foreach (
                                        [
                                            'purchase' => $purchase,
                                            'draft' => $draft,
                                            'payment' => $pay,
                                            'hold' => $hold,
                                            'paid' => $paid,
                                            'balance' => $balance,
                                        ]
                                        as $t => $v
                                    ) {
                                        $totals[$t] += $v;
                                    }
                                @endphp
                                <tr data-id="{{ $key }}">
                                    <td>
                                        @if ($k->pengajuan_id)
                                            <a
                                                href="{{ url('/pengajuan') }}?ref={{ $k->pengajuan_id }}">#{{ $k->pengajuan_id }}</a>
                                        @else
                                            #{{ $k->id }}
                                        @endif
                                        <br>
                                        <small>{{ $items->count() }} items</small>
                                    </td>
                                    @foreach ($visibleFields as $f => $label)
                                        <td class="{{ $f === 'pembelian' ? 'num' : '' }}">
                                            {{ $f === 'pembelian' ? $fmt($purchase) : ($items->map(fn($item) => $f === 'supplier' && $item->source_type === 'reimbursement' ? 'Reimbursement' : $item->$f)->filter()->unique()->implode(' · ') ?: '—') }}
                                        </td>
                                    @endforeach
                                    @foreach ([$draft, $pay, $paid, $balance, $available] as $i => $n)
                                        <td class="num {{ $n > 0 ? [0 => 'kl-draft', 1 => 'kl-payment'][$i] ?? '' : '' }}">
                                            {{ $fmt($n) }}</td>
                                    @endforeach
                                    <td>
                                        {{ $balance <= 0 ? 'Paid' : ($items->contains(fn($item) => $item->tgl_jt && $item->tgl_jt <= now()->toDateString() && $item->pembelian > $history->get($item->id, collect())->where('status', 'posted')->sum('nominal')) ? 'Jatuh Tempo' : 'Open') }}
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            @foreach ($rows as $k)
                                @php
                                    $h = $history->get($k->id, collect());
                                    $draft = $h->filter(fn($m) => $bucket($m) === 'In Draft')->sum('nominal');
                                    $pay = $h->filter(fn($m) => $bucket($m) === 'In Payment')->sum('nominal');
                                    $hold = $h->where('status', 'hold')->sum('nominal');
                                    $paid = $h->where('status', 'posted')->sum('nominal');
                                    $balance = $k->pembelian - $paid;
                                    $available = max(0, round($balance - $draft - $pay - $hold, 2));
                                    foreach (['purchase' => $k->pembelian, 'draft' => $draft, 'payment' => $pay, 'hold' => $hold, 'paid' => $paid, 'balance' => $balance] as $key => $val) {
                                        $totals[$key] += $val;
                                    }
                                @endphp
                                <tr data-id="{{ $k->id }}">
                                    <td><a
                                            href="{{ url('/pengajuan') }}?ref={{ $k->pengajuan_id }}">#{{ $k->pengajuan_id }}</a>
                                    </td>
                                    <td>
                                        @foreach($h->filter(fn($m)=>$ref($m))->groupBy(fn($m)=>$ref($m)) as $fid => $mutations)
                                            <a href="{{ url('/pengajuan') }}?finance_detail={{ $fid }}" target="_blank" rel="noopener">#{{ $fid }}</a>
                                            @if($mutations->contains(fn($m)=>($m->link_method ?? null)==='MANUAL'))<small>MANUAL</small>@endif<br>
                                        @endforeach
                                        @foreach($h->filter(fn($m)=>$bucket($m)==='In Draft' && !$m->pengajuan_vendor_id && !$m->finance_detail_id) as $m)
                                            <button type="button" data-manual-link="{{ $m->id }}" data-panel-id="{{ $k->id }}" data-amount="{{ $fmt($m->nominal) }}">+ Link {{ $fmt($m->nominal) }}</button>
                                        @endforeach
                                    </td>
                                    @foreach ($visibleFields as $f => $label)
                                        <td data-field="{{ $f }}" data-value="{{ $k->$f }}"
                                            data-url="{{ route('kreditor.ledger.update', $k->id) }}"
                                            @if ($f === 'pembelian') class="num" @endif>
                                            {{ $f === 'pembelian' ? $fmt($k->$f) : ($f === 'supplier' && $k->source_type === 'reimbursement' ? 'Reimbursement' : $k->$f ?? '—') }}
                                        </td>
                                        @endforeach @foreach ([$draft, $pay, $paid, $balance, $available] as $i => $n)
                                            <td class="num {{ $n > 0 ? [0 => 'kl-draft', 1 => 'kl-payment'][$i] ?? '' : '' }}">
                                                {{ $fmt($n) }}</td>
                                        @endforeach
                                        <td>
                                            {{ $balance <= 0 ? 'Paid' : (!$k->tgl_jt ? '—' : ($k->tgl_jt <= now()->toDateString() ? 'Jatuh Tempo' : 'Belum JT')) }}
                                        </td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="{{ count($visibleFields) + ($mode === 'item' ? 1 : 0) }}">TOTAL HALAMAN</td>
                            @foreach (collect($totals)->except('hold') as $n)
                                <td class="num">{{ $fmt($n) }}</td>
                            @endforeach
                            <td>
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <dialog id="kl-modal">
            <div class="modal-head"><strong>Detail Kreditor</strong><button type="button" id="kl-back">Close ×</button>
            </div>
            <aside class="timeline" id="kl-timeline">
                <div id="kl-group-nav" hidden>
                    <h4>Items dalam pengajuan</h4>
                    <div class="history-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Supplier / Vendor</th>
                                    <th>Description</th>
                                    <th>Pembelian</th>
                                    <th>In Draft</th>
                                    <th>In Payment</th>
                                    <th>Paid</th>
                                    <th>Saldo</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $item)
                                    @php
                                        $ih = $history->get($item->id, collect());
                                        $ip = $ih->where('status', 'posted')->sum('nominal');
                                    @endphp
                                    <tr data-group-row="{{ $groupKey($item) }}" hidden>
                                        <td>{{ $item->source_type === 'reimbursement' ? 'Reimbursement' : $item->supplier }}</td>
                                        <td>{{ $item->description }}</td>
                                        <td class="num">{{ $fmt($item->pembelian) }}</td>
                                        <td class="num">
                                            {{ $fmt($ih->filter(fn($m) => $bucket($m) === 'In Draft')->sum('nominal')) }}</td>
                                        <td class="num">
                                            {{ $fmt($ih->filter(fn($m) => $bucket($m) === 'In Payment')->sum('nominal')) }}
                                        </td>
                                        <td class="num">{{ $fmt($ip) }}</td>
                                        <td class="num">{{ $fmt($item->pembelian - $ip) }}</td>
                                        <td><button type="button" data-open-item="{{ $item->id }}">Detail / Record
                                                Payment</button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @foreach ($rows as $k)
                    @php
                        $h = $history->get($k->id, collect());
                        $available = max(0, round($k->pembelian - $h->whereIn('status', ['pending', 'hold', 'posted'])->sum('nominal'), 2));
                    @endphp
                    <section data-panel="{{ $k->id }}" data-group="{{ $groupKey($k) }}" hidden>
                        <h4>#{{ $k->pengajuan_id }} ·
                            {{ $k->source_type === 'reimbursement' ? 'Reimbursement' : $k->supplier }}</h4>
                        <div class="summary">
                            @php $summary=['Pembelian'=>$k->pembelian,'In Draft'=>$h->filter(fn($m)=>$bucket($m)==='In Draft')->sum('nominal'),'In Payment'=>$h->filter(fn($m)=>$bucket($m)==='In Payment')->sum('nominal'),'Paid'=>$h->where('status','posted')->sum('nominal'),'Saldo'=>$k->pembelian-$h->where('status','posted')->sum('nominal')]; @endphp
                            @foreach ($summary as $label => $amount)
                                <div><span class="muted">{{ $label }}</span><strong>{{ $fmt($amount) }}</strong>
                                </div>
                            @endforeach
                        </div>
                        <h4>Invoice Information</h4>
                        <div class="info-grid">
                            @foreach ($fields as $f => $label)
                                <form method="POST" action="{{ route('kreditor.ledger.update', $k->id) }}">@csrf
                                    @method('PATCH')<input type="hidden" name="field"
                                        value="{{ $f }}"><label>{{ $label }}</label><input
                                        name="value"
                                        type="{{ str_starts_with($f, 'tgl_') ? 'date' : ($f === 'pembelian' ? 'number' : 'text') }}"
                                        value="{{ $k->$f }}"
                                        @if ($f === 'pembelian') step="0.01" min="0.01" required @if ($h->isNotEmpty()) disabled @endif
                                        @endif><button type="submit"
                                        @if ($f === 'pembelian' && $h->isNotEmpty()) disabled @endif>Save</button></form>
                            @endforeach
                        </div><a href="{{ url('/pengajuan') }}?ref={{ $k->pengajuan_id }}" target="_blank"
                            rel="noopener">Open original submission ↗</a>
                        <h4 style="margin-top:16px">Payment History</h4>
                        <div class="history-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Source</th>
                                        <th>Nominal</th>
                                        <th>Remark</th>
                                        <th>Status</th>
                                        <th>Finance</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($h as $m)
                                        <tr>
                                            <td>{{ $m->tanggal }}</td>
                                            <td>{{ $m->source }}</td>
                                            <td class="num">{{ $fmt($m->nominal) }}</td>
                                            <td>{{ $m->keterangan }}</td>
                                            <td>{{ $bucket($m) }}</td>
                                            <td>
                                                @if ($ref($m))
                                                    <a href="{{ url('/pengajuan') }}?finance_detail={{ $ref($m) }}"
                                                        target="_blank"
                                                        rel="noopener">A-{{ $ref($m) }}</a><br>{{ $finance->get($ref($m))?->status }}
                                                @else
                                                    —
                                                @endif
                                                @if(($m->link_method ?? null)==='MANUAL' && $ref($m))<br><small>MANUAL</small>@endif
                                                @if($bucket($m)==='In Draft' && !$m->pengajuan_vendor_id && !$m->finance_detail_id)
                                                    <button type="button" data-manual-link="{{ $m->id }}" data-panel-id="{{ $k->id }}" data-amount="{{ $fmt($m->nominal) }}">Link Finance</button>
                                                @endif
                                            </td>
                                            <td>
                                                @if (in_array($m->status, ['pending', 'hold'], true) &&
                                                        !$m->pengajuan_vendor_id &&
                                                        !$m->finance_pengajuan_id &&
                                                        !$m->finance_detail_id)
                                                    <form method="POST"
                                                        action="{{ route('kreditor.payment.delete', $m->id) }}"
                                                        onsubmit="return confirm('Are you sure? Delete payment record?')">
                                                        @csrf @method('DELETE')<input type="hidden" name="confirmed"
                                                            value="1"><button>Delete</button></form>
                                                @elseif(
                                                    $m->status === 'pending' &&
                                                        !$m->pengajuan_vendor_id &&
                                                        $m->finance_pengajuan_id &&
                                                        $finance->get($m->finance_pengajuan_id)?->status === 'approved')
                                                    <form method="POST" action="{{ route('kreditor.realize', $m->id) }}">
                                                        @csrf<input type="date" name="tanggal" required
                                                            max="{{ now()->toDateString() }}"><button>Record
                                                            Realisasi</button></form>
                                                @else
                                                    Locked
                                                @endif
                                            </td>
                                    </tr>@empty<tr>
                                            <td colspan="7">Belum ada mutasi.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <p>Available: <strong>{{ $fmt($available) }}</strong></p>
                        @if ($available > 0 && $k->pengajuan_id)
                            <form method="POST" action="{{ route('kreditor.payment', $k->id) }}"
                                onsubmit="return confirm('Add payment to Draft Finance?')">@csrf<label>Tanggal <input
                                        type="date" name="tanggal" value="{{ now()->toDateString() }}"
                                        required></label> <select name="source" required>
                                    <option value="TRF">TRF</option>
                                    <option value="Petty Cash">Petty Cash</option>
                                </select> <input type="number" name="nominal" min="0.01" max="{{ $available }}"
                                    step="0.01" required placeholder="Nominal"><input name="keterangan"
                                    placeholder="Keterangan"><button>+ Record Payment</button></form>
                        @endif
                    </section>
                @endforeach
            </aside>
        </dialog>
        <dialog id="kl-link-modal">
            <h4>Link to Pengajuan Finance</h4>
            <p id="kl-link-amount"></p>
            <form id="kl-link-form" method="POST">@csrf
                <label>Keterangan</label><input name="remark" value="MANUAL" required maxlength="200">
                <label>Pengajuan Finance ID</label><input name="finance_pengajuan_id" type="number" min="1" required>
                <button type="button" id="kl-find-finance">Cari detail</button>
                <select name="finance_detail_id" required hidden></select>
                <p id="kl-link-message" role="status"></p>
                <button type="button" id="kl-link-close">Cancel</button>
                <button type="submit" disabled>Save Link</button>
            </form>
        </dialog>{{ $pages->links() }}
    </div>
    <script>
        (() => {
            const r = document.getElementById('kl');
            if (!r) return;
            const sheet = r.querySelector('.sheet'),
                top = r.querySelector('.topscroll'),
                canvas = r.querySelector('.canvas');
            let zoom = 100;
            let frame = 0,
                topActive = false;
            const sync = () => {
                r.classList.toggle('kl-narrow', sheet.clientWidth < (r.classList.contains('kl-item') ? 840 : 680) * zoom / 100 + 180);
                top.style.width = sheet.clientWidth + 'px';
                top.firstElementChild.style.width = sheet.scrollWidth + 'px';
                top.scrollLeft = sheet.scrollLeft;
            };
            const schedule = () => {
                cancelAnimationFrame(frame);
                frame = requestAnimationFrame(sync)
            };
            new ResizeObserver(schedule).observe(sheet);
            top.addEventListener('pointerdown', () => {
                topActive = true
            });
            top.addEventListener('pointerenter', () => {
                topActive = true
            });
            top.addEventListener('pointerleave', () => {
                topActive = false
            });
            sheet.addEventListener('pointerenter', () => {
                topActive = false
            });
            top.addEventListener('focusin', () => {
                topActive = true
            });
            top.addEventListener('focusout', () => {
                topActive = false
            });
            top.addEventListener('scroll', () => {
                if (topActive && Math.abs(sheet.scrollLeft - top.scrollLeft) > 1) sheet.scrollLeft = top
                    .scrollLeft
            }, {
                passive: true
            });
            sheet.addEventListener('scroll', () => {
                if (!topActive && Math.abs(top.scrollLeft - sheet.scrollLeft) > 1) top.scrollLeft = sheet
                    .scrollLeft
            }, {
                passive: true
            });
            r.querySelectorAll('[data-zoom]').forEach(b => b.onclick = () => {
                zoom = b.dataset.zoom === 'reset' ? 100 : Math.max(60, Math.min(150, zoom + Number(b.dataset
                    .zoom)));
                canvas.style.zoom = zoom / 100;
                r.querySelector('#kl-zoom').textContent = zoom + '%';
                schedule()
            });
            const modal = r.querySelector('#kl-modal');

            function open(id) {
                const panels = Array.from(r.querySelectorAll('[data-panel]'));
                const grouped = id.startsWith('p-') || id.startsWith('k-');
                const item = panels.find(p => p.dataset.panel === id);
                const group = grouped ? id : item?.dataset.group;
                const showGroup = grouped || (@json($mode) === 'group' && !!group);
                r.querySelector('#kl-group-nav').hidden = !showGroup;
                r.querySelectorAll('[data-group-row]').forEach(t => t.hidden = !showGroup || t.dataset.groupRow !==
                    group);
                panels.forEach(p => p.hidden = grouped || p.dataset.panel !== id);
                r.querySelectorAll('tr[data-id]').forEach(t => t.classList.toggle('selected', t.dataset.id === (
                    showGroup ? group : id)));
                if (!modal.open) modal.showModal();
            }
            r.addEventListener('click', e => {
                const item = e.target.closest('[data-open-item]');
                if (item) {
                    open(item.dataset.openItem);
                    return;
                }
                const tr = e.target.closest('tr[data-id]');
                if (tr && !e.target.closest('a,button,input,select,textarea')) open(tr.dataset.id)
            });
            r.querySelector('#kl-back').onclick = () => modal.close();
            modal.addEventListener('submit', () => {
                sessionStorage.setItem('kl-reopen', modal.querySelector('[data-panel]:not([hidden])').dataset
                    .panel)
            });
            const reopen = sessionStorage.getItem('kl-reopen');
            sessionStorage.removeItem('kl-reopen');
            if (reopen && Array.from(r.querySelectorAll('[data-panel]')).some(p => p.dataset.panel === reopen)) open(
                reopen);
            const linkDialog=r.querySelector('#kl-link-modal'), lf=r.querySelector('#kl-link-form');
            const detail=lf.elements.finance_detail_id, save=lf.querySelector('[type=submit]'), msg=r.querySelector('#kl-link-message');
            let panelId, generation=0;
            const reset=()=>{generation++;detail.replaceChildren();detail.hidden=true;save.disabled=true;msg.textContent='';};
            r.addEventListener('click',e=>{const b=e.target.closest('[data-manual-link]');if(!b)return;
                lf.reset();reset();panelId=b.dataset.panelId;lf.action=@json(url('/kreditor/mutasi'))+'/'+b.dataset.manualLink+'/manual-link';
                r.querySelector('#kl-link-amount').textContent='Nominal: Rp '+b.dataset.amount;linkDialog.showModal();});
            lf.elements.finance_pengajuan_id.addEventListener('input',reset);
            r.querySelector('#kl-link-close').onclick=()=>{reset();linkDialog.close();};
            r.querySelector('#kl-find-finance').onclick=async()=>{reset();if(!lf.elements.finance_pengajuan_id.reportValidity())return;const token=generation;
                try {const res=await fetch(lf.action+'?finance_pengajuan_id='+encodeURIComponent(lf.elements.finance_pengajuan_id.value),{headers:{Accept:'application/json'}});const data=await res.json();if(token!==generation)return;if(!res.ok)throw Error(data.message||'Pencarian gagal');
                    for(const d of data.details){const o=new Option(d.label,d.id);detail.add(o);}detail.hidden=false;save.disabled=!detail.options.length;msg.textContent=save.disabled?'Tidak ada detail yang cocok.':'Periksa detail sebelum Save Link.';
                }catch(e){if(token===generation)msg.textContent=e.message;}};
            lf.addEventListener('submit',e=>{if(save.disabled||!confirm('Tautkan detail Finance yang dipilih?')){e.preventDefault();return;}sessionStorage.setItem('kl-reopen',panelId);save.disabled=true;});
            sync()
        })();
    </script>
@endsection
