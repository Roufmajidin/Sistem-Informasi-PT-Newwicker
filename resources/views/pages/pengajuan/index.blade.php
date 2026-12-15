@extends('master.master')
@section('title', 'Pengajuan')

@section('content')
    <style>
        .swal2-container {
            z-index: 2147483000 !important;
        }

        .nw-attachment-section {
            width: 100%;
            margin: 18px 0
        }

        .nw-attachment-grid,
        .nw-edit-sign-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 12px
        }

        .nw-attachment-thumb {
            background: white;
            border: 1px solid #ddd;
            padding: 5px;
            cursor: zoom-in;
            width: 150px;
            max-width: 100%
        }

        .nw-attachment-thumb img {
            width: 100%;
            height: 110px;
            object-fit: contain
        }

        .nw-attachment-thumb small {
            display: block;
            color: #555
        }

        .nw-edit-sign-card {
            flex: 1 1 180px;
            max-width: 280px;
            border: 1px solid #ddd;
            padding: 10px;
            text-align: center
        }

        .nw-edit-sign-space {
            height: 80px;
            display: grid;
            place-items: center
        }

        .nw-edit-sign-space img {
            max-width: 100%;
            max-height: 76px
        }

        .pg-toolbar {
            position: sticky;
            top: 0;
            z-index: 5;
            background: #fff;
            flex-wrap: wrap;
            gap: 10px;
            align-items: flex-end !important
        }

        .pg-tabs {
            margin-left: auto;
            display: flex;
            gap: 4px;
            flex-wrap: wrap;
            align-self: flex-end;
            margin-bottom: 6px
        }

        .pg-scroll {
            overflow: auto;
            max-height: calc(100dvh - 245px);
            min-height: 150px
        }

        .pg-scroll table {
            margin-bottom: 0;
            border-collapse: separate;
            border-spacing: 0
        }

        .pg-scroll thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            white-space: nowrap
        }

        .pg-loading {
            text-align: center;
            font-size: 12px;
            color: #667085;
            padding: 6px
        }

        @media(max-width:600px) {
            .pg-tabs {
                margin-left: 0
            }

            .pg-scroll {
                max-height: calc(100dvh - 290px)
            }
        }

        .director-thumb {
            position: relative;
            display: inline-flex;
            width: 48px;
            height: 48px;
            padding: 0;
            margin: 2px;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            overflow: hidden;
            background: #fff;
            cursor: zoom-in
        }

        .director-thumb img {
            width: 100%;
            height: 100%;
            object-fit: contain
        }

        .director-thumb span {
            position: absolute;
            inset: 0;
            display: grid;
            place-items: center;
            background: #0007;
            opacity: 0;
            color: white
        }

        .director-thumb:hover span,
        .director-thumb:focus span {
            opacity: 1
        }

        .director-add-photo {
            display: block;
            border: 1px dashed #94a3b8;
            border-radius: 4px;
            padding: 5px;
            text-align: center;
            color: #1757ac;
            cursor: pointer;
            font-size: 12px
        }

        .director-add-photo input {
            display: none !important
        }

        .director-row-preview {
            display: flex;
            flex-wrap: wrap
        }
    </style>
    @if (session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif
<style>
#nw-zoom-guide:not([open]){display:none!important}
#nw-zoom-guide[open]{display:block!important;position:fixed!important;inset:0!important;margin:auto!important;width:min(760px,94vw)!important;max-height:94vh!important;padding:0!important;border:0!important;border-radius:14px;background:white;color:#243447;overflow:auto;box-shadow:0 18px 60px #0005}
#nw-zoom-guide::backdrop{background:rgba(15,23,42,.65)}
#nw-zoom-guide .zg-card{padding:22px;box-sizing:border-box}
#nw-zoom-guide .zg-image{display:block;width:100%;max-height:55vh;object-fit:contain;margin:12px auto}
#nw-zoom-guide .zg-footer{display:flex;align-items:center;gap:8px;margin-top:16px}
#nw-zoom-guide [hidden]{display:none!important}
@media print{#nw-zoom-guide{display:none!important}}
</style>
    <dialog id="nw-zoom-guide" aria-labelledby="zg-title">
        <div class="zg-card">
            <small id="zg-step" style="color:#64748b">STEP 1 / 2</small>
            <h3 id="zg-title" style="margin:8px 0">Touchpad Pinch-to-Zoom</h3>
            <p id="zg-desc">Arahkan kursor ke tabel, lalu renggangkan atau rapatkan dua jari pada touchpad untuk mengatur zoom.</p>
            <img class="zg-image" id="zg-image" alt="Panduan zoom tabel" src="{{ asset('assets/Touchpad Pinch-to-Zoom Guide.png') }}" data-pinch="{{ asset('assets/Touchpad Pinch-to-Zoom Guide.png') }}" data-mouse="{{ asset('assets/zoom-mouse.png') }}" data-mouse-legacy="{{ asset('assets/Ctrl + Scroll Mouse_ Table Zoom Guide.png') }}">
            <p id="zg-image-error" hidden style="color:#b45309;font-size:13px"></p>
            <div class="zg-footer">
                <button type="button" class="btn btn-outline-secondary" id="zg-skip">Skip</button>
                <span style="flex:1"></span>
                <button type="button" class="btn btn-outline-primary" id="zg-back" hidden>Back</button>
                <button type="button" class="btn btn-primary" id="zg-next">Next</button>
            </div>
        </div>
    </dialog>
<script>
(function(){
 const key='nw_pengajuan_zoom_guide_v1';
 function init(){
  const d=document.getElementById('nw-zoom-guide');
  if(!d || d.dataset.ready) return;
  d.dataset.ready='1';
  document.body.appendChild(d);
  let step=0;
  const q=id=>d.querySelector('#'+id), img=q('zg-image'), next=q('zg-next'), back=q('zg-back');
  function render(){q('zg-step').textContent='STEP '+(step+1)+' / 2';q('zg-title').textContent=step?'Ctrl + Scroll Mouse':'Touchpad Pinch-to-Zoom';q('zg-desc').textContent=step?'Tahan Ctrl lalu scroll mouse di atas tabel.':'Renggangkan atau rapatkan dua jari pada touchpad di atas tabel.';img.hidden=false;q('zg-image-error').hidden=true;img.dataset.retry='0';img.src=step?img.dataset.mouse:img.dataset.pinch;back.hidden=!step;next.textContent=step?'Finish':'Next';}
  function finish(){try{localStorage.setItem(key,'done')}catch(e){} if(d.open)d.close();}
  function open(){step=0;render();if(!d.open)d.showModal();}
  img.addEventListener('error',()=>{if(step && img.dataset.retry==='0'){img.dataset.retry='1';img.src=img.dataset.mouseLegacy.replace(/\+/g,'%2B').replace(/ /g,'%20');return;}img.hidden=true;const msg=q('zg-image-error');msg.textContent=step?'Gambar tidak ditemukan. Pastikan public/assets/zoom-mouse.png tersedia.':'Gambar panduan touchpad tidak ditemukan.';msg.hidden=false;});
  q('zg-skip').onclick=finish;back.onclick=()=>{step=0;render();};next.onclick=()=>{if(step)finish();else{step=1;render();}};
  d.addEventListener('cancel',e=>{e.preventDefault();finish();});
  window.nwOpenZoomGuide=open;
  const help=document.getElementById('nw-zoom-guide-help');if(help)help.onclick=open;
  let done=false;try{done=localStorage.getItem(key)==='done'}catch(e){}
  if(!done)open();
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
</script>
    <div class="box nw-pg-page">

        {{-- ====== HEADER ====== --}}
        <div class="box-header d-flex justify-content-between align-items-center pg-toolbar">
            <div style="flex:1;min-width:0;">
                <h2>Pengajuan</h2>

                <div class="nw-pg-controls" style="display:flex; align-items:center; gap:10px; margin-top:10px;">

                    <!-- FILTER TYPE -->
                    {{-- <select id="filter-type" class="form-control" style="width:180px;">
                        <option value="">-- Semua --</option>

                        <option value="All Divisi">All Divisi</option>
                        <option value="Finance">Finance</option>
                        <option value="Spk">Pengajuan SPK</option>
                    </select> --}}
                    <select id="filter-type" class="form-control" style="width:180px;">

                        <option value="">-- Pilih --</option>
                        <option value="My Approval">My Approval</option>
                        @if (auth()->check() && strtolower(trim((string) auth()->user()->role)) === 'it')
                            <option value="IT Archive">IT Archive (All)</option>
                        @endif

                        @if (auth()->user()?->hasAccess('pengajuan_all_divisi') ||
                                strtolower(trim((string) auth()->user()?->karyawan?->divisi?->nama)) === 'purchasing')
                            <option value="All Divisi">All Divisi</option>
                        @endif
                        @if (auth()->check() && (auth()->user()->hasAccess('pengajuan_director') || app()->environment('local')))
                            <option value="Director">Director / Reimbursement</option>
                        @endif

                        @if (auth()->user()?->hasAccess('pengajuan_finance'))
                            <option value="Finance">Finance</option>
                        @endif

                        @if (auth()->user()?->hasAccess('pengajuan_spk'))
                            <option value="Spk">Pengajuan SPK</option>
                        @endif

                    </select>

                    <input id="pg-search" type="search" class="form-control" style="width:320px;max-width:100%"
                        placeholder="Cari ID, nama pengaju, keterangan" aria-label="Cari pengajuan">
                    @if (auth()->check() && strtolower(trim((string) auth()->user()->role)) === 'it')
                        <select id="pg-visibility" class="form-control" style="width:130px">
                            <option value="active">Aktif</option>
                            <option value="hidden">Hidden</option>
                            <option value="all">Semua</option>
                        </select>
                    @endif
                    <!-- QR BUTTON -->
                    <div id="btn-qr"
                        style="
                    width:40px;
                    height:40px;
                    display:flex;
                    align-items:center;
                    justify-content:center;
                    background:#007bff;
                    color:#fff;
                    border-radius:8px;
                    cursor:pointer;
                ">
                        <i class="fa fa-qrcode"></i>
                    </div>



                    @unless (in_array(strtolower(trim((string) auth()->user()?->role)), ['fin', 'finance acc', 'fin acc'], true))
                        <button type="button" class="btn btn-outline-primary btn-sm" id="nw-local-history">Draft
                            History</button>
                    @endunless
                    @if (in_array(strtolower(trim((string) auth()->user()->role)), ['fin', 'finance', 'finance acc'], true))
                    <button type="button" class="btn btn-outline-primary btn-sm" id="finance-draft-list">Finance Draft</button>
                    @endif
                    <button class="btn btn-primary btn-sm" id="btn-add">
                        + Pengajuan
                    </button>
                    @if (in_array(strtolower(trim((string) auth()->user()->role)), ['fin', 'finance', 'finance acc'], true))
                        <a href="{{ route('kreditor.index') }}" id="btn-payment-approved" class="btn btn-success btn-sm"
                            style="margin-left:auto;white-space:nowrap;">
                            <i class="fa fa-check-circle"></i> Payment Approved (All Dept)
                        </a>
                    @endif
                    <button type="button" id="nw-zoom-guide-help" class="btn btn-outline-primary btn-sm" title="Table Zoom Guide" aria-label="Table Zoom Guide" style="margin-left:auto;flex:0 0 32px;width:32px;height:32px;padding:0;font-weight:700;">?</button>
                </div>
            </div>


            @if (in_array(strtolower(trim((string) auth()->user()->role)), ['fin', 'finance', 'finance acc'], true))
                <div class="pg-tabs" style="display:none!important"><button type="button" class="btn btn-primary btn-sm"
                        id="vp-main">Pengajuan</button>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="vp-tab">Vendor Payment
                        List</button>
                </div>
            @endif
        </div>
        <div id="modal-qr" class="modal-qr">

            <div style="background:#111; padding:20px; border-radius:10px; text-align:center;opacity:0.95;">

                <h4 style="color:#fff;">Scan QR Pengajuan</h4>

                <!-- KOTAK SCANNER -->
                <div id="qr-reader"
                    style="
                        width:300px;
                        height:300px;
                        margin:auto;
                        border-radius:10px;
                        overflow:hidden;
                    ">
                </div>

                <br>

                <button id="close-qr" class="btn btn-danger">Tutup</button>

            </div>

        </div>


    </div>
    @if (in_array(strtolower(trim((string) auth()->user()->role)), ['fin', 'finance', 'finance acc'], true))
        <div id="vp-panel" class="box" style="display:none;padding:12px">
            <h4>Vendor Payment List</h4>
            <div class="d-flex" style="gap:8px;margin-bottom:12px"><input id="vp-filter" class="form-control"
                    placeholder="Filter Pengajuan ID" style="max-width:240px"><button id="vp-refresh"
                    class="btn btn-primary">Filter / Refresh</button></div>
            <div class="text-right mb-2" style="color:#c62828;font-weight:700" id="vp-outstanding" aria-live="polite">Sisa
                On Track : —</div>
            <div id="vp-scroll" class="pg-scroll">
                <style>
                    #vp-panel .vp-grid {
                        width: 100%;
                        min-width: 880px;
                        table-layout: fixed;
                        font-size: 13px;
                        border-collapse: separate;
                        border-spacing: 0;
                    }

                    #vp-panel .vp-grid th {
                        background: #293c50;
                        color: white;
                        padding: 8px;
                        text-align: center;
                        position: static;
                    }

                    #vp-panel .vp-grid td {
                        padding: 10px 8px;
                        vertical-align: top;
                        border: 1px solid #e1e6ed;
                        overflow-wrap: anywhere;
                    }

                    #vp-panel .vp-grid .vp-group-alt {
                        background: #f5f7fa;
                    }

                    #vp-panel .vp-grid .vp-group-base {
                        background: #fff;
                    }

                    #vp-panel .vp-grid .vp-sub {
                        width: 100%;
                        table-layout: fixed;
                        border-collapse: collapse;
                    }

                    #vp-panel .vp-grid .vp-sub td {
                        border: 0;
                        border-bottom: 1px solid #e1e6ed;
                        padding: 8px 5px;
                    }

                    #vp-panel .vp-grid .vp-sub tr:last-child td {
                        border-bottom: 0;
                    }

                    #vp-panel .vp-grid .vp-money {
                        text-align: right;
                        white-space: nowrap;
                        font-variant-numeric: tabular-nums;
                    }

                    #vp-panel .vp-grid .vp-muted {
                        font-size: 11px;
                        color: #64748b;
                    }

                    #vp-panel .vp-stamp {
                        display: inline-block;
                        color: #198754;
                        border: 3px double #198754;
                        border-radius: 4px;
                        padding: 3px 10px;
                        font-weight: 800;
                        letter-spacing: 2px;
                        transform: rotate(-12deg);
                        margin: 10px 8px;
                    }

                    #vp-panel .vp-grid .vp-actions {
                        display: flex;
                        flex-wrap: wrap;
                        gap: 5px;
                        margin-top: 9px;
                    }

                    #vp-scroll {
                        overflow: auto;
                        max-height: calc(100dvh - 340px);
                        min-height: 180px;
                        position: relative;
                    }

                    #vp-panel .vp-grid>thead {
                        position: sticky;
                        top: 0;
                        z-index: 5;
                        background: #293c50;
                    }

                    #vp-panel .vp-grid>thead th {
                        position: static;
                        box-shadow: inset 0 -1px #8290a0;
                    }

                    #vp-panel .vp-extra[hidden] {
                        display: none !important;
                    }

                    #vp-panel .vp-more {
                        padding: 4px 7px;
                        font-size: 12px;
                        color: #086bc1;
                        white-space: normal;
                        text-align: left;
                    }

                    @media(max-width:600px) {
                        #vp-scroll {
                            max-height: calc(100dvh - 380px);
                        }
                    }
                </style>
                <table class="vp-grid">
                    <colgroup>
                        <col style="width:9%">
                        <col style="width:38%">
                        <col style="width:34%">
                        <col style="width:19%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th rowspan="2">Pengajuan</th>
                            <th>Item Details</th>
                            <th>Payment History</th>
                            <th rowspan="2">Total / Sisa &amp; Action</th>
                        </tr>
                        <tr>
                            <th>Supplier &nbsp; / &nbsp; Description &nbsp; / &nbsp; Amount</th>
                            <th>Payment &nbsp; / &nbsp; Keterangan &nbsp; / &nbsp; Finance</th>
                        </tr>
                    </thead>
                    <tbody id="vp-body"></tbody>
                </table>
            </div>
            <div id="vp-loading" class="pg-loading"></div>
        </div>
    @endif
    {{-- ====== BODY (DUMMY TABLE) ====== --}}
    <div class="box-body" id="vp-original">
        @php
            $dummy = [
                ['no' => 'A-001', 'user' => 'Admin', 'status' => 'approved', 'date' => now()],
                ['no' => 'A-002', 'user' => 'RND', 'status' => 'pending', 'date' => now()],
            ];
        @endphp

        <div class="table-responsive pg-scroll" id="pg-scroll">
            <table class="table table-bordered table-striped">
                <thead style="background:#f5f5f5">
                    <tr>
                        <th>No</th>
                        <th>No Pengajuan</th>
                        @if (auth()->check() && strtolower(trim((string) auth()->user()->role)) === 'it')
                            <th>Hide</th>
                        @endif
                        <th>Uploaded By</th>
                        <th>
                            <div style="display:flex;align-items:center;gap:6px;white-space:nowrap;">
                                <label for="filter-status" style="margin:0;">Status</label>
                                <select id="filter-status" class="form-control form-control-sm"
                                    style="width:90px;min-width:0;height:24px;padding:1px 3px;font-size:11px;flex:none;">
                                    <option value="">All</option>
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                </select>
                            </div>
                        </th>
                        <th class="nw-all-col" style="display:none">Type Pengajuan</th>
                        <th class="nw-all-col" style="display:none">Divisi</th>
                        <th class="nw-all-col" style="display:none">Waiting Approver</th>
                        <th class="nw-all-col" style="display:none">Record Payment</th>
                        <th>Keterangan</th>
                        <th>status</th>
                        <th>Created At</th>
                        {{-- <th class="director-pay-col" style="display:none">Added List Pay</th> --}}
                        <th>Qr</th>
                        <th>#</th>
                    </tr>
                </thead>
                <tbody id="table-body"></tbody>
                <div id="not-allowed-msg"
                    style="
                display:none;
                margin-bottom:10px;
                padding:10px;
                background:#fff1f0;
                color:#cf1322;
                border:1px solid #ffa39e;
                border-radius:6px;
            ">
                </div>
            </table>
        </div>
        <div id="pg-loading" class="pg-loading"></div>
    </div>

    </div>
    </div>
    <style>
        #modal-view .nw-pr-head-right {
            justify-self: end;
            display: grid;
            gap: 8px
        }

        #modal-view .nw-pr-print-menu {
            position: relative;
            text-align: right
        }

        #modal-view .nw-pr-print-menu summary {
            cursor: pointer;
            border: 1px solid #333;
            padding: 6px 12px;
            display: inline-block
        }

        #modal-view .nw-pr-print-menu button {
            display: block;
            width: 100%;
            background: white;
            border: 1px solid #aaa;
            padding: 6px
        }

        #modal-view .nw-pr-document {
            width: 100%;
            color: #111;
            background: #fff;
            font-size: 14px
        }

        #modal-view .nw-pr-letterhead {
            display: grid;
            grid-template-columns: 1fr 1.4fr 1fr;
            align-items: center;
            gap: 20px;
            padding: 18px 0 22px
        }

        #modal-view .nw-pr-letterhead img {
            width: 260px;
            max-width: 100%;
            height: 90px;
            object-fit: contain;
            object-position: left center;
            filter: brightness(.45)
        }

        #modal-view .nw-pr-letterhead h2 {
            text-align: center;
            font-family: Georgia, serif;
            font-size: 30px;
            font-weight: 700;
            margin: 0
        }

        #modal-view .nw-pr-need {
            justify-self: end;
            border: 1px solid #111;
            min-width: 190px;
            padding: 10px 14px
        }

        #modal-view .nw-pr-need span {
            display: block;
            text-align: right;
            margin-top: 12px
        }

        #modal-view .nw-pr-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            border: 1px solid #111
        }

        #modal-view .nw-pr-meta>div {
            padding: 9px 12px;
            white-space: pre-wrap;
            overflow-wrap: anywhere
        }

        #modal-view .nw-pr-meta>div:first-child {
            border-right: 1px solid #111
        }

        #modal-view .nw-pr-note {
            grid-column: 1/-1;
            border-top: 1px solid #111;
            min-height: 42px
        }

        #modal-view .nw-pr-actions {
            display: flex;
            justify-content: flex-end;
            margin: 8px 0
        }

        #modal-view .nw-pr-detail-scroll {
            width: 100%;
            overflow: auto;
            max-height: 58vh;
            border: 1px solid #111
        }

        #modal-view .nw-pr-detail-table {
            width: 100%;
            min-width: 1600px;
            border-collapse: separate;
            border-spacing: 0;
            margin: 0;
            color: #111;
            background: #fff
        }

        #modal-view .nw-pr-detail-table :is(th, td) {
            border: 0 !important;
            border-right: 1px solid #111 !important;
            border-bottom: 1px solid #111 !important;
            padding: 12px 10px !important;
            background: #fff !important;
            color: #111 !important;
            vertical-align: middle;
            white-space: normal;
            overflow-wrap: anywhere;
            box-shadow: none !important
        }

        #modal-view .nw-pr-detail-table tr>:last-child {
            border-right: 0 !important
        }

        #modal-view .nw-pr-detail-table thead th {
            position: sticky;
            top: 0;
            z-index: 3;
            font-weight: 700;
            text-align: center;
            white-space: nowrap
        }

        #modal-view .nw-pr-detail-table tbody td:nth-child(6) {
            width: 300px;
            min-width: 300px;
            max-width: 300px;
            white-space: pre-wrap;
            overflow-wrap: anywhere
        }

        #modal-view .nw-pr-detail-table tbody td:nth-child(13) {
            width: 180px;
            min-width: 180px;
            max-width: 180px;
            white-space: pre-wrap;
            overflow-wrap: anywhere
        }

        #modal-view .nw-pr-detail-table tbody td:nth-child(9),
        #modal-view .nw-pr-detail-table tbody td:nth-child(10) {
            text-align: right;
            white-space: nowrap
        }

        #modal-view .nw-pr-detail-table tfoot td {
            position: sticky;
            bottom: 0;
            z-index: 2;
            font-weight: 700;
            text-align: right;
            white-space: nowrap;
            border-top: 1px solid #111 !important;
            border-bottom: 0 !important
        }

        @media(max-width:700px) {
            #modal-view .nw-pr-letterhead {
                grid-template-columns: 1fr 1fr;
                gap: 10px
            }

            #modal-view .nw-pr-letterhead h2 {
                grid-column: 1/-1;
                grid-row: 2;
                font-size: 24px
            }

            #modal-view .nw-pr-need {
                min-width: 0
            }

            #modal-view .nw-pr-meta {
                grid-template-columns: 1fr
            }

            #modal-view .nw-pr-meta>div:first-child {
                border-right: 0;
                border-bottom: 1px solid #111
            }
        }
    </style>
    <!-- modal preview  -->
    {{-- ================= MODAL VIEW ================= --}}
    <div id="modal-view" class="modal-full">
        <div class="modal-full-content">

            <div class="modal-header">
                <h4 id="view-detail-title">Detail Pengajuan</h4>
                <button type="button" class="btn-close close-modal" id="btn-close-detail" aria-label="Close">
                    ✕
                </button>
            </div>

            <div class="modal-body">

                {{-- META --}}
                <div id="view-meta" style="margin-bottom:15px;"></div>

                {{-- CONTENT --}}
                <div id="view-content"></div>

            </div>
        </div>
    </div>


    <div id="fe-drawer"
        style="display:none;position:fixed;right:0;top:0;bottom:0;width:min(500px,100vw);background:white;z-index:10001;box-shadow:-8px 0 30px #0003;flex-direction:column">
        <div class="p-3 border-bottom"><b>Tambah Detail Finance</b><button type="button" id="fe-close"
                class="btn btn-sm btn-light float-right">×</button></div>
        <div style="flex:1;overflow:auto;padding:12px">
            <div id="fe-draft-section"><a href="/pengajuan?tab=vendor-payment" target="_blank" rel="noopener">View
                    Vendor Payment List ↗</a><input id="fe-search" class="form-control my-2" placeholder="Cari draft">
                <div id="fe-list"></div><b id="fe-total"></b>
            </div>
            <div id="fe-spk-section" style="display:none">
                <div class="d-flex" style="gap:8px"><button type="button" class="btn btn-outline-primary btn-sm"
                        id="fe-spk-drafts">Draft NW / NWS</button><button type="button"
                        class="btn btn-outline-primary btn-sm" id="fe-spk-pending">Pending / Partial</button></div><input
                    id="fe-spk-search" class="form-control my-2" placeholder="Cari nomor DR, type, supplier, SPK">
                <div id="fe-spk-list" class="my-2" style="overflow:auto;max-height:48vh"></div>
                <h6>Selected SPK</h6>
                <div id="fe-spk-selected"></div>
            </div>
            <div id="fe-manual-section">
                <div id="fe-manual-list"></div><button type="button" id="fe-add-manual"
                    class="btn btn-outline-primary btn-block">+ Add Row</button>
            </div>
        </div>
        <div class="p-3 border-top"><button type="button" id="fe-save" class="btn btn-primary btn-block">Simpan ke
                Pengajuan</button></div>
    </div>

    {{-- ================= MODAL FULLSCREEN ================= --}}
    <div id="modal-pengajuan" class="modal-full">
        <div class="modal-full-content nw-pengajuan-modal-content">

            <div class="modal-header nw-pengajuan-header">
                <div class="nw-pengajuan-title-wrap">
                    <div class="nw-pengajuan-icon">＋</div>
                    <div>
                        <h4>Tambah Pengajuan</h4>
                        <small>Buat pengajuan baru dengan data yang lengkap</small>
                    </div>
                </div>
                <button type="button" class="btn btn-success director-header-save" id="director-header-save">✓
                    Simpan</button>
                <button type="button" class="btn btn-outline-primary btn-sm" id="nw-local-save"
                    style="display:none">Save Draft</button>
                <button type="button" id="nw-finance-header-draft" class="btn btn-outline-primary btn-sm" style="display:none">Save Draft</button>
                <button type="button" class="close-modal nw-pengajuan-close" aria-label="Tutup">✕</button>
            </div>

            <div class="modal-body nw-pengajuan-body">
                <form id="form-pengajuan" onsubmit="return false;">
                    @csrf
                    <input type="hidden" name="meta_json" id="meta_json">
                    <input type="hidden" name="details_json" id="details_json">
                    <input type="hidden" name="approval_json" id="approval_json">
                    <input type="file" id="cameraUpload" accept="image/*" capture="environment" multiple
                        style="display:none;">

                    <div class="nw-form-card">
                        <div class="nw-card-heading">
                            <span class="nw-heading-number">01</span>
                            <div>
                                <strong>Informasi Pengajuan</strong>
                                <small>Pilih jenis pengajuan yang akan dibuat</small>
                            </div>
                        </div>

                        <div class="nw-request-types">
                            <div class="form-group mb-0">
                                <label class="nw-label">Type Pengajuan <span>*</span></label>
                                <select name="type_pengajuan" class="form-control nw-control" required>
                                    @if (trim((string) (auth()->user()->karyawan?->divisi?->nama ?? '')) === '--')
                                        <option value="Director" selected>Director / Reimbursement</option>
                                    @else
                                        <option value="">-- pilih --</option>
                                        <option value="All Divisi">All Divisi</option>
                                        <option value="Finance">Finance</option>
                                        @if (auth()->check() && (auth()->user()->hasAccess('pengajuan_director') || app()->environment('local')))
                                            <option value="Director">Director / Reimbursement</option>
                                        @endif
                                    @endif
                                </select>
                            </div>
                            <div id="nw-pr-type-wrap" class="form-group mb-0" style="display:none">
                                <label class="nw-label" for="nw-pr-type">Jenis Pengajuan <span>*</span></label>
                                <select disabled name="request_type" id="nw-pr-type" class="form-control nw-control">
                                    <option value="">-- Pilih Jenis Pengajuan --</option>
                                    <option value="purchase_request">Purchase Request</option>
                                    <option value="payment_request">Payment Request</option>
                                    <option value="photo_request">Take Foto Pengajuan</option>
                                </select><label id="nw-borongan-wrap" style="display:none;margin-top:8px"><input
                                        type="checkbox" name="upah_borongan" value="1" id="nw-borongan"> Pengajuan
                                    Upah Borongan</label>
                            </div>
                            <div id="nw-proposal-wrap" class="form-group mb-0" style="display:none">
                                <label class="nw-label">Take Foto Pengajuan / Proposal</label>
                                <div class="d-flex flex-wrap" style="gap:8px"><label
                                        class="btn btn-outline-primary mb-0">Browse Foto<input id="nw-proposal-gallery"
                                            type="file" accept="image/*" multiple hidden></label><label
                                        class="btn btn-outline-primary mb-0">Camera<input id="nw-proposal-camera"
                                            type="file" accept="image/*" capture="environment" hidden></label></div>
                                <small>Maks. 100 foto, 10 MB per foto.</small>
                            </div>
                        </div>
                        <div id="nw-proposal-preview" class="d-flex flex-wrap mt-2" style="gap:8px"></div>
                        <div id="nw-pr-info-slot" style="display:none"></div>
                    </div>

                    {{-- FINANCE: struktur/ID dipertahankan agar JS lama tetap bekerja --}}
                    <div id="finance-section" class="nw-form-card nw-finance-card" style="display:none;">
                        <div class="nw-card-heading">
                            <span class="nw-heading-number">02</span>
                            <div>
                                <strong>Dokumen Finance</strong>
                                <small>Upload Excel untuk membaca detail pembayaran</small>
                                <button type="button" id="fd-open" class="btn btn-sm btn-outline-primary">View Draft
                                    Finance</button>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="nw-label">Upload Excel <span>*</span></label>
                            <div class="nw-upload-box">
                                <div class="nw-upload-icon">↥</div>
                                <div class="nw-upload-copy">
                                    <strong>Pilih file Excel</strong>
                                    <small>Format .xlsx atau .xls</small>
                                </div>
                                <input type="file" id="excelInput" accept=".xlsx,.xls"
                                    class="form-control nw-file-input">
                            </div>
                        </div>

                        <div id="excel-meta" class="nw-excel-meta" style="margin-bottom:15px; display:none;">
                            <div class="nw-meta-item">
                                <span>Tanggal</span>
                                <strong id="meta-tanggal">-</strong>
                            </div>
                            <div class="nw-meta-item">
                                <span>Nomor</span>
                                <strong id="meta-nomor">-</strong>
                            </div>
                            <div class="nw-meta-item">
                                <span>Type Pembayaran</span>
                                <strong id="meta-type">-</strong>
                            </div>
                        </div>

                        <div id="excel-preview" class="excel-wrapper nw-excel-preview"
                            style="overflow:auto; max-height:360px; border:1px solid #ddd;">
                            <table id="excel-table" class="table table-bordered">
                                <thead></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                        <div id="finance-combined-total" style="text-align:right;font-weight:bold;padding:10px"></div>
                    </div>

                    <div id="spkf-modal" role="dialog" aria-label="Detail Payment Request SPK"
                        style="display:none;position:fixed;inset:0;z-index:2147482000;background:rgba(15,23,42,.55);padding:2vh 1vw;box-sizing:border-box;overflow:hidden">
                        <div class="rounded shadow"
                            style="background:#fff !important;color:#172334;height:96vh;width:100%;box-sizing:border-box;display:flex;flex-direction:column;padding:16px;overflow:hidden;border-radius:12px;box-shadow:0 12px 48px #0004">
                            <div class="d-flex justify-content-between">
                                <h5>Detail Payment Request SPK <span id="spkf-title"></span></h5><button type="button"
                                    id="spkf-close" class="btn btn-light">×</button>
                            </div>
                            <div id="spkf-loading" role="status" aria-live="polite"
                                style="display:none;padding:24px;text-align:center"><span
                                    class="spinner-border spinner-border-sm text-primary" aria-hidden="true"></span> <span
                                    id="spkf-loading-text"></span></div><datalist id="spkf-options">
                                <option value="0">HOLD / 0</option>
                            </datalist>
                            <div class="nw-zoom-spkf" style="flex:1;min-height:0;overflow:auto;background:#fff">
                                <table class="table table-bordered table-sm" style="font-size:12px;width:100%;margin:0">
                                    <thead style="position:sticky;top:0;background:white;z-index:1">
                                        <tr>
                                            <th><input type="checkbox" id="spkf-all"></th>
                                            <th>No</th>
                                            <th>PO</th>
                                            <th>TGL</th>
                                            <th>Supplier</th>
                                            <th>Payment</th>
                                            <th>Description</th>
                                            <th>Keterangan</th>
                                            <th>Qty</th>
                                            <th>Sat</th>
                                            <th>Unit Price</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Recon Fin</th>
                                            <th>Sisa</th>
                                        </tr>
                                    </thead>
                                    <tbody id="spkf-body"></tbody>
                                </table>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-2"><b>Total Selected: <span
                                        id="spkf-total"></span></b><button type="button" id="spkf-add"
                                    class="btn btn-primary">Add to List Pengajuan Payment</button></div>
                        </div>
                    </div>
                    <div id="fd-drawer"
                        style="display:none;position:fixed;right:0;top:0;bottom:0;width:min(500px,100vw);background:white;z-index:1060;box-shadow:-8px 0 30px #0003;flex-direction:column">
                        <div style="padding:16px;border-bottom:1px solid #ddd">
                            <div class="d-flex justify-content-between align-items-center"><b>Draft Finance</b>
                                @if (in_array((int) auth()->id(), [215, 211, 134], true))
                                    <button type="button" id="spkf-open" class="btn btn-link btn-sm ml-auto">View Peng.
                                        SPK</button>
                                @endif
                            </div> <button type="button" id="fd-close"
                                class="btn btn-sm btn-light float-right">×</button><br><a
                                href="/pengajuan?tab=vendor-payment" target="_blank" rel="noopener">View Vendor Payment
                                List ↗</a><input id="fd-search" class="form-control mt-2"
                                placeholder="Cari ID, vendor, nominal">
                        </div>
                        <div id="fd-list" style="flex:1;overflow:auto;padding:12px"></div>
                        <div id="spkf-drawer-panel" style="display:none;flex:1;min-height:0;overflow:hidden;padding:12px">
                            <button type="button" id="spkf-back" class="btn btn-outline-secondary btn-sm mb-2">← Kembali
                                ke Draft Finance</button>
                            <div class="mb-2"><button type="button" id="spkf-tab-draft"
                                    class="btn btn-primary btn-sm">Draft Payment SPK</button> <button type="button"
                                    id="spkf-tab-pending" class="btn btn-outline-primary btn-sm">Pending /
                                    Partial</button></div><input id="spkf-search" class="form-control mb-2"
                                placeholder="Cari nomor DR, type, made by">
                            <div id="spkf-list" aria-live="polite"
                                style="overflow:auto;max-height:calc(100% - 105px);min-height:0"></div>
                        </div>
                        <div style="padding:12px;border-top:1px solid #ddd"><b id="fd-total"></b><button type="button"
                                id="fd-done" class="btn btn-primary btn-block">Selesai</button></div>
                    </div>
                    <div id="nw-pr-section" class="nw-form-card" style="display:none">
                        <div class="nw-create-head"><img src="{{ asset('/assets/images/NEWWICKER WHITE.png') }}"
                                alt="NewWicker">
                            <h2 class="nw-create-title" id="nw-create-title">Purchase Request</h2>
                            <div class="nw-create-need"><label>Need by Date</label><input disabled type="date"
                                    name="pr_need" class="form-control"></div>
                        </div>
                        <div class="nw-create-meta">
                            <div><label>Requisition Date</label><input disabled type="date" name="pr_date"
                                    class="form-control" value="{{ now()->format('Y-m-d') }}"></div>
                            <div><b>Department :</b> {{ auth()->user()->karyawan?->divisi?->nama ?? '-' }}</div>
                        </div>
                        <div id="nw-pr-mode-wrap" style="display:none"><input disabled type="hidden" name="pr_mode"
                                id="nw-pr-mode" value="direct"></div>
                        <div id="nw-pr-picker" style="display:none" class="mb-3"><label>Approved PR /
                                Item</label><select disabled id="nw-pr-source" class="form-control"></select><button
                                type="button" id="nw-pr-import" class="btn btn-primary mt-2">Add selected PR
                                item</button></div>
                        <div class="nw-pr-scroll" tabindex="0" role="region"
                            aria-label="Detail Purchase dan Payment Request">
                            <table class="table table-bordered nw-pr-table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Supplier/Vendor</th>
                                        <th>Payment</th>
                                        <th>No Rek</th>
                                        <th>A/N</th>
                                        <th>PO</th>
                                        <th>Description</th>
                                        <th>Qty</th>
                                        <th>Sat</th>
                                        <th>Unit Price</th>
                                        <th>Total</th>
                                        <th class="nw-pay-col">Inv No.</th>
                                        <th class="nw-pay-col">Inv Date</th>
                                        <th>Attc Inv</th>
                                        <th>Keterangan</th>
                                        <th>Status</th>
                                        <th>#</th>
                                    </tr>
                                </thead>
                                <tbody id="nw-pr-rows"></tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="10" class="text-right"><b>Grand Total</b></td>
                                        <td class="nw-pr-line">Rp <span id="nw-pr-total">0</span></td>
                                        <td class="nw-pay-col"></td>
                                        <td class="nw-pay-col"></td>
                                        <td colspan="4"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <button type="button" id="nw-pr-add" class="btn btn-outline-primary">+ Add Row</button>
                        <style>
                            #nw-pr-section .nw-sign-grid,
                            #director-section .nw-sign-grid {
                                display: flex;
                                flex-wrap: wrap;
                                gap: 12px;
                                align-items: stretch;
                                margin-bottom: 20px
                            }

                            .nw-sign-grid .nw-sign-rows {
                                display: contents
                            }

                            .nw-sign-grid .nw-sign-card {
                                flex: 1 1 200px;
                                min-width: 0;
                                border: 1px solid #cbd5e1;
                                border-radius: 5px;
                                overflow: hidden;
                                text-align: center;
                                color: #243449;
                                display: flex;
                                flex-direction: column
                            }

                            .nw-sign-grid .nw-sign-heading {
                                background: #f1f5f9;
                                border-bottom: 1px solid #cbd5e1;
                                min-height: 40px;
                                padding: 6px 10px;
                                font-weight: 700;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                gap: 5px
                            }

                            .nw-sign-grid .nw-sign-heading input {
                                text-align: center;
                                background: transparent;
                                border: 1px solid #cbd5e1;
                                font-weight: 700;
                                min-width: 0;
                                width: 100%
                            }

                            .nw-sign-grid .nw-sign-space {
                                min-height: 65px;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                color: #64748b;
                                flex: 1
                            }

                            .nw-sign-grid .nw-sign-footer {
                                border-top: 1px solid #cbd5e1;
                                padding: 8px 10px;
                                min-height: 65px
                            }

                            .nw-sign-grid .nw-sign-footer small {
                                display: block;
                                color: #64748b;
                                margin-top: 4px
                            }

                            .nw-sign-grid .nw-sign-add {
                                align-self: center;
                                white-space: nowrap
                            }
                        </style>
                        <div class="nw-sign-panel mt-4">
                            <div class="d-flex justify-content-between align-items-center mb-2"><strong>Approval
                                    Signature</strong></div>
                            <div class="nw-sign-grid">
                                <div class="nw-sign-card">
                                    <div class="nw-sign-heading">Made By</div>
                                    <div class="nw-sign-space text-success">Signed on submit</div>
                                    <div class="nw-sign-footer">
                                        <strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->karyawan?->divisi?->nama ?? '-' }}</small>
                                    </div>
                                </div>
                                <div class="nw-sign-rows"></div>
                                <button disabled type="button" class="btn btn-outline-primary nw-sign-add"
                                    title="Tambah approver">+ Approver</button>
                            </div>
                        </div>
                    </div>
                    <div id="director-section" class="nw-form-card" style="display:none">
                        <style>
                            #modal-pengajuan.director-active .nw-form-card {
                                max-width: none;
                                width: 100%;
                            }

                            #modal-pengajuan.director-active .nw-pengajuan-modal-content {
                                width: 100%;
                                max-width: 100%;
                                margin: 0;
                            }

                            #modal-pengajuan.director-active .nw-pengajuan-body {
                                padding: 16px !important;
                            }

                            #modal-pengajuan .director-header-save {
                                display: none;
                            }

                            #modal-pengajuan.director-active .nw-pengajuan-header {
                                display: flex !important;
                                align-items: center;
                                justify-content: flex-start;
                                gap: 12px;
                                position: sticky;
                                top: 0;
                                z-index: 30;
                                padding: 12px 20px !important;
                            }

                            #modal-pengajuan.director-active .director-header-save {
                                display: inline-flex !important;
                                align-items: center;
                                margin: 0 0 0 auto !important;
                                position: static !important;
                                flex-shrink: 0;
                                padding: 10px 20px;
                                white-space: nowrap;
                            }

                            #modal-pengajuan.director-active .nw-pengajuan-close {
                                position: static !important;
                                inset: auto !important;
                                transform: none !important;
                                margin: 0 !important;
                                flex: 0 0 38px;
                            }

                            #modal-pengajuan.director-active .nw-submit-area {
                                display: none;
                            }

                            #modal-pengajuan #director-section {
                                padding: 20px !important;
                                color: #243449;
                            }

                            #director-section .director-heading {
                                display: flex;
                                align-items: center;
                                justify-content: space-between;
                                gap: 12px;
                                margin-bottom: 18px;
                            }

                            #director-section .director-heading h4 {
                                font-size: 20px;
                                font-weight: 700;
                                margin: 0 0 4px;
                            }

                            #director-section .director-heading small {
                                color: #64748b;
                            }

                            #director-section .director-dept {
                                background: #eaf2ff;
                                color: #174c94;
                                border: 1px solid #c7d9f5;
                                padding: 8px 14px;
                                border-radius: 6px;
                                font-weight: 700;
                                white-space: nowrap;
                            }

                            #director-section .director-meta {
                                display: grid;
                                grid-template-columns: repeat(2, minmax(0, 1fr));
                                gap: 12px;
                                margin-bottom: 20px;
                            }

                            #director-section .director-meta label {
                                display: block;
                                font-size: 12px;
                                font-weight: 600;
                                margin-bottom: 6px;
                            }

                            #director-section .director-meta input {
                                height: 38px;
                                border: 1px solid #cbd5e1;
                                border-radius: 5px;
                                font-size: 13px;
                            }

                            #director-section .director-table-wrap {
                                overflow-x: auto;
                                border: 1px solid #94a3b8;
                                border-radius: 5px;
                            }

                            #modal-pengajuan #director-section table.director-grid {
                                border-collapse: collapse !important;
                                table-layout: fixed;
                                width: 100%;
                                min-width: 1150px !important;
                                margin: 0 !important;
                            }

                            #modal-pengajuan #director-section table.director-grid th,
                            #modal-pengajuan #director-section table.director-grid td {
                                border: 1px solid #94a3b8 !important;
                                box-shadow: none !important;
                            }

                            #modal-pengajuan #director-section table.director-grid th {
                                background: #25384d !important;
                                color: white !important;
                                padding: 10px 7px !important;
                                font-size: 12px;
                                font-weight: 600;
                                white-space: normal;
                                text-align: left;
                            }

                            #modal-pengajuan #director-section table.director-grid td {
                                padding: 5px !important;
                                vertical-align: middle;
                                background: #fff;
                            }

                            #modal-pengajuan #director-section table.director-grid tr:nth-child(even) td {
                                background: #f4f7fb;
                            }

                            #director-section .director-grid input,
                            #director-section .director-grid textarea {
                                width: 100%;
                                min-width: 0 !important;
                                box-sizing: border-box;
                                border: 1px solid transparent !important;
                                background: transparent !important;
                                border-radius: 4px;
                                font-size: 13px;
                                padding: 7px 5px !important;
                                box-shadow: none !important;
                            }

                            #director-section .director-grid input:focus,
                            #director-section .director-grid textarea:focus {
                                background: white !important;
                                border-color: #3b82f6 !important;
                                outline: none;
                            }

                            #director-section .director-grid textarea {
                                min-height: 48px;
                                resize: vertical;
                                white-space: pre-wrap;
                                overflow-wrap: anywhere;
                                overflow-y: hidden;
                            }

                            #director-section .director-grid input[type=number] {
                                text-align: right;
                                appearance: textfield;
                            }

                            #director-section .director-grid input::-webkit-inner-spin-button {
                                appearance: none;
                            }

                            #director-section .director-grid .director-no {
                                text-align: center;
                                color: #64748b;
                            }

                            #director-section .director-grid .director-line-total {
                                text-align: right;
                                font-weight: 600;
                                font-variant-numeric: tabular-nums;
                                overflow-wrap: anywhere;
                            }

                            #director-section .director-remove {
                                background: #fff1f2 !important;
                                color: #be123c !important;
                                border: 1px solid #fecdd3 !important;
                                padding: 3px 8px !important;
                            }

                            #director-section .director-summary {
                                display: flex;
                                align-items: center;
                                justify-content: space-between;
                                gap: 12px;
                                padding: 12px 0 18px;
                            }

                            #director-section .director-grand {
                                background: #eaf2ff;
                                border: 1px solid #c7d9f5;
                                padding: 10px 18px;
                                border-radius: 5px;
                                display: flex;
                                gap: 18px;
                                align-items: center;
                            }

                            #director-section .director-grand strong {
                                font-size: 18px;
                                color: #174c94;
                            }

                            #director-section .director-signatures {
                                display: grid;
                                grid-template-columns: repeat(4, minmax(0, 1fr));
                                gap: 12px;
                                margin: 8px 0 20px;
                            }

                            #director-section .director-sign {
                                border: 1px solid #cbd5e1;
                                border-radius: 5px;
                                text-align: center;
                                overflow: hidden;
                            }

                            #director-section .director-sign b {
                                display: block;
                                background: #f1f5f9;
                                padding: 9px;
                                border-bottom: 1px solid #cbd5e1;
                            }

                            #director-section .director-sign-name {
                                border-top: 1px solid #e2e8f0;
                                padding: 9px;
                                font-weight: 600;
                            }

                            #director-section .director-sign-name small {
                                display: block;
                                color: #64748b;
                                font-weight: 400;
                            }

                            #director-section .director-money {
                                display: flex;
                                align-items: center;
                                gap: 3px;
                                white-space: nowrap;
                            }

                            #director-section .director-money input {
                                text-align: right;
                                flex: 1;
                                min-width: 0;
                            }

                            #director-section .director-money span:last-child {
                                margin-left: auto;
                            }

                            #director-section .director-attachments {
                                border: 1px dashed #a8b9cc;
                                border-radius: 6px;
                                background: #f8fafc;
                                padding: 16px;
                            }

                            @media(max-width:768px) {
                                #modal-pengajuan.director-active .nw-pengajuan-body {
                                    padding: 8px !important;
                                }

                                #modal-pengajuan #director-section {
                                    padding: 12px !important;
                                }

                                #director-section .director-meta {
                                    grid-template-columns: repeat(2, minmax(0, 1fr));
                                }

                                #director-section .director-signatures {
                                    gap: 5px;
                                    grid-template-columns: repeat(2, minmax(0, 1fr));
                                }

                                #director-section .director-sign-name {
                                    font-size: 11px;
                                    padding: 5px;
                                }

                                #modal-pengajuan.director-active .nw-pengajuan-header {
                                    padding: 10px !important;
                                    gap: 6px;
                                }

                                #modal-pengajuan.director-active .nw-pengajuan-title-wrap small {
                                    display: none;
                                }

                                #modal-pengajuan.director-active .director-header-save {
                                    padding: 8px 10px;
                                }
                            }
                        </style>

                        <div class="director-heading">
                            <div>
                                <h4>Director Reimbursement</h4><small>Lengkapi informasi dan rincian reimbursement.</small>
                            </div><span class="director-dept">Divisi: DIREKTUR</span>
                        </div>
                        <div class="director-meta">
                            <div class="director-field"><label>Request Date</label><input class="form-control"
                                    type="date" name="director_date" value="{{ now()->format('Y-m-d') }}"></div>
                            <div class="director-field"><label>Need by Date</label><input class="form-control"
                                    type="date" name="director_need"></div>
                        </div>
                        <div id="director-keterangan-slot"></div>
                        <div class="director-table-wrap">
                            <table class="table table-bordered director-grid">
                                <colgroup>
                                    <col style="width:3%">
                                    <col style="width:10%">
                                    <col style="width:15%">
                                    <col style="width:24%">
                                    <col style="width:5%">
                                    <col style="width:5%">
                                    <col style="width:10%">
                                    <col style="width:10%">
                                    <col style="width:15%">
                                    <col style="width:3%">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Category</th>
                                        <th>Attachment</th>
                                        <th>Description</th>
                                        <th>Qty</th>
                                        <th>Sat</th>
                                        <th>Unit Price</th>
                                        <th>Total</th>
                                        <th>Keterangan</th>
                                        <th>#</th>
                                    </tr>
                                </thead>
                                <tbody id="director-rows"></tbody>
                            </table>
                        </div>
                        <div class="director-summary"><button type="button" class="btn btn-outline-primary"
                                id="director-add">+ Add Row</button>
                            <div class="director-grand"><span>Grand Total</span><strong>Rp <span
                                        id="director-total">0</span></strong></div>
                        </div>


                        <div class="nw-sign-panel mt-4">
                            <div class="d-flex justify-content-between align-items-center mb-2"><strong>Approval
                                    Signature</strong></div>
                            <div class="nw-sign-grid">
                                <div class="nw-sign-card">
                                    <div class="nw-sign-heading">Made By</div>
                                    <div class="nw-sign-space text-success">Signed on submit</div>
                                    <div class="nw-sign-footer">
                                        <strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->karyawan?->divisi?->nama ?? '-' }}</small>
                                    </div>
                                </div>
                                <div class="nw-sign-rows"></div>
                                <button disabled type="button" class="btn btn-outline-primary nw-sign-add"
                                    title="Tambah approver">+ Approver</button>
                            </div>
                        </div>
                    </div>
                    <div class="nw-form-card" id="normal-information-card">
                        <div class="nw-card-heading">
                            <span class="nw-heading-number">03</span>
                            <div>
                                <strong>Detail Pengajuan</strong>
                                <small>Lengkapi informasi pendukung</small>
                            </div>
                        </div>

                        <div class="form-group mb-3" id="no-spk-section">
                            <label class="nw-label">No. SPK</label>
                            <textarea name="no_spk" class="form-control nw-control" rows="2"
                                placeholder="Masukkan nomor SPK bila ada..."></textarea>
                        </div>

                        <div class="form-group mb-3" id="divisi-section">
                            <label class="nw-label">Divisi</label>
                            <select name="divisi_id" class="form-control nw-control">
                                <option value="">-- pilih divisi --</option>
                                @foreach ($divisis as $divisi)
                                    <option value="{{ $divisi->id }}">{{ $divisi->nama }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group mb-3" id="camera-section">
                            <label class="nw-label">Lampiran Foto</label>
                            <div class="nw-photo-actions">
                                <label class="nw-photo-btn nw-photo-gallery">
                                    <span>▧</span> Pilih dari Galeri
                                    <input type="file" id="galleryInput" accept="image/*" multiple>
                                </label>
                                <button type="button" id="btn-camera" class="nw-photo-btn nw-photo-camera">
                                    <span>📷</span> Ambil dari Kamera
                                </button>
                            </div>
                            <small class="nw-help-text">Anda dapat memilih beberapa foto sekaligus.</small>
                        </div>

                        <div id="preview-container" class="nw-image-preview"></div>

                        <div id="normal-keterangan-slot">
                            <div class="form-group mb-3" id="keterangan-section">
                                <label class="nw-label">Keterangan</label>
                                <textarea name="keterangan" class="form-control nw-control" rows="3"
                                    placeholder="Tambahkan keterangan jika diperlukan..."></textarea>
                            </div>

                        </div>

                        <div class="form-group mb-0" id="urgent-section">
                            <label class="nw-label">Prioritas</label>
                            <select name="urgent" class="form-control nw-control">
                                <option value="0" selected>Normal</option>
                                <option value="1">Urgent</option>
                            </select>
                        </div>
                    </div>

                    <div class="nw-submit-area">
                        <button type="button" id="finance-draft-save" class="btn btn-primary nw-submit-btn" style="display:none;margin-bottom:8px">Simpan Draft Finance</button>
                        <button type="button" id="btn-submit" class="btn btn-success nw-submit-btn">
                            <span>✓</span> Simpan Pengajuan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ================= MODAL ZOOM IMAGE ================= --}}
    <div id="imageModal" class="image-modal">

        <span class="close-modal" onclick="closeZoom()">✕</span>

        <div class="zoomist-container">
            <div class="zoomist-wrapper">
                <div class="zoomist-image">
                    <img id="zoomistImg" src="">
                </div>
            </div>
        </div>

    </div>

    <div id="chat-panel"
        style="
                position:fixed;
                right:0;
                top:0;
                width:350px;
                height:100%;
                background:#fff;
                border-left:1px solid #ddd;
                display:none;
                flex-direction:column;
                z-index:9999;
            ">
        <div
            style="
                padding:10px;
                border-bottom:1px solid #eee;
                display:flex;
                justify-content:space-between;
                align-items:center;
            ">
            <b>Discussion</b>

            <span id="btn-close-chat"
                style="
                    cursor:pointer;
                    font-size:18px;
                    color:#999;
                ">✕</span>
        </div>

        <div id="chat-body"
            style="
                flex:1;
                overflow:auto;
                padding:10px;
                background:#f9f9f9;
            ">
        </div>
        <div style="padding:10px; border-top:1px solid #eee; display:flex; gap:8px; background:#fafafa;">

            <input id="chat-input" placeholder="Tulis pesan..."
                style="
                        flex:1;
                        border-radius:20px;
                        border:1px solid #ddd;
                        padding:8px 12px;
                        outline:none;
                    ">

            <button id="btn-send-chat-p"
                style="
                        background:#25D366;
                        color:#fff;
                        border:none;
                        border-radius:50%;
                        width:40px;
                        height:40px;
                        cursor:pointer;
                    ">
                ➤
            </button>

        </div>
        {{-- ================= STYLE ================= --}}


        {{-- ================= SCRIPT ================= --}}
        <style>
            /* ===== MODAL PENGAJUAN - MODERN UI ===== */
            #modal-pengajuan {
                background: rgba(15, 23, 42, .58);
                backdrop-filter: blur(5px);
            }

            #modal-pengajuan .nw-pengajuan-modal-content {
                background: #f6f8fb;
            }

            #modal-pengajuan .nw-pengajuan-header {
                background: #fff;
                border-bottom: 1px solid #e9edf3;
                padding: 18px 26px;
                position: sticky;
                top: 0;
                z-index: 20;
            }

            .nw-pengajuan-title-wrap {
                display: flex;
                align-items: center;
                gap: 13px;
            }

            .nw-pengajuan-icon {
                width: 42px;
                height: 42px;
                border-radius: 12px;
                display: flex;
                align-items: center;
                justify-content: center;
                background: #eaf2ff;
                color: #1769e0;
                font-size: 25px;
                font-weight: 700;
            }

            .nw-pengajuan-title-wrap h4 {
                margin: 0;
                font-size: 19px;
                font-weight: 700;
                color: #182230;
            }

            .nw-pengajuan-title-wrap small {
                color: #7b8794;
                display: block;
                margin-top: 3px;
            }

            .nw-pengajuan-close {
                border: 0;
                background: #f1f3f6;
                border-radius: 10px;
                width: 38px;
                height: 38px;
                color: #667085;
                font-size: 18px;
                cursor: pointer;
            }

            .nw-pengajuan-close:hover {
                background: #feecec;
                color: #dc3545;
            }

            .nw-pengajuan-body {
                padding: 26px;
                background: #f6f8fb;
            }

            .nw-form-card {
                max-width: 98%;
                margin: 0 auto 16px;
                background: #fff;
                border: 1px solid #e8edf3;
                border-radius: 16px;
                padding: 22px;
                box-shadow: 0 4px 18px rgba(16, 24, 40, .04);
            }

            /* Full-width layout only for All Divisi (Finance unchanged). */
            #modal-pengajuan.pr-active .nw-pengajuan-modal-content,
            #modal-pengajuan.pr-active .nw-form-card,
            #modal-pengajuan.pr-active .nw-submit-area {
                width: 100%;
                max-width: none;
                box-sizing: border-box;
            }

            #modal-pengajuan.pr-active .nw-pengajuan-body {
                padding: 12px 16px;
            }

            #modal-pengajuan.pr-active #nw-pr-section {
                padding: 16px;
            }

            #nw-pr-section .nw-pr-table {
                width: 100%;
                min-width: 2350px;
            }

            #nw-pr-section .nw-pr-table.nw-payment-table {
                min-width: 2650px;
            }

            #nw-pr-section .nw-pr-table th {
                white-space: nowrap;
            }

            #nw-pr-section .nw-pr-table td {
                padding: 5px;
            }

            #nw-pr-section .nw-pr-table td:has([data-field=vendor_name]) {
                min-width: 240px
            }

            #nw-pr-section .nw-party-results {
                font-size: 11px;
                line-height: 1.35;
                white-space: normal !important;
                overflow-wrap: anywhere;
                word-break: normal;
                max-width: 100%;
                padding: 4px 0;
            }

            #nw-pr-section .nw-party-results button {
                font-size: 11px;
                line-height: 1.3;
                white-space: normal !important;
                max-width: 100%;
                overflow-wrap: anywhere;
                padding: 2px 4px;
            }

            #nw-pr-section .nw-party-results .nw-party-add {
                padding-left: 0;
                text-align: left;
            }

            #nw-pr-section .nw-party-option {
                display: flex;
                align-items: center;
                flex-wrap: wrap;
                gap: 4px;
                margin-top: 4px;
            }

            #nw-pr-section .nw-party-option span {
                min-width: 0;
                overflow-wrap: anywhere;
            }

            #nw-pr-section .nw-party-spinner {
                display: inline-block;
                width: 12px;
                height: 12px;
                border: 2px solid #dbeafe;
                border-top-color: #007bff;
                border-radius: 50%;
                vertical-align: middle;
                animation: nwPartySpin .65s linear infinite;
            }

            @keyframes nwPartySpin {
                to {
                    transform: rotate(360deg);
                }
            }

            #nw-pr-section .nw-pr-table td:has([data-field=bank_account]),
            #nw-pr-section .nw-pr-table td:has([data-field=account_name]),
            #nw-pr-section .nw-pr-table td:has([data-field=category]) {
                min-width: 180px
            }

            #nw-pr-section .nw-pr-table td:has([data-field=description]) {
                min-width: 260px
            }

            #nw-pr-section .nw-pr-table td:has([data-field=priority]),
            #nw-pr-section .nw-pr-table td:has([data-field=payment_type]) {
                min-width: 135px
            }

            #nw-pr-section .nw-pr-table td:has([data-field=keterangan]) {
                min-width: 180px
            }

            #nw-pr-section .nw-pr-table td:has([data-field=price]) {
                min-width: 135px
            }

            #nw-pr-section .nw-pr-table td:has([data-field=po_no]) {
                min-width: 100px
            }

            #nw-pr-section .nw-pr-table .nw-file-btn {
                position: relative;
                overflow: hidden;
                margin: 2px;
                cursor: pointer;
                white-space: nowrap
            }

            #nw-pr-section .nw-pr-table .nw-file-btn input {
                position: absolute;
                inset: 0;
                opacity: 0;
                width: 100%;
                cursor: pointer
            }

            #excel-table {
                min-width: 1500px;
                width: 100%
            }

            #excel-table th {
                white-space: nowrap
            }

            #excel-table td:has([data-field=no_telp]) {
                min-width: 180px
            }

            #nw-pr-section .nw-sign-card {
                flex: 0 1 220px;
                min-width: 180px;
            }

            @media (max-width: 600px) {
                #modal-pengajuan.pr-active .nw-pengajuan-body {
                    padding: 8px;
                }

                #modal-pengajuan.pr-active #nw-pr-section {
                    padding: 10px;
                }

                #nw-pr-section .nw-sign-card {
                    flex: 1 1 180px;
                }
            }

            .nw-card-heading {
                display: flex;
                align-items: center;
                gap: 12px;
                margin-bottom: 20px;
            }

            .nw-heading-number {
                width: 34px;
                height: 34px;
                border-radius: 10px;
                background: #f0f5ff;
                color: #246bdb;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 11px;
                font-weight: 800;
                letter-spacing: .3px;
            }

            .nw-card-heading strong {
                display: block;
                color: #202938;
                font-size: 15px;
            }

            .nw-card-heading small {
                display: block;
                color: #8a94a3;
                margin-top: 2px;
            }

            .nw-label {
                display: block;
                color: #344054;
                font-size: 13px;
                font-weight: 600;
                margin-bottom: 8px;
            }

            .nw-label span {
                color: #dc3545;
            }

            .nw-control {
                border: 1px solid #dfe5ec;
                border-radius: 10px;
                min-height: 44px;
                box-shadow: none !important;
                padding: 10px 12px;
            }

            .nw-control:focus {
                border-color: #7aa7ee;
                box-shadow: 0 0 0 3px rgba(37, 99, 235, .08) !important;
            }

            .nw-upload-box {
                position: relative;
                min-height: 76px;
                border: 1px dashed #b9c7da;
                border-radius: 12px;
                background: #fafcff;
                display: flex;
                align-items: center;
                gap: 12px;
                padding: 12px 14px;
                overflow: hidden;
            }

            .nw-upload-icon {
                width: 40px;
                height: 40px;
                border-radius: 10px;
                background: #eaf2ff;
                color: #246bdb;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 22px;
            }

            .nw-upload-copy strong {
                display: block;
                font-size: 13px;
                color: #344054;
            }

            .nw-upload-copy small {
                color: #98a2b3;
            }

            .nw-file-input {
                position: absolute;
                inset: 0;
                opacity: 0;
                cursor: pointer;
                width: 100%;
                height: 100%;
            }

            .nw-excel-meta {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 10px;
            }

            .nw-meta-item {
                background: #f8fafc;
                border: 1px solid #edf0f4;
                border-radius: 10px;
                padding: 11px 13px;
            }

            .nw-meta-item span {
                display: block;
                color: #98a2b3;
                font-size: 11px;
                text-transform: uppercase;
                letter-spacing: .4px;
            }

            .nw-meta-item strong {
                display: block;
                margin-top: 3px;
                color: #344054;
                font-size: 13px;
            }

            .nw-excel-preview {
                border-radius: 12px;
                background: #fff;
            }

            .nw-excel-preview table {
                margin-bottom: 0;
                white-space: nowrap;
                font-size: 12px;
            }

            .nw-excel-preview thead th {
                position: sticky;
                top: 0;
                z-index: 3;
                background: #1769e0 !important;
                color: #fff !important;
                border-color: #1769e0 !important;
            }

            .nw-excel-preview td,
            .nw-excel-preview th {
                padding: 9px 10px;
                vertical-align: middle;
            }

            .nw-photo-actions {
                display: flex;
                gap: 9px;
                flex-wrap: wrap;
            }

            .nw-photo-btn {
                min-height: 42px;
                border-radius: 10px;
                padding: 9px 14px;
                border: 1px solid #dfe5ec;
                background: #fff;
                color: #344054;
                font-size: 13px;
                font-weight: 600;
                cursor: pointer;
                display: inline-flex;
                align-items: center;
                gap: 7px;
                margin: 0;
            }

            .nw-photo-btn input {
                display: none;
            }

            .nw-photo-btn:hover {
                border-color: #9bb9e9;
                background: #f8fbff;
            }

            .nw-photo-camera {
                background: #1769e0;
                color: #fff;
                border-color: #1769e0;
            }

            .nw-photo-camera:hover {
                background: #125bc2;
                color: #fff;
            }

            .nw-help-text {
                color: #98a2b3;
                display: block;
                margin-top: 7px;
            }

            .nw-image-preview {
                width: 100%;
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
                margin-top: 12px;
                min-height: 10px;
            }

            .nw-radio-group {
                display: flex;
                gap: 10px;
                flex-wrap: wrap;
            }

            .nw-radio-card {
                flex: 1;
                min-width: 200px;
                border: 1px solid #e1e7ef;
                border-radius: 11px;
                padding: 11px 13px;
                display: flex;
                align-items: center;
                gap: 10px;
                cursor: pointer;
                margin: 0;
                background: #fff;
            }

            .nw-radio-card input {
                display: none;
            }

            .nw-radio-dot {
                width: 17px;
                height: 17px;
                border: 2px solid #c5ccd6;
                border-radius: 50%;
                position: relative;
                flex: none;
            }

            .nw-radio-card input:checked+.nw-radio-dot {
                border-color: #1769e0;
            }

            .nw-radio-card input:checked+.nw-radio-dot:after {
                content: '';
                position: absolute;
                width: 7px;
                height: 7px;
                border-radius: 50%;
                background: #1769e0;
                left: 3px;
                top: 3px;
            }

            .nw-radio-card:has(input:checked) {
                border-color: #9bb9e9;
                background: #f8fbff;
            }

            .nw-radio-card strong {
                display: block;
                font-size: 13px;
                color: #344054;
            }

            .nw-radio-card small {
                display: block;
                color: #98a2b3;
                font-size: 11px;
                margin-top: 2px;
            }

            .nw-submit-area {
                max-width: 98%;
                margin: 0 auto;
                padding: 2px 0 10px;
            }

            .nw-submit-btn {
                width: 100%;
                min-height: 48px;
                border: 0;
                border-radius: 12px;
                font-weight: 700;
                box-shadow: 0 5px 14px rgba(25, 135, 84, .15);
            }

            .nw-submit-btn span {
                margin-right: 5px;
            }

            @media(max-width:700px) {
                .nw-pengajuan-body {
                    padding: 14px;
                }

                .nw-form-card {
                    padding: 16px;
                    border-radius: 13px;
                }

                .nw-excel-meta {
                    grid-template-columns: 1fr;
                }

                .nw-radio-card {
                    min-width: 100%;
                }

                .nw-pengajuan-header {
                    padding: 14px 16px;
                }
            }

            /* Scoped Purchase / Payment Request table layout */
            #nw-pr-section .nw-create-head {
                display: grid;
                grid-template-columns: 1fr 1fr 1fr;
                align-items: center;
                gap: 16px;
                margin-bottom: 14px
            }

            #nw-pr-section .nw-create-head img {
                width: 180px;
                max-width: 100%;
                filter: brightness(.55)
            }

            .nw-request-types {
                display: flex;
                gap: 20px;
                align-items: flex-end
            }

            .nw-request-types>.form-group {
                flex: 1 1 0;
                min-width: 0
            }

            .nw-create-title {
                text-align: center;
                font-size: 22px;
                font-weight: 700;
                margin: 0
            }

            @media(max-width:600px) {
                .nw-request-types {
                    flex-direction: column;
                    align-items: stretch
                }

                .nw-request-types>.form-group {
                    flex: auto
                }
            }

            #nw-pr-section .nw-create-need {
                justify-self: end;
                border: 1px solid #222;
                padding: 8px;
                width: 100%;
                max-width: 220px
            }

            #nw-pr-section .nw-create-meta {
                display: grid;
                grid-template-columns: 1fr 1fr;
                border: 1px solid #222;
                margin-bottom: 12px
            }

            #nw-pr-section .nw-create-meta>div {
                padding: 8px;
                display: flex;
                align-items: center;
                gap: 8px;
                flex-wrap: wrap
            }

            #nw-pr-section .nw-create-meta>div+div {
                border-left: 1px solid #222
            }

            #nw-pr-section .nw-create-meta input {
                width: 180px;
                max-width: 100%
            }

            #nw-pr-section .nw-pr-scroll {
                width: 100%;
                max-width: 100%;
                overflow: visible;
                margin-bottom: 12px
            }

            #nw-pr-section table.nw-pr-table {
                width: 100% !important;
                min-width: 0 !important;
                max-width: 100% !important;
                table-layout: fixed !important;
                border-collapse: separate;
                border-spacing: 0;
                margin: 0;
                font-size: 12px
            }

            #nw-pr-section .nw-pr-table th,
            #nw-pr-section .nw-pr-table td {
                min-width: 0 !important;
                border: 0 !important;
                border-right: 1px solid #333 !important;
                border-bottom: 1px solid #333 !important;
                padding: 5px 3px !important;
                white-space: normal !important;
                overflow-wrap: anywhere;
                vertical-align: top;
                background: #fff !important;
                color: #111 !important
            }

            #nw-pr-section .nw-pr-table tr>*:first-child {
                border-left: 1px solid #333 !important
            }

            #nw-pr-section .nw-pr-table thead th {
                border-top: 1px solid #333 !important;
                position: sticky;
                top: 0;
                z-index: 2;
                text-align: center
            }

            #nw-pr-section .nw-pr-table .form-control {
                width: 100% !important;
                min-width: 0 !important;
                max-width: 100%;
                font-size: 12px;
                padding: 5px 3px;
                height: 36px;
                box-sizing: border-box;
                border: 1px solid #cbd5e1;
                border-radius: 3px
            }

            #nw-pr-section .nw-pr-table textarea.form-control {
                height: auto;
                min-height: 48px;
                resize: vertical;
                field-sizing: content;
                overflow-wrap: anywhere
            }

            #nw-pr-section .nw-pr-table .nw-file-btn {
                display: block;
                position: relative;
                overflow: hidden;
                margin: 2px 0;
                padding: 3px;
                font-size: 11px;
                white-space: normal
            }

            #nw-pr-section .nw-pr-table .nw-file-btn input {
                position: absolute;
                inset: 0;
                opacity: 0;
                width: 100%;
                height: 100%;
                cursor: pointer
            }

            #nw-pr-section .nw-pr-table .nw-pr-line {
                text-align: right;
                font-weight: bold
            }

            #nw-pr-section .nw-pr-table th:nth-child(1),
            #nw-pr-section .nw-pr-table th:last-child {
                width: 2.5%
            }

            #nw-pr-section .nw-pr-table th:nth-child(2),
            #nw-pr-section .nw-pr-table th:nth-child(7) {
                width: 12%
            }

            #nw-pr-section .nw-pr-table th:nth-child(8),
            #nw-pr-section .nw-pr-table th:nth-child(9) {
                width: 4%
            }

            #nw-pr-section .nw-pr-table th:nth-child(15) {
                width: 7%
            }

            #nw-pr-section .nw-pr-table .nw-pr-remove {
                padding: 2px 5px
            }

            #nw-pr-section .nw-pr-table tfoot td {
                font-weight: bold
            }

            @media(max-width:900px) {
                #nw-pr-section .nw-pr-scroll {
                    overflow-x: auto
                }

                #nw-pr-section table.nw-pr-table {
                    min-width: 1100px !important
                }
            }
        </style>
        @php
            $approvalImageVersions = [];

            // Ambil file gambar bernama ID user: public/assets/12.png, 25.png, dst.
            foreach (glob(public_path('assets/[0-9]*.png')) ?: [] as $path) {
                $id = pathinfo($path, PATHINFO_FILENAME);
                if (ctype_digit($id)) {
                    $approvalImageVersions[$id] = filemtime($path);
                }
            }
            // Approval lama menyimpan user_name. Cocokkan nama dengan users.name
            // agar tetap menggunakan file gambar berformat ID: public/assets/141.png.
            // Nama duplikat tidak dipetakan untuk mencegah tanda tangan salah orang.
            $approvalUsernameToId = [];
            $approvalDuplicateNames = [];
            foreach (\App\Models\User::query()->select('id', 'name')->get() as $approvalUser) {
                $nameKey = mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $approvalUser->name)), 'UTF-8');
                if ($nameKey === '') {
                    continue;
                }
                if (isset($approvalUsernameToId[$nameKey])) {
                    unset($approvalUsernameToId[$nameKey]);
                    $approvalDuplicateNames[$nameKey] = true;
                } elseif (!isset($approvalDuplicateNames[$nameKey])) {
                    $approvalUsernameToId[$nameKey] = (string) $approvalUser->id;
                }
            }
            $defaultApprovalImageExists = is_file(public_path('assets/default.png'));
            $defaultApprovalImageVersion = $defaultApprovalImageExists
                ? filemtime(public_path('assets/default.png'))
                : 1;
        @endphp
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script src="https://unpkg.com/html5-qrcode"></script>
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/zoomist@1/dist/zoomist.min.css" />
        <script src="https://cdn.jsdelivr.net/npm/zoomist@1/dist/zoomist.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/exif-js"></script>
        <script>
            // Versi gambar approval mengikuti waktu perubahan masing-masing file.
            const approvalImageVersions = @json($approvalImageVersions);
            const approvalUsernameToId = @json($approvalUsernameToId);

            // ===== FINANCE EXCEL STATE =====
            let excelMeta = {};
            let excelDetails = [];
            let excelApproval = {};
            let transferValue = 0;
            let grandTotalValue = 0;

            // ===== TYPE PENGAJUAN =====
            $(document).on('change', '[name="type_pengajuan"]', function() {
                let val = $(this).val();
                $('#modal-pengajuan').toggleClass('director-active', val === 'Director').toggleClass('pr-active',
                    val === 'All Divisi');
                $('#director-section').toggle(val === 'Director');
                $('#keterangan-section').appendTo(val === 'Director' ? '#director-keterangan-slot' :
                    '#normal-keterangan-slot');
                $('#keterangan-section textarea').attr('placeholder', val === 'Director' ?
                    'Isi di sini / kosongkan jika tidak ada' : 'Tambahkan keterangan jika diperlukan...');
                $('#director-section :input').prop('disabled', val !== 'Director');
                if (val === 'Director') {
                    $('#finance-section,#no-spk-section,#camera-section,#urgent-section').hide();
                    $('#normal-information-card').hide();
                    $('#divisi-section select').prop('disabled', true);
                    $('#keterangan-section').show();
                    if (!$('#director-rows tr').length) $('#director-add').trigger('click');
                } else if (val === 'Finance') {
                    $('#normal-information-card').show();
                    $('#divisi-section select').prop('disabled', false);
                    $('#finance-section').show();
                    $('#divisi-section, #no-spk-section, #camera-section, #keterangan-section, #urgent-section').hide();
                } else {
                    $('#normal-information-card').show();
                    $('#divisi-section select').prop('disabled', false);
                    $('#finance-section').hide();
                    $('#divisi-section, #no-spk-section, #camera-section, #keterangan-section, #urgent-section').show();
                }
            });

            const nwSignUsers =
                {{ \Illuminate\Support\Js::from(\App\Models\User::with('karyawan.divisi')->whereHas('karyawan')->orderBy('name')->get()->map(fn($u) => ['id' => $u->id, 'name' => $u->name, 'divisi' => $u->karyawan?->divisi?->nama ?? '-', 'role' => $u->role])->values()) }};
            let nwSignSeq = 0;

            function nwSignAdd(panel, role, userId = null) {
                const n = nwSignSeq++,
                    disabled = !panel.is(':visible'),
                    card = $('<div class="nw-sign-card">');
                const title = $('<input class="form-control form-control-sm" maxlength="100">').attr('name',
                    `nw_approvers[${n}][role]`).val(role).prop('disabled', disabled);
                const sel = $('<select class="form-control form-control-sm">').attr('name', `nw_approvers[${n}][user_id]`).prop(
                    'disabled', disabled).append($('<option value="">').text('Pilih approver'));
                nwSignUsers.forEach(u => sel.append($('<option>').val(u.id).text(u.name + ' — ' + u.divisi)));
                const heading = $('<div class="nw-sign-heading">').append(title);
                const dept = $('<small>').text('Divisi —');
                sel.on('change', function() {
                    const u = nwSignUsers.find(u => String(u.id) === String(this.value));
                    dept.text(u ? u.divisi : 'Divisi —');
                });
                if (role !== 'Checked By') heading.append($(
                    '<button type="button" class="btn btn-sm btn-outline-danger nw-sign-remove" title="Hapus approver">×</button>'
                ));
                card.append(heading, $('<div class="nw-sign-space">').text('Waiting Signature'), $(
                    '<div class="nw-sign-footer">').append(sel, dept));
                panel.find('.nw-sign-rows').append(card);
                if (userId !== null) sel.val(String(userId)).trigger('change');
            }

            function nwSignDefaults(panel) {
                if (!panel.closest('#director-section').length) nwSignAdd(panel, 'Checked By', 133);
                nwSignAdd(panel, 'Knowing By', 215);
                nwSignAdd(panel, 'Approved By', 190);
            }
            $('.nw-sign-panel').each(function() {
                nwSignDefaults($(this));
            });
            $(document).on('click', '.nw-sign-add', function() {
                nwSignAdd($(this).closest('.nw-sign-panel'), 'Knowing By');
            });
            $(document).on('click', '.nw-sign-remove', function() {
                $(this).closest('.nw-sign-card').remove();
            });
            $(document).on('click', '.nw-sign-tap', async function() {
                const btn = $(this);
                if (btn.prop('disabled')) return;
                btn.prop('disabled', true);
                const result = await Swal.fire({
                    title: 'Approve Pengajuan?',
                    text: 'Apakah Anda yakin ingin menyetujui pengajuan ini dengan keputusan item yang dipilih?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Approve',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#198754',
                    focusCancel: true
                });
                if (!result.isConfirmed) {
                    btn.prop('disabled', false);
                    return;
                }
                const id = $(this).data('id'),
                    decisions = {};
                $('.nw-pr-decision').each(function() {
                    decisions[$(this).data('id')] = {
                        status: $(this).val(),
                        remark: $(this).closest('tr').find('.nw-pr-remark').val()
                    };
                });
                $('.director-choice').each(function() {
                    const k = $(this).data('row');
                    decisions[k] = {
                        status: $(this).attr('data-status'),
                        remark: $('.director-remark[data-row="' + k + '"]').val() || ''
                    };
                });
                $.post('/pengajuan/approve/' + id, {
                    item_decisions: decisions,
                    _token: $('meta[name="csrf-token"]').attr('content')
                }).done(() => Swal.fire('Berhasil', 'Pengajuan disetujui', 'success').then(() => location
                    .reload())).fail(x => {
                    btn.prop('disabled', false);
                    Swal.fire('Gagal', x.responseJSON?.message || 'Approval gagal', 'error');
                });
            });

            let nwInlinePR = null;
            $(document).on('click', '.nw-inline-start', function() {
                const pr = nwInlinePR;
                if (!pr) return;
                const table = $('#view-content table').first();
                if (!table.length) return;
                $(this).prop('disabled', true);
                table.find('thead tr').prepend('<th>Pilih</th>');
                table.find('tbody tr').each(function(n) {
                    const i = pr.pr_items[n],
                        tr = $(this);
                    if (!i) return;
                    const eligible = i.approval_status === 'approved' && Number(i.available_qty) > 0;
                    const cells = tr.children();
                    const inp = (name, val, type = 'text') => $(
                        '<input class="form-control form-control-sm nw-inline-field" disabled>').attr({
                        type,
                        'data-field': name
                    }).val(val ?? '');
                    [
                        [7, 'qty', i.available_qty, 'number'],
                        [8, 'unit', i.unit, 'text'],
                        [9, 'price', i.price, 'number'],
                        [11, 'invoice_no', i.invoice_no, 'text'],
                        [13, 'keterangan', i.keterangan, 'text']
                    ].forEach(([idx, key, val, type]) => {
                        const el = inp(key, val, type);
                        if (type === 'number') el.attr({
                            min: '0.01',
                            step: '0.01'
                        });
                        if (key === 'qty') el.attr('max', i.available_qty);
                        cells.eq(idx).empty().append($('<small class="text-muted d-block">').text(
                            'PR: ' + (key === 'qty' ? i.qty : i[key] ?? '—')), el);
                    });
                    cells.eq(10).empty().append($('<small class="text-muted d-block">').text('PR: Rp ' + (i
                            .qty * i.price).toLocaleString('id-ID')), $('<strong class="nw-inline-total">')
                        .text('Rp ' + (i.available_qty * i.price).toLocaleString('id-ID')));
                    cells.eq(11).append(inp('invoice_date', i.invoice_date, 'date'));
                    cells.eq(12).append(inp('images', '', 'file').attr({
                        multiple: true,
                        accept: 'image/*'
                    }));
                    tr.prepend($('<td>').append($('<input type="checkbox" class="nw-inline-check">').prop(
                        'disabled', !eligible)));
                    tr.attr('data-source', i.id).css('opacity', .55);
                });
                const panel = $('<div class="nw-inline-panel mt-3">').append(
                    '<h5>Approval Payment Request</h5><p class="text-muted">Pilih item dan approver untuk pengajuan baru.</p><div class="nw-sign-panel"><div class="nw-sign-rows" style="display:flex;gap:10px;flex-wrap:wrap"></div><button type="button" class="btn btn-outline-primary nw-sign-add">+ Approver</button></div><button type="button" class="btn btn-success mt-3 nw-inline-save">Simpan Payment Request</button>'
                );
                $('#view-content').append(panel);
                const sign = panel.find('.nw-sign-panel');
                if (pr.purchasing_payment) {
                    const finance = nwSignUsers.filter(u => [u.role, u.divisi].some(v => String(v || '').trim()
                        .toLowerCase() === 'finance acc') && Number(u.id) !== 190);
                    nwSignAdd(sign, 'Approved By', finance.some(u => Number(u.id) === 215) ? 215 : null);
                    sign.find('select option').each(function() {
                        if (this.value && !finance.some(u => String(u.id) === this.value)) $(this).remove();
                    });
                    sign.find('.nw-sign-add,.nw-sign-remove').hide();
                    panel.find('p').text('PR sudah approved CO/CEO. Pilih Finance ACC sebagai final approver.');
                } else nwSignDefaults(sign);
            });
            $(document).on('change', '.nw-inline-check', function() {
                const tr = $(this).closest('tr');
                tr.find('.nw-inline-field').prop('disabled', !this.checked);
                tr.css('opacity', this.checked ? 1 : .55);
            });
            $(document).on('input', '.nw-inline-field', function() {
                const tr = $(this).closest('tr');
                tr.find('.nw-inline-total').text('Rp ' + ((Number(tr.find('[data-field=qty]').val()) || 0) * (Number(tr
                    .find('[data-field=price]').val()) || 0)).toLocaleString('id-ID'));
            });
            $(document).on('click', '.nw-inline-save', async function() {
                const btn = $(this),
                    pr = nwInlinePR,
                    fd = new FormData();
                if (!pr) return;
                const rows = $('#view-content .nw-inline-check:checked');
                if (!rows.length) {
                    Swal.fire('Pilih item terlebih dahulu', '', 'warning');
                    return;
                }
                Object.entries({
                    type_pengajuan: 'All Divisi',
                    request_type: 'payment_request',
                    pr_mode: 'from_pr',
                    divisi_id: pr.divisi_id,
                    pr_date: new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString()
                        .slice(0, 10),
                    keterangan: pr.keterangan || ''
                }).forEach(([k, v]) => fd.append(k, v));
                let valid = true;
                rows.each(function(n) {
                    const tr = $(this).closest('tr'),
                        i = pr.pr_items.find(x => x.id == tr.data('source'));
                    const prefix = `pr_items[${n}]`;
                    ['vendor_name', 'bank_account', 'account_name', 'category', 'po_no', 'description']
                    .forEach(k => fd.append(`${prefix}[${k}]`, i[k] ?? ''));
                    fd.append(`${prefix}[source_detail_id]`, i.id);
                    tr.find('.nw-inline-field').each(function() {
                        const k = this.dataset.field;
                        if (k === 'images') {
                            Array.from(this.files).forEach(f => fd.append(`${prefix}[images][]`,
                                f));
                        } else {
                            if (k === 'qty' && (!(Number(this.value) > 0) || Number(this.value) >
                                    Number(i.available_qty))) valid = false;
                            if (k === 'price' && !(Number(this.value) > 0)) valid = false;
                            fd.append(`${prefix}[${k}]`, this.value);
                        }
                    });
                });
                $('.nw-inline-panel [name^="nw_approvers"]').each(function() {
                    if (!this.value) valid = false;
                    fd.append(this.name, this.value);
                });
                if (!valid) {
                    Swal.fire('Lengkapi Qty, harga dan approver', '', 'warning');
                    return;
                }
                const ok = await Swal.fire({
                    title: 'Are you sure?',
                    text: 'Simpan Payment Request untuk item terpilih?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, simpan'
                });
                if (!ok.isConfirmed) return;
                btn.prop('disabled', true);
                $.ajax({
                    url: '/pengajuan/store',
                    method: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                }).done(() => Swal.fire('Berhasil', 'Payment Request tersimpan', 'success').then(() => location
                    .reload())).fail(x => Swal.fire('Gagal', x.responseJSON?.message || 'Gagal menyimpan',
                    'error')).always(() => btn.prop('disabled', false));
            });

            let nwPrSeq = 0,
                nwPrSources = [];
            const nwPrEsc = v => $('<div>').text(v ?? '').html();
            const nwAllDivisiSignature = step => {
                if (step.status !== 'approved') return null;
                for (const value of [step.all_divisi_signature_url, step.assigned_signature, step.dynamic_signature]) {
                    if (typeof value !== 'string' || !value) continue;
                    try {
                        const url = new URL(value, window.location.origin);
                        if (url.origin === window.location.origin && /\/signature\/\d+\/image$/.test(url.pathname))
                            return url.href;
                    } catch (_) {}
                    if (/^data:image\/(png|jpeg|webp);base64,[A-Za-z0-9+/=]+$/.test(value)) return value;
                }
                return null;
            };

            function nwPrCalc() {
                let total = 0;
                $('#nw-pr-rows tr').each(function(i) {
                    const t = $(this),
                        q = t.find('[data-field=qty]').val(),
                        n = (q === '' && $('#nw-borongan').is(':checked') ? 1 : (Number(q) || 0)) * (Number(t.find(
                            '[data-field=price]').val()) || 0);
                    // Keep hidden item identifiers intact when recalculating row numbers.
                    const no = t.find('.nw-pr-no');
                    let label = no.children('.nw-pr-number-label');
                    if (!label.length) {
                        no.contents().filter(function() {
                            return this.nodeType === 3;
                        }).remove();
                        label = $('<span class="nw-pr-number-label">').prependTo(no);
                    }
                    label.text(i + 1);
                    t.find('.nw-pr-line').text(n.toLocaleString('id-ID'));
                    total += n;
                });
                $('#nw-pr-total').text(total.toLocaleString('id-ID'));
            }

            function nwPrRow(src = {}, deferCalc = false) {
                const key = nwPrSeq++,
                    tr = $('<tr>'),
                    pay = $('#nw-pr-type').val() === 'payment_request';
                tr.append($('<td class="nw-pr-no">'));
                const field = (name, type = 'text', val = src[name] ?? '') => {
                    const inp = $(['description', 'keterangan', 'vendor_name', 'account_name'].includes(name) ?
                        '<textarea rows="2" class="form-control form-control-sm">' :
                        '<input class="form-control form-control-sm">').attr({
                        type,
                        name: `pr_items[${key}][${name}]`,
                        'data-field': name
                    }).val(val);
                    if (type === 'number') inp.attr({
                        step: '0.01',
                        min: '0.01'
                    });
                    return $('<td>').append(inp);
                };
                const party = field('vendor_name', 'text', src.vendor_name || src.supplier || '');
                party.append($('<input type="hidden">').attr('name', `pr_items[${key}][category]`).val(src.category ?? ''), $(
                    '<div class="nw-party-results text-muted small">'));
                tr.append(party);
                const choice = (name, values) => $('<td>').append($('<select class="form-control form-control-sm">').attr({
                    name: `pr_items[${key}][${name}]`,
                    'data-field': name
                }).append(values.map(v => $('<option>').val(v).text(v))).val(src[name] || values[0]));
                tr.append(choice('payment_type', ['CASH', 'TF', 'ANGGARAN']));
                ['bank_account', 'account_name', 'po_no', 'description'].forEach(n => tr.append(field(n)));
                tr.append(field('qty', 'number', src.edit_id ? src.qty : src.available_qty ?? ($('#nw-borongan').is(
                    ':checked') ? '' : 1)), field(
                    'unit'), field('price', 'number', src.price ?? 0), $('<td class="nw-pr-line">'));
                tr.append(field('invoice_no').addClass('nw-pay-col').toggle(pay), field('invoice_date', 'date').addClass(
                    'nw-pay-col').toggle(pay));
                tr.append($('<td>').append($('<label class="btn btn-sm btn-outline-primary nw-file-btn">Browse</label>').append(
                        $('<input type="file" multiple accept="image/*">').attr('name', `pr_items[${key}][images][]`)),
                    $('<label class="btn btn-sm btn-outline-primary nw-file-btn">Camera</label>').append($(
                        '<input type="file" accept="image/*" capture="environment">').attr('name',
                        `pr_items[${key}][images][]`))), field('keterangan'), choice('priority', ['terjadwal',
                    'urgent'
                ]), $('<td>').append($(
                    '<button type="button" class="btn btn-sm btn-danger nw-pr-remove">×</button>')));
                if (src.edit_id) {
                    tr.find('td:first').append($('<input type="hidden">').attr('name', `pr_items[${key}][edit_id]`).val(src
                        .edit_id));
                }
                if (src.id && !src.edit_id) {
                    tr.attr('data-source', src.id);
                    tr.find('td:first').append($('<input type="hidden">').attr('name', `pr_items[${key}][source_detail_id]`)
                        .val(src.id));
                    tr.find('[data-field=qty]').attr('max', src.available_qty).after($('<small>').text(
                        `PR #${src.pengajuan_id} | Qty ${src.qty} | Sisa ${src.available_qty}`));
                    tr.find('[data-field=price]').after($('<small>').text(`PR price: ${src.price}`));
                    $('#divisi-section select').val(src.divisi_id);
                }
                $('#nw-pr-rows').append(tr);
                if (!deferCalc) {
                    nwBorongan();
                    nwPrCalc();
                }
            }

            function nwBorongan() {
                const eligible = $('[name="type_pengajuan"]').val() === 'All Divisi' && $('#nw-pr-type').val() ===
                    'payment_request';
                $('#nw-borongan-wrap').toggle(eligible);
                if (!eligible) $('#nw-borongan').prop('checked', false);
                const on = eligible && $('#nw-borongan').is(':checked');
                $('.nw-pr-table thead th:nth-child(4),.nw-pr-table thead th:nth-child(5)').toggle(!on);
                $('#nw-pr-rows [data-field=bank_account],#nw-pr-rows [data-field=account_name]').prop('disabled', on).closest(
                    'td').toggle(!on);
                $('#nw-pr-rows [data-field=payment_type]').each(function() {
                    if (on) $(this).val('CASH');
                    $(this).find('option[value=TF],option[value=ANGGARAN]').prop('disabled', on);
                });
                $('.nw-pr-table tfoot td:first').attr('colspan', on ? 8 : 10);
                $('.nw-pr-table thead th:nth-child(2)').text(on ? 'Nama Pekerja' : 'Supplier/Vendor');
                $('#nw-pr-rows [data-field=vendor_name]').attr('placeholder', on ? 'Nama pekerja' : 'Cari supplier/vendor');
                $('#nw-pr-rows [data-field=qty]').attr('placeholder', on ? 'Opsional' : 'Qty').prop('required', !on);
                if (on) $('.nw-party-results').empty();
                nwPrCalc();
                if (eligible) $('#keterangan-section textarea').attr('placeholder', on ? 'Pengajuan pembayaran upah borongan' :
                    'Tambahkan keterangan jika diperlukan...');
            }
            $(document).on('change', '#nw-borongan', function() {
                const on = this.checked;
                $('#nw-pr-rows [data-field=qty]').each(function() {
                    if (on && this.value === '1') this.value = '';
                    else if (!on && this.value === '') this.value = '1';
                });
                nwBorongan();
            });

            function nwPrMode() {
                const pay = $('#nw-pr-type').val() === 'payment_request';
                $('#nw-create-title').text(pay ? 'Payment Request' : 'Purchase Request');
                $('#nw-pr-mode').val('direct');
                $('#nw-pr-mode-wrap,#nw-pr-picker').hide();
                $('#nw-pr-add').show();
                $('#nw-pr-rows').empty();
                $('#nw-pr-section .nw-pay-col').toggle(pay);
                nwPrRow();
            }
            const nwLoginDivision = {{ (int) (auth()->user()->karyawan?->divisi_id ?? 0) }};
            $(document).on('input', '#nw-pr-rows [data-field=vendor_name]', function() {
                const input = $(this),
                    tr = input.closest('tr'),
                    box = tr.find('.nw-party-results'),
                    q = input.val().trim();
                const seq = (input.data('partySeq') || 0) + 1;
                input.data('partySeq', seq);
                clearTimeout(input.data('partyTimer'));
                const previous = input.data('partyRequest');
                if (previous) previous.abort();
                box.empty();
                if ($('#nw-borongan').is(':checked') || !q.length) return;
                if (q.length < 2) {
                    box.text('Ketik minimal 2 huruf');
                    return;
                }
                const current = () => input.data('partySeq') === seq && input.val().trim() === q && input.closest(
                    'body').length && !$('#nw-borongan').is(':checked');
                box.append($('<span class="nw-party-spinner" aria-hidden="true">'), document.createTextNode(
                    ' Mencari supplier...'));
                input.data('partyTimer', setTimeout(() => {
                    if (!current()) return;
                    const request = $.ajax({
                        url: '/pengajuan/pr-party-search',
                        data: {
                            q
                        },
                        method: 'GET',
                        timeout: 10000
                    });
                    input.data('partyRequest', request);
                    request.done(rows => {
                        if (!current()) return;
                        box.empty();
                        if (!Array.isArray(rows)) {
                            box.text('Respons pencarian tidak valid.');
                            return;
                        }
                        const select = x => {
                            if (!current()) return;
                            input.val(x.name);
                            tr.find('[data-field=bank_account]').val(x.bank_account || '');
                            tr.find('[data-field=account_name]').val(x.account_name || '');
                            box.empty().append($('<span class="text-success">').text(
                                '✓ Supplier dipilih'));
                        };
                        if (rows.length) box.append($('<div class="text-success">').text(rows
                            .length + ' hasil ditemukan'));
                        rows.forEach(x => box.append($('<div class="nw-party-option">').append($(
                            '<span>').text(x.name), $(
                            '<button type="button" class="btn btn-sm btn-outline-primary">Select</button>'
                        ).on('click', () => select(x)))));
                        if (!rows.length) box.append($('<div>').text(
                            'Supplier/Vendor tidak ditemukan.'), $(
                            '<button type="button" class="btn btn-link btn-sm nw-party-add">+ Tambah Vendor</button>'
                        ).on('click', () => {
                            Swal.fire({
                                title: 'Tambah Supplier / Vendor',
                                html: '<input id="nw-new-name" class="swal2-input" placeholder="Nama"><input id="nw-new-address" class="swal2-input" placeholder="Alamat"><input id="nw-new-rek" class="swal2-input" placeholder="No rekening"><input id="nw-new-an" class="swal2-input" placeholder="Nama rekening"><input id="nw-new-bank" class="swal2-input" placeholder="Bank"><input id="nw-new-telp" type="tel" maxlength="30" class="swal2-input" placeholder="No. Telepon / WhatsApp" aria-label="No. Telepon / WhatsApp">',
                                didOpen: () => $('#nw-new-name').val(q),
                                showCancelButton: true,
                                preConfirm: () => ({
                                    name: $('#nw-new-name').val(),
                                    alamat: $('#nw-new-address').val(),
                                    bank_account: $('#nw-new-rek')
                                        .val(),
                                    account_name: $('#nw-new-an').val(),
                                    bank: $('#nw-new-bank').val(),
                                    no_telp: $('#nw-new-telp').val()
                                        .trim()
                                })
                            }).then(r => {
                                if (r.isConfirmed) $.ajax({
                                    url: '/pengajuan/pr-party-create',
                                    method: 'POST',
                                    data: r.value,
                                    headers: {
                                        'X-CSRF-TOKEN': $(
                                            'meta[name="csrf-token"]'
                                        ).attr('content')
                                    }
                                }).done(select).fail(x => Swal.fire('Gagal',
                                    x.responseJSON?.message ||
                                    'Gagal menyimpan', 'error'));
                            });
                        }));
                    }).fail((xhr, status) => {
                        if (status !== 'abort' && current()) box.text(
                            'Pencarian gagal. Ketik ulang untuk mencoba.');
                    });
                }, 250));
            });
            let nwProposalFiles = [];

            function nwProposalPreview() {
                const box = $('#nw-proposal-preview').empty();
                nwProposalFiles.forEach((file, i) => {
                    const card = $('<div>').css({
                        border: '1px solid #ddd',
                        padding: '6px',
                        width: '120px'
                    });
                    const url = URL.createObjectURL(file);
                    const img = $('<img>').css({
                        width: '100%',
                        height: '80px',
                        objectFit: 'cover'
                    }).on('load error', () => URL.revokeObjectURL(url)).attr('src', url);
                    card.append(img, $('<small>').text(file.name).css({
                        display: 'block',
                        overflowWrap: 'anywhere'
                    }), $('<button type="button" class="btn btn-sm btn-outline-danger">Hapus</button>').on(
                        'click', () => {
                            nwProposalFiles.splice(i, 1);
                            nwProposalPreview();
                        }));
                    box.append(card);
                });
            }
            $(document).on('change', '#nw-proposal-gallery,#nw-proposal-camera', function() {
                for (const file of this.files) {
                    if (nwProposalFiles.length >= 100 || file.size > 10485760 || !file.type.startsWith('image/')) {
                        Swal.fire('Foto tidak valid', 'Maksimal 100 foto, 10 MB per foto', 'warning');
                        continue;
                    }
                    nwProposalFiles.push(file);
                }
                this.value = '';
                nwProposalPreview();
            });

            function nwPrVisibility() {
                const active = $('[name="type_pengajuan"]').val() === 'All Divisi',
                    kind = $('#nw-pr-type').val(),
                    ready = active && !!kind,
                    photo = ready && kind === 'photo_request';
                $('#nw-proposal-wrap,#nw-proposal-preview').toggle(photo);
                $('#nw-pr-section').toggle(ready).find(':input').prop('disabled', !ready);
                $('#nw-pr-section .nw-pr-scroll,#nw-pr-add').toggle(ready && !photo).find(':input').prop('disabled', !ready ||
                    photo);
                if (photo) {
                    $('#nw-pr-rows').empty();
                    $('#nw-pr-mode-wrap,#nw-pr-picker').hide();
                    $('#nw-create-title').text('Take Foto Pengajuan');
                } else if (ready) {
                    nwPrMode();
                }
                nwBorongan();
            }
            $(document).on('change', '[name="type_pengajuan"]', function() {
                const active = $(this).val() === 'All Divisi';
                $('#nw-pr-type-wrap,#nw-proposal-wrap,#nw-pr-info-slot').toggle(active);
                $('#nw-pr-type').prop('disabled', !active).prop('required', active).val('');
                nwProposalFiles = [];
                nwProposalPreview();
                if (active) {
                    $('#divisi-section,#keterangan-section,#urgent-section').appendTo('#nw-pr-info-slot').show();
                    $('#urgent-section select').prop('disabled', false);
                    $('#divisi-section select').val(nwLoginDivision).css('pointer-events', 'none');
                    $('#normal-information-card').hide();
                    $('#no-spk-section,#camera-section,#preview-container').hide();
                } else {
                    $('#divisi-section').insertBefore('#camera-section').find('select').css('pointer-events', '');
                    $('#urgent-section').appendTo('#normal-information-card').toggle($(this).val() === 'Spk');
                    $('#preview-container').show();
                }
                nwPrVisibility();
            });
            $(document).on('change', '#nw-pr-type', nwPrVisibility);
            $(document).on('change', '#nw-pr-mode', nwPrMode);
            $(document).on('click', '#nw-pr-add', () => nwPrRow());
            $(document).on('click', '#nw-pr-import', () => {
                const src = nwPrSources.find(i => String(i.id) === $('#nw-pr-source').val());
                if (!src) return;
                if ($('#nw-pr-rows tr').filter(function() {
                        return String($(this).data('source')) === String(src.id);
                    }).length) return;
                const first = $('#nw-pr-rows tr').first().data('source');
                if (first && nwPrSources.find(i => i.id == first)?.pengajuan_id !== src.pengajuan_id) {
                    Swal.fire('Pilih satu PR', '', 'warning');
                    return;
                }
                nwPrRow(src);
            });
            $(document).on('click', '.nw-pr-remove', function() {
                $(this).closest('tr').remove();
                nwPrCalc();
            });
            $(document).on('input', '#nw-pr-rows input', nwPrCalc);
            $(document).on('click', '.nw-pr-approve', async function() {
                const btn = $(this);
                if (btn.prop('disabled')) return;
                btn.prop('disabled', true);
                const result = await Swal.fire({
                    title: 'Approve Pengajuan?',
                    text: 'Apakah Anda yakin ingin menyetujui pengajuan ini?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Approve',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#198754',
                    focusCancel: true
                });
                if (!result.isConfirmed) {
                    btn.prop('disabled', false);
                    return;
                }
                const id = $(this).data('id'),
                    decisions = {};
                $('.nw-pr-decision').each(function() {
                    decisions[$(this).data('id')] = {
                        status: $(this).val(),
                        remark: $(this).closest('tr').find('.nw-pr-remark').val()
                    };
                });
                $.ajax({
                    url: '/pengajuan/approve-all/' + id,
                    method: 'POST',
                    data: {
                        item_decisions: decisions
                    },
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                }).done(() => location.reload()).fail(x => {
                    btn.prop('disabled', false);
                    Swal.fire('Gagal', x.responseJSON?.message || 'Approval gagal', 'error');
                });
            });
            const directorFiles = new Map();

            function directorThumb(url, remove) {
                const btn = $('<button type="button" class="director-thumb" aria-label="Zoom image">');
                $('<img>').attr('src', url).appendTo(btn);
                $('<span>').text('🔍').appendTo(btn);
                btn.on('click', () => Swal.fire({
                    imageUrl: url,
                    imageAlt: 'Attachment',
                    width: 'min(900px,95vw)',
                    showCancelButton: !!remove,
                    confirmButtonText: remove ? 'Delete' : 'Close',
                    confirmButtonColor: remove ? '#dc3545' : '#2563eb',
                    cancelButtonText: 'Close'
                }).then(r => {
                    if (r.isConfirmed && remove) remove();
                }));
                return btn;
            }

            function directorPreview(row) {
                const key = Number(row.attr('data-director-key'));
                const target = row.find('.director-row-preview').empty();
                (directorFiles.get(key) || []).forEach(entry => {
                    target.append(directorThumb(entry.url, () => {
                        directorFiles.set(key, directorFiles.get(key).filter(x => x !== entry));
                        URL.revokeObjectURL(entry.url);
                        directorPreview(row);
                    }));
                });
            }
            $(document).on('change', '.director-row-file', function() {
                const row = $(this).closest('tr'),
                    key = Number(row.attr('data-director-key'));
                const entries = directorFiles.get(key) || [];
                for (const file of this.files) {
                    if (file.type.startsWith('image/') && file.size <= 10485760 && entries.length < 100) entries.push({
                        file,
                        url: URL.createObjectURL(file)
                    });
                    else Swal.fire('Attachment', 'Maksimal 100 foto per row, 10 MB per foto.', 'warning');
                }
                directorFiles.set(key, entries);
                this.value = '';
                directorPreview(row);
            });
            $(document).on('click', '.director-saved-thumb', function() {
                Swal.fire({
                    imageUrl: this.dataset.url,
                    imageAlt: 'Attachment',
                    width: 'min(900px,95vw)',
                    confirmButtonText: 'Close'
                });
            });

            function directorSavedThumb(f, esc) {
                const rawUrl = f.director_url;
                if (!rawUrl) return '<small class="text-muted">URL foto tidak tersedia</small>';
                const url = esc(rawUrl).replace(/"/g, '&quot;');
                return `<button type="button" class="director-thumb director-saved-thumb" data-url="${url}" aria-label="Zoom image"><img src="${url}" alt="Attachment" onerror="this.style.display='none';this.nextElementSibling.textContent='Foto gagal dimuat';this.nextElementSibling.style.opacity='1';this.nextElementSibling.style.fontSize='9px'"><span>🔍</span></button>`;
            }
            $(document).on('input', '.director-description, .director-remark', function() {
                this.style.height = 'auto';
                this.style.height = Math.max(48, this.scrollHeight + 2) + 'px';
            });
            $(document).on('click', '#director-header-save', function() {
                if (!$('#btn-submit').prop('disabled')) $('#btn-submit').trigger('click');
            });
            let directorIndex = 0;
            $(document).on('click', '#director-add', function() {
                const i = directorIndex++;
                const fields = ['category', 'attachment', 'description', 'qty', 'unit', 'price'];
                $('#director-rows').append(
                    `<tr data-director-key="${i}"><td class="director-no"></td>${fields.map(f => f === 'attachment' ? `<td><div class="director-row-preview"></div><div style="display:flex;flex-wrap:wrap;gap:4px;white-space:normal"><label class="director-add-photo" style="margin:0;font-size:11px;white-space:normal">Browse Foto<input class="director-row-file" type="file" accept="image/*" multiple hidden></label><label class="director-add-photo" style="margin:0;font-size:11px;white-space:normal">Take Camera<input class="director-row-file" type="file" accept="image/*" capture="environment" hidden></label></div></td>` : f === 'price'  ? `<td><div class="director-money"><span>Rp</span><input class="form-control director-price" inputmode="numeric" name="director_items[${i}][price]" placeholder="0"></div></td>` : f === 'description' ? `<td><textarea class="form-control director-description" rows="2" name="director_items[${i}][${f}]" placeholder="Isi deskripsi di sini"></textarea></td>` : `<td><input class="form-control" name="director_items[${i}][${f}]" ${['qty', 'price'].includes(f) ? 'type="number" min="0" step="any" placeholder="0"' : 'type="text" placeholder="Isi di sini" title="Kosongkan jika tidak ada"'}></td>`).join('')}<td><div class="director-money"><span>Rp</span><span class="director-line-total">0</span></div></td><td><textarea class="form-control director-remark" rows="2" style="width:100%;white-space:pre-wrap;overflow-wrap:anywhere;resize:vertical" name="director_items[${i}][keterangan]" placeholder="Isi di sini / kosongkan jika tidak ada"></textarea></td><td><button type="button" class="btn btn-danger btn-sm director-remove">×</button></td></tr>`
                );
                directorTotals();
            });

            function directorTotals() {
                let total = 0;
                $('#director-rows tr').each(function(i) {
                    const r = $(this);
                    r.find('.director-no').text(i + 1);
                    const n = (Number(r.find('[name$="[qty]"]').val()) || 0) * (Number(String(r.find(
                        '[name$="[price]"]').val()).replace(/\./g, '')) || 0);
                    r.find('.director-line-total').text(n.toLocaleString('id-ID'));
                    total += n;
                });
                $('#director-total').text(total.toLocaleString('id-ID'));
            }
            $(document).on('input', '#director-rows input', function() {
                if ($(this).hasClass('director-price')) {
                    const digits = this.value.replace(/[^0-9]/g, '');
                    this.value = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                }
                directorTotals();
            });
            $(document).on('click', '.director-remove', function() {
                const row = $(this).closest('tr'),
                    key = Number(row.attr('data-director-key'));
                (directorFiles.get(key) || []).forEach(x => URL.revokeObjectURL(x.url));
                directorFiles.delete(key);
                row.remove();
                directorTotals();
            });
            let nwFullEditId = null;
            let nwEditPhotoCount = 0;

            function nwExistingPhoto(f) {
                const url = f.director_url || '/storage/' + encodeURI(String(f.file_path));
                return $('<button type="button" class="nw-attachment-thumb">').attr('data-url', url).append($(
                    '<img alt="Attachment" loading="lazy" decoding="async">').attr('src', url), $('<small>').text(
                    'Klik untuk zoom'));
            }
            $(document).on('click', '.nw-attachment-thumb', function() {
                const url = this.dataset.url;
                Swal.fire({
                    title: 'Attachment',
                    width: 'min(1100px,96vw)',
                    html: '<div class="nw-zoom-stage" style="overflow:auto;height:65vh;background:#eee"><img alt="Attachment" style="display:block;width:100%;max-width:none;height:auto;margin:auto"></div><div class="mt-2"><button type="button" data-z="-1">−</button> <button type="button" data-z="0">Reset</button> <button type="button" data-z="1">+</button></div>',
                    confirmButtonText: 'Close',
                    didOpen: () => {
                        const root = Swal.getPopup(),
                            stage = root.querySelector('.nw-zoom-stage'),
                            img = stage.querySelector('img');
                        let zoom = 1;
                        img.src = url;
                        const change = d => {
                            zoom = d === 0 ? 1 : Math.max(1, Math.min(5, zoom + d * .25));
                            img.style.width = (zoom * 100) + '%';
                        };
                        root.querySelectorAll('[data-z]').forEach(btn => btn.onclick = () => change(Number(
                            btn.dataset.z)));
                        stage.addEventListener('wheel', e => {
                            e.preventDefault();
                            change(e.deltaY < 0 ? 1 : -1);
                        }, {
                            passive: false
                        });
                    }
                });
            });

            function nwAttachmentGrid(files) {
                const box = $('<section class="nw-attachment-section">').append('<h5>Attachment</h5>');
                const grid = $('<div class="nw-attachment-grid">').appendTo(box);
                files.filter(f => f.type === 'image' && f.file_path).forEach(f => grid.append(nwExistingPhoto(f)));
                if (!grid.children().length) grid.text('Tidak ada attachment');
                return box.prop('outerHTML');
            }

            function nwClearFullEdit() {
                if (!nwFullEditId) return;
                nwFullEditId = null;
                nwEditPhotoCount = 0;
                $('#nw-edit-existing-files,#nw-edit-signatures').remove();
                $('#form-pengajuan')[0].reset();
                $('#form-pengajuan [name="type_pengajuan"],#nw-pr-type').prop('disabled', false).css('pointer-events', '');
                $('#nw-pr-section .nw-sign-panel').show();
                $('#modal-pengajuan .nw-pengajuan-title-wrap h4').text('Tambah Pengajuan');
                $('#modal-pengajuan .nw-pengajuan-title-wrap small').text('Buat pengajuan baru dengan data yang lengkap');
                $('#btn-submit').text('Simpan Pengajuan');
                $('#form-pengajuan [name="type_pengajuan"]').trigger('change');
            }
            let nwEditRequest = null,
                nwEditSequence = 0;

            function nwCancelEditLoading() {
                ++nwEditSequence;
                if (nwEditRequest) nwEditRequest.abort();
                nwEditRequest = null;
                $('#nw-edit-loading').remove();
                $('#form-pengajuan').show();
                $('#director-header-save').prop('disabled', false);
            }
            async function nwOpenFullEdit(id) {
                nwCancelEditLoading();
                const seq = nwEditSequence;
                ++nwDetailSequence;
                if (nwDetailRequest) nwDetailRequest.abort();
                nwClearFullEdit();
                $('#modal-view').removeClass('active');
                $('#modal-pengajuan').addClass('active');
                $('#modal-pengajuan .nw-pengajuan-title-wrap h4').text('Edit Pengajuan A-' + id);
                $('#form-pengajuan').hide();
                $('#director-header-save').prop('disabled', true);
                $('<div id="nw-edit-loading" role="status" style="padding:48px;text-align:center"><span class="spinner-border spinner-border-sm"></span> Memuat data edit...</div>')
                    .prependTo('#modal-pengajuan .modal-body');
                try {
                    await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
                    if (seq !== nwEditSequence) return;
                    const res = await (nwEditRequest = $.ajax({
                        url: '/pengajuan/detail/' + Number(id),
                        data: {
                            mode: 'full_edit'
                        },
                        dataType: 'json',
                        timeout: 30000
                    }));
                    $('#nw-edit-loading').contents().filter(function() {
                        return this.nodeType === 3;
                    }).remove();
                    $('#nw-edit-loading').append(document.createTextNode(' Menyiapkan form edit...'));
                    await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
                    if (seq !== nwEditSequence) return;
                    const kind = String(res.request_type || '').trim().toLowerCase();
                    if (!res.can_approver_edit || res.type_pengajuan !== 'All Divisi' || res.parent_pengajuan_id || ![
                            'purchase_request', 'payment_request', 'photo_request'
                        ].includes(kind)) throw new Error('Hak edit atau jenis pengajuan tidak tersedia');
                    if (!Array.isArray(res.pr_items) || (kind !== 'photo_request' && !res.pr_items.length)) throw new Error(
                        'Detail item tidak tersedia. Edit dibatalkan agar data tidak hilang.');
                    nwClearFullEdit();
                    const form = $('#form-pengajuan');
                    form[0].reset();
                    const type = form.find('[name="type_pengajuan"]');
                    if (!type.find('option[value="All Divisi"]').length) type.append($('<option>').val('All Divisi').text(
                        'All Divisi'));
                    $('#modal-view').removeClass('active');
                    $('#modal-pengajuan').addClass('active');
                    type.prop('disabled', false).val('All Divisi').trigger('change');
                    // Explicitly initialise the existing dynamic PR form; do not rely on delegated change events alone.
                    $('#modal-pengajuan').removeClass('director-active').addClass('pr-active');
                    $('#finance-section,#director-section,#normal-information-card,#no-spk-section,#camera-section,#preview-container')
                        .hide();
                    $('#director-section :input').prop('disabled', true);
                    $('#nw-pr-type-wrap,#nw-pr-info-slot').show();
                    $('#divisi-section,#keterangan-section,#urgent-section').appendTo('#nw-pr-info-slot').show();
                    $('#nw-pr-type').prop('disabled', false).val(kind);
                    nwProposalFiles = [];
                    nwProposalPreview();
                    nwPrVisibility();
                    $('#nw-pr-rows').empty();
                    $('#nw-borongan').prop('checked', (res.pr_items || []).some(i => i.category === 'Upah Borongan'));
                    const existingPhotos = (res.files || []).filter(f => f.type === 'image' && f.file_path);
                    const headerPhotos = existingPhotos.filter(f => !f.pengajuan_divisi_id);
                    nwEditPhotoCount = headerPhotos.length;
                    res.pr_items.forEach(i => {
                        nwPrRow({
                            ...i,
                            edit_id: i.id,
                            description: i.description || i.nama_barang,
                            invoice_date: String(i.invoice_date || '').slice(0, 10)
                        }, true);
                        const cell = $('#nw-pr-rows tr:last input[type=file]').first().closest('td');
                        existingPhotos.filter(f => Number(f.pengajuan_divisi_id) === Number(i.id)).forEach(f => cell
                            .append(nwExistingPhoto(f)));
                    });
                    nwBorongan();
                    $('#divisi-section select').prop('disabled', false).val(res.divisi_id).css('pointer-events', 'none');
                    form.find('[name="pr_date"]').val(String(res.request_date || '').slice(0, 10));
                    form.find('[name="pr_need"]').val(String(res.need_date || '').slice(0, 10));
                    form.find('[name="keterangan"]').prop('disabled', false).val(res.keterangan || '');
                    form.find('[name="urgent"]').prop('disabled', false).val(Number(res.urgent) === 1 ? '1' : '0');
                    $('#nw-pr-section .nw-sign-panel').hide().find(':input').prop('disabled', true);
                    const sign = $('<div id="nw-edit-signatures" class="mt-3">').append('<h5>Approval Signature</h5>');
                    const grid = $('<div class="nw-edit-sign-grid">').appendTo(sign);
                    const owner = Number(res.user_id) === Number(window.authUserId);
                    let editSeq = 0;
                    const editOptions = document.createDocumentFragment();
                    editOptions.appendChild(new Option('Pilih approver', ''));
                    nwSignUsers.forEach(u => editOptions.appendChild(new Option(u.name + ' — ' + u.divisi, u.id)));

                    function addEditApprover(st) {
                        const n = editSeq++;
                        const card = $('<div class="nw-edit-sign-card nw-edit-pending">').appendTo(grid);
                        $('<input type="hidden">').attr('name', `edit_approval_rows[${n}][id]`).val(st.id || '').appendTo(
                            card);
                        $('<input class="form-control form-control-sm" maxlength="100" required>').attr('name',
                            `edit_approval_rows[${n}][role]`).val(st.step_name || 'Approved By').appendTo(card);
                        $('<div class="nw-edit-sign-space">').text('Waiting Signature').appendTo(card);
                        const sel = $('<select class="form-control form-control-sm" required>').attr('name',
                            `edit_approval_rows[${n}][user_id]`).appendTo(card);
                        sel[0].appendChild(editOptions.cloneNode(true));
                        if (st.approver_user_id && !sel.find('option').filter(function() {
                                return Number(this.value) === Number(st.approver_user_id)
                            }).length) sel.append($('<option>').val(st.approver_user_id).text(st.user_name));
                        sel.val(String(st.approver_user_id || ''));
                        $('<button type="button" class="btn btn-sm btn-outline-danger mt-2">Hapus</button>').appendTo(card)
                            .on('click', function() {
                                if (grid.find('.nw-edit-pending').length > 1) card.remove();
                                else Swal.fire('Minimal satu approver', '', 'warning');
                            });
                    }
                    (res.approval_steps || []).forEach((st, idx) => {
                        if (owner && idx > 0 && st.status === 'pending') {
                            addEditApprover(st);
                            return;
                        }
                        const card = $('<div class="nw-edit-sign-card">').appendTo(grid);
                        $('<strong>').text(st.step_name).appendTo(card);
                        const space = $('<div class="nw-edit-sign-space">').appendTo(card);
                        const editSignature = nwAllDivisiSignature(st);
                        if (editSignature) $('<img alt="Signature">').attr('src', editSignature).appendTo(space);
                        else space.text(st.status === 'approved' ? 'Signed' : 'Waiting Signature');
                        $('<div>').text(st.user_name || '—').appendTo(card);
                    });
                    if (owner) $(
                            '<button type="button" class="btn btn-outline-primary btn-sm mt-2">+ Add Approver</button>')
                        .appendTo(sign).on('click', function() {
                            if (grid.find('.nw-edit-pending').length < 15) addEditApprover({});
                        });
                    $('#nw-pr-section .nw-sign-panel').after(sign);

                    type.prop('disabled', true);
                    $('#nw-pr-type').prop('disabled', true);
                    nwFullEditId = Number(id);
                    $('#modal-pengajuan .nw-pengajuan-title-wrap h4').text('Edit Pengajuan A-' + id);
                    $('#modal-pengajuan .nw-pengajuan-title-wrap small').text('Update data pengajuan existing');
                    $('#btn-submit').text('Update Pengajuan');
                    const existingBox = $('<div id="nw-edit-existing-files">').html(nwAttachmentGrid(existingPhotos));
                    $('#nw-edit-signatures').before(existingBox);
                } catch (e) {
                    if (seq !== nwEditSequence) return;
                    $('#modal-pengajuan').removeClass('active');
                    Swal.fire('Gagal', e.responseJSON?.message || e.message || 'Gagal membuka edit', 'error');
                } finally {
                    if (seq === nwEditSequence) nwCancelEditLoading();
                }
            }
            $(document).on('click', '.nw-full-edit', function() {
                nwOpenFullEdit($(this).data('id'));
            });
            // ===== OPEN / CLOSE MODAL =====
            $(document).on('click', '#btn-add', function(e) {
                e.preventDefault();
                e.stopPropagation();
                nwCancelEditLoading();
                nwClearFullEdit();
                nwLocalId = null;
                if ($('[name="type_pengajuan"]').val() === 'All Divisi') {
                    $('#form-pengajuan')[0].reset();
                    $('[name="type_pengajuan"]').val('All Divisi');
                    $('#nw-pr-section .nw-sign-rows').empty();
                    nwSignDefaults($('#nw-pr-section .nw-sign-panel'));
                }
                $('#modal-pengajuan').addClass('active');
                $('[name="type_pengajuan"]').trigger('change');
                nwLocalButton();
            });

            $(document).on('click', '#modal-pengajuan .close-modal', async function(e) {
                e.preventDefault();
                e.stopPropagation();
                if (spkfSelected.size && !financeDraftId) {
                    if ($('#btn-submit').prop('disabled')) return;
                    const answer = await Swal.fire({
                        title: 'Hapus Draft List Finance?',
                        text: 'Item SPK yang belum disubmit akan dihapus. Data SPK asal tidak berubah.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Hapus Draft',
                        cancelButtonText: 'Batal'
                    });
                    if (!answer.isConfirmed) return;
                    spkfSelected.clear();
                    spkfChecks.clear();
                    fdPreview();
                }
                if(financeDraftId){financeDraftRestore({});financeDraftId=null;financeDraftVersion=null;}
                $('#modal-pengajuan').removeClass('active');
                nwCancelEditLoading();
                nwClearFullEdit();
            });

            // ===== EXCEL PREVIEW + PARSING =====
            $(document).on('change', '#excelInput', function(e) {
                let file = e.target.files[0];
                if (!file) return;

                let reader = new FileReader();
                reader.onload = function(e) {
                    try {
                        let data = new Uint8Array(e.target.result);
                        let workbook = XLSX.read(data, {
                            type: 'array'
                        });
                        let sheet = workbook.Sheets[workbook.SheetNames[0]];
                        let json = XLSX.utils.sheet_to_json(sheet, {
                            header: 1
                        });

                        let meta = extractMeta(json);
                        let totals = extractTotals(json);

                        if (!meta.nomor || !meta.tanggal) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Excel tidak valid',
                                text: 'Pastikan file memiliki data Nomor dan Tanggal.'
                            });
                            return;
                        }

                        $('#excel-meta').show();
                        $('#meta-tanggal').text(meta.tanggal);
                        $('#meta-nomor').text(meta.nomor);
                        $('#meta-type').text(meta.type || '-');

                        transferValue = totals.transfer;
                        grandTotalValue = totals.grand;
                        excelMeta = {
                            tanggal: meta.tanggal,
                            nomor: meta.nomor,
                            type_pembayaran: meta.type,
                            transfer: transferValue,
                            grand_total: grandTotalValue
                        };

                        let headerIndex = findHeaderRow(json);
                        excelDetails = [];

                        for (let i = headerIndex + 1; i < json.length; i++) {
                            let row = json[i];
                            if (!row || row.length === 0) continue;
                            if (typeof row[0] === 'string' && row[0].toLowerCase().includes('transfer')) break;
                            if (!row[0] || isNaN(row[0])) continue;

                            excelDetails.push({
                                no: row[0],
                                date: convertDate(row[1]),
                                no_po: row[2],
                                no_inv: row[3],
                                type_biaya: row[4],
                                nama_barang: row[5],
                                qty: parseInt(row[6]) || 0,
                                harga_satuan: parseNumber(row[7]),
                                original_harga_satuan: parseNumber(row[7]),
                                original_qty: parseInt(row[6]) || 1,
                                total_harga: parseNumber(row[8])
                            });
                        }

                        excelApproval = {
                            checked_by: "YANTI SUSANTI",
                            knowing_by: "Mr Stanley",
                            approve_by: "Mr Jan",
                            record_and_cashied_1: "EKA WL",
                            record_and_cashied_2: "AINUN"
                        };

                        $('#meta_json').val(JSON.stringify(excelMeta));
                        $('#details_json').val(JSON.stringify(excelDetails));
                        $('#approval_json').val(JSON.stringify(excelApproval));

                        fdPreview();
                    } catch (err) {
                        console.error('Excel parse error:', err);
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal membaca Excel',
                            text: 'File tidak dapat diproses.'
                        });
                    }
                };
                reader.readAsArrayBuffer(file);
            });

            $('[name="type_pengajuan"]').trigger('change');

            let lastTap = 0;

            let lastData = [];
            $(document).on('click', '.btn-delete', function() {

                let id = $(this).data('id');

                Swal.fire({
                    title: 'Yakin hapus?',
                    text: "Pengajuan akan dihapus permanen!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Ya, hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {

                    if (!result.isConfirmed) return;

                    // 🔥 kirim ke route DELETE
                    $.ajax({
                        url: '/pengajuan/' + id,
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },

                        success: function(res) {

                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: res.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload(); // atau refresh table
                            });

                        },

                        error: function(err) {

                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: err.responseJSON?.message || 'Tidak bisa hapus'
                            });

                        }
                    });

                });

            });
            // downloads
            $(document).on('click', '.btn-download-qr', function() {

                let id = $(this).data('id');
                let type = $(this).data('type');
                let user = $(this).data('user');
                let date = $(this).data('date');

                let textQR = 'A-' + id;

                let qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=${encodeURIComponent(id)}`;

                let img = new Image();
                img.crossOrigin = "anonymous";

                img.onload = function() {

                    let canvas = document.createElement('canvas');
                    let ctx = canvas.getContext('2d');

                    canvas.width = 420;
                    canvas.height = 550;

                    // 🔥 background putih
                    ctx.fillStyle = "#fff";
                    ctx.fillRect(0, 0, canvas.width, canvas.height);

                    // 🔥 border
                    ctx.strokeStyle = "#000";
                    ctx.lineWidth = 2;
                    ctx.strokeRect(10, 10, 400, 530);

                    // =========================
                    // 🔥 TITLE
                    // =========================
                    ctx.fillStyle = "#000";
                    ctx.font = "bold 24px Arial";
                    ctx.textAlign = "center";

                    ctx.fillText("E-Ticket Pengajuan", canvas.width / 2, 35);

                    // =========================
                    // 🔥 QR CODE
                    // =========================
                    ctx.drawImage(img, 110, 60, 200, 200);

                    // garis pemisah
                    ctx.beginPath();
                    ctx.moveTo(40, 285);
                    ctx.lineTo(380, 285);
                    ctx.stroke();

                    // =========================
                    // 🔥 DETAIL TEXT
                    // =========================
                    ctx.textAlign = "left";
                    ctx.font = "16px Arial";

                    ctx.fillText("Type Pengajuan : " + type, 40, 320);
                    ctx.fillText("Created by     : " + user, 40, 350);
                    ctx.fillText("Created at     : " + formatDate(date), 40, 380);

                    // =========================
                    // 🔥 FOOTER
                    // =========================
                    ctx.font = "13px Arial";
                    ctx.fillStyle = "#666";

                    ctx.fillText("Generated by System", 40, 500);

                    // =========================
                    // 🔥 DOWNLOAD
                    // =========================
                    let link = document.createElement('a');

                    link.download = `QR_A-${id}.png`;
                    link.href = canvas.toDataURL();

                    link.click();
                };

                img.src = qrUrl;
            });

            function fixImageOrientation(file, callback) {
                let reader = new FileReader();

                reader.onload = function(e) {
                    let img = new Image();

                    img.onload = function() {

                        let canvas = document.createElement('canvas');
                        let ctx = canvas.getContext('2d');

                        let width = img.width;
                        let height = img.height;

                        // 🔥 kalau portrait → jadikan landscape
                        if (height > width) {

                            canvas.width = height;
                            canvas.height = width;

                            // 🔥 FIX ROTASI (pakai -90)
                            ctx.translate(height / 2, width / 2);
                            ctx.rotate(-90 * Math.PI / 180);
                            ctx.drawImage(img, -width / 2, -height / 2);

                        } else {

                            canvas.width = width;
                            canvas.height = height;
                            ctx.drawImage(img, 0, 0);

                        }

                        canvas.toBlob(function(blob) {
                            callback(blob);
                        }, 'image/jpeg', 0.9);
                    };

                    img.src = e.target.result;
                };

                reader.readAsDataURL(file);
            }
            // qr
            let html5QrCode = null;

            // =========================
            // OPEN QR
            // =========================


            $('#btn-qr').on('click', function() {

                $('#modal-qr').addClass('active');
                startScanner();

            });
            let scanner = null;
            let lastScanAt = 0;

            function startScanner() {
                if (scanner) return;

                scanner = new Html5QrcodeScanner(
                    "qr-reader", {
                        fps: 15, // lebih banyak frame → peluang decode naik
                        qrbox: {
                            width: 260,
                            height: 260
                        }
                    },
                    false
                );

                scanner.render(onScanSuccess, () => {});
            }
            $(document).on('click', '#close-qr', function() {

                stopScanner();
                $('#modal-qr').removeClass('active');
            });

            function onScanSuccess(decodedText) {
                const now = Date.now();
                let beep = new Audio('/assets/beep.mp3');
                beep.preload = 'auto';
                // anti double / flapping
                if (now - lastScanAt < 2000) return;
                lastScanAt = now;

                console.log("✅ DETECTED:", decodedText);
                beep.currentTime = 0;
                beep.play().catch(() => {});
                stopScanner();
                $('#modal-qr').removeClass('active');

                // validasi angka
                const id = decodedText.trim();
                if (!/^\d+$/.test(id)) {
                    alert('QR tidak valid');
                    return;
                }
                openPengajuanDetail(id);
            }

            function stopScanner() {
                if (scanner) {
                    scanner.clear().catch(() => {});
                    scanner = null;
                }
            }

            function nwHistoryTable(rows) {
                return '<table class="table table-bordered table-sm bg-white"><thead><tr><th>Tanggal</th><th>Amount</th><th>Keterangan</th><th>Status</th><th>Finance Submission</th></tr></thead><tbody>' +
                    rows.map(x => '<tr>' + [x.tanggal, 'Rp ' + Number(x.nominal).toLocaleString('id-ID'), x.keterangan, x
                        .status === 'posted' ? 'Transferred' : x.status === 'hold' ? 'Hold' : x.finance_pengajuan_id ?
                        'Submitted' : 'Draft Finance', x.finance_pengajuan_id ? 'Has Submission Finance #' + x
                        .finance_pengajuan_id : 'Ready to Submit'
                    ].map(v => '<td>' + nwPrEsc(v) + '</td>').join('') + '</tr>').join('') + '</tbody></table>' + (rows.length ?
                        '' : 'Belum ada pembayaran');
            }

            function nwFinanceSummary(rows) {
                const sums = new Map();
                rows.forEach(x => {
                    const key = x.supplier || '-';
                    const v = sums.get(key) || {
                        draft: 0,
                        submitted: 0,
                        hold: 0,
                        paid: 0
                    };
                    const status = x.status === 'posted' ? 'paid' : x.status === 'hold' ? 'hold' : x.status ===
                        'pending' ? (x.finance_pengajuan_id ? 'submitted' : 'draft') : null;
                    if (status) {
                        v[status] += Number(x.nominal) || 0;
                        sums.set(key, v);
                    }
                });
                const money = v => 'Rp ' + v.toLocaleString('id-ID', {
                    maximumFractionDigits: 2
                });
                return '<div style="max-width:850px;margin:12px 0"><b>Record Finance</b><table class="table table-bordered table-sm" style="background:white"><thead><tr><th>Supplier</th><th>Draft Finance</th><th>Submitted</th><th>Hold</th><th>Transferred</th></tr></thead><tbody>' +
                    Array.from(sums, ([k, v]) => '<tr><td>' + nwPrEsc(k) + '</td>' + [v.draft, v.submitted, v.hold, v.paid].map(
                        n => '<td style="text-align:right">' + money(n) + '</td>').join('') + '</tr>').join('') + (sums.size ?
                        '' : '<tr><td colspan="5">Belum ada record payment</td></tr>') + '</tbody></table></div>';
            }
            let nwListType = "";
            let pgPage = 1,
                pgBusy = false,
                pgMore = true,
                pgVersion = 0,
                pgRequest;

            // Factory: only own All Divisi requests or explicitly assigned approval steps.
            const nwFactoryRestricted = @json(str_starts_with(strtolower(trim((string) auth()->user()->email)), 'factory@'));
            const nwFactoryUserId = @json((int) auth()->id());

            function nwFactoryCanView(item) {
                return !nwFactoryRestricted || item.type_pengajuan !== 'All Divisi' ||
                    Number(item.user_id) === nwFactoryUserId ||
                    (Array.isArray(item.approval_steps) && item.approval_steps.some(step =>
                        Number(step.approver_user_id) === nwFactoryUserId));
            }

            const nwCanHide = @json(auth()->check() && strtolower(trim((string) auth()->user()->role)) === 'it');
            $('#pg-visibility').on('change', () => pgLoad(true));
            $(document).on('change', '.nw-hide-pengajuan', function(e) {
                e.stopPropagation();
                const el = this,
                    checked = el.checked;
                el.disabled = true;
                $.ajax({
                        url: '/pengajuan/' + Number(el.dataset.id) + '/hidden',
                        method: 'POST',
                        data: {
                            is_hidden: checked ? 1 : 0,
                            _token: @json(csrf_token())
                        }
                    })
                    .done(() => pgLoad(true))
                    .fail(xhr => {
                        el.checked = !checked;
                        Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal menyimpan status hide', 'error');
                    })
                    .always(() => {
                        el.disabled = false;
                    });
            });

            function pgLoad(reset = false) {
                if (reset) {
                    pgVersion++;
                    if (pgRequest) pgRequest.abort();
                    pgPage = 1;
                    pgBusy = false;
                    pgMore = true;
                    lastData = [];
                    $('#table-body').empty();
                    $('#pg-scroll').scrollTop(0);
                }
                if (pgBusy || !pgMore) return;
                let type = $('#filter-type').val();
                if (!type) {
                    pgMore = false;
                    $('#pg-loading').empty();
                    $('#not-allowed-msg').hide();
                    $('.director-pay-col, .nw-all-col').hide();
                    return;
                }
                $('.director-pay-col').toggle(type === 'Director');
                $('.nw-all-col').show();
                if (type === 'Spk') return;
                // jumping to the purchasing tab
                if (type === 'Purchasing') {
                    window.location.href = '/pengajuan_purchasing?published=true';
                    return;
                }
                pgBusy = true;
                const version = pgVersion;
                pgRequest = $.ajax({
                    url: '/pengajuan/list',
                    data: {
                        type: type,
                        q: $('#pg-search').val(),
                        page: pgPage,
                        status: $('#filter-status').val(),
                        visibility: $('#pg-visibility').val() || 'active'
                    },
                    success: function(res) {
                        if (version !== pgVersion) return;
                        pgMore = res.length === 10;
                        pgPage++;
                        res = res.filter(nwFactoryCanView);
                        $('#not-allowed-msg').hide();
                        lastData = lastData.concat(res); // 🔥 simpan

                        let html = '';

                        res.forEach((item, i) => {
                            let allApproved = true;

                            if (item.approval_steps && item.approval_steps.length > 0) {
                                allApproved = item.approval_steps.every(s => s.status ===
                                    'approved');
                            }

                            // =========================
                            // 🔥 BUTTON EXPORT (CONDITIONAL)
                            // =========================
                            let btnExport = '';
                            let btnDelete = '';
                            let btnEdit = item.can_approver_edit && item.type_pengajuan === 'All Divisi' &&
                                item.request_type && !item.parent_pengajuan_id ?
                                `<button class="btn btn-sm btn-warning nw-full-edit" data-id="${Number(item.id)}">Edit</button>` :
                                '';
                            if (item.user_id == window.authUserIdd) {
                                if (item.type_pengajuan !== 'Director' || !item.added_list_pay) btnDelete = `
                    <button class="btn btn-sm btn-danger btn-delete"
                        data-id="${item.id}">
                        Delete
                    </button>
                `;
                                if (allApproved) {
                                    btnExport = `
                    <button class="btn btn-sm btn-primary btn-export-excel" data-id="${item.id}">
                        Export
                    </button>


                `;
                                }

                            }
                            // =========================
                            // 🔥 LOGIC STATUS
                            // =========================
                            // =========================
                            // 🔥 LOGIC STATUS + TIMELINE
                            // =========================
                            const statusHtml = item.status === 'approved' ?
                                '<span class="badge badge-success">Approved</span>' :
                                item.status === 'rejected' ?
                                '<span class="badge badge-danger">Rejected</span>' :
                                '<span class="badge badge-warning">Pending</span>';
                            const divisionName = item.type_pengajuan === 'Director' ? 'DIREKTUR' : (item
                                .divisi?.nama || '-');
                            const waitingNames = (item.approval_steps || []).filter(x => x.status ===
                                    'pending')
                                .sort((a, b) => a.step_order - b.step_order)
                                .map(x => String(x.user_name || x.user?.name || '').trim()).filter(Boolean);
                            if (!waitingNames.length && Array.isArray(item.waiting_approvers)) {
                                waitingNames.push(...item.waiting_approvers.filter(x => typeof x ===
                                    'string' && x.trim()).map(x => x.trim()));
                            }
                            const waitingShort = item.status === 'pending' && waitingNames.length ?
                                waitingNames.map(x => x.split(/\s+/)[0]).join(', ') : '-';
                            const waitingFull = item.status === 'pending' ? waitingNames.join(', ') || '-' :
                                '-';
                            const attrEsc = v => String(v).replace(/&/g, '&amp;').replace(/"/g, '&quot;')
                                .replace(/</g, '&lt;').replace(/>/g, '&gt;');

                            // =========================
                            // 🔥 BUTTON VIEW
                            // =========================
                            let btnView = `
                                <button class="btn btn-sm btn-info btn-view-pengajuan" data-id="${item.id}">
                                    View
                                </button>

                                <button
                                    class="btn btn-sm btn-success btn-download-qr"
                                    data-id="${item.id}"
                                    data-type="${item.type_pengajuan}"
                                    data-user="${item.user ? item.user.name : '-'}"
                                    data-date="${item.created_at}"
                                > QR</button>
                             ${Number(item.user_id) === Number(window.authUserIdd) ? `<button type="button" class="btn btn-sm btn-outline-primary nw-copy-pengajuan" data-id="${Number(item.id)}"><i class="fa fa-link"></i> Copy Link</button>` : ''}
                             ${btnEdit}
                             ${btnExport}
                             ${btnDelete}


                            `;

                            html += `
                                <tr data-pengajuan-status="${item.status === 'approved' ? 'approved' : 'pending'}">
                                    <td>${lastData.length - res.length + i + 1}</td>
                                    <td>${nwListType==='payment_request'?`<small class="text-muted">${item.parent_pengajuan_id?'PR A-'+Number(item.parent_pengajuan_id):'Direct Nota'}</small><br>`:''}<b>A-${item.id}</b>${item.type_pengajuan==='All Divisi'&&item.request_type?`<br><small>${item.request_type==='purchase_request'?'PR':item.request_type==='photo_request'?'Take Foto Pengajuan':'Payment Request'}</small>`:''}</td>
                                    ${nwCanHide ? `<td style="text-align:center"><input type="checkbox" class="nw-hide-pengajuan" data-id="${Number(item.id)}" ${Number(item.is_hidden)===1?'checked':''} aria-label="Hide A-${Number(item.id)}"></td>` : ''}
                                    <td>${item.user ? item.user.name : '-'}</td>
                                    <td>${statusHtml}</td><td>${nwPrEsc(({purchase_request:'Purchase Request',payment_request:'Payment Request',photo_request:'Take Foto Pengajuan'})[item.request_type]||item.type_pengajuan||'-')}</td><td><span title="${attrEsc(divisionName)}" style="display:block;width:140px;max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${nwPrEsc(divisionName)}</span></td><td><span title="${attrEsc(waitingFull)}" style="display:block;width:180px;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${nwPrEsc(waitingShort)}</span></td><td>${item.type_pengajuan==='All Divisi'||item.type_pengajuan==='Director'?`<button type="button" class="btn btn-link p-0 nw-payment-see" data-id="${Number(item.id)}">See Details</button>`:'-'}</td>
                                    <td style="min-width:120px;max-width:260px;white-space:normal;overflow-wrap:anywhere;">${$('<div>').text(item.keterangan || '-').html()}</td>
                                      <td>
                    ${item.urgent == 1
                                    ? '<span class="badge bg-danger">Urgent</span>'
                                    : '<span class="badge bg-secondary">Normal</span>'}
                </td>

                                    <td>${formatDate(item.created_at)}</td>
                                    <td colspan="2">${btnView}</td>
                                </tr>
                            `;
                        });

                        $('#table-body').append(html);
                        applyPengajuanStatusFilter();
                    },
                    error: function(err) {
                        if (version !== pgVersion || err.statusText === 'abort') return;
                        if (err.status === 403) {

                            let msg = err.responseJSON?.message || 'You are not allowed';

                            showNotAllowed(msg);

                            // 🔥 kosongkan tabel biar gak misleading
                            $('#table-body').html(`
                            <tr>
                                <td colspan="${type === 'Director' ? 14 : 13}" style="text-align:center; padding:20px; color:#999;">
                                    Tidak ada data
                                </td>
                            </tr>
                        `);
                        }
                    },
                    complete: function() {
                        if (version === pgVersion) {
                            pgBusy = false;
                            $('#pg-loading').text(pgMore ? 'Scroll untuk data berikutnya' :
                                'Semua data ditampilkan');
                            if (nwFactoryRestricted && pgMore && $('#pg-scroll')[0] &&
                                $('#pg-scroll')[0].scrollHeight <= $('#pg-scroll')[0].clientHeight + 100) {
                                setTimeout(() => {
                                    if (version === pgVersion) pgLoad();
                                }, 0);
                            }
                        }
                    }
                });
                $('#pg-loading').text('Loading...');
            }
            let pgSearchTimer;
            $('#pg-search').on('input', function() {
                clearTimeout(pgSearchTimer);
                pgSearchTimer = setTimeout(() => pgLoad(true), 300);
            });
            $(document).on('click', '.nw-payment-see', function() {
                const item = lastData.find(x => Number(x.id) === Number(this.dataset.id));
                if (!item) return;
                const waiting = item.status === 'pending' ? (item.approval_steps || []).filter(x => x.status ===
                    'pending').map(x => x.user_name || x.user?.name).filter(Boolean).join(', ') : '-';
                Swal.fire({
                    title: 'Payment History #' + Number(item.id),
                    html: '<div style="text-align:left"><p>' + nwPrEsc(item.keterangan || '-') +
                        '</p><p><b>Waiting Approver:</b> ' + nwPrEsc(waiting || '-') +
                        '</p><div style="overflow:auto">' + nwHistoryTable(item.record_payments || []) +
                        '</div></div>',
                    width: 900,
                    showCloseButton: true,
                    showConfirmButton: false
                });
            });
            $('#filter-type').on('change', () => {
                nwListType = '';
                $('.nw-list-tab').removeClass('active');
                pgLoad(true);
            });
            $(document).on('click', '.nw-list-tab', function() {
                nwListType = this.dataset.type;
                $('#filter-type').val('All Divisi');
                $('.nw-list-tab').removeClass('active');
                $(this).addClass('active');
                pgLoad(true);
            });
            $('#pg-scroll').on('scroll', function() {
                if (this.scrollTop + this.clientHeight >= this.scrollHeight - 100) pgLoad();
            });
            $(function() {
                pgLoad(true);
            });

            // =========================
            // 🔥 CLICK VIEW (EXPAND)
            // =========================
            $(document).on('click', '.btn-view-pengajuan', function() {
                let id = $(this).data('id');
                openPengajuanDetail(id);
            });

            $(document).on('click', '.nw-copy-pengajuan', async function() {
                const id = String($(this).data('id'));
                if (!/^[1-9]\d*$/.test(id)) return;
                const url = new URL(window.location.href);
                url.search = '';
                url.hash = '';
                url.searchParams.set('ref', id);
                try {
                    if (!navigator.clipboard || !window.isSecureContext) throw new Error('Clipboard unavailable');
                    await navigator.clipboard.writeText(url.href);
                    Swal.fire({
                        icon: 'success',
                        title: 'Link copied',
                        timer: 1200,
                        showConfirmButton: false
                    });
                } catch (e) {
                    const field = document.createElement('textarea');
                    field.value = url.href;
                    field.style.cssText = 'position:fixed;left:-9999px;top:0';
                    document.body.appendChild(field);
                    field.select();
                    let copied = false;
                    try {
                        copied = document.execCommand('copy');
                    } catch (_) {}
                    field.remove();
                    if (copied) Swal.fire({
                        icon: 'success',
                        title: 'Link copied',
                        timer: 1200,
                        showConfirmButton: false
                    });
                    else Swal.fire({
                        title: 'Copy Link',
                        input: 'text',
                        inputValue: url.href,
                        confirmButtonText: 'Tutup'
                    });
                }
            });

            function getQueryParam(param) {
                let urlParams = new URLSearchParams(window.location.search);
                return urlParams.get(param);
            }
            //    open MOdal
            window.deleteFinanceRowAction = function(button) {
                if (button.dataset.allowed !== '1') {
                    Swal.fire('Tidak dapat menghapus',
                        'Hanya role Finance / Finance ACC yang dapat menghapus item Finance.', 'warning');
                    return;
                }
                deleteFinanceRow(button, button.dataset.parent, button.dataset.detail);
            };
            async function deleteFinanceRow(button, parentId, detailId) {
                if (button.disabled) return;
                button.disabled = true;
                try {
                    const isSpk = Number(button.dataset.spk || 0) > 0;
                    const result = await Swal.fire({
                        title: isSpk ? 'Hold Payment SPK ini?' : 'Hapus item ini?',
                        text: isSpk ? 'Baris dikeluarkan dari Finance. Recon normal menjadi Hold; alokasi partial kembali ke sisa pembayaran tanpa mengubah pembayaran sebelumnya.' : 'Baris ini akan dihapus. Jika berasal dari Vendor Payment, payment sumber akan dipindahkan ke Hold.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        confirmButtonText: isSpk ? 'Ya, Hold Payment' : 'Ya, hapus',
                        cancelButtonText: 'Batal'
                    });
                    if (!result.isConfirmed) return;
                    const res = await $.ajax({
                        url: '/pengajuan/' + parentId + '/finance-detail/' + detailId,
                        method: 'DELETE',
                        data: { hold_spk: isSpk ? 1 : 0 },
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        }
                    });
                    if (!res.status) throw new Error(res.message);
                    if (String(currentPengajuanId) === String(parentId) && $('#modal-view').hasClass('active')) {
                        openPengajuanDetail(parentId);
                    }
                    if (res.vendor_held && $('#vp-panel').is(':visible')) vpLoad(true);
                    Swal.fire('Berhasil', res.message, 'success');
                } catch (err) {
                    Swal.fire('Gagal', err.responseJSON?.message || err.message || 'Item tidak dapat dihapus', 'error');
                } finally {
                    button.disabled = false;
                }
            }

            const vpMoney = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
            const vpEsc = v => $('<div>').text(v ?? '-').html();
            let vpRows = [];

            function vpError(e) {
                Swal.fire('Gagal', e.responseJSON?.message || e.message || 'Request gagal', 'error');
            }
            let vpPage = 1,
                vpBusy = false,
                vpMore = true,
                vpVersion = 0,
                vpRequest;

            function vpMoreButton(count, label) {
                return count > 2 ?
                    `<button type="button" class="btn btn-sm btn-link vp-more" aria-expanded="false" data-count="${count-2}" data-label="${label}">+ ${count-2} more ${label} ▾</button>` :
                    '';
            }
            $(document).on('click', '#vp-panel .vp-more', function() {
                const expanded = this.getAttribute('aria-expanded') === 'true';
                $(this).closest('td').children('.vp-sub').children('tbody').children('.vp-extra').prop('hidden',
                    expanded);
                this.setAttribute('aria-expanded', String(!expanded));
                this.textContent = expanded ? `+ ${this.dataset.count} more ${this.dataset.label} ▾` : 'Show less ▴';
            });

            function vpLoad(reset = true) {
                if (reset) {
                    vpVersion++;
                    if (vpRequest) vpRequest.abort();
                    vpPage = 1;
                    vpBusy = false;
                    vpMore = true;
                    vpRows = [];
                    $('#vp-body').empty();
                    $('#vp-outstanding').text('Sisa On Track : —');
                    $('#vp-scroll').scrollTop(0);
                }
                if (vpBusy || !vpMore) return;
                vpBusy = true;
                const version = vpVersion;
                $('#vp-loading').text('Loading...');
                return vpRequest = $.get('/pengajuan/vendor-list', {
                    pengajuan_id: $('#vp-filter').val(),
                    page: vpPage
                }).done((rows, _, xhr) => {
                    if (version !== vpVersion) return;
                    const outstanding = xhr.getResponseHeader('X-Vendor-Outstanding');
                    if (outstanding !== null) $('#vp-outstanding').text('Sisa On Track : ' + vpMoney(outstanding));
                    vpMore = rows.length === 10;
                    const offset = vpRows.length;
                    vpRows = vpRows.concat(rows);
                    vpPage++;
                    $('#vp-body').append(rows.map((r, i) => {
                        const ps = r.payments.length ? r.payments : [{}];
                        const items = r.items?.length ? r.items : [{}];
                        const itemRows = items.map((item, j) =>
                            `<tr ${j>=2?'class="vp-extra" hidden':''}><td style="width:32%">${vpEsc(item.supplier)}</td><td style="width:40%">${vpEsc(item.description)}</td><td class="vp-money" style="width:28%">${item.amount==null?'-':vpMoney(item.amount)}</td></tr>`
                        ).join('');
                        const paymentRows = ps.map((p, j) =>
                            `<tr ${j>=2?'class="vp-extra" hidden':''}><td style="width:40%"><div class="vp-muted">${vpEsc(p.payment_type)}</div>${p.amount==null?'-':p.status==='hold'?`<del>${vpMoney(p.amount)}</del>`:`<strong>${vpMoney(p.amount)}</strong>`}${p.id&&['posted','hold'].includes(p.status)&&!p.finance_pengajuan_id&&!p.finance_detail_id?` <button class="btn btn-sm btn-link vp-edit" data-id="${r.id}" data-payment="${p.id}">✎</button>`:''}</td><td style="width:25%">${vpEsc(p.note)}</td><td style="width:35%">${!p.id?'-':p.status==='hold'?'<span class="badge badge-warning">Hold</span>':p.finance_pengajuan_id?`<a target="_blank" rel="noopener" href="/pengajuan?finance_detail=${Number(p.finance_pengajuan_id)}">A-${Number(p.finance_pengajuan_id)} ↗</a><div class="vp-muted">${p.finance_status==='approved'?'Approved':'Submitted · '+vpEsc(p.finance_status||'Waiting Approval')}</div><div class="vp-muted">Date : ${vpEsc(p.finance_submission_date)}</div>`:'<span class="vp-muted">Not Submitted</span>'}</td></tr>`
                        ).join('');
                        return `<tr class="${(offset+i)%2?'vp-group-alt':'vp-group-base'}"><td><strong>#${r.id}</strong><div class="vp-muted">${vpEsc(r.type)}</div><div class="vp-muted">No. ${offset+i+1}</div><div class="vp-muted">Submission : ${vpEsc(r.submission_date)}</div></td><td><table class="vp-sub"><tbody>${itemRows}</tbody></table>${vpMoreButton(items.length,'item')}</td><td><table class="vp-sub"><tbody>${paymentRows}</tbody></table>${vpMoreButton(ps.length,'payment')}</td><td><div class="vp-muted">Total</div><strong>${vpMoney(r.total)}</strong><div class="vp-muted" style="margin-top:5px">Sisa · ${vpEsc(r.status)}</div><strong style="color:${r.remaining>0?'#c62828':r.status==='Lunas'?'#198754':'#a36b12'}">${vpMoney(r.remaining)}</strong>${r.status!=='Lunas'?`<div class="vp-muted">Belum approved</div><strong style="color:#c62828">${vpMoney(r.approval_remaining)}</strong>`:''}${r.status==='Lunas'?'<div><span class="vp-stamp">LUNAS</span></div>':''}<div class="vp-actions"><button class="btn btn-sm btn-outline-primary vp-detail" data-id="${r.id}">Detail</button>${r.remaining>0?`<button class="btn btn-sm btn-primary vp-pay" data-id="${r.id}">+ Payment</button>`:''}</div></td></tr>`;
                    }).join('') || (offset === 0 ? '<tr><td colspan="4">Belum ada pengajuan.</td></tr>' : ''));
                }).fail(e => {
                    if (version === vpVersion && e.statusText !== 'abort') vpError(e);
                }).always(() => {
                    if (version === vpVersion) {
                        vpBusy = false;
                        $('#vp-loading').text(vpMore ? 'Scroll untuk data berikutnya' : 'Semua data ditampilkan');
                    }
                });
            }
            const spkfSelected = new Map();

            const spkfBusy = new Set();
            let spkfItems = [],
                spkfChecks = new Set();
            const spkfKey = v => String(v.spk_id) + ':' + String(v.payment_id);
            const spkfEsc = v => String(v ?? '').replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            } [c]));
            // Interactive draft tooltip, restricted to SPK Finance preview rows.
            const spkfTip = $(
                '<div role="group" aria-label="Draft Payment SPK" style="display:none;position:fixed;z-index:2147481000;background:#fff;color:#172334;border:1px solid #cbd5e1;border-radius:8px;padding:10px 12px;box-shadow:0 5px 20px #0003;max-width:calc(100vw - 16px)"><div class="spkf-tip-no" style="font-weight:600;margin-bottom:6px"></div><a class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener noreferrer">View Draft Payment SPK</a></div>'
                ).appendTo(document.body);
            let spkfTipTimer, spkfTipRow;

            function spkfTipHide() {
                clearTimeout(spkfTipTimer);
                spkfTip.hide();
                spkfTipRow = null;
            }

            function spkfTipDelay() {
                clearTimeout(spkfTipTimer);
                spkfTipTimer = setTimeout(spkfTipHide, 300);
            }
            $(document).on('mouseenter focusin', 'tr[data-spkf-key]', function(e) {
                clearTimeout(spkfTipTimer);
                const v = spkfSelected.get(this.getAttribute('data-spkf-key'));
                if (!v || !v.draft_no) return spkfTipHide();
                spkfTipRow = this;
                spkfTip.find('.spkf-tip-no').text(v.draft_no);
                spkfTip.find('a').attr('href', '/spk/request-r?request=' + encodeURIComponent(v.draft_no));
                const r = this.getBoundingClientRect();
                spkfTip.show();
                const w = spkfTip.outerWidth(),
                    h = spkfTip.outerHeight();
                const x = e.type === 'mouseenter' && Number.isFinite(e.clientX) ? e.clientX : r.left;
                spkfTip.css({
                    left: Math.max(8, Math.min(x, window.innerWidth - w - 8)),
                    top: r.top >= h + 8 ? r.top - h - 4 : Math.min(r.bottom + 4, window.innerHeight - h - 8)
                });
            }).on('mouseleave focusout', 'tr[data-spkf-key]', spkfTipDelay);
            spkfTip.on('mouseenter focusin', () => clearTimeout(spkfTipTimer)).on('mouseleave focusout', spkfTipDelay);
            $(document).on('keydown', e => {
                if (e.key === 'Escape') spkfTipHide();
            });
            $(document).on('mousedown', e => {
                if (!$(e.target).closest(spkfTip).length && !$(e.target).closest('tr[data-spkf-key]').length)
                    spkfTipHide();
            });
            window.addEventListener('scroll', spkfTipHide, true);
            window.addEventListener('resize', spkfTipHide);

            function spkfInput(v) {
                if (v.pending) {
                    const pendingInput = `<input type="number" min="0" max="${Number(v.remaining)}" class="form-control form-control-sm spkf-pending-edit" data-key="${spkfEsc(spkfKey(v))}" value="${Number(v.payment_request_amount)}">`;
                    return pendingInput + '<div class="mt-1"><button type="button" class="btn btn-outline-danger btn-sm spkf-quick-recon" data-value="0">Hold / 0</button> <button type="button" class="btn btn-outline-primary btn-sm spkf-quick-recon" data-value="full">Full</button></div><small class="spkf-budget-status">'+(Number(v.payment_request_amount)===0?'HOLD':Number(v.payment_request_amount)<Number(v.remaining)?'ADJUSTMENT':'FULL REMAINING')+'</small>';
                }
                const raw = Number(v.payment_request_amount);
                const disabled = v.finance_followup>0 || spkfBusy.has(spkfKey(v));
                const status = v.recon_hold ? 'HOLD' : (Number(v.payment_request_amount)<Number(v.payment_amount) ? 'ADJUSTMENT' : 'FULL PAYMENT');
                return `<div style="min-width:125px"><input class="form-control form-control-sm spkf-adjust" data-key="${spkfEsc(spkfKey(v))}" value="${raw}" placeholder="${Number(v.payment_amount)}" list="spkf-options" ${disabled?'disabled':''} style="min-width:110px"><div style="display:flex;gap:4px;align-items:center;margin-top:4px;flex-wrap:wrap"><button type="button" class="btn btn-outline-danger btn-sm spkf-quick-recon" data-value="0" ${disabled?'disabled':''}>Hold / 0</button><button type="button" class="btn btn-outline-primary btn-sm spkf-quick-recon" data-value="full" ${disabled?'disabled':''}>Full</button><small class="spkf-budget-status" style="font-weight:600;color:${v.recon_hold?'#b91c1c':'#475569'}">${status}</small></div></div>`;
            }

            function spkfRender() {
                $('#spkf-body').html(spkfItems.map((v, i) =>
                    `<tr style="background:${v.recon_hold?'#ffe4e6':''}"><td><input type="checkbox" class="spkf-check" data-i="${i}" ${spkfChecks.has(spkfKey(v))?'checked':''} ${v.linked||spkfSelected.has(spkfKey(v))?'disabled':''}></td><td>${i+1}</td><td>${spkfEsc(v.no_po)}</td><td>${spkfEsc(v.date)}</td><td>${spkfEsc(v.supplier)}</td><td>Transfer</td><td><a href="/spk/views/${Number(v.spk_id)}" target="_blank" rel="noopener">${spkfEsc(v.spk_no)}</a></td><td>${spkfEsc(v.payment_note)}${v.linked?' (ALREADY ADDED)':''}</td><td>1</td><td>-</td><td>${vpMoney(v.payment_amount)}</td><td>${vpMoney(v.payment_amount)}</td><td>Urgent</td><td>${v.linked?`<a target="_blank" rel="noopener" href="/pengajuan?finance_detail=${Number(v.finance_pengajuan_id)}">FIN #${Number(v.finance_pengajuan_id)}</a>`:vpMoney(v.payment_request_amount)}</td><td>${vpMoney(Math.max(0,v.payment_amount-v.payment_request_amount-(v.finance_followup||0)-(v.finance_allocated||0)))}</td></tr>`
                    ).join(''));
                $('#spkf-total').text(vpMoney(spkfItems.filter(v => spkfChecks.has(spkfKey(v))).reduce((a, v) => a + Number(v
                    .payment_request_amount), 0)));
            }
            let spkfDraftRows = [],
                spkfListVersion = 0,
                spkfDetailVersion = 0;

            function spkfDrawerMode(active) {
                $('#fd-list,#fd-search').toggle(!active);
                $('#fd-drawer').css('width', active ? '90vw' : 'min(500px,100vw)');
                $('#spkf-drawer-panel').toggle(active);
                $('#spkf-open').text(active ? 'Refresh Peng. SPK' : 'View Peng. SPK');
                if (!active) ++spkfListVersion;
            }

            function spkfDraftRender() {
                const q = String($('#spkf-search').val() || '').toLowerCase();
                const rows = spkfDraftRows.filter(v => [v.request_no, v.production_code, v.made_by, v.status].join(' ')
                    .toLowerCase().includes(q));
                const head = ['No', 'Draft No', 'Type', 'Made By', 'Request Date', 'Need Date'].map(h =>
                    `<th style="position:sticky;top:0;z-index:1;background:#2c3e50 !important;color:#fff !important;white-space:nowrap;border-bottom:2px solid #94a3b8">${h}</th>`
                    ).join('');
                $('#spkf-list').html(
                    `<table class="table table-sm table-striped table-hover" style="font-size:11px;white-space:nowrap;margin:0;width:100%;min-width:510px"><thead><tr>${head}</tr></thead><tbody>${rows.length?rows.map((v,i)=>`<tr><td>${i+1}</td><td><button type="button" class="btn btn-link p-0 spkf-detail" style="font-size:inherit;white-space:nowrap" data-id="${Number(v.id)}" data-no="${spkfEsc(v.request_no)}">${spkfEsc(v.request_no)}</button></td><td><span class="badge badge-primary">${spkfEsc(v.production_code)}</span></td><td>${spkfEsc(v.made_by||'-')}</td><td>${spkfEsc(v.request_date||'-')}</td><td>${spkfEsc(v.need_date||'-')}</td></tr>`).join(''):'<tr><td colspan="6" class="text-muted text-center p-3">Tidak ada draft SPK.</td></tr>'}</tbody></table>`
                    );
            }
            $(document).on('click', '#spkf-open', async function() {
                pendingMode = false;
                spkfDrawerMode(true);
                const version = ++spkfListVersion;
                $('#spkf-search').val('').prop('disabled', true);
                $('#spkf-list').html(
                    '<div class="p-3 text-center" role="status"><span class="spinner-border spinner-border-sm text-primary"></span> Memuat daftar Draft Payment SPK...</div>'
                    );
                try {
                    const rows = await $.get('/pengajuan/spk-drafts');
                    if (version !== spkfListVersion) return;
                    spkfDraftRows = rows;
                    spkfDraftRender();
                } catch (e) {
                    if (version === spkfListVersion) $('#spkf-list').html(
                        '<div class="text-danger p-2">Gagal memuat daftar. Klik Refresh Peng. SPK untuk mencoba lagi.</div>'
                        );
                } finally {
                    if (version === spkfListVersion) $('#spkf-search').prop('disabled', false);
                }
            });
            let pendingRows = [],
                pendingMode = false;

            function pendingRender() {
                const q = String($('#spkf-search').val() || '').toLowerCase();
                const rows = pendingRows.filter(v => [v.draft_no, v.supplier, v.no_po, v.spk_no].join(' ').toLowerCase()
                    .includes(q));
                $('#spkf-list').html(
                    `<table class="table table-sm table-bordered" style="font-size:12px;white-space:nowrap"><thead><tr>${['<input type="checkbox" id="spkf-pending-all">','No','Draft No','PO','Supplier','SPK','Keterangan','Amount','Status','Recon Fin','Sisa','Pengajuan'].map(h=>`<th style="position:sticky;top:0;background:#2c3e50!important;color:white!important">${h}</th>`).join('')}</tr></thead><tbody>${rows.map((v,i)=>`<tr style="background:${v.recon_hold?'#ffe4e6':'#fff4ce'}"><td><input type="checkbox" class="spkf-pending-check" data-i="${pendingRows.indexOf(v)}" ${v.linked||spkfSelected.has(spkfKey(v))?'disabled':''}></td><td>${i+1}</td><td>${spkfEsc(v.draft_no)}</td><td>${spkfEsc(v.no_po)}</td><td>${spkfEsc(v.supplier)}</td><td>${spkfEsc(v.spk_no)}</td><td>${spkfEsc(v.payment_note)}</td><td>${vpMoney(v.payment_amount)}</td><td>${v.recon_hold?'HOLD':'Partial'}</td><td>${vpMoney(v.recon)}</td><td>${vpMoney(v.remaining)}</td><td>${v.linked?'ALREADY ADDED':vpMoney(v.remaining)}</td></tr>`).join('')}</tbody></table><button type="button" id="spkf-pending-add" class="btn btn-primary btn-sm">Add to List Pengajuan Finance</button>`
                    );
            }
            $(document).on('click', '#spkf-tab-pending', async function() {
                pendingMode = true;
                const version = ++spkfListVersion;
                $('#spkf-list').text('Memuat data Pending / Partial...');
                try {
                    const r = await $.get('/pengajuan/spk-drafts', {
                        pending: 1
                    });
                    if (version !== spkfListVersion) return;
                    pendingRows = r;
                    pendingRender();
                } catch (e) {
                    if (version === spkfListVersion) $('#spkf-list').text('Gagal memuat data Pending / Partial.');
                }
            });
            $(document).on('click', '#spkf-tab-draft', () => $('#spkf-open').trigger('click'));
            $(document).on('change', '#spkf-pending-all', function() {
                $('.spkf-pending-check:not(:disabled)').prop('checked', this.checked);
            });
            $(document).on('click', '#spkf-pending-add', function() {
                const chosen = [];
                let invalid = false;
                $('.spkf-pending-check:checked:not(:disabled)').each(function() {
                    const v = pendingRows[Number(this.dataset.i)],
                        a = Number(v.remaining);
                    if (!Number.isFinite(a) || a < 0 || a > v.remaining) {
                        invalid = true;
                        return;
                    }
                    chosen.push({
                        ...v,
                        pending: true,
                        original_recon: Number(v.recon),
                        original_hold: !!v.recon_hold,
                        payment_request_amount: a,
                        type_biaya: 'PEMBELIAN UN FINISHED'
                    });
                });
                if (invalid) return Swal.fire('Nominal tidak valid', '', 'warning');
                chosen.forEach(v => spkfSelected.set(spkfKey(v), v));
                fdPreview();
                pendingRender();
            });
            $(document).on('input', '#spkf-search', () => pendingMode ? pendingRender() : spkfDraftRender());
            $(document).on('click', '#spkf-back,#fd-close,#fd-done,#fd-open', () => spkfDrawerMode(false));
            $(document).on('click', '.spkf-detail', async function() {
                const id = Number(this.dataset.id),
                    version = ++spkfDetailVersion;
                spkfItems = [];
                spkfChecks = new Set();
                $('#spkf-all').prop('checked', false).prop('disabled', true);
                spkfRender();
                $('#spkf-title').text(this.dataset.no || '');
                $('#spkf-add').prop('disabled', true);
                $('#spkf-loading-text').text('Memuat data pengajuan SPK...');
                $('#spkf-loading').show();
                $('#spkf-modal').appendTo(document.body).show();
                try {
                    const r = await $.get('/pengajuan/spk-drafts/' + id);
                    if (version !== spkfDetailVersion) return;
                    spkfItems = r.items.map(v => ({
                        ...v,
                        draft_id: id,
                        draft_no: r.request_no,
                        date: r.request_date ? String(r.request_date).slice(0, 10) : '',
                        type_biaya: 'PEMBELIAN UN FINISHED'
                    }));
                    $('#spkf-title').text(r.request_no);
                    spkfRender();
                    $('#spkf-all,#spkf-add').prop('disabled', false);
                    $('#spkf-loading').hide();
                } catch (e) {
                    if (version === spkfDetailVersion) {
                        $('#spkf-loading').hide();
                        $('#spkf-body').html(
                            '<tr><td colspan="15" class="text-danger text-center">Gagal memuat detail. Tutup modal dan coba lagi.</td></tr>'
                            );
                    }
                }
            });
            $(document).on('click', '#spkf-close', () => {
                ++spkfDetailVersion;
                $('#spkf-modal').hide();
            });
            $(document).on('change', '.spkf-check', function() {
                const v = spkfItems[Number(this.dataset.i)];
                if (this.checked) spkfChecks.add(spkfKey(v));
                else spkfChecks.delete(spkfKey(v));
                spkfRender();
            });
            $(document).on('change', '#spkf-all', function() {
                spkfChecks = new Set(this.checked ? spkfItems.filter(v => !v.linked && !spkfSelected.has(spkfKey(v)))
                    .map(spkfKey) : []);
                spkfRender();
            });
            $(document).on('click', '#spkf-add', function() {
                if (spkfBusy.size) return;
                spkfItems.filter(v => !v.linked && spkfChecks.has(spkfKey(v))).forEach(v => {
                    if (!spkfSelected.has(spkfKey(v))) spkfSelected.set(spkfKey(v), {
                        ...v,
                        original_recon: Number(v.payment_request_amount),
                        original_hold: !!v.recon_hold
                    });
                });
                fdPreview();
                $('#spkf-modal').hide();
            });
            $(document).on('click', '.spkf-remove', async function() {
                spkfTipHide();
                const key=$(this).closest('tr').attr('data-spkf-key'), v=spkfSelected.get(key);
                if(!v)return;
                if(financeDraftId){const a=await Swal.fire({title:'Hold Payment SPK ini?',text:'Perubahan diterapkan saat Simpan Draft.',icon:'warning',showCancelButton:true,confirmButtonText:'Ya, Hold Payment'});if(!a.isConfirmed)return;financeDraftRemoved.push({...v,payment_request_amount:0});}
                spkfSelected.delete(key); fdPreview();
            });
            // Single source of truth for manual input and quick budgeting buttons.
            function spkfApplyBudget(input, requested, normalize = true) {
                const row = $(input).closest('tr');
                const v = spkfSelected.get(row.attr('data-spkf-key'));
                if (!v || input.disabled) return false;
                const max = Number(v.pending ? v.remaining : v.payment_amount);
                const amount = Number(requested);
                if (!Number.isFinite(max) || max < 0 || !Number.isFinite(amount) || amount < 0 || amount > max) return false;
                v.payment_request_amount = amount;
                v.recon_hold = amount === 0;
                if (!v.pending) v.adjustment = amount;
                if (normalize) input.value = String(amount);
                row.css('background', v.recon_hold ? '#ffe4e6' : '#eaf5ff');
                row.find('.spkf-budget-total').text(vpMoney(amount));
                row.find('.spkf-budget-status').text(v.recon_hold ? 'HOLD' : amount < max ? 'ADJUSTMENT' : v.pending ? 'FULL REMAINING' : 'FULL PAYMENT').css('color', v.recon_hold ? '#b91c1c' : '#475569');
                financeSync();
                return true;
            }
            $(document).on('mousedown', '.spkf-quick-recon', function(e) { e.preventDefault(); });
            $(document).on('click', '.spkf-quick-recon', function(e) {
                e.preventDefault();
                const row = $(this).closest('tr');
                const input = row.find('.spkf-adjust, .spkf-pending-edit').get(0);
                const v = spkfSelected.get(row.attr('data-spkf-key'));
                if (!v || !input) return;
                if (!spkfApplyBudget(input, this.dataset.value === 'full' ? Number(v.pending ? v.remaining : v.payment_amount) : 0)) {
                    Swal.fire('Nominal tidak valid', '', 'warning');
                }
            });
            $(document).on('keydown', '.spkf-adjust, .spkf-pending-edit', function(e) {
                if (e.key === 'Enter') { e.preventDefault(); this.blur(); }
            });
            $(document).on('input change', '.spkf-adjust, .spkf-pending-edit', function(e) {
                const v = spkfSelected.get($(this).closest('tr').attr('data-spkf-key'));
                if (!v) return;
                let raw = this.value.trim();
                if (raw === '' && e.type === 'input') return;
                if (/^hold(?:\s*\/\s*0)?$/i.test(raw)) raw = '0';
                const amount = raw === '' ? Number(v.payment_request_amount) : Number(raw.replace(',', '.'));
                if (!spkfApplyBudget(this, amount, e.type !== 'input') && e.type === 'change') {
                    this.value = String(v.payment_request_amount);
                    Swal.fire('Nominal tidak valid', '', 'warning');
                }
            });

            let financeDraftId=null, financeDraftVersion=null, financeDraftRemoved=[];
            const financeDraftState=()=>({excel:excelDetails,meta:excelMeta,approval:excelApproval,spk:[...spkfSelected.values()],vendor:[...fdSelected.entries()],edits:[...fdEdits.entries()],removed:financeDraftRemoved,note:$('[name="keterangan"]').val()});
            function financeDraftRestore(s){
                excelDetails=s.excel||[]; excelMeta=s.meta||{}; excelApproval=s.approval||{};
                spkfSelected.clear(); (s.spk||[]).forEach(v=>spkfSelected.set(spkfKey(v),v));
                fdSelected.clear(); (s.vendor||[]).forEach(([k,v])=>fdSelected.set(Number(k),v));
                fdEdits.clear(); (s.edits||[]).forEach(([k,v])=>fdEdits.set(Number(k),v));
                spkfSelected.forEach(v => { v.recon_hold = Number(v.payment_request_amount) === 0; });
                financeDraftRemoved=[]; $('[name="keterangan"]').val(s.note||''); fdPreview();
            }
            $(document).on('change','[name="type_pengajuan"]',function(){ $('#finance-draft-save').toggle(this.value==='Finance'); });
            $(document).on('click','#finance-draft-save',async function(){
                if(spkfBusy.size) return;
                const btn=$(this); btn.prop('disabled',true); $('#btn-submit').prop('disabled',true);
                try { const r=await $.ajax({url:'/pengajuan/finance-drafts/save',method:'POST',contentType:'application/json',headers:{'X-CSRF-TOKEN':$('meta[name="csrf-token"]').attr('content')},data:JSON.stringify({id:financeDraftId,version:financeDraftVersion,state:financeDraftState()})}); financeDraftId=r.id; financeDraftVersion=r.version; financeDraftRestore(r.state); Swal.fire('Draft tersimpan','DR-FIN-'+r.id,'success'); }
                catch(e){Swal.fire('Gagal',e.responseJSON?.message||'Server error','error');} finally{btn.prop('disabled',false);$('#btn-submit').prop('disabled',false);}
            });
            // Restore Finance explicitly, even when delegated change handlers do not run.
            function financeDraftOpen(d) {
                const state = typeof d.data === 'string' ? JSON.parse(d.data) : d.data;
                if (!state || !Array.isArray(state.spk) || !Array.isArray(state.excel)) {
                    throw new Error('Data Finance Draft tidak lengkap.');
                }
                $('#btn-add').trigger('click');
                const form = $('#form-pengajuan');
                const type = form.find('[name="type_pengajuan"]');
                type.prop('disabled', false).val('Finance');
                type.trigger('change');
                $('#modal-pengajuan').addClass('active').removeClass('director-active pr-active');
                $('#director-section,#nw-pr-type-wrap,#nw-pr-info-slot,#nw-pr-section,#nw-proposal-wrap,#nw-proposal-preview').hide();
                $('#director-section :input,#nw-pr-section :input').prop('disabled', true);
                $('#nw-pr-type').prop('disabled', true).prop('required', false);
                $('#divisi-section').insertBefore('#camera-section');
                $('#keterangan-section').appendTo('#normal-keterangan-slot');
                $('#normal-information-card,#finance-section,#excel-preview,#finance-draft-save,#btn-submit').show();
                $('#divisi-section,#no-spk-section,#camera-section,#keterangan-section,#urgent-section,#preview-container,#nw-local-save').hide();
                financeDraftId = d.id;
                financeDraftVersion = d.version;
                financeDraftRestore(state);
                $('#approval_json').val(JSON.stringify(excelApproval));
                $('#excel-preview').show();
            }
            $(document).on('click','#finance-draft-list',async function(){
                try{const rows=await $.get('/pengajuan/finance-drafts'); const options=Object.fromEntries(rows.map(r=>[r.id,'DR-FIN-'+r.id+' | '+r.status+' | '+vpMoney(r.total_budget)])); if(!rows.length)return Swal.fire('Belum ada draft'); const a=await Swal.fire({title:'Finance Draft',input:'select',inputOptions:options,showCancelButton:true}); if(!a.isConfirmed)return; const d=await $.get('/pengajuan/finance-drafts/'+Number(a.value)); financeDraftOpen(d);}
                catch(e){console.error('Finance draft open:',e);Swal.fire('Gagal membuka draft',e.responseJSON?.message||e.message||'Server error','error');}
            });
            $(document).on('click','#btn-add',function(){financeDraftId=null;financeDraftVersion=null;financeDraftRemoved=[];});

            const fdSelected = new Map();
            let fdRows = [];
            const fdEdits = new Map();
            const financeFields = ['date', 'no_po', 'no_inv', 'type_biaya', 'no_telp', 'nama_barang', 'qty', 'harga_satuan'];

            function financeImageBadge(count) {
                count = Number(count || 0);
                return count > 0 ?
                    `<button type="button" class="finance-image-badge" title="${count} attachments" style="flex:none;border:0;border-radius:5px;background:#e5efff;color:#1765d5;padding:3px 6px;font-size:11px;cursor:pointer">&#128247; ${count}</button>` :
                    '';
            }

            function financeAttachmentHint(id, count) {
                const cell = $('#excel-table tbody tr[data-vendor-id="' + id + '"]').find('[data-field="nama_barang"]')
                    .parent();
                if (!cell.length) return;
                const hint = $('<span>').text(count > 0 ? 'Found ' + count + ' attachments' : 'No attachments found').css({
                    position: 'absolute',
                    right: 0,
                    bottom: '100%',
                    background: '#243447',
                    color: '#fff',
                    padding: '4px 8px',
                    borderRadius: '5px',
                    whiteSpace: 'nowrap',
                    fontSize: '11px',
                    zIndex: 5,
                    pointerEvents: 'none'
                }).appendTo(cell);
                setTimeout(() => hint.remove(), 3000);
            }
            $(document).on('click', '.fd-row .finance-image-badge', function(e) {
                e.stopPropagation();
                const v = fdSelected.get(Number($(this).closest('tr').attr('data-vendor-id')));
                if (v) window.open('/pengajuan/vendor-attachment-viewer/' + Number(v.source === 'kreditor' ? v.id : v
                        .pengajuan_id), '_blank',
                    'noopener');
            });

            const financeCostOptions = ['BIAYA PENGGUNAAN BAHAN BAKU', 'PEMBELIAN UN FINISHED'];
            const financeTextFields = ['no_po', 'no_inv', 'type_biaya', 'no_telp', 'nama_barang'];
            const financeUpper = value => String(value ?? '').toUpperCase();

            function financeCell(value, key, locked = false, count = 0) {
                if (financeTextFields.includes(key)) value = financeUpper(value);
                if (key === 'type_biaya') {
                    const custom = !!value && !financeCostOptions.includes(value);
                    const escaped = vpEsc(value);
                    return `<td><select class="form-control form-control-sm finance-cost-select" style="min-width:210px;text-transform:uppercase" aria-label="Type biaya"><option value="__custom" ${custom?'selected':''}>LAIN-LAIN (TYPING HERE)</option><option value="" ${!value?'selected':''}>PILIH TYPE BIAYA</option>${financeCostOptions.map(x=>`<option value="${x}" ${x===value?'selected':''}>${x}</option>`).join('')}</select><input class="finance-cell form-control form-control-sm mt-1" data-field="type_biaya" maxlength="255" value="${escaped}" placeholder="KETIK TYPE BIAYA" style="text-transform:uppercase;${custom?'':'display:none'}" aria-label="Type biaya aktual"></td>`;
                }
                const safe = String(value ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(
                    /"/g, '&quot;');
                return `<td><div style="display:flex;align-items:center;gap:4px;position:relative"><input class="finance-cell" data-field="${key}" ${locked?'readonly':''} ${['qty','harga_satuan'].includes(key)?'inputmode="numeric"':''} value="${safe}" style="width:100%;min-width:${key==='nama_barang'?180:90}px;border:1px solid transparent;background:transparent;padding:5px" title="${locked?'Nominal mengikuti Vendor Payment':'Klik untuk edit'}">${key==='nama_barang' ? financeImageBadge(count) : ''}</div></td>`;
            }

            function excelBudgetOriginal(d) {
                if (d.original_qty == null) d.original_qty = Number(d.qty || 0) || 1;
                if (d.original_harga_satuan == null) d.original_harga_satuan = Number(d.harga_satuan || 0);
                return Number(d.original_harga_satuan);
            }
            function excelBudgetStatus(d) {
                excelBudgetOriginal(d);
                return Number(d.qty)*Number(d.harga_satuan) === 0 ? 'HOLD' : Number(d.harga_satuan) !== excelBudgetOriginal(d) || Number(d.qty)!==Number(d.original_qty) ? 'ADJUSTMENT' : 'FULL PAYMENT';
            }
            function excelBudgetCell(d) {
                excelBudgetOriginal(d);
                return `<td><input class="finance-cell" data-field="harga_satuan" inputmode="numeric" value="${Number(d.harga_satuan)}" style="width:100%;min-width:110px"><div class="mt-1"><button type="button" class="btn btn-outline-danger btn-sm excel-budget-quick" data-value="0">Hold / 0</button> <button type="button" class="btn btn-outline-primary btn-sm excel-budget-quick" data-value="full">Full</button></div><small class="excel-budget-status">${excelBudgetStatus(d)}</small></td>`;
            }
            function excelApplyBudget(row, d, key, value) {
                excelBudgetOriginal(d);
                d[key] = value;
                d.total_harga = Number(d.qty || 0) * Number(d.harga_satuan || 0);
                const status = excelBudgetStatus(d);
                row.find('.finance-line-total').text(vpMoney(d.total_harga));
                row.find('.excel-budget-status').text(status);
                row.css('background', status === 'HOLD' ? '#ffe4e6' : '');
                financeSync();
            }
            $(document).on('mousedown', '.excel-budget-quick', function(e) { e.preventDefault(); });
            $(document).on('click', '.excel-budget-quick', function(e) {
                e.preventDefault();
                const row = $(this).closest('tr');
                const d = excelDetails[Number(row.attr('data-excel-index'))];
                if (!d) return;
                excelBudgetOriginal(d);
                const full = this.dataset.value === 'full';
                if (full) {
                    d.qty = Number(d.original_qty);
                    row.find('[data-field="qty"]').val(d.qty);
                }
                const value = full ? excelBudgetOriginal(d) : 0;
                row.find('[data-field="harga_satuan"]').val(value);
                excelApplyBudget(row, d, 'harga_satuan', value);
            });

            function fdPreview() {
                $('#excel-table thead').html(
                    '<tr><th>No.</th><th>Date</th><th>NO PO</th><th>NO INV / NO SPK</th><th>TYPE BIAYA</th><th>NO TELP</th><th>Nama Barang/Item/Jasa</th><th>QTY</th><th>Estimasi Harga Satuan</th><th>Total</th><th>Aksi</th></tr>'
                );
                let n = 0;
                excelDetails.forEach(d => { excelBudgetOriginal(d); d.total_harga = Number(d.qty || 0)*Number(d.harga_satuan || 0); });
                const rows = excelDetails.map((d, i) =>
                    `<tr data-excel-index="${i}" style="background:${excelBudgetStatus(d)==='HOLD'?'#ffe4e6':''}"><td>${++n}</td>${financeFields.map(k=>k==='harga_satuan'?excelBudgetCell(d):financeCell(d[k],k)).join('')}<td class="finance-line-total">${vpMoney(d.total_harga)}</td><td><button type="button" class="btn btn-sm btn-outline-danger finance-remove" data-index="${i}">×</button></td></tr>`
                );
                fdSelected.forEach((v, id) => {
                    const d = {
                        date: String(v.payment_date || '').slice(0, 10),
                        no_po: v.no_po ?? '',
                        no_inv: v.source === 'kreditor' ? (v.no_invoice_spk ?? '') : (v.no_invoice_spk ?? (
                            'Director #' + v.pengajuan_id)),
                        type_biaya: v.kategori ?? '',
                        no_telp: v.no_telp ?? '',
                        nama_barang: financeUpper([v.vendor_name, v.description ? `(${v.description})` : ''].filter(
                            Boolean).join(' ') || ('Director #' + v.pengajuan_id)).slice(0, 255),
                        ...fdEdits.get(id),
                        qty: 1,
                        harga_satuan: v.amount
                    };
                    rows.push(
                        `<tr class="fd-row" data-vendor-id="${id}" style="background:#eaf5ff"><td>${++n}</td>${financeFields.map(k=>financeCell(d[k],k,['qty','harga_satuan','no_telp'].includes(k),v.attachment_count)).join('')}<td>${vpMoney(v.amount)}</td><td><button type="button" class="btn btn-sm btn-outline-danger fd-remove" data-id="${id}">×</button></td></tr>`
                    );
                });
                spkfSelected.forEach((v, key) => {
                    rows.push(
                        `<tr data-spkf-key="${spkfEsc(key)}" style="background:${v.recon_hold?'#ffe4e6':'#eaf5ff'}"><td>${++n}</td>${financeCell(v.date,'date',true)}${financeCell(v.no_po,'no_po',true)}${financeCell(v.spk_no,'no_inv',true)}${financeCell(v.type_biaya,'type_biaya')}${financeCell('','no_telp',true)}<td><div style="display:flex;align-items:center;justify-content:space-between;gap:12px"><span style="min-width:0;overflow-wrap:anywhere">${spkfEsc(financeUpper(v.supplier))} (${spkfEsc(financeUpper(v.payment_note))})</span><a class="btn btn-outline-primary btn-sm" style="margin-left:auto;flex-shrink:0;white-space:nowrap" href="/spk/views/${Number(v.spk_id)}" target="_blank" rel="noopener noreferrer">VIEW SPK</a></div></td>${financeCell(1,'qty',true)}<td>${spkfInput(v)}</td><td class="spkf-budget-total">${vpMoney(v.payment_request_amount)}</td><td><button type="button" class="btn btn-sm btn-outline-danger spkf-remove">×</button></td></tr>`
                        );
                });
                $('#excel-table tbody').html(rows.join(''));
                financeSync();
            }

            function financeSync() {
                excelDetails.forEach((d, i) => {
                    d.no = i + 1;
                    d.total_harga = Number(d.qty || 0) * Number(d.harga_satuan || 0);
                    financeTextFields.forEach(k => {
                        if (d[k] != null) d[k] = financeUpper(d[k]);
                    });
                });
                excelMeta.grand_total = excelDetails.reduce((a,d)=>a+Number(d.total_harga||0),0);
                if (String(excelMeta.type_pembayaran||'').trim().toUpperCase()==='TRANSFER') excelMeta.transfer=excelMeta.grand_total;
                $('#details_json').val(JSON.stringify(excelDetails));
                $('#meta_json').val(JSON.stringify(excelMeta));
                const draftTotal = [...fdSelected.values()].reduce((a, v) => a + Number(v.amount), 0) + [...spkfSelected
                .values()].reduce((a, v) => a + Number(v.payment_request_amount), 0);
                $('#fd-total').text('Dipilih: ' + vpMoney(draftTotal));
                const held = [...spkfSelected.values()].filter(v => Number(v.payment_request_amount) === 0);
                const adjusted = [...spkfSelected.values()].filter(v => Number(v.payment_request_amount) > 0 && Number(v.payment_request_amount) < Number(v.pending ? v.remaining : v.payment_amount));
                $('#finance-combined-total').text('Hold: ' + held.length + ' SPK + ' + excelDetails.filter(d=>excelBudgetStatus(d)==='HOLD').length + ' Excel | Adjustment: ' + adjusted.length + ' SPK + ' + excelDetails.filter(d=>excelBudgetStatus(d)==='ADJUSTMENT').length + ' Excel | Grand Total: ' + vpMoney(excelDetails.reduce((a, d) => a + Number(d.total_harga || 0), 0) + draftTotal));
            }
            $(document).on('change', '.nw-file-btn input', function() {
                const label = $(this).closest('label');
                label.contents().filter(function() {
                    return this.nodeType === 3;
                }).remove();
                label.prepend(this.files.length ? this.files.length + ' file' : (this.hasAttribute('capture') ?
                    'Camera' : 'Browse'));
            });
            $(document).on('change', '#excel-table .finance-cost-select', function() {
                const input = $(this).closest('td').find('[data-field="type_biaya"]');
                const custom = this.value === '__custom';
                input.toggle(custom).val(custom ? '' : this.value).trigger('change');
                if (custom) input.trigger('focus');
            });
            $(document).on('input', '.finance-cell', function() {
                if (this.readOnly) return;
                if (['qty', 'harga_satuan'].includes(this.dataset.field)) {
                    const row = $(this).closest('tr[data-excel-index]');
                    const d = excelDetails[Number(row.attr('data-excel-index'))];
                    const value = Number(this.value);
                    if (d && this.value.trim() !== '' && Number.isSafeInteger(value) && value >= 0) excelApplyBudget(row, d, this.dataset.field, value);
                    return;
                }
                if (!financeTextFields.includes(this.dataset.field)) return;
                const start = this.selectionStart,
                    end = this.selectionEnd;
                this.value = financeUpper(this.value);
                if (start !== null) this.setSelectionRange(start, end);
                $(this).trigger('change');
            });
            $(document).on('change', '.finance-cell', function() {
                const row = $(this).closest('tr'),
                    k = this.dataset.field;
                if (this.readOnly) return;
                if (financeTextFields.includes(k)) this.value = financeUpper(this.value);
                if (row.is('[data-spkf-key]')) {
                    const v = spkfSelected.get(row.attr('data-spkf-key'));
                    if (v && k === 'type_biaya') v.type_biaya = this.value;
                    return;
                }
                if (row.is('[data-vendor-id]')) {
                    const id = Number(row.attr('data-vendor-id'));
                    fdEdits.set(id, {
                        ...fdEdits.get(id),
                        [k]: this.value
                    });
                    return;
                }
                const d = excelDetails[Number(row.attr('data-excel-index'))];
                if (!d) return;
                if (['qty', 'harga_satuan'].includes(k)) {
                    const value = Number(this.value);
                    if (!Number.isSafeInteger(value) || value < 0) {
                        this.value = d[k];
                        return;
                    }
                    excelApplyBudget(row, d, k, value);
                    return;
                } else d[k] = this.value;
                financeSync();
            });
            $(document).on('click', '.finance-remove', function() {
                const i = Number(this.dataset.index);
                const d = excelDetails[i];
                if (!d) return;
                excelMeta.grand_total = Number(excelMeta.grand_total || 0) - Number(d.total_harga || 0);
                excelDetails.splice(i, 1);
                fdPreview();
            });

            function fdRender() {
                const q = String($('#fd-search').val() || '').toLowerCase();
                $('#fd-list').html(fdRows.filter(v => [v.pengajuan_id, v.vendor_name, v.amount, v.description, v.note].join(' ')
                    .toLowerCase().includes(q)).map(v =>
                    `<div style="border:1px solid #dbe4ef;border-radius:8px;padding:12px;margin-bottom:8px"><label><input type="checkbox" class="fd-check" data-id="${v.id}" ${fdSelected.has(v.id)?'checked':''} ${v.status==='hold'?'disabled':''}> ${v.source==='kreditor'?'Kreditor · ':''}${vpEsc(({payment_request:'Payment Req',purchase_request:'Purchase Req',reimbursement:'Reimbursement',photo_request:'Photo Request'})[v.request_type] || ({nota:'Payment Req',purchase_request:'Purchase Req',reimbursement:'Reimbursement',lembur:'Pengajuan Lembur',kontrabon:'Kontrabon'})[v.source_type] || v.type_pengajuan || 'Director')} #${v.pengajuan_id} — ${vpEsc(v.vendor_name)}</label><br><b>${vpMoney(v.amount)}</b> · ${vpEsc(v.payment_type)} · ${vpEsc(v.status)}<br><div style="white-space:pre-wrap;overflow-wrap:anywhere">${vpEsc(v.description)}</div>${vpEsc(v.note)} ${Number(v.attachment_count||0)>0?`<a href="/pengajuan/vendor-attachment-viewer/${Number(v.source==='kreditor'?v.id:v.pengajuan_id)}" target="_blank" rel="noopener">📎 ${Number(v.attachment_count)} IMAGE</a>`:''}<br><button type="button" class="btn btn-sm btn-outline-warning fd-hold" data-id="${v.id}">${v.status==='hold'?'Release':'Hold'}</button></div>`
                ).join('') || 'Tidak ada draft');
                fdPreview();
            }

            function fdLoad() {
                return $.get('/pengajuan/vendor-drafts').done(rows => {
                    fdRows = rows;
                    fdSelected.forEach((v, id) => {
                        const fresh = rows.find(r => r.id == id && r.status === 'posted');
                        if (fresh) fdSelected.set(id, fresh);
                        else fdSelected.delete(id);
                    });
                    fdRender();
                }).fail(vpError);
            }
            $(document).on('click', '#fd-open', () => {
                $('#fd-drawer').css('display', 'flex');
                fdLoad();
            });
            $(document).on('click', '#fd-close,#fd-done', () => $('#fd-drawer').hide());
            $(document).on('input', '#fd-search', fdRender);
            $(document).on('change', '.fd-check', function() {
                const id = Number($(this).data('id'));
                const v = fdRows.find(v => Number(v.id) === id);
                if (this.checked && v) fdSelected.set(id, v);
                else fdSelected.delete(id);
                fdPreview();
                if (this.checked && v) financeAttachmentHint(id, Number(v.attachment_count || 0));
            });
            $(document).on('click', '.fd-remove', function() {
                fdSelected.delete(Number($(this).data('id')));
                fdRender();
            });
            $(document).on('click', '.fd-hold', async function() {
                const v = fdRows.find(r => r.id == $(this).data('id'));
                const hold = v.status !== 'hold';
                const confirm = await Swal.fire({
                    title: hold ? 'Hold payment?' : 'Release payment?',
                    text: 'Pastikan pembayaran belum benar-benar ditransfer atau sudah direkonsiliasi.',
                    showCancelButton: true,
                    icon: 'warning'
                });
                if (!confirm.isConfirmed) return;
                $.post((Number(v.id) < 0 ? '/kreditor/mutasi/' + Math.abs(v.id) + '/hold' :
                    '/pengajuan/vendor-hold/' + v.id), {
                    hold: hold ? 1 : 0,
                    confirmed: 1,
                    _token: $('meta[name="csrf-token"]').attr('content')
                }).done(() => {
                    fdLoad();
                    if ($('#vp-panel').is(':visible')) vpLoad();
                }).fail(vpError);
            });
            $(function() {
                const params = new URLSearchParams(location.search);
                if (params.get('tab') === 'vendor-payment') $('#vp-tab').trigger('click');
                const id = params.get('finance_detail');
                if (!params.get('ref') && !params.get('pengajuan_id') && id && /^\d+$/.test(id)) openPengajuanDetail(
                    id);
            });
            $(document).on('click', '#vp-tab', () => {
                $('#vp-original').hide();
                $('#vp-panel').show();
                $('#vp-tab').addClass('btn-primary').removeClass('btn-outline-primary');
                $('#vp-main').removeClass('btn-primary').addClass('btn-outline-primary');
                vpLoad();
            });
            $(document).on('click', '#vp-main', () => {
                $('#vp-panel').hide();
                $('#vp-original').show();
                $('#vp-main').addClass('btn-primary').removeClass('btn-outline-primary');
                $('#vp-tab').removeClass('btn-primary').addClass('btn-outline-primary');
            });
            $(document).on('click', '#vp-refresh', () => vpLoad(true));
            $('#vp-scroll').on('scroll', function() {
                if (this.scrollTop + this.clientHeight >= this.scrollHeight - 100) vpLoad(false);
            });
            $(document).on('click', '.vp-detail', function() {
                openPengajuanDetail($(this).data('id'));
            });
            $(document).on('click', '.vp-queue', async function() {
                const id = $(this).data('id');
                this.disabled = true;
                try {
                    await $.post('/pengajuan/vendor-queue/' + id, {
                        _token: $('meta[name="csrf-token"]').attr('content')
                    });
                    $('.director-pay-col[data-pay-id="' + id + '"]').html(
                        '<span style="color:#198754;font-weight:bold">&#10003; Sudah</span>');
                    openPengajuanDetail(id);
                    Swal.fire('Berhasil', 'Masuk Payment List', 'success');
                } catch (e) {
                    vpError(e);
                } finally {
                    this.disabled = false;
                }
            });
            $(document).on('click', '.vp-pay,.vp-edit', async function() {
                const original = vpRows.find(x => x.id == $(this).data('id'));
                if (!original) return;
                const payment = original.payments.find(p => p.id == $(this).data('payment'));
                const r = {
                    ...original,
                    remaining: Number(original.remaining) + Number(payment?.status === 'posted' ? payment
                        .amount : 0)
                };
                const result = await Swal.fire({
                    title: (payment ? 'Edit Payment #' : 'Add Payment #') + r.id,
                    html: `<div style="text-align:left">Total: ${vpMoney(r.total)}<br>Paid: ${vpMoney(r.paid)}<br>Sisa: ${vpMoney(r.remaining)}<br><label>Tanggal</label><input id="vp-date" type="date" class="form-control" value="${new Date(Date.now()-new Date().getTimezoneOffset()*60000).toISOString().slice(0,10)}"><label>Jenis</label><div class="form-control">${vpEsc(payment?.payment_type || r.next_payment_label)}</div><label>Nominal (Rp)</label><input id="vp-amount" class="form-control" inputmode="decimal"><div style="margin:8px 0">${[25, 50, 75].map(n => `<button type="button" class="btn btn-sm btn-outline-secondary vp-preset" data-amount="${Math.min(r.remaining, Math.round(r.total * n) / 100)}">${n}%</button>`).join(' ')} <button type="button" class="btn btn-sm btn-outline-secondary vp-preset" data-amount="${r.remaining}">Bayar Sisa</button></div><label>Keterangan</label><textarea id="vp-note" class="form-control"></textarea></div>`,
                    showCancelButton: true,
                    confirmButtonText: 'Save Payment',
                    didOpen: () => {
                        if (payment) {
                            $('#vp-date').val(String(payment.payment_date || '').slice(0, 10));
                            $('#vp-amount').val(payment.amount);
                            $('#vp-note').val(payment.note);
                        }
                    },
                    preConfirm: () => {
                        const amount = Number($('#vp-amount').val());
                        if (!$('#vp-date').val() || !Number.isFinite(amount) || amount <= 0 || amount >
                            r.remaining) {
                            Swal.showValidationMessage('Tanggal dan nominal valid diperlukan');
                            return false;
                        }
                        return {
                            amount,
                            payment_date: $('#vp-date').val(),
                            note: $('#vp-note').val()
                        };
                    }
                });
                if (!result.isConfirmed) return;
                try {
                    await $.post('/pengajuan/vendor-pay/' + r.id, {
                        ...result.value,
                        ...(payment ? {
                            payment_id: payment.id
                        } : {}),
                        _token: $('meta[name="csrf-token"]').attr('content')
                    });
                    vpLoad();
                    Swal.fire('Berhasil', 'Payment tersimpan', 'success');
                } catch (e) {
                    vpError(e);
                }
            });
            $(document).on('click', '.vp-preset', function() {
                $('#vp-amount').val($(this).data('amount'));
            });
            // Existing Finance: isolated drawer, does not touch create converter state.
            let feParent = null,
                feRows = [],
                feSelected = new Set(),
                feCosts = new Map(),
                feBusy = false;
            const feDrawer = () => $('#fe-drawer');
            const feSpkAllowed = {{ in_array((int) auth()->id(), [215, 211, 134], true) ? 'true' : 'false' }};
            const feSpk = new Map();
            let feSpkVersion = 0;

            function feSpkRender() {
                $('#fe-spk-selected').html([...feSpk.entries()].map(([k, v]) =>
                    `<div class="border p-2 mb-2" data-spk-key="${vpEsc(k)}"><b>${vpEsc(v.spk_no)} — ${vpEsc(v.supplier)}</b><br>Max: ${vpMoney(v.max)}<input class="form-control fe-spk-amount" type="number" min="0" max="${v.max}" value="${v.amount}">${feCostControl(v.type_biaya)}<button type="button" class="btn btn-outline-danger btn-sm fe-spk-remove">Hapus</button></div>`
                    ).join(''));
            }
            let feSpkView = {
                rows: [],
                mode: 'drafts',
                draft: null
            };

            function feSpkTable(headers, body) {
                return `<table class="table table-sm table-bordered table-hover" style="font-size:12px;white-space:nowrap"><thead><tr>${headers.map(h=>`<th style="position:sticky;top:0;background:#2c3e50!important;color:white!important">${h}</th>`).join('')}</tr></thead><tbody>${body||`<tr><td colspan="${headers.length}" class="text-center text-muted">Tidak ada data.</td></tr>`}</tbody></table>`;
            }

            function feSpkBrowse() {
                const {
                    rows,
                    mode,
                    draft
                } = feSpkView, q = String($('#fe-spk-search').val() || '').toLowerCase();
                const filtered = rows.filter(v => [v.request_no, v.production_code, v.made_by, v.draft_no, v.supplier, v.no_po,
                    v.spk_no
                ].join(' ').toLowerCase().includes(q));
                if (mode === 'drafts') {
                    $('#fe-spk-list').html(feSpkTable(['No', 'Draft No', 'Type', 'Made By', 'Request Date', 'Need Date'],
                        filtered.map((v, i) =>
                            `<tr><td>${i+1}</td><td><button type="button" class="btn btn-link p-0 fe-spk-detail" data-id="${Number(v.id)}">${vpEsc(v.request_no)}</button></td><td>${vpEsc(v.production_code)}</td><td>${vpEsc(v.made_by||'-')}</td><td>${vpEsc(v.request_date||'-')}</td><td>${vpEsc(v.need_date||'-')}</td></tr>`
                            ).join('')));
                    return;
                }
                const pending = mode === 'pending';
                $('#fe-spk-list').html((pending ? '' :
                        '<button type="button" class="btn btn-outline-secondary btn-sm mb-2" id="fe-spk-back">← Kembali ke Draft</button>'
                        ) + feSpkTable(['<input type="checkbox" id="fe-spk-all">', 'No', 'Draft No', 'PO', 'Supplier',
                        'SPK', 'Keterangan', 'Amount', 'Status', 'Recon Fin', 'Sisa'
                    ], filtered.map((v, i) => {
                        const key = String(v.spk_id) + ':' + String(v.payment_id),
                            max = Number(pending ? v.remaining : v.payment_amount),
                            disabled = v.linked || feSpk.has(key) || !Number.isFinite(max) || max <= 0 || (!
                                pending && Number(v.finance_followup || 0) > 0);
                        return `<tr style="background:${v.recon_hold?'#ffe4e6':''}"><td><input type="checkbox" class="fe-spk-check" data-i="${rows.indexOf(v)}" ${disabled?'disabled':''}></td><td>${i+1}</td><td>${vpEsc(v.draft_no||draft||'-')}</td><td>${vpEsc(v.no_po||'-')}</td><td>${vpEsc(v.supplier||'-')}</td><td><a href="/spk/views/${Number(v.spk_id)}" target="_blank" rel="noopener">${vpEsc(v.spk_no)}</a></td><td>${vpEsc(v.payment_note||'-')}</td><td>${vpMoney(v.payment_amount)}</td><td>${v.linked?'ALREADY ADDED':v.recon_hold?'HOLD':pending?'Partial':'Draft'}</td><td>${vpMoney(pending?v.recon:v.payment_request_amount)}</td><td>${vpMoney(pending?max:Math.max(0,max-Number(v.payment_request_amount||0)))}</td></tr>`;
                    }).join('')) +
                    '<button type="button" id="fe-spk-add-checked" class="btn btn-primary btn-sm">Add to List Pengajuan Finance</button>'
                    );
            }
            $(document).on('input', '#fe-spk-search', feSpkBrowse);
            $(document).on('change', '#fe-spk-all', function() {
                $('.fe-spk-check:not(:disabled)').prop('checked', this.checked);
            });
            $(document).on('click', '#fe-spk-add-checked', function() {
                const {
                    rows,
                    mode,
                    draft
                } = feSpkView, pending = mode === 'pending';
                $('.fe-spk-check:checked:not(:disabled)').each(function() {
                    const v = rows[Number(this.dataset.i)],
                        key = String(v.spk_id) + ':' + String(v.payment_id),
                        max = Number(pending ? v.remaining : v.payment_amount);
                    if (feSpk.has(key)) return;
                    feSpk.set(key, {
                        draft_id: Number(pending ? v.draft_id : draft),
                        spk_id: Number(v.spk_id),
                        payment_id: String(v.payment_id),
                        spk_no: v.spk_no,
                        supplier: v.supplier,
                        pending,
                        original_recon: Number(pending ? v.recon : v.payment_request_amount),
                        original_hold: !!v.recon_hold,
                        original_remaining: pending ? max : null,
                        max,
                        amount: pending ? max : Number(v.payment_request_amount),
                        type_biaya: 'PEMBELIAN UN FINISHED'
                    });
                });
                feSpkRender();
                feSpkBrowse();
            });
            $(document).on('click', '#fe-spk-back', () => $('#fe-spk-drafts').trigger('click'));
            $(document).on('click', '.fe-spk-detail', async function() {
                const id = Number(this.dataset.id),
                    version = ++feSpkVersion;
                $('#fe-spk-list').text('Memuat detail...');
                try {
                    const r = await $.get('/pengajuan/spk-drafts/' + id);
                    if (version !== feSpkVersion) return;
                    feSpkView = {
                        rows: r.items,
                        mode: 'detail',
                        draft: id
                    };
                    $('#fe-spk-search').val('');
                    feSpkBrowse();
                } catch (e) {
                    if (version === feSpkVersion) $('#fe-spk-list').text(
                        'Gagal memuat detail. Pilih Draft NW / NWS untuk mencoba lagi.');
                }
            });
            $(document).on('click', '#fe-spk-drafts,#fe-spk-pending', async function() {
                const pending = this.id === 'fe-spk-pending',
                    version = ++feSpkVersion;
                $('#fe-spk-search').val('');
                $('#fe-spk-list').text('Memuat...');
                try {
                    const rows = await $.get('/pengajuan/spk-drafts', pending ? {
                        pending: 1
                    } : {});
                    if (version !== feSpkVersion) return;
                    feSpkView = {
                        rows,
                        mode: pending ? 'pending' : 'drafts',
                        draft: null
                    };
                    feSpkBrowse();
                } catch (e) {
                    if (version === feSpkVersion) $('#fe-spk-list').text('Gagal memuat data. Coba lagi.');
                }
            });
            $(document).on('input change', '#fe-spk-selected .fe-spk-amount,#fe-spk-selected .fe-cost-value', function() {
                const v = feSpk.get($(this).closest('[data-spk-key]').attr('data-spk-key'));
                if (v) {
                    if ($(this).hasClass('fe-spk-amount')) v.amount = this.value === '' ? NaN : Number(this.value);
                    else v.type_biaya = this.value;
                }
            });
            $(document).on('click', '.fe-spk-remove', function() {
                feSpk.delete($(this).closest('[data-spk-key]').attr('data-spk-key'));
                feSpkRender();
                feSpkBrowse();
            });


            function feCostControl(value, id = '') {
                value = financeUpper(value);
                const custom = !!value && !financeCostOptions.includes(value);
                return `<div class="fe-cost-wrap" data-cost-id="${id}"><select class="form-control form-control-sm fe-cost-select"><option value="__custom" ${custom?'selected':''}>LAIN-LAIN (TYPING HERE)</option><option value="" ${!value?'selected':''}>PILIH TYPE BIAYA</option>${financeCostOptions.map(x=>`<option ${x===value?'selected':''} value="${x}">${x}</option>`).join('')}</select><input class="form-control form-control-sm fe-cost-value" ${id===''?'data-key="type_biaya"':''} maxlength="255" value="${vpEsc(value)}" placeholder="KETIK TYPE BIAYA" style="text-transform:uppercase;${custom?'':'display:none'}"></div>`;
            }
            $(document).on('change', '.fe-cost-select', function() {
                const input = $(this).closest('.fe-cost-wrap').find('.fe-cost-value');
                input.toggle(this.value === '__custom').val(this.value === '__custom' ? '' : this.value).trigger(
                    'input');
                if (this.value === '__custom') input.trigger('focus');
            });
            $(document).on('input', '.fe-cost-value', function() {
                this.value = financeUpper(this.value);
                const id = $(this).closest('.fe-cost-wrap').attr('data-cost-id');
                if (id !== '') feCosts.set(Number(id), this.value);
            });

            function feRender() {
                const q = String($('#fe-search').val() || '').toLowerCase();
                $('#fe-list').html(feRows.filter(v => [v.pengajuan_id, v.vendor_name, v.amount, v.description, v.note].join(' ')
                    .toLowerCase().includes(q)).map(v =>
                    `<div style="border:1px solid #dbe4ef;border-radius:8px;padding:12px;margin-bottom:8px"><label><input type="checkbox" class="fe-check" data-id="${Number(v.id)}" ${feSelected.has(Number(v.id))?'checked':''} ${v.status==='hold'?'disabled':''}> ${v.source==='kreditor'?'Kreditor · ':''}${vpEsc(({payment_request:'Payment Req',purchase_request:'Purchase Req',reimbursement:'Reimbursement',photo_request:'Photo Request'})[v.request_type] || ({nota:'Payment Req',purchase_request:'Purchase Req',reimbursement:'Reimbursement',lembur:'Pengajuan Lembur',kontrabon:'Kontrabon'})[v.source_type] || v.type_pengajuan || 'Director')} #${Number(v.pengajuan_id)} — ${vpEsc(v.vendor_name)}</label><br><b>${vpMoney(v.amount)}</b> · ${vpEsc(v.payment_type)} · ${vpEsc(v.status)}<br><div style="white-space:pre-wrap;overflow-wrap:anywhere">${vpEsc(v.description)}</div>${vpEsc(v.note)} <span title="Attachments">📎 ${Number(v.attachment_count||0)}</span><br>${feSelected.has(Number(v.id))?feCostControl(feCosts.get(Number(v.id)) ?? v.kategori ?? '',Number(v.id)):''}<button type="button" class="btn btn-sm btn-outline-warning fe-hold" data-id="${Number(v.id)}">${v.status==='hold'?'Release':'Hold'}</button></div>`
                ).join('') || 'Tidak ada draft');
                $('#fe-total').text('Dipilih: ' + vpMoney(feRows.filter(v => feSelected.has(Number(v.id))).reduce((a, v) => a +
                    Number(v.amount), 0)));
            }

            function feLoad() {
                return $.get('/pengajuan/vendor-drafts').done(rows => {
                    feRows = rows;
                    feSelected = new Set([...feSelected].filter(id => rows.some(v => Number(v.id) === id && v.status ===
                        'posted')));
                    feRender();
                }).fail(vpError);
            }

            function feManualRow() {
                $('#fe-manual-list').append(
                    `<div class="fe-manual-row border rounded p-2 mb-2"><div class="d-flex justify-content-between"><b>Manual item</b><button type="button" class="btn btn-sm btn-outline-danger fe-remove">×</button></div>${[['date','Date','date'],['no_po','NO PO','text'],['no_inv','NO INV / NO SPK','text'],['type_biaya','TYPE BIAYA','text'],['no_telp','NO TELP','text'],['nama_barang','Nama Barang/Item/Jasa','text'],['qty','QTY','number'],['harga_satuan','Harga Satuan','number']].map(([k,label,type])=>`<label class="d-block mt-2">${label}<input class="form-control form-control-sm" data-key="${k}" type="${type}" ${type==='number'?'step="any" min="0"':''} value="${k==='qty'?'1':k==='date'?new Date(Date.now()-new Date().getTimezoneOffset()*60000).toISOString().slice(0,10):''}"></label>`).join('')}</div>`
                );
            }
            $(document).on('click', '.fe-open', function() {
                if (feBusy) return;
                if ($('.fe-inline-row').length) {
                    Swal.fire('Simpan atau hapus baris manual terlebih dahulu', '', 'warning');
                    return;
                }
                feParent = Number(this.dataset.id);
                feRows = [];
                feSelected.clear();
                feCosts.clear();
                $('#fe-manual-list').empty();
                $('#fe-search').val('');
                $('#fe-list').empty();
                feDrawer().css('display', 'flex');
                const manual = this.dataset.mode === 'manual',
                    spk = this.dataset.mode === 'spk';
                feDrawer().css('width', spk ? '90vw' : 'min(500px,100vw)');
                ++feSpkVersion;
                feSpk.clear();
                feSpkRender();
                $('#fe-spk-section').toggle(spk);
                $('#fe-draft-section').toggle(!manual && !spk);
                $('#fe-manual-section').toggle(manual);
                $('#fe-save').attr('data-mode', spk ? 'spk' : manual ? 'manual' : 'draft');
                if (spk) $('#fe-spk-drafts').trigger('click');
                else if (manual) feManualRow();
                else feLoad();
            });
            $(document).on('click', '#fe-close,#btn-close-detail', () => {
                if (!feBusy) feDrawer().hide();
            });
            $(document).on('input', '#fe-search', feRender);
            $(document).on('change', '.fe-check', function() {
                const id = Number(this.dataset.id);
                if (this.checked) feSelected.add(id);
                else feSelected.delete(id);
                feRender();
            });
            $(document).on('click', '#fe-add-manual', feManualRow);
            $(document).on('click', '.fe-remove', function() {
                $(this).closest('.fe-manual-row').remove();
            });
            $(document).on('click', '.fe-hold', async function() {
                const v = feRows.find(v => Number(v.id) === Number(this.dataset.id));
                if (!v || feBusy) return;
                const hold = v.status !== 'hold';
                const r = await Swal.fire({
                    title: hold ? 'Hold payment?' : 'Release payment?',
                    text: 'Pastikan pembayaran belum ditransfer atau sudah direkonsiliasi.',
                    icon: 'warning',
                    showCancelButton: true
                });
                if (!r.isConfirmed) return;
                try {
                    await $.post((Number(v.id) < 0 ? '/kreditor/mutasi/' + Math.abs(v.id) + '/hold' :
                        '/pengajuan/vendor-hold/' + v.id), {
                        hold: hold ? 1 : 0,
                        confirmed: 1,
                        _token: $('meta[name="csrf-token"]').attr('content')
                    });
                    await feLoad();
                    if ($('#vp-panel').is(':visible')) vpLoad(true);
                } catch (e) {
                    vpError(e);
                }
            });
            $(document).on('click', '#fe-save', async function() {
                if (feBusy) return;
                const manual = this.dataset.mode === 'manual';
                const rows = manual ? $('#fe-manual-list .fe-manual-row').map(function() {
                    const row = {};
                    $(this).find('[data-key]').each(function() {
                        row[this.dataset.key] = this.value;
                    });
                    return row;
                }).get() : [];
                const ids = manual ? [] : [...feSelected];
                const spkRows = this.dataset.mode === 'spk' ? [...feSpk.values()] : [];
                if (spkRows.some(v => !Number.isFinite(v.amount) || v.amount < 0 || v.amount > v.max || !v
                        .type_biaya.trim())) return Swal.fire('Lengkapi nominal dan TYPE BIAYA', '', 'warning');
                const vendorCosts = Object.fromEntries(ids.map(id => [id, financeUpper(feCosts.get(id) ?? feRows
                    .find(v => Number(v.id) === id)?.kategori ?? '').trim()]));
                if (Object.values(vendorCosts).some(v => !v)) {
                    Swal.fire('Lengkapi TYPE BIAYA', '', 'warning');
                    return;
                }
                if (!rows.length && !ids.length && !spkRows.length) {
                    Swal.fire('Pilih draft atau tambah baris', '', 'warning');
                    return;
                }
                feBusy = true;
                this.disabled = true;
                const parent = feParent;
                try {
                    const res = await $.ajax({
                        url: '/pengajuan/' + parent + '/finance-append',
                        method: 'POST',
                        contentType: 'application/json',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        data: JSON.stringify({
                            manual: rows,
                            vendor_ids: ids,
                            vendor_costs: vendorCosts,
                            spk_rows: JSON.stringify(spkRows)
                        })
                    });
                    feDrawer().hide();
                    openPengajuanDetail(parent);
                    if ($('#vp-panel').is(':visible')) vpLoad(true);
                    Swal.fire('Berhasil', res.message, 'success');
                } catch (e) {
                    vpError(e);
                } finally {
                    feBusy = false;
                    this.disabled = false;
                }
            });

            $(document).on('click', '#fe-inline-add', function() {
                const controls = $('#fe-inline-controls');
                const today = new Date();
                const date = [today.getFullYear(), String(today.getMonth() + 1).padStart(2, '0'), String(today
                    .getDate()).padStart(2, '0')].join('-');
                const fields = [
                    ['date', 'date', date],
                    ['no_po', 'text', ''],
                    ['no_inv', 'text', ''],
                    ['type_biaya', 'text', ''],
                    ['no_telp', 'text', ''],
                    ['nama_barang', 'text', ''],
                    ['qty', 'number', '1'],
                    ['harga_satuan', 'number', '']
                ];
                controls.before(
                    `<tr class="fe-inline-row" style="background:#eff6ff"><td>+</td>${fields.map(([k,t,v])=>k==='type_biaya'?`<td>${feCostControl(v)}</td>`:`<td><input aria-label="${k}" class="form-control form-control-sm" style="min-width:${k==='nama_barang'?180:90}px" data-key="${k}" type="${t}" value="${v}" ${t==='number'?'step="any" min="0"':''}></td>`).join('')}<td><span class="fe-inline-total">0</span> <button type="button" class="btn btn-sm btn-outline-danger fe-inline-remove">×</button></td></tr>`
                );
                $('#fe-inline-save').show();
            });
            $(document).on('input', '.fe-inline-row input', function() {
                const r = $(this).closest('tr');
                r.find('.fe-inline-total').text(formatRupiah((Number(r.find('[data-key=qty]').val()) || 0) * (Number(r
                    .find('[data-key=harga_satuan]').val()) || 0)));
            });
            $(document).on('click', '.fe-inline-remove', function() {
                $(this).closest('tr').remove();
                if (!$('.fe-inline-row').length) $('#fe-inline-save').hide();
            });
            $(document).on('click', '#fe-inline-save', async function() {
                if (feBusy) return;
                const parent = Number($('#fe-inline-controls').attr('data-id'));
                const rows = $('.fe-inline-row').map(function() {
                    const row = {};
                    $(this).find('[data-key]').each(function() {
                        row[this.dataset.key] = this.value;
                    });
                    return row;
                }).get();
                if (!rows.length) return;
                if (rows.some(r => !r.date || !r.nama_barang.trim() || !(Number(r.qty) > 0) || r.harga_satuan ===
                        '' || Number(r.harga_satuan) < 0)) {
                    Swal.fire('Lengkapi tanggal, deskripsi, qty dan harga', '', 'warning');
                    return;
                }
                feBusy = true;
                this.disabled = true;
                try {
                    const res = await $.ajax({
                        url: '/pengajuan/' + parent + '/finance-append',
                        method: 'POST',
                        contentType: 'application/json',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        data: JSON.stringify({
                            manual: rows,
                            vendor_ids: []
                        })
                    });
                    openPengajuanDetail(parent);
                    Swal.fire('Berhasil', res.message, 'success');
                } catch (e) {
                    vpError(e);
                } finally {
                    feBusy = false;
                    this.disabled = false;
                }
            });

            function nwApprovalNote(step, id) {
                const lines = String(step.approval_note || '').split(/\r?\n/).map(x => x.replace(/^\s*•\s*/, '').trim()).filter(
                    Boolean);
                const btn = step.can_edit_note ?
                    `<button type="button" class="nw-approval-note-edit" data-step="${Number(step.id)}" data-parent="${Number(id)}" style="border:0;background:none;color:#007bff;font-size:10px;padding:0 3px;white-space:nowrap">${lines.length?'Edit Note':'+ Add Note'}</button>` :
                    '';
                return {
                    btn,
                    body: `<div class="nw-approval-note-body" style="font-size:11px;text-align:left;overflow-wrap:anywhere;line-height:1.35;margin:4px auto;max-width:220px;color:#555">${lines.map(x=>`<div>• ${nwPrEsc(x)}</div>`).join('')}</div>`
                };
            }
            $(document).on('click', '.nw-approval-note-edit', async function() {
                const step = this.dataset.step,
                    parent = this.dataset.parent;
                const old = $(this).closest('.nw-approval-note-wrap').find('.nw-approval-note-body>div').map(
                    function() {
                        return $(this).text();
                    }).get().join('\n');
                const result = await Swal.fire({
                    title: 'Approval Note',
                    input: 'textarea',
                    inputValue: old || '• ',
                    inputAttributes: {
                        maxlength: 2000
                    },
                    showCancelButton: true,
                    confirmButtonText: 'Save Note',
                    didOpen: () => {
                        const t = Swal.getInput();
                        t.style.fontSize = '12px';
                        t.addEventListener('keydown', e => {
                            if (e.key === 'Enter') {
                                e.preventDefault();
                                t.setRangeText('\n• ', t.selectionStart, t.selectionEnd, 'end');
                            }
                        });
                    }
                });
                if (!result.isConfirmed) return;
                const button = this;
                const wrap = $(button).closest('.nw-approval-note-wrap');
                button.disabled = true;
                try {
                    await $.post('/pengajuan/approval-note/' + step, {
                        note: result.value,
                        _token: $('meta[name="csrf-token"]').attr('content')
                    });
                    const noteUI = nwApprovalNote({
                        id: step,
                        can_edit_note: true,
                        approval_note: result.value
                    }, parent);
                    if (document.contains(button)) {
                        wrap.find('.nw-approval-note-body').replaceWith(noteUI.body);
                        $(button).replaceWith(noteUI.btn);
                    }
                } catch (e) {
                    Swal.fire('Gagal', e.responseJSON?.message || 'Note gagal disimpan', 'error');
                } finally {
                    button.disabled = false;
                }
            });

            let nwDetailRequest = null;
            let nwDetailSequence = 0;

            function openPengajuanDetail(id) {
                const sequence = ++nwDetailSequence;
                if (nwDetailRequest) nwDetailRequest.abort();
                $('#view-detail-title').text('Detail Pengajuan');
                $('#view-meta').empty();
                $('#view-content').html(
                    '<div role="status" style="padding:40px;text-align:center;color:#007bff"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Memuat detail pengajuan...</div>'
                );
                $('#modal-view').addClass('active');
                nwDetailRequest = $.ajax({
                        url: '/pengajuan/detail/' + id,
                        error: function(xhr, status) {
                            if (status === 'abort' || sequence !== nwDetailSequence) return;
                            $('#view-content').empty().append($('<div class="alert alert-danger">').text(
                                'Gagal memuat detail. Tutup dan klik View kembali.'));
                        },
                        complete: function() {
                            if (sequence === nwDetailSequence) nwDetailRequest = null;
                        },
                        success: function(res) {
                            if (sequence !== nwDetailSequence) return;
                            if (!nwFactoryCanView(res)) {
                                $('#view-content').text('Anda tidak memiliki akses ke pengajuan ini.');
                                return;
                            }
                            currentPengajuanId = id;


                            // buka modal
                            $('#modal-view').addClass('active');
                            $('#view-detail-title').text(res.type_pengajuan === 'Finance' ? 'Detail Pengajuan #' + res
                                .id : 'Detail Pengajuan');

                            // =========================
                            // META
                            // =========================
                            let metaHtml = '';

                            if (res.meta) {
                                metaHtml = `
                                <div style="display:flex; gap:30px; margin-bottom:10px;">
                                    <div><b>Tanggal:</b> ${res.meta.tanggal ?? '-'}</div>
                                    <div><b>Nomor:</b> ${res.meta.nomor ?? '-'}</div>
                                    <div><b>Type:</b> ${res.meta.type_pembayaran ?? '-'}</div>
                                </div>
                                    <div id="btn-chat" style="
                                    width:35px;
                                    height:35px;
                                    background:#ffc107;
                                    border-radius:8px;
                                    display:flex;
                                    align-items:center;
                                    justify-content:center;
                                    cursor:pointer;
                                ">
                                    💬
                                </div>
                            `;
                            }

                            if (res.type_pengajuan === 'Finance') {
                                metaHtml =
                                    `<div style="display:grid;grid-template-columns:1fr 1fr 1fr;align-items:center;gap:8px;border-bottom:1px solid #cbd5e1;padding:0 0 12px;margin-bottom:14px;color:#111"><div><img src="{{ asset('/assets/images/NEWWICKER WHITE.png') }}" height="80" alt="NewWicker" style="max-width:100%;object-fit:contain"></div><h4 style="text-align:center;margin:0;font-weight:bold">PAYMENT REQUEST</h4><details class="nw-fin-print" style="width:max-content;position:relative;justify-self:end;align-self:start"><summary class="btn btn-outline-primary">Print ▾</summary><div style="position:absolute;right:0;top:100%;z-index:20;display:flex;gap:6px;padding:6px;border:1px solid #ddd;background:#fff;box-shadow:0 4px 12px #0002"><button type="button" class="btn btn-outline-danger nw-fin-pdf">PDF</button><button type="button" class="btn btn-outline-success nw-fin-excel">Excel</button></div></details></div>` +
                                    metaHtml;
                            }
                            $('#view-meta').html(metaHtml);
                            if (res.type_pengajuan === 'Finance') $('#view-meta #btn-chat').remove();
                            if (Number(res.user_id) === Number(window.authUserIdd)) {
                                $('#view-meta').prepend($(
                                    '<button type="button" class="btn btn-outline-primary btn-sm mb-2 mr-2 nw-copy-pengajuan"><i class="fa fa-link"></i> Copy Link</button>'
                                ).attr('data-id', Number(res.id)));
                            }
                            if (res.can_approver_edit) {
                                const edit = $(
                                    '<button type="button" class="btn btn-warning btn-sm mb-2">Edit Pengajuan</button>'
                                );
                                if (Number(res.user_id) === Number(window.authUserIdd)) edit.text(
                                    'Edit Pengajuan (Made By)');
                                edit.on('click', async function() {
                                    if (res.type_pengajuan === 'All Divisi' && res.request_type && !res
                                        .parent_pengajuan_id) {
                                        nwOpenFullEdit(res.id);
                                        return;
                                    }
                                    const form = $('<div style="text-align:left">').append($('<label>')
                                        .text('Keterangan'), $(
                                            '<textarea class="form-control" id="nw-edit-note" maxlength="2000" rows="4">'
                                        ).val(res.keterangan || ''), $('<label class="mt-2">').text(
                                            'Need by Date'), $(
                                            '<input type="date" class="form-control" id="nw-edit-need">'
                                        ).val(String(res.need_date || '').slice(0, 10)));
                                    if (res.type_pengajuan === 'All Divisi') form.append($(
                                        '<label class="mt-2">').text('Priority'), $(
                                        '<select class="form-control" id="nw-edit-urgent">').append(
                                        $('<option value="0">').text('Normal'), $(
                                            '<option value="1">').text('Urgent')).val(Number(res
                                        .urgent) === 1 ? '1' : '0'));
                                    const result = await Swal.fire({
                                        title: 'Edit Pengajuan',
                                        html: form[0],
                                        showCancelButton: true,
                                        confirmButtonText: 'Save',
                                        preConfirm: () => ({
                                            keterangan: $('#nw-edit-note').val(),
                                            need_date: $('#nw-edit-need').val() || null,
                                            ...($('#nw-edit-urgent').length ? {
                                                urgent: $('#nw-edit-urgent').val()
                                            } : {})
                                        })
                                    });
                                    if (!result.isConfirmed) return;
                                    try {
                                        await $.ajax({
                                            url: '/pengajuan/approver-edit/' + Number(res.id),
                                            method: 'POST',
                                            data: {
                                                ...result.value,
                                                _token: @json(csrf_token())
                                            }
                                        });
                                        openPengajuanDetail(res.id);
                                        pgLoad(true);
                                    } catch (e) {
                                        Swal.fire('Gagal', e.responseJSON?.message ||
                                            'Perubahan tidak tersimpan', 'error');
                                    }
                                });
                                $('#view-meta').prepend(edit);
                            }


                            let contentHtml = '';
                            if (res.user_id == window.authUserIdd && res.type_pengajuan !== 'Director' && res.type_pengajuan !== 'Finance' && !res
                                .pr_items) {

                                contentHtml += `
                    <div style="margin-bottom:15px;">
                        <button
                            class="btn btn-primary btn-add-image"
                            data-id="${res.id}">
                            📷 Tambah Gambar
                        </button>

                        <input
                            type="file"
                            id="addImageInput"
                            multiple
                            accept="image/*"
                            style="display:none;">
                    </div>
                `;
                            }
                            // =========================
                            // 🔥 FINANCE → TABLE
                            // =========================
                            if (res.type_pengajuan === 'Director') {
                                const d = res.director_payload || {};
                                const esc = v => $('<div>').text(v ?? '-').html();
                                const rows = d.items || [];
                                const m = res.vendor_summary || {};
                                const money = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
                                contentHtml +=
                                    `<div style="display:flex;justify-content:flex-end;gap:8px;margin-bottom:8px"><div><a class="btn btn-outline-primary" target="_blank" href="/pengajuan/director-print/${res.id}">Print PDF</a></div></div><div style="display:grid;grid-template-columns:1fr 1fr 1fr;align-items:center;gap:8px;color:#111"><div><img src="{{ asset('/assets/images/NEWWICKER WHITE.png') }}" height="80" alt="NewWicker" style="max-width:100%;object-fit:contain"></div><h4 style="text-align:center;margin:0;font-weight:bold">REIMBURSEMENT</h4><div style="justify-self:end;border:1px solid #222;padding:6px 16px;text-align:center"><small>Need by Date</small><br><b>${esc(d.need)}</b></div></div><div style="display:grid;grid-template-columns:1fr 1fr;border:1px solid #222;font-size:12px;margin-top:8px"><div style="padding:6px;border-right:1px solid #222;border-bottom:1px solid #222">Requisition No: A-${res.id} | Date: ${esc(d.date)}</div><div style="padding:6px;border-bottom:1px solid #222">Department: DIREKTUR</div><div style="padding:6px;border-right:1px solid #222">Vendor: ${esc(d.vendor)}</div><div style="padding:6px">No. Rek: ${esc(d.account)} | A/N: ${esc(d.account_name)}</div><div style="grid-column:1/-1;border-top:1px solid #222;padding:6px;white-space:pre-wrap;overflow-wrap:anywhere">Keterangan: ${esc(res.keterangan)}</div><div style="padding:6px;border-top:1px solid #222">Estimate Payment Date: ${res.can_vendor_finance ? `<input type="date" id="director-estimate" value="${esc((res.estimate_payment_date||'').slice(0,10))}">` : esc(res.estimate_payment_date)}</div><div style="padding:6px;border-top:1px solid #222">Actual Payment Date: ${res.can_vendor_finance ? `<input type="date" id="director-actual" readonly title="Otomatis saat lunas" value="${esc((res.actual_payment_date||'').slice(0,10))}"> <button class="btn btn-sm btn-primary director-save-dates" data-id="${res.id}">Save</button>` : esc(res.actual_payment_date)}</div></div><div class="nw-zoom-director-detail" style="overflow-x:auto;margin:12px 0"><table style="width:100%;min-width:950px;border-collapse:collapse;font-size:12px"><thead><tr style="background:#fff;color:#111">${['No', 'Category', 'Attachment', 'Description', 'Qty', 'Sat', 'Unit Price', 'Total', 'Keterangan', 'Reviewer 2', 'Approval Decision', 'Remark'].map(h => `<th style="border:1px solid #333;padding:9px;text-align:left">${h}</th>`).join('')}</tr></thead><tbody>${rows.map((r, i) => `<tr style="background:#fff">${[i + 1, esc(r.category), (res.files || []).filter(f => f.type === 'image' && r.id != null && String(f.pengajuan_divisi_id) === String(r.id)).map(f=>directorSavedThumb(f,esc)).join('') || '-', esc(r.description), Number(r.qty||0).toLocaleString('id-ID',{maximumFractionDigits:2}), esc(r.unit), money(r.price), money(r.total), esc(r.keterangan), res.can_reviewer2 ? `<div class="director-choice" data-row="${Number(r.id)}" data-total="${Number(r.total||0)}" data-status="pending"><button type="button" class="btn btn-outline-success btn-sm director-decision" data-status="approved">✓ ACC</button> <button type="button" class="btn btn-outline-danger btn-sm director-decision" data-status="rejected">✕ Reject</button><small class="director-choice-label d-block"></small></div><input class="form-control form-control-sm director-remark" maxlength="2000" data-row="${Number(r.id)}" placeholder="">`:
                                    `<span style="color:${r.reviewer2_status==='approved'?'#198754':r.reviewer2_status==='rejected'?'#dc3545':'#64748b'}">${esc(r.reviewer2_status||'pending')}</span><div>${esc(r.reviewer2_remark||'')}</div>`,
                                    res.can_item_approve ?
                                    `<div class="director-choice" data-row="${Number(r.id)}" data-total="${Number(r.total||0)}" data-status="pending" style="min-width:160px;text-align:center;white-space:normal"><div role="group" aria-label="Approval decision" style="display:flex;gap:5px;justify-content:center"><button type="button" class="btn btn-outline-success btn-sm director-decision" data-status="approved" aria-pressed="false" style="white-space:nowrap;flex:1">✓ ACC</button><button type="button" class="btn btn-outline-danger btn-sm director-decision" data-status="rejected" aria-pressed="false" style="white-space:nowrap;flex:1">✕ Reject</button></div><small class="director-choice-label text-muted" aria-live="polite" style="display:block;margin-top:5px"></small></div>` :
                                    `<span style="font-weight:600;color:${r.approval_status === 'approved' ? '#198754' : r.approval_status === 'rejected' ? '#dc3545' : '#64748b'}">${r.approval_status === 'approved' ? '✓ Approved' : r.approval_status === 'rejected' ? '✕ Rejected' : 'Pending'}</span>`,
                                    res.can_item_approve ?
                                    `<input class="form-control form-control-sm director-remark" maxlength="2000" data-row="${Number(r.id)}" value="${esc(r.approval_remark ?? '').replace(/"/g,'&quot;')}">` :
                                    esc(r.approval_remark)].map((v, j) =>
                                `<td style="border:1px solid #333;padding:8px;vertical-align:top;text-align:${[4, 6, 7].includes(j) ? 'right' : j === 0 ? 'center' : 'left'};${[4, 6, 7].includes(j) ? 'white-space:nowrap' : 'white-space:pre-wrap;overflow-wrap:anywhere'}">${v}</td>`
                            ).join('')
                        }</tr>`).join('')}</tbody><tfoot><tr><td colspan="7" style="border:1px solid #333;padding:9px;text-align:right"><b>Grand Total</b></td><td style="border:1px solid #333;padding:9px;text-align:right"><b>${money(rows.reduce((a,r)=>a+Number(r.total||0),0))}</b></td><td colspan="4"></td></tr></tfoot></table></div><div style="text-align:right;padding:8px"><div>Reviewer 2 ACC: <b style="color:#198754">${money(rows.filter(r=>r.reviewer2_status==='approved').reduce((a,r)=>a+Number(r.total||0),0))}</b></div><div>Final ACC: <b style="color:#198754">${money(rows.filter(r=>r.approval_status==='approved').reduce((a,r)=>a+Number(r.total||0),0))}</b></div>${(res.can_reviewer2 || res.can_item_approve) ? '<div class="director-live-total">Selected ACC: Rp 0 | Reject: Rp 0</div>' : ''}</div>`;
                        contentHtml +=
                        `<div style="max-width:100%;overflow-x:auto"><h6>Record Finance</h6>${nwHistoryTable(res.record_payments||[])}</div>`;
                        if ((res.files || []).some(f => f.type === 'image' && !f.pengajuan_divisi_id)) contentHtml +=
                            '<h5 class="mt-3">Attachment Images (Legacy)</h5>';contentHtml +=
                        '<div style="display:flex;flex-wrap:wrap;gap:10px">';
                        (res.files || []).filter(f => f.type === 'image' && !f.pengajuan_divisi_id).forEach(f => {
                            const url = esc(f.director_url);
                            contentHtml +=
                                `<a href="${url}" target="_blank" rel="noopener"><img src="${url}" style="width:140px;height:140px;object-fit:cover" alt="Attachment" onerror="this.alt='File tidak ditemukan'"></a>`;
                        });
                        contentHtml += '</div>';
                    }
                    else if (res.type_pengajuan === 'Finance') {

                        const finDecision = res.can_finance_item_approve || res.has_finance_decisions;
                        const canDeleteRow = res.can_delete_finance_detail === true;
                        if (res.can_append_finance === true) contentHtml +=
                            `<div class="mb-2 d-flex" style="gap:8px;flex-wrap:wrap"><button type="button" class="btn btn-outline-primary fe-open" data-mode="draft" data-id="${res.id}">View Draft Finance</button>${feSpkAllowed?`<button type="button" class="btn btn-outline-success fe-open" data-mode="spk" data-id="${Number(res.id)}">+ Add From SPK</button>`:''}</div>`;


                        contentHtml += `
                                <div class="excel-wrapper">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr style="background:#007bff;color:#fff;">
                                                <th>No</th>
                                                <th>Date</th>
                                                <th>NO PO</th>
                                                <th>NO. INV / NO. SPK</th>
                                                <th>TYPE BIAYA</th>
                                                <th>NO TELP</th>
                                                <th>Nama Barang/Item/Jasa</th>
                                                <th>QTY</th>
                                                <th>Estimasi Harga Satuan</th>
                                                ${finDecision ? `<th>Approval Decision ${res.can_finance_item_approve ? '<button type="button" class="btn btn-sm btn-success nw-fin-check-all">✓ Check All</button> <button type="button" class="btn btn-sm btn-secondary nw-fin-uncheck-all">Uncheck All</button>' : ''}</th>` : ''}
                                                <th>Total Harga</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                            `;

                        // isi finance
                        // =========================
                        // 🔥 PISAHKAN UPAH HARIAN
                        // =========================
                        let upahHarian = [];
                        let lainnya = [];

                        res.details.forEach(d => {

                            let type =
                                (d.type_biaya || '').toLowerCase();

                            if (type.includes('upah harian')) {
                                upahHarian.push(d);
                            } else {
                                lainnya.push(d);
                            }
                        });

                        // =========================
                        // 🔥 GABUNGKAN
                        // =========================
                        let finalDetails = [
                            ...upahHarian,
                            ...lainnya
                        ];

                        // =========================
                        // 🔥 TOTAL
                        // =========================
                        let total = 0;
                        let totalUpahHarian = 0;

                        // =========================
                        // 🔥 LOOP
                        // =========================
                        finalDetails.forEach((d, index) => {

                            let harga = Number(d.total_harga || 0);

                            total += harga;

                            let isUpah =
                                (d.type_biaya || '')
                                .toLowerCase()
                                .includes('upah harian');

                            if (isUpah) {
                                totalUpahHarian += harga;
                            }

                            contentHtml += `
                    <tr class="row-inv"
                        onclick="if (!event.target.closest('button,input,select,textarea,a,.nw-fin-choice')) handleTap(${d.id}, this, ${Number(d.source_director_id || 0)}, ${Number(res.id)}, ${Number(d.spk_id || 0)})">

                        <td>${d.no}</td>
                        <td>${d.date}</td>
                        <td>${d.no_po}</td>
                        <td>${d.no_inv}</td>
                        <td>${vpEsc(d.type_biaya)}</td><td>${vpEsc(d.no_telp)}</td>
                        <td><div style="display:flex;align-items:center;gap:8px">${canDeleteRow ? `<button type="button" class="btn-delete-finance-row" style="flex:0 0 auto;display:inline-block;background:#fff;color:#b91c1c;border:1px solid #b91c1c;padding:4px 7px;cursor:pointer;font-size:12px" title="Hapus item" aria-label="Hapus item" data-parent="${res.id}" data-detail="${d.id}" data-spk="${Number(d.spk_id || 0)}" data-allowed="${canDeleteRow ? '1' : '0'}" onclick="event.stopPropagation(); window.deleteFinanceRowAction(this)" ondblclick="event.stopPropagation()">Hapus</button>` : ''}<span>${vpEsc(d.nama_barang)}</span>${Number(d.attachment_count||0)>0?`<a href="/pengajuan/view-detail/${Number(d.id)}" target="_blank" rel="noopener" style="color:#1765d5;text-decoration:underline;white-space:nowrap" onclick="event.stopPropagation()">Tap here</a>`:''}</div></td>
                        <td>${d.qty}</td>
                        <td><div style="display:flex;align-items:center;justify-content:space-between;gap:8px;width:100%"><span>${formatRupiah(d.harga_satuan)}</span> ${res.can_edit_finance_price && Number(d.qty)>0 && (res.approval_steps||[])[1]?.status !== 'approved' && (res.approval_steps||[]).some(s=>s.status!=='approved') ? `<button type="button" class="btn btn-sm btn-outline-primary nw-fin-price" title="Edit harga satuan" aria-label="Edit harga satuan" data-parent="${Number(res.id)}" data-step="${Number((res.approval_steps||[]).find(s=>s.status!=='approved').id)}" data-row="${Number(d.id)}" data-price="${Number(d.harga_satuan)}"><i class="fa fa-pencil" aria-hidden="true"></i></button>`:''}</div></td>
                        ${finDecision ? `<td class="nw-fin-choice" data-row="${Number(d.id)}" data-total="${harga}" data-status="${d.approval_status || 'pending'}" ondblclick="event.stopPropagation()">${Number(d.qty)<=0 ? 'Hold' : res.can_finance_item_approve ? `<button type="button" class="btn btn-sm btn-outline-success nw-fin-decision" data-status="approved">✓</button> <button type="button" class="btn btn-sm btn-outline-danger nw-fin-decision" data-status="rejected">✕</button><input class="form-control form-control-sm nw-fin-remark" maxlength="2000" placeholder="Remark (opsional)" style="display:none;margin-top:5px">` : `<b>${vpEsc(d.approval_status||'pending')}</b><div>${vpEsc(d.approval_remark||'')}</div>`}</td>` : ''}
                        <td>${formatRupiah(harga)}</td>

                    </tr>
                `;

                            // =========================
                            // 🔥 FOOTER SETELAH BLOCK UPAH HARIAN
                            // =========================
                            if (
                                upahHarian.length > 0 &&
                                index === upahHarian.length - 1
                            ) {

                                contentHtml += `
                        <tr style="
                            background:#000;
                            color:#fff;
                            font-weight:bold;
                        ">

                            <td colspan="${finDecision?9:8}"
                                style="
                                    text-align:right;
                                    padding:18px;
                                    font-size:18px;
                                ">

                                TOTAL UPAH HARIAN

                            </td>

                            <td colspan="2"
                                style="
                                    text-align:right;
                                    padding:18px;
                                    font-size:24px;
                                ">

                                ${formatRupiah(totalUpahHarian)}

                            </td>

                        </tr>
                    `;
                            }
                        });

                        // =========================
                        // 🔥 FOOTER GRAND TOTAL
                        // =========================
                        if (res.can_append_finance === true) contentHtml +=
                            `<tr id="fe-inline-controls" data-id="${Number(res.id)}"><td colspan="${finDecision?11:10}"><button type="button" class="btn btn-sm btn-outline-primary" id="fe-inline-add">+ Add Row</button> <button type="button" class="btn btn-sm btn-success" id="fe-inline-save" style="display:none">Simpan Baris</button></td></tr>`;
                        let grandTotal = total;
                        let onHold = finalDetails.reduce((sum, d) => sum + (Number(d.qty) === 0 ? Number(d.total_harga ||
                            0) : 0), 0);

                        contentHtml += `
            <tr style="background:#111; color:#fff;">
                <td colspan="${finDecision?11:10}"
                    style="
                        text-align:right;
                        padding:25px 20px;
                    ">

                    <div style="
                        font-size:32px;
                        font-weight:bold;
                    ">
                        ${formatRupiah(grandTotal)}
                    ${finDecision ? `<div class="nw-fin-totals" style="font-size:16px">ACC: ${formatRupiah(finalDetails.filter(d=>d.approval_status==='approved').reduce((a,d)=>a+Number(d.total_harga||0),0))} | Reject: ${formatRupiah(finalDetails.filter(d=>d.approval_status==='rejected').reduce((a,d)=>a+Number(d.total_harga||0),0))}</div>` : ''}
                    </div>

                    <div style="
                        font-size:12px;
                        color:#aaa;
                        margin-top:5px;
                    ">
                        yang dihold
                    </div>

                    <div style="
                        font-size:18px;
                        color:#ccc;
                    ">
                        ${formatRupiah(onHold)}
                    </div>

                </td>
            </tr>
            `;

                        contentHtml += `</tbody></table></div>`;
                    }

                    // =========================
                    // 🔥 ALL DIVISI → IMAGE tai
                    // =========================
                    else {

                        contentHtml += `<div style="display:flex; flex-wrap:wrap; gap:10px;">`;

                        if (res.type_pengajuan === 'All Divisi' && res.pr_items) {
                            const prDate = v => nwPrEsc(v ? String(v).slice(0, 10) : '—');
                            const prTotal = res.pr_items.reduce((sum, i) => sum + Math.round(Number(i.qty || 0) * Number(i
                                .price || 0) * 100), 0) / 100;
                            contentHtml +=
                                `<section class="nw-pr-document"><div class="nw-pr-letterhead"><img src="{{ asset('/assets/images/NEWWICKER WHITE.png') }}" alt="NewWicker"><h2>${res.request_type==='purchase_request'?'Purchase Request':res.request_type==='photo_request'?'Take Foto Pengajuan':'Payment Request'}</h2><div class="nw-pr-head-right"><details class="nw-pr-print-menu"><summary>Print ▾</summary><button type="button" class="nw-pr-print" data-mode="pdf">PDF</button><button type="button" class="nw-pr-print" data-mode="direct">Direct Print</button></details><div class="nw-pr-need"><b>Need by Date :</b><span>${prDate(res.need_date)}</span></div></div></div><div class="nw-pr-meta"><div><b>Requisition Date :</b> ${prDate(res.request_date)}</div><div><b>Department :</b> ${nwPrEsc(res.divisi?.nama||'—')}</div><div class="nw-pr-note"><b>Keterangan :</b> ${nwPrEsc(res.keterangan)}</div></div><div class="nw-pr-actions">${res.can_create_payment?'<button type="button" class="btn btn-primary nw-inline-start">Payment Request?</button>':res.parent_pengajuan_id?`<span style="display:inline-flex;align-items:center;gap:6px"><b>Source PR:</b> <a href="{{ url('/pengajuan') }}?ref=${encodeURIComponent(res.parent_pengajuan_id)}" target="_blank" rel="noopener noreferrer" style="color:#0d6efd;text-decoration:underline">Purchase Request ID: ${nwPrEsc(res.parent_pengajuan_id)} <i class="fa fa-external-link" aria-hidden="true"></i></a></span>`:''}</div><div class="nw-pr-detail-scroll" ${res.request_type==='photo_request'?'style="display:none"':''}><table class="nw-pr-detail-table"><thead><tr>${['No','Supplier/Vendor','No Rek','A/N','PO','Description','Qty','Sat','Unit Price','Total','Inv No.','Attc Inv','Keterangan','ACC / Reject','Remark'].map(x=>`<th>${x}</th>`).join('')}</tr></thead><tbody>`;
                            res.pr_items.forEach((i, n) => {
                                const cells = [n + 1, i.vendor_name || i.supplier, i.bank_account, i.account_name, i
                                    .po_no, i.description, Number(i.qty || 0).toLocaleString('id-ID', {
                                        maximumFractionDigits: 2
                                    }), i.unit, 'Rp ' + Number(i.price || 0).toLocaleString('id-ID'), 'Rp ' + (
                                        Number(i.qty || 0) * Number(i.price || 0)).toLocaleString('id-ID'), i
                                    .invoice_no
                                ];
                                const files = (res.files || []).filter(f => f.type === 'image' && f.pengajuan_divisi_id == i.id).length
                                    ? `<a target="_blank" rel="noopener" style="color:#1765d5;text-decoration:underline" href="/pengajuan/view-detail/${Number(res.id)}?photo_scope=item&amp;item_id=${Number(i.id)}">Tap here</a>` : '';
                                contentHtml +=
                                    `<tr>${cells.map(x=>`<td>${nwPrEsc(x)}</td>`).join('')}<td>${files}</td><td>${nwPrEsc(i.keterangan)}</td><td>${(res.dynamic_approval?res.dynamic_final:false)?`<select class="nw-pr-decision" data-id="${i.id}"><option value="">Pilih</option><option value="approved">ACC</option><option value="rejected">Reject</option></select>`:nwPrEsc(i.approval_status)}</td><td>${(res.dynamic_approval?res.dynamic_final:false)?'<input class="nw-pr-remark form-control">':nwPrEsc(i.approval_remark)}</td></tr>`;
                            });
                            contentHtml +=
                                `</tbody><tfoot><tr><td colspan="9">Grand Total</td><td>Rp ${prTotal.toLocaleString('id-ID',{maximumFractionDigits:2})}</td><td colspan="5"></td></tr></tfoot></table></div>${nwFinanceSummary(res.record_payments||[])}${res.request_type==='photo_request'&&(res.files||[]).filter(f=>f.type==='image'&&!f.pengajuan_divisi_id).length?`<h5>Foto Pengajuan / Proposal</h5><div style="${res.request_type==='photo_request'?'display:flex;flex-direction:column;align-items:flex-start;gap:12px;width:100%;min-width:0':'display:flex;flex-wrap:wrap;gap:10px'}">${(res.files||[]).filter(f=>f.type==='image'&&!f.pengajuan_divisi_id).map((f,i)=>`<a style="display:block;position:relative;max-width:100%;min-width:0;break-inside:avoid" target="_blank" rel="noopener" href="/pengajuan/view-detail/${Number(res.id)}?photo_scope=proposal"><span style="display:block;color:#1765d5;text-decoration:underline">Tap here</span><img alt="Proposal" style="${res.request_type==='photo_request'?'display:block;width:auto;max-width:100%;height:auto;object-fit:contain':'width:150px;height:110px;object-fit:contain'}" src="/storage/${nwPrEsc(encodeURI(f.file_path))}">${res.request_type==='photo_request'?`<span style="position:absolute;top:8px;right:8px;background:rgba(0,0,0,.45);color:#fff;font-size:11px;font-weight:500;line-height:1.4;padding:4px 8px;border-radius:3px;pointer-events:none;print-color-adjust:exact;-webkit-print-color-adjust:exact">Page/Image ${i+1}</span>`:''}</a>`).join('')}</div>`:''}</section>${false?`<button class="btn btn-success nw-pr-approve" data-id="${res.id}">Final Approval</button>`:''}`;
                        } else if (res.type_pengajuan === 'All Divisi') {

                            contentHtml += `
                                            <div style="margin-bottom:15px;width:100%">
                                                <button hidden class="btn btn-success w-100 btn-approve-all"
                                                    data-id="${res.id}">
                                                    ✅ Approve This Pengajuan
                                                </button>
                                            </div>
                                            <p>hover image to rotate, scroll in/o to zoom</p>
                                        `;

                            contentHtml += `<div class="pdf-container">`;

                            res.files?.forEach((f, i) => {
                                contentHtml += `
                                                <div class="page">

                                                    <div class="page-header">
                                                        Halaman ${i + 1}
                                                    </div>

                                                    <div class="image-wrapper">
                                                        <img src="/storage/${f.file_path}" class="zoomable">
                                                        <button class="btn-rotate">⟳</button>
                                                    </div>

                                                </div>
                                            `;
                            });

                            contentHtml += `</div>`;
                        }

                        contentHtml += `</div>`;

                    }


                    // 🔥 pastikan authUserId ada
                    if (!window.authUserId) {
                        console.warn('authUserId belum diset');
                    }

                    let approvalHtml = `
                                    <div style="margin-top:25px;">
                                        <h5>Approval</h5>
                                        <div style="${(res.type_pengajuan === 'Finance' || res.dynamic_approval) ? 'display:flex;justify-content:space-evenly;align-items:stretch;gap:12px;flex-wrap:wrap;width:100%;' : 'display:flex;gap:80px;flex-wrap:wrap;'}">
                                `;

                    if (res.dynamic_approval) {
                        (res.approval_steps || []).forEach(step => {
                            const an = nwApprovalNote(step, res.id);
                            const signatureSrc = res.type_pengajuan === 'All Divisi' ?
                                nwAllDivisiSignature(step) :
                                (/^data:image\/(png|jpeg|webp);base64,[A-Za-z0-9+/=]+$/.test(step
                                    .dynamic_signature || '') ? step.dynamic_signature : null);
                            const signatureImg = signatureSrc ? $('<img>').attr({
                                src: signatureSrc,
                                alt: 'Signature',
                                style: 'width:140px;height:76px;object-fit:contain;display:block'
                            })[0].outerHTML : '';
                            const action = step.dynamic_can ?
                                `<button class="btn btn-success nw-sign-tap" data-id="${Number(step.id)}">TAP APPROVE</button>` :
                                step.status === 'approved' ? (signatureImg ||
                                    '<b class="text-success">✓ Signed</b><small style="display:block;color:#64748b">Gambar TTD tidak tersedia</small>'
                                ) : nwPrEsc(step.status);
                            approvalHtml +=
                                `<div style="flex:1 1 150px;min-width:150px;text-align:center;display:grid;grid-template-rows:minmax(36px,auto) 88px minmax(36px,auto);align-items:center;padding:8px 4px"><div style="font-weight:600;overflow-wrap:anywhere">${nwPrEsc(step.step_name)}</div><div style="display:flex;align-items:center;justify-content:center">${action}</div><div class="nw-approval-note-wrap" style="overflow-wrap:anywhere"><div>${nwPrEsc(step.user_name)} ${an.btn}</div><small class="text-muted">${nwPrEsc(step.dynamic_divisi)}</small>${step.approved_at?`<div><small>${nwPrEsc(step.approved_at)}</small></div>`:''}${an.body}</div></div>`;
                        });
                    }
                    (res.dynamic_approval ? [] : res.approval_steps).forEach((step, index) => {

                        // =========================
                        // STATUS
                        // =========================
                        let isApproved = step.status === 'approved';
                        let isPending = !isApproved;

                        // =========================
                        // 🔥 FIX UTAMA (ANTI GAGAL)
                        // =========================
                        let canApprove = step.can_approve === true;
                        if (res.type_pengajuan === 'Finance') {
                            canApprove = !isApproved && [true, 1, '1', 'true'].includes(step.can_approve);
                        }
                        let userName = step.user?.name ?? step.user_name ?? '-';
                        if (res.type_pengajuan === 'Director') userName = $('<div>').text(userName + ' — ' + (step
                            .director_divisi || '-')).html();

                        // =========================
                        // IMAGE STEP
                        // =========================
                        // Gunakan ID user, bukan nomor urut approval.
                        // Jika ID belum tersedia di response, jangan menampilkan tanda tangan user lain.
                        // Utamakan ID yang valid, lalu cari berdasarkan user_name.
                        // Data approval lama sering hanya mempunyai user_name.
                        let approvalNameKey = String(step.user_name ?? step.user?.name ?? '')
                            .trim().replace(/\s+/g, ' ').toLocaleLowerCase();
                        // Prioritaskan pencocokan nama karena approval_steps.user sering null.
                        // Hanya pakai ID apabila nama pada step memang cocok dengan user terkait.
                        const mappedApprovalId = approvalUsernameToId[approvalNameKey] ?? null;
                        const relatedApprovalId = step.user?.id ?? null;
                        const approvalUserId = res.type_pengajuan === 'Director' ? step.director_user_id : (
                            mappedApprovalId ?? relatedApprovalId);
                        const hasUserImage = approvalUserId !== null &&
                            Object.prototype.hasOwnProperty.call(approvalImageVersions, String(
                                approvalUserId));
                        const stepImage = res.type_pengajuan === 'All Divisi' ? nwAllDivisiSignature(step) : (step
                            .assigned_signature || null);
                        if (isApproved && !hasUserImage) {
                            console.warn('Gambar approval belum ditemukan:', {
                                user_name: step.user_name,
                                user_id_terpetakan: mappedApprovalId,
                                file_yang_diharapkan: approvalUserId ?
                                    `/assets/${approvalUserId}.png` : '(nama tidak cocok / duplikat di users)'
                            });
                        }

                        let block = '';

                        // =========================
                        // APPROVED
                        // =========================
                        if (isApproved) {

                            block = `
                                    <div style="text-align:center;">
                                        <small>${step.step_name}</small><br>
                                        ${stepImage ? `<img src="${stepImage}" width="100" height="80"><br>` : ''}
                                        <small>${userName}</small>
                                    </div>
                                `;

                        }

                        // =========================
                        // PENDING (OPEN APPROVAL)
                        // =========================
                        else if (isPending) {

                            if (canApprove) {

                                block = `
                                            <div style="text-align:center;">
                                                <button class="btn btn-success btn-approve"
                                                    data-id="${step.id}"
                                                    style="padding:10px 16px; cursor:pointer;">
                                                    TAP APPROVE
                                                </button><br>
                                                <small>${step.step_name}</small><br>
                                                <small>${userName}</small>
                                            </div>
                                        `;

                            } else {

                                block = `
                                        <div style="text-align:center;">
                                            <span class="badge badge-secondary">Waiting</span><br>
                                            <small>${step.step_name}</small><br>
                                            <small>${userName}</small>
                                        </div>
                                    `;
                            }
                        }

                        if (res.type_pengajuan === 'Finance') {
                            const role = $('<div>').text(step.step_name || '-').html();
                            const name = $('<div>').text(userName).html();
                            const an = nwApprovalNote(step, res.id);
                            const financeImage = nwAllDivisiSignature({
                                status: step.status,
                                assigned_signature: step.finance_signature_url || step.assigned_signature
                            });
                            const action = isApproved ? (financeImage ?
                                    `<img src="${financeImage}" width="100" height="80" style="object-fit:contain" alt="Signature">` :
                                    '<span class="text-success">✓ Signed<br><small class="text-muted">Gambar TTD tidak tersedia</small></span>'
                                ) : canApprove ?
                                `<div><button type="button" class="btn btn-success btn-approve" data-id="${step.id}">${step.finance_revised?'TAP APPROVE (UPDATE)':'TAP APPROVE'}</button> <button type="button" class="btn btn-danger nw-fin-reject" data-step="${Number(step.id)}" data-parent="${Number(res.id)}">REJECT</button></div>` :
                                `<span class="badge ${step.status==='rejected'?'badge-danger':'badge-secondary'}">${step.status==='rejected'?'REJECTED — Waiting Revision':'Waiting'}</span><small style="display:block;margin-left:5px">${nwPrEsc(step.finance_approval_reason || '')}</small>`;
                            block =
                                `<div style="flex:1 1 150px;min-width:150px;text-align:center;display:grid;grid-template-rows:minmax(36px,auto) 88px minmax(36px,auto);align-items:center;padding:8px 4px"><small style="font-weight:600">${role}</small><div style="display:flex;align-items:center;justify-content:center">${action}</div><div class="nw-approval-note-wrap" style="overflow-wrap:anywhere"><small>${name} ${an.btn}</small>${an.body}</div></div>`;
                        }

                        if (res.type_pengajuan === 'Director') {
                            const note = $('<div>').text(step.director_note || '').html();
                            const an = nwApprovalNote(step, res.id);
                            const noteUI = isApproved ? (note ?
                                    `<div style="white-space:pre-wrap;overflow-wrap:anywhere;text-align:left;margin-top:8px"><b>Note:</b> ${note}</div>` :
                                    '') : canApprove ?
                                `<button type="button" class="btn btn-outline-secondary btn-sm director-note-toggle" style="margin-top:8px">+ Note</button><textarea class="form-control director-approval-note" data-step="${step.id}" maxlength="2000" rows="3" style="display:none;margin-top:6px" placeholder="Isi di sini / kosongkan jika tidak ada"></textarea>` :
                                '';
                            const directorTitle = $('<div>').text(step.step_name || '-').html();
                            const directorDept = $('<div>').text(step.director_divisi || '-').html();
                            const directorName = $('<div>').text(step.user?.name ?? step.user_name ?? '-').html();
                            const signature = isApproved ? (step.director_signature ?
                                    `<img src="${step.director_signature}" width="100" height="80" style="object-fit:contain" alt="Signature">` :
                                    '<span class="text-success">✓ Signed — signature belum tersedia</span>') :
                                canApprove ?
                                `<button class="btn btn-success btn-approve" data-id="${step.id}" style="padding:10px 16px;cursor:pointer">TAP APPROVE</button>` :
                                `<span class="badge badge-secondary">Waiting</span>`;
                            block =
                                `<div style="min-width:0;flex:1;border:1px solid #cbd5e1;padding:12px;text-align:center"><div><b>${directorTitle}</b></div><div>${directorDept}</div><div style="min-height:80px;display:flex;align-items:center;justify-content:center">${signature}</div><div class="nw-approval-note-wrap"><div>${directorName} ${an.btn}</div>${an.body}</div></div>`;
                        }
                        approvalHtml += block;
                    });

                    // =========================
                    // CLOSE WRAPPER
                    // =========================
                    approvalHtml += `
                                        </div>
                                    </div>
                                `;

                    // =========================
                    // RENDER FINAL
                    // =========================
                    $('#view-content').html(contentHtml + (res.type_pengajuan === 'All Divisi' && res.pr_items ?
                        nwAttachmentGrid(res.files || []) : '') + approvalHtml); $('#view-content .nw-pr-print').on('click',
                        function() {
                            const mode = this.dataset.mode;
                            const win = window.open('', '_blank');
                            if (!win) {
                                alert('Izinkan pop-up untuk mencetak dokumen.');
                                return;
                            }
                            const source = document.querySelector('#view-content');
                            const clone = source.cloneNode(true);
                            clone.querySelectorAll('select,input,textarea').forEach(el => {
                                const label = el.tagName === 'SELECT' ? (el.value ? el.options[el.selectedIndex]
                                    .text : 'Pending') : el.value;
                                const span = document.createElement('span');
                                span.textContent = label;
                                el.replaceWith(span);
                            });
                            clone.querySelectorAll('.nw-sign-tap,.btn-approve').forEach(el => {
                                const span = document.createElement('span');
                                span.textContent = 'Pending';
                                el.replaceWith(span);
                            });
                            clone.querySelectorAll('button,.nw-pr-print-menu,.nw-pr-actions').forEach(el => el.remove());
                            win.document.title = mode === 'pdf' ? 'Pengajuan - Save as PDF' : 'Pengajuan - Direct Print';
                            const style = win.document.createElement('style');
                            style.textContent =
                                `@page{size:A3 landscape;margin:10mm}body{font:12px Arial;color:#111;margin:0} .nw-pr-document{width:100%} .nw-pr-letterhead{display:grid;grid-template-columns:1fr 1.4fr 1fr;align-items:center;gap:12px;margin-bottom:15px} .nw-pr-letterhead img{width:220px;height:80px;object-fit:contain;filter:brightness(.45)} .nw-pr-letterhead h2{text-align:center} .nw-pr-head-right{justify-self:end} .nw-pr-need{border:1px solid #111;padding:10px;min-width:150px} .nw-pr-need span{display:block;text-align:right;margin-top:10px} .nw-pr-meta{display:grid;grid-template-columns:1fr 1fr;border:1px solid #111;margin-bottom:12px} .nw-pr-meta>div{padding:8px;white-space:pre-wrap;overflow-wrap:anywhere} .nw-pr-meta>div:first-child{border-right:1px solid #111} .nw-pr-note{grid-column:1/-1;border-top:1px solid #111} .nw-pr-detail-scroll{overflow:visible} table{width:100%;border-collapse:collapse;table-layout:auto} th,td{border:1px solid #111;padding:6px;white-space:normal;overflow-wrap:anywhere;vertical-align:top} td:nth-child(6),td:nth-child(13){white-space:pre-wrap;max-width:180px} thead{display:table-header-group} tfoot{display:table-row-group;font-weight:bold;text-align:right} tr{break-inside:avoid} a{color:#111;text-decoration:none} h5{font-size:15px} @media print{body{margin:0}body.nw-short-print{min-height:270mm;display:flex;align-items:center;justify-content:center}body.nw-short-print>div{width:100%}}`;
                            win.document.head.appendChild(style);
                            win.document.body.appendChild(win.document.importNode(clone, true));
                            if (res.request_type !== 'photo_request' && (res.pr_items || []).length <= 4 && win.document
                                .body.scrollHeight < 650) win.document.body.classList.add("nw-short-print");
                            const images = Array.from(win.document.images);
                            Promise.all(images.map(img => img.complete ? Promise.resolve() : new Promise(resolve => {
                                img.onload = resolve;
                                img.onerror = resolve;
                            }))).then(() => {
                                win.focus();
                                win.print();
                            });
                        });
                    $('#view-meta .nw-fin-excel').on('click', async function() {
                        if (typeof ExcelJS === 'undefined') return Swal.fire('Library ExcelJS belum tersedia');
                        const button = this; button.disabled = true;
                        try {
                        const paid = (res.details || []).filter(r => Number(r.total_harga) > 0);
                        const holds = res.finance_pdf_hold_rows || [];
                        const num = v => v == null || v === '' || !Number.isFinite(Number(v)) ? null : Number(v);
                        const txt = v => String(v ?? '').replace(/[\x00-\x08\x0B\x0C\x0E-\x1F\uFFFE\uFFFF]/g,'');
                        const sum = rows => rows.reduce((a,r)=>a+(num(r.amount) ?? 0),0);
                        const payment = [['PAYMENT REQUEST', 'Finance #'+res.id], ['Tanggal',txt(res.meta?.tanggal),'Type',txt(res.meta?.type_pembayaran)], [], ['No','Date','NO PO','NO INV / SPK','TYPE BIAYA','NO TELP','Nama Barang/Item/Jasa','QTY','Harga Satuan','Total Harga','Approval Status'], ...paid.map((r,i)=>[i+1,txt(r.date),txt(r.no_po),txt(r.no_inv),txt(r.type_biaya),txt(r.no_telp),txt(r.nama_barang),num(r.qty),num(r.harga_satuan),num(r.total_harga),txt(r.approval_status)]), [], ['Grand Total Payment',null,null,null,null,null,null,null,null,paid.reduce((a,r)=>a+Number(r.total_harga),0)]];
                        const hold = [['HOLD PAYMENT LIST','Finance #'+res.id], ['Snapshot',res.finance_pdf_snapshot_id ? 'DR-FIN-'+res.finance_pdf_snapshot_id : 'N/A'], [], ['No','Source','Date','NO PO','NO INV / SPK','TYPE BIAYA','Nama Barang/Item/Jasa','Hold Amount'], ...holds.map((r,i)=>[i+1,txt(r.source),txt(r.date),txt(r.po),txt(r.ref),txt(r.category),txt(r.item),num(r.amount) ?? 'N/A']), [], ['Total HOLD Excel',null,null,null,null,null,null,sum(holds.filter(r=>r.source==='Excel'))], ['Total HOLD SPK',null,null,null,null,null,null,sum(holds.filter(r=>r.source==='SPK'))], ['Grand Total HOLD (known)',null,null,null,null,null,null,sum(holds)], [!res.finance_pdf_snapshot_id?'Snapshot tidak tersedia; HOLD historis tidak dapat dipastikan.':holds.length===0?'Tidak ada HOLD pada snapshot.':'HOLD tidak termasuk pembayaran. N/A tidak termasuk total.']];
                        const wb = new ExcelJS.Workbook();
                        let logoId = null;
                        const logo = document.querySelector('#view-meta img');
                        if (logo) {
                            try {
                                if (logo.decode) await logo.decode();
                                const canvas = document.createElement('canvas');
                                canvas.width = logo.naturalWidth; canvas.height = logo.naturalHeight;
                                canvas.getContext('2d').drawImage(logo,0,0);
                                logoId = wb.addImage({base64:canvas.toDataURL('image/png'),extension:'png'});
                            } catch(e) { console.warn('Logo Excel unavailable',e); }
                        }
                        const border = {style:'thin',color:{argb:'FFB7C3D0'}};
                        const fill = color => ({type:'pattern',pattern:'solid',fgColor:{argb:color}});
                        const add = (name, title, rows, widths, moneyCols) => {
                            const n=widths.length;
                            const ws=wb.addWorksheet(name,{properties:{outlineLevelRow:1,outlineProperties:{summaryBelow:false}},views:[{state:'frozen',xSplit:0,ySplit:5,topLeftCell:'A6',activeCell:'A6',showGridLines:false}],pageSetup:{paperSize:9,orientation:'landscape'}});
                            ws.columns=widths.map(width=>({width}));
                            ws.mergeCells(1,1,2,2); ws.mergeCells(1,3,2,n);
                            ws.getCell('A1').value=logoId===null?'NewWicker':'';
                            ws.getCell('A1').font={bold:true,size:16,color:{argb:'FF8C795B'}};
                            if(logoId!==null) ws.addImage(logoId,'A1:B2');
                            ws.getCell('C1').value=title; ws.getCell('C1').font={bold:true,size:20,color:{argb:'FF293C50'}};
                            ws.getCell('C1').alignment={horizontal:'center',vertical:'middle'};
                            ws.getRow(1).height=24; ws.getRow(2).height=24;
                            ws.mergeCells(3,1,3,n); ws.getCell('A3').value='PT. NewWicker Indonesia | Finance #'+res.id+' | Tanggal: '+txt(res.meta?.tanggal)+' | Type: '+txt(res.meta?.type_pembayaran);
                            ws.getCell('A3').font={bold:true,size:11};
                            rows.forEach((values,i)=>{
                                const row=ws.getRow(i+5); values.forEach((v,j)=>{if(v!==null && v!==undefined) row.getCell(j+1).value=typeof v==='string'?txt(v):v;});
                                const header=i===0, total=/^(Grand Total|Total HOLD)/i.test(txt(values[0]));
                                row.height=header?30:22;
                                for(let c=1;c<=n;c++) {
                                    const cell=row.getCell(c); cell.border={top:border,bottom:border,left:border,right:border};
                                    cell.fill=fill(header?'FF293C50':total?'FFDCE7F0':i%2?'FFFFFFFF':'FFF3F6F9');
                                    cell.font={name:'Calibri',size:11,bold:header||total,color:{argb:header?'FFFFFFFF':'FF172334'}};
                                    cell.alignment={vertical:'middle',wrapText:true,horizontal:moneyCols.includes(c-1)?'right':'left'};
                                    if(moneyCols.includes(c-1)&&typeof cell.value==='number') cell.numFmt='#,##0.00';
                                }
                            });
                            return ws;
                        };
                        add('PAYMENT','PAYMENT REQUEST',payment.slice(3),[8,15,20,30,24,20,65,12,20,22,20],[8,9]);
                        add('HOLD','PAYMENT REQUEST - HOLD',hold.slice(3),[8,15,15,20,30,24,65,24],[7]);
                        const groups=new Map();
                        paid.forEach(r=>{
                            const name=txt(r.nama_barang).replace(/\s*\((?:KASBON|PELUNASAN)\)\s*$/i,'').trim().replace(/\s+/g,' ').toUpperCase() || '(TANPA NAMA)';
                            if(!groups.has(name)) groups.set(name,[]); groups.get(name).push(r);
                        });
                        const summary=[['No','Nama Barang/Item/Jasa','Date','NO PO','Keterangan','NO INV / SPK','Jumlah / QTY','TYPE BIAYA','Harga Satuan','Total Harga','Jumlah Item','Total Payment','NO TELP','Approval Status']];
                        const blocks=[];
                        let index=0;
                        for(const [name,items] of groups){
                            const first=summary.length+5;
                            const total=items.reduce((a,r)=>a+Number(r.total_harga),0);
                            items.forEach((r,i)=>summary.push([i===0?++index:'',i===0?name:'',txt(r.date),txt(r.no_po),txt(r.nama_barang),txt(r.no_inv),num(r.qty),txt(r.type_biaya),num(r.harga_satuan),num(r.total_harga),i===0?items.length:'',i===0?total:'',txt(r.no_telp),txt(r.approval_status)]));
                            blocks.push([first,summary.length+4]);
                        }
                        const grand=paid.reduce((a,r)=>a+Number(r.total_harga),0);
                        summary.push(['Grand Total Payment','','','','','','','','',grand,'',grand,'','']);
                        const ws=add('PAYMENT SUMMARY','PAYMENT REQUEST - SUMMARY',summary,[8,40,15,20,50,30,12,24,20,22,13,24,20,20],[8,9,11]);
                        ws.properties.outlineLevelRow=0;
                        const summaryBorder={style:'thin',color:{argb:'FFB8C5D1'}};
                        for(const [first,last] of blocks){
                            for(const col of [1,2,11,12]){
                                if(last>first) ws.mergeCells(first,col,last,col);
                                const cell=ws.getRow(first).getCell(col);
                                cell.fill=fill('FFDCE7F0');
                                cell.font={name:'Calibri',size:11,bold:true,color:{argb:'FF172334'}};
                                cell.alignment={vertical:'middle',horizontal:col===12?'right':col===2?'left':'center',wrapText:true};
                                cell.border={top:summaryBorder,bottom:summaryBorder,left:summaryBorder,right:summaryBorder};
                                if(col===12) cell.numFmt='#,##0.00';
                            }
                        }
                        const buffer=await wb.xlsx.writeBuffer();
                        const verify=new ExcelJS.Workbook(); await verify.xlsx.load(buffer);
                        if(verify.worksheets.length!==3 || verify.getWorksheet('PAYMENT').getCell('A5').value!=='No' || verify.getWorksheet('PAYMENT SUMMARY').getCell('A5').value!=='No') throw new Error('Validasi workbook gagal');
                        const url=URL.createObjectURL(new Blob([buffer],{type:'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'}));
                        const a=document.createElement('a');a.href=url;a.download='Finance-'+res.id+'-Payment-Hold-Summary.xlsx';document.body.appendChild(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),30000);
                        } catch(e) { console.error(e); Swal.fire('Export Excel gagal',String(e.message||e),'error'); } finally {button.disabled=false;}
                    });
                    $('#view-meta .nw-fin-pdf').on('click', function() {
                        const win = window.open('', '_blank');
                        if (!win) return Swal.fire('Izinkan pop-up untuk mencetak PDF');
                        const e = v => String(v ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
                        const money = v => v == null ? 'N/A' : 'Rp '+Number(v).toLocaleString('id-ID');
                        const paid = (res.details || []).filter(r=>Number(r.total_harga)>0);
                        const holds = res.finance_pdf_hold_rows || [];
                        const total = paid.reduce((a,r)=>a+Number(r.total_harga),0);
                        const holdTotal = source => holds.filter(r=>r.source===source && r.amount!=null).reduce((a,r)=>a+Number(r.amount),0);
                        const logo = document.querySelector('#view-meta img')?.src || '';
                        const head = title => `<header class="doc-head"><div>${logo ? `<img src="${e(logo)}" alt="NewWicker">` : '<strong>NewWicker</strong>'}</div><h1>${title}</h1><div></div></header><div class="meta"><span><b>Tanggal:</b> ${e(res.meta?.tanggal ?? '-')}</span><span><b>Nomor:</b> ${e(res.meta?.nomor ?? '-')}</span><span><b>Type:</b> ${e(res.meta?.type_pembayaran ?? '-')}</span></div><p class="ref">Finance #${e(res.id)} | Draft: ${res.finance_pdf_snapshot_id ? 'DR-FIN-'+e(res.finance_pdf_snapshot_id) : 'N/A'}</p>`;
                        const table = (headers, rows) => `<table><thead><tr>${headers.map(h=>`<th>${e(h)}</th>`).join('')}</tr></thead><tbody>${rows.map(r=>`<tr>${r.map(v=>`<td>${e(v)}</td>`).join('')}</tr>`).join('')}</tbody></table>`;
                        win.document.write(`<!doctype html><html><head><title>Finance-${e(res.id)}</title><style>@page{size:A4 landscape;margin:12mm}body{font:11px Arial;color:#172334}h1{font-size:22px;text-align:center;margin:0;color:#111}.doc-head{display:grid;grid-template-columns:1fr 1.6fr 1fr;align-items:center;border-bottom:1px solid #cbd5e1;padding-bottom:12px;margin-bottom:12px}.doc-head img{height:65px;max-width:100%;object-fit:contain}.meta{display:flex;gap:24px;flex-wrap:wrap;color:#111}.ref{color:#475569;margin:8px 0 14px}body{-webkit-print-color-adjust:exact;print-color-adjust:exact}table{width:100%;border-collapse:collapse;table-layout:auto}th,td{border:1px solid #aab4c0;padding:6px;overflow-wrap:anywhere}th{background:#2d3d4d;color:#fff;text-align:left}tbody tr:nth-child(even){background:#f7f9fb}section.hold h1{color:#9b2525}thead{display:table-header-group}tr{break-inside:avoid}section.hold{break-before:page;page-break-before:always}h3{text-align:right}p{line-height:1.5}</style></head><body>${head('PAYMENT REQUEST')}${table(['No','Date','PO','Invoice / SPK','Type Biaya','Item','Qty','Unit Price','Total'],paid.map((r,i)=>[i+1,r.date,r.no_po,r.no_inv,r.type_biaya,r.nama_barang,r.qty,money(r.harga_satuan),money(r.total_harga)]))}<h3>Grand Total Payment: ${money(total)}</h3><section class="hold">${head('HOLD PAYMENT LIST')}${!res.finance_pdf_snapshot_id?'<p>Snapshot Finance Draft tidak tersedia; daftar HOLD historis tidak dapat dipastikan.</p>':holds.length===0?'<p>Tidak ada HOLD pada snapshot yang tersedia.</p>':''}${table(['No','Source','Date','PO','Invoice / SPK','Type Biaya','Item','Hold Amount'],holds.map((r,i)=>[i+1,r.source,r.date,r.po,r.ref,r.category,r.item,money(r.amount)]))}<h3>Total Hold Excel (known): ${money(holdTotal('Excel'))}</h3><h3>Total Hold SPK (known): ${money(holdTotal('SPK'))}</h3><h3>Total Hold (known): ${money(holdTotal('Excel')+holdTotal('SPK'))}</h3>${holds.some(r=>r.amount==null)?'<p>N/A: nominal original tidak tersedia; tidak termasuk total HOLD.</p>':''}<p>HOLD tidak termasuk Grand Total Payment. Daftar HOLD berdasarkan snapshot saat submit.</p></section></body></html>`);
                        win.document.close();
                        const images = Array.from(win.document.images);
                        Promise.all(images.map(img => img.decode ? img.decode().catch(()=>{}) : Promise.resolve())).then(()=>{ if (!win.closed) { win.focus(); win.print(); } });
                    });
                    if (res.can_create_payment) nwInlinePR = res; initImageViewer();
                }
            });

            }

            function initImageViewer() {
                document.querySelectorAll('.image-wrapper').forEach(wrapper => {

                    const img = wrapper.querySelector('.zoomable');
                    const rotateBtn = wrapper.querySelector('.btn-rotate');

                    if (!img) return;

                    let scale = 1;
                    let rotation = 0;
                    let posX = 0;
                    let posY = 0;

                    let isDragging = false;
                    let startX, startY;

                    function update() {
                        img.style.transform =
                            `translate(${posX}px, ${posY}px) scale(${scale}) rotate(${rotation}deg)`;

                        setTimeout(() => {
                            if (rotation % 180 !== 0) {
                                wrapper.style.height = img.offsetWidth + 'px';
                            } else {
                                wrapper.style.height = img.offsetHeight + 'px';
                            }
                        }, 30);
                    }

                    rotateBtn?.addEventListener('click', (e) => {
                        e.stopPropagation();
                        rotation += 90;
                        scale = 1;
                        posX = 0;
                        posY = 0;
                        update();
                    });

                    wrapper.addEventListener('wheel', (e) => {
                        e.preventDefault();
                        let delta = e.deltaY > 0 ? -0.1 : 0.1;
                        scale += delta;
                        if (scale < 1) scale = 1;
                        if (scale > 4) scale = 4;
                        update();
                    });

                    img.addEventListener('dblclick', () => {
                        scale = 1;
                        rotation = 0;
                        posX = 0;
                        posY = 0;
                        update();
                    });

                    img.addEventListener('mousedown', (e) => {
                        if (scale <= 1) return;
                        isDragging = true;
                        startX = e.clientX - posX;
                        startY = e.clientY - posY;
                        img.style.cursor = 'grabbing';
                    });

                    window.addEventListener('mousemove', (e) => {
                        if (!isDragging) return;
                        posX = e.clientX - startX;
                        posY = e.clientY - startY;
                        update();
                    });

                    window.addEventListener('mouseup', () => {
                        isDragging = false;
                        img.style.cursor = 'grab';
                    });

                });
            }

            function excelDateToJSDate(serial) {
                let utc_days = Math.floor(serial - 25569);
                let utc_value = utc_days * 86400;
                let date_info = new Date(utc_value * 1000);
                let day = String(date_info.getDate()).padStart(2, '0');
                let month = String(date_info.getMonth() + 1).padStart(2, '0');
                let year = date_info.getFullYear();
                return `${day}/${month}/${year}`;
            }

            function isExcelDate(value) {
                return typeof value === 'number' && value > 30000 && value < 60000;
            }

            function extractMeta(data) {
                let tanggal = '';
                let nomor = '';
                let type = '';

                function getNextValue(row, start) {
                    for (let j = start + 1; j < row.length; j++) {
                        let v = row[j];
                        if (v && v !== ':' && v !== '') return v;
                    }
                    return '';
                }
                data.forEach(row => {
                    row.forEach((cell, i) => {
                        if (typeof cell !== 'string') return;
                        let val = cell.toLowerCase().trim();
                        if (val.includes('tanggal') && !tanggal) tanggal = getNextValue(row, i);
                        if (val.includes('nomor') && !nomor) nomor = getNextValue(row, i);
                        if (val.includes('type pembayaran') && !type) type = getNextValue(row, i);
                    });
                });
                if (typeof tanggal === 'number') tanggal = excelDateToJSDate(tanggal);
                return {
                    tanggal,
                    nomor,
                    type
                };
            }

            function findHeaderRow(data) {
                for (let i = 0; i < data.length; i++) {
                    let row = data[i].join(' ').toLowerCase();
                    if (row.includes('no') && row.includes('date')) return i;
                }
                return 0;
            }

            function renderExcel(data) {
                let thead = $('#excel-table thead');
                let tbody = $('#excel-table tbody');
                thead.html('');
                tbody.html('');
                let headerIndex = findHeaderRow(data);
                let headers = data[headerIndex] || [];
                let headHtml = '<tr>';
                headers.forEach(h => headHtml += `<th>${h ?? ''}</th>`);
                headHtml += '</tr>';
                thead.html(headHtml);
                for (let i = headerIndex + 1; i < data.length; i++) {
                    let row = data[i];
                    if (!row || row.length === 0) continue;
                    let tr = '<tr>';
                    row.forEach(cell => {
                        if (isExcelDate(cell)) cell = excelDateToJSDate(cell);
                        tr += `<td>${cell ?? ''}</td>`;
                    });
                    tr += '</tr>';
                    tbody.append(tr);
                }
            }

            function extractTotals(data) {
                let transfer = 0;
                let grand = 0;
                data.forEach(row => {
                    if (!row) return;
                    row.forEach(cell => {
                        if (typeof cell === 'string' && cell.toLowerCase().includes('transfer')) {
                            let nums = row.filter(v => typeof v === 'number' || /\d/.test(v));
                            if (nums.length >= 2) {
                                transfer = parseNumber(nums[nums.length - 2]);
                                grand = parseNumber(nums[nums.length - 1]);
                            }
                        }
                    });
                });
                return {
                    transfer,
                    grand
                };
            }

            function parseNumber(val) {
                if (!val) return 0;
                return parseFloat(val.toString().replace(/[^0-9]/g, '')) || 0;
            }

            function convertDate(value) {
                if (!value) return null;
                if (typeof value === 'number') return excelDateToJSDate(value);
                if (typeof value === 'string') return value;
                return value;
            }

            function formatRupiah(angka) {
                if (!angka) return '0';
                return Number(angka).toLocaleString('id-ID');
            }
            $(document).ready(function() {

                let pengajuanId = getQueryParam('ref') || getQueryParam('pengajuan_id');

                if (pengajuanId && /^[1-9]\d*$/.test(pengajuanId)) {

                    console.log('AUTO OPEN:', pengajuanId);

                    // 🔥 trigger function yang sama kayak klik tombol
                    openPengajuanDetail(pengajuanId);

                }

            });

            // =========================
            // 🔥 CLICK APPROVE
            // =========================
            $(document).on('click', '.director-decision', function() {
                const box = $(this).closest('.director-choice');
                const selected = $(this).data('status');
                const status = box.attr('data-status') === selected ? 'pending' : selected;
                box.attr('data-status', status);
                const scope = box.closest('table');
                let acc = 0,
                    reject = 0;
                scope.find('.director-choice').each(function() {
                    const n = Number(this.dataset.total || 0);
                    if (this.dataset.status === 'approved') acc += n;
                    if (this.dataset.status === 'rejected') reject += n;
                });
                $('.director-live-total').text('Selected ACC: Rp ' + acc.toLocaleString('id-ID') + ' | Reject: Rp ' +
                    reject.toLocaleString('id-ID'));

                box.find('.director-decision').each(function() {
                    const active = $(this).data('status') === status;
                    const color = $(this).data('status') === 'approved' ? 'success' : 'danger';
                    $(this).removeClass('active btn-success btn-danger btn-outline-success btn-outline-danger')
                        .addClass(active ? 'btn-' + color : 'btn-outline-' + color).attr('aria-pressed', String(
                            active));
                });
                box.find('.director-choice-label').removeClass('text-muted text-success text-danger').addClass(
                        status === 'approved' ? 'text-success' : status === 'rejected' ? 'text-danger' : 'text-muted')
                    .text(status === 'approved' ? 'Selected: Approved' : status === 'rejected' ? 'Selected: Rejected' :
                        '');
            });
            $(document).on('click', '.director-save-dates', function() {
                $.post('/kreditor/director/' + $(this).data('id') + '/dates', {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    estimate_payment_date: $('#director-estimate').val()
                }).done(() => Swal.fire('Saved', '', 'success')).fail(x => Swal.fire('Gagal', x.responseJSON
                    ?.message || 'Error', 'error'));
            });
            $(document).on('click', '.director-note-toggle', function() {
                $(this).next('textarea').toggle().filter(':visible').focus();
            });
            $(document).off('click.nwFinanceRevision').on('click.nwFinanceRevision', '.nw-fin-price,.nw-fin-reject',
                async function(e) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    const button = this,
                        price = button.classList.contains('nw-fin-price'),
                        d = button.dataset;
                    const result = await Swal.fire({
                        title: price ? 'Revisi Estimasi Harga Satuan' : 'Reject Pengajuan',
                        input: price ? 'number' : 'textarea',
                        inputValue: price ? d.price : '',
                        inputAttributes: price ? {
                            min: '0',
                            step: '0.01'
                        } : {
                            maxlength: '2000'
                        },
                        showCancelButton: true,
                        inputValidator: v => String(v).trim() === '' ? 'Wajib diisi' : undefined
                    });
                    if (!result.isConfirmed) return;
                    button.disabled = true;
                    try {
                        await $.post('/pengajuan/approve/' + d.step, {
                            finance_action: price ? 'price' : 'reject',
                            detail_id: price ? d.row : undefined,
                            price: price ? result.value : undefined,
                            note: price ? undefined : result.value,
                            _token: $('meta[name="csrf-token"]').attr('content')
                        });
                        openPengajuanDetail(d.parent);
                    } catch (xhr) {
                        Swal.fire('Gagal', xhr.responseJSON?.message || 'Tidak dapat menyimpan', 'error');
                    } finally {
                        button.disabled = false;
                    }
                });

            function nwFinDecision(box, status) {
                box.attr('data-status', status);
                box.find('.nw-fin-decision').each(function() {
                    const color = this.dataset.status === 'approved' ? 'success' : 'danger';
                    $(this).removeClass('btn-success btn-danger btn-outline-success btn-outline-danger').addClass(
                        'btn-' + (this.dataset.status === status ? '' : 'outline-') + color);
                });
                box.find('.nw-fin-remark').toggle(status === 'rejected');
                if (status !== 'rejected') box.find('.nw-fin-remark').val('');
                let acc = 0,
                    reject = 0;
                $('#view-content .nw-fin-choice').each(function() {
                    if (this.dataset.status === 'approved') acc += Number(this.dataset.total);
                    if (this.dataset.status === 'rejected') reject += Number(this.dataset.total);
                });
                $('#view-content .nw-fin-totals').text('ACC: ' + formatRupiah(acc) + ' | Reject: ' + formatRupiah(reject));
            }
            $(document).on('click', '.nw-fin-decision', function() {
                nwFinDecision($(this).closest('.nw-fin-choice'), this.dataset.status);
            });
            $(document).on('click', '.nw-fin-check-all', function() {
                $('#view-content .nw-fin-choice').has('.nw-fin-decision').each(function() {
                    nwFinDecision($(this), 'approved');
                });
            });
            $(document).on('click', '.nw-fin-uncheck-all', function() {
                $('#view-content .nw-fin-choice').has('.nw-fin-decision').each(function() {
                    nwFinDecision($(this), 'pending');
                });
            });
            $(document).on('click', '.btn-approve', function() {

                let id = $(this).data('id');
                const finRows = $('#view-content .nw-fin-choice').has('.nw-fin-decision');
                if (finRows.toArray().some(el => !['approved', 'rejected'].includes(el.dataset.status))) {
                    Swal.fire('Lengkapi keputusan', 'Pilih ACC atau Reject setiap item', 'warning');
                    return;
                }
                const financeDecisions = Object.fromEntries(finRows.toArray().map(function(el) {
                    return [el.dataset.row, {
                        status: el.dataset.status,
                        remark: $(el).find('.nw-fin-remark').val() || ''
                    }];
                }));

                Swal.fire({
                    title: 'Approve Pengajuan?',
                    text: 'Apakah Anda yakin ingin menyetujui pengajuan ini?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Approve',
                    confirmButtonColor: '#198754',
                    focusCancel: true,
                    cancelButtonText: 'Batal'
                }).then((result) => {

                    if (result.isConfirmed) {

                        $.post('/pengajuan/approve/' + id, {
                                finance_item_decisions: financeDecisions,
                                item_decisions: Object.fromEntries($('.director-choice').map(function() {
                                    const id = $(this).data('row');
                                    return [
                                        [id, {
                                            status: $(this).attr('data-status'),
                                            remark: $('.director-remark[data-row="' +
                                                id + '"]').val() || ''
                                        }]
                                    ];
                                }).get()),
                                director_note: $('.director-approval-note[data-step="' + id + '"]').val() ||
                                    '',
                                _token: $('meta[name="csrf-token"]').attr('content')
                            })
                            .done(function(res) {

                                Swal.fire('Berhasil!', 'Data sudah di-approve', 'success')
                                    .then(() => location.reload());

                            })
                            .fail(function(xhr) {

                                let res = xhr.responseJSON;

                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal',
                                    text: res?.message || 'Tidak diizinkan'
                                });

                            });

                    }

                });

            });

            $('#btn-qr').on('click', function() {
                alert('Open QR Scanner'); // nanti bisa arahkan ke scanner
            });
            // Filter lokal: tidak mengubah data, API, atau approval.
            function applyPengajuanStatusFilter() {
                const status = $('#filter-status').val() || '';
                const keyword = String($('#search-pengajuan').val() || '').toLowerCase();
                let visibleNo = 0;
                $('#table-body tr[data-pengajuan-status]').each(function() {
                    const row = $(this);
                    const visible = (!status || row.attr('data-pengajuan-status') === status) &&
                        row.text().toLowerCase().includes(keyword);
                    row.toggle(visible);
                    if (visible) row.children('td').first().text(++visibleNo);
                });
            }
            $(document).on('change', '#filter-status', () => pgLoad(true));
            $('#search-pengajuan').on('keyup', applyPengajuanStatusFilter);


            // =========================
            // 🔥 CLOSE MODAL VIEW
            // =========================

            // helper format date
            function formatDate(date) {
                let d = new Date(date);
                return d.toLocaleString();
            }

            function formatDateTime(datetime) {
                if (!datetime) return '-';

                let d = new Date(datetime);

                let tanggal = d.toLocaleDateString('id-ID', {
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit'
                });

                let jam = d.toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit'
                });

                return `${tanggal} ${jam}`;
            }

            function formatDateOnly(date) {
                let d = new Date(date);
                let day = String(d.getDate()).padStart(2, '0');
                let month = String(d.getMonth() + 1).padStart(2, '0');
                let year = d.getFullYear();

                return `${day}/${month}/${year}`;
            }
        </script>
        <script>
            $(document).ready(function() {
                @if (session('error') || session('success'))
                    $('#modal-pengajuan').addClass('active');
                    $('.modal-body').scrollTop(0);
                @endif
            });
            // =========================
            // STORAGE FILE
            // =========================
            // =========================
            // GLOBAL STORAGE
            // =========================
            let allFiles = [];

            // =========================
            // PILIH DARI GALERI
            // =========================
            $('#galleryInput').on('change', function(e) {

                let files = Array.from(e.target.files);

                files.forEach(file => {
                    allFiles.push(file);
                });

                renderPreview();

            });

            // =========================
            // OPEN CAMERA
            // =========================
            $('#btn-camera').on('click', function() {

                $('#cameraInput').trigger('click');

            });

            // =========================
            // HASIL FOTO KAMERA
            // =========================
            $('#cameraInput').on('change', function(e) {

                let files = Array.from(e.target.files);

                files.forEach(file => {
                    allFiles.push(file);
                });

                renderPreview();

            });

            // =========================
            // PREVIEW
            // =========================
            async function renderPreview() {

                let container = $('#preview-container');

                container.html('');

                for (let index = 0; index < allFiles.length; index++) {

                    let file = allFiles[index];

                    await new Promise((resolve) => {

                        let reader = new FileReader();

                        reader.onload = function(e) {

                            let html = `
                                <div style="
                                    width:120px;
                                    position:relative;
                                ">

                                    <img
                                        src="${e.target.result}"
                                        loading="lazy"
                                        style="
                                            width:120px;
                                            height:120px;
                                            object-fit:cover;
                                            border-radius:10px;
                                            border:1px solid #ddd;
                                            cursor:pointer;
                                        "
                                        onclick="openZoom('${e.target.result}')"
                                    >

                                    <button
                                        type="button"
                                        class="remove-image"
                                        data-index="${index}"
                                        style="
                                            position:absolute;
                                            top:-8px;
                                            right:-8px;
                                            width:25px;
                                            height:25px;
                                            border:none;
                                            border-radius:50%;
                                            background:red;
                                            color:white;
                                            font-weight:bold;
                                            cursor:pointer;
                                        "
                                    >
                                        ×
                                    </button>

                                </div>
                            `;

                            container.append(html);

                            // kasih jeda kecil supaya browser napas
                            setTimeout(resolve, 30);
                        };

                        reader.readAsDataURL(file);

                    });

                }

            }
            // =========================
            // REMOVE IMAGE
            // =========================
            $(document).on('click', '.remove-image', function() {

                let index = $(this).data('index');

                allFiles.splice(index, 1);

                renderPreview();

            });
            // =========================
            // SYNC INPUT FILES
            // =========================
            function syncFiles() {

                let dt = new DataTransfer();

                allFiles.forEach(file => {
                    dt.items.add(file);
                });

                $('#cameraInput')[0].files = dt.files;

            }

            // =========================
            // RENDER PREVIEW
            // =========================
            function renderPreview() {

                $('#preview-container').html('');

                allFiles.forEach((file, index) => {

                    let reader = new FileReader();

                    reader.onload = function(e) {

                        let html = `
                            <div style="
                                width:120px;
                                position:relative;
                            ">

                                <img
                                    src="${e.target.result}"
                                    style="
                                        width:120px;
                                        height:120px;
                                        object-fit:cover;
                                        border-radius:10px;
                                        border:1px solid #ddd;
                                        cursor:pointer;
                                    "
                                    onclick="openZoom('${e.target.result}')"
                                >

                                <button
                                    type="button"
                                    class="remove-image"
                                    data-index="${index}"
                                    style="
                                        position:absolute;
                                        top:-8px;
                                        right:-8px;
                                        width:25px;
                                        height:25px;
                                        border:none;
                                        border-radius:50%;
                                        background:red;
                                        color:white;
                                        font-weight:bold;
                                        cursor:pointer;
                                    "
                                >
                                    ×
                                </button>

                            </div>
                        `;

                        $('#preview-container').append(html);

                    };

                    reader.readAsDataURL(file);

                });

            }

            // =========================
            // REMOVE IMAGE
            // =========================
            $(document).on('click', '.remove-image', function() {

                let index = $(this).data('index');

                allFiles.splice(index, 1);

                syncFiles();
                renderPreview();

            });

            function openZoom(src) {
                document.getElementById('modalImg').src = src;
                document.getElementById('imageModal').style.display = 'flex';
            }

            function closeZoom() {
                document.getElementById('imageModal').style.display = 'none';
            }
            $(document).on('click', '.btn-approve-all', function() {

                let id = $(this).data('id');

                Swal.fire({
                    title: 'Approve Pengajuan?',
                    text: 'Apakah Anda yakin ingin menyetujui pengajuan ini?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Approve',
                    confirmButtonColor: '#198754',
                    focusCancel: true,
                    cancelButtonText: 'Batal'
                }).then((result) => {

                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: '/pengajuan/approve-all/' + id,
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },

                        success: function(res) {

                            Swal.fire('Berhasil!', res.message || 'Approved', 'success')
                                .then(() => location.reload());
                        },

                        error: function(xhr) {

                            console.log(xhr);

                            let res = xhr.responseJSON;

                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: res?.message || 'Tidak diizinkan'
                            });
                        }
                    });

                });

            });
            // submit pengajuan
            $(document).ready(function() {

                $(document).ready(function() {

                    $('#btn-submit').off('click').on('click', function(e) {

                        e.preventDefault();

                        let form = document.getElementById('form-pengajuan');

                        let formData = new FormData(form);
                        if (nwFullEditId) {
                            if ($('#nw-pr-type').val() === 'photo_request' && !nwEditPhotoCount && !
                                nwProposalFiles.length) {
                                Swal.fire('Tambahkan minimal satu foto', '', 'warning');
                                return;
                            }
                            for (const [key, value] of Array.from(formData.entries())) {
                                if (value instanceof File && !value.name && !value.size) {
                                    const retained = formData.getAll(key).filter(v => !(
                                        v instanceof File && !v.name && !v.size));
                                    formData.delete(key);
                                    retained.forEach(v => formData.append(key, v));
                                }
                            }
                            formData.set('full_edit', '1');
                            formData.set('_token', @json(csrf_token()));
                            nwProposalFiles.forEach(file => formData.append('proposal_images[]', file));
                            sendAjax('/pengajuan/approver-edit/' + nwFullEditId, formData);
                            return;
                        }

                        let type = $('[name="type_pengajuan"]').val();

                        console.log('AJAX jalan');

                        // 🔥 VALIDASI
                        if (!type) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Type wajib dipilih'
                            });
                            return;
                        }

                        // =========================
                        // ALL DIVISI
                        // =========================
                        if (type === 'Director') {
                            $('#director-rows .director-price').each(function() {
                                formData.set(this.name, this.value.replace(/\./g, ''));
                            });
                            $('#director-rows tr').each(function() {
                                const key = Number(this.dataset.directorKey);
                                (directorFiles.get(key) || []).forEach(entry => formData.append(
                                    `director_items[${key}][images][]`, entry.file));
                            });
                            sendAjax('/pengajuan/store', formData);
                            return;
                        }
                        if (type === 'All Divisi') {
                            if (!$('#nw-pr-type').val()) {
                                Swal.fire('Pilih Jenis Pengajuan', '', 'warning');
                                return;
                            }
                            if ($('#nw-pr-type').val() === 'photo_request') {
                                if (!nwProposalFiles.length) {
                                    Swal.fire('Tambahkan minimal satu foto', '', 'warning');
                                    return;
                                }
                                nwProposalFiles.forEach(file => formData.append('proposal_images[]',
                                    file));
                            }
                            sendAjax('/pengajuan/store', formData);

                            return;
                        }

                        // =========================
                        // FINANCE
                        // =========================
                        $('#excel-table .finance-cell[data-field=type_biaya]').trigger('change');
                        if ($('#excel-table .fd-row [data-field="type_biaya"]').toArray().some(el => !el
                                .value.trim())) {
                            Swal.fire('Lengkapi TYPE BIAYA setiap Draft Finance', '', 'warning');
                            return;
                        }
                        // Keep held Excel rows in the payload for saved-draft verification.
                        // The controller excludes them only when creating the final request.
                        const payableTotal = excelDetails.reduce((sum, d) => sum + Number(d.total_harga || 0), 0)
                            + [...spkfSelected.values()].reduce((sum, v) => sum + Number(v.payment_request_amount || 0), 0)
                            + [...fdSelected.values()].reduce((sum, v) => sum + Number(v.amount || 0), 0);
                        if (!(payableTotal > 0)) {
                            Swal.fire('Tidak ada pembayaran positif', 'Gunakan Simpan Draft Finance jika semua item di-Hold.', 'warning');
                            return;
                        }
                        if (!financeDraftId && excelDetails.some(d => Number(d.total_harga || 0) > 0) && !String(excelMeta?.nomor ?? '').trim()) {
                            Swal.fire('Metadata Excel tidak lengkap', 'Nomor Excel tidak tersedia. Import ulang file Excel asli sebelum submit.', 'warning');
                            return;
                        }
                        formData.set('meta_json', JSON.stringify(excelMeta || []));
                        formData.set('details_json', JSON.stringify(excelDetails || []));
                        formData.set('approval_json', JSON.stringify(excelApproval || []));
                        fdSelected.forEach((v, id) => formData.append('vendor_ids[]', id));
                        formData.set('vendor_edits', JSON.stringify(Object.fromEntries(fdEdits)));
                        if (spkfBusy.size || [...spkfSelected.values()].some(v => !v.type_biaya
                        .trim())) {
                            Swal.fire('Tunggu adjustment atau lengkapi TYPE BIAYA', '', 'warning');
                            return;
                        }
                        formData.set('spk_rows', JSON.stringify([...spkfSelected.values()].map(v => ({
                            draft_id: v.draft_id,
                            spk_id: v.spk_id,
                            payment_id: v.payment_id,
                            amount: v.payment_request_amount,
                            pending: !!v.pending,
                            original_recon: v.original_recon,
                            original_hold: v.original_hold,
                            original_remaining: v.pending ? v.remaining : null,
                            type_biaya: v.type_biaya
                        }))));

                        if(financeDraftId){
                            formData.set('finance_draft_id',financeDraftId);
                            formData.set('finance_draft_version',financeDraftVersion);
                            formData.set('finance_draft_state',JSON.stringify(financeDraftState()));
                        }
                        $('#btn-submit,#finance-draft-save').prop('disabled',true);
                        Swal.fire({title:'Simpan Pengajuan?',text:'Apakah Anda yakin ingin menyimpan pengajuan Finance ini?',icon:'question',showCancelButton:true,confirmButtonText:'Ya, Simpan Pengajuan',cancelButtonText:'Batal'}).then(result=>{
                            $('#btn-submit,#finance-draft-save').prop('disabled',false);
                            if(result.isConfirmed) sendAjax('/pengajuan/store', formData);
                        });

                    });

                });
            });
            $(document).on('click', '.btn-add-image', function() {

                let id = $(this).data('id');

                $('#addImageInput')
                    .data('id', id)
                    .trigger('click');
            });
            $(document).on('change', '#addImageInput', function() {

                let pengajuanId = $(this).data('id');

                let fd = new FormData();

                Array.from(this.files).forEach(file => {
                    fd.append('images[]', file);
                });

                $.ajax({

                    url: '/pengajuan/add-image/' + pengajuanId,
                    method: 'POST',

                    data: fd,

                    processData: false,
                    contentType: false,

                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },

                    success: function(res) {

                        Swal.fire(
                            'Berhasil',
                            'Gambar berhasil ditambahkan',
                            'success'
                        ).then(() => {

                            openPengajuanDetail(pengajuanId);

                        });

                    },

                    error: function(xhr) {

                        Swal.fire(
                            'Gagal',
                            xhr.responseJSON?.message ??
                            'Upload gagal',
                            'error'
                        );

                    }
                });

            });
            async function sendChunkAjax(url, formData) {

                try {

                    let files = allFiles;

                    if (files.length === 0) {

                        Swal.fire({
                            icon: 'warning',
                            title: 'Foto wajib diisi'
                        });

                        return;
                    }

                    $('#btn-submit,#director-header-save').prop('disabled', true);

                    Swal.fire({
                        title: 'Mengirim...',
                        html: '0%',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showConfirmButton: false,

                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    let chunkSize = 10;

                    let total = files.length;

                    let uploaded = 0;

                    let pengajuanId = null;

                    for (let i = 0; i < total; i += chunkSize) {

                        let fd = new FormData();

                        // copy semua selain image
                        for (let pair of formData.entries()) {

                            if (pair[0] !== 'images[]') {
                                fd.append(pair[0], pair[1]);
                            }
                        }

                        // append chunk image
                        let chunk = Array.from(files).slice(i, i + chunkSize);

                        chunk.forEach(file => {
                            fd.append('images[]', file);
                        });

                        // request kedua dst
                        if (pengajuanId) {
                            fd.append('pengajuan_id', pengajuanId);
                        }

                        let res = await $.ajax({

                            url: url,
                            method: 'POST',
                            data: fd,
                            processData: false,
                            contentType: false,
                            timeout: 0,

                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                            }
                        });

                        // ambil id pertama
                        if (!pengajuanId) {
                            pengajuanId = res.pengajuan_id;
                        }

                        uploaded += chunk.length;

                        let percent = Math.round((uploaded / total) * 100);

                        Swal.update({
                            html: percent + '%'
                        });
                    }

                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: 'Semua file berhasil diupload',
                        timer: 2000,
                        showConfirmButton: false
                    });

                    setTimeout(() => {
                        location.reload();
                    }, 2000);

                } catch (xhr) {

                    console.log(xhr);

                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: xhr.responseJSON?.message || 'Server error'
                    });

                } finally {

                    $('#btn-submit,#director-header-save').prop('disabled', false);
                }
            }


            // Local draft history: only new All Divisi requests, never approver edits.
            let nwLocalId = null;
            const nwLocalOwner = @json((string) auth()->id());
            const nwLocalDb = () => new Promise((resolve, reject) => {
                const r = indexedDB.open('nw-pengajuan-local-v1', 1);
                r.onupgradeneeded = () => r.result.createObjectStore('drafts', {
                    keyPath: 'id'
                });
                r.onsuccess = () => resolve(r.result);
                r.onerror = () => reject(r.error);
            });
            async function nwLocalOp(mode, action) {
                const db = await nwLocalDb();
                try {
                    return await new Promise((resolve, reject) => {
                        const tx = db.transaction('drafts', mode),
                            req = action(tx.objectStore('drafts'));
                        tx.oncomplete = () => resolve(req.result);
                        tx.onabort = tx.onerror = () => reject(tx.error || req.error);
                    });
                } finally {
                    db.close();
                }
            }

            function nwLocalEligible() {
                return !nwFullEditId && $('#form-pengajuan [name="type_pengajuan"]').val() === 'All Divisi';
            }

            function nwLocalButton() {
                $('#nw-local-save').toggle(nwLocalEligible());
                $('#nw-finance-header-draft').toggle(!nwFullEditId && $('#form-pengajuan [name="type_pengajuan"]').val() === 'Finance');
            }
            $(document).on('change', '#form-pengajuan [name="type_pengajuan"]', nwLocalButton);
            $(document).on('click', '#nw-finance-header-draft', function() {
                if (!$('#finance-draft-save').prop('disabled')) $('#finance-draft-save').trigger('click');
            });
            $(document).on('click', '.nw-full-edit', () => {
                nwLocalId = null;
                $('#nw-local-save').hide();
            });

            function nwLocalFields(root) {
                return $(root).find('input,select,textarea').not('[type=file],[name=_token]').toArray().map(e => ({
                    name: e.name,
                    value: e.value,
                    checked: e.checked,
                    type: e.type
                }));
            }

            function nwLocalRestoreFields(root, fields) {
                const controls = $(root).find('input,select,textarea').not('[type=file],[name=_token]').toArray();
                fields.forEach(f => {
                    const e = controls.find(x => x.name === f.name);
                    if (e) {
                        e.value = f.value;
                        if (f.type === 'checkbox' || f.type === 'radio') e.checked = f.checked;
                    }
                });
            }
            $(document).on('click', '#nw-local-save', async function() {
                if (!nwLocalEligible() || this.disabled) return;
                this.disabled = true;
                try {
                    const kind = $('#nw-pr-type').val();
                    const rows = $('#nw-pr-rows tr').toArray().map(row => {
                        const values = {};
                        $(row).find('[data-field]').each(function() {
                            values[this.dataset.field] = this.value;
                        });
                        return {
                            values,
                            category: $(row).find('[name$="[category]"]').val(),
                            files: $(row).find('input[type=file]').toArray().map(e => Array.from(e.files)),
                            source: $(row).find('[name$="[source_detail_id]"]').val(),
                            max: $(row).find('[data-field=qty]').attr('max')
                        };
                    });
                    const signs = $('#nw-pr-section .nw-sign-rows .nw-sign-card').toArray().map(c => ({
                        role: $(c).find('input').val(),
                        user: $(c).find('select').val()
                    }));
                    const id = nwLocalId || nwLocalOwner + ':' + (crypto.randomUUID ? crypto.randomUUID() : Date
                        .now() + '-' + Math.random());
                    const data = {
                        id,
                        owner: nwLocalOwner,
                        updated: Date.now(),
                        kind,
                        fields: nwLocalFields('#form-pengajuan').filter(f => f.name && !
                            /^(pr_items|nw_approvers|director_items)\[/.test(f.name) && !['meta_json',
                                'details_json', 'approval_json'
                            ].includes(f.name)),
                        rows,
                        signs,
                        photos: [...nwProposalFiles],
                        title: $('[name=keterangan]').val() || rows[0]?.values.description || kind ||
                            'Pengajuan baru'
                    };
                    await nwLocalOp('readwrite', o => o.put(data));
                    nwLocalId = id;
                    Swal.fire('Draft tersimpan', 'Belum dikirim ke approval.', 'success');
                } catch (e) {
                    Swal.fire('Draft gagal disimpan', String(e.message || e), 'error');
                } finally {
                    this.disabled = false;
                }
            });
            $(document).on('click', '#nw-local-history', async function() {
                try {
                    const drafts = (await nwLocalOp('readonly', o => o.getAll())).filter(d => d.owner ===
                        nwLocalOwner).sort((a, b) => b.updated - a.updated);
                    const box = $('<div>').css('text-align', 'left');
                    if (!drafts.length) box.text('Belum ada draft.');
                    drafts.forEach(d => {
                        const row = $('<div class="border rounded p-3 mb-3">').append($('<b>').text(d
                            .title), $('<div class="small text-muted mb-2">').text(d.kind + ' · ' +
                                new Date(d.updated).toLocaleString('id-ID')));
                        const rows = d.rows || [],
                            fields = d.fields || [],
                            borongan = fields.some(f => f.name === 'upah_borongan' && f.checked);
                        const columns = [
                            ['vendor_name', borongan ? 'Nama Pekerja' : 'Supplier/Vendor'],
                            ['payment_type', 'Payment'], ...(!borongan ? [
                                ['bank_account', 'No Rek'],
                                ['account_name', 'A/N']
                            ] : []), ['po_no', 'PO'],
                            ['description', 'Description'],
                            ['qty', 'Qty'],
                            ['unit', 'Sat'],
                            ['price', 'Unit Price'],
                            ['total', 'Total'], ...(d.kind === 'payment_request' ? [
                                ['invoice_no', 'Inv No'],
                                ['invoice_date', 'Inv Date']
                            ] : []), ['files', 'Attc Inv'],
                            ['keterangan', 'Keterangan'],
                            ['priority', 'Status']
                        ];
                        const money = n => Number(n || 0).toLocaleString('id-ID');
                        let total = 0;
                        if (d.kind !== 'photo_request') {
                            const table = $('<table class="table table-bordered table-sm mb-2">').css({
                                    fontSize: '12px',
                                    minWidth: '1100px'
                                }),
                                head = $('<tr>').append($('<th>').text('No')),
                                body = $('<tbody>');
                            columns.forEach(c => head.append($('<th>').text(c[1])));
                            table.append($('<thead>').append(head), body);
                            rows.forEach((r, i) => {
                                const v = r.values || {},
                                    amount = (v.qty === '' && borongan ? 1 : Number(v.qty) || 0) * (
                                        Number(v.price) || 0);
                                total += amount;
                                const tr = $('<tr>').append($('<td>').text(i + 1));
                                columns.forEach(([key]) => tr.append($('<td>').text(key ===
                                    'total' ? money(amount) : key === 'price' ? money(v
                                        .price) : key === 'files' ? (r.files || [])
                                    .reduce((n, f) => n + f.length, 0) + ' foto' : v[
                                        key] ?? '')));
                                body.append(tr);
                            });
                            if (!rows.length) body.append($('<tr>').append($('<td>').attr('colspan', columns
                                .length + 1).text('Tidak ada baris tersimpan.')));
                            row.append($('<div>').css('overflow-x', 'auto').append(table), $(
                                '<div class="text-right font-weight-bold mb-2">').text(
                                'Grand Total: Rp ' + money(total)));
                        }
                        row.append($('<div class="small mb-2">').text('Foto proposal: ' + (d.photos || [])
                            .length + ' | Approver: ' + (d.signs || []).length + (borongan ?
                                ' | Upah Borongan' : '')));
                        row.append($(
                            '<button type="button" class="btn btn-sm btn-primary mr-2">Buka / Edit</button>'
                            ).on('click', () => {
                            Swal.close();
                            nwLocalOpen(d);
                        }), $(
                            '<button type="button" class="btn btn-sm btn-outline-danger">Hapus</button>'
                            ).on('click', async () => {
                            const a = await Swal.fire({
                                title: 'Hapus draft?',
                                showCancelButton: true
                            });
                            if (a.isConfirmed) {
                                try {
                                    await nwLocalOp('readwrite', o => o.delete(d.id));
                                    $('#nw-local-history').trigger('click');
                                } catch (e) {
                                    Swal.fire('Gagal', String(e), 'error');
                                }
                            }
                        }));
                        box.append(row);
                    });
                    Swal.fire({
                        title: 'Draft History',
                        html: box[0],
                        width: '95vw',
                        showConfirmButton: false,
                        showCloseButton: true
                    });
                } catch (e) {
                    Swal.fire('Gagal membuka draft', String(e), 'error');
                }
            });

            function nwLocalOpen(d) {
                $('#btn-add').trigger('click');
                $('#form-pengajuan')[0].reset();
                const form = $('#form-pengajuan');
                const type = form.find('[name="type_pengajuan"]');
                type.prop('disabled', false).val('All Divisi').trigger('change');
                nwLocalRestoreFields(form, (d.fields || []).filter(f => !['type_pengajuan', 'request_type', 'upah_borongan']
                    .includes(f.name)));
                // Restore the dynamic layout explicitly, as in nwOpenFullEdit.
                $('#modal-pengajuan').removeClass('director-active').addClass('pr-active');
                $('#finance-section,#director-section,#normal-information-card,#no-spk-section,#camera-section,#preview-container')
                    .hide();
                $('#director-section :input').prop('disabled', true);
                $('#nw-pr-type-wrap,#nw-pr-info-slot').show();
                $('#divisi-section,#keterangan-section,#urgent-section').appendTo('#nw-pr-info-slot').show();
                type.val('All Divisi');
                $('#nw-pr-type').prop('disabled', false).prop('required', true).val(d.kind);
                nwPrVisibility();
                $('#nw-borongan').prop('checked', d.kind === 'payment_request' && (d.fields || []).some(f => f.name ===
                    'upah_borongan' && f.checked));
                $('#nw-pr-rows').empty();
                (d.rows || []).forEach(r => {
                    nwPrRow({
                        ...r.values,
                        category: r.category,
                        available_qty: r.values.qty
                    }, true);
                    const row = $('#nw-pr-rows tr:last');
                    row.find('[data-field=qty]').val(r.values.qty);
                    if (r.source) {
                        row.attr('data-source', r.source);
                        const name = row.find('[data-field=qty]').attr('name').replace('[qty]', '[source_detail_id]');
                        row.find('td:first').append($('<input type="hidden">').attr('name', name).val(r.source));
                        if (r.max) row.find('[data-field=qty]').attr('max', r.max);
                    }
                    row.find('input[type=file]').each(function(i) {
                        const dt = new DataTransfer();
                        ((r.files || [])[i] || []).forEach(f => dt.items.add(f));
                        this.files = dt.files;
                        $(this).trigger('change');
                    });
                });
                const panel = $('#nw-pr-section .nw-sign-panel');
                panel.find('.nw-sign-rows').empty();
                (d.signs || []).forEach(a => nwSignAdd(panel, a.role, a.user));
                nwProposalFiles = d.photos || [];
                nwProposalPreview();
                nwBorongan();
                nwLocalId = d.id;
                nwLocalButton();
            }

            function sendAjax(url, formData) {
                const submittedLocalId = url === '/pengajuan/store' && nwLocalEligible() ? nwLocalId : null;

                $.ajax({
                    url: url,
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,

                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },

                    beforeSend: function() {

                        $('#btn-submit,#director-header-save').prop('disabled', true);

                        Swal.fire({
                            title: 'Mengirim...',
                            html: 'Mohon tunggu...',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showConfirmButton: false,

                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });
                    },

                    success: function(res) {

                        if (submittedLocalId) nwLocalOp('readwrite', o => o.delete(submittedLocalId)).catch(console
                            .error);
                        console.log(res);

                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: res.message || 'Berhasil disimpan',
                            timer: 2000,
                            showConfirmButton: false
                        });

                        setTimeout(() => {
                            location.reload();
                        }, 2000);
                    },

                    error: function(xhr) {

                        console.log(xhr);

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: xhr.responseJSON?.message || 'Server error'
                        });
                    },

                    complete: function() {
                        $('#btn-submit,#director-header-save').prop('disabled', false);
                    }
                });
            }

            function openCameraUpload(detailId) {
                currentDetailId = detailId;

                // trigger camera
                document.getElementById('cameraUpload').click();
            }
            $('#cameraUpload').on('change', function() {

                let files = this.files;

                if (!files.length) return;

                let formData = new FormData();

                formData.append('detail_id', currentDetailId);

                let promises = [];

                Array.from(files).forEach(file => {

                    promises.push(new Promise(resolve => {

                        fixImageOrientation(file, function(blob) {
                            let fixedFile = new File([blob], file.name, {
                                type: 'image/jpeg'
                            });

                            resolve(fixedFile);
                        });

                    }));

                });

                Promise.all(promises).then(fixedFiles => {

                    fixedFiles.forEach(file => {
                        formData.append('images[]', file);
                    });

                    uploadAjax(formData); // lanjut upload
                });

                Swal.fire({
                    title: 'Uploading...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                function uploadAjax(formData) {

                    $.ajax({
                        url: '/pengajuan/upload-detail-image',
                        method: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(res) {
                            Swal.fire('Berhasil!', 'Foto berhasil diupload', 'success');
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: xhr.responseJSON?.message || 'Upload gagal'
                            });
                        }
                    });

                }

            });
            let clickTimer = null;

            function handleClick(detailId) {

                clickTimer = setTimeout(() => {
                    openViewer(detailId);
                }, 250); // delay
            }

            function openViewer(detailId) {
                window.open('/pengajuan/view-detail/' + detailId, '_blank');
            }

            function handleDoubleClick(detailId) {

                clearTimeout(clickTimer); // 🔥 batalkan click

                openCameraUpload(detailId); // 📷 upload
            }

            async function openFinanceDirectorSource(id) {
                try {
                    const res = await $.get('/pengajuan/detail/' + Number(id));
                    const root = document.createElement('div');
                    root.style.textAlign = 'left';
                    const files = (res.files || []).filter(f => f.type === 'image');

                    function appendImages(parent, images) {
                        if (!images.length) {
                            const t = document.createElement('small');
                            t.textContent = 'Tidak ada attachment';
                            parent.append(t);
                            return;
                        }
                        images.forEach(f => {
                            const url = '/pengajuan/director-image/' + Number(id) + '/' + Number(f.id);
                            const a = document.createElement('a');
                            a.href = url;
                            a.target = '_blank';
                            a.rel = 'noopener noreferrer';
                            a.title = 'Klik untuk zoom gambar';
                            const img = document.createElement('img');
                            img.src = url;
                            img.alt = 'Attachment';
                            img.loading = 'lazy';
                            img.style.cssText =
                                'width:64px;height:64px;object-fit:cover;border:1px solid #ccd5df;border-radius:6px;margin:4px;cursor:zoom-in';
                            a.append(img);
                            parent.append(a);
                        });
                    }
                    (res.director_payload?.items || []).forEach((item, i) => {
                        const row = document.createElement('div');
                        row.style.cssText = 'padding:10px;border-bottom:1px solid #dce3eb';
                        const title = document.createElement('div');
                        title.textContent = (i + 1) + '. ' + (item.description || '-') + ' | Qty: ' + (item.qty ??
                            '-') + ' | Rp ' + formatRupiah(item.total || 0);
                        row.append(title);
                        appendImages(row, files.filter(f => item.id != null && String(f.pengajuan_divisi_id) ===
                            String(item.id)));
                        root.append(row);
                    });
                    const legacy = files.filter(f => f.pengajuan_divisi_id == null);
                    if (legacy.length) {
                        const label = document.createElement('p');
                        label.textContent = 'Attachment umum Director';
                        root.append(label);
                        appendImages(root, legacy);
                    }
                    Swal.fire({
                        title: 'Detail Director #' + Number(id),
                        html: root,
                        width: 'min(900px,95vw)',
                        confirmButtonText: 'Tutup'
                    });
                } catch (e) {
                    Swal.fire('Gagal', e.responseJSON?.message || 'Detail Director tidak dapat dibuka.', 'error');
                }
            }

            let financeTapTimer = null,
                financeTapId = null;

            function previewFinanceRow(detailId, sourceId, parentId) {
                openViewer(detailId);
            }

            function handleTap(detailId, rowEl, sourceDirectorId = 0, parentId = 0, spkId = 0) {
                document.querySelectorAll('.row-inv').forEach(r => r.classList.remove('row-active'));
                rowEl.classList.add('row-active');
                if (financeTapTimer && financeTapId === detailId) {
                    clearTimeout(financeTapTimer);
                    financeTapTimer = null;
                    financeTapId = null;
                    openCameraUpload(detailId);
                    return;
                }
                clearTimeout(financeTapTimer);
                financeTapId = detailId;
                financeTapTimer = setTimeout(() => {
                    financeTapTimer = null;
                    financeTapId = null;
                    if (spkId > 0) window.open('/spk/views/' + spkId, '_blank', 'noopener');
                    else previewFinanceRow(detailId, sourceDirectorId, parentId);
                }, 300);
            }

            function openCameraUpload(detailId) {

                currentDetailId = detailId;

                Swal.fire({
                    title: 'Upload foto?',
                    text: 'Akan membuka kamera',
                    icon: 'question',
                    showCancelButton: true
                }).then(res => {
                    if (res.isConfirmed) {
                        document.getElementById('cameraUpload').click();
                    }
                });

            }
            const chatQueryParams = new URLSearchParams(window.location.search);
            let currentPengajuanId = chatQueryParams.get('ref') || chatQueryParams.get('pengajuan_id');

            $(document).on('click', '#btn-chat', function() {
                console.log('CHAT CLICKED', currentPengajuanId);

                $('#chat-panel').show();

                if (currentPengajuanId) {
                    loadMessages();
                } else {
                    console.warn('ID belum ada');
                }
            });

            function loadMessages() {

                $.get('/pengajuan/messages/' + currentPengajuanId, function(res) {

                    let html = '';
                    let currentUser = (window.authUserName || '').toLowerCase().trim();
                    console.log('AUTH USER:', window.authUserName);
                    res.forEach(m => {

                        let name = (m.user.name || '').toLowerCase().trim();
                        let isMe = name.includes(currentUser);

                        let time = new Date(m.created_at);
                        let jam = time.getHours().toString().padStart(2, '0') + ':' +
                            time.getMinutes().toString().padStart(2, '0');

                        html += `
                            <div class="chat-row ${isMe ? 'chat-me' : 'chat-other'}">
                                <div class="chat-bubble">

                                    ${!isMe ? `<div class="chat-name">${m.user.name}</div>` : ''}

                                    <div>${m.message}</div>

                                    <div class="chat-time">${jam}</div>

                                </div>
                            </div>
                        `;
                    });

                    $('#chat-body').html(html);

                    // 🔥 auto scroll bawah
                    setTimeout(() => {
                        let el = $('#chat-body')[0];
                        if (el) {
                            $('#chat-body').scrollTop(el.scrollHeight);
                        }
                    }, 50);
                });
            }
            $(document).on('keypress', '#chat-input', function(e) {
                if (e.which === 13) {
                    $('#btn-send-chat-p').click();
                }
            });
            $(document).on('click', '#btn-close-chat', function() {
                $('#chat-panel').hide();
            });
            $(document).on('click', '#btn-send-chat-p', function() {

                let text = $('#chat-input').val().trim();

                if (!text) return;

                if (!currentPengajuanId) {
                    alert('Pengajuan belum dipilih');
                    return;
                }
                console.log('SEND MESSAGE', {
                    pengajuan_id: currentPengajuanId,
                    message: text
                });
                $.post('/pengajuan/send-message', {
                    pengajuan_id: currentPengajuanId,
                    message: text,
                    _token: $('meta[name="csrf-token"]').attr('content')
                }, function() {

                    $('#chat-input').val('');
                    loadMessages();

                }).fail(function(xhr) {
                    console.log(xhr.responseText);
                    alert('Gagal kirim pesan');
                });

            });
            $(document).on('click', '.btn-export-excel', function() {

                let id = $(this).data('id');

                window.open('/pengajuan/export/' + id, '_blank');
            });
        </script>
        <script>
            window.authUserIdd = "{{ auth()->id() }}";
            window.authUserId = window.authUserIdd;

            window.authUserName = "{{ auth()->user()->name ?? '' }}";
            window.authUserEmail = "{{ auth()->user()->email ?? '' }}";

            // 🔥 mapping khusus
            if (window.authUserEmail === 'factory@newwicker.com') {
                window.authUserName = 'Mr Stanley';
            }
            if (window.authUserEmail === 'office@newwicker.com') {
                window.authUserAlias = 'Eka Wahyuning Lestari';
            } else {
                window.authUserAlias = (window.authUserName || '').toLowerCase().trim();
            }

            function showNotAllowed(message) {
                $('#not-allowed-msg')
                    .text(message)
                    .show();
            }
        </script>
        <script>
            $('#filter-type').change(function() {

                if ($(this).val() == 'Spk') {
                    window.location.href = '/spk/request-r';
                }

            });
            // =====================================================
            // CLOSE MODAL DETAIL PENGAJUAN
            // =====================================================
            $(document).on('click', '#btn-close-detail', function(e) {
                e.preventDefault();
                e.stopPropagation();

                ++nwDetailSequence;
                if (nwDetailRequest) nwDetailRequest.abort();
                nwDetailRequest = null;
                $('#modal-view').removeClass('active');
            });
        </script>

        <style>
            .nw-mobile-scrollbar {
                display: none
            }

            @media screen and (max-width: 768px) {

                .nw-pg-page,
                .nw-pg-page #vp-original,
                .nw-pg-page .pg-toolbar,
                .nw-pg-page .pg-toolbar>div,
                .nw-pg-page #vp-panel {
                    box-sizing: border-box;
                    min-width: 0 !important;
                    max-width: 100% !important;
                    width: 100% !important
                }

                .nw-pg-page .pg-toolbar {
                    padding: 10px !important;
                    position: relative;
                    top: auto
                }

                .nw-pg-controls {
                    display: grid !important;
                    grid-template-columns: minmax(0, 1fr) 44px auto;
                    gap: 8px !important;
                    width: 100%
                }

                .nw-pg-controls #filter-type,
                .nw-pg-controls #pg-search {
                    grid-column: 1/-1;
                    width: 100% !important;
                    min-width: 0 !important;
                    max-width: 100% !important;
                    font-size: 16px;
                    height: 42px
                }

                .nw-pg-controls #btn-qr {
                    grid-column: 2;
                    width: 44px !important;
                    height: 42px !important
                }

                .nw-pg-controls #btn-add {
                    grid-column: 3;
                    min-height: 42px;
                    white-space: nowrap
                }

                .nw-pg-controls #btn-payment-approved {
                    grid-column: 1/-1;
                    justify-self: end;
                    min-height: 36px;
                }

                .nw-pg-page #vp-original {
                    padding: 8px !important
                }

                #pg-scroll,
                #vp-scroll {
                    width: 100% !important;
                    max-width: 100% !important;
                    min-width: 0 !important;
                    max-height: 60vh;
                    overflow: auto !important
                }

                #pg-scroll>table {
                    min-width: 1100px;
                    width: 100%;
                    max-width: none !important
                }

                #modal-pengajuan,
                #modal-view {
                    width: 100% !important;
                    max-width: 100vw !important;
                    left: 0 !important;
                    right: 0 !important;
                    box-sizing: border-box
                }

                #modal-pengajuan .modal-full-content,
                #modal-view .modal-full-content {
                    width: 100% !important;
                    max-width: 100% !important;
                    min-width: 0 !important;
                    margin: 0 !important;
                    box-sizing: border-box
                }

                #modal-pengajuan .modal-body,
                #modal-view .modal-body,
                #form-pengajuan,
                #view-content,
                #view-meta {
                    min-width: 0 !important;
                    max-width: 100% !important;
                    width: 100% !important;
                    box-sizing: border-box;
                    overflow-wrap: anywhere
                }

                #modal-pengajuan .modal-body,
                #modal-view .modal-body {
                    padding: 8px !important;
                    overflow-x: hidden !important;
                    overflow-y: auto
                }

                #modal-pengajuan .nw-form-card,
                #modal-pengajuan .nw-submit-area {
                    min-width: 0 !important;
                    max-width: 100% !important;
                    width: 100% !important;
                    padding: 12px !important;
                    box-sizing: border-box
                }

                #modal-pengajuan .nw-pengajuan-header {
                    display: flex !important;
                    gap: 6px !important;
                    padding: 8px !important;
                    align-items: center;
                    flex-wrap: nowrap;
                    min-width: 0
                }

                #modal-pengajuan .nw-pengajuan-title-wrap {
                    flex: 1;
                    min-width: 0;
                    gap: 6px
                }

                #modal-pengajuan .nw-pengajuan-title-wrap h4 {
                    font-size: 15px;
                    line-height: 1.2
                }

                #modal-pengajuan .nw-pengajuan-title-wrap small {
                    display: none
                }

                #modal-pengajuan .nw-pengajuan-icon {
                    width: 30px;
                    height: 30px;
                    flex: none;
                    font-size: 18px
                }

                #modal-pengajuan .director-header-save,
                #modal-pengajuan .nw-pengajuan-close {
                    flex: none;
                    min-height: 36px;
                    margin: 0 !important
                }

                #modal-pengajuan .nw-create-head {
                    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
                    gap: 8px
                }

                #modal-pengajuan .nw-create-title {
                    grid-column: 1/-1;
                    grid-row: 2;
                    font-size: 18px
                }

                #modal-pengajuan .nw-create-meta {
                    grid-template-columns: 1fr
                }

                #modal-pengajuan .nw-create-meta>div+div {
                    border-left: 0;
                    border-top: 1px solid #222
                }

                #modal-pengajuan .nw-request-types {
                    flex-direction: column;
                    align-items: stretch
                }

                #modal-pengajuan .director-meta {
                    grid-template-columns: repeat(2, minmax(0, 1fr))
                }

                #modal-pengajuan .director-meta input {
                    min-width: 0;
                    width: 100%;
                    padding: 4px;
                    font-size: 13px
                }

                #modal-pengajuan .director-heading {
                    flex-wrap: wrap
                }

                #modal-pengajuan .director-table-wrap,
                #modal-pengajuan .nw-pr-scroll,
                #excel-preview,
                #modal-view .nw-pr-detail-scroll {
                    width: 100% !important;
                    max-width: 100% !important;
                    min-width: 0 !important;
                    overflow: auto !important;
                    max-height: 55vh;
                    box-sizing: border-box
                }

                #nw-pr-section table.nw-pr-table {
                    min-width: 1500px !important;
                    max-width: none !important
                }

                #modal-pengajuan #director-section table.director-grid {
                    min-width: 1150px !important;
                    max-width: none !important
                }

                #excel-table {
                    min-width: 1500px !important;
                    max-width: none !important
                }

                #modal-view .nw-pr-detail-table {
                    min-width: 1200px !important;
                    max-width: none !important
                }

                .nw-mobile-scroll-target {
                    overscroll-behavior-x: contain;
                    -webkit-overflow-scrolling: touch;
                    touch-action: pan-x pan-y;
                    scrollbar-width: auto
                }

                .nw-mobile-scroll-target::-webkit-scrollbar {
                    height: 10px;
                    width: 8px
                }

                .nw-mobile-scroll-target::-webkit-scrollbar-thumb {
                    background: #8795a5;
                    border-radius: 8px
                }

                .nw-mobile-scrollbar:not([hidden]) {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    padding: 6px 2px;
                    color: #475569;
                    font-size: 11px;
                    max-width: 100%;
                    box-sizing: border-box
                }

                .nw-mobile-scrollbar input {
                    flex: 1;
                    min-width: 0;
                    width: 100%;
                    height: 26px;
                    accent-color: #1769e0;
                    touch-action: pan-x;
                    margin: 0
                }

                .nw-mobile-scrollbar span {
                    white-space: nowrap
                }

                #modal-pengajuan .director-grid thead th,
                #modal-pengajuan #excel-table thead th {
                    position: sticky;
                    top: 0;
                    z-index: 2
                }
            }
        </style>
        <script>
            (function() {
                const selector =
                    '#pg-scroll,#vp-scroll,#modal-pengajuan .director-table-wrap,#modal-pengajuan .nw-pr-scroll,#excel-preview,#modal-view .nw-pr-detail-scroll';
                const mobile = window.matchMedia('(max-width:768px)');
                const registered = new WeakSet();

                function setup(el) {
                    if (registered.has(el)) return;
                    registered.add(el);
                    el.classList.add('nw-mobile-scroll-target');
                    const bar = document.createElement('div');
                    bar.className = 'nw-mobile-scrollbar';
                    bar.hidden = true;
                    const label = document.createElement('span');
                    label.textContent = '↔ Geser tabel';
                    const range = document.createElement('input');
                    range.type = 'range';
                    range.min = '0';
                    range.step = '1';
                    range.value = '0';
                    range.setAttribute('aria-label', 'Geser tabel horizontal');
                    bar.append(label, range);
                    el.after(bar);

                    function sync() {
                        const max = Math.max(0, el.scrollWidth - el.clientWidth);
                        bar.hidden = !mobile.matches || !el.clientWidth || !el.getClientRects().length || max < 2;
                        range.max = String(max);
                        range.value = String(el.scrollLeft);
                    }
                    range.addEventListener('input', () => {
                        el.scrollLeft = Number(range.value)
                    });
                    el.addEventListener('scroll', sync, {
                        passive: true
                    });
                    if (window.ResizeObserver) {
                        const ro = new ResizeObserver(sync);
                        ro.observe(el);
                        const table = el.querySelector('table');
                        if (table) ro.observe(table);
                    }
                    const mo = new MutationObserver(sync);
                    mo.observe(el, {
                        childList: true,
                        subtree: true,
                        attributes: true,
                        attributeFilter: ['style', 'class']
                    });
                    window.addEventListener('resize', sync, {
                        passive: true
                    });
                    sync();
                }

                function scan() {
                    document.querySelectorAll(selector).forEach(setup)
                }

                function start() {
                    scan();
                    const root = document.getElementById('view-content');
                    if (root) new MutationObserver(scan).observe(root, {
                        childList: true,
                        subtree: true
                    });
                }
                if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
                else start();
            })();
        </script>

        <style>
            /* Freeze only the main Pengajuan index, including dynamically loaded rows. */
            #pg-scroll>table>thead>tr>th:nth-child(-n+3),
            #pg-scroll>table>tbody>tr[data-pengajuan-status]>td:nth-child(-n+3) {
                position: sticky;
                z-index: 3;
                background: #eee;
                background-clip: padding-box
            }

            #pg-scroll>table>tbody>tr[data-pengajuan-status]:nth-child(odd)>td:nth-child(-n+3) {
                background: #e8e8e8
            }

            #pg-scroll>table>thead>tr>th:nth-child(-n+3) {
                top: 0;
                z-index: 6;
                background: #2c3e50;
                color: #fff
            }

            #pg-scroll>table>thead>tr>th:nth-child(1),
            #pg-scroll>table>tbody>tr[data-pengajuan-status]>td:nth-child(1) {
                left: 0;
                width: 52px;
                min-width: 52px;
                max-width: 52px;
                box-sizing: border-box
            }

            #pg-scroll>table>thead>tr>th:nth-child(2),
            #pg-scroll>table>tbody>tr[data-pengajuan-status]>td:nth-child(2) {
                left: var(--pg-freeze-left2, 52px);
                min-width: 125px;
                white-space: normal
            }

            #pg-scroll>table>thead>tr>th:nth-child(3),
            #pg-scroll>table>tbody>tr[data-pengajuan-status]>td:nth-child(3) {
                left: var(--pg-freeze-left3, 177px);
                min-width: 140px;
                white-space: normal;
                box-shadow: 3px 0 5px -3px #0006
            }

            @media(max-width:600px) {

                #pg-scroll>table>thead>tr>th:nth-child(3),
                #pg-scroll>table>tbody>tr[data-pengajuan-status]>td:nth-child(3) {
                    position: static;
                    box-shadow: none
                }

                #pg-scroll>table>thead>tr>th:nth-child(3) {
                    position: sticky;
                    top: 0;
                    left: auto;
                    z-index: 2
                }
            }
        </style>
        <script>
            (function() {
                function init() {
                    const wrap = document.getElementById('pg-scroll');
                    if (!wrap) return;
                    const cells = wrap.querySelectorAll('table > thead > tr:first-child > th');
                    if (cells.length < 3) return;

                    function sync() {
                        const a = cells[0].offsetWidth,
                            b = cells[1].offsetWidth;
                        if (a && b) {
                            wrap.style.setProperty('--pg-freeze-left2', a + 'px');
                            wrap.style.setProperty('--pg-freeze-left3', (a + b) + 'px');
                        }
                    }
                    if (window.ResizeObserver) {
                        const ro = new ResizeObserver(sync);
                        ro.observe(cells[0]);
                        ro.observe(cells[1]);
                        ro.observe(wrap);
                    }
                    window.addEventListener('resize', sync);
                    sync();
                }
                if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
                else init();
            })();
        </script>
        <style>
            /* Single-line grid borders, compatible with sticky columns. */
            #pg-scroll>table {
                border-collapse: separate !important;
                border-spacing: 0 !important;
                border-top: 1px solid #a5adb5 !important;
                border-left: 1px solid #a5adb5 !important;
            }

            #pg-scroll>table>thead>tr>th,
            #pg-scroll>table>tbody>tr>td {
                border: 0 !important;
                border-right: 1px solid #a5adb5 !important;
                border-bottom: 1px solid #a5adb5 !important;
            }

            #pg-scroll>table>thead>tr>th {
                border-right-color: #657383 !important;
                border-bottom-color: #657383 !important;
            }

            #pg-scroll>table>thead>tr>th:nth-child(3),
            #pg-scroll>table>tbody>tr[data-pengajuan-status]>td:nth-child(3) {
                box-shadow: none;
            }
        </style>

        <style>
            .nw-table-zoom-bar { display:flex; align-items:center; justify-content:flex-end; gap:4px; padding:4px 0; font-size:12px; }
            .nw-table-zoom-bar button { border:1px solid #cbd5e1; background:#fff; color:#334155; border-radius:4px; min-width:30px; height:27px; cursor:pointer; }
            .nw-table-zoom-bar button:disabled { opacity:.45; cursor:default; }
            .nw-table-zoom-bar .nw-zoom-reset { min-width:58px; }
            @media print { .nw-table-zoom-bar {display:none!important;} table[data-nw-table-zoom] {zoom:1!important;} }
        </style>
        <script>
            (function () {
                const key = '__nwPengajuanTableZoom';
                if (window[key]) window[key].disconnect();
                const selector = '#pg-scroll,#vp-scroll,#excel-preview,#modal-pengajuan .nw-pr-scroll,#modal-pengajuan .director-table-wrap,#modal-view .nw-pr-detail-scroll,#modal-view .excel-wrapper,.nw-zoom-director-detail,.nw-zoom-spkf';
                const registered = new Map();
                function setup(wrap) {
                    if (registered.has(wrap)) return;
                    const bar = document.createElement('div');
                    bar.className = 'nw-table-zoom-bar';
                    bar.innerHTML = '<span>Table zoom</span><button type="button" aria-label="Zoom out">−</button><button type="button" class="nw-zoom-reset" title="Reset zoom">100%</button><button type="button" aria-label="Zoom in">+</button>';
                    wrap.before(bar);
                    const [minus, reset, plus] = bar.querySelectorAll('button');
                    let scale = 1, gestureBase = 1;
                    const table = () => wrap.querySelector('table');
                    function apply() {
                        const el = table();
                        if (!el) return;
                        el.dataset.nwTableZoom = '1';
                        el.style.zoom = String(scale);
                        const label = Math.round(scale * 100) + '%';
                        if (reset.textContent !== label) reset.textContent = label;
                        minus.disabled = scale <= .5;
                        plus.disabled = scale >= 2;
                    }
                    function set(value, event) {
                        const next = Math.max(.5, Math.min(2, Math.round(value * 1000) / 1000));
                        if (next === scale) return;
                        const rect = wrap.getBoundingClientRect();
                        const x = event ? Math.max(0,event.clientX - rect.left) : 0;
                        const y = event ? Math.max(0,event.clientY - rect.top) : 0;
                        const left = (wrap.scrollLeft + x) / scale;
                        const top = (wrap.scrollTop + y) / scale;
                        scale = next; apply();
                        wrap.scrollLeft = left * scale - x;
                        wrap.scrollTop = top * scale - y;
                    }
                    const wheel = e => {
                        if (!e.ctrlKey && !e.metaKey) return;
                        if (!table()) return;
                        e.preventDefault();
                        const delta = e.deltaY * (e.deltaMode === 1 ? 16 : e.deltaMode === 2 ? wrap.clientHeight : 1);
                        set(scale * Math.exp(-Math.max(-150,Math.min(150,delta)) * .003), e);
                    };
                    const start = e => { e.preventDefault(); gestureBase = scale; };
                    const change = e => { e.preventDefault(); set(gestureBase * e.scale, e); };
                    const end = e => e.preventDefault();
                    const listeners = [['wheel',wheel],['gesturestart',start],['gesturechange',change],['gestureend',end]];
                    listeners.forEach(([name,fn]) => wrap.addEventListener(name,fn,{passive:false}));
                    minus.onclick = () => set(scale - .1);
                    plus.onclick = () => set(scale + .1);
                    reset.onclick = () => set(1);
                    const ro = new ResizeObserver(() => { bar.style.display = !wrap.getClientRects().length || !wrap.clientWidth ? 'none' : ''; });
                    ro.observe(wrap);
                    registered.set(wrap, {apply, destroy(){ro.disconnect();bar.remove();listeners.forEach(([name,fn])=>wrap.removeEventListener(name,fn));}});
                    apply();
                }
                function scan() {
                    registered.forEach((entry,wrap)=>{if(!wrap.isConnected){entry.destroy();registered.delete(wrap);}});
                    document.querySelectorAll(selector).forEach(wrap=>{setup(wrap);registered.get(wrap).apply();});
                }
                const observer = new MutationObserver(records => { if(records.some(r=>Array.from(r.addedNodes).concat(Array.from(r.removedNodes)).some(n=>n.nodeType===1 && (n.matches('table,'+selector)||n.querySelector('table,'+selector))))) scan(); });
                observer.observe(document.body,{childList:true,subtree:true});
                window[key] = {disconnect(){observer.disconnect();registered.forEach(e=>e.destroy());registered.clear();}};
                scan();
            })();
        </script>
    

<style>
#modal-pengajuan .nw-pengajuan-modal-content {width:100% !important;max-width:100% !important;min-width:0 !important;box-sizing:border-box;overflow-x:hidden !important;}
#modal-pengajuan .nw-pengajuan-header {display:flex !important;align-items:center;flex-wrap:wrap;gap:8px !important;width:100% !important;max-width:100% !important;min-width:0 !important;box-sizing:border-box;position:sticky !important;top:0;z-index:100;flex-shrink:0;}
#modal-pengajuan .nw-pengajuan-title-wrap {flex:1 1 180px;min-width:0;overflow-wrap:anywhere;}
#modal-pengajuan .nw-pengajuan-close {display:inline-flex !important;align-items:center;justify-content:center;position:static !important;inset:auto !important;transform:none !important;float:none !important;flex:0 0 38px;opacity:1 !important;margin:0 !important;visibility:visible !important;background:#f1f3f6;color:#334155;}
#modal-pengajuan #nw-local-save,#modal-pengajuan #nw-finance-header-draft {flex:0 0 auto;white-space:nowrap;}
#modal-pengajuan .nw-pengajuan-body,#modal-pengajuan #form-pengajuan,#modal-pengajuan .nw-form-card {min-width:0 !important;max-width:100% !important;box-sizing:border-box;}
#modal-pengajuan .nw-pengajuan-body {overflow-x:hidden !important;}
#modal-pengajuan .nw-pr-scroll,#modal-pengajuan .director-table-wrap {max-width:100%;min-width:0;overflow-x:auto !important;}
</style>


<!-- Smart Scroll Handoff: main Pengajuan table only -->
<script>
(function () {
    const key = '__nwPengajuanScrollHandoff';
    if (window[key]) document.removeEventListener('wheel', window[key], true);
    const root = () => document.scrollingElement || document.documentElement;
    const room = (el, dy) => Math.max(0, dy > 0 ? el.scrollHeight - el.clientHeight - el.scrollTop : el.scrollTop);
    const scrollable = el => /^(auto|scroll|overlay)$/.test(getComputedStyle(el).overflowY) && el.scrollHeight > el.clientHeight + 1;
    function wheel(e) {
        if (e.defaultPrevented || !e.cancelable || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || !e.deltaY || Math.abs(e.deltaX) >= Math.abs(e.deltaY)) return;
        const table = document.getElementById('pg-scroll');
        const target = e.target instanceof Element ? e.target : document.body;
        if (!table || !table.getClientRects().length || !scrollable(table)) return;
        if (document.querySelector('.modal-full.active,.modal-qr.active,.modal.show,dialog[open],.swal2-container.swal2-shown') || document.body.classList.contains('modal-open')) return;
        const spk = document.getElementById('spkf-modal');
        if (spk && spk.getClientRects().length && getComputedStyle(spk).visibility !== 'hidden') return;
        if (target.closest('input,textarea,select,[contenteditable],.dropdown-menu,.select2-container,#aside,.app-aside')) return;
        const page = root();
        const parents = [];
        for (let p = table.parentElement; p; p = p.parentElement) if (p !== page && scrollable(p)) parents.push(p);
        parents.push(page);
        for (let p = target; p && p !== page; p = p.parentElement) {
            if (p !== table && scrollable(p) && !parents.includes(p) && !table.contains(p)) return;
        }
        const inside = table.contains(target);
        const dy = e.deltaY * (e.deltaMode === 1 ? 16 : e.deltaMode === 2 ? table.clientHeight : 1);
        // Native scroll inside the table, including its existing infinite loader.
        if (inside && room(table, dy) > 1) return;
        // Outside: page first downwards; table first upwards.
        const order = inside ? parents : dy > 0 ? [...parents, table] : [table, ...parents];
        const available = order.filter(el => room(el, dy) > 1);
        if (!available.length) return;
        e.preventDefault();
        let remaining = Math.abs(dy);
        for (const el of available) {
            const amount = Math.min(remaining, room(el, dy));
            el.scrollTop += Math.sign(dy) * amount;
            remaining -= amount;
            if (remaining < 1) break;
        }
    }
    window[key] = wheel;
    document.addEventListener('wheel', wheel, {capture:true, passive:false});
})();
</script>
@endsection
