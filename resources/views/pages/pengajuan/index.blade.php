@extends('master.master')
@section('title', 'Pengajuan')

@section('content')
    <style>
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
    <div class="box">

        {{-- ====== HEADER ====== --}}
        <div class="box-header d-flex justify-content-between align-items-center pg-toolbar">
            <div>
                <h2>Pengajuan</h2>

                <div style="display:flex; align-items:center; gap:10px; margin-top:10px;">

                    <!-- FILTER TYPE -->
                    {{-- <select id="filter-type" class="form-control" style="width:180px;">
                        <option value="">-- Semua --</option>

                        <option value="All Divisi">All Divisi</option>
                        <option value="Finance">Finance</option>
                        <option value="Spk">Pengajuan SPK</option>
                    </select> --}}
                    <select id="filter-type" class="form-control" style="width:180px;">

                        <option value="">-- Pilih --</option>

                        @if (auth()->user()?->hasAccess('pengajuan_all_divisi'))
                            <option value="All Divisi">All Divisi</option>
                        @endif
                        @if(auth()->user()?->hasAccess('pengajuan_director'))
                            <option value="Director">Director</option>
                        @endif

                        @if (auth()->user()?->hasAccess('pengajuan_finance'))
                            <option value="Finance">Finance</option>
                        @endif

                        @if (auth()->user()?->hasAccess('pengajuan_spk'))
                            <option value="Spk">Pengajuan SPK</option>
                        @endif

                    </select>

                    <!-- QR BUTTON -->
                    <div id="btn-qr" style="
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



                    <button class="btn btn-primary btn-sm" id="btn-add">
                        + Pengajuan
                    </button>
                </div>
            </div>


            @if(in_array(strtolower(trim((string) auth()->user()->role)), ['fin', 'finance', 'finance acc'], true))
                <div class="pg-tabs"><button type="button" class="btn btn-primary btn-sm" id="vp-main">Pengajuan</button>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="vp-tab">Vendor Payment List</button></div>
            @endif
        </div>
        <div id="modal-qr" class="modal-qr">

            <div style="background:#111; padding:20px; border-radius:10px; text-align:center;opacity:0.95;">

                <h4 style="color:#fff;">Scan QR Pengajuan</h4>

                <!-- KOTAK SCANNER -->
                <div id="qr-reader" style="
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
    @if(in_array(strtolower(trim((string) auth()->user()->role)), ['fin', 'finance', 'finance acc'], true))
        <div id="vp-panel" class="box" style="display:none;padding:12px">
            <h4>Vendor Payment List</h4>
            <div class="d-flex" style="gap:8px;margin-bottom:12px"><input id="vp-filter" class="form-control"
                    placeholder="Filter Pengajuan ID" style="max-width:240px"><button id="vp-refresh"
                    class="btn btn-primary">Filter / Refresh</button></div>
            <div id="vp-scroll" class="pg-scroll">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Pengajuan ID</th>
                            <th>Type</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Jenis</th>
                            <th>Keterangan</th>
                            <th>Status / Sisa</th>
                            <th>Action</th>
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
                        <th>Keterangan</th>
                        <th>status</th>
                        <th>Created At</th>
                        <th class="director-pay-col" style="display:none">Added List Pay</th>
                        <th>Qr</th>
                        <th>#</th>
                    </tr>
                </thead>
                <tbody id="table-body"></tbody>
                <div id="not-allowed-msg" style="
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
    <!-- modal preview  -->
    {{-- ================= MODAL VIEW ================= --}}
    <div id="modal-view" class="modal-full">
        <div class="modal-full-content">

            <div class="modal-header">
                <h4>Detail Pengajuan</h4>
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
                <button type="button" class="btn-close close-modal nw-pengajuan-close" aria-label="Tutup">✕</button>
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

                        <div class="form-group mb-0">
                            <label class="nw-label">Type Pengajuan <span>*</span></label>
                            <select name="type_pengajuan" class="form-control nw-control" required>
                                <option value="">-- pilih --</option>
                                <option value="All Divisi">All Divisi</option>
                                <option value="Finance">Finance</option>
                                @if(auth()->user()?->hasAccess('pengajuan_director'))
                                    <option value="Director">Director</option>
                                @endif
                            </select>
                        </div>
                    </div>

                    {{-- FINANCE: struktur/ID dipertahankan agar JS lama tetap bekerja --}}
                    <div id="finance-section" class="nw-form-card nw-finance-card" style="display:none;">
                        <div class="nw-card-heading">
                            <span class="nw-heading-number">02</span>
                            <div>
                                <strong>Dokumen Finance</strong>
                                <small>Upload Excel untuk membaca detail pembayaran</small>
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
                                <input type="file" id="excelInput" accept=".xlsx,.xls" class="form-control nw-file-input">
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
                                grid-template-columns: repeat(5, minmax(0, 1fr));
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
                                <h4>Director Purchase Request</h4><small>Lengkapi informasi dan rincian pembelian.</small>
                            </div><span class="director-dept">Divisi: CEO</span>
                        </div>
                        <div class="director-meta">
                            <div class="director-field"><label>Request Date</label><input class="form-control" type="date"
                                    name="director_date" value="{{ now()->format('Y-m-d') }}"></div>
                            <div class="director-field"><label>Need by Date</label><input class="form-control" type="date"
                                    name="director_need"></div>
                            <div class="director-field"><label>Vendor Name</label><input class="form-control"
                                    name="director_vendor" placeholder="Isi di sini / kosongkan jika tidak ada"></div>
                            <div class="director-field"><label>No. Rek</label><input class="form-control"
                                    name="director_account" placeholder="Isi di sini / kosongkan jika tidak ada"></div>
                            <div class="director-field"><label>A/N</label><input class="form-control"
                                    name="director_account_name" placeholder="Isi di sini / kosongkan jika tidak ada"></div>
                        </div>
                        <div id="director-keterangan-slot"></div>
                        <div class="director-table-wrap">
                            <table class="table table-bordered director-grid">
                                <colgroup>
                                    <col style="width:3%">
                                    <col style="width:7%">
                                    <col style="width:9%">
                                    <col style="width:8%">
                                    <col style="width:24%">
                                    <col style="width:5%">
                                    <col style="width:5%">
                                    <col style="width:9%">
                                    <col style="width:8%">
                                    <col style="width:19%">
                                    <col style="width:3%">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>PO</th>
                                        <th>Supplier</th>
                                        <th>Category</th>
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


                        <div class="director-signatures">
                            @foreach([['Made By', auth()->user()], ['Knowing By', \App\Models\User::find(133)], ['Checked By', \App\Models\User::find(215)], ['Approved By', \App\Models\User::find(190)]] as $sign)
                                @php $emp = $sign[1] ? \App\Models\Karyawan::find($sign[1]->karyawan_id) : null; @endphp
                                <div class="director-sign"><b>{{ $sign[0] }}</b>
                                    <div style="height:65px"></div>
                                    <div class="director-sign-name">
                                        {{ $sign[1]?->name ?? '-' }}<small>{{ $emp ? (\App\Models\Divisi::find($emp->divisi_id)?->nama ?? '-') : '-' }}</small>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="director-attachments"><label class="nw-label">Attachment Image (optional)</label>
                            <div class="nw-photo-actions"><label class="nw-photo-btn">Pilih dari Galeri<input
                                        id="director-gallery" type="file" accept="image/*" multiple></label><label
                                    class="nw-photo-btn nw-photo-camera">Ambil dari Kamera<input id="director-camera"
                                        type="file" accept="image/*" capture="environment"></label></div>
                            <div id="director-preview" class="nw-image-preview"></div>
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
                            <div class="nw-radio-group">
                                <label class="nw-radio-card">
                                    <input type="radio" name="urgent" value="1">
                                    <span class="nw-radio-dot"></span>
                                    <span><strong>Urgent</strong><small>Perlu diproses segera</small></span>
                                </label>
                                <label class="nw-radio-card active">
                                    <input type="radio" name="urgent" value="0" checked>
                                    <span class="nw-radio-dot"></span>
                                    <span><strong>Normal</strong><small>Proses sesuai antrean</small></span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="nw-submit-area">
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

    <div id="chat-panel" style="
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
        <div style="
                padding:10px;
                border-bottom:1px solid #eee;
                display:flex;
                justify-content:space-between;
                align-items:center;
            ">
            <b>Discussion</b>

            <span id="btn-close-chat" style="
                    cursor:pointer;
                    font-size:18px;
                    color:#999;
                ">✕</span>
        </div>

        <div id="chat-body" style="
                flex:1;
                overflow:auto;
                padding:10px;
                background:#f9f9f9;
            "></div>
        <div style="padding:10px; border-top:1px solid #eee; display:flex; gap:8px; background:#fafafa;">

            <input id="chat-input" placeholder="Tulis pesan..." style="
                        flex:1;
                        border-radius:20px;
                        border:1px solid #ddd;
                        padding:8px 12px;
                        outline:none;
                    ">

            <button id="btn-send-chat-p" style="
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
                max-width: 1100px;
                margin: 0 auto 16px;
                background: #fff;
                border: 1px solid #e8edf3;
                border-radius: 16px;
                padding: 22px;
                box-shadow: 0 4px 18px rgba(16, 24, 40, .04);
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
                max-width: 1100px;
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
            $(document).on('change', '[name="type_pengajuan"]', function () {
                let val = $(this).val();
                $('#modal-pengajuan').toggleClass('director-active', val === 'Director');
                $('#director-section').toggle(val === 'Director');
                $('#keterangan-section').appendTo(val === 'Director' ? '#director-keterangan-slot' : '#normal-keterangan-slot');
                $('#keterangan-section textarea').attr('placeholder', val === 'Director' ? 'Isi di sini / kosongkan jika tidak ada' : 'Tambahkan keterangan jika diperlukan...');
                $('#director-section :input').prop('disabled', val !== 'Director');
                if (val === 'Director') {
                    $('#finance-section,#no-spk-section,#camera-section,#urgent-section').hide();
                    $('#normal-information-card').hide(); $('#divisi-section select').prop('disabled', true); $('#keterangan-section').show();
                    if (!$('#director-rows tr').length) $('#director-add').trigger('click');
                } else if (val === 'Finance') {
                    $('#normal-information-card').show(); $('#divisi-section select').prop('disabled', false);
                    $('#finance-section').show();
                    $('#divisi-section, #no-spk-section, #camera-section, #keterangan-section, #urgent-section').hide();
                } else {
                    $('#normal-information-card').show(); $('#divisi-section select').prop('disabled', false);
                    $('#finance-section').hide();
                    $('#divisi-section, #no-spk-section, #camera-section, #keterangan-section, #urgent-section').show();
                }
            });

            let directorFiles = [];
            function directorPreview() {
                const target = $('#director-preview').empty();
                directorFiles.forEach((file, i) => {
                    const box = $('<div>').css({ position: 'relative', width: '120px' }).appendTo(target);
                    const img = $('<img>').css({ width: '120px', height: '120px', objectFit: 'cover' }).appendTo(box);
                    const reader = new FileReader(); reader.onload = e => img.attr('src', e.target.result); reader.readAsDataURL(file);
                    $('<button type="button" class="btn btn-danger btn-sm">×</button>').css({ position: 'absolute', right: 0, top: 0 }).on('click', () => { directorFiles.splice(i, 1); directorPreview(); }).appendTo(box);
                });
            }
            $(document).on('change', '#director-gallery,#director-camera', function () {
                for (const file of this.files) { if (file.type.startsWith('image/') && file.size <= 10485760 && directorFiles.length < 20) directorFiles.push(file); else Swal.fire('Attachment', 'Maksimal 20 foto, 10 MB per foto.', 'warning'); }
                this.value = ''; directorPreview();
            });
            $(document).on('input', '.director-description, .director-remark', function () {
                this.style.height = 'auto';
                this.style.height = Math.max(48, this.scrollHeight + 2) + 'px';
            });
            $(document).on('click', '#director-header-save', function () {
                if (!$('#btn-submit').prop('disabled')) $('#btn-submit').trigger('click');
            });
            let directorIndex = 0;
            $(document).on('click', '#director-add', function () {
                const i = directorIndex++;
                const fields = ['po', 'supplier', 'category', 'description', 'qty', 'unit', 'price'];
                $('#director-rows').append(`<tr><td class="director-no"></td>${fields.map(f => f === 'price' ? `<td><div class="director-money"><span>Rp</span><input class="form-control director-price" inputmode="numeric" name="director_items[${i}][price]" placeholder="0"></div></td>` : f === 'description' ? `<td><textarea class="form-control director-description" rows="2" name="director_items[${i}][${f}]" placeholder="Isi deskripsi di sini"></textarea></td>` : `<td><input class="form-control" name="director_items[${i}][${f}]" ${['qty', 'price'].includes(f) ? 'type="number" min="0" step="any" placeholder="0"' : 'type="text" placeholder="Isi di sini" title="Kosongkan jika tidak ada"'}></td>`).join('')}<td><div class="director-money"><span>Rp</span><span class="director-line-total">0</span></div></td><td><textarea class="form-control director-remark" rows="2" style="width:100%;white-space:pre-wrap;overflow-wrap:anywhere;resize:vertical" name="director_items[${i}][keterangan]" placeholder="Isi di sini / kosongkan jika tidak ada"></textarea></td><td><button type="button" class="btn btn-danger btn-sm director-remove">×</button></td></tr>`);
                directorTotals();
            });
            function directorTotals() { let total = 0; $('#director-rows tr').each(function (i) { const r = $(this); r.find('.director-no').text(i + 1); const n = (Number(r.find('[name$="[qty]"]').val()) || 0) * (Number(String(r.find('[name$="[price]"]').val()).replace(/\./g, '')) || 0); r.find('.director-line-total').text(n.toLocaleString('id-ID')); total += n; }); $('#director-total').text(total.toLocaleString('id-ID')); }
            $(document).on('input', '#director-rows input', function () { if ($(this).hasClass('director-price')) { const digits = this.value.replace(/[^0-9]/g, ''); this.value = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.'); } directorTotals(); });
            $(document).on('click', '.director-remove', function () { $(this).closest('tr').remove(); directorTotals(); });
            // ===== OPEN / CLOSE MODAL =====
            $(document).on('click', '#btn-add', function (e) {
                e.preventDefault();
                e.stopPropagation();
                $('#modal-pengajuan').addClass('active');
                $('[name="type_pengajuan"]').trigger('change');
            });

            $(document).on('click', '#modal-pengajuan .close-modal', function (e) {
                e.preventDefault();
                e.stopPropagation();
                $('#modal-pengajuan').removeClass('active');
            });

            // ===== EXCEL PREVIEW + PARSING =====
            $(document).on('change', '#excelInput', function (e) {
                let file = e.target.files[0];
                if (!file) return;

                let reader = new FileReader();
                reader.onload = function (e) {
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

                        renderExcel(json);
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
            $(document).on('click', '.btn-delete', function () {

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

                        success: function (res) {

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

                        error: function (err) {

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
            $(document).on('click', '.btn-download-qr', function () {

                let id = $(this).data('id');
                let type = $(this).data('type');
                let user = $(this).data('user');
                let date = $(this).data('date');

                let textQR = 'A-' + id;

                let qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=${encodeURIComponent(id)}`;

                let img = new Image();
                img.crossOrigin = "anonymous";

                img.onload = function () {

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

                reader.onload = function (e) {
                    let img = new Image();

                    img.onload = function () {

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

                        canvas.toBlob(function (blob) {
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


            $('#btn-qr').on('click', function () {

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

                scanner.render(onScanSuccess, () => { });
            }
            $(document).on('click', '#close-qr', function () {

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
                beep.play().catch(() => { });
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
                    scanner.clear().catch(() => { });
                    scanner = null;
                }
            }
            let pgPage = 1, pgBusy = false, pgMore = true, pgVersion = 0, pgRequest;
            function pgLoad(reset = false) {
                if (reset) { pgVersion++; if (pgRequest) pgRequest.abort(); pgPage = 1; pgBusy = false; pgMore = true; lastData = []; $('#table-body').empty(); $('#pg-scroll').scrollTop(0); }
                if (pgBusy || !pgMore) return;
                let type = $('#filter-type').val();
                $('.director-pay-col').toggle(type === 'Director');
                if (type === 'Spk') return;
                // jumping to the purchasing tab
                if (type === 'Purchasing') {
                    window.location.href = '/pengajuan_purchasing?published=true';
                    return;
                }
                pgBusy = true; const version = pgVersion;
                pgRequest = $.ajax({
                    url: '/pengajuan/list',
                    data: {
                        type: type, page: pgPage, status: $('#filter-status').val()
                    },
                    success: function (res) {
                        if (version !== pgVersion) return;
                        pgMore = res.length === 10; pgPage++;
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
                            let statusHtml = '';

                            if (item.type_pengajuan === 'All Divisi') {

                                if (item.status === 'approved') {

                                    let tanggal = item.approved_date ?
                                        formatDateTime(item.approved_date) :
                                        '-';
                                    statusHtml = `
                        <span class="badge badge-success">
                            Approved<br>
                            <small>on ${tanggal} </small>
                        </span>
                    `;
                                } else {
                                    statusHtml = '<span class="badge badge-warning">Pending</span>';
                                }



                            } else if (item.type_pengajuan === 'Director') {
                                const names = (item.waiting_approvers || []).join(', ');
                                const safeNames = $('<div>').text(names).html();
                                if (item.status === 'approved') {
                                    statusHtml = '<span class="badge badge-success">Approved</span>';
                                } else if (item.status === 'rejected') {
                                    statusHtml = '<span class="badge badge-danger">Rejected</span>';
                                } else {
                                    statusHtml = `<span class="badge badge-warning" style="white-space:normal;text-align:left;line-height:1.4">Waiting${names ? ' [' + safeNames + ']' : ''}</span>`;
                                }
                            } else if (item.type_pengajuan === 'Finance') {

                                if (item.status === 'approved') {
                                    statusHtml =
                                        '<span class="badge badge-success">Approved</span>';
                                } else {

                                    // 🔥 cari step yang masih pending
                                    let pendingStep = item.approval_steps.find(s => s.status ===
                                        'pending');

                                    if (pendingStep) {
                                        statusHtml = `
                                            <span class="badge badge-warning">
                                                ⏳ ${pendingStep.step_name} - ${pendingStep.user_name ?? '-'} - ${pendingStep.status ?? '-'}
                                            </span>
                                        `;
                                    }
                                }

                            } else {
                                statusHtml = '<span class="badge badge-warning">Pending</span>';
                            }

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
                             ${btnExport}
                             ${btnDelete}


                            `;

                            html += `
                                <tr data-pengajuan-status="${item.status === 'approved' ? 'approved' : 'pending'}">
                                    <td>${lastData.length - res.length + i + 1}</td>
                                    <td><b>A-${item.id}</b></td>
                                    <td>${item.user ? item.user.name : '-'}</td>
                                    <td>${statusHtml}</td>
                                    <td style="min-width:120px;max-width:260px;white-space:normal;overflow-wrap:anywhere;">${$('<div>').text(item.keterangan || '-').html()}</td>
                                      <td>
                    ${item.urgent == 1
                                    ? '<span class="badge bg-danger">Urgent</span>'
                                    : '<span class="badge bg-secondary">Normal</span>'}
                </td>

                                    <td>${formatDate(item.created_at)}</td>
                                    ${type === 'Director' ? `<td class="director-pay-col" data-pay-id="${item.id}" style="text-align:center;white-space:nowrap">${item.added_list_pay ? '<span style="color:#198754;font-weight:bold">&#10003; Sudah</span>' : '<span style="color:#777">Belum</span>'}</td>` : ''}
                                    <td colspan="2">${btnView}</td>
                                </tr>
                            `;
                        });

                        $('#table-body').append(html);
                        applyPengajuanStatusFilter();
                    },
                    error: function (err) {
                        if (version !== pgVersion || err.statusText === 'abort') return;
                        if (err.status === 403) {

                            let msg = err.responseJSON?.message || 'You are not allowed';

                            showNotAllowed(msg);

                            // 🔥 kosongkan tabel biar gak misleading
                            $('#table-body').html(`
                            <tr>
                                <td colspan="${type === 'Director' ? 10 : 9}" style="text-align:center; padding:20px; color:#999;">
                                    Tidak ada data
                                </td>
                            </tr>
                        `);
                        }
                    }, complete: function () { if (version === pgVersion) { pgBusy = false; $('#pg-loading').text(pgMore ? 'Scroll untuk data berikutnya' : 'Semua data ditampilkan'); } }
                });
                $('#pg-loading').text('Loading...');
            }
            $('#filter-type').on('change', () => pgLoad(true));
            $('#pg-scroll').on('scroll', function () { if (this.scrollTop + this.clientHeight >= this.scrollHeight - 100) pgLoad(); });
            $(function () { pgLoad(true); });

            // =========================
            // 🔥 CLICK VIEW (EXPAND)
            // =========================
            $(document).on('click', '.btn-view-pengajuan', function () {
                let id = $(this).data('id');
                openPengajuanDetail(id);
            });

            function getQueryParam(param) {
                let urlParams = new URLSearchParams(window.location.search);
                return urlParams.get(param);
            }
            //    open MOdal
            window.deleteFinanceRowAction = function (button) {
                if (button.dataset.allowed !== '1') {
                    Swal.fire('Tidak dapat menghapus', 'Hanya role Finance / Finance ACC yang dapat menghapus item Finance.', 'warning');
                    return;
                }
                deleteFinanceRow(button, button.dataset.parent, button.dataset.detail);
            };
            async function deleteFinanceRow(button, parentId, detailId) {
                if (button.disabled) return;
                button.disabled = true;
                try {
                    const result = await Swal.fire({
                        title: 'Hapus item ini?', text: 'Hanya baris ini beserta lampirannya yang akan dihapus.',
                        icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33',
                        confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal'
                    });
                    if (!result.isConfirmed) return;
                    const res = await $.ajax({
                        url: '/pengajuan/' + parentId + '/finance-detail/' + detailId,
                        method: 'DELETE', headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
                    });
                    if (!res.status) throw new Error(res.message);
                    if (String(currentPengajuanId) === String(parentId) && $('#modal-view').hasClass('active')) {
                        openPengajuanDetail(parentId);
                    }
                    Swal.fire('Berhasil', res.message, 'success');
                } catch (err) {
                    Swal.fire('Gagal', err.responseJSON?.message || err.message || 'Item tidak dapat dihapus', 'error');
                } finally { button.disabled = false; }
            }

            const vpMoney = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
            const vpEsc = v => $('<div>').text(v ?? '-').html();
            let vpRows = [];
            function vpError(e) { Swal.fire('Gagal', e.responseJSON?.message || e.message || 'Request gagal', 'error'); }
            let vpPage = 1, vpBusy = false, vpMore = true, vpVersion = 0, vpRequest;
            function vpLoad(reset = true) { if (reset) { vpVersion++; if (vpRequest) vpRequest.abort(); vpPage = 1; vpBusy = false; vpMore = true; vpRows = []; $('#vp-body').empty(); $('#vp-scroll').scrollTop(0); } if (vpBusy || !vpMore) return; vpBusy = true; const version = vpVersion; $('#vp-loading').text('Loading...'); return vpRequest = $.get('/pengajuan/vendor-list', { pengajuan_id: $('#vp-filter').val(), page: vpPage }).done(rows => { if (version !== vpVersion) return; vpMore = rows.length === 10; const offset = vpRows.length; vpRows = vpRows.concat(rows); vpPage++; $('#vp-body').append(rows.map((r, i) => { const ps = r.payments.length ? r.payments : [{}]; return ps.map((p, j) => `<tr style="background:${r.status === 'Lunas' ? '#dcfce7' : '#fff3cd'}">${j === 0 ? `<td rowspan="${ps.length}">${offset + i + 1}</td><td rowspan="${ps.length}">${r.id}</td><td rowspan="${ps.length}">${vpEsc(r.type)}</td><td rowspan="${ps.length}">${vpMoney(r.total)}</td>` : ''}<td>${p.amount == null ? '-' : vpMoney(p.amount)}</td><td>${vpEsc(p.payment_type)}</td><td>${vpEsc(p.note)}</td>${j === 0 ? `<td rowspan="${ps.length}">${vpEsc(r.status)}<br>Sisa ${vpMoney(r.remaining)}</td><td rowspan="${ps.length}"><button class="btn btn-sm btn-outline-primary vp-detail" data-id="${r.id}">Detail</button> ${r.remaining > 0 ? `<button class="btn btn-sm btn-primary vp-pay" data-id="${r.id}">Add Payment</button>` : ''}</td>` : ''}</tr>`).join('') }).join('') || (offset === 0 ? '<tr><td colspan="9">Belum ada pengajuan.</td></tr>' : '')); }).fail(e => { if (version === vpVersion && e.statusText !== 'abort') vpError(e); }).always(() => { if (version === vpVersion) { vpBusy = false; $('#vp-loading').text(vpMore ? 'Scroll untuk data berikutnya' : 'Semua data ditampilkan'); } }); }
            $(document).on('click', '#vp-tab', () => { $('#vp-original').hide(); $('#vp-panel').show(); $('#vp-tab').addClass('btn-primary').removeClass('btn-outline-primary'); $('#vp-main').removeClass('btn-primary').addClass('btn-outline-primary'); vpLoad(); });
            $(document).on('click', '#vp-main', () => { $('#vp-panel').hide(); $('#vp-original').show(); $('#vp-main').addClass('btn-primary').removeClass('btn-outline-primary'); $('#vp-tab').removeClass('btn-primary').addClass('btn-outline-primary'); });
            $(document).on('click', '#vp-refresh', () => vpLoad(true));
            $('#vp-scroll').on('scroll', function () { if (this.scrollTop + this.clientHeight >= this.scrollHeight - 100) vpLoad(false); });
            $(document).on('click', '.vp-detail', function () { openPengajuanDetail($(this).data('id')); });
            $(document).on('click', '.vp-queue', async function () { const id = $(this).data('id'); this.disabled = true; try { await $.post('/pengajuan/vendor-queue/' + id, { _token: $('meta[name="csrf-token"]').attr('content') }); $('.director-pay-col[data-pay-id="' + id + '"]').html('<span style="color:#198754;font-weight:bold">&#10003; Sudah</span>'); openPengajuanDetail(id); Swal.fire('Berhasil', 'Masuk Payment List', 'success'); } catch (e) { vpError(e); } finally { this.disabled = false; } });
            $(document).on('click', '.vp-pay', async function () { const r = vpRows.find(x => x.id == $(this).data('id')); if (!r) return; const result = await Swal.fire({ title: 'Add Payment #' + r.id, html: `<div style="text-align:left">Total: ${vpMoney(r.total)}<br>Paid: ${vpMoney(r.paid)}<br>Sisa: ${vpMoney(r.remaining)}<br><label>Tanggal</label><input id="vp-date" type="date" class="form-control" value="${new Date().toLocaleDateString('en-CA')}"><label>Jenis</label><select id="vp-kind" class="form-control"><option>DP</option><option>Cicilan</option><option>Pelunasan</option></select><label>Nominal (Rp)</label><input id="vp-amount" class="form-control" inputmode="decimal"><div style="margin:8px 0">${[25, 50, 75].map(n => `<button type="button" class="btn btn-sm btn-outline-secondary vp-preset" data-amount="${Math.min(r.remaining, Math.round(r.total * n) / 100)}">${n}%</button>`).join(' ')} <button type="button" class="btn btn-sm btn-outline-secondary vp-preset" data-amount="${r.remaining}">Bayar Sisa</button></div><label>Keterangan</label><textarea id="vp-note" class="form-control"></textarea></div>`, showCancelButton: true, confirmButtonText: 'Save Payment', preConfirm: () => { const amount = Number($('#vp-amount').val()); if (!$('#vp-date').val() || !Number.isFinite(amount) || amount <= 0 || amount > r.remaining) { Swal.showValidationMessage('Tanggal dan nominal valid diperlukan'); return false; } return { amount, payment_type: $('#vp-kind').val(), payment_date: $('#vp-date').val(), note: $('#vp-note').val() }; } }); if (!result.isConfirmed) return; try { await $.post('/pengajuan/vendor-pay/' + r.id, { ...result.value, _token: $('meta[name="csrf-token"]').attr('content') }); vpLoad(); Swal.fire('Berhasil', 'Payment tersimpan', 'success'); } catch (e) { vpError(e); } });
            $(document).on('click', '.vp-preset', function () { $('#vp-amount').val($(this).data('amount')); });
            function openPengajuanDetail(id) {

                $.ajax({
                    url: '/pengajuan/detail/' + id,
                    success: function (res) {
                        currentPengajuanId = id;

                        console.log(res);

                        // buka modal
                        $('#modal-view').addClass('active');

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

                        $('#view-meta').html(metaHtml);

                        let contentHtml = '';
                        if (res.user_id == window.authUserIdd && res.type_pengajuan !== 'Director') {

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
                            const m = res.vendor_summary || {}; const money = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
                            contentHtml += `<div style="display:flex;justify-content:flex-end;gap:8px;margin-bottom:8px"><div><a class="btn btn-outline-primary" target="_blank" href="/pengajuan/director-print/${res.id}">Print PDF</a> ${res.can_vendor_finance && res.status === 'approved' && !m.queued ? `<button class="btn btn-primary vp-queue" data-id="${res.id}">Add to Payment List</button>` : ''}</div></div><div style="display:grid;grid-template-columns:1fr 1fr 1fr;align-items:center;gap:8px;color:#111"><div><img src="{{ asset('/assets/images/NEWWICKER WHITE.png') }}" height="80" alt="NewWicker" style="max-width:100%;object-fit:contain"></div><h4 style="text-align:center;margin:0;font-weight:bold">Purchase Request</h4><div style="justify-self:end;border:1px solid #222;padding:6px 16px;text-align:center"><small>Need by Date</small><br><b>${esc(d.need)}</b></div></div><div style="display:grid;grid-template-columns:1fr 1fr;border:1px solid #222;font-size:12px;margin-top:8px"><div style="padding:6px;border-right:1px solid #222;border-bottom:1px solid #222">Requisition No: A-${res.id} | Date: ${esc(d.date)}</div><div style="padding:6px;border-bottom:1px solid #222">Department: ${esc(res.divisi?.nama)}</div><div style="padding:6px;border-right:1px solid #222">Vendor: ${esc(d.vendor)}</div><div style="padding:6px">No. Rek: ${esc(d.account)} | A/N: ${esc(d.account_name)}</div><div style="grid-column:1/-1;border-top:1px solid #222;padding:6px;white-space:pre-wrap;overflow-wrap:anywhere">Keterangan: ${esc(res.keterangan)}</div></div><div style="overflow-x:auto;margin:12px 0"><table style="width:100%;min-width:950px;border-collapse:collapse;font-size:12px"><thead><tr style="background:#fff;color:#111">${['No', 'PO', 'Supplier', 'Category', 'Description', 'Qty', 'Sat', 'Unit Price', 'Total', 'Keterangan'].map(h => `<th style="border:1px solid #333;padding:9px;text-align:left">${h}</th>`).join('')}</tr></thead><tbody>${rows.map((r, i) => `<tr style="background:#fff">${[i + 1, esc(r.po), esc(r.supplier), esc(r.category), esc(r.description), esc(r.qty), esc(r.unit), money(r.price), money(r.total), esc(r.keterangan)].map((v, j) => `<td style="border:1px solid #333;padding:8px;vertical-align:top;text-align:${[5, 7, 8].includes(j) ? 'right' : j === 0 ? 'center' : 'left'};${[5, 7, 8].includes(j) ? 'white-space:nowrap' : 'white-space:pre-wrap;overflow-wrap:anywhere'}">${v}</td>`).join('')}</tr>`).join('')}</tbody><tfoot><tr style="background:#fff"><td colspan="8" style="border:1px solid #333;padding:9px;text-align:right"><b>Grand Total</b></td><td style="border:1px solid #333;padding:9px;text-align:right;white-space:nowrap"><b>${money(rows.reduce((a, r) => a + Number(r.total || 0), 0))}</b></td><td style="border:1px solid #333"></td></tr></tfoot></table></div><div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:15px"><div style="flex:0 1 390px;min-width:0;max-width:100%;margin-left:auto;overflow-x:auto;font-size:12px"><table style="width:100%;border-collapse:collapse;margin:0;color:#111;background:#fff"><thead><tr><th colspan="2" style="background:#2c3e50;color:#fff;border:1px solid #cbd5e1;padding:7px;text-align:center">Payment Summary</th></tr></thead><tbody>${[['Total', money(m.total)], ['Paid', money(m.paid)], ['Outstanding', money(m.remaining)], ['Status', esc(m.status)]].map(([label, value], i) => `<tr style="background:${i === 3 ? (m.status === 'Lunas' ? '#dcfce7' : '#fff3cd') : '#fff'}"><td style="border:1px solid #cbd5e1;padding:6px 8px;text-align:left">${label}</td><td style="border:1px solid #cbd5e1;padding:6px 8px;text-align:right;white-space:nowrap;font-weight:${i === 3 ? 'bold' : 'normal'}">${value}</td></tr>`).join('')}</tbody></table>${(m.payments || []).length ? `<table style="width:100%;border-collapse:collapse;margin:8px 0 0;color:#111;background:#fff"><thead><tr><th colspan="4" style="background:#eef2f6;color:#111;border:1px solid #cbd5e1;padding:6px;text-align:left">Payment History</th></tr><tr>${['No', 'Jenis', 'Nominal', 'Keterangan'].map(h => `<th style="background:#f8fafc;color:#111;border:1px solid #cbd5e1;padding:6px;text-align:left">${h}</th>`).join('')}</tr></thead><tbody>${(m.payments || []).map((p, i) => `<tr style="background:${i % 2 ? '#f8fafc' : '#fff'}">${[i + 1, esc(p.payment_type), money(p.amount), esc(p.note)].map((v, j) => `<td style="border:1px solid #cbd5e1;padding:6px;vertical-align:top;text-align:${j === 2 ? 'right' : j === 0 ? 'center' : 'left'};${j === 2 ? 'white-space:nowrap' : 'white-space:pre-wrap;overflow-wrap:anywhere'}">${v}</td>`).join('')}</tr>`).join('')}</tbody></table>` : ''}</div></div>`;
                            contentHtml += '<h5 class="mt-3">Attachment Images</h5><div style="display:flex;flex-wrap:wrap;gap:10px">';
                            (res.files || []).filter(f => f.type === 'image').forEach(f => { const url = esc(f.director_url); contentHtml += `<a href="${url}" target="_blank" rel="noopener"><img src="${url}" style="width:140px;height:140px;object-fit:cover" alt="Attachment" onerror="this.alt='File tidak ditemukan'"></a>`; });
                            contentHtml += '</div>';
                        } else if (res.type_pengajuan === 'Finance') {
                            const canDeleteRow = res.can_delete_finance_detail === true;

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
                                                <th>Nama Barang/Item/Jasa</th>
                                                <th>QTY</th>
                                                <th>Estimasi Harga Satuan</th>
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
                        onclick="handleTap(${d.id}, this)">

                        <td>${d.no}</td>
                        <td>${d.date}</td>
                        <td>${d.no_po}</td>
                        <td>${d.no_inv}</td>
                        <td>${d.type_biaya}</td>
                        <td><div style="display:flex;align-items:center;gap:8px">${canDeleteRow ? `<button type="button" class="btn-delete-finance-row" style="flex:0 0 auto;display:inline-block;background:#fff;color:#b91c1c;border:1px solid #b91c1c;padding:4px 7px;cursor:pointer;font-size:12px" title="Hapus item" aria-label="Hapus item" data-parent="${res.id}" data-detail="${d.id}" data-allowed="${canDeleteRow ? '1' : '0'}" onclick="event.stopPropagation(); window.deleteFinanceRowAction(this)" ondblclick="event.stopPropagation()">Hapus</button>` : ''}<span>${d.nama_barang}</span></div></td>
                        <td>${d.qty}</td>
                        <td>${formatRupiah(d.harga_satuan)}</td>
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

                            <td colspan="7"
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
                            let grandTotal = total;
                            let onHold = finalDetails.reduce((sum, d) => sum + (Number(d.qty) === 0 ? Number(d.total_harga || 0) : 0), 0);

                            contentHtml += `
            <tr style="background:#111; color:#fff;">
                <td colspan="9"
                    style="
                        text-align:right;
                        padding:25px 20px;
                    ">

                    <div style="
                        font-size:32px;
                        font-weight:bold;
                    ">
                        ${formatRupiah(grandTotal)}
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

                            if (res.type_pengajuan === 'All Divisi') {

                                contentHtml += `
                                            <div style="margin-bottom:15px;width:100%">
                                                <button class="btn btn-success w-100 btn-approve-all"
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
                                        <div style="display:flex; gap:80px; flex-wrap:wrap;">
                                `;

                        res.approval_steps.forEach((step, index) => {

                            // =========================
                            // STATUS
                            // =========================
                            let isApproved = step.status === 'approved';
                            let isPending = !isApproved;

                            // =========================
                            // 🔥 FIX UTAMA (ANTI GAGAL)
                            // =========================
                            let canApprove = (
                                step.user_id == window.authUserId ||
                                step.user?.id == window.authUserId
                            );

                            // =========================
                            // FALLBACK USER NAME
                            // =========================
                            if (res.type_pengajuan === 'Director') canApprove = Number(step.director_user_id) === Number(window.authUserIdd) && res.approval_steps.slice(0, index).every(s => s.status === 'approved');
                            let userName = step.user?.name ?? step.user_name ?? '-';
                            if (res.type_pengajuan === 'Director') userName = $('<div>').text(userName + ' — ' + (step.director_divisi || '-')).html();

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
                            const approvalUserId = res.type_pengajuan === 'Director' ? step.director_user_id : (mappedApprovalId ?? relatedApprovalId);
                            const hasUserImage = approvalUserId !== null &&
                                Object.prototype.hasOwnProperty.call(approvalImageVersions, String(
                                    approvalUserId));
                            const stepImage = hasUserImage ?
                                `/assets/${encodeURIComponent(approvalUserId)}.png?v=${approvalImageVersions[approvalUserId]}` :
                                (@json($defaultApprovalImageExists) ?
                                    `/assets/default.png?v=${@json($defaultApprovalImageVersion)}` :
                                    null);
                            if (isApproved && !hasUserImage) {
                                console.warn('Gambar approval belum ditemukan:', {
                                    user_name: step.user_name,
                                    user_id_terpetakan: mappedApprovalId,
                                    file_yang_diharapkan: approvalUserId ?
                                        `/assets/${approvalUserId}.png` :
                                        '(nama tidak cocok / duplikat di users)'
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

                            if (res.type_pengajuan === 'Director') {
                                const note = $('<div>').text(step.director_note || '').html();
                                const noteUI = isApproved ? (note ? `<div style="white-space:pre-wrap;overflow-wrap:anywhere;text-align:left;margin-top:8px"><b>Note:</b> ${note}</div>` : '') : canApprove ? `<button type="button" class="btn btn-outline-secondary btn-sm director-note-toggle" style="margin-top:8px">+ Note</button><textarea class="form-control director-approval-note" data-step="${step.id}" maxlength="2000" rows="3" style="display:none;margin-top:6px" placeholder="Isi di sini / kosongkan jika tidak ada"></textarea>` : '';
                                const directorTitle = $('<div>').text(step.step_name || '-').html();
                                const directorDept = $('<div>').text(step.director_divisi || '-').html();
                                const directorName = $('<div>').text(step.user?.name ?? step.user_name ?? '-').html();
                                const signature = isApproved ? (step.director_signature ? `<img src="${step.director_signature}" width="100" height="80" style="object-fit:contain">` : '') : canApprove ? `<button class="btn btn-success btn-approve" data-id="${step.id}" style="padding:10px 16px;cursor:pointer">TAP APPROVE</button>` : `<span class="badge badge-secondary">Waiting</span>`;
                                block = `<div style="min-width:0;flex:1;border:1px solid #cbd5e1;padding:12px;text-align:center"><div><b>${directorTitle}</b></div><div>${directorDept}</div><div style="min-height:80px;display:flex;align-items:center;justify-content:center">${signature}</div><div>${directorName}</div>${noteUI || '<div style="text-align:left;margin-top:8px"><b>Note:</b> -</div>'}</div>`;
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
                        $('#view-content').html(contentHtml + approvalHtml);
                        initImageViewer();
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
            $(document).ready(function () {

                let pengajuanId = getQueryParam('pengajuan_id');

                if (pengajuanId) {

                    console.log('AUTO OPEN:', pengajuanId);

                    // 🔥 trigger function yang sama kayak klik tombol
                    openPengajuanDetail(pengajuanId);

                }

            });

            // =========================
            // 🔥 CLICK APPROVE
            // =========================
            $(document).on('click', '.director-note-toggle', function () { $(this).next('textarea').toggle().filter(':visible').focus(); });
            $(document).on('click', '.btn-approve', function () {

                let id = $(this).data('id');

                Swal.fire({
                    title: 'Yakin approve?',
                    text: "Data akan disetujui",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, approve!',
                    cancelButtonText: 'Batal'
                }).then((result) => {

                    if (result.isConfirmed) {

                        $.post('/pengajuan/approve/' + id, {
                            director_note: $('.director-approval-note[data-step="' + id + '"]').val() || '',
                            _token: $('meta[name="csrf-token"]').attr('content')
                        })
                            .done(function (res) {

                                Swal.fire('Berhasil!', 'Data sudah di-approve', 'success')
                                    .then(() => location.reload());

                            })
                            .fail(function (xhr) {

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

            $('#btn-qr').on('click', function () {
                alert('Open QR Scanner'); // nanti bisa arahkan ke scanner
            });
            // Filter lokal: tidak mengubah data, API, atau approval.
            function applyPengajuanStatusFilter() {
                const status = $('#filter-status').val() || '';
                const keyword = String($('#search-pengajuan').val() || '').toLowerCase();
                let visibleNo = 0;
                $('#table-body tr[data-pengajuan-status]').each(function () {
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
            $(document).ready(function () {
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
            $('#galleryInput').on('change', function (e) {

                let files = Array.from(e.target.files);

                files.forEach(file => {
                    allFiles.push(file);
                });

                renderPreview();

            });

            // =========================
            // OPEN CAMERA
            // =========================
            $('#btn-camera').on('click', function () {

                $('#cameraInput').trigger('click');

            });

            // =========================
            // HASIL FOTO KAMERA
            // =========================
            $('#cameraInput').on('change', function (e) {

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

                        reader.onload = function (e) {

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
            $(document).on('click', '.remove-image', function () {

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

                    reader.onload = function (e) {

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
            $(document).on('click', '.remove-image', function () {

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
            $(document).on('click', '.btn-approve-all', function () {

                let id = $(this).data('id');

                Swal.fire({
                    title: 'Yakin approve?',
                    text: 'Data akan disetujui',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, approve!',
                    cancelButtonText: 'Batal'
                }).then((result) => {

                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: '/pengajuan/approve-all/' + id,
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },

                        success: function (res) {

                            Swal.fire('Berhasil!', res.message || 'Approved', 'success')
                                .then(() => location.reload());
                        },

                        error: function (xhr) {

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
            $(document).ready(function () {

                $(document).ready(function () {

                    $('#btn-submit').off('click').on('click', function (e) {

                        e.preventDefault();

                        let form = document.getElementById('form-pengajuan');

                        let formData = new FormData(form);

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
                        if (type === 'Director') { $('#director-rows .director-price').each(function () { formData.set(this.name, this.value.replace(/\./g, '')); }); directorFiles.forEach(file => formData.append('images[]', file)); sendAjax('/pengajuan/store', formData); return; }
                        if (type === 'All Divisi') {

                            sendChunkAjax('/pengajuan/store-all-divisi', formData);

                            return;
                        }

                        // =========================
                        // FINANCE
                        // =========================
                        formData.set('meta_json', JSON.stringify(excelMeta || []));
                        formData.set('details_json', JSON.stringify(excelDetails || []));
                        formData.set('approval_json', JSON.stringify(excelApproval || []));

                        sendAjax('/pengajuan/store', formData);

                    });

                });
            });
            $(document).on('click', '.btn-add-image', function () {

                let id = $(this).data('id');

                $('#addImageInput')
                    .data('id', id)
                    .trigger('click');
            });
            $(document).on('change', '#addImageInput', function () {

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

                    success: function (res) {

                        Swal.fire(
                            'Berhasil',
                            'Gambar berhasil ditambahkan',
                            'success'
                        ).then(() => {

                            openPengajuanDetail(pengajuanId);

                        });

                    },

                    error: function (xhr) {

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

            function sendAjax(url, formData) {

                $.ajax({
                    url: url,
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,

                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },

                    beforeSend: function () {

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

                    success: function (res) {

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

                    error: function (xhr) {

                        console.log(xhr);

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: xhr.responseJSON?.message || 'Server error'
                        });
                    },

                    complete: function () {
                        $('#btn-submit,#director-header-save').prop('disabled', false);
                    }
                });
            }

            function openCameraUpload(detailId) {
                currentDetailId = detailId;

                // trigger camera
                document.getElementById('cameraUpload').click();
            }
            $('#cameraUpload').on('change', function () {

                let files = this.files;

                if (!files.length) return;

                let formData = new FormData();

                formData.append('detail_id', currentDetailId);

                let promises = [];

                Array.from(files).forEach(file => {

                    promises.push(new Promise(resolve => {

                        fixImageOrientation(file, function (blob) {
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
                        success: function (res) {
                            Swal.fire('Berhasil!', 'Foto berhasil diupload', 'success');
                        },
                        error: function (xhr) {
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

            function handleTap(detailId, rowEl) {
                // 🔥 RESET semua active
                document.querySelectorAll('.row-inv').forEach(r => {
                    r.classList.remove('row-active');
                });

                // 🔥 set active
                rowEl.classList.add('row-active');
                let now = new Date().getTime();
                let tapGap = now - lastTap;

                if (tapGap < 300 && tapGap > 0) {
                    // 🔥 DOUBLE TAP
                    openCameraUpload(detailId);

                } else {
                    // 🔥 SINGLE TAP
                    setTimeout(() => {
                        // kalau tidak double tap
                        if (new Date().getTime() - lastTap >= 300) {
                            openViewer(detailId);
                        }
                    }, 300);
                }

                lastTap = now;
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
            let currentPengajuanId = getQueryParam('pengajuan_id');

            $(document).on('click', '#btn-chat', function () {
                console.log('CHAT CLICKED', currentPengajuanId);

                $('#chat-panel').show();

                if (currentPengajuanId) {
                    loadMessages();
                } else {
                    console.warn('ID belum ada');
                }
            });

            function loadMessages() {

                $.get('/pengajuan/messages/' + currentPengajuanId, function (res) {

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
            $(document).on('keypress', '#chat-input', function (e) {
                if (e.which === 13) {
                    $('#btn-send-chat-p').click();
                }
            });
            $(document).on('click', '#btn-close-chat', function () {
                $('#chat-panel').hide();
            });
            $(document).on('click', '#btn-send-chat-p', function () {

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
                }, function () {

                    $('#chat-input').val('');
                    loadMessages();

                }).fail(function (xhr) {
                    console.log(xhr.responseText);
                    alert('Gagal kirim pesan');
                });

            });
            $(document).on('click', '.btn-export-excel', function () {

                let id = $(this).data('id');

                window.open('/pengajuan/export/' + id, '_blank');
            });
        </script>
        <script>
            window.authUserIdd = "{{ auth()->id() }}";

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
            $('#filter-type').change(function () {

                if ($(this).val() == 'Spk') {
                    window.location.href = '/spk/request-r';
                }

            });
            // =====================================================
            // CLOSE MODAL DETAIL PENGAJUAN
            // =====================================================
            $(document).on('click', '#btn-close-detail', function (e) {
                e.preventDefault();
                e.stopPropagation();

                $('#modal-view').removeClass('active');
            });
        </script>
@endsection
