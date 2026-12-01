@extends('master.master')

@section('title', 'BOM Samples')

@section('content')

    @php
        $isFactory = str_starts_with(
            strtolower(auth()->user()->email ?? ''),
            'factory@'
        );
    @endphp

    <div class="padding">
        <div class="box">

            <div class="box-header">
                <h2>BOM Samples</h2>
            </div>

            <div class="box-body">

                {{-- GLOBAL LOADER --}}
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

                {{-- TAB NAVIGATION --}}
                <ul class="nav nav-tabs" role="tablist">

                    {{-- BOM DRAFT --}}
                    @if (!$isFactory)
                        <li class="nav-item active">
                            <a class="nav-link active" data-toggle="tab" href="#bom">
                                BOM Draft
                            </a>
                        </li>
                    @endif

                    {{-- LIST HARGA --}}
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#harga">
                            List Harga
                        </a>
                    </li>

                    {{-- MATERIAL FINISHING --}}
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#finishing">
                            Material Finishing
                        </a>
                    </li>

                    {{-- CREATE BOM --}}
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#create-bom">
                            Create BOM
                        </a>
                    </li>

                    {{-- RELEASED BOM --}}
                    <li class="nav-item {{ $isFactory ? 'active' : '' }}">
                        <a class="nav-link {{ $isFactory ? 'active' : '' }}" data-toggle="tab" href="#released-bom">
                            Released BOM
                        </a>
                    </li>

                    {{-- CAD --}}
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#cad">
                            C A D
                        </a>
                    </li>

                </ul>

                {{-- TAB CONTENT --}}
                <div class="tab-content p-a-3">

                    {{-- BOM DRAFT --}}
                    @if (!$isFactory)
                        <div class="tab-pane active" id="bom">
                            @include('pages.bom.partials.bill_of_material')
                        </div>
                    @endif

                    {{-- LIST HARGA --}}
                    <div class="tab-pane" id="harga"></div>

                    {{-- MATERIAL FINISHING --}}
                    <div class="tab-pane" id="finishing"></div>

                    {{-- CREATE BOM --}}
                    <div class="tab-pane" id="create-bom"></div>

                    {{-- RELEASED BOM --}}
                    <div class="tab-pane {{ $isFactory ? 'active' : '' }}" id="released-bom">
                    </div>

                    {{-- CAD --}}
                    <div class="tab-pane" id="cad"></div>

                </div>

            </div>

        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    @include('pages.bom.partials.modal_add_harga')

    <style>
        #global-loader.nw-tetris-active {
            position: fixed !important;
            inset: 0 !important;
            background: #111827 !important;
            z-index: 99999 !important;
            color: white !important;
        }

        #global-loader.nw-tetris-active> :not(.nw-tetris-ui) {
            display: none !important;
        }

        .nw-tetris-ui {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 16px;
            color: #fff;
            background: #111827;
            font-family: Arial, sans-serif;
        }

        .nw-tetris-ui canvas {
            width: 144px;
            height: 180px;
            border: 1px solid #334155;
            border-radius: 5px;
        }

        .nw-tetris-ui strong {
            font-size: 12px;
            letter-spacing: 3px;
        }

        .nw-tetris-ui small {
            color: #7890ae;
            font-size: 11px;
        }

        .nw-tetris-track {
            width: 144px;
            height: 3px;
            background: #253244;
            overflow: hidden;
            border-radius: 4px;
        }

        .nw-tetris-track i {
            display: block;
            width: 40%;
            height: 100%;
            background: #38bdf8;
            animation: nw-tetris-slide 1.2s linear infinite;
        }

        @keyframes nw-tetris-slide {
            from {
                transform: translateX(-100%)
            }

            to {
                transform: translateX(250%)
            }
        }
    </style>
    <script>
        (function () {
            const states = new WeakMap();
            const shapes = [[[1, 1], [1, 1]], [[1, 0], [1, 0], [1, 1]], [[1, 1, 1], [0, 1, 0]], [[1, 1, 1, 1]], [[0, 1, 1], [1, 1, 0]]];
            const colors = ['#fbbf24', '#a78bfa', '#38bdf8', '#34d399', '#fb7185'];
            function make(el) {
                const ui = document.createElement('div'); ui.className = 'nw-tetris-ui'; ui.setAttribute('role', 'status'); ui.innerHTML = '<canvas width="144" height="180"></canvas><strong>LOADING CONTENT..</strong><div class="nw-tetris-track"><i></i></div><small>Please wait a moment</small>'; el.appendChild(ui); el.classList.add('nw-tetris-active');
                const st = { ui, board: Array.from({ length: 10 }, () => Array(8).fill(null)), piece: null, last: 0 }; states.set(el, st); return st;
            }
            function tick(st, t) {
                const b = st.board, g = st.ui.querySelector('canvas').getContext('2d');
                function fits(p, y) { return p.a.every((r, j) => r.every((v, i) => !v || (y + j < 10 && !b[y + j][p.x + i]))); }
                function spawn() { let k = Math.floor(Math.random() * shapes.length), a = shapes[k], best = -1, choices = []; for (let x = 0; x <= 8 - a[0].length; x++) { let p = { a, x, y: 0, c: colors[k] }, y = 0; if (!fits(p, 0)) continue; while (fits(p, y + 1)) y++; if (y > best) { best = y; choices = [p]; } else if (y === best) choices.push(p); } if (!choices.length || best < 1) { b.forEach(r => r.fill(null)); return { a, x: 0, y: 0, c: colors[k] }; } return choices[Math.floor(Math.random() * choices.length)]; }
                if (!st.piece) st.piece = spawn(); if (t - st.last > 100) { st.last = t; let p = st.piece; if (fits(p, p.y + 1)) p.y++; else { p.a.forEach((r, j) => r.forEach((v, i) => { if (v) b[p.y + j][p.x + i] = p.c; })); for (let y = 9; y >= 0; y--)if (b[y].every(Boolean)) { b.splice(y, 1); b.unshift(Array(8).fill(null)); y++; } st.piece = spawn(); } }
                g.fillStyle = '#111827'; g.fillRect(0, 0, 144, 180); function cell(x, y, c) { g.fillStyle = c; g.fillRect(x * 18 + 1, y * 18 + 1, 16, 16); g.fillStyle = 'rgba(255,255,255,.24)'; g.fillRect(x * 18 + 2, y * 18 + 2, 14, 3); }
                for (let y = 0; y < 10; y++)for (let x = 0; x < 8; x++) { g.strokeStyle = '#253044'; g.strokeRect(x * 18, y * 18, 18, 18); if (b[y][x]) cell(x, y, b[y][x]); } let p = st.piece; p.a.forEach((r, j) => r.forEach((v, i) => { if (v) cell(p.x + i, p.y + j, p.c); }));
            }
            let createPending = true;
            document.addEventListener('nw-bom-create-settled', function () { createPending = false; const el = document.getElementById('nw-create-loader'); if (el) el.remove(); });
            function showCreate() { if (createPending && !document.getElementById('nw-create-loader')) { const el = document.createElement('div'); el.id = 'nw-create-loader'; el.style.cssText = 'position:fixed;inset:0;z-index:99999'; document.body.appendChild(el); make(el); } }
            $(document).on('click.nwTetris', 'a[href="#create-bom"]', showCreate);
            function frame(t) { document.querySelectorAll('[id="global-loader"],#nw-create-loader').forEach(el => { if (!el.getClientRects().length || getComputedStyle(el).visibility === 'hidden') return; let st = states.get(el) || make(el); tick(st, t); }); requestAnimationFrame(frame); }
            requestAnimationFrame(frame);
        })();
    </script>


    <script>

        $(document).ready(function () {

            const isFactory = @json($isFactory);

            /*
            |--------------------------------------------------------------------------
            | CREATE BOM
            |--------------------------------------------------------------------------
            */

            $.get('/bom/create-partial', function (html) {

                try {
                    $('#create-bom').html(html);

                    console.log('Create BOM Loaded');
                    console.log(typeof updateDimensionCalculation);
                } finally {
                    document.dispatchEvent(new Event('nw-bom-create-settled'));
                }

            }).fail(function (xhr) {
                document.dispatchEvent(new Event('nw-bom-create-settled'));
                console.error('Create BOM Error:', xhr.status);
            });

            /*
            |--------------------------------------------------------------------------
            | LIST HARGA
            |--------------------------------------------------------------------------
            */

            $('a[href="#harga"]').one('click', function () {

                $('#harga').load('/bom/harga-partial');

            });

            /*
            |--------------------------------------------------------------------------
            | MATERIAL FINISHING
            |--------------------------------------------------------------------------
            */

            $('a[href="#finishing"]').one('click', function () {

                $('#finishing').load('/bom/finishing-partial');

            });

            /*
            |--------------------------------------------------------------------------
            | RELEASED BOM
            |--------------------------------------------------------------------------
            */

            let releasedLoaded = false;

            function loadReleasedBom() {

                if (releasedLoaded) {
                    return;
                }

                releasedLoaded = true;

                $('#released-bom').load(
                    '/bom/released-partial',
                    function (response, status, xhr) {

                        if (status === 'error') {

                            releasedLoaded = false;

                            console.error(
                                'Released BOM Error:',
                                xhr.status
                            );

                        } else {

                            console.log('Released BOM Loaded');

                        }

                    }
                );

            }

            $('a[href="#released-bom"]').on('click', function () {

                loadReleasedBom();

            });

            /*
            |--------------------------------------------------------------------------
            | INITIAL TAB
            |--------------------------------------------------------------------------
            */

            if (isFactory) {

                // Factory langsung masuk Released BOM
                loadReleasedBom();

                console.log('FACTORY ACCOUNT: RELEASED BOM ACTIVE');

            } else {

                console.log('NON FACTORY ACCOUNT: BOM DRAFT ACTIVE');

            }

        });

    </script>

@endsection
