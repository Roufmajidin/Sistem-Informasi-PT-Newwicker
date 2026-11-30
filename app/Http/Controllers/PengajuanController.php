<?php
namespace App\Http\Controllers;

use App\Models\ApprovalMessage;
use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Pengajuan;
use App\Models\PengajuanApprovalStep;
use App\Models\PengajuanDetail;
use App\Models\PengajuanDivisi;
use App\Models\PengajuanMeta;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

class PengajuanController extends Controller
{
    //
    public function index()
    {
        $divisis = Divisi::orderBy('nama')->get();

        return view('pages.pengajuan.index', compact('divisis'));
    }

    public function store(Request $request)
    {
        if (trim((string) $request->type_pengajuan) === 'Director') {
            abort_unless(auth()->user()?->hasAccess('pengajuan_director'), 403);
        }
        $directorUploadedPaths = [];
        DB::beginTransaction();

        try {

            $type = trim($request->type_pengajuan);
            if ($type === 'Director') {
                $user = auth()->user();
                abort_unless($user && $user->hasAccess('pengajuan_director'), 403);
                $v = $request->validate([
                    'director_date' => 'required|date',
                    'director_need' => 'nullable|date',
                    'director_vendor' => 'nullable|string|max:255',
                    'director_account' => 'nullable|string|max:100',
                    'director_account_name' => 'nullable|string|max:255',
                    'director_items' => 'required|array|min:1|max:200',
                    'director_items.*.description' => 'required|string|max:1000',
                    'director_items.*.qty' => 'required|numeric|gt:0',
                    'director_items.*.price' => 'required|numeric|min:0',
                    'director_items.*.po' => 'nullable|string|max:100',
                    'director_items.*.supplier' => 'nullable|string|max:255',
                    'director_items.*.category' => 'nullable|string|max:150',
                    'director_items.*.unit' => 'nullable|string|max:50',
                    'director_items.*.keterangan' => 'nullable|string|max:2000',
                    'images' => 'nullable|array|max:20',
                    'images.*' => 'required|image|max:10240',
                ]);
                $ceoDivisi = Divisi::whereRaw('UPPER(TRIM(nama)) = ?', ['CEO'])->first();
                if (!$ceoDivisi) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['divisi_id' => 'Divisi CEO belum tersedia.']);
                }
                $people = [$user, User::findOrFail(133), User::findOrFail(215), User::findOrFail(190)];
                $pengajuan = Pengajuan::create([
                    'type_pengajuan' => 'Director',
                    'user_id' => $user->id,
                    'status' => 'pending',
                    'divisi_id' => $ceoDivisi->id,
                    'request_date' => $v['director_date'],
                    'need_date' => $v['director_need'] ?? null,
                    'vendor_name' => $v['director_vendor'] ?? null,
                    'bank_account' => $v['director_account'] ?? null,
                    'account_name' => $v['director_account_name'] ?? null,
                    'keterangan' => $request->keterangan,
                ]);
                foreach ($v['director_items'] as $item) {
                    PengajuanDivisi::create([
                        'pengajuan_id' => $pengajuan->id,
                        'divisi_id' => $ceoDivisi->id,
                        'nama_barang' => Str::limit($item['description'], 255, ''),
                        'po_no' => $item['po'] ?? null,
                        'supplier' => $item['supplier'] ?? null,
                        'category' => $item['category'] ?? null,
                        'description' => $item['description'],
                        'qty' => $item['qty'],
                        'unit' => $item['unit'] ?? null,
                        'price' => $item['price'],
                        'keterangan' => $item['keterangan'] ?? null,
                    ]);
                }
                foreach ($request->file('images', []) as $image) {
                    $path = $image->store('pengajuan', 'public');
                    if (!$path) {
                        throw new \RuntimeException('Gagal menyimpan foto');
                    }
                    $directorUploadedPaths[] = $path;
                    DB::table('pengajuan_files')->insert(['pengajuan_id' => $pengajuan->id, 'file_path' => $path, 'type' => 'image', 'created_at' => now(), 'updated_at' => now()]);
                }
                $insertSteps = [];
                foreach ($people as $i => $person) {
                    $insertSteps[] = ['pengajuan_id' => $pengajuan->id, 'step_order' => $i + 1, 'step_name' => ['Made By', 'Knowing By', 'Checked By', 'Approved By'][$i], 'user_name' => $person->name, 'status' => $i === 0 ? 'approved' : 'pending', 'approved_at' => $i === 0 ? now() : null, 'created_at' => now(), 'updated_at' => now()];
                }
                PengajuanApprovalStep::insert($insertSteps);
                DB::commit();
                return response()->json(['status' => true, 'message' => 'Pengajuan Director berhasil disimpan']);
            }

            // =========================
            // 🔥 ALL DIVISI
            // =========================
            if ($type === 'All Divisi') {

                $pengajuan = Pengajuan::create([
                    'type_pengajuan' => $type,
                    'user_id' => auth()->id() ?? 1,
                    'status' => 'pending',
                    'no_spk' => $request->no_spk ?? '',
                    'keterangan' => $request->keterangan,
                    'divisi_id' => $request->divisi_id,
                ]);

                // =========================
                // 🔥 FILE UPLOAD
                // =========================
                if ($request->hasFile('images')) {

                    foreach ($request->file('images') as $img) {

                        $filename =
                            'pengajuan_' .
                            time() .
                            '_' .
                            Str::random(5) .
                            '.' .
                            $img->getClientOriginalExtension();

                        $path = $img->storeAs(
                            'pengajuan',
                            $filename,
                            'public'
                        );

                        DB::table('pengajuan_files')->insert([
                            'pengajuan_id' => $pengajuan->id,
                            'file_path' => $path,
                            'type' => 'image',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                DB::commit();

                return response()->json([
                    'status' => true,
                    'message' => '✅ Berhasil disimpan (All Divisi)',
                ]);
            }

            // =========================
            // 🔥 FINANCE
            // =========================
            if ($type === 'Finance') {

                $meta = json_decode($request->meta_json, true);
                $details = json_decode($request->details_json, true) ?? [];
                $approval = json_decode($request->approval_json, true) ?? [];

                // =========================
                // 🔥 DEBUG LOG
                // =========================
                // Log::info([
                //     'meta' => $meta,
                //     'details_count' => count($details),
                // ]);

                // =========================
                // 🔥 VALIDASI META
                // =========================
                if (!$meta || !isset($meta['nomor'])) {

                    DB::rollback();

                    return response()->json([
                        'status' => false,
                        'message' => '❌ Meta tidak valid',
                    ], 422);
                }

                // =========================
                // 🔥 FORMAT TANGGAL
                // =========================
                $tanggal = null;

                if (!empty($meta['tanggal'])) {

                    try {

                        $tanggal = \Carbon\Carbon::createFromFormat(
                            'd/m/Y',
                            trim($meta['tanggal'])
                        )->format('Y-m-d');

                    } catch (\Exception $e) {

                        DB::rollback();

                        return response()->json([
                            'status' => false,
                            'message' => '❌ Format tanggal salah: ' . $meta['tanggal'],
                        ], 422);
                    }
                }

                // =========================
                // 🔥 CEK DUPLIKAT
                // =========================
                $exists = PengajuanMeta::where('tanggal', $tanggal)
                    ->where('nomor', trim($meta['nomor']))
                    ->exists();

                if ($exists) {

                    DB::rollback();

                    return response()->json([
                        'status' => false,
                        'message' =>
                            '❌ Data sudah ada (Tanggal: ' .
                            $meta['tanggal'] .
                            ' / No: ' .
                            $meta['nomor'] .
                            ')',
                    ], 422);
                }

                // =========================
                // 🔥 INSERT PENGAJUAN
                // =========================
                $pengajuan = Pengajuan::create([
                    'type_pengajuan' => $type,
                    'user_id' => auth()->id() ?? 1,
                    'status' => 'pending',
                    'keterangan' => $request->keterangan,
                ]);

                // =========================
                // 🔥 INSERT META
                // =========================
                PengajuanMeta::create([
                    'pengajuan_id' => $pengajuan->id,
                    'tanggal' => $tanggal,
                    'nomor' => trim($meta['nomor']),
                    'type_pembayaran' => $meta['type_pembayaran'] ?? null,
                    'total_transfer' => $meta['transfer'] ?? 0,
                    'grand_total' => $meta['grand_total'] ?? 0,
                ]);

                // =========================
                // 🔥 DETAIL
                // =========================
                $insertDetails = [];

                foreach ($details as $d) {

                    // skip kosong
                    if (empty($d['no'])) {
                        continue;
                    }

                    // =========================
                    // 🔥 FORMAT DATE DETAIL
                    // =========================
                    $detailDate = null;

                    if (!empty($d['date'])) {

                        try {

                            $detailDate =
                                \Carbon\Carbon::createFromFormat(
                                    'd/m/Y',
                                    trim($d['date'])
                                )->format('Y-m-d');

                        } catch (\Exception $e) {

                            // Log::warning([
                            //     'detail_date_error' => $d['date'],
                            // ]);
                        }
                    }

                    $insertDetails[] = [

                        'pengajuan_id' => $pengajuan->id,

                        'no' => $d['no'] ?? null,

                        'date' => $detailDate,

                        'no_po' => $d['no_po'] ?? '',

                        'no_inv' => $d['no_inv'] ?? '',

                        'type_biaya' => $d['type_biaya'] ?? '',

                        'nama_barang' => $d['nama_barang'] ?? '',

                        'qty' => $d['qty'] ?? 0,

                        'harga_satuan' => str_replace('.', '', $d['harga_satuan'] ?? 0),

                        'total_harga' => str_replace('.', '', $d['total_harga'] ?? 0),

                        'created_at' => now(),

                        'updated_at' => now(),
                    ];
                }

                // =========================
                // 🔥 INSERT DETAIL
                // =========================
                if (!empty($insertDetails)) {

                    PengajuanDetail::insert($insertDetails);
                }

                // =========================
                // 🔥 APPROVAL STEP
                // =========================

                $steps = [

                    [
                        'name' => 'Made By',
                        'user' => auth()->user()->name ?? 'Lidiyah',
                    ],
                    [
                        'name' => 'Checked By',
                        'user' => 'Bima Seno',
                    ],

                    [
                        'name' => 'Knowing By',
                        'user' => 'Eka Wahyuning Lestari',
                    ],

                    // [
                    //     'name' => 'Knowing By',
                    //     'user' => 'Stanley',
                    // ],

                    [
                        'name' => 'Approve By',
                        'user' => 'HBJ TANS',
                    ],

                    [
                        'name' => 'RECORD & CASHIED By',
                        'user' => 'Lidiyah',
                    ],
                ];

                $insertSteps = [];

                foreach ($steps as $i => $s) {

                    $insertSteps[] = [

                        'pengajuan_id' => $pengajuan->id,

                        'step_order' => $i + 1,

                        'step_name' => $s['name'],

                        'user_name' => $s['user'],

                        'status' => $i === 0
                            ? 'approved'
                            : 'pending',

                        'approved_at' => $i === 0
                            ? now()
                            : null,

                        'created_at' => now(),

                        'updated_at' => now(),
                    ];
                }

                PengajuanApprovalStep::insert($insertSteps);

                DB::commit();

                return response()->json([
                    'status' => true,
                    'message' => '✅ Pengajuan Finance berhasil disimpan',
                ]);
            }

            DB::rollback();

            return response()->json([
                'status' => false,
                'message' => '❌ Type pengajuan tidak dikenali',
            ], 422);

        } catch (\Exception $e) {

            DB::rollback();
            foreach ($directorUploadedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            // Log::error([
            //     'message' => $e->getMessage(),
            //     'line' => $e->getLine(),
            //     'file' => $e->getFile(),
            // ]);

            return response()->json([
                'status' => false,
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
            ], 500);
        }
    }
    public function storeAllDivisi(Request $request)
    {
        DB::beginTransaction();

        try {

            if (!$request->hasFile('images')) {
                return response()->json([
                    'status' => false,
                    'message' => 'Foto wajib diisi',
                ], 422);
            }
            if ($request->type_pengajuan === 'Finance' && !$request->divisi_id) {
                return back()->with('error', 'Divisi wajib diisi untuk Finance');
            }

            // =========================
            // 1. SIMPAN PENGAJUAN
            // =========================

            if ($request->pengajuan_id) {

                $pengajuan = Pengajuan::find($request->pengajuan_id);

            } else {

                $pengajuan = Pengajuan::create([
                    'type_pengajuan' => $request->type_pengajuan,
                    'user_id' => auth()->id() ?? 1,
                    'status' => 'pending',
                    'no_spk' => $request->no_spk ?? '',
                    'keterangan' => $request->keterangan,
                    'divisi_id' => $request->divisi_id,
                    'urgent' => $request->urgent,
                ]);
            }
            // =========================
            // 2. SIMPAN FILE
            // =========================
            foreach ($request->file('images') as $img) {

                $filename = 'pengajuan_' . time() . '_' . Str::random(5) . '.' . $img->getClientOriginalExtension();

                $path = $img->storeAs('pengajuan', $filename, 'public');

                // 🔥 pakai tabel kamu
                DB::table('pengajuan_files')->insert([
                    'pengajuan_id' => $pengajuan->id,
                    'file_path' => $path,
                    'type' => 'image', // 🔥 bisa nanti pdf dll
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => '✅ Pengajuan berhasil disimpan',
                'pengajuan_id' => $pengajuan->id,
            ]);

        } catch (\Exception $e) {

            DB::rollback();

            return response()->json([
                'status' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    public function addImage(Request $request, $id)
    {
        $pengajuan = Pengajuan::findOrFail($id);

        // hanya pembuat pengajuan
        if ($pengajuan->user_id != auth()->id()) {

            return response()->json([
                'status' => false,
                'message' => 'Anda bukan pembuat pengajuan'
            ], 403);
        }

        $request->validate([
            'images' => 'required',
            'images.*' => 'image|max:10240'
        ]);

        foreach ($request->file('images') as $img) {

            $filename =
                'pengajuan_' .
                time() .
                '_' .
                Str::random(5) .
                '.' .
                $img->getClientOriginalExtension();

            $path = $img->storeAs(
                'pengajuan',
                $filename,
                'public'
            );

            DB::table('pengajuan_files')->insert([
                'pengajuan_id' => $pengajuan->id,
                'file_path' => $path,
                'type' => 'image',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Gambar berhasil ditambahkan'
        ]);
    }
    public function reset()
    {
        if (app()->environment('production')) {
            abort(403);
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        DB::table('pengajuan_approval_steps')->truncate();
        DB::table('pengajuan_details')->truncate();
        DB::table('pengajuan_meta')->truncate();
        DB::table('pengajuans')->truncate();

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        return "🔥 Reset selesai";
    }
    public function list(Request $request)
    {
        // dd($request->all());
        $user = auth()->user();
        $type = trim($request->type ?? '');
        if ($type === 'Director') {
            abort_unless($user?->hasAccess('pengajuan_director'), 403);
            $query = Pengajuan::with(['user', 'approvalSteps', 'divisi'])->where('type_pengajuan', 'Director')->withExists(['vendorPayments as added_list_pay' => fn($q) => $q->whereIn('status', ['queued', 'posted'])]);
            if (!$this->vendorFinance() && !in_array((int) $user->id, [133, 215, 190], true)) {
                $query->where('user_id', $user->id);
            }
            $rows = $this->pengajuanListPage($query, $request);
            foreach ($rows as $row) {
                $row->setAttribute('waiting_approvers', $row->approvalSteps
                    ->where('status', 'pending')->sortBy('step_order')
                    ->pluck('user_name')->filter()->values());
            }
            return response()->json($rows);
        }


        $karyawan = Karyawan::find($user->karyawan_id);
        if (
            $user &&
            strtolower($user->email) === 'factory@newwicker.com' &&
            $type === 'Finance'
        ) {
            return response()->json([
                'message' => 'Not Allowed'
            ], 403);
        }
        if (!$karyawan) {
            return response()->json([]);
        }

        $divisiId = $karyawan->divisi_id;

        // 🔥 divisi yang boleh akses Finance & All Divisi
        $allowedDivisi = [26, 38, 32, 46, 37];

        $query = Pengajuan::with(['user', 'approvalSteps', 'divisi'])->where('type_pengajuan', '!=', 'Director');

        $type = trim($request->type);

        // =========================
        // 🔥 ADMIN HRD (25)
        // =========================
        if ($divisiId == 25) {

            if ($type) {
                // hanya boleh Finance & All Divisi
                if (!in_array($type, ['Finance', 'All Divisi'])) {
                    return response()->json([
                        'message' => 'You are not allowed',
                    ], 403);
                }

                $query->where('type_pengajuan', $type);
            } else {
                // 🔥 HRD bisa lihat dua-duanya
                $query->whereIn('type_pengajuan', ['Finance', 'All Divisi']);
            }
        }

        // =========================
        // 🔥 DIVISI ALLOWED
        // =========================
        elseif (in_array($divisiId, $allowedDivisi)) {

            if ($type) {

                // ❌ selain Finance & All Divisi ditolak
                if (!in_array($type, ['Finance', 'All Divisi'])) {
                    return response()->json([
                        'message' => 'Type not allowed',
                    ], 403);
                }

                $query->where('type_pengajuan', $type);
            }

            // kalau kosong → tampil semua (Finance + All Divisi)
        }

        // =========================
        // 🔥 USER BIASA
        // =========================
        else {

            // ❌ Finance tidak boleh
            if ($type === 'Finance') {
                return response()->json([
                    'message' => 'You are not allowed',
                ], 403);
            }

            // ✅ hanya data milik sendiri
            $query->where('user_id', $user->id);

            if ($type) {
                $query->where('type_pengajuan', $type);
            }
        }

        return response()->json(
            $this->pengajuanListPage($query, $request)
        );
    }
    private function pengajuanListPage($query, Request $request)
    {
        if ($request->status === 'approved')
            $query->where('status', 'approved');
        if ($request->status === 'pending')
            $query->where(function ($q) {
                $q->where('status', '!=', 'approved')->orWhereNull('status');
            });
        $query->latest()->orderByDesc('id');
        return $request->has('page') ? $query->forPage(max(1, (int) $request->page), 10)->get() : $query->get();
    }

    // Director only: read the private master image after approval.
    private function directorSignatureData($uid, $step): ?string
    {
        if (!$uid || $step->status !== 'approved')
            return null;
        $path = DB::table('signatures')->where('user_id', $uid)->value('image');
        if (!$path || !str_starts_with($path, 'signatures/'))
            return null;
        $disk = Storage::disk('local');
        if (!$disk->exists($path))
            return null;
        $bytes = $disk->get($path);
        if (!$bytes || strlen($bytes) > 4194304)
            return null;
        $info = @getimagesizefromstring($bytes);
        $mime = $info['mime'] ?? '';
        if (!in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true))
            return null;
        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    public function detail($id)
    {
        $data = Pengajuan::with([
            'user',
            'files',
            'meta',
            'details',
            'approvalSteps.user:id,name,email', // 🔥 FIX
        ])->findOrFail($id);

        if ($data->type_pengajuan === 'Director') {
            abort_unless($this->vendorFinance() || (int) $data->user_id === (int) auth()->id() || in_array((int) auth()->id(), [133, 215, 190], true), 403);
            $data->load('divisi');
            $items = $data->divisiItems()->orderBy('id')->get();
            $legacy = [];
            if (\Illuminate\Support\Facades\Schema::hasTable('pengajuan_director_payloads')) {
                $legacy = json_decode(DB::table('pengajuan_director_payloads')->where('pengajuan_id', $id)->value('payload') ?? '{}', true) ?: [];
            }
            $payload = $items->isEmpty() ? $legacy : [
                'date' => $data->request_date ? \Carbon\Carbon::parse($data->request_date)->format('Y-m-d') : null,
                'need' => $data->need_date ? \Carbon\Carbon::parse($data->need_date)->format('Y-m-d') : null,
                'vendor' => $data->vendor_name,
                'account' => $data->bank_account,
                'account_name' => $data->account_name,
                'items' => $items->map(fn($r) => [
                    'po' => $r->po_no,
                    'supplier' => $r->supplier,
                    'category' => $r->category,
                    'description' => $r->description,
                    'qty' => $r->qty,
                    'unit' => $r->unit,
                    'price' => $r->price,
                    'total' => round($r->qty * $r->price, 2),
                    'keterangan' => $r->keterangan,
                ])->values()->all(),
            ];
            $data->setAttribute('director_payload', $payload);
            $data->setAttribute('vendor_summary', $this->vendorSummary($data));
            $data->setAttribute('can_vendor_finance', $this->vendorFinance());
            foreach ($data->files as $file) {
                $file->setAttribute('director_url', url('/pengajuan/director-image/' . $data->id . '/' . $file->id));
            }
            $notes = ApprovalMessage::where('pengajuan_id', $id)->where('message', 'like', '[Director approval step %')->orderBy('id')->get();
            foreach ($data->approvalSteps as $step) {
                $uid = ['Made By' => $data->user_id, 'Knowing By' => 133, 'Checked By' => 215, 'Approved By' => 190][$step->step_name] ?? null;
                $person = User::find($uid);
                $employee = $person ? Karyawan::find($person->karyawan_id) : null;
                $step->setAttribute('director_user_id', $uid);
                $step->setAttribute('director_signature', $this->directorSignatureData($uid, $step));
                $prefix = '[Director approval step ' . $step->id . '] ';
                $message = $notes->last(fn($m) => (int) $m->user_id === (int) $uid && str_starts_with($m->message, $prefix));
                $step->setAttribute('director_note', $message ? substr($message->message, strlen($prefix)) : ($legacy['approval_notes'][$step->id] ?? ''));
                $step->setAttribute('director_divisi', $employee ? (Divisi::find($employee->divisi_id)?->nama ?? '-') : '-');
            }
        }
        // 🔥 HITUNG ON HOLD
        $onHold = $data->details
            ->where('qty', 0)
            ->sum('total_harga');

        // 🔥 HITUNG QTY ON HOLD
        $qtyOnHold = $data->details
            ->where('qty', 0)
            ->count(); // 🔥 lebih masuk akal dari sum qty

        // 🔥 SUNTIK KE META
        if ($data->meta) {
            $data->meta->on_hold = $onHold;
            $data->meta->qty_on_hold = $qtyOnHold;
        }

        $data->setAttribute('can_delete_finance_detail', $this->canDeleteFinanceDetail()
            && $data->type_pengajuan === 'Finance');

        return response()->json($data);
    }
    private function vendorFinance(): bool
    {
        return auth()->check() && in_array(strtolower(trim((string) auth()->user()->role)), ['fin', 'finance', 'finance acc'], true);
    }

    private function vendorSummary(Pengajuan $p): array
    {
        $total = (float) $p->divisiItems()->selectRaw('COALESCE(SUM(ROUND(qty * price,2)),0) AS total')->value('total');
        $records = DB::table('pengajuan_vendor')->where('pengajuan_id', $p->id)->orderBy('id')->get();
        $payments = $records->where('status', 'posted')->values();
        $paid = round((float) $payments->sum('amount'), 2);
        $remaining = max(0, round($total - $paid, 2));
        return ['id' => $p->id, 'type' => $p->type_pengajuan, 'total' => $total, 'paid' => $paid, 'remaining' => $remaining, 'queued' => $records->isNotEmpty(), 'payments' => $payments, 'status' => $remaining <= 0 && $total > 0 ? 'Lunas' : ($paid > 0 ? 'Partial' : 'Unpaid')];
    }

    public function vendorList(Request $request)
    {
        abort_unless($this->vendorFinance(), 403);
        $q = Pengajuan::where('type_pengajuan', 'Director')->whereIn('id', DB::table('pengajuan_vendor')->select('pengajuan_id'));
        if ($request->filled('pengajuan_id'))
            $q->where('id', $request->pengajuan_id);
        return response()->json(($request->has('page') ? $q->latest()->orderByDesc('id')->forPage(max(1, (int) $request->page), 10)->get() : $q->latest()->get())->map(fn($p) => $this->vendorSummary($p)));
    }

    public function vendorQueue($id)
    {
        abort_unless($this->vendorFinance(), 403);
        return DB::transaction(function () use ($id) {
            $p = Pengajuan::where('type_pengajuan', 'Director')->lockForUpdate()->findOrFail($id);
            abort_unless($p->status === 'approved', 422, 'Pengajuan belum approved');
            abort_unless($this->vendorSummary($p)['total'] > 0, 422, 'Total harus lebih dari nol');
            if (!DB::table('pengajuan_vendor')->where('pengajuan_id', $id)->exists()) {
                DB::table('pengajuan_vendor')->insert(['pengajuan_id' => $id, 'user_id' => auth()->id(), 'payment_date' => now(), 'amount' => 0, 'status' => 'queued', 'created_at' => now(), 'updated_at' => now()]);
            }
            return response()->json(['status' => true]);
        });
    }

    public function vendorPay(Request $request, $id)
    {
        abort_unless($this->vendorFinance(), 403);
        $v = $request->validate(['amount' => 'required|numeric|gt:0|decimal:0,2', 'payment_type' => 'required|in:DP,Cicilan,Pelunasan', 'note' => 'nullable|string|max:2000', 'payment_date' => 'required|date']);
        return DB::transaction(function () use ($id, $v) {
            $p = Pengajuan::where('type_pengajuan', 'Director')->lockForUpdate()->findOrFail($id);
            $summary = $this->vendorSummary($p);
            abort_unless($p->status === 'approved' && $summary['queued'], 422, 'Pengajuan belum siap dibayar');
            abort_if(round((float) $v['amount'], 2) > $summary['remaining'], 422, 'Nominal melebihi sisa pembayaran');
            abort_if($v['payment_type'] === 'Pelunasan' && round((float) $v['amount'], 2) !== $summary['remaining'], 422, 'Pelunasan harus sama dengan sisa');
            DB::table('pengajuan_vendor')->insert(array_merge($v, ['pengajuan_id' => $id, 'user_id' => auth()->id(), 'status' => 'posted', 'payment_method' => 'transfer', 'created_at' => now(), 'updated_at' => now()]));
            return response()->json($this->vendorSummary($p));
        });
    }

    public function directorImage($id, $fileId)
    {
        $p = Pengajuan::where('type_pengajuan', 'Director')->findOrFail($id);
        abort_unless($this->vendorFinance() || (int) $p->user_id === (int) auth()->id() || in_array((int) auth()->id(), [133, 215, 190], true), 403);
        $f = $p->files()->where('id', $fileId)->where('type', 'image')->firstOrFail();
        abort_unless(Storage::disk('public')->exists($f->file_path), 404);
        return Storage::disk('public')->response($f->file_path);
    }

    public function directorPrint($id)
    {
        $data = $this->detail($id)->getData(true);
        abort_unless($data['type_pengajuan'] === 'Director', 404);
        return view('pages.pengajuan.director_print', ['data' => $data]);
    }

    public function approveAll($id)
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // 🔥 ambil karyawan
        $karyawan = Karyawan::find($user->karyawan_id);
        $div = Divisi::find($karyawan->divisi_id);

        // 🔥 VALIDASI DIVISI CO
        if (strtoupper($div->nama) !== 'CO') {
            return response()->json([
                'status' => false,
                'message' => 'Hanya divisi CO yang bisa approve',
            ], 403);
        }

        $pengajuan = Pengajuan::findOrFail($id);

        if ($pengajuan->type_pengajuan !== 'All Divisi') {
            return response()->json([
                'status' => false,
                'message' => 'Bukan pengajuan All Divisi',
            ], 400);
        }

        $pengajuan->update([
            'remark' => 'Approved by ' . $user->name,
            'approved_date' => now(),
            'status' => 'approved',
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Berhasil approve',
        ]);
    }
    public function updateMassCustom(Request $request)
    {
        $data = $request->all();

        if (!is_array($data)) {
            return response()->json([
                'status' => false,
                'message' => 'Format harus array',
            ], 422);
        }

        $updated = 0;

        foreach ($data as $item) {

            // validasi minimal
            if (!isset($item['id'])) {
                continue;
            }

            $user = User::find($item['id']);
            if (!$user) {
                continue;
            }

            if (!empty($item['email'])) {
                $user->email = $item['email'];
            }

            if (!empty($item['password'])) {
                $user->password = Hash::make($item['password']);
            }

            $user->save();
            $updated++;
        }

        return response()->json([
            'status' => true,
            'message' => 'Berhasil update massal',
            'updated' => $updated,
        ]);
    }
    public function approveStep($id)
    {
        DB::beginTransaction();

        try {

            // =========================
            // 🔥 AMBIL STEP
            // =========================
            $step = PengajuanApprovalStep::lockForUpdate()->findOrFail($id);

            $currentUser = strtolower(trim(auth()->user()->name));
            $stepUser = strtolower(trim($step->user_name));

            // =========================
            // 🔥 VALIDASI USER
            // =========================
            $parent = Pengajuan::findOrFail($step->pengajuan_id);
            $authorized = $parent->type_pengajuan === 'Director'
                ? (int) auth()->id() === (int) (['Made By' => $parent->user_id, 'Knowing By' => 133, 'Checked By' => 215, 'Approved By' => 190][$step->step_name] ?? 0)
                : $currentUser === $stepUser;
            if (!$authorized) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak punya akses approve/step sebelumnya belum di-approve',
                ], 403);
            }

            // =========================
            // 🔥 VALIDASI SUDAH APPROVED
            // =========================
            if ($step->status === 'approved') {
                return response()->json([
                    'success' => false,
                    'message' => 'Sudah di-approve sebelumnya',
                ], 400);
            }

            // =========================
            // 🔥 OPTIONAL: SEQUENTIAL APPROVAL
            // =========================
            $previousNotApproved = PengajuanApprovalStep::where('pengajuan_id', $step->pengajuan_id)
                ->where('step_order', '<', $step->step_order)
                ->where(function ($q) {
                    $q->whereNull('status')
                        ->orWhere('status', 'pending');
                })
                ->exists();

            if ($previousNotApproved) {
                return response()->json([
                    'success' => false,
                    'message' => 'Step sebelumnya belum di-approve',
                ], 400);
            }

            // =========================
            // 🔥 APPROVE STEP
            // =========================
            if ($parent->type_pengajuan === 'Director') {
                $note = request()->input('director_note');
                if (is_string($note) && trim($note) !== '') {
                    ApprovalMessage::create([
                        'pengajuan_id' => $parent->id,
                        'user_id' => auth()->id(),
                        'message' => '[Director approval step ' . $step->id . '] ' . trim($note),
                    ]);
                }
            }
            $step->update([
                'status' => 'approved',
                'approved_at' => now(),
            ]);

            // =========================
            // 🔥 CEK SEMUA STEP
            // =========================
            $remaining = PengajuanApprovalStep::where('pengajuan_id', $step->pengajuan_id)
                ->where(function ($q) {
                    $q->whereNull('status')
                        ->orWhere('status', 'pending');
                })
                ->count();

            // =========================
            // 🔥 UPDATE STATUS PENGAJUAN
            // =========================
            if ($remaining == 0) {
                Pengajuan::where('id', $step->pengajuan_id)
                    ->update([
                        'status' => 'approved',
                        'approved_date' => now(),
                    ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Berhasil approve',
                'step_id' => $step->id,
                'pengajuan_id' => $step->pengajuan_id,
            ]);

        } catch (\Exception $e) {

            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    public function uploadDetailImage(Request $request)
    {
        DB::beginTransaction();

        try {

            $detailId = $request->detail_id;

            $detail = \App\Models\PengajuanDetail::findOrFail($detailId);

            foreach ($request->file('images') as $img) {

                $filename = 'detail_' . time() . '_' . Str::random(5) . '.' . $img->getClientOriginalExtension();

                $path = $img->storeAs('pengajuan', $filename, 'public');

                DB::table('pengajuan_files')->insert([
                    'pengajuan_id' => $detail->pengajuan_id,
                    'pengajuan_detail_id' => $detailId, // 🔥 INI PENTING
                    'file_path' => $path,
                    'type' => 'image',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Upload berhasil',
            ]);

        } catch (\Exception $e) {

            DB::rollback();

            return response()->json([
                'status' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    public function viewDetailImage($detailId)
    {
        $files = \App\Models\PengajuanFile::where('pengajuan_detail_id', $detailId)->get();

        if ($files->isEmpty()) {
            abort(404, 'Tidak ada gambar');
        }

        return view('pages.pengajuan.viewer', compact('files'));
    }
    public function detailFile($no_inv)
    {
        // 🔥 cari detail berdasarkan no_inv
        //     $detail = \App\Models\PengajuanDetail::where('no_inv', $no_inv)->first();

        //     if (! $detail) {
        //         abort(404, 'Data tidak ditemukan');
        //     }

        //     // 🔥 ambil pengajuan + files
        //     $pengajuan = \App\Models\Pengajuan::with('files')
        //         ->find($detail->pengajuan_id);

        //     return view('pengajuan.detail-file', [
        //         'detail'    => $detail,
        //         'pengajuan' => $pengajuan,
        //     ]);
        // }
    }
    public function sendMessage(Request $req)
    {

        if (str_starts_with((string) $req->message, '[Director approval step ')) {
            return response()->json(['message' => 'Prefix note approval tidak diperbolehkan'], 422);
        }
        $msg = ApprovalMessage::create([
            'pengajuan_id' => $req->pengajuan_id,
            'user_id' => auth()->id(),
            'message' => $req->message,
        ]);
        return response()->json($msg);
    }
    public function getMessages($id)
    {
        $messages = ApprovalMessage::with('user')
            ->where('pengajuan_id', $id)
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json($messages);
    }
    public function getNameByEmail($email, $prefix)
    {

        // fallback kalau ga ketemu

        return $email;
    }
    public function pendingMyApproval()
    {
        $user = auth()->user();

        $isCO = in_array($user->email, ['info@newwicker.com']);

        $steps = \App\Models\PengajuanApprovalStep::whereRaw(
            'LOWER(user_name) = ?',
            [strtolower($user->name)]
        )
            ->where('status', 'pending')
            ->get();

        $stepCount = $steps->count();

        $steps = $steps->filter(fn($s) => Pengajuan::find($s->pengajuan_id)?->type_pengajuan !== 'Director');
        if (in_array((int) $user->id, [133, 215, 190], true)) {
            $steps = $steps->merge(PengajuanApprovalStep::whereIn('pengajuan_id', Pengajuan::where('type_pengajuan', 'Director')->select('id'))->where('step_name', [133 => 'Knowing By', 215 => 'Checked By', 190 => 'Approved By'][(int) $user->id])->where('status', 'pending')->get());
        }
        $stepCount = $steps->count();
        $pengajuanIds = $steps->pluck('pengajuan_id')->unique();

        $data = \App\Models\Pengajuan::whereIn('id', $pengajuanIds)
            ->latest()
            ->get();

        if ($isCO) {
            $coData = \App\Models\Pengajuan::where('type_pengajuan', 'All Divisi')
                ->whereNull('remark')
                ->get();

            $data = $data->merge($coData)
                ->unique('id')
                ->values();
        }

        return response()->json([
            'total_pengajuan' => $data->count(),
            'total_step' => $stepCount,
            'data' => $data,
        ]);
    }
    public function exportExcel($id)
    {
        $pengajuan = Pengajuan::with(['details', 'user'])->findOrFail($id);

        // 🔥 TEMPLATE PATH
        $templatePath = base_path('public/templates/finance_template.xlsx');

        if (!file_exists($templatePath)) {
            abort(404, 'Template tidak ditemukan: ' . $templatePath);
        }

        $spreadsheet = IOFactory::load($templatePath);
        $sheet = $spreadsheet->getActiveSheet();

        // =========================
        // 🔥 INSERT ROW (BIAR LAYOUT TETAP)
        // =========================
        $startRow = 11;
        $detailCount = count($pengajuan->details);

        if ($detailCount > 1) {
            $sheet->insertNewRowBefore($startRow + 1, $detailCount - 1);
        }

        // =========================
        // 🔥 ISI DATA
        // =========================
        $row = $startRow;

        foreach ($pengajuan->details as $i => $d) {

            $sheet->setCellValue('A' . $row, $i + 1);
            $sheet->setCellValue('B' . $row, $d->date);
            $sheet->setCellValue('C' . $row, $d->no_po);
            $sheet->setCellValue('D' . $row, $d->no_inv);
            $sheet->setCellValue('E' . $row, $d->type_biaya);
            $sheet->setCellValue('F' . $row, $d->nama_barang);
            $sheet->setCellValue('G' . $row, $d->qty);
            $sheet->setCellValue('H' . $row, $d->harga_satuan);
            $sheet->setCellValue('I' . $row, $d->total_harga);

            // 🔥 copy style template
            $sheet->duplicateStyle(
                $sheet->getStyle('A11:I11'),
                'A' . $row . ':I' . $row
            );

            $row++;
        }

        $lastDataRow = $row - 1;

        // =========================
        // 🔥 UPDATE TOTAL (TETAP DI TEMPLATE)
        // =========================
        $sheet->setCellValue(
            'I' . ($lastDataRow + 1),
            "=SUM(I{$startRow}:I{$lastDataRow})"
        );

        // =========================
        // 🔥 FORMAT RUPIAH
        // =========================
        $sheet->getStyle("H{$startRow}:I{$lastDataRow}")
            ->getNumberFormat()
            ->setFormatCode('#,##0');

        // =========================
        // 🔥 POSISI APPROVAL (IKUT SHIFT)
        // =========================
        $approvalBaseRow = 15 + ($detailCount - 1);

        // =========================
        // 🔥 INSERT TTD (AUTO URUT)
        // =========================
        $ttdFiles = [
            '1.png',
            '2.png',
            '3.png',
            '4.png',
            '5.png',
            '6.png',
        ];

        $ttdColumns = ['B', 'D', 'E', 'F', 'G', 'I'];

        foreach ($ttdFiles as $i => $file) {
            $this->insertSignature(
                $sheet,
                $file,
                $ttdColumns[$i] . ($approvalBaseRow + 2)
            );
        }

        // =========================
        // 🔥 AUTO WIDTH
        // =========================
        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // =========================
        // 🔥 DOWNLOAD
        // =========================
        $fileName = 'Pengajuan_' . $id . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
            $writer->save('php://output');
        }, $fileName);
    }

    // =========================
    // 🔥 FUNCTION TTD
    // =========================
    private function insertSignature($sheet, $filename, $cell)
    {
        $path = public_path('assets/' . $filename);

        if (!file_exists($path)) {
            // \Log::error('TTD tidak ditemukan: ' . $path);
            return;
        }

        $drawing = new Drawing();
        $drawing->setName('TTD');
        $drawing->setDescription('Signature');
        $drawing->setPath($path);
        $drawing->setHeight(70);
        $drawing->setCoordinates($cell);
        $drawing->setOffsetX(10);
        $drawing->setOffsetY(5);
        $drawing->setWorksheet($sheet);
    }

    private function canDeleteFinanceDetail(): bool
    {
        return auth()->check() && in_array(strtolower(trim((string) auth()->user()->role)), ['finance acc'], true);
    }

    public function destroyFinanceDetail($id, $detailId)
    {
        $paths = [];
        try {
            $result = DB::transaction(function () use ($id, $detailId, &$paths) {
                $parent = Pengajuan::whereKey($id)->lockForUpdate()->firstOrFail();
                abort_unless($this->canDeleteFinanceDetail() && $parent->type_pengajuan === 'Finance', 403, 'Hanya role Finance / Finance ACC yang dapat menghapus item Finance');
                $rows = PengajuanDetail::where('pengajuan_id', $id)->lockForUpdate()->get();
                $detail = $rows->firstWhere('id', $detailId);
                abort_unless($detail, 404, 'Item tidak ditemukan');
                // Match both keys: never delete attachments belonging to another item.
                $files = DB::table('pengajuan_files')->where('pengajuan_id', $id)->where('pengajuan_detail_id', $detailId);
                $paths = $files->pluck('file_path')->unique()->values()->all();
                $files->delete();
                $detail->delete();

                // Totals are derived by the existing detail view; meta has no total columns.
                return ['status' => true, 'message' => 'Item berhasil dihapus'];
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['status' => false, 'message' => app()->isLocal() ? 'Gagal menghapus item: ' . $e->getMessage() : 'Gagal menghapus item. Periksa log Laravel.'], 500);
        }
        foreach ($paths as $path) {
            try {
                if ($path && !DB::table('pengajuan_files')->where('file_path', $path)->exists()) {
                    if (Storage::disk('public')->exists($path) && !Storage::disk('public')->delete($path)) {
                        throw new \RuntimeException('Gagal menghapus file lampiran: ' . $path);
                    }
                }
            } catch (\Throwable $e) {
                report($e);
                $result['message'] = 'Item berhasil dihapus, tetapi sebagian file fisik belum dapat dibersihkan. Periksa log Laravel.';
            }
        }
        return response()->json($result);
    }

    public function destroy($id)
    {
        DB::beginTransaction();

        try {
            $pengajuan = Pengajuan::with('files')->findOrFail($id);

            // 🔥 VALIDASI: hanya owner yang boleh delete
            if ($pengajuan->user_id != auth()->id()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Tidak punya akses hapus',
                ], 403);
            }

            if ($pengajuan->type_pengajuan === 'Director' && DB::table('pengajuan_vendor')->where('pengajuan_id', $id)->exists()) {
                DB::rollBack();
                return response()->json(['status' => false, 'message' => 'Pengajuan sudah memiliki histori pembayaran'], 422);
            }

            // =========================
            // 🔥 HAPUS FILE STORAGE
            // =========================
            foreach ($pengajuan->files as $file) {
                if ($file->file_path && Storage::disk('public')->exists($file->file_path)) {
                    Storage::disk('public')->delete($file->file_path);
                }
            }

            // =========================
            // 🔥 HAPUS RELASI
            // =========================
            DB::table('pengajuan_files')->where('pengajuan_id', $id)->delete();
            DB::table('pengajuan_details')->where('pengajuan_id', $id)->delete();
            DB::table('pengajuan_meta')->where('pengajuan_id', $id)->delete();
            DB::table('pengajuan_approval_steps')->where('pengajuan_id', $id)->delete();

            // =========================
            // 🔥 HAPUS PENGAJUAN
            // =========================
            if ($pengajuan->type_pengajuan === 'Director') {
                $pengajuan->divisiItems()->delete();
                ApprovalMessage::where('pengajuan_id', $id)->where('message', 'like', '[Director approval step %')->delete();
                if (\Illuminate\Support\Facades\Schema::hasTable('pengajuan_director_payloads')) {
                    DB::table('pengajuan_director_payloads')->where('pengajuan_id', $id)->delete();
                }
            }
            $pengajuan->delete();

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Pengajuan berhasil dihapus',
            ]);

        } catch (\Exception $e) {

            DB::rollback();

            return response()->json([
                'status' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

}
