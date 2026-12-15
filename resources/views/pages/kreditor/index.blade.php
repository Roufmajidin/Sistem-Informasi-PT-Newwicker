@extends('master.master')
@section('title', 'Kreditor')
@section('content')
    <style>
        .nw-desc-pop {
            padding: 8px;
            background: #f0f5ff;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .nw-kreditor table th,
        .nw-kreditor table td {
            border: 1px solid #333 !important
        }

        .nw-kreditor table thead {
            background: white !important;
            color: #111 !important
        }
    </style>
    <div class="container-fluid py-3 nw-kreditor">

        <style>
            .nw-kreditor .nav-tabs .nav-link.active {
                background: #007bff !important;
                color: #fff !important;
                border-color: #007bff !important;
                border-radius: 4px;
            }

            .nw-kreditor .nav-tabs .nav-link {
                margin-right: 4px;
            }

            .nw-kreditor .nw-scroll-top { overflow-x:auto; overflow-y:hidden; height:18px; }
            .nw-kreditor .nw-scroll-top > div { height:1px; }
            .nw-kreditor .nw-scroll-body { overflow:auto; max-height:70vh; }
            .nw-kreditor .nw-approved-table { border-collapse:separate; border-spacing:0; table-layout:fixed; margin-bottom:0; }
            .nw-kreditor .nw-approved-table th, .nw-kreditor .nw-approved-table td { white-space:normal; overflow-wrap:anywhere; vertical-align:middle; }
            .nw-kreditor .nw-approved-table thead { position:sticky; top:0; z-index:8; }
            .nw-kreditor .nw-approved-table thead th { background:#293c50; color:white; }
            .nw-kreditor .nw-approved-table .nw-freeze { position:sticky; left:var(--fl); background:#fff; z-index:3; }
            .nw-kreditor .nw-approved-table thead .nw-freeze { background:#293c50; color:white; z-index:9; }
            .nw-approved-table .nw-f1 { --fl:0px; }
            .nw-approved-table .nw-source-pr { --fl:100px; }
            .nw-approved-table .nw-f2 { --fl:100px; }
            .nw-approved-table .nw-f3 { --fl:205px; }
            .nw-approved-table .nw-f4 { --fl:335px; box-shadow:3px 0 4px #0002; }
            .nw-has-source .nw-f2 { --fl:200px; }
            .nw-has-source .nw-f3 { --fl:305px; }
            .nw-has-source .nw-f4 { --fl:435px; }
            .nw-pay-line { display:grid; grid-template-columns:minmax(0,1fr) 105px; gap:8px; text-align:left; width:100%; }
            .nw-pay-line > :last-child { text-align:right; }
            .nw-kreditor .nw-approved-table .btn { white-space:normal; overflow-wrap:anywhere; }
        </style>
        <style>
.nw-kreditor .nw-headbar,.nw-kreditor .nw-toolbar{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;}
.nw-kreditor .nw-headbar{margin-bottom:10px;}
.nw-kreditor .nw-headbar h4{margin:0;font-size:20px;line-height:1.35;}
.nw-kreditor .nw-head-actions,.nw-kreditor .nw-filters{display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
.nw-kreditor .nw-head-actions .btn,.nw-kreditor .nw-filters .btn{margin:0!important;white-space:nowrap;}
.nw-kreditor .nw-toolbar{padding:8px 0;border-top:1px solid #d9dee5;margin-bottom:8px;}
.nw-kreditor .nw-toolbar .nav{display:flex;flex-wrap:wrap;gap:4px;margin:0!important;border:0;}
.nw-kreditor .nw-toolbar .nav-link{padding:7px 10px;font-size:13px;margin:0;white-space:nowrap;}
.nw-kreditor .nw-filters form{display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin:0!important;}
.nw-kreditor .nw-filters input[name=q]{width:230px;max-width:100%;margin:0!important;}
@media(max-width:700px){.nw-kreditor .nw-filters{width:100%;}.nw-kreditor .nw-filters form{flex:1 1 240px;}.nw-kreditor .nw-filters input[name=q]{flex:1;min-width:100px;width:160px;}}
</style>
<div class="nw-headbar mt-4"><h4>Submission Pengajuan - Approved</h4><div class="nw-head-actions">
        <a class="btn btn-outline-primary mb-2" href="{{ route('kreditor.ledger') }}">Kreditor DB ↗</a>
        <form id="register-ledger" method="POST" action="{{ route('kreditor.register') }}" onsubmit="return document.querySelector('.ledger-select:checked') ? confirm('Are you sure? Register selected items as debt?') : (alert('Pilih item dahulu'),false)">@csrf<input type="hidden" name="confirmed" value="1"></form>
        <button type="submit" form="register-ledger" class="btn btn-success mb-2" onclick="if(!document.querySelector('.ledger-select:checked')){alert('Pilih item dahulu');return false;} document.getElementById('register-ledger').onsubmit=()=>confirm('Are you sure? Register selected items as debt?');">Add selected to Kreditor</button>
        </div></div>
<div class="nw-toolbar"><div class="nav nav-tabs mb-3">
            @foreach (['purchase' => 'Purchase Req', 'nota' => 'Payment Req', 'reimbursement' => 'Reimbursement (Mr Ley)', 'lembur' => 'Pengajuan Lembur (Coming Soon)'] as $key => $label)
                <a class="nav-link {{ $tab === $key ? 'active' : '' }}"
                    @if ($tab === $key) aria-current="page" @endif
                    href="{{ route('kreditor.index', ['tab' => $key, 'q' => request('q')]) }}">{{ $label }}</a>
            @endforeach
            {{-- <span class="nav-link disabled">Kontrabon <small>Coming Soon</small></span> --}}
            <span class="nav-link disabled" aria-disabled="true">SPK <small>Coming Soon</small></span>
        </div>
        <div class="nw-filters">
            <form method="GET" class="form-inline mb-0"><input type="hidden" name="mode"
                    value="{{ $grouped ? 'group' : 'item' }}"><input type="hidden" name="tab"
                    value="{{ $tab }}">@if(request()->filled('focus'))<input type="hidden" name="focus" value="{{ request('focus') }}">@endif<input name="q" class="form-control mr-2" value="{{ request('q') }}"
                    placeholder="Supplier / Description / ID"><button class="btn btn-primary">Search</button></form>
            @if (in_array($tab, ['nota', 'purchase', 'reimbursement'], true))
                <a class="btn btn-outline-primary"
                    href="{{ route('kreditor.index', ['tab' => $tab, 'q' => request('q'), 'mode' => $grouped ? 'item' : 'group', 'focus' => request('focus')]) }}">{{ $grouped ? 'Per Item' : 'Klasifikasi' }}</a>
            @endif
        </div>
</div>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        @if ($tab === 'kontrabon')
            <details class="mb-3">
                <summary class="btn btn-outline-primary">+ Add Kontrabon</summary>
                <form method="POST" action="{{ route('kreditor.kontrabon') }}" class="row p-3">@csrf
                    @foreach (['supplier' => 'Supplier/Vendor', 'bank_account' => 'No Rek', 'account_name' => 'A/N', 'kategori' => 'Category', 'no_invoice_spk' => 'Invoice', 'no_po' => 'PO', 'description' => 'Description'] as $field => $label)
                        <div class="col-md-4 mb-2"><label>{{ $label }}</label><input class="form-control"
                                name="{{ $field }}" value="{{ old($field) }}"
                                @if (in_array($field, ['supplier', 'no_invoice_spk', 'description'])) required @endif></div>
                    @endforeach
                    <div class="col-md-4"><label>Invoice Date</label><input type="date" name="tgl_invoice" required
                            class="form-control"></div>
                    <div class="col-md-4"><label>Due Date</label><input type="date" name="tgl_jt" class="form-control">
                    </div>
                    <div class="col-md-4"><label>Pembelian</label><input type="number" step="0.01" min="0.01"
                            name="pembelian" required class="form-control"></div>
                    <div class="col-12 mt-2"><button class="btn btn-success">Simpan Kontrabon</button></div>
                </form>
            </details>
        @endif
        <style>
            .nw-kreditor tr.nw-focus-row>td {
                background: #ffe49a !important;
                color: #332600 !important;
            }
        </style>
        @if ($tab === 'nota' && request('focus'))
            <div class="alert alert-info">Payment Request #{{ (int) request('focus') }} @if ($rows->isEmpty())
                    — Belum tersedia di Kreditor (menunggu final approval atau belum ada item approved).
                @endif <a href="{{ route('kreditor.index', ['tab' => 'nota']) }}">Tampilkan semua</a>
            </div>
        @endif
        @php
            $financeId = fn($m) => $vendors->get($m->pengajuan_vendor_id)->finance_pengajuan_id ?? $m->finance_pengajuan_id ?? null;
            $bucket = fn($m) => $m->status === 'posted' ? 'paid' : ($m->status === 'hold' ? 'hold' : ($m->status === 'pending' ? ($financeId($m) ? 'payment' : 'draft') : 'other'));
            $displayGroups = $grouped ? $rows->groupBy('pengajuan_id') : collect($rows->items())->mapWithKeys(fn($k) => [$k->id => collect([$k])]);
        @endphp
        <style>
            .nw-amount { white-space:nowrap!important; font-variant-numeric:tabular-nums; }
            .nw-kreditor dialog.nw-summary { width:min(1200px,96vw); max-height:85vh; overflow:auto; border:1px solid #c7d1dc; border-radius:6px; padding:20px; }
            .nw-summary::backdrop { background:#0005; }
            .nw-summary table th { background:#293c50;color:white; }
        </style>
        <div class="nw-scroll-top" aria-label="Horizontal table scroll"><div></div></div><div class="nw-scroll-body">
        <table class="table table-sm table-bordered bg-white nw-approved-table {{ in_array($tab, ['nota','purchase'], true) ? 'nw-has-source' : '' }}">
            <colgroup><col style="width:100px">@if(in_array($tab,['nota','purchase'],true))<col style="width:100px">@endif<col style="width:105px"><col style="width:130px"><col style="width:175px"><col style="width:115px"><col style="width:100px"><col style="width:115px"><col style="width:100px"><col style="width:100px"><col style="width:240px"><col style="width:110px">@foreach(range(1,5) as $unused)<col style="width:135px">@endforeach<col style="width:100px"></colgroup>
            <thead><tr><th class="nw-freeze nw-f1">Pengajuan ID</th>@if(in_array($tab,['nota','purchase'],true))<th class="nw-freeze nw-source-pr">Source PR ID</th>@endif<th class="nw-freeze nw-f2">Tgl Pengajuan</th><th class="nw-freeze nw-f3">Approved Date</th><th class="nw-freeze nw-f4">Supplier / Vendor Name</th><th>Kategori</th><th>Tgl Invoice</th><th>Invoice/SPK</th><th>PO</th><th>Tgl JT</th><th>Keterangan / Description</th><th>No. Telepon</th><th>Pembelian</th><th>In Draft</th><th>In Payment</th><th>Paid</th><th>Saldo</th><th>Action</th></tr></thead>
            <tbody>
            @foreach($displayGroups as $key => $items)
                @php
                    $first = $items->first();
                    $records = $items->flatMap(fn($k) => $history->get($k->id, collect()));
                    $totals = $records->groupBy($bucket)->map(fn($list) => $list->sum('nominal'));
                    $balance = $items->sum('pembelian') - $totals->get('paid',0);
                @endphp
                <tr class="{{ $tab === 'nota' && (int) request('focus') === (int) $first->pengajuan_id ? 'nw-focus-row' : '' }}">
                    <td class="nw-freeze nw-f1">@if(in_array($tab,['nota','purchase','reimbursement'],true))<label><input type="checkbox" class="ledger-select" onchange="this.parentElement.querySelectorAll('input[type=hidden]').forEach(x=>x.disabled=!this.checked)"> Add @foreach($items as $item)<input type="hidden" form="register-ledger" name="ids[]" value="{{ $item->id }}" disabled>@endforeach</label><br>@endif #{{ $first->pengajuan_id }}<br><a target="_blank" rel="noopener" href="{{ url('/pengajuan') }}?ref={{ $first->pengajuan_id }}">Go to PR ↗</a></td>
                    @if(in_array($tab,['nota','purchase'],true))<td class="nw-freeze nw-source-pr">@if($first->source_pr_id)<a target="_blank" rel="noopener" href="{{ url('/pengajuan') }}?ref={{ $first->source_pr_id }}">#{{ $first->source_pr_id }}</a>@else — @endif</td>@endif
                    <td class="nw-freeze nw-f2">{{ $first->tgl_pengajuan }}</td><td class="nw-freeze nw-f3">{{ $first->approved_date }}</td><td class="nw-freeze nw-f4">{{ $items->pluck('supplier')->filter()->unique()->implode(', ') ?: '—' }}</td>
                    <td>{{ $items->pluck(in_array($tab,['nota','purchase'],true) ? 'supplier' : 'kategori')->filter()->unique()->implode(', ') ?: '—' }}</td>
                    @foreach(['tgl_invoice','no_invoice_spk','no_po','tgl_jt'] as $field)<td>{{ $items->pluck($field)->filter()->unique()->implode(', ') ?: '—' }}</td>@endforeach
                    <td>{{ $items->pluck($grouped ? 'classification_description' : 'description')->filter()->unique()->implode('; ') ?: '—' }}</td><td>{{ $items->pluck('no_telp')->filter()->unique()->implode(', ') ?: '—' }}</td>
                    <td class="text-right nw-amount">{{ number_format($items->sum('pembelian'),2,',','.') }}</td>
                    @foreach(['draft','payment','paid','saldo'] as $kind)
                        <td class="text-right nw-amount"><button type="button" class="btn btn-link btn-sm p-0" onclick="nwSummary('{{ $key }}','{{ $kind }}')">{{ number_format($kind === 'saldo' ? $balance : $totals->get($kind,0),2,',','.') }}</button></td>
                    @endforeach
                    <td><button type="button" class="btn btn-link btn-sm" onclick="nwSummary('{{ $key }}','all')">See Detail</button></td>
                </tr>
            @endforeach
            </tbody></table></div>
        @if($grouped){{ $groups->links() }}@else{{ $rows->links() }}@endif
        @foreach($displayGroups as $key => $items)
            <dialog class="nw-summary" id="nw-summary-{{ $key }}"><button type="button" class="close" onclick="this.closest('dialog').close()">×</button><h5 class="nw-summary-title">Detail</h5><p>#{{ $items->first()->pengajuan_id }}</p>
                <div class="nw-all-detail" hidden>
                <table class="nw-filter-detail table table-bordered table-sm"><thead><tr><th>Supplier / Vendor</th><th>Description</th><th>Pembelian</th><th>Tanggal</th>@if(in_array($tab,['nota','purchase'],true))<th>Source</th>@endif<th>Amount</th><th>Keterangan</th><th>Status</th><th>Finance Submission</th><th>Action</th><th>Saldo</th></tr></thead>
                @foreach($items as $k)
                    @php
                        $h = $history->get($k->id, collect());
                        $remaining = $k->pembelian - $h->where('status','posted')->sum('nominal');
                        $availableInline = max(0, round($k->pembelian - $h->whereIn('status',['pending','hold','posted'])->sum('nominal'),2));
                        $inlineLinks = $linkedPayments->get($k->pengajuan_divisi_id, collect());
                        $canRecordInline = $k->pengajuan_id && $k->source_type !== 'kontrabon' && $availableInline > 0 && ($tab !== 'purchase' || $inlineLinks->isEmpty());
                    @endphp
                    <tbody>
                    @foreach($h as $m)
                            <tr>
                                @if($loop->first)<td rowspan="{{ $h->count() }}">{{ $k->supplier ?: "—" }}</td><td rowspan="{{ $h->count() }}">{{ $k->description }}</td><td rowspan="{{ $h->count() }}" class="nw-amount">{{ number_format($k->pembelian,2,',','.') }}</td>@endif
                                <td>{{ $m->tanggal }}</td>
                                @if (in_array($tab, ['nota', 'purchase'], true))
                                    <td>{{ $m->source ?? '—' }}</td>
                                @endif
                                <td>{{ number_format($m->nominal, 2, ',', '.') }}</td>
                                <td>{{ $m->keterangan }}</td>
                                <td>{{ ['draft'=>'In Draft','payment'=>'In Payment','paid'=>'Paid','hold'=>'Hold'][$bucket($m)] ?? $m->status }}</td>
                                <td>@php $v = $vendors->get($m->pengajuan_vendor_id); @endphp
                                    @if ($v && $v->finance_pengajuan_id)
                                        <a target="_blank" rel="noopener"
                                            href="{{ url('/pengajuan') }}?finance_detail={{ $v->finance_pengajuan_id }}">A-{{ $v->finance_pengajuan_id }}
                                            ↗</a><br><small>{{ $v->finance_status === 'approved' ? 'Approved' : 'Submitted · ' . ($v->finance_status ?? 'Waiting Approval') }}</small>
                                    @elseif($v)
                                        <span>{{ $v->status === 'hold' ? 'Hold' : 'Ready to Submit' }}</span><br><a
                                            href="{{ url('/pengajuan') }}" target="_blank" rel="noopener">Open Draft
                                            Finance ↗</a>
                                    @elseif($m->finance_pengajuan_id)
                                        <a target="_blank" rel="noopener"
                                            href="{{ url('/pengajuan') }}?finance_detail={{ $m->finance_pengajuan_id }}">A-{{ $m->finance_pengajuan_id }}
                                            ↗</a><br><small>{{ $finance->get($m->finance_pengajuan_id)?->status ?? 'Unknown' }}</small>
                                        @if ($m->status === 'pending' && $finance->get($m->finance_pengajuan_id)?->status === 'approved')
                                            <form method="POST" action="{{ route('kreditor.realize', $m->id) }}">
                                                @csrf<input type="date" name="tanggal" required
                                                    max="{{ date('Y-m-d') }}"><button
                                                    class="btn btn-sm btn-success">Record Realisasi</button></form>
                                        @endif
                                    @elseif(in_array($m->status, ['pending', 'hold', 'posted']) && !$m->pengajuan_vendor_id)
                                        <span>{{ $m->status === 'hold' ? 'Hold' : 'Ready to Submit' }}</span>
                                        @if ($m->status === 'posted')
                                            <small> · Realisasi lama</small>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    @if(in_array($m->status, ['pending','hold'], true) && !$m->pengajuan_vendor_id && !$m->finance_pengajuan_id && !$m->finance_detail_id)
                                        <form method="POST" action="{{ route('kreditor.payment.delete', $m->id) }}" onsubmit="return confirm('Are you sure? Delete this payment record from Draft Finance?')">
                                            @csrf @method('DELETE')<input type="hidden" name="confirmed" value="1"><button class="btn btn-outline-danger btn-sm">Delete</button>
                                        </form>
                                    @else <small class="text-muted">Locked</small> @endif
                                </td>
                                @if($loop->first)<td rowspan="{{ $h->count() }}" class="nw-amount">{{ number_format($remaining,2,',','.') }}</td>@endif
                            </tr>
                    @endforeach
                    @if($h->isEmpty())
                        <tr><td>{{ $k->supplier ?: '—' }}</td><td>{{ $k->description }}</td><td class="nw-amount">{{ number_format($k->pembelian,2,',','.') }}</td><td colspan="{{ in_array($tab,['nota','purchase'],true) ? 7 : 6 }}">Belum ada record pembayaran</td><td class="nw-amount">{{ number_format($remaining,2,',','.') }}</td></tr>
                    @endif
                    @if($canRecordInline || ($tab === 'purchase' && $inlineLinks->isNotEmpty()))
                        <tr><td colspan="{{ in_array($tab,['nota','purchase'],true) ? 11 : 10 }}"><button type="button" class="btn btn-link btn-sm" onclick="nwInlineRecord({{ $k->id }},this)">{{ $canRecordInline ? '+ Record Payment' : 'View linked Payment Request' }}</button><span class="text-muted">Available: Rp {{ number_format($availableInline,2,',','.') }}</span><div id="nw-inline-{{ $k->id }}" hidden></div></td></tr>
                    @endif
                    </tbody>
                @endforeach
                </table></div>
                <table class="table table-bordered table-sm"><thead><tr><th>Supplier / Vendor</th><th>Description</th><th>Tanggal</th><th>Nominal</th><th>Status</th><th>Finance Submission</th><th>Action</th></tr></thead><tbody>
                @foreach($items as $k)
                    @php
                        $h = $history->get($k->id,collect());
                        $remaining = $k->pembelian - $h->where('status','posted')->sum('nominal');
                        $active = $h->filter(fn($m) => in_array($bucket($m),['draft','payment','hold'],true));
                        $unallocated = $remaining - $active->sum('nominal');
                    @endphp
                    @foreach($h as $m)
                        @php
                            $kind = $bucket($m);
                            $ref = $financeId($m);
                        @endphp
                        <tr data-kind="{{ $kind }}"><td>{{ $k->supplier }}</td><td>{{ $k->description }}</td><td>{{ $m->tanggal }}</td><td class="text-right">{{ number_format($m->nominal,2,',','.') }}</td><td>{{ ['draft'=>'In Draft','payment'=>'In Payment','paid'=>'Paid','hold'=>'Hold'][$kind] ?? $m->status }}</td><td>@if($ref)<a target="_blank" rel="noopener" href="{{ url('/pengajuan') }}?finance_detail={{ $ref }}">A-{{ $ref }}</a>@else — @endif</td><td><button type="button" class="btn btn-link btn-sm" onclick="this.closest('dialog').querySelector('.nw-all-detail').hidden=false;this.closest('dialog').querySelector('.nw-filter-detail').hidden=true;this.closest('dialog').querySelector('.nw-summary-title').textContent='Detail Submission'">History</button></td></tr>
                    @endforeach
                    @if(abs($remaining)>0.005)
                        <tr data-kind="saldo"><td>{{ $k->supplier }}</td><td>{{ $k->description }}</td><td>—</td><td class="text-right">{{ number_format($remaining,2,',','.') }}</td><td>@foreach($active->groupBy($bucket) as $type => $alloc){{ ['draft'=>'In Draft','payment'=>'In Payment','hold'=>'Hold'][$type] }}: {{ number_format($alloc->sum('nominal'),2,',','.') }}; @endforeach @if(abs($unallocated)>0.005)Unallocated: {{ number_format($unallocated,2,',','.') }}@endif</td><td>—</td><td><button type="button" class="btn btn-link btn-sm" onclick="this.closest('dialog').querySelector('.nw-all-detail').hidden=false;this.closest('dialog').querySelector('.nw-filter-detail').hidden=true;this.closest('dialog').querySelector('.nw-summary-title').textContent='Detail Submission'">History</button></td></tr>
                    @endif
                    <tr data-kind="all"><td>{{ $k->supplier }}</td><td>{{ $k->description }}</td><td>—</td><td class="text-right">{{ number_format($k->pembelian,2,',','.') }}</td><td>Item total</td><td>—</td><td><button type="button" class="btn btn-link btn-sm" onclick="this.closest('dialog').querySelector('.nw-all-detail').hidden=false;this.closest('dialog').querySelector('.nw-filter-detail').hidden=true;this.closest('dialog').querySelector('.nw-summary-title').textContent='Detail Submission'">Record Payment / History</button></td></tr>
                @endforeach
                <tr class="nw-empty" hidden><td colspan="7">Tidak ada record.</td></tr></tbody></table>
            </dialog>
        @endforeach
        @foreach ($rows as $k)
            <dialog id="kr-{{ $k->id }}"
                style="width:min(900px,95vw);border:1px solid #ccc;border-radius:8px;padding:20px"><button type="button"
                    class="close" onclick="this.closest('dialog').close()">×</button>
                <h5>Payment History #{{ $k->pengajuan_id }}</h5>
                @php $prLinks = $linkedPayments->get($k->pengajuan_divisi_id, collect()); @endphp
                @if ($tab === 'purchase' && $prLinks->isNotEmpty())
                    <div class="alert alert-info nw-inline-link">Source Purchase Request ini memiliki Payment Request:
                        @foreach ($prLinks as $link)
                            <div class="d-flex justify-content-between align-items-center my-2"><span>ID:
                                    #{{ $link->payment_id }} ({{ $link->status }})</span><a
                                    class="btn btn-primary btn-sm"
                                    href="{{ route('kreditor.index', ['tab' => 'nota', 'focus' => $link->payment_id, 'mode' => 'item']) }}">Go
                                    to Payment Req →</a></div>
                        @endforeach
                    </div>
                @endif
                <p>{{ $k->description }}</p>
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            @if (in_array($tab, ['nota', 'purchase'], true))
                                <th>Source</th>
                            @endif
                            <th>Amount</th>
                            <th>Keterangan</th>
                            <th>Status</th>
                            <th>Finance Submission</th><th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($history->get($k->id, collect()) as $m)
                            <tr>
                                <td>{{ $m->tanggal }}</td>
                                @if (in_array($tab, ['nota', 'purchase'], true))
                                    <td>{{ $m->source ?? '—' }}</td>
                                @endif
                                <td>{{ number_format($m->nominal, 2, ',', '.') }}</td>
                                <td>{{ $m->keterangan }}</td>
                                <td>{{ $m->status }}</td>
                                <td>@php $v = $vendors->get($m->pengajuan_vendor_id); @endphp
                                    @if ($v && $v->finance_pengajuan_id)
                                        <a target="_blank" rel="noopener"
                                            href="{{ url('/pengajuan') }}?finance_detail={{ $v->finance_pengajuan_id }}">A-{{ $v->finance_pengajuan_id }}
                                            ↗</a><br><small>{{ $v->finance_status === 'approved' ? 'Approved' : 'Submitted · ' . ($v->finance_status ?? 'Waiting Approval') }}</small>
                                    @elseif($v)
                                        <span>{{ $v->status === 'hold' ? 'Hold' : 'Ready to Submit' }}</span><br><a
                                            href="{{ url('/pengajuan') }}" target="_blank" rel="noopener">Open Draft
                                            Finance ↗</a>
                                    @elseif($m->finance_pengajuan_id)
                                        <a target="_blank" rel="noopener"
                                            href="{{ url('/pengajuan') }}?finance_detail={{ $m->finance_pengajuan_id }}">A-{{ $m->finance_pengajuan_id }}
                                            ↗</a><br><small>{{ $finance->get($m->finance_pengajuan_id)?->status ?? 'Unknown' }}</small>
                                        @if ($m->status === 'pending' && $finance->get($m->finance_pengajuan_id)?->status === 'approved')
                                            <form method="POST" action="{{ route('kreditor.realize', $m->id) }}">
                                                @csrf<input type="date" name="tanggal" required
                                                    max="{{ date('Y-m-d') }}"><button
                                                    class="btn btn-sm btn-success">Record Realisasi</button></form>
                                        @endif
                                    @elseif(in_array($m->status, ['pending', 'hold', 'posted']) && !$m->pengajuan_vendor_id)
                                        <span>{{ $m->status === 'hold' ? 'Hold' : 'Ready to Submit' }}</span>
                                        @if ($m->status === 'posted')
                                            <small> · Realisasi lama</small>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    @if(in_array($m->status, ['pending','hold'], true) && !$m->pengajuan_vendor_id && !$m->finance_pengajuan_id && !$m->finance_detail_id)
                                        <form method="POST" action="{{ route('kreditor.payment.delete', $m->id) }}" onsubmit="return confirm('Are you sure? Delete this payment record from Draft Finance?')">
                                            @csrf @method('DELETE')<input type="hidden" name="confirmed" value="1"><button class="btn btn-outline-danger btn-sm">Delete</button>
                                        </form>
                                    @else <small class="text-muted">Locked</small> @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @php
    $available = max(
        0,
        round(
            $k->pembelian -
                $history->get($k->id, collect())->whereIn('status', ['pending', 'hold', 'posted'])->sum('nominal'),
            2
        )
    );
@endphp
                <p>Available: Rp {{ number_format($available, 2, ',', '.') }}</p>
                @if (
                    $k->pengajuan_id &&
                        $k->source_type !== 'kontrabon' &&
                        $available > 0 &&
                        ($tab !== 'purchase' || $prLinks->isEmpty()))
                    @if ($tab === 'purchase')
                        <div class="alert alert-warning nw-inline-warning">Item Purchase Request ini belum memiliki Payment Request aktif.
                            Anda akan Record Payment langsung?<div class="mt-2"><button type="button"
                                    class="btn btn-secondary btn-sm"
                                    onclick="if(this.closest('.nw-all-detail')){this.closest('.alert').hidden=true;}else{this.closest('dialog').close();}">Cancel</button> <button type="button"
                                    class="btn btn-primary btn-sm"
                                    onclick="this.closest('.alert').hidden=true;document.getElementById('kr-form-{{ $k->id }}').hidden=false">Yes,
                                    Record Payment</button></div>
                        </div>
                    @endif
                    <form id="kr-form-{{ $k->id }}" @if ($tab === 'purchase') hidden @endif
                        method="POST" action="{{ route('kreditor.payment', $k->id) }}">
                        @csrf
                        <div class="row">
                            <div class="{{ in_array($tab, ['nota', 'purchase'], true) ? 'col-md-6' : 'col-12' }}">
                                <label>Tanggal</label><input class="form-control" type="date" name="tanggal"
                                    value="{{ in_array($tab, ['nota', 'purchase'], true) ? now()->toDateString() : '' }}"
                                    required></div>
                            @if (in_array($tab, ['nota', 'purchase'], true))
                                <div class="col-md-6"><label>Source</label><select name="source" class="form-control"
                                        required>
                                        <option value="">Pilih source</option>
                                        <option value="Petty Cash">Petty Cash</option>
                                        <option value="TRF">TRF</option>
                                    </select></div>
                            @endif
                        </div><label>Amount</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">Rp.</span></div><input
                                class="form-control nw-rupiah" type="text" inputmode="decimal" autocomplete="off"
                                placeholder="0" data-max="{{ $available }}" required><input type="hidden"
                                name="nominal">
                        </div><label>Keterangan</label>
                        <textarea class="form-control" name="keterangan"></textarea><button class="btn btn-primary mt-3">Record Payment to Draft</button>
                    </form>
                @elseif($tab !== 'purchase' || $prLinks->isEmpty())
                    <p>Payment integration menunggu tahap Finance.</p>
                @endif
            </dialog>
        @endforeach
    </div>
    <script>
        window.nwSummary = function(key,kind){
            var dialog=document.getElementById('nw-summary-'+key); if(!dialog)return;
            dialog.querySelector('.nw-summary-title').textContent=({draft:'In Draft Finance',payment:'In Payment / Finance Submission',paid:'Recorded Payment',saldo:'Outstanding Balance',all:'Detail Submission'})[kind];
            dialog.querySelector('.nw-all-detail').hidden=kind!=='all';
            dialog.querySelector('.nw-filter-detail').hidden=kind==='all';
            var count=0; dialog.querySelectorAll('[data-kind]').forEach(function(row){row.hidden=row.dataset.kind!==kind; if(!row.hidden)count++;});
            dialog.querySelector('.nw-empty').hidden=count!==0; dialog.showModal();
        };
        window.nwInlineRecord=function(id,button){
            var target=document.getElementById('nw-inline-'+id), source=document.getElementById('kr-'+id);
            if(!target||!source)return;
            if(!target.dataset.loaded){
                source.querySelectorAll('.nw-inline-link,.nw-inline-warning,#kr-form-'+id).forEach(function(node){target.appendChild(node);});
                target.dataset.loaded='1';
            }
            target.hidden=!target.hidden;
        };
        (function() {
            document.querySelectorAll('.nw-scroll-body').forEach(function(body) {
                var top = body.previousElementSibling, table = body.querySelector('table');
                if (!top || !table) return;
                var width = Array.from(table.querySelectorAll('col')).reduce(function(sum,col){return sum + parseFloat(col.style.width);},0);
                table.style.width = width + 'px'; table.style.minWidth = width + 'px';
                function resize(){top.firstElementChild.style.width = (body.scrollWidth + top.clientWidth - body.clientWidth) + 'px';}
                top.addEventListener('scroll',function(){if(body.scrollLeft !== top.scrollLeft) body.scrollLeft=top.scrollLeft;});
                body.addEventListener('scroll',function(){if(top.scrollLeft !== body.scrollLeft) top.scrollLeft=body.scrollLeft;});
                resize(); if(window.ResizeObserver){var observer=new ResizeObserver(resize);observer.observe(body);observer.observe(table);}
            });
            function focusPayment() {
                var row = document.querySelector('.nw-focus-row');
                if (row) row.scrollIntoView({
                    block: 'center',
                    inline: 'nearest'
                });
            }
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', focusPayment);
            else focusPayment();
        })();
        document.querySelectorAll('.nw-rupiah').forEach(function(el) {
            var hidden = el.parentElement.querySelector('[name="nominal"]');

            function sync() {
                var parts = el.value.replace(/[^0-9,]/g, '').split(',');
                var whole = parts.shift().replace(/^0+(?=\d)/, '');
                var decimal = parts.join('').slice(0, 2);
                var hasComma = el.value.includes(',');
                el.value = whole.replace(/\B(?=(\d{3})+(?!\d))/g, '.') + (hasComma ? ',' + decimal : '');
                hidden.value = whole ? whole + (decimal ? '.' + decimal : '') : '';
                var n = Number(hidden.value);
                el.setCustomValidity(!hidden.value || n < 0.01 ? 'Masukkan nominal pembayaran.' : n > Number(el
                    .dataset.max) ? 'Nominal melebihi saldo tersedia.' : '');
            }
            el.addEventListener('input', sync);
            el.form.addEventListener('submit', function(e) {
                sync();
                if (!el.checkValidity()) {
                    e.preventDefault();
                    el.reportValidity();
                }
            });
        });
    </script>
@endsection
