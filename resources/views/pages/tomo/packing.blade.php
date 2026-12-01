<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>NewWicker | Packing</title>
    <style>
        * {
            box-sizing: border-box
        }

        body {
            margin: 0;
            background: #f1f5fa;
            color: #142b49;
            font: 15px system-ui, sans-serif
        }

        header {
            background: #123d68;
            color: white;
            padding: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center
        }

        main {
            max-width: 760px;
            margin: auto;
            padding: 14px
        }

        h1 {
            font-size: 23px;
            margin: 8px 0
        }

        h2 {
            font-size: 18px
        }

        small,
        .muted {
            color: #64748b
        }

        button,
        input,
        select,
        textarea {
            font: inherit
        }

        button {
            cursor: pointer;
            border: 0;
            border-radius: 9px;
            padding: 12px;
            font-weight: 700;
            min-height: 44px
        }

        button:disabled {
            opacity: .5
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            background: white;
            color: #142b49;
            min-height: 44px
        }

        label {
            display: block;
            font-weight: 650;
            margin: 10px 0 5px
        }

        .blue {
            background: #1559ad;
            color: white
        }

        .orange {
            background: #ffb638;
            color: #182c45
        }

        .green {
            background: #128448;
            color: white
        }

        .outline {
            background: white;
            border: 1px solid #1559ad;
            color: #1559ad
        }

        .wide {
            width: 100%
        }

        .card {
            background: white;
            border: 1px solid #dce5ef;
            border-radius: 13px;
            padding: 13px;
            margin: 10px 0
        }

        .po {
            background: #e1edfc;
            padding: 13px;
            border-radius: 12px;
            margin-top: 18px
        }

        .product {
            display: flex;
            gap: 12px;
            align-items: center;
            overflow-wrap: anywhere
        }

        .product img {
            width: 76px;
            height: 76px;
            object-fit: contain;
            border: 1px solid #e4eaf2;
            border-radius: 9px
        }

        .stats {
            display: flex;
            gap: 8px;
            margin: 12px 0
        }

        .stats div {
            flex: 1;
            text-align: center;
            background: #edf3fa;
            padding: 9px;
            border-radius: 9px
        }

        .stats b {
            display: block;
            font-size: 19px
        }

        .stats .done {
            background: #e3f5e9;
            color: #166534
        }

        .tabs,
        .search,
        .actions {
            display: flex;
            gap: 8px;
            margin: 10px 0
        }

        .tabs button,
        .actions button {
            flex: 1
        }

        .search input {
            min-width: 0
        }

        .sticky {
            position: sticky;
            top: 0;
            background: #f1f5fa;
            padding: 5px 0;
            z-index: 2
        }

        .bar {
            height: 8px;
            background: #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
            margin: 6px 0
        }

        .bar i {
            display: block;
            background: #16864d;
            height: 100%
        }

        .overlay {
            position: fixed;
            inset: 0;
            background: #142b4977;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 8px
        }

        .dialog {
            background: #f7f9fc;
            width: min(100%, 550px);
            max-height: 96dvh;
            border-radius: 15px;
            display: flex;
            flex-direction: column;
            overflow: hidden
        }

        .body {
            overflow: auto;
            padding: 14px
        }

        .foot {
            padding: 12px;
            background: white;
            border-top: 1px solid #dce5ef;
            display: flex;
            gap: 8px
        }

        .foot button {
            flex: 1
        }

        .rowhead {
            display: flex;
            justify-content: space-between;
            align-items: center
        }

        .remove {
            background: #fee2e2;
            color: #b91c1c;
            min-height: 36px;
            padding: 7px 12px
        }

        .step {
            text-align: center;
            color: #1559ad;
            font-weight: 700;
            margin: 8px
        }

        .error {
            color: #b91c1c;
            white-space: pre-wrap
        }

        .login {
            max-width: 420px;
            margin: 12vh auto
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin: 20px
        }

        .pagination a {
            padding: 10px;
            background: white;
            border-radius: 8px;
            color: #1559ad
        }

        [hidden] {
            display: none !important
        }

        @media(max-width:500px) {
            .overlay {
                padding: 0
            }

            .dialog {
                height: 100dvh;
                max-height: 100dvh;
                border-radius: 0
            }

            .body {
                flex: 1
            }

            main {
                padding: 10px
            }
        }

        .work-row {
            padding: 12px;
            margin: 8px 0
        }

        .work-row label {
            font-size: 13px;
            margin: 8px 0 5px
        }

        .work-row select,
        .work-row input {
            font-size: 16px;
            min-width: 0;
            padding: 8px;
            height: 44px
        }

        .work-fields {
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
            gap: 8px;
            align-items: start
        }

        .work-fields>div {
            min-width: 0
        }

        .qty-control {
            display: grid;
            grid-template-columns: 32px minmax(0, 1fr) 32px;
            gap: 3px;
            margin: 0;
            align-items: center
        }

        .qty-control button {
            padding: 0;
            min-height: 44px;
            font-size: 19px;
            line-height: 1
        }

        .qty-control .qty {
            padding: 4px 1px;
            text-align: center;
            appearance: textfield;
            -moz-appearance: textfield
        }

        .qty-control .qty::-webkit-inner-spin-button,
        .qty-control .qty::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0
        }

        .work-row .remove {
            font-size: 12px
        }

        .dialog .body {
            min-height: 0;
            overscroll-behavior: contain
        }

        .dialog .foot {
            flex-shrink: 0;
            padding-bottom: max(12px, env(safe-area-inset-bottom))
        }

        @media(max-width:500px) {
            .dialog .body {
                padding: 10px
            }

            .work-row {
                padding: 10px
            }

            .work-fields {
                gap: 6px
            }

            .qty-control {
                grid-template-columns: 30px minmax(0, 1fr) 30px
            }

            .work-row select {
                padding: 7px 3px;
                font-size: 16px
            }
        }

        @media(max-width:350px) {
            .qty-control {
                grid-template-columns: 26px minmax(0, 1fr) 26px;
                gap: 2px
            }

            .work-fields {
                grid-template-columns: minmax(0, 1fr) minmax(0, 1fr)
            }
        }

        .po-group {
            position: relative;
            display: flow-root;
            margin-top: 18px
        }

        .po-group>.po {
            position: sticky;
            top: var(--packing-sticky-height, 130px);
            z-index: 1;
            margin-top: 0;
            box-shadow: 0 2px 5px #142b4910
        }

        .history-dates {
            display: flex;
            gap: 7px;
            overflow-x: auto;
            padding: 8px 0;
            scrollbar-width: thin
        }

        .history-dates button {
            flex: 0 0 auto;
            min-width: 65px;
            padding: 8px 12px
        }

        .history-sticky {
            position: sticky;
            top: var(--packing-sticky-height, 130px);
            z-index: 1;
            background: #f1f5fa;
            padding: 3px 0 8px
        }

        .history-summary {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            font-size: 13px
        }

        .history-entry p {
            margin: 7px 0
        }

        .history-entry .rowhead {
            gap: 10px
        }

        .history-entry .rowhead b {
            white-space: nowrap;
            color: #166534
        }

        .history-entry time {
            display: block;
            margin-top: 8px;
            color: #64748b;
            font-size: 12px
        }

        /* Identitas item dan PO, tetap terlihat pada setiap card. */
        .item-photo {
            position: relative;
            flex: 0 0 76px;
            width: 76px;
            height: 76px;
            border: 1px solid #dce5ef;
            border-radius: 9px;
            overflow: hidden;
            background: #e8eef5;
            display: grid;
            place-items: center
        }

        .item-photo img {
            width: 100%;
            height: 100%;
            border: 0;
            border-radius: 0;
            object-fit: contain
        }

        .item-photo .photo-number {
            position: absolute;
            inset: 0;
            display: grid;
            place-items: center;
            background: rgba(15, 40, 68, .30);
            color: #fff;
            font-size: 34px;
            font-weight: 850;
            text-shadow: 0 1px 5px #142b49;
            pointer-events: none
        }

        .item-photo .no-photo {
            font-size: 10px;
            color: #64748b;
            align-self: end;
            padding-bottom: 3px
        }

        .item-identity {
            min-width: 0
        }

        .item-position {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #1559ad;
            margin-top: 4px
        }

        .stats.po-stats {
            display: grid;
            grid-template-columns: minmax(0, 1.65fr) minmax(0, 1fr);
            gap: 0;
            background: #e8eff8;
            border-radius: 9px;
            overflow: hidden
        }

        .stats.po-stats>div {
            background: transparent;
            border-radius: 0;
            min-width: 0;
            padding: 9px
        }

        .stats.po-stats .po-identity {
            text-align: left;
            border-right: 1px solid #c4d4e6;
            overflow-wrap: anywhere
        }

        .po-identity strong {
            display: block;
            font-size: 15px;
            color: #123d68;
            line-height: 1.3
        }

        .po-identity small {
            display: block;
            font-size: 11px;
            margin-top: 3px
        }

        .po-stats .qty-identity {
            align-self: center
        }

        .po-stats .qty-identity b {
            font-size: 22px;
            color: #123d68
        }

        .po-stats .qty-identity small {
            font-size: 11px
        }

        .product .item-identity strong {
            line-height: 1.35
        }

        @media(max-width:350px) {
            .item-photo {
                width: 64px;
                height: 64px;
                flex-basis: 64px
            }

            .po-identity strong {
                font-size: 13px
            }
        }
    </style>
</head>

<body>
    <header><strong>NewWicker · Packing</strong>@if($unlocked)
        <form method="POST" action="{{ route('produksi.packing.lock') }}">@csrf<button class="outline">Keluar</button>
    </form>@endif
    </header>
    <main>
        @if(!$unlocked)
            <div class="card login">
                <h1>Akses Packing</h1>
                <p class="muted">Masukkan password untuk melanjutkan.</p>
                <form method="POST" action="{{ route('produksi.packing.unlock') }}">@csrf<label
                        for="password">Password</label><input id="password" name="password" type="password" required
                        autocomplete="current-password">@error('password')
                        <p class="error">{{ $message }}</p>@enderror<p><button class="blue wide">Masuk</button></p>
                </form>
            </div>
        @else
            <h1>Dashboard Packing</h1>
            <p class="muted">Input hasil pekerjaan packing berdasarkan item PO.</p>
            <div class="sticky">
                <div class="tabs"><button id="poTab" class="blue">Daftar PO</button><button id="historyTab"
                        class="outline">Riwayat</button></div>
                <form class="search" action="{{ route('produksi.packing') }}"><input name="search" value="{{ $search }}"
                        placeholder="Cari PO, article, item..."><button class="blue">Cari</button></form>
            </div>
            <div id="poPanel">@forelse($cards as $card)
                <section class="po-group">
                    <div class="po"><strong>PO: {{ $card['po'] }}</strong>
                        <div>{{ $card['buyer'] }} · {{ count($card['items']) }} item</div>
                    </div>@foreach($card['items'] as $item)
                        <div class="card">
                            <div class="product">
                                <div class="item-photo">@if($item['image'])<img src="{{ $item['image'] }}" alt="Foto item"
                                loading="lazy">@else<span class="no-photo">Tanpa foto</span>@endif<span
                                        class="photo-number" aria-hidden="true">{{ $loop->iteration }}</span></div>
                                <div class="item-identity">
                                    <strong>{{ $item['name'] }}</strong><br><small>{{ $item['article'] }}</small><span
                                        class="item-position">Item {{ $loop->iteration }} dari {{ $loop->count }}</span></div>
                            </div>
                            <div class="stats po-stats">
                                <div class="po-identity"><small>Nomor PO</small><strong>PO:
                                        {{ $card['po'] }}</strong><small>{{ $card['buyer'] }}</small></div>
                                <div class="qty-identity"><small>Qty PO</small><b>{{ $item['qty'] }}</b><small>PCS</small></div>
                            </div>
                            <div class="progress-list" data-item="{{ $item['id'] }}"></div><button class="orange wide open-item"
                                data-po="{{ $card['id'] }}" data-item="{{ $item['id'] }}">+ Input Data</button>
                    </div>@endforeach
            </section> @empty<p>Tidak ada PO.</p>@endforelse<div class="pagination">@if($pos->previousPageUrl())<a
                href="{{ $pos->previousPageUrl() }}">Sebelumnya</a>@endif<span>{{ $pos->currentPage() }} /
                        {{ $pos->lastPage() }}</span>@if($pos->nextPageUrl())<a
                        href="{{ $pos->nextPageUrl() }}">Berikutnya</a>@endif</div>
            </div>
            <div id="historyPanel" hidden></div>
            <div id="modal" class="overlay" hidden>
                <div class="dialog" role="dialog" aria-modal="true" aria-label="Input data packing">
                    <header><strong id="modalTitle">Input Data Packing</strong><button id="close" class="outline">×</button>
                    </header>
                    <div class="body">
                        <div id="step" class="step">1 · Input Pekerjaan</div>
                        <div id="product" class="card"></div>
                        <div id="entry">
                            <div id="rows"></div><button id="addRow" class="outline wide">+ Tambah Pekerjaan</button>
                            <div class="card"><strong>Nama teman belum ada?</strong><button id="showWorker"
                                    class="outline wide">+ Daftarkan pekerja</button>
                                <div id="workerForm" hidden><label>Nama pekerja</label><input id="workerName"
                                        maxlength="150">
                                    <p class="muted">Posisi: Packing</p><button id="saveWorker" class="blue wide">Simpan
                                        Pekerja</button>
                                </div>
                            </div><label>Catatan (opsional)</label><textarea id="notes" maxlength="3000"></textarea>
                        </div>
                        <div id="confirm" hidden></div>
                        <p id="error" class="error" role="alert"></p>
                    </div>
                    <div class="foot"><button id="back" class="outline" hidden>Ubah Data</button><button id="next"
                            class="blue">Lanjutkan →</button></div>
                </div>
            </div>
            <script>
                const cards = {{ \Illuminate\Support\Js::from($cards) }};
                const urls = {{ \Illuminate\Support\Js::from(['masters' => route('produksi.packing.masters'), 'worker' => route('produksi.packing.worker'), 'store' => route('produksi.packing.store'), 'history' => route('produksi.packing.history')]) }};
            </script>
            <script>
                (() => {
                    const $ = id => document.getElementById(id), esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); let masters = { workers: [], subs: [] }, selected, po, review = false, busy = false;
                    async function api(key, data) { const r = await fetch(urls[key], { method: data ? 'POST' : 'GET', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, ...(data ? { body: JSON.stringify(data) } : {}) }); const j = await r.json(); if (!r.ok) throw Error(Object.values(j.errors || {}).flat().join('\n') || j.message || 'Terjadi kesalahan'); return j; }
                    function options(list) { return '<option value="">Pilih...</option>' + list.map(x => `<option value="${esc(x.id)}">${esc(x.nama)}</option>`).join(''); }
                    function progress(i) { return masters.subs.map(s => { let done = Number(i.progress?.[s.id] || 0), pct = Math.min(100, done / i.qty * 100); return `<small>${esc(s.nama)} · ${done} / ${i.qty} PCS · Sisa ${Math.max(0, i.qty - done)}</small><div class="bar"><i style="width:${pct}%"></i></div>` }).join(''); }
                    const load = api('masters').then(m => { masters = m; document.querySelectorAll('.progress-list').forEach(el => { let i = cards.flatMap(c => c.items).find(i => String(i.id) === el.dataset.item); if (i) el.innerHTML = progress(i); }); }).catch(e => { $('poPanel').insertAdjacentHTML('afterbegin', `<p class="error">${esc(e.message)}</p>`); });
                    function addRow() { let el = document.createElement('div'); el.className = 'card work-row'; el.innerHTML = `<div class="rowhead"><strong>Pekerjaan</strong><button class="remove" type="button">Hapus</button></div><label>Nama Pekerja</label><select class="worker">${options(masters.workers)}</select><div class="work-fields"><div><label>Jenis Packing</label><select class="sub" aria-label="Jenis Packing">${options(masters.subs)}</select></div><div><label>Qty (PCS)</label><div class="actions qty-control"><button type="button" class="outline minus" aria-label="Kurangi qty">−</button><input class="qty" aria-label="Qty" type="number" min="1" step="1" value="1" inputmode="numeric"><button type="button" class="outline plus" aria-label="Tambah qty">+</button></div></div></div>`; el.querySelector('.remove').onclick = () => { if ($('rows').children.length > 1) el.remove() }; let q = el.querySelector('.qty'); el.querySelector('.minus').onclick = () => q.value = Math.max(1, Number(q.value) - 1); el.querySelector('.plus').onclick = () => q.value = Number(q.value) + 1; $('rows').append(el); }
                    function mode(v) { review = v; $('entry').hidden = v; $('confirm').hidden = !v; $('back').hidden = !v; $('next').textContent = v ? 'Kirim' : 'Lanjutkan →'; $('next').className = v ? 'green' : 'blue'; $('step').textContent = v ? '2 · Konfirmasi' : '1 · Input Pekerjaan'; $('error').textContent = ''; }
                    document.querySelectorAll('.open-item').forEach(b => b.onclick = async () => { await load; po = cards.find(c => String(c.id) === b.dataset.po); selected = po.items.find(i => String(i.id) === b.dataset.item); const itemNo = po.items.indexOf(selected) + 1; $('product').innerHTML = `<div class="product"><div class="item-photo">${selected.image ? `<img src="${esc(selected.image)}" alt="Foto item">` : '<span class="no-photo">Tanpa foto</span>'}<span class="photo-number" aria-hidden="true">${itemNo}</span></div><div class="item-identity"><strong>${esc(selected.name)}</strong><br><small>${esc(selected.article)}</small><span class="item-position">Item ${itemNo} dari ${po.items.length}</span></div></div><div class="stats po-stats"><div class="po-identity"><small>Nomor PO</small><strong>PO: ${esc(po.po)}</strong><small>${esc(po.buyer)}</small></div><div class="qty-identity"><small>Qty PO</small><b>${esc(selected.qty)}</b><small>PCS</small></div></div>${progress(selected)}`; $('rows').replaceChildren(); $('notes').value = ''; $('workerForm').hidden = true; addRow(); mode(false); $('modal').hidden = false; document.body.style.overflow = 'hidden'; });
                    $('close').onclick = () => { if (!busy) { $('modal').hidden = true; document.body.style.overflow = ''; } }; $('addRow').onclick = addRow; $('back').onclick = () => mode(false); $('showWorker').onclick = () => { $('workerForm').hidden = !$('workerForm').hidden; }; $('saveWorker').onclick = async () => { let b = $('saveWorker'); b.disabled = true; try { let w = await api('worker', { nama: $('workerName').value }); if (!masters.workers.some(x => x.id === w.id)) masters.workers.push(w); let selects = [...document.querySelectorAll('.worker')]; selects.forEach(s => { let old = s.value; s.innerHTML = options(masters.workers); s.value = old; }); let empty = selects.find(s => !s.value); if (empty) empty.value = w.id; $('workerName').value = ''; $('workerForm').hidden = true; } catch (e) { $('error').textContent = e.message } finally { b.disabled = false; } };
                    function rows() { return [...document.querySelectorAll('.work-row')].map(e => ({ worker_id: Number(e.querySelector('.worker').value), sub_id: Number(e.querySelector('.sub').value), qty: Number(e.querySelector('.qty').value) })); }
                    $('next').onclick = async () => { if (busy) return; try { let rr = rows(); if (rr.some(r => !r.worker_id || !r.sub_id || !Number.isInteger(r.qty) || r.qty < 1)) throw Error('Lengkapi pekerja, jenis packing dan Qty.'); let sums = {}; rr.forEach(r => sums[r.sub_id] = (sums[r.sub_id] || 0) + r.qty); for (let id in sums) if (sums[id] + Number(selected.progress?.[id] || 0) > selected.qty) throw Error('Qty ' + masters.subs.find(s => s.id == id).nama + ' melebihi sisa PO.'); if (!review) { $('confirm').innerHTML = '<h2>Detail Pekerjaan</h2>' + rr.map(r => `<div class="card rowhead"><div><strong>${esc(masters.workers.find(w => w.id == r.worker_id).nama)}</strong><br><small>${esc(masters.subs.find(s => s.id == r.sub_id).nama)}</small></div><b>${r.qty} PCS</b></div>`).join('') + '<h2>Ringkasan</h2>' + Object.entries(sums).map(([id, q]) => `<div class="card">${esc(masters.subs.find(s => s.id == id).nama)}: <b>${q} PCS</b></div>`).join('') + `<p>Total pekerja: ${new Set(rr.map(r => r.worker_id)).size}</p><p>Catatan: ${esc($('notes').value || '-')}</p>`; mode(true); return; } busy = true; $('next').disabled = true; await api('store', { po_id: po.id, detail_po_id: selected.id, rows: rr, notes: $('notes').value }); alert('Data berhasil dikirim.'); location.reload(); } catch (e) { $('error').textContent = e.message } finally { busy = false; $('next').disabled = false; } };
                    let historyRows = [], activeDate = null, historyRequest = 0;
                    const searchForm = document.querySelector('.search'), searchInput = searchForm.querySelector('input');
                    const dateKey = v => { if (!v) return 'unknown'; const d = new Date(v); if (!Number.isFinite(d.getTime())) return 'unknown'; const parts = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit' }).formatToParts(d); const get = t => parts.find(p => p.type === t).value; return `${get('year')}-${get('month')}-${get('day')}`; };
                    const dateLabel = k => k === 'unknown' ? 'Tanpa tanggal' : k.slice(8, 10) + '/' + k.slice(5, 7);
                    const timeLabel = v => { if (!v) return '-'; const d = new Date(v); return Number.isFinite(d.getTime()) ? new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(d) + ' WIB' : '-'; };
                    function renderHistory() { const panel = $('historyPanel'), term = searchInput.value.trim().toLowerCase(); const filtered = historyRows.filter(r => [r.item_name, r.po_code, r.article_code, r.worker_name, r.sub_name].some(v => String(v ?? '').toLowerCase().includes(term))); const groups = new Map(); filtered.forEach(r => { const k = dateKey(r.created_at); if (!groups.has(k)) groups.set(k, []); groups.get(k).push(r); }); const dates = [...groups.keys()].sort((a, b) => a === 'unknown' ? 1 : b === 'unknown' ? -1 : b.localeCompare(a)); if (!dates.includes(activeDate)) activeDate = dates[0] ?? null; if (!activeDate) { panel.textContent = 'Belum ada riwayat yang sesuai.'; return; } const list = groups.get(activeDate); const multiYear = new Set(dates.filter(k => k !== 'unknown').map(k => k.slice(0, 4))).size > 1; const scroll = panel.querySelector('.history-dates')?.scrollLeft ?? 0; panel.innerHTML = `<div class="history-sticky"><div class="history-dates" role="group" aria-label="Pilih tanggal">${dates.map(k => `<button type="button" data-date="${esc(k)}" class="${k === activeDate ? 'blue' : 'outline'}" aria-pressed="${k === activeDate}">${esc(dateLabel(k) + (multiYear && k !== 'unknown' ? '/' + k.slice(0, 4) : ''))}</button>`).join('')}</div><div class="history-summary"><strong>${esc(activeDate === 'unknown' ? 'Tanpa tanggal' : dateLabel(activeDate) + '/' + activeDate.slice(0, 4))}</strong><small>${list.length} catatan pekerjaan</small></div></div>` + list.map(r => `<div class="card history-entry"><strong>${esc(r.item_name)}</strong><p>${esc(r.po_code)} · ${esc(r.article_code)}</p><div class="rowhead"><span>${esc(r.worker_name)}<br><small>${esc(r.sub_name)}</small></span><b>${esc(r.qty)} PCS</b></div><time>${esc(timeLabel(r.created_at))}</time></div>`).join(''); const tabs = panel.querySelector('.history-dates'); tabs.scrollLeft = scroll; tabs.querySelectorAll('button').forEach(b => b.onclick = () => { activeDate = b.dataset.date; renderHistory(); }); }
                    searchForm.addEventListener('submit', e => { if (!$('historyPanel').hidden) { e.preventDefault(); renderHistory(); } }); searchInput.addEventListener('input', () => { if (!$('historyPanel').hidden) renderHistory(); });
                    $('poTab').onclick = () => { historyRequest++; $('poPanel').hidden = false; $('historyPanel').hidden = true; $('poTab').className = 'blue'; $('historyTab').className = 'outline'; }; $('historyTab').onclick = async () => { const req = ++historyRequest; $('poPanel').hidden = true; $('historyPanel').hidden = false; $('poTab').className = 'outline'; $('historyTab').className = 'blue'; $('historyPanel').textContent = 'Memuat...'; try { const h = await api('history'); if (req !== historyRequest) return; historyRows = h; renderHistory(); } catch (e) { if (req === historyRequest) $('historyPanel').textContent = e.message; } };
        })();</script>@endif
    </main>
    <script>
        (() => { const el = document.querySelector(".sticky"); if (!el) return; const sync = () => document.documentElement.style.setProperty("--packing-sticky-height", Math.ceil(el.getBoundingClientRect().height) + "px"); sync(); if (window.ResizeObserver) new ResizeObserver(sync).observe(el); window.addEventListener("resize", sync); })();
    </script>
</body>

</html>
