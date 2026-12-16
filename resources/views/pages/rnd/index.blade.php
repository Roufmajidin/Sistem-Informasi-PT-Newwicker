@extends('master.master')
@section('title', 'CAD - master data')
@section('content')

    @php
        $detail = $find->detail ?? [];
    @endphp

    <div class="padding cad-modern">
        <div class="box">


            <div class="cad-heading"><i class="fa fa-clone cad-icon"></i>
                <div style="flex:1">
                    <h2>CAD Management</h2><small>Engineering / Technical Drawing</small>
                </div><button class="btn cad-back" type="button" onclick="history.back()"><i class="fa fa-arrow-left"></i>
                    Back</button>
            </div>
            <input type="hidden" id="role" value="{{ auth()->user()->role }}">
            <input type="hidden" id="id" value="{{ auth()->user()->role }}">

            {{-- ================= HEADER INFO ================= --}}
            <div class="box-body">
                <!-- Upload CAD: fixed popup, existing upload IDs preserved -->
                <div id="modal-upload" style="display:none;" role="dialog" aria-modal="true"
                    aria-labelledby="cad-upload-title">
                    <div class="cad-upload-dialog">
                        <div class="cad-upload-heading">
                            <div>
                                <h4 id="cad-upload-title">Upload CAD</h4><small>Technical drawing document</small>
                            </div>
                            <i class="fa fa-upload cad-icon" aria-hidden="true"></i>
                        </div>
                        <label for="cad-file">CAD File</label>
                        <input type="file" id="cad-file" class="form-control">
                        <label for="master-sample">Master Sample / Ukuran</label>
                        <input type="text" id="master-sample" class="form-control" placeholder="Master Sample / Ukuran">
                        <div class="progress" style="height:20px; display:none;">
                            <div id="progress-bar"
                                style="height:100%;width:0%;background:#28a745;color:#fff;text-align:center;">0%</div>
                        </div>
                        <div class="cad-upload-actions">
                            <button type="button" class="btn btn-default btn-sm" id="btn-close-modal">Close</button>
                            <button type="button" class="btn btn-primary btn-sm" id="btn-submit-upload"><i
                                    class="fa fa-upload"></i> Upload</button>
                        </div>
                    </div>
                </div>
                <div class="cad-product">
                    <div class="cad-photo">
                        @if (!empty($detail['photo']))
                        <img src="{{ $detail['photo'] }}" alt="Product photo">@else<span>No Image</span>
                        @endif
                    </div>
                    <div class="cad-info"><small>PRODUCT INFORMATION</small>
                        <h3>{{ $detail['description'] ?? '-' }}</h3>
                        <div class="cad-codes">
                            <div><small>NW CODE</small><strong class="cad-nw">{{ $detail['nw_code'] ?? '-' }}</strong></div>
                            <div><small>ARTICLE
                                    CODE</small><strong>{{ $detail['article_nr_'] ?? ($detail['article_nr_nw'] ?? '-') }}</strong>
                            </div>
                        </div>
                    </div>
                </div>
                {{-- ================= 2 COLUMN ================= --}}
                <div class="row">

                    {{-- ================= LEFT : CAD ================= --}}
                    <div class="col-md-12">

                        <div class="box cad-files">
                            <div class="cad-heading">
                                <div style="flex:1">
                                    <h4>CAD Files</h4><small>Technical drawing documents</small>
                                </div><button class="btn btn-primary btn-sm" id="btn-upload-cad"><i
                                        class="fa fa-upload"></i> Upload CAD</button>
                            </div>
                            <div class="box-body">
                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>File</th>
                                                <th>Ver</th>
                                                <th>By</th>
                                                <th>Status</th>
                                                <th>Master Sample</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>

                                        <tbody>
                                            @forelse($cads as $i => $cad)
                                                <tr>
                                                    <td>{{ $i + 1 }}</td>

                                                    <td>
                                                        <a href="{{ asset('storage/' . $cad->file_path) }}" target="_blank">
                                                            View
                                                        </a>
                                                    </td>

                                                    <td><b>V{{ $cad->version }}</b></td>
                                                    <td>{{ $cad->user->name ?? '-' }}</td>
                                                    <td>{{ $cad->status ?? '-' }}</td>
                                                    <td>{{ $cad->master_sample ?? '-' }}</td>
                                                    <td>
                                                        <a href="/cad/edit/{{ $cad->id }}"
                                                            class="btn btn-xs btn-warning">
                                                            Edit
                                                        </a>

                                                        <button class="btn btn-xs btn-danger btn-delete"
                                                            data-id="{{ $cad->id }}">
                                                            Del
                                                        </button>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="7" class="text-center text-muted">
                                                        <div class="cad-empty"><i
                                                                class="fa fa-folder-open-o"></i><strong>Belum ada
                                                                CAD</strong><span>Upload file CAD untuk memulai.</span><a
                                                                href="/cad" class="cad-master-link">Go to Master CAD <i
                                                                    class="fa fa-arrow-right"></i></a></div>
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>

                                    </table>
                                </div>

                            </div>
                        </div>

                    </div>



                </div>
            </div>
        </div>

        <!-- script -->
        <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>

        <script>
            $(document).on('click', '#btn-upload-cad', function() {
                $('#modal-upload').fadeIn();
            });

            $(document).on('click', '#btn-close-modal', function() {
                $('#modal-upload').fadeOut();
            });

            $(document).on('click', '#btn-submit-upload', function() {

                let file = $('#cad-file')[0].files[0];

                if (!file) {
                    alert('Pilih file dulu');
                    return;
                }

                let formData = new FormData();
                formData.append('file', file);
                formData.append('article_code', @json($id)); // dari controller
                formData.append('master_sample', $('#master-sample').val());
                formData.append('_token', "{{ csrf_token() }}");

                $('.progress').show();
                console.log($('#master-sample').val());
                $.ajax({
                    url: '/cad/upload',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,

                    xhr: function() {
                        let xhr = new window.XMLHttpRequest();

                        xhr.upload.addEventListener("progress", function(e) {
                            if (e.lengthComputable) {
                                let percent = Math.round((e.loaded / e.total) * 100);

                                $('#progress-bar')
                                    .css('width', percent + '%')
                                    .text(percent + '%');
                            }
                        });

                        return xhr;
                    },

                    success: function(res) {
                        alert('Upload berhasil');

                        $('#modal-upload').hide();
                        $('#progress-bar').css('width', '0%').text('0%');

                        location.reload(); // refresh list CAD
                    },

                    error: function() {
                        alert('Upload gagal');
                    }
                });
            });
        </script>

        <style>
            /*  */
            .bom-header {
                text-align: center;
                font-weight: bold;
                font-size: 16px;
                border: 1px solid #000;
                padding: 8px;
            }

            .bom-info td {
                border: 1px solid #000;
                padding: 6px;
            }

            .bom-table th,
            .bom-table td {
                border: 1px solid #000;
                padding: 6px;
            }

            .bom-table th {
                text-align: center;
            }

            /*  */
            .box {
                height: 100%;
            }

            .table-scroll {
                max-height: 400px;
                overflow-y: auto;
                position: relative;
            }

            /* freeze header */
            .table-scroll thead th {
                position: sticky;
                top: 0;
                /* background: #f5f5f5; */
                z-index: 2;
            }

            /* optional: freeze kolom pertama */
            .table-scroll th:first-child,
            .table-scroll td:first-child {
                position: sticky;
                left: 0;
                /* background: #fff; */
                z-index: 1;
            }

            /* biar header lebih tegas */
            .table-scroll thead th {
                border-bottom: 2px solid #ddd;
            }

            .cad-modern>.box {
                background: #f1f5f9;
                border: 0;
                border-radius: 14px;
                padding: 16px;
                box-shadow: none;
            }

            .cad-modern .cad-heading {
                display: flex;
                align-items: center;
                gap: 12px;
                margin-bottom: 14px;
            }

            .cad-modern .cad-icon {
                background: #e3ecfa;
                color: #2563eb;
                padding: 12px;
                border-radius: 9px;
            }

            .cad-modern h2,
            .cad-modern h3,
            .cad-modern h4 {
                margin: 0 0 5px;
                color: #172438;
                font-weight: 600;
            }

            .cad-modern h2 {
                font-size: 20px;
            }

            .cad-modern h3 {
                font-size: 17px;
                margin: 8px 0 12px;
            }

            .cad-modern h4 {
                font-size: 16px;
            }

            .cad-modern small {
                color: #64748b;
                font-size: 12px;
            }

            .cad-modern .cad-back {
                background: transparent;
                color: #334155;
                border: 0;
            }

            .cad-modern>.box>.box-body,
            .cad-modern .cad-files>.box-body {
                padding: 0;
            }

            .cad-modern .cad-product {
                display: flex;
                align-items: center;
                gap: 18px;
                background: white;
                border-radius: 12px;
                padding: 16px;
                margin-bottom: 14px;
            }

            .cad-modern .cad-photo {
                width: 140px;
                height: 100px;
                flex-shrink: 0;
                background: #f1f3f5;
                border-radius: 8px;
                overflow: hidden;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .cad-modern .cad-photo img {
                width: 100%;
                height: 100%;
                object-fit: contain;
            }

            .cad-modern .cad-info {
                flex: 1;
                min-width: 0;
            }

            .cad-modern .cad-codes {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 12px;
            }

            .cad-modern .cad-codes strong {
                display: block;
                margin-top: 5px;
                color: #172438;
            }

            .cad-modern .cad-codes .cad-nw {
                color: #2563eb;
                font-size: 18px;
            }

            .cad-modern .cad-files {
                background: white;
                border: 0;
                border-radius: 12px;
                padding: 14px;
                box-shadow: none;
            }

            .cad-modern #btn-upload-cad {
                background: #2563eb;
                border: 0;
                border-radius: 8px;
                padding: 9px 13px;
            }

            .cad-modern .cad-files table {
                margin: 0;
                border: 0;
            }

            .cad-modern .cad-files thead th {
                background: #eaf1fb !important;
                color: #334155 !important;
                border: 0 !important;
                padding: 12px 10px;
                white-space: nowrap;
            }

            .cad-modern .cad-files tbody td {
                border: 0;
                border-bottom: 1px solid #edf0f5;
                vertical-align: middle;
            }

            .cad-modern .cad-empty {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 10px;
                padding: 32px 12px;
                background: white;
                color: #64748b;
            }

            .cad-modern .cad-empty>i {
                font-size: 25px;
            }

            .cad-modern .cad-empty strong {
                color: #172438;
            }

            .cad-modern .cad-master-link {
                color: #2563eb;
                font-weight: 600;
                padding: 6px 10px;
            }

            @media(max-width:576px) {
                .cad-modern .cad-product {
                    gap: 10px;
                    padding: 12px
                }

                .cad-modern .cad-photo {
                    width: 90px;
                    height: 85px
                }

                .cad-modern h2 {
                    font-size: 16px
                }

                .cad-modern .cad-codes {
                    gap: 6px
                }
            }

            /* Upload popup: fixed overlay, no additional modal library required. */
            #modal-upload {
                position: fixed;
                inset: 0;
                z-index: 20000;
                background: rgba(15, 23, 42, .58);
                overflow-y: auto;
                padding: 20px;
            }

            #modal-upload .cad-upload-dialog {
                position: relative;
                top: 50%;
                transform: translateY(-50%);
                margin: 0 auto;
                width: 100%;
                max-width: 460px;
                background: #fff;
                border-radius: 14px;
                padding: 24px;
                box-shadow: 0 20px 60px rgba(15, 23, 42, .25);
                color: #172438;
            }

            #modal-upload .cad-upload-heading {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                margin-bottom: 20px;
            }

            #modal-upload label {
                display: block;
                font-size: 12px;
                font-weight: 600;
                margin: 14px 0 7px;
            }

            #modal-upload .form-control {
                width: 100%;
                height: auto;
                min-height: 40px;
                border: 1px solid #dce4ef;
                border-radius: 8px;
                padding: 9px;
            }

            #modal-upload .progress {
                margin: 16px 0 0;
            }

            #modal-upload .cad-upload-actions {
                display: flex;
                justify-content: flex-end;
                gap: 8px;
                margin-top: 22px;
            }

            #modal-upload .cad-upload-actions .btn {
                border-radius: 8px;
                padding: 9px 16px;
            }

            #modal-upload #btn-submit-upload {
                background: #2563eb;
                color: #fff;
                border: 0;
            }

            @media(max-height:480px) {
                #modal-upload .cad-upload-dialog {
                    top: 0;
                    transform: none;
                }
            }
        </style>
    </div>
@endsection
