@extends('master.master')
@section('title', 'Absen Sekarang')

@section('content')
    <style>
        .attendance-page {
            color-scheme: dark;
            max-width: 480px;
            margin: 12px auto;
            padding: 16px;
            background: #111b24;
            color: #eef5fa;
            border: 1px solid #263744;
            border-radius: 20px;
            font-family: inherit
        }

        .attendance-page * {
            box-sizing: border-box
        }

        .attendance-page .card {
            background: #1d2b38;
            color: #eef5fa;
            border: 0;
            border-radius: 12px !important;
            box-shadow: none !important;
            margin-bottom: 10px !important;
            overflow: hidden
        }

        .att-brand {
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .08em;
            margin-bottom: 22px;
            color: #dce8ef
        }

        .att-head {
            display: flex;
            flex-direction: column;
            gap: 4px;
            margin-bottom: 12px
        }

        .att-name {
            font-size: 16px;
            font-weight: 500
        }

        .att-clock {
            font-size: 32px;
            line-height: 1.15;
            font-weight: 750;
            color: #fff;
            font-variant-numeric: tabular-nums
        }

        .att-date,
        .att-division {
            font-size: 12px;
            color: #b5c5d3
        }

        .attendance-page .att-camera-card {
            background: transparent;
            padding: 0 !important
        }

        .att-camera {
            position: relative;
            background: #182734;
            border-radius: 10px;
            overflow: hidden;
            width: 90%;
            aspect-ratio: 3/4;
            max-height: 50vh;
            margin: auto
        }

        .att-camera video {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
            transform: scaleX(-1)
        }

        .att-placeholder {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: #dce8ef;
            padding: 20px;
            background: #182734;
            text-align: center
        }

        .att-placeholder[hidden],
        .attendance-page [hidden] {
            display: none !important
        }

        .att-person {
            width: 42%;
            max-width: 160px;
            color: #63788d
        }

        .att-frame {
            position: absolute;
            inset: 28% 20% 32%;
            pointer-events: none;
            background: linear-gradient(#5eead4, #5eead4) left top/38px 4px, linear-gradient(#5eead4, #5eead4) left top/4px 38px, linear-gradient(#5eead4, #5eead4) right top/38px 4px, linear-gradient(#5eead4, #5eead4) right top/4px 38px, linear-gradient(#5eead4, #5eead4) left bottom/38px 4px, linear-gradient(#5eead4, #5eead4) left bottom/4px 38px, linear-gradient(#5eead4, #5eead4) right bottom/38px 4px, linear-gradient(#5eead4, #5eead4) right bottom/4px 38px;
            background-repeat: no-repeat
        }

        .att-status {
            position: absolute;
            bottom: 12px;
            left: 8px;
            right: 8px;
            text-align: center;
            color: #5eead4 !important;
            font-size: 11px;
            background: #111b24dd;
            border-radius: 20px;
            padding: 6px;
            margin: 0;
            pointer-events: none
        }

        .att-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
            margin: 8px 0 0
        }

        .att-actions .btn {
            min-height: 54px;
            border: 0;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            background: #223342;
            color: #fff
        }

        .att-actions .btn:first-child {
            background: #0d9488
        }

        .att-actions .btn:disabled {
            opacity: .48
        }

        .att-maintenance {
            font-size: 11px;
            color: #9fb0bf;
            margin: 9px 0 0;
            text-align: center
        }

        .attendance-page .text-muted {
            color: #a9bbc9 !important
        }

        .attendance-page h5 {
            font-size: 14px;
            font-weight: 700;
            color: #eef5fa
        }

        .attendance-page .row>div {
            min-width: 0
        }

        .attendance-page .row {
            margin: 0
        }

        .attendance-page .row>div {
            width: 100%;
            max-width: 100%;
            flex: 0 0 100%;
            padding: 0
        }

        .attendance-page table {
            font-size: 12px;
            white-space: nowrap;
            margin-bottom: 0;
            color: #e5edf4;
            --bs-table-bg: transparent;
            --bs-table-color: #e5edf4;
            --bs-table-striped-bg: #263746;
            --bs-table-striped-color: #e5edf4
        }

        .attendance-page table th,
        .attendance-page table td {
            background: transparent !important;
            color: #e5edf4 !important;
            border-color: #344656 !important
        }

        .attendance-page .table-responsive {
            overflow-x: auto
        }

        .att-history {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            border-top: 1px solid #344656;
            padding-top: 12px;
            margin-bottom: 12px
        }

        .att-history>div:last-child {
            text-align: right
        }

        .att-history small {
            display: block;
            color: #b5c5d3
        }

        .att-history strong {
            font-size: 20px;
            color: #fff
        }

        .attendance-page .card details summary {
            cursor: pointer;
            font-size: 12px;
            color: #a9bbc9;
            padding: 5px 0
        }

        .attendance-page .card details[open] summary {
            margin-bottom: 8px
        }

        @media(max-width:576px) {
            .attendance-page {
                margin: 0 auto;
                padding: 12px;
                border-radius: 12px
            }

            .att-camera {
                max-height: 45vh
            }

            .attendance-page .card {
                padding: 12px !important
            }

            .attendance-page .att-camera-card {
                padding: 0 !important
            }
        }

        .att-presensi-loading {
            position: absolute;
            inset: 0;
            z-index: 5;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: rgba(11, 20, 29, .85);
            color: #fff;
            text-align: center;
            padding: 12px;
        }

        .att-presensi-spinner {
            width: 36px;
            height: 36px;
            border: 3px solid #344656;
            border-top-color: #5eead4;
            border-radius: 50%;
            animation: attPresensiSpin .8s linear infinite;
        }

        @keyframes attPresensiSpin {
            to {
                transform: rotate(360deg);
            }
        }

        .att-presensi-loading strong {
            font-size: 15px;
        }

        .att-presensi-loading small {
            font-size: 11px;
            color: #b5c5d3;
        }

        .attendance-page.att-processing .att-actions {
            pointer-events: none;
            opacity: .55;
        }

        @media (prefers-reduced-motion: reduce) {
            .att-presensi-spinner {
                animation-duration: 2s;
            }
        }
    </style>
    <div class="attendance-page">
        <div class="att-brand mt-4">ATTENDANCE</div>
        <div class="att-head">
            <div class="att-name">Hello, {{ auth()->user()->name }}</div>
            <div id="clock" class="att-clock"></div>
            <div class="att-date">{{ now()->translatedFormat('l, d M') }} <span class="att-division">·
                    {{ $divId->nama ?? '-' }}</span></div>
        </div>
        <div id="permissionAlert" class="alert alert-danger" style="display:none">Kamera belum siap atau izin belum diberikan.
        </div>
        <div class="card att-camera-card text-center">
            <div class="att-camera">
                <video id="camera" autoplay muted playsinline webkit-playsinline></video>
                <div id="cameraPlaceholder" class="att-placeholder"><svg class="att-person" viewBox="0 0 100 100"
                        aria-hidden="true">
                        <circle cx="50" cy="29" r="22" fill="currentColor" />
                        <path d="M10 95 Q10 58 50 58 Q90 58 90 95Z" fill="currentColor" />
                    </svg><span id="cameraMessage">Menyiapkan kamera...</span><button type="button" id="btnAktifkan"
                        class="btn btn-light btn-sm" hidden>Aktifkan Kamera</button></div>
                <div class="att-frame" aria-hidden="true"></div>
                <div id="attendanceLoading" class="att-presensi-loading" role="status" aria-live="polite" hidden>
                    <div class="att-presensi-spinner" aria-hidden="true"></div>
                    <strong>Proses Presensi</strong>
                    <small>Please wait a moment...</small>
                    <small>Do not close this page.</small>
                </div>
                <div id="cameraStatus" class="att-status" role="status">Menghubungkan kamera...</div>
            </div>
            <canvas id="snapshot" width="400" height="300" class="d-none"></canvas>
            <div class="att-actions">
                <button class="btn btn-success" id="btnAbsenMasuk" disabled><i class="fa fa-sign-in"
                        aria-hidden="true"></i>Masuk</button>
                <button class="btn btn-danger" id="btnAbsenKeluar" disabled><i class="fa fa-sign-out"
                        aria-hidden="true"></i>Keluar</button>
                <button class="btn btn-primary" id="btnLemburMasuk" disabled><i class="fa fa-clock-o"
                        aria-hidden="true"></i>Lembur In</button>
                <button class="btn btn-warning" id="btnLemburKeluar" disabled><i class="fa fa-clock-o"
                        aria-hidden="true"></i>Lembur Out</button>
            </div>
            <p id="lokasi-info" class="att-maintenance">
                {{ $locationEnabled ? 'Mendeteksi lokasi...' : 'Location feature is under maintenance.' }}</p>
            <p id="jarak-info" class="small mb-0"></p>

        </div>

        {{-- RIWAYAT ABSEN --}}
        <div class="row">

            <div class="col-md-6">

                <div class="card shadow-sm p-3">
                    <h5 class="mb-3">Riwayat Hari Ini</h5>
                    @php($todayAttendance = $riwayat->first())
                    <div class="att-history">
                        <div><small>Masuk</small><strong>{{ $todayAttendance->jam_masuk ?? '--:--' }}</strong></div>
                        <div><small>Keluar</small><strong>{{ $todayAttendance->jam_keluar ?? '--:--' }}</strong></div>
                    </div>
                    <details>
                        <summary>Detail absensi &amp; foto</summary>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Jam Masuk</th>
                                        <th>Jam Keluar</th>
                                        <th>Status</th>
                                        <th>Foto Masuk</th>
                                        <th>Foto Keluar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($riwayat as $absen)
                                        <tr>
                                            <td>{{ $absen->tanggal }}</td>
                                            <td>{{ $absen->jam_masuk ?? '-' }}</td>
                                            <td>{{ $absen->jam_keluar ?? '-' }}</td>
                                            <td>{{ $absen->keterangan ?? '-' }}</td>
                                            @foreach ([$absen->foto, $absen->foto_keluar] as $photo)
                                                <td>
                                                    @if ($photo)
                                                        <a href="{{ asset('storage/' . $photo) }}" target="_blank"
                                                            rel="noopener"><img src="{{ asset('storage/' . $photo) }}"
                                                                width="64" alt="Foto absen"
                                                                style="border-radius:5px"></a>
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">Belum ada data absen hari ini
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </details>
                </div>
            </div>

            <!-- RIWAYAT LEMBUR -->
            <div class="col-md-6">

                <div class="card shadow-sm p-3">

                    <h5>Riwayat Lembur Hari Ini</h5>

                    <div class="table-responsive">
                        <table class="table table-striped">

                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Masuk</th>
                                    <th>Keluar</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse($riwayatLembur as $item)
                                    <tr>

                                        <td>{{ $item->tanggal }}</td>

                                        <td>{{ $item->jam_masuk }}</td>

                                        <td>{{ $item->jam_keluar ?? '-' }}</td>

                                        <td>
                                            @if ($item->validate)
                                                <span class="label success">
                                                    Valid
                                                </span>
                                            @else
                                                <span class="label warning">
                                                    Pending
                                                </span>
                                            @endif
                                        </td>

                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="4" class="text-center">
                                            Belum ada lembur hari ini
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        const sudahKeluar = {{ $riwayat->whereNotNull('jam_keluar')->count() ? 'true' : 'false' }};
        // ================= QC JOGJA =================
        // 180 utnuk pa rohmad jogja
        const isQcJogja = {{ auth()->user()->id == 182 ? 'true' : 'false' }};
        console.log(isQcJogja)
        // ================= JAM REALTIME =================
        function updateClock() {
            const now = new Date();
            const time = now.toLocaleTimeString('id-ID', {
                hour12: false
            });
            document.getElementById('clock').textContent = time;
        }
        setInterval(updateClock, 1000);
        updateClock();

        // ================= AKTIFKAN KAMERA =================
        const video = document.getElementById('camera');
        const canvas = document.getElementById('snapshot');
        const context = canvas.getContext('2d');


        // ================= DATA KANTOR =================
        const locationEnabled = @json($locationEnabled);
        const kantorLat = @json($officeLat);
        const kantorLng = @json($officeLng);
        const maxRadius = @json($radius); // meter

        // ================= DETEKSI LOKASI =================
        let latitude = null,
            longitude = null;

        function hitungJarak(lat1, lon1, lat2, lon2) {
            const R = 6371;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat / 2) ** 2 +
                Math.cos(lat1 * Math.PI / 180) *
                Math.cos(lat2 * Math.PI / 180) *
                Math.sin(dLon / 2) ** 2;
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            return R * c;
        }

        function perbaruiLokasi(pos) {
            latitude = pos.coords.latitude;
            longitude = pos.coords.longitude;

            const jarakKm = hitungJarak(latitude, longitude, kantorLat, kantorLng);
            const jarakMeter = jarakKm * 1000;
            const jarakBulatan = Math.round(jarakMeter);

            document.getElementById('lokasi-info').textContent =
                `Koordinat: ${latitude.toFixed(5)}, ${longitude.toFixed(5)}`;

            /*
            ================= QC JOGJA =================
            */
            if (isQcJogja) {

                document.getElementById('jarak-info').classList.remove('text-danger');
                document.getElementById('jarak-info').classList.add('text-primary');

                document.getElementById('jarak-info').textContent =
                    `Hy QC jogja anda berada di jarak ${jarakBulatan} meter`;

                enableCameraButtons();

                return;
            }

            /*
            ================= USER NORMAL =================
            */
            document.getElementById('jarak-info').textContent =
                `Jarak dari kantor: ${jarakKm.toFixed(2)} km`;

            if (jarakMeter <= maxRadius) {

                document.getElementById('jarak-info').classList.remove('text-danger');
                document.getElementById('jarak-info').classList.add('text-success');

                enableCameraButtons();

            } else {

                document.getElementById('jarak-info').classList.remove('text-success');
                document.getElementById('jarak-info').classList.add('text-danger');

                document.getElementById('jarak-info').textContent +=
                    ' (Terlalu jauh dari kantor)';

                document.getElementById('btnAbsenMasuk').disabled = true;
                document.getElementById('btnAbsenKeluar').disabled = true;
            }
        }

        function gagalLokasi(err) {
            document.getElementById('lokasi-info').textContent =
                'Lokasi tidak dapat dideteksi: ' + err.message;
            document.getElementById('jarak-info').textContent = '';
        }

        // ================= KIRIM ABSEN =================
        // Non-blocking attendance notifications (SweetAlert2 toast mode).
        // Set false to hide diagnostic timings in DevTools Console.
        const ATTENDANCE_TIMING = true;
        let attendanceStartedAt = 0;
        let attendanceProcessing = false;
        let attendanceReloading = false;

        function startAttendanceLoading() {
            if (attendanceProcessing || attendanceReloading) return false;
            attendanceProcessing = true;
            attendanceStartedAt = performance.now();
            document.getElementById('attendanceLoading').hidden = false;
            document.querySelector('.attendance-page').classList.add('att-processing');
            return true;
        }

        function attendanceToast(options, message, icon) {
            const opts = typeof options === 'string' ? {
                    title: options,
                    text: message,
                    icon: icon
                } :
                options;
            if (attendanceProcessing) {
                attendanceProcessing = false;
                attendanceReloading = opts.icon === 'success';
                document.getElementById('attendanceLoading').hidden = true;
                if (!attendanceReloading) document.querySelector('.attendance-page').classList.remove('att-processing');
            }
            return Swal.fire({
                ...opts,
                toast: true,
                position: 'top-end',
                width: 'min(360px, 92vw)',
                showConfirmButton: false,
                showCloseButton: true,
                timer: opts.icon === 'success' ? 2000 : opts.icon === 'warning' ? 4000 : 5000,
                timerProgressBar: true
            });
        }

        function cameraReady() {
            return video.srcObject && video.readyState >= 2 && video.videoWidth > 0;
        }

        function enableCameraButtons() {
            if (!cameraReady()) return;
            ['btnAbsenMasuk', 'btnAbsenKeluar', 'btnLemburMasuk', 'btnLemburKeluar'].forEach(id => document.getElementById(
                id).disabled = false);
        }

        function preparePhoto() {
            if (!cameraReady()) {
                attendanceToast('Kamera belum siap', 'Aktifkan kamera terlebih dahulu.', 'warning');
                return false;
            }
            // Optimize upload size; original aspect ratio is preserved.
            canvas.width = Math.min(video.videoWidth, 640);
            canvas.height = Math.round(canvas.width * video.videoHeight / video.videoWidth);
            return true;
        }

        function ambilFoto(status) {
            if (!startAttendanceLoading()) return;
            try {
                if (!preparePhoto()) return;

                context.drawImage(video, 0, 0, canvas.width, canvas.height);

                canvas.toBlob(blob => {
                    if (!blob || !blob.size) {
                        attendanceToast("Foto gagal", "Silakan ulangi pengambilan foto.", "error");
                        return;
                    }

                    const uploadStartedAt = performance.now();
                    if (ATTENDANCE_TIMING) console.debug('[Presensi] Capture + JPEG:', Math.round(uploadStartedAt -
                        attendanceStartedAt), 'ms; photo:', Math.round(blob.size / 1024), 'KB');
                    const formData = new FormData();
                    formData.append('status', status);
                    formData.append('foto', blob, 'absen.jpg');
                    if (locationEnabled) {
                        formData.append('latitude', latitude);
                        formData.append('longitude', longitude);
                    }

                    fetch('{{ route('absen.storeAbsen') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: formData
                        })
                        .then(async res => {

                            const data = await res.json();
                            if (ATTENDANCE_TIMING) console.debug('[Presensi] Request:', Math.round(
                                    performance.now() - uploadStartedAt), 'ms; server:', res.headers
                                .get('Server-Timing') || 'unavailable');

                            // ================= 403 =================
                            if (res.status === 403) {
                                attendanceToast({
                                    icon: 'warning',
                                    title: 'Tidak Diizinkan',
                                    text: data.message
                                });
                                return;
                            }

                            // ================= ERROR LAIN =================
                            if (!res.ok || data.success !== true) {
                                throw new Error(data.message || 'Terjadi kesalahan');
                            }

                            return data;
                        })
                        .then(data => {

                            if (!data) return;

                            attendanceToast({
                                icon: 'success',
                                title: 'Berhasil',
                                text: data.message,
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => location.reload());

                        })
                        .catch(err => {

                            attendanceToast({
                                icon: 'error',
                                title: 'Error',
                                text: err.message
                            });

                        });

                }, 'image/jpeg', 0.8);
            } catch (err) {
                attendanceToast('Error', err.message, 'error');
            }
        }

        document.getElementById('btnAbsenMasuk')
            .addEventListener('click', () => ambilFoto('masuk'));

        document.getElementById('btnAbsenKeluar')
            .addEventListener('click', () => ambilFoto('keluar'));
    </script>

    <script>
        let cameraStarting = false;
        const retryCamera = document.getElementById('btnAktifkan');
        retryCamera.addEventListener('click', initPermission);
        async function initPermission() {
            if (cameraStarting || cameraReady()) return;
            cameraStarting = true;
            const placeholder = document.getElementById('cameraPlaceholder');
            const message = document.getElementById('cameraMessage');
            const status = document.getElementById('cameraStatus');
            placeholder.hidden = false;
            retryCamera.hidden = true;
            message.textContent = 'Menyiapkan kamera...';
            try {
                if (!navigator.mediaDevices?.getUserMedia) throw new Error(
                    'Kamera membutuhkan HTTPS dan browser yang mendukung.');
                if (video.srcObject) video.srcObject.getTracks().forEach(track => track.stop());
                video.muted = true;
                video.srcObject = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: 'user'
                    },
                    audio: false
                });
                await video.play();
                if (!cameraReady()) await new Promise((resolve, reject) => {
                    const timer = setTimeout(() => {
                        video.removeEventListener('loadeddata', ready);
                        reject(new Error('Kamera belum siap'));
                    }, 10000);

                    function ready() {
                        clearTimeout(timer);
                        resolve();
                    }
                    video.addEventListener('loadeddata', ready, {
                        once: true
                    });
                    if (cameraReady()) {
                        video.removeEventListener('loadeddata', ready);
                        ready();
                    }
                });
                if (!cameraReady()) throw new Error('Kamera belum siap');
                placeholder.hidden = true;
                status.textContent = '● Kamera aktif — siap mengambil foto';
                status.style.color = '#15803d';
                if (!locationEnabled) enableCameraButtons();
                else navigator.geolocation.getCurrentPosition(perbaruiLokasi, gagalLokasi, {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0
                });
            } catch (err) {
                if (video.srcObject) video.srcObject.getTracks().forEach(track => track.stop());
                video.srcObject = null;
                message.textContent = 'Izinkan kamera untuk melanjutkan absensi.';
                status.textContent = 'Kamera belum aktif. Periksa izin kamera browser dan HTTPS.';
                retryCamera.hidden = false;
            } finally {
                cameraStarting = false;
            }
        }
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initPermission, {
            once: true
        });
        else initPermission();
        document
            .getElementById('btnLemburMasuk')
            .addEventListener('click', () => {
                if (attendanceProcessing || attendanceReloading) return;

                if (!sudahKeluar) {

                    attendanceToast({
                        icon: 'warning',
                        title: 'Belum Checkout',
                        text: 'Silahkan checkout absen terlebih dahulu sebelum masuk lembur'
                    });

                    return;
                }

                ambilFotoLembur('masuk');
            });

        function ambilFotoLembur(status) {
            if (!startAttendanceLoading()) return;
            try {
                if (!preparePhoto()) return;

                context.drawImage(video, 0, 0, canvas.width, canvas.height);

                canvas.toBlob(blob => {
                    if (!blob || !blob.size) {
                        attendanceToast("Foto gagal", "Silakan ulangi pengambilan foto.", "error");
                        return;
                    }

                    const uploadStartedAt = performance.now();
                    if (ATTENDANCE_TIMING) console.debug('[Presensi] Capture + JPEG:', Math.round(uploadStartedAt -
                        attendanceStartedAt), 'ms; photo:', Math.round(blob.size / 1024), 'KB');
                    const formData = new FormData();

                    formData.append('status', status);
                    formData.append('foto', blob, 'lembur.jpg');
                    if (locationEnabled) {
                        formData.append('latitude', latitude);
                        formData.append('longitude', longitude);
                    }

                    fetch('{{ route('lembur.store') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: formData
                        })
                        .then(async res => {
                            const data = await res.json();
                            if (ATTENDANCE_TIMING) console.debug('[Presensi] Request:', Math.round(
                                    performance.now() - uploadStartedAt), 'ms; server:', res.headers
                                .get('Server-Timing') || 'unavailable');
                            if (!res.ok || !data.success) throw new Error(data.message ||
                                "Gagal menyimpan lembur");
                            return data;
                        })
                        .then(data => {

                            attendanceToast({
                                icon: 'success',
                                title: 'Berhasil',
                                text: data.message
                            }).then(() => location.reload());

                        }).catch(err => attendanceToast('Error', err.message, 'error'));

                }, 'image/jpeg', 0.8);
            } catch (err) {
                attendanceToast('Error', err.message, 'error');
            }
        }

        document.getElementById('btnLemburKeluar').addEventListener('click', () => ambilFotoLembur('keluar'));
    </script>
@endsection
