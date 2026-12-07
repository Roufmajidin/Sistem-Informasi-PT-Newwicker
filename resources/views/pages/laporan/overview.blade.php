@extends('master.master')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-3 whov">

        <div class="whov-titlebar">

            <div>

                <div class="whov-eyebrow">WAREHOUSE · STOCK CONTROL</div>

                <h4>Warehouse Overview</h4>

                {{-- <p>Monitoring seluruh jenis stok yang sudah opname · Perhitungan cut-off opname terakhir</p> --}}

            </div>

            <span class="whov-pill"><i class="bi bi-check2-circle"></i> Has Opname Only</span>

        </div>
        
        <div class="row g-3 mb-3">

            <div class="col-6 col-xl-3">

                <div class="whov-kpi"><span class="whov-ico blue"><i class="bi bi-box-seam"></i></span>

                    <div><small>ITEM HAS

                            OPNAME</small><strong>{{ number_format($summary['items']) }}</strong><em>{{ number_format($summary['jenis']) }}

                            jenis stok</em></div>

                </div>

            </div>

            {{-- <div class="col-6 col-xl-3">

                <div class="whov-kpi"><span class="whov-ico green"><i class="bi bi-box-arrow-in-down"></i></span>

                    <div><small>TOTAL NILAI (has Opname)</small><strong>Rp

                            {{ number_format($summary['in_value'], 0, ',', '.') }}</strong><em>without bahan finishing</em>
                    </div>

                </div>

            </div> --}}

            <div class="col-6 col-xl-3">

                <div class="whov-kpi"><span class="whov-ico red"><i class="bi bi-box-arrow-up"></i></span>

                    <div><small>TOTAL PENGELUARAN (NILAI)</small><strong>Rp

                            {{ number_format($summary['out_value'], 0, ',', '.') }}</strong><em>Setelah cut-off opname</em>

                    </div>

                </div>

            </div>

            <div class="col-6 col-xl-3">

                <div class="whov-kpi"><span class="whov-ico purple"><i class="bi bi-wallet2"></i></span>

                    <div><small>SALDO STOK (NILAI)</small><strong>Rp

                            {{ number_format($summary['saldo_value'], 0, ',', '.') }}</strong><em>Qty saldo × harga

                            master</em></div>

                </div>

            </div>

        </div>

        <section class="whov-panel mb-3">

            <div class="whov-panel-head">

                <div>

                    <h6>Pergerakan Saldo & Pengeluaran Stok</h6>

                    <p>Stock Movement — Starting October 2026 · Has Opname · Saldo dan pengeluaran kumulatif</p>

                    {{-- <p>Akumulasi mingguan (Senin–Minggu) · opname + pemasukan − pengeluaran · 16 minggu terakhir</p> --}}

                </div>

                <button type="button" id="whov-movement-toggle" class="whov-unit" aria-pressed="false">Tampilkan Detail</button>
            </div>

            <div id="whov-movement" class="whov-gap-panel"></div>
            <div id="whov-movement-detail" class="whov-gap-grid" hidden></div>

        </section>

        <section class="whov-panel mb-3">

            <div class="whov-panel-head">

                <div>

                    <h6>Finishing Monitoring — Tomo &amp; Darto</h6>

                    <p>Invoice, pemotongan SPK, dan saldo kumulatif berdasarkan ledger monitoring Finishing</p>

                </div>

                <a class="whov-unit" href="{{ url('/produksi/monitoring-finishing') }}">Lihat Monitoring Finishing</a>

            </div>

            {{-- Dua widget, masing-masing berisi Total Invoice / Potongan Invoice / Saldo --}}

            <div class="row g-3 px-3 pt-3">

                @foreach (['tomo' => 'Tomo', 'darto' => 'Darto'] as $key => $label)
                    @php

                        $totalInvoice = (float) ($finishingTotals[$key . '_in'] ?? 0);

                        $totalPotongan = (float) ($finishingTotals[$key . '_out'] ?? 0);

                        $totalSaldo = $totalInvoice - $totalPotongan;

                    @endphp

                    <div class="col-12 col-lg-6">

                        <div class="whov-finishing-summary">

                            <div class="whov-finishing-summary-title">Finishing {{ $label }}</div>

                            <div class="whov-finishing-summary-grid">

                                <div><small>Total Invoice</small><strong>Rp

                                        {{ number_format($totalInvoice, 0, ',', '.') }}</strong></div>

                                <div><small>Potongan Invoice</small><strong>Rp

                                        {{ number_format($totalPotongan, 0, ',', '.') }}</strong></div>

                                <div><small>Saldo</small><strong>Rp {{ number_format($totalSaldo, 0, ',', '.') }}</strong>

                                </div>

                            </div>

                        </div>

                    </div>
                @endforeach

            </div>

            <div id="whov-finishing" class="whov-chart" style="min-height:370px"></div>

        </section>

        <section class="whov-panel mb-4">

            <div class="whov-panel-head whov-table-head">

                <div>

                    <h6>Detail Stok Has Opname</h6>

                    <p>Seluruh kategori bahan baku dan material yang sudah memiliki opname</p>

                </div>

                <span class="whov-unit">{{ number_format($stoks->total()) }} item</span>

            </div>

            <form method="GET" action="{{ route('warehouse.overview') }}" class="whov-filters">

                <div class="whov-tabs"><span class="whov-tab active"><i class="bi bi-check-circle"></i> Has Opname

                        <b>{{ number_format($summary['items']) }}</b></span></div>

                <div class="whov-search"><i class="bi bi-search"></i><input type="search" name="search"
                        value="{{ $search }}" placeholder="Cari kode / nama barang..."></div>

                <select name="jenis" aria-label="Filter jenis stok">

                    <option value="">Semua Jenis Stok</option>

                    @foreach ($jenisOptions as $opt)
                        <option value="{{ $opt }}" @selected($jenis === $opt)>{{ $opt }}</option>
                    @endforeach

                </select>

                <select name="sort_stok" aria-label="Analisis stok" title="Urutan analisis stok">

                    <option value="nama" @selected(($sortStok ?? 'nama') === 'nama')>Urut Nama Barang</option>

                    <option value="keluar_terbanyak" @selected(($sortStok ?? '') === 'keluar_terbanyak')>Pengeluaran Terbanyak</option>

                    <option value="lama_tidak_keluar" @selected(($sortStok ?? '') === 'lama_tidak_keluar')>Lama Tidak Keluar</option>

                </select>

                <select name="idle_days" aria-label="Minimal hari tanpa pengeluaran"
                    title="Berlaku untuk filter Lama Tidak Keluar">

                    @foreach ([30, 60, 90, 180] as $days)
                        <option value="{{ $days }}" @selected(($idleDays ?? 30) == $days)>≥ {{ $days }} hari

                        </option>
                    @endforeach

                </select>

                <button class="whov-filterbtn" type="submit">Terapkan</button>

                <a href="{{ route('warehouse.overview') }}" class="whov-reset">Reset</a>

            </form>

            <div class="table-responsive">

                <table class="table whov-table mb-0">

                    <thead>

                        <tr>

                            <th>No</th>

                            <th>Kode Barang</th>

                            <th>Nama Barang</th>

                            <th>Jenis Stok</th>

                            <th>Satuan</th>

                            <th>Opname Terakhir</th>

                            <th class="text-end">Harga</th>

                            <th class="text-end">Qty Opname</th>

                            <th class="text-end">Total Masuk</th>

                            <th class="text-end">Pengeluaran</th>

                            <th class="text-end">Saldo Stok</th>

                            <th class="text-end">Nilai Saldo</th>

                            <th>Terakhir Keluar</th>

                            <th class="text-end">Tidak Keluar</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse($stoks as $stok)
                            <tr>

                                <td class="whov-muted">{{ $stoks->firstItem() + $loop->index }}</td>

                                <td><span class="whov-code">{{ $stok->kode_barang }}</span></td>

                                <td class="whov-name">{{ $stok->nama_barang }}</td>

                                <td>@php

                                    $jenisKey = strtolower(trim($stok->jenis ?? ''));

                                    $jenisClass = match ($jenisKey) {
                                        'bahan baku' => 'whov-jenis-baku',

                                        'bahan penolong' => 'whov-jenis-penolong',

                                        'bahan penolong alat' => 'whov-jenis-alat',

                                        'bahan finishing' => 'whov-jenis-finishing',

                                        default => 'whov-jenis-lain',
                                    };

                                @endphp

                                    <span
                                        class="whov-jenis {{ $jenisClass }}">{{ $stok->jenis ?: 'Tanpa Jenis' }}</span>

                                </td>

                                <td>{{ $stok->satuan ?: '-' }}</td>

                                <td class="whov-muted">

                                    {{ $stok->opname_at ? \Carbon\Carbon::parse($stok->opname_at)->format('d/m/Y H:i') : '-' }}

                                </td>

                                <td class="text-end whov-num">Rp

                                    {{ number_format((float) ($stok->harga ?? 0), 0, ',', '.') }}</td>

                                <td class="text-end whov-num">

                                    {{ rtrim(rtrim(number_format((float) $stok->stok_awal, 3, ',', '.'), '0'), ',') }}</td>

                                <td class="text-end whov-num whov-positive">

                                    {{ rtrim(rtrim(number_format((float) $stok->total_in, 3, ',', '.'), '0'), ',') }}</td>

                                <td class="text-end whov-num whov-negative">

                                    {{ rtrim(rtrim(number_format((float) $stok->total_out, 3, ',', '.'), '0'), ',') }}</td>

                                <td class="text-end whov-num">

                                    <b>{{ rtrim(rtrim(number_format((float) $stok->saldo, 3, ',', '.'), '0'), ',') }}</b>

                                </td>

                                <td class="text-end whov-num">Rp {{ number_format($stok->nilai_saldo, 0, ',', '.') }}</td>

                                <td class="whov-muted">

                                    {{ $stok->last_out_date ? \Carbon\Carbon::parse($stok->last_out_date)->format('d/m/Y') : 'Belum pernah keluar' }}

                                </td>

                                <td class="text-end whov-num">{{ number_format($stok->days_without_out, 0, ',', '.') }}

                                    hari</td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="14" class="text-center py-5 whov-muted">Tidak ada stok Has Opname yang sesuai

                                    filter ini.</td>

                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>

            <div class="whov-footer"><span>Menampilkan {{ $stoks->firstItem() ?? 0 }}–{{ $stoks->lastItem() ?? 0 }} dari

                    {{ $stoks->total() }} item</span>

                <div>{{ $stoks->links() }}</div>

            </div>

        </section>

        <p class="whov-footnote">Catatan: Saldo stok adalah nilai kumulatif hasil cut-off opname terakhir ditambah IN dan
            dikurangi OUT setelah opname.

            Garis pengeluaran menampilkan nilai OUT kumulatif. Detail pemasukan hanya transaksi IN setelah cut-off, tidak termasuk saldo opname awal. Nilai menggunakan harga master saat
            ini. Grafik Warehouse

            menampilkan data mingguan mulai Oktober 2026, dengan akumulasi periode sebelumnya tetap dibawa maju. Minggu

            berjalan menunjukkan posisi sampai data transaksi terakhir.</p>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {



            if (typeof ApexCharts === 'undefined') {



                document.querySelector('#whov-finishing').textContent =



                    'ApexCharts gagal dimuat. Periksa koneksi atau gunakan file ApexCharts lokal.';



                return;



            }



            const finishing = @json($finishingChart ?? []);



            const finishingEl = document.querySelector('#whov-finishing');



            if (finishingEl) {



                const rupiahFinishing = v => 'Rp ' + Number(v || 0).toLocaleString('id-ID', {



                    maximumFractionDigits: 0



                });



                // Dua kelompok (Tomo dan Darto), masing-masing dua cabang: invoice & potongan.



                // Saldo tetap ditampilkan di tooltip, bukan sebagai garis keenam.



                new ApexCharts(finishingEl, {



                    chart: {



                        type: 'line',



                        height: 370,



                        toolbar: {



                            show: true



                        },



                        zoom: {



                            enabled: false



                        },



                        fontFamily: 'inherit'



                    },



                    series: [{



                            name: 'Tomo · Total Invoice',



                            data: finishing.map(x => Number(x.tomo_in || 0))



                        },



                        {



                            name: 'Tomo · Potongan Invoice',



                            data: finishing.map(x => Number(x.tomo_out || 0))



                        },



                        {



                            name: 'Darto · Total Invoice',



                            data: finishing.map(x => Number(x.darto_in || 0))



                        },



                        {



                            name: 'Darto · Potongan Invoice',



                            data: finishing.map(x => Number(x.darto_out || 0))



                        }



                    ],



                    colors: ['#2563eb', '#93c5fd', '#16a34a', '#86efac'],



                    stroke: {



                        curve: 'smooth',



                        width: [3, 2, 3, 2],



                        dashArray: [0, 5, 0, 5]



                    },



                    markers: {



                        size: 3,



                        hover: {



                            size: 6



                        }



                    },



                    xaxis: {



                        categories: finishing.map(x => x.month)



                    },



                    yaxis: {



                        labels: {



                            formatter: v => 'Rp ' + (v / 1000000).toLocaleString('id-ID', {



                                maximumFractionDigits: 1



                            }) + ' jt'



                        }



                    },



                    tooltip: {



                        shared: false,



                        intersect: false,



                        custom: function({



                            seriesIndex,



                            dataPointIndex,



                            w



                        }) {



                            const row = finishing[dataPointIndex];



                            if (!row) return '';



                            const key = seriesIndex < 2 ? 'tomo' : 'darto';



                            const title = key === 'tomo' ? 'Tomo' : 'Darto';



                            const inv = Number(row[key + '_in'] || 0);



                            const out = Number(row[key + '_out'] || 0);



                            const saldo = inv - out;



                            const period = String(row.month || '');



                            return `<div style="padding:11px 14px;min-width:230px;font-size:12px;line-height:1.9;background:#fff;border:1px solid #e5eaf0;border-radius:8px;box-shadow:0 6px 20px #0001">



                        <div style="font-weight:800;margin-bottom:6px">Finishing ${title} · ${period}</div>



                        <div style="display:flex;justify-content:space-between;gap:20px"><span>Total Invoice</span><b>${rupiahFinishing(inv)}</b></div>



                        <div style="display:flex;justify-content:space-between;gap:20px"><span>Potongan Invoice</span><b>${rupiahFinishing(out)}</b></div>



                        <div style="display:flex;justify-content:space-between;gap:20px;border-top:1px solid #e5eaf0;padding-top:4px"><span>Saldo</span><b>${rupiahFinishing(saldo)}</b></div>



                    </div>`;



                        }



                    },



                    legend: {



                        position: 'bottom'



                    },



                    grid: {



                        borderColor: '#edf0f4',



                        strokeDashArray: 4



                    },



                    noData: {



                        text: 'Belum ada data Finishing Tomo / Darto'



                    }



                }).render();



            }



        });
    </script>

    <dialog id="whov-stock-dialog" class="whov-stock-dialog">
        <div class="whov-stock-heading"><h5>See Detail</h5><div class="whov-stock-actions"><button type="button" id="whov-copy-excel" class="whov-copy-visible" disabled>▣ Copy to Excel</button><span id="whov-copy-status" role="status" aria-live="polite"></span><form method="dialog"><button class="btn btn-sm btn-outline-secondary">Tutup ×</button></form></div></div>
        <div class="whov-stock-status" role="status"></div>
        <div class="whov-stock-scroll"><table><thead><tr><th>No</th><th>Nama Barang</th><th>Kode Barang</th><th>Jenis</th><th>ID Barang</th><th>Harga</th><th>Opname Saldo</th><th>Date Opname</th><th>IN Setelah Opname</th><th>OUT Setelah Opname</th><th>Saldo Qty</th><th>Nilai Saldo</th><th>Snapshot Saldo</th></tr></thead><tbody></tbody><tfoot></tfoot></table></div>
    </dialog>
    <style>
    .whov-stock-dialog{width:96vw;max-width:1700px;max-height:90vh;border:1px solid #dbe3ee;border-radius:12px;padding:16px;color:#172b45;background:#fff;}
    .whov-stock-heading{position:sticky;top:0;background:#fff;z-index:5;flex-wrap:wrap;padding:8px 0}.whov-stock-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-left:auto}.whov-stock-dialog #whov-copy-excel{display:inline-flex!important;visibility:visible!important;align-items:center;justify-content:center;background:#2563eb!important;color:#fff!important;border:1px solid #1d4ed8;border-radius:7px;padding:9px 15px;font-size:13px;font-weight:700;white-space:nowrap;cursor:pointer;opacity:1!important}.whov-stock-dialog #whov-copy-excel:disabled{background:#64748b!important;cursor:wait}.whov-stock-dialog::backdrop{background:#10203088}.whov-stock-heading{display:flex;justify-content:space-between;align-items:center;gap:12px}.whov-stock-status{padding:8px 0;font-size:12px}.whov-stock-scroll{max-height:72vh;overflow:auto}.whov-stock-scroll table{width:100%;border-collapse:separate;border-spacing:0;font-size:12px;white-space:nowrap}.whov-stock-scroll th,.whov-stock-scroll td{padding:8px;border-bottom:1px solid #dbe3ee;text-align:right}.whov-stock-scroll th{position:sticky;top:0;background:#173657;color:white;z-index:2}.whov-stock-scroll tfoot td{position:sticky;bottom:0;background:#16654f;color:white;font-weight:bold;z-index:2}.whov-stock-scroll td:nth-child(2),.whov-stock-scroll td:nth-child(3),.whov-stock-scroll td:nth-child(4){text-align:left}.whov-stock-scroll tbody tr:nth-child(even){background:#f1f5f9}.whov-stock-scroll tbody td:nth-child(11),.whov-stock-scroll tbody td:nth-child(12){background:#e4f3e8;color:#16654f;font-weight:bold}.whov-see-detail{display:block;width:100%;border:0;background:transparent;text-align:left;color:#2563eb}
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const el = document.querySelector('#whov-movement');
            const detailEl = document.querySelector('#whov-movement-detail');
            const toggle = document.querySelector('#whov-movement-toggle');
            if (!el || !detailEl || !toggle) return;
            const movement = @json($movement ?? []).filter(row => row.week_start && row.week_start >= '2026-10-01');
            const today = @json(now()->format('d M Y'));
            const labels = movement.map((row,i) => i === movement.length-1 ? row.month.split(' - ')[0] + ' - ' + today : row.month);
            const money = v => 'Rp ' + Number(v).toLocaleString('id-ID',{maximumFractionDigits:0});
            const short = v => (v/1000000).toLocaleString('id-ID',{maximumFractionDigits:1})+' jt';
            const dialog=document.getElementById('whov-stock-dialog');
            let detailRequest;
            const copyButton=dialog.querySelector('#whov-copy-excel');
            const copyStatus=dialog.querySelector('#whov-copy-status');
            let copyRows=null;
            const excelCell=v=>{
                // Excel in this installation uses a decimal point and comma grouping.
                // Never emit grouping separators or binary floating-point tails.
                if(typeof v==='number')return Number.isFinite(v)?v.toLocaleString('en-US',{useGrouping:false,maximumFractionDigits:6}):'';
                const t=String(v??'').replace(/[\t\r\n]+/g,' ');
                return /^[=+@-]/.test(t)?"'"+t:t;
            };
            copyButton.addEventListener('click',async()=>{
                if(!copyRows)return;
                const text=copyRows.map(row=>row.map((v,i)=>excelCell(typeof v==='number' && (i===5 || i===11 || (row[0]==='GRAND TOTAL (Rp)' && [6,8,9].includes(i))) ? Number(v.toFixed(2)) : v)).join('\t')).join('\r\n');
                try{
                    if(navigator.clipboard?.writeText){try{await navigator.clipboard.writeText(text);copyStatus.textContent='Copied!';return;}catch(e){/* fallback */}}
                    const input=document.createElement('textarea');input.value=text;input.style.cssText='position:fixed;left:0;top:0;opacity:0';dialog.append(input);input.select();
                    let ok=false;try{ok=document.execCommand('copy');}finally{input.remove();copyButton.focus();}
                    if(!ok)throw Error('Clipboard unavailable');copyStatus.textContent='Copied!';
                }catch(e){copyStatus.textContent='Gagal copy. Coba lagi.';}
            });
            async function openStockDetail(key,title){
                detailRequest?.abort(); const req=new AbortController(); detailRequest=req;
                dialog.querySelector('h5').textContent='See Detail — '+(title||'Overview');
                const status=dialog.querySelector('.whov-stock-status'), body=dialog.querySelector('tbody'), foot=dialog.querySelector('tfoot');
                copyRows=null;copyButton.disabled=true;copyStatus.textContent='';body.replaceChildren();foot.replaceChildren();status.textContent='Memuat data Inventory…';
                if(!dialog.open)dialog.showModal();
                try{
                    const url=new URL(window.location.href);url.searchParams.set('stock_movement_detail',key||'all');
                    const response=await fetch(url,{signal:req.signal,headers:{Accept:'application/json'}});if(!response.ok)throw Error('HTTP '+response.status);
                    const data=await response.json();if(req.signal.aborted)return;
                    const qty=v=>Number(v).toLocaleString('id-ID',{maximumFractionDigits:6});
                    const totals=[0,0,0,0];const frag=document.createDocumentFragment();
                    data.rows.forEach((r,i)=>{const tr=document.createElement('tr');[i+1,r.name,r.code,r.category,r.id,money(r.price),qty(r.opening),r.opname,qty(r.in),qty(r.out),qty(r.balance),money(r.balance*r.price),data.as_of].forEach(v=>{const td=document.createElement('td');td.textContent=v??'';tr.append(td);});frag.append(tr);[r.opening,r.in,r.out,r.balance].forEach((v,j)=>totals[j]+=Number(v)*Number(r.price));});body.append(frag);
                    const tr=document.createElement('tr');const td=document.createElement('td');td.colSpan=6;td.textContent='GRAND TOTAL (Rp)';tr.append(td);[money(totals[0]),'—',money(totals[1]),money(totals[2]),'—',money(totals[3]),''].forEach(v=>{const cell=document.createElement('td');cell.textContent=v;tr.append(cell);});foot.append(tr);
                    copyRows=[Array.from(dialog.querySelectorAll('thead th'),th=>th.textContent),...data.rows.map((r,i)=>[i+1,r.name,r.code,r.category,r.id,Number(r.price),Number(r.opening),r.opname,Number(r.in),Number(r.out),Number(r.balance),Number(r.balance)*Number(r.price),data.as_of]),['GRAND TOTAL (Rp)','','','','','',totals[0],'',totals[1],totals[2],'',totals[3],'']];
                    copyButton.disabled=false;status.textContent=data.rows.length+' barang sudah opname · Snapshot '+data.as_of+' · Qty per barang, grand total dalam rupiah';
                }catch(e){if(e.name!=='AbortError')status.textContent='Gagal memuat detail: '+e.message;}
            }
            dialog.addEventListener('close',()=>detailRequest?.abort());
            const charts = [];
            let detail = false, built = false;
            function draw(host, key, title) {
                const incoming = movement.map(r => Number(key ? r.categories?.[key]?.in ?? 0 : r.stock_in ?? 0));
                const outgoing = movement.map(r => Number(key ? r.categories?.[key]?.out ?? 0 : r.stock_out ?? 0));
                const balances = movement.map((r,i) => key ? incoming[i]-outgoing[i] : Number(r.balance ?? incoming[i]-outgoing[i]));
                const last = movement.length-1;
                const opening = movement.map(r => Number(key ? r.categories?.[key]?.opening ?? 0 : r.opening ?? 0));
                const snap = key ? movement[last]?.inventory_categories?.[key] : movement[last]?.inventory_snapshot;
                const mismatch = snap && (Math.abs(snap.balance-(balances[last] ?? 0)) > 0.01 || Math.abs(snap.out-(outgoing[last] ?? 0)) > 0.01 || Math.abs(snap.opening+snap.in-(incoming[last] ?? 0)) > 0.01);
                host.innerHTML = (title ? '<h6>'+title+'</h6>' : '') + '<div class="whov-gap-summary">'+[
                    ['Saldo Awal Opname',snap?.opening ?? opening[last] ?? 0,'#64748b'],['IN Setelah Opname',snap?.in ?? ((incoming[last] ?? 0)-(opening[last] ?? 0)),'#2563eb'],['OUT Setelah Opname',snap?.out ?? outgoing[last] ?? 0,'#dc5264'],['Saldo Existing',snap?.balance ?? balances[last] ?? 0,'#159579']
                ].map(([label,value,color])=>'<div><small>'+label+'</small><strong style="color:'+color+'">'+money(value)+'</strong></div>').join('')+'</div><div class="whov-gap-chart"></div><div class="whov-gap-legend">Biru: Saldo awal + pemasukan · Merah: Pengeluaran · Hijau: Sisa stok (GAP)</div>';
                if (mismatch) { const notice = document.createElement('div'); notice.className='alert alert-warning py-2'; notice.textContent='Saldo grafik sampai hari ini berbeda dari snapshot Inventory. Periksa transaksi bertanggal mendatang atau perubahan data saat pemuatan. Saldo Existing di atas mengikuti Inventory.'; host.prepend(notice); }
                if (!movement.length) { host.querySelector('.whov-gap-chart').textContent='Belum ada data'; return Promise.resolve(); }
                // Range area is the exact distance between cumulative IN and OUT.
                const chart = new ApexCharts(host.querySelector('.whov-gap-chart'), {
                    series:[{name:'GAP / Saldo',type:'rangeArea',data:labels.map((x,i)=>({x,y:[Math.min(incoming[i],outgoing[i]),Math.max(incoming[i],outgoing[i])]}))},
                        {name:'Saldo awal + pemasukan',type:'line',data:labels.map((x,i)=>({x,y:incoming[i]}))},
                        {name:'Pengeluaran',type:'line',data:labels.map((x,i)=>({x,y:outgoing[i]}))}],
                    chart:{type:'rangeArea',height:key?360:400,fontFamily:'inherit',animations:{enabled:false},toolbar:{show:true,tools:{customIcons:[{icon:'<span title="See Detail" style="font-size:16px">▤</span>',title:'See Detail',index:0,click:()=>openStockDetail(key,title)}]}},zoom:{enabled:false}},
                    colors:['#159579','#2563eb','#dc5264'],fill:{opacity:[0.15,1,1]},stroke:{curve:'smooth',width:[0,3,3]},markers:{size:[0,3,3],strokeWidth:1},dataLabels:{enabled:false},legend:{show:false},
                    grid:{borderColor:'#e7edf3',strokeDashArray:4,xaxis:{lines:{show:true}}},
                    xaxis:{type:'category',labels:{rotate:-55,rotateAlways:!!key,trim:false,hideOverlappingLabels:true,style:{fontSize:'10px'}}},
                    yaxis:{labels:{formatter:v=>'Rp '+short(v)}},
                    annotations:{points:labels.map((x,i)=>({x,y:(incoming[i]+outgoing[i])/2,marker:{size:0},label:{text:short(balances[i]),borderColor:'transparent',style:{background:'transparent',color:'#08785c',fontSize:'10px'}}}))},
                    tooltip:{shared:true,intersect:false,custom:({dataPointIndex:i})=>i<0?'':'<div class="whov-gap-tip"><b>'+labels[i]+'</b><div>Saldo awal opname: <b>'+money(opening[i])+'</b></div><div>IN setelah opname: <b>'+money(incoming[i]-opening[i])+'</b></div><div>Saldo awal + pemasukan: <b>'+money(incoming[i])+'</b></div><div>Pengeluaran: <b>'+money(outgoing[i])+'</b></div><div>Saldo Existing: <b>'+money(balances[i])+'</b></div></div>'}
                });
                charts.push(chart); return chart.render().then(()=>{
                    const root=host.querySelector('.whov-gap-chart');
                    const addMenu=()=>{const menu=root.querySelector('.apexcharts-menu'); if(!menu||menu.querySelector('.whov-see-detail'))return; const item=document.createElement('button'); item.type='button'; item.className='apexcharts-menu-item whov-see-detail'; item.textContent='See Detail'; item.addEventListener('click',e=>{e.stopPropagation();menu.classList.remove('apexcharts-menu-open');openStockDetail(key,title);});menu.prepend(item);};
                    addMenu(); new MutationObserver(addMenu).observe(root,{childList:true,subtree:true});
                });
            }
            if (typeof ApexCharts === 'undefined') { el.textContent='ApexCharts gagal dimuat.'; toggle.disabled=true; return; }
            toggle.disabled=true;
            Promise.resolve().then(()=>draw(el,null,'')).catch(()=>{el.textContent='Grafik stok gagal dimuat.';}).finally(()=>{toggle.disabled=false;});
            toggle.addEventListener('click',async()=>{
                toggle.disabled=true;
                try {
                    if (!detail) {
                        el.hidden=true; detailEl.hidden=false;
                        if (!built) {
                            detailEl.innerHTML='<div class="whov-gap-panel"></div><div class="whov-gap-panel"></div>';
                            await draw(detailEl.children[0],'bahan baku','Bahan Baku');
                            await draw(detailEl.children[1],'bahan penolong','Bahan Penolong');
                            built=true;
                        }
                        detail=true;
                    } else {detailEl.hidden=true;el.hidden=false;detail=false;}
                    toggle.textContent=detail?'Tampilan Ringkas':'Tampilkan Detail';
                    toggle.setAttribute('aria-pressed',String(detail));
                    toggle.classList.toggle('whov-detail-active',detail);
                    window.dispatchEvent(new Event('resize'));
                } catch(e) { while(charts.length>1) charts.pop().destroy(); built=false;detail=false;detailEl.hidden=true;el.hidden=false;console.error(e); }
                finally {toggle.disabled=false;}
            });
        });
    </script>

    <style>
        .whov-gap-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; padding:12px; }
        .whov-gap-grid[hidden], .whov-gap-panel[hidden] { display:none !important; }
        .whov-gap-panel { min-width:0; padding:12px; }
        .whov-gap-grid .whov-gap-panel { border:1px solid #e2e8f0; border-radius:10px; }
        .whov-gap-summary { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:8px; margin-bottom:12px; }
        .whov-gap-summary > div { border:1px solid #e2e8f0; border-radius:8px; padding:8px; overflow-wrap:anywhere; }
        .whov-gap-summary small,.whov-gap-summary strong { display:block; }
        .whov-gap-summary strong { font-size:clamp(12px,1.1vw,18px); }
        .whov-gap-legend { text-align:center; font-size:11px; color:#64748b; }
        .whov-gap-tip { padding:10px; line-height:1.8; }
        @media(max-width:991px) { .whov-gap-grid { grid-template-columns:1fr; } }
        .whov-gap-summary { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
        #whov-movement-toggle { cursor: pointer; }
        #whov-movement-toggle.whov-detail-active { background: #2563eb; color: white; border-color: #2563eb; }
        .whov-now-pin {

            display: flex;

            flex-direction: column;

            gap: 3px;

            padding: 8px 12px;

            border: 1px solid #d9e7f9;

            background: #f5f9ff;

            border-radius: 9px;

            font-size: 10px;

            color: #33475f;

            min-width: 230px;

        }

        .whov-now-pin-title {

            font-weight: 800;

            color: #2563a8;

            font-size: 9px;

            letter-spacing: .3px
        }

        .whov-now-pin strong {

            color: #162e52;

            font-variant-numeric: tabular-nums
        }

        @media(max-width:600px) {

            .whov-now-pin {

                min-width: 0;

                width: 100%
            }

        }

        .whov {

            color: #1b293b;

            font-size: 12px
        }

        .whov-titlebar {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 12px;

            margin-bottom: 19px
        }

        .whov-titlebar h4 {

            font-size: 23px;

            font-weight: 800;

            margin: 4px 0
        }

        .whov-titlebar p,

        .whov-panel-head p {

            color: #8c98a7;

            font-size: 11px;

            margin: 0
        }

        .whov-eyebrow {

            font-size: 10px;

            letter-spacing: 1.4px;

            color: #7291b4;

            font-weight: 800
        }

        .whov-pill,

        .whov-unit {

            border: 1px solid #e1e9f1;

            border-radius: 8px;

            background: white;

            padding: 8px 10px;

            color: #53667a;

            font-size: 10px;

            font-weight: 700;

            white-space: nowrap
        }

        .whov-pill {

            color: #198764;

            background: #ecf8f2;

            border-color: #d5f0e3
        }

        .whov-kpi,

        .whov-panel {

            background: #fff;

            border: 1px solid #e5eaf0;

            border-radius: 13px;

            box-shadow: 0 4px 18px rgba(28, 46, 70, .045)
        }

        .whov-kpi {

            min-height: 112px;

            display: flex;

            align-items: center;

            gap: 12px;

            padding: 17px 14px
        }

        .whov-ico {

            height: 43px;

            width: 43px;

            flex: 0 0 43px;

            display: grid;

            place-items: center;

            border-radius: 11px;

            font-size: 19px
        }

        .whov-ico.blue {

            background: #ebf3ff;

            color: #3479ce
        }

        .whov-ico.green {

            background: #eaf9f2;

            color: #198965
        }

        .whov-ico.red {

            background: #fff0f0;

            color: #d64f5b
        }

        .whov-ico.purple {

            background: #f2edff;

            color: #7a60c4
        }

        .whov-kpi small {

            display: block;

            font-size: 9px;

            color: #8390a2;

            font-weight: 800;

            letter-spacing: .5px
        }

        .whov-kpi strong {

            display: block;

            font-size: 16px;

            line-height: 1.5;

            white-space: nowrap;

            overflow: hidden;

            text-overflow: ellipsis;

            max-width: 220px
        }

        .whov-kpi em {

            display: block;

            font-size: 9px;

            color: #9ba5b2;

            font-style: normal
        }

        .whov-panel {

            overflow: hidden
        }

        .whov-panel-head {

            padding: 17px 19px;

            border-bottom: 1px solid #edf0f5;

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 10px
        }

        .whov-panel-head h6 {

            font-size: 13px;

            font-weight: 800;

            margin: 0 0 4px
        }

        .whov-chart {

            min-height: 320px;

            padding: 8px 12px
        }

        .whov-filters {

            display: flex;

            align-items: center;

            gap: 9px;

            flex-wrap: wrap;

            padding: 12px 17px;

            border-bottom: 1px solid #edf0f5
        }

        .whov-tabs {

            margin-right: auto
        }

        .whov-tab {

            display: inline-flex;

            align-items: center;

            gap: 7px;

            background: #edf5ff;

            border: 1px solid #d4e5ff;

            color: #326dbb;

            border-radius: 8px;

            padding: 8px 12px;

            font-weight: 800;

            font-size: 11px
        }

        .whov-tab b {

            background: #d8e9ff;

            padding: 1px 5px;

            border-radius: 5px
        }

        .whov-search {

            position: relative
        }

        .whov-search i {

            position: absolute;

            left: 10px;

            top: 10px;

            color: #96a2af
        }

        .whov-search input,

        .whov-filters select {

            border: 1px solid #dfe5ec;

            border-radius: 7px;

            background: #fff;

            height: 34px;

            padding: 0 10px;

            font-size: 11px;

            outline: none
        }

        .whov-search input {

            padding-left: 30px;

            min-width: 220px
        }

        .whov-filterbtn {

            border: 0;

            border-radius: 7px;

            background: #256bb8;

            color: white;

            font-size: 11px;

            font-weight: 700;

            padding: 9px 14px
        }

        .whov-reset {

            font-size: 11px;

            color: #6d7886;

            text-decoration: none;

            padding: 8px
        }

        .whov-table {

            font-size: 11px;

            white-space: nowrap
        }

        .whov-table thead th {

            background: #f5f7fa;

            color: #6d7b8d;

            font-size: 10px;

            letter-spacing: .1px;

            padding: 12px 11px;

            border-bottom: 1px solid #e5eaf0
        }

        .whov-table tbody td {

            padding: 11px;

            border-color: #edf0f4;

            vertical-align: middle
        }

        .whov-table tbody tr:hover {

            background: #f8fbff
        }

        .whov-name {

            font-weight: 700;

            white-space: normal;

            min-width: 180px
        }

        .whov-code {

            font-family: monospace;

            font-weight: 700;

            color: #326eb4
        }

        .whov-jenis {

            display: inline-block;

            border-radius: 6px;

            padding: 5px 8px;

            font-weight: 700;

            white-space: nowrap;

        }

        .whov-jenis-baku {

            background: #e8f1ff;

            color: #245eb1;

        }

        .whov-jenis-penolong {

            background: #e8f8ef;

            color: #147a4b;

        }

        .whov-jenis-alat {

            background: #fff2df;

            color: #a76208;

        }

        .whov-jenis-finishing {

            background: #f1eaff;

            color: #7746b4;

        }

        .whov-jenis-lain {

            background: #f0f3f7;

            color: #536276;

        }

        .whov-muted {

            color: #96a0ad
        }

        .whov-num {

            font-variant-numeric: tabular-nums
        }

        .whov-positive {

            color: #14845f
        }

        .whov-negative {

            color: #d2535e
        }

        .whov-footer {

            display: flex;

            justify-content: space-between;

            align-items: center;

            flex-wrap: wrap;

            gap: 12px;

            padding: 14px 17px;

            font-size: 10px;

            color: #8b95a3
        }

        .whov-footer .pagination {

            margin: 0
        }

        .whov-footnote {

            font-size: 10px;

            color: #8e99a7;

            margin: 12px 3px
        }

        @media(max-width:600px) {

            .whov-kpi strong {

                font-size: 13px
            }

            .whov-titlebar h4 {

                font-size: 19px
            }

            .whov-search,

            .whov-search input {

                width: 100%
            }

            .whov-filters select {

                flex: 1
            }

        }

        .whov-finishing-summary {

            border: 1px solid #e1e8f1;

            border-radius: 10px;

            background: #f8fafc;

            padding: 12px 14px
        }

        .whov-finishing-summary-title {

            font-weight: 800;

            font-size: 12px;

            margin-bottom: 10px;

            color: #1e3658
        }

        .whov-finishing-summary-grid {

            display: grid;

            grid-template-columns: repeat(3, minmax(0, 1fr));

            gap: 10px
        }

        .whov-finishing-summary-grid>div {

            min-width: 0
        }

        .whov-finishing-summary-grid small {

            display: block;

            font-size: 10px;

            color: #8190a1;

            margin-bottom: 3px
        }

        .whov-finishing-summary-grid strong {

            display: block;

            font-size: 13px;

            white-space: nowrap;

            overflow: hidden;

            text-overflow: ellipsis
        }

        @media(max-width:575px) {

            .whov-finishing-summary-grid {

                grid-template-columns: 1fr
            }

            .whov-finishing-summary-grid strong {

                font-size: 12px
            }

        }
    </style>
@endsection
