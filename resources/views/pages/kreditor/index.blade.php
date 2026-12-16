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

            .nw-kreditor .nw-scroll-top {
                overflow-x: auto;
                overflow-y: hidden;
                height: 18px;
            }

            .nw-kreditor .nw-scroll-top>div {
                height: 1px;
            }

            .nw-kreditor .nw-scroll-body {
                overflow: auto;
                max-height: 70vh;
            }

            .nw-kreditor .nw-approved-table {
                border-collapse: separate;
                border-spacing: 0;
                table-layout: fixed;
                margin-bottom: 0;
            }

            .nw-kreditor .nw-approved-table th,
            .nw-kreditor .nw-approved-table td {
                white-space: normal;
                overflow-wrap: anywhere;
                vertical-align: middle;
            }

            .nw-kreditor .nw-approved-table thead {
                position: sticky;
                top: 0;
                z-index: 8;
            }

            .nw-kreditor .nw-approved-table thead th {
                background: #293c50;
                color: white;
            }

            .nw-kreditor .nw-approved-table .nw-freeze {
                position: sticky;
                left: var(--fl);
                background: #fff;
                z-index: 3;
            }

            .nw-kreditor .nw-approved-table thead .nw-freeze {
                background: #293c50;
                color: white;
                z-index: 9;
            }

            .nw-approved-table .nw-f1 {
                --fl: 0px;
            }

            .nw-approved-table .nw-source-pr {
                --fl: 150px;
            }

            .nw-approved-table .nw-f2 {
                --fl: 150px;
            }

            .nw-approved-table .nw-f3 {
                --fl: 255px;
            }

            .nw-approved-table .nw-f4 {
                --fl: 385px;
                box-shadow: 3px 0 4px #0002;
            }

            .nw-has-source .nw-f2 {
                --fl: 250px;
            }

            .nw-has-source .nw-f3 {
                --fl: 355px;
            }

            .nw-has-source .nw-f4 {
                --fl: 485px;
            }

            .nw-pay-line {
                display: grid;
                grid-template-columns: minmax(0, 1fr) 105px;
                gap: 8px;
                text-align: left;
                width: 100%;
            }

            .nw-pay-line> :last-child {
                text-align: right;
            }

            .nw-kreditor .nw-approved-table .btn {
                white-space: normal;
                overflow-wrap: anywhere;
            }
        </style>
        <style>
            .nw-kreditor .nw-headbar,
            .nw-kreditor .nw-toolbar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                flex-wrap: wrap;
            }

            .nw-kreditor .nw-headbar {
                margin-bottom: 10px;
            }

            .nw-kreditor .nw-headbar h4 {
                margin: 0;
                font-size: 20px;
                line-height: 1.35;
            }

            .nw-kreditor .nw-head-actions,
            .nw-kreditor .nw-filters {
                display: flex;
                align-items: center;
                gap: 8px;
                flex-wrap: wrap;
            }

            .nw-kreditor .nw-head-actions .btn,
            .nw-kreditor .nw-filters .btn {
                margin: 0 !important;
                white-space: nowrap;
            }

            .nw-kreditor .nw-toolbar {
                padding: 8px 0;
                border-top: 1px solid #d9dee5;
                margin-bottom: 8px;
            }

            .nw-kreditor .nw-toolbar .nav {
                display: flex;
                flex-wrap: wrap;
                gap: 4px;
                margin: 0 !important;
                border: 0;
            }

            .nw-kreditor .nw-toolbar .nav-link {
                padding: 7px 10px;
                font-size: 13px;
                margin: 0;
                white-space: nowrap;
            }

            .nw-kreditor .nw-filters form {
                display: flex;
                align-items: center;
                gap: 6px;
                flex-wrap: wrap;
                margin: 0 !important;
            }

            .nw-kreditor .nw-filters input[name=q] {
                width: 230px;
                max-width: 100%;
                margin: 0 !important;
            }

            @media(max-width:700px) {
                .nw-kreditor .nw-filters {
                    width: 100%;
                }

                .nw-kreditor .nw-filters form {
                    flex: 1 1 240px;
                }

                .nw-kreditor .nw-filters input[name=q] {
                    flex: 1;
                    min-width: 100px;
                    width: 160px;
                }
            }
        </style>
        <div class="nw-headbar mt-4">
            <h4>Submission Pengajuan - Approved</h4>
            <div class="nw-head-actions">
                <a class="btn btn-outline-primary mb-2" href="{{ route('kreditor.ledger') }}">Kreditor DB ↗</a>
                <form id="register-ledger" method="POST" action="{{ route('kreditor.register') }}"
                    data-purchase="{{ $tab === 'purchase' ? '1' : '0' }}" onsubmit="return nwRegisterLedger(this)">@csrf<input
                        type="hidden" name="confirmed" value="1"></form>
                <button type="submit" form="register-ledger" class="btn btn-success mb-2">Add selected to Kreditor</button>
            </div>
        </div>
        <div class="nw-toolbar">
            <div class="nav nav-tabs mb-3">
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
                        value="{{ $tab }}">
                    @if (request()->filled('focus'))
                        <input type="hidden" name="focus" value="{{ request('focus') }}">
                    @endif
                    <input name="q" class="form-control mr-2" value="{{ request('q') }}"
                        placeholder="Supplier / Description / ID">
                    <button class="btn btn-primary">Search</button>
                </form>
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
            $displayGroups = $grouped
                ? $rows->groupBy('pengajuan_id')
                : collect($rows->items())->mapWithKeys(fn($k) => [$k->id => collect([$k])]);
        @endphp
        <style>
            .nw-amount {
                white-space: nowrap !important;
                font-variant-numeric: tabular-nums;
            }

            .nw-id-cell {
                padding: 10px 8px !important;
                text-align: center;
            }

            .nw-id-stack {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 5px;
            }

            .nw-add-label {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 5px;
                margin: 0 0 3px;
                font-size: 12px;
                white-space: nowrap;
                cursor: pointer;
            }

            .nw-add-label input {
                margin: 0;
                flex-shrink: 0;
            }

            .nw-id-stack a {
                font-size: 12px;
                white-space: nowrap;
            }

            .nw-empty-state {
                min-height: 320px;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                text-align: center;
                padding: 24px;
                background: #fff;
                border: 1px solid #d9dee5;
                gap: 10px;
            }

            .nw-empty-state strong {
                font-size: 18px;
            }

            .nw-empty-state p {
                margin: 0 0 6px;
                color: #64748b;
                max-width: 460px;
            }
        </style>
        @if ($displayGroups->isEmpty())
            <div class="nw-empty-state">
                <strong>Tidak ada data pengajuan</strong>
                <p>Ke halaman Kreditor Mutasi untuk melakukan drafting pengajuan Finance atau melihat detail.</p>
                <a class="btn btn-primary" href="{{ route('kreditor.ledger') }}">Go to Kreditor Mutasi ↗</a>
            </div>
        @else
            <div class="nw-scroll-top" aria-label="Horizontal table scroll">
                <div></div>
            </div>
            <div class="nw-scroll-body">
                <table
                    class="table table-sm table-bordered bg-white nw-approved-table {{ in_array($tab, ['nota', 'purchase'], true) ? 'nw-has-source' : '' }}">
                    <colgroup>
                        <col style="width:150px">
                        @if (in_array($tab, ['nota', 'purchase'], true))
                            <col style="width:100px">
                        @endif
                        <col style="width:105px">
                        <col style="width:130px">
                        <col style="width:175px">
                        <col style="width:115px">
                        <col style="width:100px">
                        <col style="width:115px">
                        <col style="width:100px">
                        <col style="width:100px">
                        <col style="width:240px">
                        <col style="width:110px">
                        <col style="width:135px">
                    </colgroup>
                    <thead>
                        <tr>
                            <th class="nw-freeze nw-f1">Pengajuan ID</th>
                            @if (in_array($tab, ['nota', 'purchase'], true))
                                <th class="nw-freeze nw-source-pr">Source PR ID</th>
                            @endif
                            <th class="nw-freeze nw-f2">
                                Tgl Pengajuan</th>
                            <th class="nw-freeze nw-f3">Approved Date</th>
                            <th class="nw-freeze nw-f4">Supplier / Vendor Name</th>
                            <th>Kategori</th>
                            <th>Tgl Invoice</th>
                            <th>Invoice/SPK</th>
                            <th>PO</th>
                            <th>Tgl JT</th>
                            <th>Keterangan / Description</th>
                            <th>No. Telepon</th>
                            <th>Pembelian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($displayGroups as $key => $items)
                            @php
                                $first = $items->first();
                            @endphp
                            <tr
                                class="{{ $tab === 'nota' && (int) request('focus') === (int) $first->pengajuan_id ? 'nw-focus-row' : '' }}">
                                <td class="nw-freeze nw-f1 nw-id-cell">
                                    <div class="nw-id-stack">
                                        @if (in_array($tab, ['nota', 'purchase', 'reimbursement'], true))
                                            <label class="nw-add-label"><input type="checkbox" class="ledger-select"
                                                    onchange="nwSelectLedger(this)"> <span>Add to Kreditor</span>
                                                @foreach ($items as $item)
                                                    <input type="hidden" form="register-ledger" name="ids[]"
                                                        value="{{ $item->id }}" disabled>
                                                @endforeach
                                            </label>
                                        @endif <strong>#{{ $first->pengajuan_id }}</strong><a
                                            target="_blank" rel="noopener"
                                            href="{{ url('/pengajuan') }}?ref={{ $first->pengajuan_id }}">Go to PR ↗</a>
                                    </div>
                                </td>
                                @if (in_array($tab, ['nota', 'purchase'], true))
                                    <td class="nw-freeze nw-source-pr">
                                        @if ($first->source_pr_id)
                                            <a target="_blank" rel="noopener"
                                                href="{{ url('/pengajuan') }}?ref={{ $first->source_pr_id }}">#{{ $first->source_pr_id }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                @endif
                                <td class="nw-freeze nw-f2">{{ $first->tgl_pengajuan }}</td>
                                <td class="nw-freeze nw-f3">{{ $first->approved_date }}</td>
                                <td class="nw-freeze nw-f4">
                                    {{ $items->pluck('supplier')->filter()->unique()->implode(', ') ?: '—' }}</td>
                                <td>{{ $items->pluck(in_array($tab, ['nota', 'purchase'], true) ? 'supplier' : 'kategori')->filter()->unique()->implode(', ') ?:'—' }}
                                </td>
                                @foreach (['tgl_invoice', 'no_invoice_spk', 'no_po', 'tgl_jt'] as $field)
                                    <td>{{ $items->pluck($field)->filter()->unique()->implode(', ') ?: '—' }}</td>
                                @endforeach
                                <td>{{ $items->pluck($grouped ? 'classification_description' : 'description')->filter()->unique()->implode('; ') ?:'—' }}
                                </td>
                                <td>{{ $items->pluck('no_telp')->filter()->unique()->implode(', ') ?: '—' }}</td>
                                <td class="text-right nw-amount">{{ number_format($items->sum('pembelian'), 2, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if ($grouped)
            {{ $groups->links() }}@else{{ $rows->links() }}
        @endif
    </div>
    <script>
        function nwSelectLedger(box) {
            const form = document.getElementById('register-ledger');
            if (box.checked && form.dataset.purchase === '1' && !confirm(
                    'Ini Purchase Request. Anda akan melakukan Add to Kreditor Mutasi DB?')) box.checked = false;
            box.parentElement.querySelectorAll('input[type=hidden]').forEach(x => x.disabled = !box.checked);
        }

        function nwRegisterLedger(form) {
            if (!document.querySelector('.ledger-select:checked')) {
                alert('Pilih item dahulu');
                return false;
            }
            return confirm(form.dataset.purchase === '1' ?
                'Konfirmasi: Add Purchase Request terpilih ke Kreditor Mutasi DB?' :
                'Are you sure? Register selected items as debt?');
        }
        (function() {
            document.querySelectorAll('.nw-scroll-body').forEach(function(body) {
                var top = body.previousElementSibling,
                    table = body.querySelector('table');
                if (!top || !table) return;
                var width = Array.from(table.querySelectorAll('col')).reduce(function(sum, col) {
                    return sum + parseFloat(col.style.width);
                }, 0);
                table.style.width = width + 'px';
                table.style.minWidth = width + 'px';

                function resize() {
                    top.firstElementChild.style.width = (body.scrollWidth + top.clientWidth - body
                        .clientWidth) + 'px';
                }
                top.addEventListener('scroll', function() {
                    if (body.scrollLeft !== top.scrollLeft) body.scrollLeft = top.scrollLeft;
                });
                body.addEventListener('scroll', function() {
                    if (top.scrollLeft !== body.scrollLeft) top.scrollLeft = body.scrollLeft;
                });
                resize();
                if (window.ResizeObserver) {
                    var observer = new ResizeObserver(resize);
                    observer.observe(body);
                    observer.observe(table);
                }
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
    </script>
@endsection
