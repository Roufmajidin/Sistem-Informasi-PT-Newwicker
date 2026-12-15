@extends('master.master')

@section('title', 'COG Produksi')

@section('content')

    @php
        // Akun dengan email diawali factory@ tidak diperbolehkan melihat BOM Draft.
        $isFactory = str_starts_with(strtolower(auth()->user()->email ?? ''), 'factory@');
    @endphp

    <div class="padding">

        <div class="box">

            <div class="box-header">

                <h2>COG Production</h2>

            </div>

            <div class="box-body">

                {{-- =====================================================

                GLOBAL LOADER

            ====================================================== --}}

                <div id="global-loader" style="display:none">

                    <div class="loader-content">

                        <div class="spinner-border text-success" style="width:70px;height:70px">

                        </div>

                        <h4 class="mt-4">

                            Sedang mencocokkan data...

                        </h4>

                        <small class="text-muted">

                            Mohon tunggu sebentar

                        </small>

                    </div>

                </div>

                {{-- =====================================================

                TAB NAVIGATION

            ====================================================== --}}

                <ul class="nav nav-tabs" role="tablist">

                    {{-- BOM DRAFT: tidak ditampilkan untuk akun factory@ --}}
                    @unless ($isFactory)
                        <li class="nav-item">
                            <a class="nav-link bom-tab" href="{{ url('/bom-produksi?uri=draft') }}" data-uri="draft">
                                COG Draft
                            </a>
                        </li>
                    @endunless

                    {{-- LIST HARGA --}}

                    <li class="nav-item">

                        <a class="nav-link bom-tab" href="{{ url('/bom-produksi?uri=price_list') }}" data-uri="price_list">

                            List Harga

                        </a>

                    </li>

                    {{-- MATERIAL FINISHING --}}

                    <li class="nav-item">

                        <a class="nav-link bom-tab" href="{{ url('/bom-produksi?uri=finishing') }}" data-uri="finishing">

                            Material Finishing

                        </a>

                    </li>

                    {{-- CREATE BOM --}}

                    <li class="nav-item">

                        <a class="nav-link bom-tab" href="{{ url('/bom-produksi?uri=create_bom') }}" data-uri="create_bom">

                            Create BOM

                        </a>

                    </li>

                    {{-- RELEASED BOM --}}

                    <li class="nav-item">

                        <a class="nav-link bom-tab" href="{{ url('/bom-produksi?uri=released_bom') }}"
                            data-uri="released_bom">

                            Released COG

                        </a>

                    </li>

                    {{-- CAD --}}

                    <li class="nav-item">

                        <a class="nav-link bom-tab" href="{{ url('/bom-produksi?uri=cad') }}" data-uri="cad">

                            C A D

                        </a>

                    </li>

                </ul>

                {{-- =====================================================

                TAB CONTENT

            ====================================================== --}}

                <div class="tab-content p-a-3">

                    {{-- =================================================
                    BOM DRAFT (khusus non-factory)
                ================================================== --}}
                    @unless ($isFactory)
                        <div class="tab-pane" id="bom" style="display:none;">
                            @include('pages.bom2.partials.c_bill_of_material')
                        </div>
                    @endunless

                    {{-- =================================================

                    LIST HARGA

                ================================================== --}}

                    <div class="tab-pane" id="harga" style="display:none;">

                    </div>

                    {{-- =================================================

                    MATERIAL FINISHING

                ================================================== --}}

                    <div class="tab-pane" id="finishing" style="display:none;">

                    </div>

                    {{-- =================================================

                    CREATE BOM

                ================================================== --}}

                    <div class="tab-pane" id="create-bom" style="display:none;">

                    </div>

                    {{-- =================================================

                    RELEASED BOM

                ================================================== --}}

                    <div class="tab-pane" id="released-bom" style="display:none;">

                    </div>

                    {{-- =================================================

                    CAD

                ================================================== --}}

                    <div class="tab-pane" id="cad" style="display:none;">

                    </div>

                </div>

            </div>

        </div>

    </div>

    {{-- =============================================================

    MODAL ADD HARGA

\============================================================== --}}

    @include('pages.bom2.partials.c_modal_add_harga')

    <style>
        .bom-dino-loader {
            text-align: center;
            padding: 24px;
        }

        .bom-dino-loader canvas {
            display: block;
            margin: 0 auto 12px;
            background: #fff;
            border-radius: 0;
            width: 600px;
            max-width: 100%;
            height: auto;
        }

        #global-loader.bom-dino-edit .loader-content> :not(.bom-dino-loader):not(.bom-rubik-loader) {
            display: none !important;
        }

        .bom-rubik-loader .scene {
            width: 90px;
            height: 90px;
            perspective: 600px;
            margin: 0 auto;
            transform: scale(.75)
        }

        .bom-rubik-loader .cube {
            width: 90px;
            height: 90px;
            position: relative;
            transform-style: preserve-3d;
            animation: bomRubikSpin 5s linear infinite
        }

        .bom-rubik-loader .layer {
            position: absolute;
            inset: 0;
            transform-style: preserve-3d
        }

        .bom-rubik-loader .layer.top {
            animation: bomRubikTwist 2.5s ease-in-out infinite
        }

        .bom-rubik-loader .tile {
            position: absolute;
            width: 28px;
            height: 28px;
            border: 2px solid #171717;
            border-radius: 4px;
            background: var(--color);
            backface-visibility: visible
        }

        .bom-rubik-loader .shadow {
            width: 90px;
            height: 12px;
            background: #64748b;
            filter: blur(8px);
            border-radius: 50%;
            margin: 0 auto 14px;
            transform: scale(.75)
        }

        @keyframes bomRubikSpin {
            from {
                transform: rotateX(-25deg) rotateY(0deg)
            }

            to {
                transform: rotateX(-25deg) rotateY(360deg)
            }
        }

        @keyframes bomRubikTwist {

            0%,
            20% {
                transform: rotateY(0)
            }

            45%,
            65% {
                transform: rotateY(90deg)
            }

            90%,
            100% {
                transform: rotateY(180deg)
            }
        }

        @media(prefers-reduced-motion:reduce) {

            .bom-rubik-loader .cube,
            .bom-rubik-loader .layer.top {
                animation: none
            }

            .bom-rubik-loader .cube {
                transform: rotateX(-25deg) rotateY(35deg)
            }
        }

        .bom-rubik-loader {
            text-align: center;
            padding: 24px;
        }

        .bom-loading-message {
            display: block;
            margin-top: 8px;
            color: #64748b;
        }
    </style>
    <script>
        (function() {
            const loadingDyno = false; // true: Dyno, false: Rubik
            const connectionWarningMs = 10000;

            // Sprite artwork from supplied Chromium T-Rex reference.
            function start(canvas) {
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
            window.bomDinoMarkup = function(label) {
                return '<div class="bom-dino-loader" role="status"><canvas width="600" height="150" aria-hidden="true"></canvas><div class="bom-dino-status">' +
                    label + '</div></div>';
            };
            window.bomDinoStart = function(root) {
                const c = root.querySelector('.bom-dino-loader canvas');
                if (c) start(c);
            };
            window.bomLoadingMarkup = function(label) {
                if (loadingDyno) return window.bomDinoMarkup(label).replace('</div></div>',
                    '</div><small class="bom-loading-message">Please wait a moment</small></div>');
                return `<div class="bom-rubik-loader" role="status"><div class="scene" aria-hidden="true"><div class="cube">
<div class="layer top"><div class="tile" style="left:31px;top:31px;--color:#16a34a;transform:translate3d(-30px,-30px,45px) "></div><div class="tile" style="left:31px;top:31px;--color:#2563eb;transform:translate3d(-30px,-30px,-45px) rotateY(180deg)"></div><div class="tile" style="left:31px;top:31px;--color:#dc2626;transform:translate3d(45px,-30px,-30px) rotateY(90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#f97316;transform:translate3d(-45px,-30px,-30px) rotateY(-90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#16a34a;transform:translate3d(0px,-30px,45px) "></div><div class="tile" style="left:31px;top:31px;--color:#2563eb;transform:translate3d(0px,-30px,-45px) rotateY(180deg)"></div><div class="tile" style="left:31px;top:31px;--color:#dc2626;transform:translate3d(45px,-30px,0px) rotateY(90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#f97316;transform:translate3d(-45px,-30px,0px) rotateY(-90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#16a34a;transform:translate3d(30px,-30px,45px) "></div><div class="tile" style="left:31px;top:31px;--color:#2563eb;transform:translate3d(30px,-30px,-45px) rotateY(180deg)"></div><div class="tile" style="left:31px;top:31px;--color:#dc2626;transform:translate3d(45px,-30px,30px) rotateY(90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#f97316;transform:translate3d(-45px,-30px,30px) rotateY(-90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#fff;transform:translate3d(-30px,-30px,-30px) translateY(-15px) rotateX(90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#fff;transform:translate3d(-30px,-30px,0px) translateY(-15px) rotateX(90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#fff;transform:translate3d(-30px,-30px,30px) translateY(-15px) rotateX(90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#fff;transform:translate3d(0px,-30px,-30px) translateY(-15px) rotateX(90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#fff;transform:translate3d(0px,-30px,0px) translateY(-15px) rotateX(90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#fff;transform:translate3d(0px,-30px,30px) translateY(-15px) rotateX(90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#fff;transform:translate3d(30px,-30px,-30px) translateY(-15px) rotateX(90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#fff;transform:translate3d(30px,-30px,0px) translateY(-15px) rotateX(90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#fff;transform:translate3d(30px,-30px,30px) translateY(-15px) rotateX(90deg)"></div></div><div class="layer "><div class="tile" style="left:31px;top:31px;--color:#16a34a;transform:translate3d(-30px,0px,45px) "></div><div class="tile" style="left:31px;top:31px;--color:#2563eb;transform:translate3d(-30px,0px,-45px) rotateY(180deg)"></div><div class="tile" style="left:31px;top:31px;--color:#dc2626;transform:translate3d(45px,0px,-30px) rotateY(90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#f97316;transform:translate3d(-45px,0px,-30px) rotateY(-90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#16a34a;transform:translate3d(0px,0px,45px) "></div><div class="tile" style="left:31px;top:31px;--color:#2563eb;transform:translate3d(0px,0px,-45px) rotateY(180deg)"></div><div class="tile" style="left:31px;top:31px;--color:#dc2626;transform:translate3d(45px,0px,0px) rotateY(90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#f97316;transform:translate3d(-45px,0px,0px) rotateY(-90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#16a34a;transform:translate3d(30px,0px,45px) "></div><div class="tile" style="left:31px;top:31px;--color:#2563eb;transform:translate3d(30px,0px,-45px) rotateY(180deg)"></div><div class="tile" style="left:31px;top:31px;--color:#dc2626;transform:translate3d(45px,0px,30px) rotateY(90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#f97316;transform:translate3d(-45px,0px,30px) rotateY(-90deg)"></div></div><div class="layer "><div class="tile" style="left:31px;top:31px;--color:#16a34a;transform:translate3d(-30px,30px,45px) "></div><div class="tile" style="left:31px;top:31px;--color:#2563eb;transform:translate3d(-30px,30px,-45px) rotateY(180deg)"></div><div class="tile" style="left:31px;top:31px;--color:#dc2626;transform:translate3d(45px,30px,-30px) rotateY(90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#f97316;transform:translate3d(-45px,30px,-30px) rotateY(-90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#16a34a;transform:translate3d(0px,30px,45px) "></div><div class="tile" style="left:31px;top:31px;--color:#2563eb;transform:translate3d(0px,30px,-45px) rotateY(180deg)"></div><div class="tile" style="left:31px;top:31px;--color:#dc2626;transform:translate3d(45px,30px,0px) rotateY(90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#f97316;transform:translate3d(-45px,30px,0px) rotateY(-90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#16a34a;transform:translate3d(30px,30px,45px) "></div><div class="tile" style="left:31px;top:31px;--color:#2563eb;transform:translate3d(30px,30px,-45px) rotateY(180deg)"></div><div class="tile" style="left:31px;top:31px;--color:#dc2626;transform:translate3d(45px,30px,30px) rotateY(90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#f97316;transform:translate3d(-45px,30px,30px) rotateY(-90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#facc15;transform:translate3d(-30px,30px,-30px) translateY(15px) rotateX(-90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#facc15;transform:translate3d(-30px,30px,0px) translateY(15px) rotateX(-90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#facc15;transform:translate3d(-30px,30px,30px) translateY(15px) rotateX(-90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#facc15;transform:translate3d(0px,30px,-30px) translateY(15px) rotateX(-90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#facc15;transform:translate3d(0px,30px,0px) translateY(15px) rotateX(-90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#facc15;transform:translate3d(0px,30px,30px) translateY(15px) rotateX(-90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#facc15;transform:translate3d(30px,30px,-30px) translateY(15px) rotateX(-90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#facc15;transform:translate3d(30px,30px,0px) translateY(15px) rotateX(-90deg)"></div><div class="tile" style="left:31px;top:31px;--color:#facc15;transform:translate3d(30px,30px,30px) translateY(15px) rotateX(-90deg)"></div></div></div></div><div class="shadow"></div><div>${label}</div><small class="bom-loading-message">Please wait a moment</small></div>`;
            };
            window.bomLoadingStart = function(root) {
                const active = root.querySelector('.bom-dino-loader, .bom-rubik-loader');
                if (!active) return;
                if (loadingDyno) window.bomDinoStart(root);
                const message = active.querySelector('.bom-loading-message');
                setTimeout(function() {
                    if (active.isConnected && active.getClientRects().length && message)
                        message.textContent = 'Please check your connection';
                }, connectionWarningMs);
            };
            // Edit and detail navigation; existing click handlers still own navigation and timing.
            document.addEventListener('click', function(e) {
                const a = e.target.closest('a.btn-open-bom');
                if (!a) return;
                const loader = document.getElementById('global-loader');
                if (!loader) return;
                loader.classList.remove('bom-dino-edit');
                const old = loader.querySelector('.bom-dino-loader, .bom-rubik-loader');
                if (old) old.remove();
                if (!/\/bom-produksi\/(edit|show)\//.test(a.pathname)) return;
                const content = loader.querySelector('.loader-content');
                if (!content) return;
                content.insertAdjacentHTML('beforeend', window.bomLoadingMarkup(/\/show\//.test(a.pathname) ?
                    'Memuat Detail BOM...' : 'Memuat Edit Page...'));
                loader.classList.add('bom-dino-edit');
                window.bomLoadingStart(loader);
            }, true);
            window.addEventListener('pageshow', function() {
                const l = document.getElementById('global-loader');
                if (l) {
                    l.classList.remove('bom-dino-edit');
                    const old = l.querySelector('.bom-dino-loader, .bom-rubik-loader');
                    if (old) old.remove();
                }
            });
        })();
    </script>

    <script>
        $(document).ready(function() {

            console.log('====================================');

            console.log('BOM TAB SYSTEM START');

            console.log('====================================');

            /* ============================================================

               TAB MAP

            ============================================================ */

            const isFactory = @json($isFactory);

            const tabMap = {
                ...(isFactory ? {} : {
                    draft: '#bom'
                }),
                price_list: '#harga',
                finishing: '#finishing',
                create_bom: '#create-bom',
                released_bom: '#released-bom',
                cad: '#cad'
            };

            /* ============================================================

               LOAD STATUS

            ============================================================ */

            let loaded = {

                draft: true,

                price_list: false,

                finishing: false,

                create_bom: false,

                released_bom: false,

                cad: false

            };

            /* ============================================================

               GET URI FROM URL

            ============================================================ */

            function getCurrentUri() {

                const params =

                    new URLSearchParams(

                        window.location.search

                    );

                let uri =

                    params.get('uri');

                /*

                 * Kalau tidak ada ?uri=

                 * otomatis Released BOM untuk factory, Draft untuk akun lain

                 */

                if (!uri) {

                    uri = isFactory ? 'released_bom' : 'draft';

                }

                /*

                 * Kalau URI tidak dikenal

                 * kembali ke Released BOM untuk factory, Draft untuk akun lain

                 */

                if (!tabMap[uri]) {

                    uri = isFactory ? 'released_bom' : 'draft';

                }

                return uri;

            }

            /* ============================================================

               UPDATE URL

            ============================================================ */

            function updateUrl(uri) {

                const newUrl =

                    window.location.pathname +

                    '?uri=' +

                    encodeURIComponent(uri);

                window.history.pushState(

                    {

                        uri: uri

                    },

                    '',

                    newUrl

                );

                console.log(

                    'URL changed:',

                    newUrl

                );

            }

            /* ============================================================

               SET ACTIVE NAV

            ============================================================ */

            function setActiveNav(uri) {

                $('.bom-tab').removeClass('active');

                $('.nav-item').removeClass('active');

                const tab =

                    $('.bom-tab[data-uri="' + uri + '"]');

                tab.addClass('active');

                tab.closest('.nav-item')

                    .addClass('active');

            }

            /* ============================================================

               HIDE ALL TAB

            ============================================================ */

            function hideAllTabs() {

                $('.tab-pane')

                    .removeClass('active show')

                    .hide();

            }

            /* ============================================================

               SHOW TAB

            ============================================================ */

            function showTab(uri) {

                if (!tabMap[uri]) {

                    uri = isFactory ? 'released_bom' : 'draft';

                }

                console.log(

                    'SHOW TAB:',

                    uri

                );

                const target =

                    tabMap[uri];

                /*

                 * Active navigation

                 */

                setActiveNav(uri);

                /*

                 * Hide semua

                 */

                hideAllTabs();

                /*

                 * Show target

                 */

                $(target)

                    .addClass('active show')

                    .show();

                /*

                 * Load content

                 */

                loadTab(uri);

            }

            /* ============================================================

               LOAD TAB

            ============================================================ */

            function loadTab(uri) {

                console.log(

                    'LOAD TAB:',

                    uri

                );

                /* ========================================================

                   DRAFT

                ======================================================== */

                if (uri === 'draft') {

                    return;

                }

                /* ========================================================

                   PRICE LIST

                ======================================================== */

                if (uri === 'price_list') {

                    if (loaded.price_list) {

                        return;

                    }

                    loaded.price_list = true;

                    $('#harga').html(`

                <div class="text-center p-4">

                    <div

                        class="spinner-border text-success"

                        role="status">

                    </div>

                    <div class="mt-2 text-muted">

                        Memuat List Harga...

                    </div>

                </div>

            `);

                    $.ajax({

                        url:

                            '/bom-produksi/bom/harga-partial',

                        type: 'GET',

                        cache: false,

                        success: function(html) {

                            console.log(

                                'PRICE LIST LOADED'

                            );

                            $('#harga')

                                .html(html);

                        },

                        error: function(

                            xhr,

                            status,

                            error

                        ) {

                            console.error(

                                'PRICE LIST ERROR:',

                                xhr.status,

                                error,

                                xhr.responseText

                            );

                            loaded.price_list = false;

                            $('#harga').html(`

                        <div class="alert alert-danger">

                            Gagal memuat List Harga.

                            <br>

                            <small>

                                HTTP ${xhr.status}

                            </small>

                        </div>

                    `);

                        }

                    });

                    return;

                }

                /* ========================================================

                   FINISHING

                ======================================================== */

                if (uri === 'finishing') {

                    if (loaded.finishing) {

                        return;

                    }

                    loaded.finishing = true;

                    $('#finishing').html(`

                <div class="text-center p-4">

                    <div

                        class="spinner-border text-success"

                        role="status">

                    </div>

                    <div class="mt-2 text-muted">

                        Memuat Material Finishing...

                    </div>

                </div>

            `);

                    $.ajax({

                        url:

                            '/bom-produksi/bom/finishing-partial',

                        type: 'GET',

                        cache: false,

                        success: function(html) {

                            console.log(

                                'FINISHING LOADED'

                            );

                            $('#finishing')

                                .html(html);

                        },

                        error: function(

                            xhr,

                            status,

                            error

                        ) {

                            console.error(

                                'FINISHING ERROR:',

                                xhr.status,

                                error,

                                xhr.responseText

                            );

                            loaded.finishing = false;

                            $('#finishing').html(`

                        <div class="alert alert-danger">

                            Gagal memuat Material Finishing.

                            <br>

                            <small>

                                HTTP ${xhr.status}

                            </small>

                        </div>

                    `);

                        }

                    });

                    return;

                }

                /* ========================================================

                   CREATE BOM

                ======================================================== */

                if (uri === 'create_bom') {

                    if (loaded.create_bom) {

                        return;

                    }

                    loaded.create_bom = true;

                    /* Original Create BOM spinner (retained)
                        $('#create-bom').html(`

                    <div class="text-center p-4">

                        <div

                            class="spinner-border text-success"

                            role="status">

                        </div>

                        <div class="mt-2 text-muted">

                            Memuat Create BOM...

                        </div>

                    </div>

                `);
                        */
                    $('#create-bom').html(window.bomLoadingMarkup('Memuat Create BOM...'));
                    window.bomLoadingStart(document.getElementById('create-bom'));

                    $.ajax({

                        url:

                            '/bom-produksi/bom/create-partial',

                        type: 'GET',

                        cache: false,

                        success: function(html) {

                            console.log(

                                'CREATE BOM LOADED'

                            );

                            $('#create-bom').html(html);

                            /*

                             * Debug

                             */

                            console.log(

                                'updateDimensionCalculation:',

                                typeof updateDimensionCalculation

                            );

                        },

                        error: function(

                            xhr,

                            status,

                            error

                        ) {

                            console.error(

                                'CREATE BOM ERROR:',

                                xhr.status,

                                error,

                                xhr.responseText

                            );

                            loaded.create_bom = false;

                            $('#create-bom').html(`

                        <div class="alert alert-danger">

                            Gagal memuat Create BOM.

                            <br>

                            <small>

                                HTTP ${xhr.status}

                            </small>

                        </div>

                    `);

                        }

                    });

                    return;

                }

                /* ========================================================

                   RELEASED BOM

                ======================================================== */

                if (uri === 'released_bom') {

                    if (loaded.released_bom) {

                        return;

                    }

                    loaded.released_bom = true;

                    $('#released-bom').html(`

                <div class="text-center p-4">

                    <div

                        class="spinner-border text-success"

                        role="status">

                    </div>

                    <div class="mt-2 text-muted">

                        Memuat Released BOM...

                    </div>

                </div>

            `);

                    $.ajax({

                        url:

                            '/bom-produksi/bom/released-partial',

                        type: 'GET',

                        cache: false,

                        success: function(html) {

                            console.log(

                                'RELEASED BOM LOADED'

                            );

                            $('#released-bom')

                                .html(html);

                        },

                        error: function(

                            xhr,

                            status,

                            error

                        ) {

                            console.error(

                                'RELEASED BOM ERROR:',

                                xhr.status,

                                error,

                                xhr.responseText

                            );

                            loaded.released_bom = false;

                            $('#released-bom').html(`

                        <div class="alert alert-danger">

                            Gagal memuat Released BOM.

                            <br>

                            <small>

                                HTTP ${xhr.status}

                            </small>

                        </div>

                    `);

                        }

                    });

                    return;

                }

                /* ========================================================

                   CAD

                ======================================================== */

                if (uri === 'cad') {

                    console.log(

                        'CAD TAB'

                    );

                    return;

                }

            }

            /* ============================================================

               CLICK TAB

            ============================================================ */

            $(document).on(

                'click',

                '.bom-tab',

                function(e) {

                    e.preventDefault();

                    const uri =

                        $(this).attr('data-uri');

                    console.log(

                        '===================================='

                    );

                    console.log(

                        'CLICK TAB:',

                        uri

                    );

                    /*

                     * Update URL

                     */

                    updateUrl(uri);

                    /*

                     * Tampilkan tab

                     */

                    showTab(uri);

                }

            );

            /* ============================================================

               BACK / FORWARD BROWSER

            ============================================================ */

            window.addEventListener(

                'popstate',

                function() {

                    console.log(

                        'BROWSER NAVIGATION'

                    );

                    const uri =

                        getCurrentUri();

                    console.log(

                        'POPSTATE URI:',

                        uri

                    );

                    showTab(uri);

                }

            );

            /* ============================================================

               INITIAL LOAD

            ============================================================ */

            const initialUri =

                getCurrentUri();

            console.log(

                'INITIAL URI:',

                initialUri

            );

            /*

             * Kalau URL belum mempunyai ?uri=

             * buat sesuai tab awal akun

             */

            if (

                !new URLSearchParams(

                    window.location.search

                ).has('uri')

            ) {

                updateUrl(initialUri);

            }

            /*

             * Tampilkan tab pertama

             */

            showTab(initialUri);

            console.log(

                '===================================='

            );

            console.log(

                'BOM TAB SYSTEM READY'

            );

            console.log(

                '===================================='

            );

        });
    </script>

@endsection
