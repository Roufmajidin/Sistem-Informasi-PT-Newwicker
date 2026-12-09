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

            .nw-kreditor .nw-approved-table {
                border-collapse: separate;
                border-spacing: 0;
            }

            .nw-kreditor .nw-approved-table .nw-freeze {
                position: sticky;
                box-sizing: border-box;
                width: var(--fw);
                min-width: var(--fw);
                max-width: var(--fw);
                left: var(--fl);
                overflow-wrap: anywhere;
                white-space: normal;
                background: #fff;
                z-index: 3;
            }

            .nw-kreditor .nw-approved-table thead {
                z-index: 5 !important;
            }

            .nw-kreditor .nw-approved-table thead .nw-freeze {
                background: #293c50;
                color: #fff;
                z-index: 6;
            }

            .nw-kreditor .nw-approved-table .nw-f1 {
                --fw: 140px;
                --fl: 0px;
            }

            .nw-kreditor .nw-approved-table .nw-f2 {
                --fw: 145px;
                --fl: 140px;
            }

            .nw-kreditor .nw-approved-table .nw-f3 {
                --fw: 190px;
                --fl: 285px;
            }

            .nw-kreditor .nw-approved-table .nw-f4 {
                --fw: 220px;
                --fl: 475px;
                box-shadow: 3px 0 4px #0002;
            }

            .nw-has-source .nw-source-pr {
                --fw: 140px;
                --fl: 140px;
            }

            .nw-has-source .nw-f2 {
                --fl: 280px !important;
            }

            .nw-has-source .nw-f3 {
                --fl: 425px !important;
            }

            .nw-has-source .nw-f4 {
                --fl: 615px !important;
            }
        </style>
        <h4>Submission Pengajuan - Approved</h4>
        <div class="nav nav-tabs mb-3">
            @foreach (['purchase' => 'Purchase Req', 'nota' => 'Payment Req', 'reimbursement' => 'Reimbursement (Mr Ley)', 'lembur' => 'Pengajuan Lembur (Coming Soon)'] as $key => $label)
                <a class="nav-link {{ $tab === $key ? 'active' : '' }}"
                    @if ($tab === $key) aria-current="page" @endif
                    href="{{ route('kreditor.index', ['tab' => $key, 'q' => request('q')]) }}">{{ $label }}</a>
            @endforeach
            {{-- <span class="nav-link disabled">Kontrabon <small>Coming Soon</small></span> --}}
            <span class="nav-link disabled" aria-disabled="true">SPK <small>Coming Soon</small></span>
        </div>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <form method="GET" class="form-inline mb-0"><input type="hidden" name="mode"
                    value="{{ $grouped ? 'group' : 'item' }}"><input type="hidden" name="tab"
                    value="{{ $tab }}"><input name="q" class="form-control mr-2" value="{{ request('q') }}"
                    placeholder="Supplier / Description / ID"><button class="btn btn-primary">Search</button></form>
            @if (in_array($tab, ['nota', 'purchase'], true))
                <a class="btn btn-outline-primary"
                    href="{{ route('kreditor.index', ['tab' => $tab, 'q' => request('q'), 'mode' => $grouped ? 'item' : 'group']) }}">{{ $grouped ? 'Per Item' : 'Klasifikasi' }}</a>
            @endif
        </div>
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
        @if ($grouped)
            <div style="overflow:auto">
                <table class="table table-sm table-bordered bg-white">
                    <thead style="background:#293c50!important;color:white!important">
                        <tr>
                            <th>Pengajuan ID</th>
                            <th>Source PR ID</th>
                            <th>Tgl Pengajuan</th>
                            <th>Approved Date</th>
                            <th>Supplier</th>
                            <th>Total Pembelian</th>
                            <th>Saldo</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows->groupBy('pengajuan_id') as $pid => $items)
                            <tr
                                class="{{ $tab === 'nota' && (int) request('focus') === (int) $pid ? 'nw-focus-row' : '' }}">
                                <td>#{{ $pid }}<br><a class="small text-primary" target="_blank"
                                        rel="noopener noreferrer"
                                        href="{{ url('/pengajuan') }}?ref={{ $pid }}">Go to PR ↗</a></td>
                                <td>
                                    @if ($items->first()->source_pr_id)
                                        #{{ $items->first()->source_pr_id }}
                                        <br><a class="small text-primary" target="_blank" rel="noopener noreferrer"
                                            href="{{ url('/pengajuan') }}?ref={{ $items->first()->source_pr_id }}">Go to
                                            PR ↗</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>{{ $items->first()->tgl_pengajuan }}</td>
                                <td>{{ $items->first()->approved_date }}</td>
                                <td>{{ $items->pluck('supplier')->unique()->implode(', ') }}</td>
                                <td>{{ number_format($items->sum('pembelian'), 2, ',', '.') }}</td>
                                <td>{{ number_format($items->sum(fn($k) => $k->pembelian - $history->get($k->id, collect())->where('status', 'posted')->sum('nominal')), 2, ',', '.') }}
                                </td>
                                <td><button type="button" class="btn btn-link"
                                        onclick="document.getElementById('kg-{{ $pid }}').showModal()">See Detail
                                        ({{ $items->count() }})</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>{{ $groups->links() }}
            @foreach ($rows->groupBy('pengajuan_id') as $pid => $items)
                <dialog id="kg-{{ $pid }}" style="width:95vw;max-width:95vw;border:1px solid #ccc;padding:20px">
                    <button type="button" class="close" onclick="this.closest('dialog').close()">×</button>
                    <h5>{{ $tab === 'purchase' ? 'Purchase Request' : 'Payment Request' }} #{{ $pid }}</h5>
                    <div style="overflow:auto">
                        <table class="table table-bordered table-sm">
                            <thead>
                                <tr>
                                    <th>Supplier / Vendor Name</th>
                                    <th>Kategori</th>
                                    <th>Invoice/SPK</th>
                                    <th>PO</th>
                                    <th>Description</th>
                                    <th>Pembelian</th>
                                    <th>Saldo</th>
                                    <th>Pembayaran</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $k)
                                    <tr>
                                        <td>{{ $k->supplier }}</td>
                                        <td>{{ $k->supplier }}</td>
                                        <td>{{ $k->no_invoice_spk }}</td>
                                        <td>{{ $k->no_po }}</td>
                                        <td>
                                            <details>
                                                <summary class="text-primary">See Detail</summary>
                                                <div class="nw-desc-pop">{{ $k->description }}</div>
                                            </details>
                                        </td>
                                        <td>{{ number_format($k->pembelian, 2, ',', '.') }}</td>
                                        <td>{{ number_format($k->pembelian - $history->get($k->id, collect())->where('status', 'posted')->sum('nominal'), 2, ',', '.') }}
                                        </td>
                                        <td><button type="button" class="btn btn-link"
                                                onclick="document.getElementById('kr-{{ $k->id }}').showModal()">Record
                                                Payment / History</button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </dialog>
            @endforeach
        @else
            <div style="overflow:auto;max-height:75vh">
                <table
                    class="table table-bordered table-sm bg-white nw-approved-table {{ in_array($tab, ['nota', 'purchase'], true) ? 'nw-has-source' : '' }}"
                    style="min-width:2370px;table-layout:fixed">
                    <thead style="position:sticky;top:0;background:#293c50;color:white;z-index:2">
                        <tr>
                            <th rowspan="2" class="nw-freeze nw-f1">Pengajuan ID</th>
                            @if (in_array($tab, ['nota', 'purchase'], true))
                                <th rowspan="2" class="nw-freeze nw-source-pr">Source PR ID</th>
                            @endif
                            <th rowspan="2" class="nw-freeze nw-f2">Tgl Pengajuan</th>
                            <th rowspan="2" class="nw-freeze nw-f3">Approved Date</th>
                            <th rowspan="2" class="nw-freeze nw-f4">Supplier / Vendor Name</th>
                            <th rowspan="2">Kategori</th>
                            <th rowspan="2">Tgl Invoice</th>
                            <th rowspan="2">Invoice/SPK</th>
                            <th rowspan="2">PO</th>
                            <th rowspan="2">Tgl JT</th>
                            <th rowspan="2">
                                {{ in_array($tab, ['nota', 'purchase'], true) ? 'Description' : 'Supplier / Description' }}
                            </th>
                            <th rowspan="2" style="min-width:160px">No. Telepon</th>
                            <th rowspan="2">Pembelian</th>
                            <th colspan="2" class="text-center">Pembayaran</th>
                            <th rowspan="2">Saldo</th>
                        </tr>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $k)
                            @php(
    $h = $history->get($k->id, collect())->whereIn('status', ['posted', 'pending', 'hold'])->values()
)
                            @php($saldo = round($k->pembelian - $h->where('status', 'posted')->sum('nominal'), 2))
                            <tr
                                class="{{ $tab === 'nota' && (int) request('focus') === (int) $k->pengajuan_id ? 'nw-focus-row' : '' }}">
                                <td class="nw-freeze nw-f1">#{{ $k->pengajuan_id }} @if ($k->pengajuan_id && in_array($tab, ['nota', 'purchase'], true))
                                        <br><a class="small text-primary" target="_blank" rel="noopener noreferrer"
                                            href="{{ url('/pengajuan') }}?ref={{ $k->pengajuan_id }}">Go to PR ↗</a>
                                    @endif
                                </td>
                                @if (in_array($tab, ['nota', 'purchase'], true))
                                    <td class="nw-freeze nw-source-pr">
                                        @if ($k->source_pr_id)
                                            #{{ $k->source_pr_id }}
                                            <br><a class="small text-primary" target="_blank" rel="noopener noreferrer"
                                                href="{{ url('/pengajuan') }}?ref={{ $k->source_pr_id }}">Go to PR ↗</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                @endif
                                <td class="nw-freeze nw-f2">{{ $k->tgl_pengajuan }}</td>
                                <td class="nw-freeze nw-f3">{{ $k->approved_date }}</td>
                                <td class="nw-freeze nw-f4">
                                    {{ trim((string) ($k->supplier ?? '')) !== '' ? $k->supplier : '—' }}</td>
                                <td>{{ in_array($tab, ['nota', 'purchase'], true) ? $k->supplier : $k->kategori }}</td>
                                <td>{{ $k->tgl_invoice }}</td>
                                <td>{{ $k->no_invoice_spk }}</td>
                                <td>{{ $k->no_po }}</td>
                                <td>{{ $k->tgl_jt }}</td>
                                <td>
                                    @if (in_array($tab, ['nota', 'purchase'], true))
                                        <details>
                                            <summary class="text-primary" style="cursor:pointer">See Detail</summary>
                                            <div class="nw-desc-pop">{{ $k->description }}</div>
                                        </details>@else{{ $k->supplier }}<br><small>{{ $k->description }}</small>
                                    @endif
                                </td>
                                <td>{{ $k->no_telp ?? '' }}</td>
                                <td class="text-right">{{ number_format($k->pembelian, 2, ',', '.') }}</td>
                                <td colspan="2"><button type="button" class="btn btn-link btn-sm p-0 w-100 text-left"
                                        onclick="document.getElementById('kr-{{ $k->id }}').showModal()">
                                        @forelse($h->take(2) as $m)
                                            <span class="d-flex justify-content-between"
                                                style="gap:16px;white-space:nowrap"><span>{{ $m->tanggal }} @if ($m->status != 'posted')
                                                        <small>({{ $m->status == 'hold' ? 'Hold' : 'Draft / Finance' }})</small>
                                                    @endif
                                                </span>
                                            <span>{{ number_format($m->nominal, 2, ',', '.') }}</span></span>@empty +
                                            Record
                                            Payment
                                            @endforelse @if ($h->count() > 2)
                                                <small>+ {{ $h->count() - 2 }} more</small>
                                            @endif
                                    </button>
                                </td>
                                <td class="text-right text-{{ $saldo == 0 ? 'success' : 'danger' }}">
                                    {{ number_format($saldo, 2, ',', '.') }} @if ($saldo == 0)
                                        <strong style="display:block;transform:rotate(-10deg)">LUNAS</strong>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>{{ $rows->links() }}
        @endif
        @foreach ($rows as $k)
            <dialog id="kr-{{ $k->id }}"
                style="width:min(900px,95vw);border:1px solid #ccc;border-radius:8px;padding:20px"><button type="button"
                    class="close" onclick="this.closest('dialog').close()">×</button>
                <h5>Payment History #{{ $k->pengajuan_id }}</h5>
                @php($prLinks = $linkedPayments->get($k->pengajuan_divisi_id, collect()))
                @if ($tab === 'purchase' && $prLinks->isNotEmpty())
                    <div class="alert alert-info">Source Purchase Request ini memiliki Payment Request:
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
                            <th>Finance Submission</th>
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
                                <td>@php($v = $vendors->get($m->pengajuan_vendor_id))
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
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @php(
    $available = max(
        0,
        round(
            $k->pembelian -
                $history->get($k->id, collect())->whereIn('status', ['pending', 'hold', 'posted'])->sum('nominal'),
            2
        )
    )
)
                <p>Available: Rp {{ number_format($available, 2, ',', '.') }}</p>
                @if (
                    $k->pengajuan_id &&
                        $k->source_type !== 'kontrabon' &&
                        $available > 0 &&
                        ($tab !== 'purchase' || $prLinks->isEmpty()))
                    @if ($tab === 'purchase')
                        <div class="alert alert-warning">Item Purchase Request ini belum memiliki Payment Request aktif.
                            Anda akan Record Payment langsung?<div class="mt-2"><button type="button"
                                    class="btn btn-secondary btn-sm"
                                    onclick="this.closest('dialog').close()">Cancel</button> <button type="button"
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
        (function() {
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
