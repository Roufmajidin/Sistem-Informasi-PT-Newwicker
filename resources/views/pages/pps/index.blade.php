@extends('master.master')
@section('title', 'PPS')
@section('content')
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap');

        #ppsPage {
            padding: 16px;
            color: #222
        }

        #ppsPage .ppsbar {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
            background: white;
            padding: 12px;
            position: sticky;
            top: 0;
            z-index: 2
        }

        #ppsPage input,
        #ppsPage button,
        #ppsPage a.ppsbtn {
            padding: 8px 12px;
            border: 1px solid #ccc;
            border-radius: 3px;
            background: white;
            color: #222
        }

        #ppsPage .ppsscroll {
            overflow: auto;
            max-height: 65vh;
            background: white
        }

        #ppsPage table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            white-space: nowrap
        }

        #ppsPage th,
        #ppsPage td {
            padding: 10px;
            border-bottom: 1px solid #ddd
        }

        #ppsPage th {
            position: sticky;
            top: 0;
            background: #eee;
            z-index: 1
        }

        #ppsPage dialog {
            border: 1px solid #ccc;
            padding: 0;
            width: min(1600px, 92vw);
            max-width: min(1600px, 92vw);
            height: 90vh;
            max-height: 90vh;
            margin: auto;
            overflow: hidden
        }

        #ppsPage dialog[open] { display: flex; flex-direction: column; }
        #ppsPage dialog > div:first-child { flex: 0 0 auto; }
        #ppsPage dialog > iframe, #ppsPage dialog > #ppsWait { flex: 1 1 0; min-height: 0; height: auto; display: block; }
        #ppsPage dialog > #ppsWait { display: flex; }
        #ppsPage dialog::backdrop {
            background: #0007
        }

        #ppsPage #ppsWait {
            height: calc(100% - 48px);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
            color: #535353;
        }

        #ppsPage iframe {
            width: 100%;
            height: calc(100% - 48px);
            border: 0
        }

        #ppsToast {
            position: fixed;
            right: 20px;
            top: 85px;
            z-index: 99999;
            background: #222;
            color: white;
            padding: 10px 16px;
            border-radius: 4px;
            max-width: 350px
        }

        #ppsPage .ppsfooter {
            padding: 12px
        }

        #ppsPage {
            font-family: Poppins, Arial, sans-serif;
            background: #fff
        }

        #ppsPage .ppsbar {
            padding: 12px 0
        }

        #ppsPage .ppsbar h4 {
            font-weight: 600
        }

        #ppsPage table {
            table-layout: auto
        }

        #ppsPage th {
            background: #30343a !important;
            color: #fff !important;
            font-weight: 600;
            text-align: left
        }

        #ppsPage td {
            color: #222;
            background: #fff
        }

        #ppsPage tr:hover td {
            background: #f6f6f6
        }

        #ppsPage th:last-child,
        #ppsPage td:last-child {
            width: 1%;
            white-space: nowrap
        }

        #ppsPage .ppsbtn,
        #ppsPage button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            text-decoration: none;
            cursor: pointer
        }

        #ppsPage .ppsbar>button {
            background: #262626;
            color: #fff;
            border-color: #262626
        }

        #ppsPage .pps-action {
            padding: 7px 9px !important
        }

        #ppsPage .pps-action svg {
            width: 17px;
            height: 17px;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.7;
            stroke-linecap: round;
            stroke-linejoin: round
        }

        #ppsPage .pps-search {
            min-width: 250px
        }

        #ppsPage .ppsscroll {
            max-height: 70vh
        }

        #ppsPage .ppsfooter {
            padding: 10px 0
        }

        #ppsPage [hidden] {
            display: none !important
        }

        #ppsDinoOverlay {
            position: fixed;
            inset: 0;
            z-index: 99998;
            background: #fffffff5;
            display: grid;
            place-items: center;
            color: #535353;
            font-family: Poppins, Arial, sans-serif;
            text-align: center
        }

        #ppsDinoOverlay[hidden] {
            display: none !important
        }

        #ppsDinoOverlay canvas {
            display: block;
            width: 600px;
            max-width: 85vw;
            height: auto;
            margin: 0 auto 12px;
            image-rendering: pixelated
        }

        #ppsDinoOverlay small {
            display: block;
            margin-top: 8px;
            color: #777
        }
    </style>
    <div id="ppsDinoOverlay" role="status" aria-live="polite">
        <div>
            <div id="ppsDinoCanvas"></div><strong id="ppsDinoMessage">Please wait, retrieving PPS
                data...</strong><small>Loading PPS</small>
        </div>
    </div>
    <div id="ppsPage">
        <div class="ppsbar">
          @section('btn')
            <h4 style="margin:0">Pre Production Sample Card</h4>
          @endsection
            <a class="ppsbtn" href="{{ route('pass-card.index') }}" data-turbo="false">Go to Pass Card's</a>
            <form id="ppsSearchForm" method="GET" action="{{ route('pre-production-samples.index') }}"
                style="display:flex;gap:6px;margin-left:auto"><input class="pps-search" id="ppsSearch" name="q"
                    value="{{ $q }}" placeholder="Cari article, product, PFI"><a class="ppsbtn"
                    href="{{ route('pre-production-samples.index') }}">Reset</a></form><button type="button" onclick="ppsOpen(null,'edit')">+
                PPS</button>
        </div>
        <div id="ppsResults">
            <div class="ppsscroll">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Article Code</th>
                            <th>Product Name</th>
                            <th>PFI Code</th>
                            <th>PPS Date</th>
                            <th>Created By</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                            <tr>
                                <td>{{ $rows->firstItem() + $loop->index }}</td>
                                <td>{{ $row->article_code }}</td>
                                <td>{{ $row->product_name }}</td>
                                <td>{{ $row->pfi_code }}</td>
                                <td>{{ $row->pps_date->format('d/m/Y') }}</td>
                                <td>{{ $row->creator?->name ?? $row->created_by }}</td>
                                <td><button class="pps-action" title="Detail" aria-label="Detail"
                                        onclick="ppsOpen({{ $row->id }},'view')"><svg viewBox="0 0 24 24"
                                            aria-hidden="true">
                                            <path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg></button>
                                    @if ((int) $row->created_by === (int) auth()->id())
                                        <button class="pps-action" title="Edit" aria-label="Edit"
                                            onclick="ppsOpen({{ $row->id }},'edit')"><svg viewBox="0 0 24 24"
                                                aria-hidden="true">
                                                <path d="m15 5 4 4M4 20l4-1L20 7l-4-4L4 15z" />
                                            </svg></button>
                                        @endif <a class="ppsbtn pps-action" title="Excel" aria-label="Excel"
                                            onclick="ppsExport(event,this)" href="{{ route('pre-production-samples.excel', $row) }}"><svg
                                                viewBox="0 0 24 24" aria-hidden="true">
                                                <rect x="4" y="3" width="16" height="18" rx="1" />
                                                <path d="M4 9h16M4 15h16M10 9v12" />
                                            </svg></a>
                                    @if ((int) $row->created_by === (int) auth()->id())
                                    <button type="button" class="pps-action" style="color:#b91c1c" title="Delete" aria-label="Delete" onclick="ppsDelete(this, {{ $row->id }})"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/></svg></button>
                                    @endif
                                </td>
                        </tr>@empty<tr>
                                <td colspan="7">Belum ada PPS.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="ppsfooter">{{ $rows->links() }}</div>
        </div>
        <dialog id="ppsDialog">
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 12px"><strong
                    id="ppsTitle">PPS</strong><button onclick="document.getElementById('ppsDialog').close()">Tutup
                    ×</button></div>
            <div id="ppsWait" role="status" style="padding:24px;text-align:center" hidden>Loading PPS...</div><iframe
                id="ppsFrame" title="PPS document" hidden></iframe>
        </dialog>
    </div>
    <div id="ppsToast" hidden role="status"></div>
    <script>
        const ppsBase = @json(route('pre-production-samples.index')),
            ppsToken = @json(csrf_token()),
            ppsToday = @json(now()->toDateString()),
            ppsCard = @json(view('pages.pps.card')->render());
        let ppsTimer, ppsOpenSeq = 0;

        async function ppsDelete(button,id){
            if(!window.confirm('Are you sure you want to delete this data?')) return;
            button.disabled=true;
            try {
                await ppsRequest(ppsBase+'/'+id,{method:'DELETE'});
                window.location.reload();
            } catch(e){ppsToast(e.message || 'Delete failed',true);button.disabled=false;}
        }
        function ppsToast(message, error = false) {
            const t = document.getElementById('ppsToast');
            t.textContent = message;
            t.style.background = error ? '#a52b2b' : '#222';
            t.hidden = false;
            clearTimeout(ppsTimer);
            ppsTimer = setTimeout(() => t.hidden = true, 3500);
        }
        async function ppsRequest(url, options = {}) {
            const r = await fetch(url, {
                ...options,
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': ppsToken,
                    ...options.headers
                }
            });
            const d = await r.json().catch(() => ({}));
            if (!r.ok) throw Error(Object.values(d.errors ?? {}).flat().join(' · ') || d.message || ('HTTP ' + r
                .status));
            return d;
        }
        function ppsLookup(kind, params, signal) {
            return ppsRequest(ppsBase + '/lookup/' + kind + '?' + params.toString(), {signal});
        }
        let ppsFrameReady, ppsDetailAbort;

        function ppsPrepareFrame() {
            if (!ppsFrameReady) {
                const f = document.getElementById('ppsFrame');
                ppsFrameReady = new Promise((resolve, reject) => {
                    f.onload = () => {
                        if (typeof f.contentWindow.initPps === 'function') resolve(f);
                        else reject(Error('Form PPS gagal dimuat'));
                    };
                    f.srcdoc = ppsCard;
                }).catch(e => {
                    ppsFrameReady = null;
                    throw e;
                });
            }
            return ppsFrameReady;
        }
        async function ppsOpen(id, mode) {
            const seq = ++ppsOpenSeq;
            document.getElementById('ppsFrame').contentWindow?.closePicker?.();
            ppsDetailAbort?.abort();
            const ctrl = new AbortController();
            ppsDetailAbort = ctrl;
            const dialog = document.getElementById('ppsDialog'),
                frame = document.getElementById('ppsFrame'),
                wait = document.getElementById('ppsWait');
            document.getElementById('ppsTitle').textContent = mode === 'view' ? 'Detail PPS' : id ? 'Edit PPS' :
                'New PPS';
            frame.hidden = true;
            wait.hidden = false;
            wait.replaceChildren();
            const canvas = document.createElement('canvas');
            canvas.width = 600;
            canvas.height = 150;
            canvas.style.cssText = 'display:block;width:600px;max-width:100%;height:auto;margin:0 auto 12px;image-rendering:pixelated';
            canvas.setAttribute('aria-hidden', 'true');
            const message = document.createElement('strong');
            message.textContent = mode === 'view' ? 'Please wait, retrieving PPS details...' : id ? 'Please wait, preparing your PPS document...' : 'Please wait, preparing a new PPS document...';
            wait.append(canvas, message);
            if (!dialog.open) dialog.showModal();
            ppsDinoStart(canvas);
            try {
                const [row] = await Promise.all([id ? ppsRequest(ppsBase + '/' + id, {
                    signal: ctrl.signal
                }) : Promise.resolve(null), ppsPrepareFrame()]);
                if (seq !== ppsOpenSeq || !dialog.open) return;
                frame.hidden = false;
                frame.contentWindow.initPps(row, mode, ppsToday);
                wait.hidden = true;
                wait.replaceChildren();
            } catch (e) {
                if (seq !== ppsOpenSeq || e.name === 'AbortError') return;
                wait.textContent = e.message;
                ppsToast(e.message, true);
            }
        }
        document.getElementById('ppsDialog').addEventListener('close', () => {
            ++ppsOpenSeq;
            document.getElementById('ppsFrame').contentWindow?.closePicker?.();
            ppsDetailAbort?.abort();
            document.getElementById('ppsWait').replaceChildren();
        });
        async function ppsSave(id, payload) {
            const d = await ppsRequest(ppsBase + (id ? '/' + id : ''), {
                method: id ? 'PUT' : 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload)
            });
            document.getElementById('ppsDialog').close();
            sessionStorage.setItem('ppsSavedToast', d.message);
            location.reload();
        }
        if ('requestIdleCallback' in window) requestIdleCallback(() => ppsPrepareFrame().catch(() => {}), {
            timeout: 1500
        });
        else setTimeout(() => ppsPrepareFrame().catch(() => {}), 300);
        const ppsSaved = sessionStorage.getItem('ppsSavedToast');
        if (ppsSaved) {
            sessionStorage.removeItem('ppsSavedToast');
            ppsToast(ppsSaved);
        }


        function ppsDinoStart(canvas) {
            const ctx = canvas.getContext('2d');
            if (!ctx) return;
            const sources = {
                "trex": "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAQgAAAAvAgMAAABiRrxWAAAADFBMVEX///9TU1P39/f///+TS9URAAAAAXRSTlMAQObYZgAAAPpJREFUeF7d0jFKRkEMhdGLMM307itNLALyVmHvJuzTDMjdn72E95PGFEZSmeoU4YMMgxhskvQec8YSVFX1NhGcS5ywtbmC8khcZeKq+ZWJ4F8Sr2+ZCErjkJFEfcjAc/6/BMlfcz6xHdhRthYzIZhIHMcTVY1scUUiAphK8CMSPUbieTBhvD9Lj0vyV4wklEGzHpciKGOJoBp7XDcFs4kWxxM7Ey3iZ8JbzASAvMS7XLOJHTTvEkEZSeQl7DMuwVyCasqK5+XzQRYLUJlMbPXjFcn3m8eKBSjWZMJwvGIOvViAzCbUj1VEDoqFOEQGE3SyInJQLOQMJL4B7enP1UbLXJQAAAAASUVORK5CYII=",
                "obstacle-small": "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAGYAAAAjCAMAAABRlI+PAAAADFBMVEX////////39/dTU1PhglcSAAAAAXRSTlMAQObYZgAAAPNJREFUeF7tlkEKwzAMBLXr//+5iQhU7gRRQkyhZI+DhwH74jhmO+oIJBVwURljuAXagG5QqkSgBLqg3JnxJ1Cb8SmQ3o6gpO85owGlOB4m2BNKJ11BSd01owGlOHkcIAuHkz6UNpPKgozPM54dADHjJuNhZiJxdQCQgZJeBczgCAAy3yhPJvcnmdC9mZwBIsQMFV5AkzHBNknFgcKM+oyDIFcfCAoy03m+jSMIcmoVZkKqSjr1fghyahRmoKRUHYLiSI1SMlCq5CDgX6BXmKkfn+oQ0KEyyrzoy8GbXJ9xrM/YjhUZgl9nnsyTCe9rgSRdV15CwRcIEu8GGQAAAABJRU5ErkJggg==",
                "cloud": "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAC4AAAAOCAQAAAD6HOaKAAAAU0lEQVR4XrWSsQkAQAgD3X9El/ELixQpJHCfdApnUCtXz7o49cgagaGPaq4rIwAP9s/C7R7UX3inJ0BDb6qWDC7ScOR/QWjRlFizuPwLtTLj+qkH6DjD2wLtikUAAAAASUVORK5CYII=",
                "horizon": "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAABLAAAAAMAgMAAAAPCKxBAAAABlBMVEX///9TU1NYzE1OAAAAAXRSTlMAQObYZgAAALJJREFUeF7t1EEKAyEMhtEvMNm7sPfJEVyY+1+ltLgYAsrQCtWhbxEhQvgxIJtSZypxa/WGshgzKdbq/UihMFMlt3o/CspEYoihIMaAb6mCvM6C+BTAeyo+wN4yykV/6pVfkdLpVyI1hh7GJ6QunUoLEQlQglNP2nkQkeF8+ei9cLxMue1qxVRfk1Ej0s6AEGWfVOk0QUtnK5Xo0Lac6wpdtnQqB6VxomPaz+dgF1PaqqmeWJlz1jYUaSIAAAAASUVORK5CYII="
            };
            const imgs = {};
            Object.keys(sources).forEach(k => {
                imgs[k] = new Image();
                imgs[k].src = sources[k];
            });
            let elapsed = 0,
                last = null;

            function sprite(k, ...args) {
                const im = imgs[k];
                if (im.complete && im.naturalWidth) ctx.drawImage(im, ...args);
            }

            function draw(t) {
                if (!canvas.isConnected || canvas.dataset.finished) return;
                if (last !== null && canvas.getClientRects().length) elapsed += Math.min(t - last, 50);
                last = t;
                ctx.clearRect(0, 0, 600, 150);
                const x = 600 - (elapsed * .28) % 650;
                const jump = x < 180 && x > 0 ? Math.sin((180 - x) / 180 * Math.PI) * 85 : 0;
                const frame = jump > 0 ? 0 : (Math.floor(elapsed / 83) % 2 ? 88 : 132);
                sprite('trex', frame, 0, 44, 47, 50, 93 - jump, 44, 47);
                sprite('obstacle-small', 0, 0, 17, 35, x, 105, 17, 35);
                sprite('cloud', 0, 0, 46, 14, 600 - (elapsed * .025) % 650, 35, 46, 14);
                sprite('cloud', 0, 0, 46, 14, 600 - (elapsed * .025 + 300) % 650, 55, 46, 14);
                const offset = Math.floor(elapsed * .28) % 600;
                sprite('horizon', offset, 0, 600 - offset, 12, 0, 127, 600 - offset, 12);
                if (offset) sprite('horizon', 0, 0, offset, 12, 600 - offset, 127, offset, 12);
                ctx.fillStyle = '#535353';
                ctx.font = 'bold 14px monospace';
                ctx.textAlign = 'right';
                ctx.fillText(String(Math.floor(elapsed / 100)).padStart(5, '0'), 585, 20);
                requestAnimationFrame(draw);
            }
            requestAnimationFrame(draw);
        }

        let ppsExportBusy = false;

        function ppsDinoShow(message) {
            const overlay = document.getElementById('ppsDinoOverlay'),
                host = document.getElementById('ppsDinoCanvas');
            host.replaceChildren();
            const canvas = document.createElement('canvas');
            canvas.width = 600;
            canvas.height = 150;
            canvas.setAttribute('aria-hidden', 'true');
            host.append(canvas);
            document.getElementById('ppsDinoMessage').textContent = message;
            overlay.hidden = false;
            ppsDinoStart(canvas);
        }

        function ppsDinoHide() {
            document.getElementById('ppsDinoOverlay').hidden = true;
            document.getElementById('ppsDinoCanvas').replaceChildren();
        }
        async function ppsExport(event, link) {
            event.preventDefault();
            if (ppsExportBusy) return;
            ppsExportBusy = true;
            ppsDinoShow('Please wait, preparing your Excel file...');
            try {
                const r = await fetch(link.href, {
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                    }
                });
                if (!r.ok || !(r.headers.get('Content-Type') || '').includes('spreadsheetml')) throw Error(
                    'Excel export failed (HTTP ' + r.status + ')');
                const blob = await r.blob();
                const cd = r.headers.get('Content-Disposition') || '';
                let name = 'PPS.xlsx';
                const utf = cd.match(/filename\*=UTF-8''([^;]+)/i),
                    plain = cd.match(/filename="([^"]+)"|filename=([^;]+)/i);
                if (utf) {
                    try {
                        name = decodeURIComponent(utf[1]);
                    } catch {}
                } else if (plain) name = (plain[1] || plain[2]).trim();
                const url = URL.createObjectURL(blob),
                    a = document.createElement('a');
                a.href = url;
                a.download = name;
                document.body.append(a);
                a.click();
                a.remove();
                setTimeout(() => URL.revokeObjectURL(url), 60000);
                ppsToast('Excel ready');
            } catch (e) {
                ppsToast(e.message, true);
            } finally {
                ppsExportBusy = false;
                ppsDinoHide();
            }
        }
        ppsDinoShow('Please wait, retrieving PPS data...');
        // Initial server-rendered list is already available; wait for page readiness, not an artificial delay.
        if (document.readyState === 'complete') ppsDinoHide();
        else window.addEventListener('load', () => {
            if (!ppsExportBusy) ppsDinoHide();
        }, {
            once: true
        });
        window.addEventListener('pageshow', () => {
            if (!ppsExportBusy) ppsDinoHide();
        });

        let ppsSearchTimer, ppsSearchAbort;
        async function ppsSearchRun() {
            const input = document.getElementById('ppsSearch');
            if (!input) return;
            ppsSearchAbort?.abort();
            const controller = new AbortController();
            ppsSearchAbort = controller;
            const url = new URL(ppsBase, location.origin);
            if (input.value.trim()) url.searchParams.set('q', input.value.trim());
            try {
                const r = await fetch(url, {
                    signal: controller.signal,
                    headers: {
                        Accept: 'text/html'
                    }
                });
                if (!r.ok) throw Error('Pencarian gagal');
                const doc = new DOMParser().parseFromString(await r.text(), 'text/html');
                const results = doc.getElementById('ppsResults');
                if (!results) throw Error('Halaman PPS tidak ditemukan');
                if (controller.signal.aborted) return;
                document.getElementById('ppsResults').innerHTML = results.innerHTML;
                history.replaceState(history.state, '', url);
            } catch (e) {
                if (e.name !== 'AbortError') ppsToast(e.message, true);
            }
        }
        document.getElementById('ppsSearch').addEventListener('input', () => {
            ppsSearchAbort?.abort();
            clearTimeout(ppsSearchTimer);
            ppsSearchTimer = setTimeout(ppsSearchRun, 350);
        });
        document.getElementById('ppsSearchForm').addEventListener('submit', e => {
            e.preventDefault();
            clearTimeout(ppsSearchTimer);
            ppsSearchRun();
        });
    </script>
@endsection
