@extends('master.master')

@section('title', 'Edit BOM')

@section('content')

    <div class="padding">

        @include('pages.bom2.partials.c_create_bom')

    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>

        let isEdit = @json($isEdit);

        let bomId = {{ $bom->id }};

        let bomData = @json($bomData);

        $(document).ready(function () {

            // HEADER
            $('[name="item"]').val(bomData.name);
            $('[name="article_code"]').val(bomData.article_number);

            // DIMENSION
            $('[name="panjang"]').val(bomData.panjang);
            $('[name="lebar"]').val(bomData.lebar);
            $('[name="tinggi"]').val(bomData.tinggi);

            // CARTON SIZE
            $('[name="carton_panjang"]').val(bomData.carton_panjang);
            $('[name="carton_lebar"]').val(bomData.carton_lebar);
            $('[name="carton_tinggi"]').val(bomData.carton_tinggi);

            // LOADABILITY
            $('[name="loadability_pcs"]').val(bomData.loadability_pcs);
            $('[name="loadability_cbm"]').val(bomData.loadability_cbm);

            // IMAGE
            if (bomData.image) {
                $('#preview').attr(
                    'src',
                    '/storage/' + bomData.image
                );
            }

            // GROUP & ITEM
            renderDraft(bomData);

            // ==========================
            // VIEW ONLY
            // ==========================
            if (!isEdit) {

                // disable semua input
                $('input, textarea, select').prop('disabled', true);

                // input readonly tetap terlihat normal
                $('input[readonly]').prop('disabled', false);

                // sembunyikan tombol aksi
                $('#btn-update-bom').hide();
                $('#btn-save-bom').hide();
                $('#btn-add-header').hide();
                $('#btn-add-summary').hide();

                $('.btn-add-child').hide();
                $('.btn-add-sub-price').hide();

                $('.btn-remove-child').hide();
                $('.btn-remove-header').hide();
                $('.btn-remove-sub-price').hide();
                $('.btn-remove-summary').hide();

                $('.btn-select-material').hide();

                // sembunyikan upload gambar
                $('#bom_image').hide();
            }

        });
    </script>

    {{-- Finish indicator on Edit and Detail BOM, after page and existing ready handlers complete. --}}
    <div id="bom-edit-finish" role="status"
        style="position:fixed;inset:0;z-index:999999;background:rgba(255,255,255,.96);display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:700;color:#475569;pointer-events:none">
        <div style="width:600px;max-width:95%;text-align:center"><canvas width="600" height="150"
                style="width:100%;height:auto" aria-hidden="true"></canvas>
            <div class="bom-edit-dino-status">Loading BOM...</div>
        </div>
    </div>
    <script>
        (function () {
            // Sprite artwork from supplied Chromium T-Rex reference.
            function start(canvas) {
                const ctx = canvas.getContext('2d'); if (!ctx) return;
                const sources = { "trex": "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAQgAAAAvAgMAAABiRrxWAAAADFBMVEX///9TU1P39/f///+TS9URAAAAAXRSTlMAQObYZgAAAPpJREFUeF7d0jFKRkEMhdGLMM307itNLALyVmHvJuzTDMjdn72E95PGFEZSmeoU4YMMgxhskvQec8YSVFX1NhGcS5ywtbmC8khcZeKq+ZWJ4F8Sr2+ZCErjkJFEfcjAc/6/BMlfcz6xHdhRthYzIZhIHMcTVY1scUUiAphK8CMSPUbieTBhvD9Lj0vyV4wklEGzHpciKGOJoBp7XDcFs4kWxxM7Ey3iZ8JbzASAvMS7XLOJHTTvEkEZSeQl7DMuwVyCasqK5+XzQRYLUJlMbPXjFcn3m8eKBSjWZMJwvGIOvViAzCbUj1VEDoqFOEQGE3SyInJQLOQMJL4B7enP1UbLXJQAAAAASUVORK5CYII=", "obstacle-small": "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAGYAAAAjCAMAAABRlI+PAAAADFBMVEX////////39/dTU1PhglcSAAAAAXRSTlMAQObYZgAAAPNJREFUeF7tlkEKwzAMBLXr//+5iQhU7gRRQkyhZI+DhwH74jhmO+oIJBVwURljuAXagG5QqkSgBLqg3JnxJ1Cb8SmQ3o6gpO85owGlOB4m2BNKJ11BSd01owGlOHkcIAuHkz6UNpPKgozPM54dADHjJuNhZiJxdQCQgZJeBczgCAAy3yhPJvcnmdC9mZwBIsQMFV5AkzHBNknFgcKM+oyDIFcfCAoy03m+jSMIcmoVZkKqSjr1fghyahRmoKRUHYLiSI1SMlCq5CDgX6BXmKkfn+oQ0KEyyrzoy8GbXJ9xrM/YjhUZgl9nnsyTCe9rgSRdV15CwRcIEu8GGQAAAABJRU5ErkJggg==", "cloud": "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAC4AAAAOCAQAAAD6HOaKAAAAU0lEQVR4XrWSsQkAQAgD3X9El/ELixQpJHCfdApnUCtXz7o49cgagaGPaq4rIwAP9s/C7R7UX3inJ0BDb6qWDC7ScOR/QWjRlFizuPwLtTLj+qkH6DjD2wLtikUAAAAASUVORK5CYII=", "horizon": "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAABLAAAAAMAgMAAAAPCKxBAAAABlBMVEX///9TU1NYzE1OAAAAAXRSTlMAQObYZgAAALJJREFUeF7t1EEKAyEMhtEvMNm7sPfJEVyY+1+ltLgYAsrQCtWhbxEhQvgxIJtSZypxa/WGshgzKdbq/UihMFMlt3o/CspEYoihIMaAb6mCvM6C+BTAeyo+wN4yykV/6pVfkdLpVyI1hh7GJ6QunUoLEQlQglNP2nkQkeF8+ei9cLxMue1qxVRfk1Ej0s6AEGWfVOk0QUtnK5Xo0Lac6wpdtnQqB6VxomPaz+dgF1PaqqmeWJlz1jYUaSIAAAAASUVORK5CYII=" };
                const imgs = {};
                Object.keys(sources).forEach(k => { imgs[k] = new Image(); imgs[k].src = sources[k]; });
                let elapsed = 0, last = null;
                function sprite(k, ...args) { const im = imgs[k]; if (im.complete && im.naturalWidth) ctx.drawImage(im, ...args); }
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
                    ctx.fillStyle = '#535353'; ctx.font = 'bold 14px monospace'; ctx.textAlign = 'right';
                    ctx.fillText(String(Math.floor(elapsed / 100)).padStart(5, '0'), 585, 20);
                    requestAnimationFrame(draw);
                }
                requestAnimationFrame(draw);
            }
            const canvas = document.querySelector('#bom-edit-finish canvas');
            if (canvas) start(canvas);
            function finish() {
                const el = document.getElementById('bom-edit-finish');
                if (!el) return;
                el.querySelector('canvas').dataset.finished = '1';
                el.querySelector('.bom-edit-dino-status').textContent = 'FINISH ✓';
                el.style.color = '#16a34a';
                setTimeout(function () { el.remove(); }, 500);
            }
            $(function () {
                if (document.readyState === 'complete') finish();
                else window.addEventListener('load', finish, { once: true });
            });
        })();
    </script>
@endsection
