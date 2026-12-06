@extends('master.master')
@section('title', 'Kreditor')
@section('content')
    <style>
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
        </style>
        <h4>Submission Pengajuan - Approved</h4>
        <div class="nav nav-tabs mb-3">
            @foreach (['purchase' => 'Purchase Req', 'nota' => 'Payment Req', 'reimbursement' => 'Reimbursement (Mr Ley)', 'lembur' => 'Pengajuan Lembur (Coming Soon)'] as $key => $label)
                <a class="nav-link {{ $tab === $key ? 'active' : '' }}"
                    @if ($tab === $key) aria-current="page" @endif
                    href="{{ route('kreditor.index', ['tab' => $key, 'q' => request('q')]) }}">{{ $label }}</a>
            @endforeach
            {{-- <span class="nav-link disabled">Kontrabon <small>Coming Soon</small></span> --}}
            <span class="nav-link disabled"
                aria-disabled="true">SPK <small>Coming Soon</small></span>
        </div>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        <form method="GET" class="form-inline mb-3"><input type="hidden" name="tab" value="{{ $tab }}"><input
                name="q" class="form-control mr-2" value="{{ request('q') }}"
                placeholder="Supplier / Description / ID"><button class="btn btn-primary">Search</button></form>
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
        <div style="overflow:auto;max-height:75vh">
            <table class="table table-bordered table-sm bg-white nw-approved-table"
                style="min-width:2370px;table-layout:fixed">
                <thead style="position:sticky;top:0;background:#293c50;color:white;z-index:2">
                    <tr>
                        <th rowspan="2" class="nw-freeze nw-f1">Pengajuan ID</th>
                        <th rowspan="2" class="nw-freeze nw-f2">Tgl Pengajuan</th>
                        <th rowspan="2" class="nw-freeze nw-f3">Approved Date</th>
                        <th rowspan="2" class="nw-freeze nw-f4">Supplier / Vendor Name</th>
                        <th rowspan="2">Kategori</th>
                        <th rowspan="2">Tgl Invoice</th>
                        <th rowspan="2">Invoice/SPK</th>
                        <th rowspan="2">PO</th>
                        <th rowspan="2">Tgl JT</th>
                        <th rowspan="2">Supplier / Description</th>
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
                        <tr>
                            <td class="nw-freeze nw-f1">#{{ $k->pengajuan_id }}</td>
                            <td class="nw-freeze nw-f2">{{ $k->tgl_pengajuan }}</td>
                            <td class="nw-freeze nw-f3">{{ $k->approved_date }}</td>
                            <td class="nw-freeze nw-f4">
                                {{ trim((string) ($k->supplier ?? '')) !== '' ? $k->supplier : '—' }}</td>
                            <td>{{ $k->kategori }}</td>
                            <td>{{ $k->tgl_invoice }}</td>
                            <td>{{ $k->no_invoice_spk }}</td>
                            <td>{{ $k->no_po }}</td>
                            <td>{{ $k->tgl_jt }}</td>
                            <td>{{ $k->supplier }}<br><small>{{ $k->description }}</small></td>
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
        @foreach ($rows as $k)
            <dialog id="kr-{{ $k->id }}"
                style="width:min(900px,95vw);border:1px solid #ccc;border-radius:8px;padding:20px"><button type="button"
                    class="close" onclick="this.closest('dialog').close()">×</button>
                <h5>Payment History #{{ $k->pengajuan_id }}</h5>
                <p>{{ $k->description }}</p>
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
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
                @if ($k->pengajuan_id && $k->source_type !== 'kontrabon' && $available > 0)
                    <form method="POST" action="{{ route('kreditor.payment', $k->id) }}">
                        @csrf<label>Tanggal</label><input class="form-control" type="date" name="tanggal"
                            required><label>Amount</label><input class="form-control" type="number" name="nominal"
                            max="{{ $available }}" min="0.01" step="0.01" required><label>Keterangan</label>
                        <textarea class="form-control" name="keterangan"></textarea><button class="btn btn-primary mt-3">Record Payment to Draft</button>
                </form>@else<p>Payment integration menunggu tahap Finance.</p>
                @endif
            </dialog>
        @endforeach
    </div>
@endsection
