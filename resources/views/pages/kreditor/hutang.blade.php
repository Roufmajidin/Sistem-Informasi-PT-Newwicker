@extends('master.master')
@section('content')
    <style>
        #hutang-report {
            font: 12px Calibri, Arial, sans-serif;
            color: #111;
            background: white;
            padding: 16px;
            --head: #405064;
            --line: #bfc2c6
        }

        #hutang-report * {
            box-sizing: border-box
        }

        #hutang-report h2 {
            font-size: 24px;
            margin: 0;
            text-align: center;
            color: #111
        }

        #hutang-report .top {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            align-items: start;
            gap: 12px
        }

        #hutang-report .summary {
            width: 100%;
            border-collapse: collapse;
            margin: 18px 0 8px
        }

        #hutang-report .summary td {
            background: var(--head);
            color: white;
            border: 1px solid white;
            padding: 3px 6px;
            font-weight: bold
        }

        #hutang-report .summary tr:last-child td {
            background: #f00000
        }

        #hutang-report .num {
            text-align: right;
            font-variant-numeric: tabular-nums;
            white-space: nowrap
        }

        #hutang-report .tools {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            margin: 10px 0
        }

        #hutang-report input,
        #hutang-report select,
        #hutang-report button {
            border: 1px solid #aaa;
            background: white;
            border-radius: 0;
            padding: 6px 9px;
            color: #111;
            font: inherit
        }

        #hutang-report .sheet {
            overflow: auto;
            max-height: 68vh;
            border: 1px solid var(--line)
        }

        #hutang-report .ledger {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
            min-width: 1100px
        }

        #hutang-report .ledger td,
        #hutang-report .ledger th {
            border-right: 1px solid var(--line);
            border-bottom: 1px solid var(--line);
            padding: 4px 6px
        }

        #hutang-report .ledger th {
            background: var(--head);
            color: white;
            text-align: center;
            position: sticky;
            top: 0;
            height: 28px;
            z-index: 2;
            font-weight: bold
        }

        #hutang-report .ledger thead tr:nth-child(2) th {
            top: 28px
        }

        #hutang-report tbody tr:nth-child(even) {
            background: #f4f6f8
        }

        #hutang-report tbody tr:hover {
            background: #fff7d6
        }

        #hutang-report tfoot td {
            position: sticky;
            bottom: 0;
            background: var(--head);
            color: white;
            font-weight: bold
        }

        #hutang-report .notice {
            color: #785400;
            margin: 8px 0
        }

        #hutang-report [hidden] {
            display: none !important
        }

        @media print {
            @page {
                size: A4 landscape;
                margin: 8mm
            }

            #hutang-report .tools {
                display: none
            }

            #hutang-report .sheet {
                overflow: visible;
                max-height: none
            }

            #hutang-report .ledger {
                min-width: 0;
                font-size: 9px
            }

            #hutang-report .ledger th,
            #hutang-report tfoot td {
                position: static
            }

            #hutang-report {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact
            }
        }

        #hutang-report .ht-history-link {
            border: 0;
            padding: 0;
            background: transparent;
            color: #1759aa;
            text-decoration: underline;
            cursor: pointer;
            font-weight: 600
        }

        #ht-history {
            width: min(1100px, 95vw);
            max-height: 85vh;
            border: 1px solid #aab2bc;
            padding: 0;
            color: #111;
            background: white;
            box-shadow: 0 12px 40px #0003
        }

        #ht-history::backdrop {
            background: #0006
        }

        #ht-history .hh-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 18px;
            border-bottom: 1px solid #ddd
        }

        #ht-history .hh-body {
            padding: 16px;
            overflow: auto;
            max-height: 65vh
        }

        #ht-history table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px
        }

        #ht-history th,
        #ht-history td {
            border: 1px solid #c4c9cf;
            padding: 7px
        }

        #ht-history th {
            background: #405064;
            color: white;
            position: sticky;
            top: 0
        }

        #ht-history .allocated {
            color: #1759aa;
            font-weight: bold;
        }

        #ht-history .hold {
            color: #a16207;
            background: #fff0ce;
            font-weight: bold
        }

        #ht-history .not-hold {
            color: #166534;
            background: #e8f5e9
        }

        #ht-history tfoot td {
            font-weight: bold;
            background: #e9edf1
        }

        #ht-history .hh-note {
            color: #666;
            margin: 10px 0
        }

        @media print {
            #ht-history {
                display: none !important
            }
        }
    </style>
    <div id="hutang-report">
        <div class="top"><strong>NewWicker</strong>
            <div>
                <h2>Laporan Hutang</h2>
                <div style="text-align:center;font-weight:bold">Current Date: {{ now()->format('d/m/Y') }}</div>
            </div>
            <table class="summary">
                <tr>
                    <td>TOTAL SPK</td>
                    <td class="num" id="ht-spk">0 SPK</td>
                </tr>
                <tr>
                    <td>GRAND TOTAL</td>
                    <td class="num" id="ht-summary-purchase">0.00</td>
                </tr>
                <tr>
                    <td>TOTAL TERBAYAR</td>
                    <td class="num" id="ht-summary-payment">0.00</td>
                </tr>
                <tr>
                    <td>ALLOCATED FINANCE</td>
                    <td class="num" id="ht-summary-allocated">0.00</td>
                </tr>
                <tr>
                    <td>SALDO / HUTANG</td>
                    <td class="num" id="ht-summary-balance">0.00</td>
                </tr>
            </table>
        </div>
        <div class="notice">Mutasi finance & reconsialisasi di spk draft payment modul.</div>
        <div class="tools"><input id="ht-search" placeholder="Cari supplier, SPK, PO..." type="search"><select
                id="ht-term">
                <option value="">Semua term</option>
                @foreach ($rows->pluck('term')->unique()->sort() as $term)
                    <option>{{ $term }}</option>
                @endforeach
            </select><button type="button" id="ht-reset">Reset</button><button type="button"
                onclick="window.print()">Print</button><span id="ht-count"></span></div>
        <div class="sheet">
            <table class="ledger">
                <thead>
                    <tr>
                        <th rowspan="2">NO</th>
                        <th rowspan="2">KATEGORY</th>
                        <th rowspan="2">TGL INVOICE</th>
                        <th rowspan="2">NO INVOICE/SPK</th>
                        <th rowspan="2">NO. PO</th>
                        <th rowspan="2">TANGGAL JT</th>
                        <th rowspan="2">NAMA SUPPLIER/PENGESUB</th>
                        <th colspan="3">MUTASI</th>
                        <th rowspan="2">SALDO AKHIR</th>
                        <th rowspan="2">TERM</th>
                    </tr>
                    <tr>
                        <th>PEMBELIAN</th>
                        <th>PEMBAYARAN AKTUAL</th>
                        <th>ALLOCATED FINANCE</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $r)
                        <tr data-purchase="{{ $r['purchase'] }}" data-payment="{{ $r['payment'] }}"
                            data-allocated="{{ $r['allocated'] }}" data-balance="{{ $r['balance'] }}"
                            data-term="{{ $r['term'] }}">
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $r['category'] }}</td>
                            <td>{{ $r['date'] ?: '-' }}</td>
                            <td>{{ $r['invoice'] }}</td>
                            <td>{{ $r['po'] }}</td>
                            <td>{{ $r['due'] ?: '-' }}</td>
                            <td>{{ $r['supplier'] }}</td>
                            <td class="num">{{ number_format($r['purchase'], 2, '.', ',') }}</td>
                            <td class="num"><button type="button" class="ht-history-link"
                                    data-spk="{{ $r['spk_id'] }}">{{ number_format($r['payment'], 2, '.', ',') }}</button>
                            </td>
                            <td class="num"><button type="button" class="ht-history-link"
                                    data-spk="{{ $r['spk_id'] }}">{{ number_format($r['allocated'], 2, '.', ',') }}</button>
                            </td>
                            <td class="num">{{ number_format($r['balance'], 2, '.', ',') }}</td>
                            <td>{{ $r['term'] }}</td>
                        </tr>
                    @empty<tr>
                            <td colspan="12">Tidak ada data SPK.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="7" style="text-align:right">GRAND TOTAL (FILTER)</td>
                        <td class="num" id="ht-purchase">0</td>
                        <td class="num" id="ht-payment">0</td>
                        <td class="num" id="ht-allocated">0</td>
                        <td class="num" id="ht-balance">0</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <dialog id="ht-history" aria-labelledby="hh-title">
        <div class="hh-head">
            <div><strong id="hh-title">SPK Payment History</strong>
                <div id="hh-meta"></div>
            </div><button type="button" id="hh-close" aria-label="Close">✕</button>
        </div>
        <div class="hh-body">
            <div class="hh-note">Timeline.</div>
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th>Keterangan</th>
                        <th>Nominal</th>
                        <th>Adjustment</th>
                        <th>Aktual</th>
                        <th>Status</th>
                        <th>Request</th>
                    </tr>
                </thead>
                <tbody id="hh-rows"></tbody>
                <tfoot>
                    <tr>
                        <td colspan="4">TOTAL MUTASI</td>
                        <td id="hh-total" class="num"></td>
                        <td id="hh-adjust" class="num"></td>
                        <td id="hh-actual" class="num"></td>
                        <td colspan="2"></td>
                    </tr>
                    <tr>
                        <td colspan="4">TOTAL HOLD</td>
                        <td id="hh-hold" class="num"></td>
                        <td colspan="4"></td>
                    </tr>
                    <tr>
                        <td colspan="4">TOTAL TERBAYAR</td>
                        <td id="hh-free" class="num"></td>
                        <td colspan="4"></td>
                    </tr>
                    <tr>
                        <td colspan="4">TOTAL ALLOCATED FINANCE</td>
                        <td id="hh-allocated" class="num"></td>
                        <td colspan="4"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </dialog>
    <script>
        (() => {
            const root = document.getElementById('hutang-report');
            if (!root) return;
            const get = id => root.querySelector('#ht-' + id),
                rows = [...root.querySelectorAll('tbody tr[data-balance]')],
                fmt = n => n.toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });

            function refresh() {
                let p = 0,
                    m = 0,
                    b = 0,
                    a = 0,
                    count = 0;
                const q = get('search').value.trim().toLowerCase(),
                    term = get('term').value;
                rows.forEach(r => {
                    const visible = r.textContent.toLowerCase().includes(q) && (!term || r.dataset.term ===
                        term);
                    r.hidden = !visible;
                    if (visible) {
                        r.cells[0].textContent = ++count;
                        p += Number(r.dataset.purchase);
                        m += Number(r.dataset.payment);
                        b += Number(r.dataset.balance);
                        a += Number(r.dataset.allocated);
                    }
                });
                for (const [k, v] of Object.entries({
                        purchase: p,
                        payment: m,
                        balance: b,
                        allocated: a,
                        "summary-allocated": a,
                        "summary-purchase": p,
                        "summary-payment": m,
                        "summary-balance": b
                    })) get(k).textContent = fmt(v);
                get('spk').textContent = count.toLocaleString('en-US') + ' SPK';
                get('count').textContent = count + ' SPK';
            }
            get('search').addEventListener('input', refresh);
            get('term').addEventListener('change', refresh);
            get('reset').addEventListener('click', () => {
                get('search').value = '';
                get('term').value = '';
                refresh();
            });
            refresh();
            const histories =
                {{ \Illuminate\Support\Js::from($rows->keyBy('spk_id')->map(fn($r) => ['invoice' => $r['invoice'], 'supplier' => $r['supplier'], 'history' => $r['history']])) }};
            const dialog = document.getElementById('ht-history'),
                el = id => document.getElementById('hh-' + id);
            root.addEventListener('click', e => {
                const btn = e.target.closest('.ht-history-link');
                if (!btn) return;
                const data = histories[btn.dataset.spk];
                if (!data) return;
                el('meta').textContent = data.invoice + ' · ' + data.supplier;
                el('rows').replaceChildren();
                let total = 0,
                    adjust = 0,
                    hold = 0,
                    free = 0,
                    actual = 0,
                    allocated = 0;
                data.history.forEach((p, i) => {
                    total += p.is_allocated ? 0 : Number(p.amount);
                    actual += Number(p.actual || 0);
                    allocated += Number(p.allocated || 0);
                    adjust += p.adjustment;
                    if (p.hold) hold += p.amount;
                    else free += Number(p.actual || 0);
                    const tr = document.createElement('tr');
                    [i + 1, p.date || '-', p.note || '-', (p.description || '-') + (p.finance_id ?
                        ' · FIN #' + p.finance_id : ''), fmt(p.amount), fmt(p
                        .adjustment), fmt(Number(p.actual || 0)), p.is_allocated ? 'ALLOCATED' : (p
                        .hold ? 'HOLD' : 'NOT HOLD'), p.request ? 'Request' + (p
                        .pr_id ? ' #' + p.pr_id : '') : 'Non-request'].forEach((v, j) => {
                        const td = document.createElement('td');
                        td.textContent = v;
                        if (j === 4 || j === 5 || j === 6) td.className = 'num';
                        if (j === 7) td.className = p.is_allocated ? 'allocated' : (p.hold ?
                            'hold' : 'not-hold');
                        tr.append(td);
                    });
                    el('rows').append(tr);
                });
                if (!data.history.length) {
                    const tr = document.createElement('tr'),
                        td = document.createElement('td');
                    td.colSpan = 9;
                    td.textContent = 'Belum ada mutasi pembayaran.';
                    tr.append(td);
                    el('rows').append(tr);
                }
                for (const [k, v] of Object.entries({
                        total,
                        adjust,
                        hold,
                        free,
                        actual,
                        allocated
                    })) el(k).textContent = fmt(v);
                if (!dialog.open) dialog.showModal();
            });
            el('close').addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', e => {
                if (e.target === dialog) dialog.close();
            });
        })();
    </script>
@endsection
