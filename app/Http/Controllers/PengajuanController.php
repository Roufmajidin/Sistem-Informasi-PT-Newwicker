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

    private function saveDynamicApprovers(Request $r, $id): void
    {
        $v = $r->validate(['nw_approvers' => 'required|array|min:1|max:15', 'nw_approvers.*.role' => 'required|string|max:100', 'nw_approvers.*.user_id' => 'required|integer|exists:users,id']);
        $rows = array_merge([['role' => 'Made By', 'user_id' => auth()->id()]], array_values($v['nw_approvers']));
        $people = User::whereIn('id', array_column($rows, 'user_id'))->get(['id', 'name'])->keyBy('id');
        $inserts = [];
        foreach ($rows as $n => $row) {
            $u = $people->get($row['user_id']);
            abort_unless($u, 422, 'Approver tidak tersedia');
            $inserts[] = ['pengajuan_id' => $id, 'step_order' => $n + 1, 'step_name' => $row['role'], 'user_name' => $u->name, 'approver_user_id' => $u->id, 'acted_by_user_id' => $n === 0 ? auth()->id() : null, 'status' => $n === 0 ? 'approved' : 'pending', 'approved_at' => $n === 0 ? now() : null, 'created_at' => now(), 'updated_at' => now()];
        }
        DB::table('pengajuan_approval_steps')->insert($inserts);
    }

    private function scheduleApprovalNotice(int $id, string $type, string $suffix = ''): void
    {
        try {
            $parent = Pengajuan::findOrFail($id);
            $steps = DB::table('pengajuan_approval_steps')->where('pengajuan_id', $id)->orderBy('step_order')->get();
            if ($steps->isEmpty())
                return;
            $next = $steps->first(fn($s) => $s->status !== 'approved');
            $recipient = $parent->status === 'pending' && $next && $next->status === 'pending'
                ? $this->approvalNoteOwner($next, $parent) : 0;
            $kind = $type;
            if (in_array($parent->status, ['approved', 'rejected'], true)) {
                $recipient = (int) $parent->user_id;
                $kind = $parent->status;
            }
            if (!$recipient)
                return;
            $actor = (string) auth()->user()->name;
            $key = $kind . ':' . ($next->id ?? $steps->last()->id) . $suffix;
            DB::afterCommit(function () use ($id, $recipient, $actor, $kind, $key) {
                try {
                    app(\App\Services\PengajuanNotifier::class)->send($id, $recipient, $actor, $kind, $key);
                } catch (\Throwable $e) {
                    Log::warning('Approval notification failed', ['id' => $id, 'error' => $e->getMessage()]);
                }
            });
        } catch (\Throwable $e) {
            Log::warning('Approval notification scheduling failed', ['id' => $id, 'error' => $e->getMessage()]);
        }
    }

    private function saveReviewerTwo(int $parentId): void
    {
        $items = DB::table('pengajuan_divisi')->where('pengajuan_id', $parentId)->lockForUpdate()->get();
        $choices = request()->input('item_decisions', []);
        abort_unless(is_array($choices) && $items->isNotEmpty() && count($choices) === $items->count(), 422, 'Lengkapi keputusan Reviewer 2 setiap item');
        foreach ($items as $item) {
            $choice = $choices[$item->id] ?? [];
            $status = $choice['status'] ?? '';
            $remark = trim((string) ($choice['remark'] ?? ''));
            abort_unless(in_array($status, ['approved', 'rejected'], true) && mb_strlen($remark) <= 2000, 422, 'Pilih ACC atau Reject setiap item');
            DB::table('pengajuan_divisi')->where('id', $item->id)->update(['reviewer2_status' => $status, 'reviewer2_remark' => $remark, 'reviewer2_user_id' => auth()->id(), 'reviewer2_at' => now()]);
        }
    }

    private function dynamicApprove($id)
    {
        return DB::transaction(function () use ($id) {
            $seed = DB::table('pengajuan_approval_steps')->where('id', $id)->first();
            $p = DB::table('pengajuans')->where('id', $seed->pengajuan_id)->lockForUpdate()->first();
            abort_unless(in_array($p->request_type, ['purchase_request', 'payment_request', 'reimbursement', 'photo_request'], true), 403);
            abort_unless(auth()->check(), 403);
            $steps = DB::table('pengajuan_approval_steps')->where('pengajuan_id', $p->id)->orderBy('step_order')->lockForUpdate()->get();
            $next = $steps->first(fn($x) => $x->status !== 'approved');
            abort_unless($p->status === 'pending' && $next && $next->id == $id && $next->status === 'pending', 422, 'Step tidak tersedia');
            abort_unless((int) $next->approver_user_id === (int) auth()->id(), 403, 'Hanya approver terpilih');
            $final = $steps->last()->id == $id;
            if (!$final && $p->type_pengajuan === 'Director' && $p->request_type === 'reimbursement' && $steps->values()->get(1)?->id == $id) {
                $this->saveReviewerTwo((int) $p->id);
            }
            if ($final && $p->request_type === 'photo_request') {
                $count = 1;
                DB::table('pengajuans')->where('id', $p->id)->update(['status' => 'approved', 'approved_date' => now()]);
            } elseif ($final) {
                $items = DB::table('pengajuan_divisi')->where('pengajuan_id', $p->id)->lockForUpdate()->get();
                $choices = request()->input('item_decisions', []);
                $count = 0;
                abort_unless($items->isNotEmpty(), 422, 'Item kosong');
                foreach ($items as $i) {
                    $c = $choices[$i->id] ?? [];
                    $status = $c['status'] ?? '';
                    $remark = trim((string) ($c['remark'] ?? ''));
                    abort_unless(in_array($status, ['approved', 'rejected'], true) && ($p->type_pengajuan === 'Director' && $p->request_type === 'reimbursement' || $status !== 'rejected' || $remark !== '') && mb_strlen($remark) <= 2000, 422, 'Lengkapi keputusan setiap item dan remark jika diwajibkan');
                    DB::table('pengajuan_divisi')->where('id', $i->id)->update(['approval_status' => $status, 'approval_remark' => $remark, 'approved_by' => auth()->id(), 'approved_at' => now()]);
                    if ($status === 'approved') {
                        $count++;
                        DB::table('kreditor')->insert(['pengajuan_id' => $p->id, 'pengajuan_divisi_id' => $i->id, 'source_type' => $p->request_type === 'purchase_request' ? 'purchase_request' : ($p->request_type === 'reimbursement' ? 'reimbursement' : 'nota'), 'kategori' => $i->category, 'tgl_invoice' => $i->invoice_date, 'no_invoice_spk' => $i->invoice_no, 'no_po' => $i->po_no, 'tgl_jt' => $p->need_date, 'supplier' => $i->vendor_name ?: ($i->supplier ?: $p->vendor_name), 'bank_account' => $i->bank_account ?: $p->bank_account, 'account_name' => $i->account_name ?: $p->account_name, 'description' => $i->description, 'pembelian' => round($i->qty * $i->price, 2), 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
                    }
                }
                DB::table('pengajuans')->where('id', $p->id)->update(['status' => $count ? 'approved' : 'rejected', 'approved_date' => now()]);
            }
            DB::table('pengajuan_approval_steps')->where('id', $id)->update(['status' => $final && !$count ? 'rejected' : 'approved', 'acted_by_user_id' => auth()->id(), 'approved_at' => now(), 'updated_at' => now()]);
            $this->scheduleApprovalNotice((int) $p->id, 'next');
            return response()->json(['success' => true, 'message' => 'Approval tersimpan']);
        });
    }
    private const PURCHASING_SOURCE_DIVISIONS = ['produksi', 'admin produksi'];

    private function isPurchasing(): bool
    {
        return strtolower(trim((string) auth()->user()?->karyawan?->divisi?->nama)) === 'purchasing';
    }

    private function purchasingSourceIds()
    {
        return Divisi::whereIn(DB::raw('LOWER(TRIM(nama))'), self::PURCHASING_SOURCE_DIVISIONS)->pluck('id');
    }

    private function purchasingSource($pr): bool
    {
        return $this->isPurchasing() && $pr->type_pengajuan === 'All Divisi'
            && $pr->request_type === 'purchase_request'
            && $this->purchasingSourceIds()->contains($pr->divisi_id);
    }

    private function purchasingPrApproved($pr): bool
    {
        $steps = DB::table('pengajuan_approval_steps')->where('pengajuan_id', $pr->id)->orderBy('step_order')->get();
        return $steps->isNotEmpty() && $steps->every(fn($s) => $s->status === 'approved')
            && (int) ($steps->last()->acted_by_user_id ?: $steps->last()->approver_user_id) === 190;
    }

    private function prAccess(): void
    {
        abort_unless(auth()->user()?->hasAccess('pengajuan_all_divisi') || $this->isPurchasing(), 403);
    }
    public function approvedPr(Request $r)
    {
        $this->prAccess();
        $parents = DB::table('pengajuans')->where('request_type', 'purchase_request')->where('status', 'approved')->where('is_hidden', 0)->where(function ($q) {
            $q->where('user_id', auth()->id());
            if ($this->isPurchasing())
                $q->orWhere(fn($x) => $x->where('type_pengajuan', 'All Divisi')->whereIn('divisi_id', $this->purchasingSourceIds()));
        })->get()->filter(fn($pr) => !$this->purchasingSource($pr) || $this->purchasingPrApproved($pr));
        $items = DB::table('pengajuan_divisi')->whereIn('pengajuan_id', $parents->pluck('id'))->where('approval_status', 'approved')->get();
        $this->attachAvailablePrQty($items);
        return response()->json($items->filter(fn($i) => $i->available_qty > 0)->values());
    }
    private function attachAvailablePrQty($items): void
    {
        if ($items->isEmpty())
            return;
        $used = DB::table('pengajuan_divisi as d')
            ->join('pengajuans as p', 'p.id', '=', 'd.pengajuan_id')
            ->whereIn('d.source_detail_id', $items->pluck('id'))
            ->where('p.request_type', 'payment_request')
            ->whereIn('p.status', ['pending', 'approved'])
            ->where('d.approval_status', '!=', 'rejected')
            ->groupBy('d.source_detail_id')
            ->selectRaw('d.source_detail_id, SUM(d.qty) as used_qty')
            ->pluck('used_qty', 'source_detail_id');
        $directIds = DB::table('kreditor as k')->join('kreditor_mutasi as m', 'm.kreditor_id', '=', 'k.id')->whereIn('k.pengajuan_divisi_id', $items->pluck('id'))->whereIn('m.status', ['pending', 'hold', 'posted'])->pluck('k.pengajuan_divisi_id');
        foreach ($items as $item) {
            $item->available_qty = $directIds->contains($item->id) ? 0 : round($item->qty - ($used[$item->id] ?? 0), 2);
        }
    }

    private function availablePrQty($item)
    {
        $used = DB::table('pengajuan_divisi as d')->join('pengajuans as p', 'p.id', '=', 'd.pengajuan_id')->where('d.source_detail_id', $item->id)->where('p.request_type', 'payment_request')->whereIn('p.status', ['pending', 'approved'])->where('d.approval_status', '!=', 'rejected')->sum('d.qty');
        return round($item->qty - $used, 2);
    }
    public function prPartySearch(Request $r)
    {
        $this->prAccess();
        $v = $r->validate(['q' => 'required|string|min:2|max:100']);
        $q = '%' . $v['q'] . '%';
        $sup = DB::table('suppliers as s')->leftJoin('vendors as v', 'v.id', '=', 's.vendor_id')->where('s.name', 'like', $q)->limit(15)->get(['s.id as supplier_id', 'v.id as vendor_id', 's.name as name', 'v.nomor_rekening as bank_account', 'v.nama_rekening as account_name']);
        $ven = DB::table('vendors')->where('nama_vendor', 'like', $q)->limit(15)->get(['id as vendor_id', 'nama_vendor as name', 'nomor_rekening as bank_account', 'nama_rekening as account_name']);
        return response()->json($sup->concat($ven)->unique(fn($x) => strtolower($x->name))->values());
    }
    public function prPartyCreate(Request $r)
    {
        $this->prAccess();
        $v = $r->validate(['name' => 'required|string|max:50', 'alamat' => 'nullable|string|max:50', 'bank_account' => 'nullable|string|max:100', 'account_name' => 'nullable|string|max:255', 'bank' => 'nullable|string|max:100', 'no_telp' => 'nullable|string|max:30', 'jenis_supplier_id' => 'nullable|exists:jenis_suppliers,id']);
        return DB::transaction(function () use ($v) {
            $name = trim($v['name']);
            abort_if($name === '', 422, 'Nama wajib diisi');
            abort_if(DB::table('suppliers')->where('name', $name)->exists() || DB::table('vendors')->where('nama_vendor', $name)->exists(), 422, 'Nama sudah tersedia, gunakan Select');
            $initials = '';
            foreach (preg_split('/\\s+/', strtoupper($name)) as $word)
                $initials .= substr(preg_replace('/[^A-Z0-9]/', '', $word), 0, 1);
            $digits = substr(str_pad(preg_replace('/[^0-9]/', '', $v['bank_account'] ?? ''), 3, '0', STR_PAD_LEFT), 0, 3);
            $bank = preg_replace('/[^A-Z0-9]/', '', strtoupper($v['bank'] ?? '')) ?: 'BANK';
            $base = substr(($initials ?: 'V') . '-' . $digits . '-' . $bank, 0, 85);
            $uniq = $base;
            $n = 1;
            while (DB::table('vendors')->where('uniq', $uniq)->exists())
                $uniq = $base . '-' . (++$n);
            $id = DB::table('vendors')->insertGetId(['nama_vendor' => $name, 'alamat' => $v['alamat'] ?? null, 'nomor_rekening' => $v['bank_account'] ?? null, 'nama_rekening' => $v['account_name'] ?? null, 'bank' => $v['bank'] ?? null, 'no_telp' => $v['no_telp'] ?? null, 'uniq' => $uniq, 'created_at' => now(), 'updated_at' => now()]);
            $sid = DB::table('suppliers')->insertGetId(['name' => $name, 'alamat' => $v['alamat'] ?? null, 'jenis_supplier_id' => $v['jenis_supplier_id'] ?? null, 'vendor_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
            return response()->json(['name' => $name, 'supplier_id' => $sid, 'vendor_id' => $id, 'bank_account' => $v['bank_account'] ?? null, 'account_name' => $v['account_name'] ?? null]);
        }, 3);
    }
    private function storePr(Request $r)
    {
        $this->prAccess();
        $r->merge(['divisi_id' => auth()->user()->karyawan?->divisi_id]);
        $v = $r->validate(['urgent' => 'nullable|in:0,1', 'request_type' => 'required|in:purchase_request,payment_request,photo_request', 'pr_mode' => 'nullable|in:direct,from_pr', 'divisi_id' => 'required|integer|exists:' . (new Divisi)->getTable() . ',id', 'pr_date' => 'required|date', 'pr_need' => 'nullable|date', 'pr_items' => 'exclude_if:request_type,photo_request|required|array|min:1|max:100', 'pr_items.*.source_detail_id' => 'nullable|integer', 'pr_items.*.description' => 'required|string|max:1000', 'pr_items.*.qty' => ($r->input('request_type') === 'purchase_request' && $r->boolean('upah_borongan') ? 'nullable' : 'required') . '|numeric|gt:0|decimal:0,2', 'pr_items.*.price' => 'required|numeric|gt:0|decimal:0,2', 'pr_items.*.vendor_name' => 'nullable|string|max:255', 'pr_items.*.bank_account' => 'nullable|string|max:200', 'pr_items.*.account_name' => 'nullable|string|max:200', 'pr_items.*.category' => 'nullable|string|max:150', 'pr_items.*.po_no' => 'nullable|string|max:100', 'pr_items.*.supplier' => 'nullable|string|max:255', 'pr_items.*.unit' => 'nullable|string|max:50', 'pr_items.*.keterangan' => 'nullable|string|max:2000', 'pr_items.*.invoice_no' => 'nullable|string|max:150', 'pr_items.*.invoice_date' => 'nullable|date', 'pr_items.*.payment_type' => 'nullable|in:CASH,TF,ANGGARAN', 'pr_items.*.priority' => 'nullable|in:terjadwal,urgent', 'pr_items.*.images.*' => 'image|max:10240', 'proposal_images' => 'required_if:request_type,photo_request|nullable|array|min:1|max:100', 'proposal_images.*' => 'required|image|max:10240']);
        $paths = [];
        try {
            return DB::transaction(function () use ($r, $v, &$paths) {
                $from = $v['request_type'] === 'payment_request' && ($v['pr_mode'] ?? '') === 'from_pr';
                $parent = null;
                $sources = [];
                if ($from) {
                    $ids = collect($v['pr_items'])->pluck('source_detail_id')->filter()->unique()->sort()->values();
                    $sources = DB::table('pengajuan_divisi')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                    foreach ($v['pr_items'] as $i) {
                        $src = $sources->get($i['source_detail_id'] ?? 0);
                        abort_unless($src && $src->approval_status === 'approved', 422, 'Item PR tidak valid');
                        $direct = DB::table('kreditor as k')->join('kreditor_mutasi as m', 'm.kreditor_id', '=', 'k.id')
                            ->where('k.pengajuan_divisi_id', $src->id)->whereIn('m.status', ['pending', 'hold', 'posted'])
                            ->lockForUpdate()->first(['m.id']);
                        abort_if($direct, 422, 'Item PR sudah memiliki Record Payment langsung. Lanjutkan pembayaran melalui Kreditor PR.');
                        $pr = DB::table('pengajuans')->where('id', $src->pengajuan_id)->where('request_type', 'purchase_request')->where('status', 'approved')->where('is_hidden', 0)->first();
                        abort_unless($pr && (!$parent || $parent == $pr->id), 422, 'Pilih item dari satu PR');
                        $purchasing = $this->purchasingSource($pr);
                        abort_unless($purchasing ? $this->purchasingPrApproved($pr) : ((int) $pr->user_id === (int) auth()->id() && $pr->divisi_id == $v['divisi_id']), 403, 'PR tidak tersedia atau belum disetujui CO/CEO');
                        $parent = $pr->id;
                        $qty = collect($v['pr_items'])->where('source_detail_id', $src->id)->sum('qty');
                        abort_if($qty > $this->availablePrQty($src), 422, 'Qty melebihi sisa PR');
                        // abort_if((float)$i['price']!==(float)$src->price && empty(trim($i['keterangan']??'')),422,'Remark adjustment harga wajib');
                    }
                }
                if ($from && !empty($purchasing)) {
                    $approvers = $r->validate(['nw_approvers' => 'required|array|size:1', 'nw_approvers.*.user_id' => 'required|integer|exists:users,id'])['nw_approvers'];
                    $ids = array_column($approvers, 'user_id');
                    $last = User::with('karyawan.divisi')->find(end($ids));
                    abort_unless($last && (strtolower(trim((string) $last->role)) === 'finance acc' || strtolower(trim((string) $last->karyawan?->divisi?->nama)) === 'finance acc') && !in_array(190, array_map('intval', $ids), true), 422, 'Approver terakhir wajib Finance ACC, tanpa CO/CEO');
                }
                $id = DB::table('pengajuans')->insertGetId(['type_pengajuan' => 'All Divisi', 'request_type' => $v['request_type'], 'parent_pengajuan_id' => $parent, 'urgent' => (int) ($v['urgent'] ?? 0), 'user_id' => auth()->id(), 'divisi_id' => $v['divisi_id'], 'status' => 'pending', 'request_date' => $v['pr_date'], 'need_date' => $v['pr_need'] ?? null, 'keterangan' => $r->keterangan, 'created_at' => now(), 'updated_at' => now()]);
                $this->saveDynamicApprovers($r, $id);
                foreach ($v['proposal_images'] ?? [] as $img) {
                    $path = $img->store('pengajuan', 'public');
                    if (!$path)
                        throw new \RuntimeException('Upload gagal');
                    $paths[] = $path;
                    DB::table('pengajuan_files')->insert(['pengajuan_id' => $id, 'pengajuan_divisi_id' => null, 'file_path' => $path, 'type' => 'image', 'created_at' => now(), 'updated_at' => now()]);
                }
                foreach ($v['pr_items'] ?? [] as $i) {
                    $row = collect($i)->only(['description', 'qty', 'price', 'vendor_name', 'bank_account', 'account_name', 'category', 'po_no', 'supplier', 'unit', 'keterangan', 'invoice_no', 'invoice_date', 'payment_type', 'priority'])->all();
                    $row['payment_type'] = $row['payment_type'] ?? 'CASH';
                    if ($v['request_type'] === 'purchase_request' && $r->boolean('upah_borongan')) {
                        abort_if(empty(trim($row['vendor_name'] ?? '')), 422, 'Nama pekerja wajib');
                        $row['bank_account'] = null;
                        $row['account_name'] = null;
                        $row['payment_type'] = 'CASH';
                        $row['category'] = 'Upah Borongan';
                        $row['qty'] = $row['qty'] ?? 1;
                    }
                    $row['priority'] = $row['priority'] ?? 'terjadwal';
                    if (!$from && $row['payment_type'] === 'TF')
                        abort_if(empty(trim($row['bank_account'] ?? '')), 422, 'Nomor rekening wajib untuk TF');
                    if ($from) {
                        $source = $sources->get($i['source_detail_id']);
                        $row['payment_type'] = $source->payment_type ?: 'CASH';
                        $row['priority'] = $source->priority ?? 'terjadwal';
                    }
                    $did = DB::table('pengajuan_divisi')->insertGetId($row + ['pengajuan_id' => $id, 'divisi_id' => $v['divisi_id'], 'source_detail_id' => $from ? $i['source_detail_id'] : null, 'nama_barang' => Str::limit($i['description'], 255, ''), 'approval_status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
                    foreach ($i['images'] ?? [] as $img) {
                        $path = $img->store('pengajuan', 'public');
                        if (!$path)
                            throw new \RuntimeException('Upload gagal');
                        $paths[] = $path;
                        DB::table('pengajuan_files')->insert(['pengajuan_id' => $id, 'pengajuan_divisi_id' => $did, 'file_path' => $path, 'type' => 'image', 'created_at' => now(), 'updated_at' => now()]);
                    }
                }
                $this->scheduleApprovalNotice((int) $id, 'created');
                return response()->json(['status' => true, 'message' => 'Pengajuan berhasil disimpan', 'pengajuan_id' => $id]);
            });
        } catch (\Throwable $e) {
            foreach ($paths as $path)
                Storage::disk('public')->delete($path);
            throw $e;
        }
    }
    public function store(Request $request)
    {
        if (trim((string) $request->type_pengajuan) === 'Director') {
            abort_unless(auth()->check() && (auth()->user()->hasAccess('pengajuan_director') || app()->environment('local')), 403);
        }
        if ($request->type_pengajuan === 'All Divisi' && $request->filled('request_type'))
            return $this->storePr($request);
        $directorUploadedPaths = [];
        DB::beginTransaction();

        try {

            $type = trim($request->type_pengajuan);
            if ($type === 'Director') {
                $user = auth()->user();
                abort_unless($user && ($user->hasAccess('pengajuan_director') || app()->environment('local')), 403);
                $v = $request->validate([
                    'director_date' => 'required|date',
                    'director_need' => 'nullable|date',
                    'director_vendor' => 'nullable|string|max:255',
                    'director_account' => 'nullable|string|max:100',
                    'director_account_name' => 'nullable|string|max:255',
                    'director_items' => 'required|array|min:1|max:200',
                    'director_items.*.images' => 'nullable|array|max:100',
                    'director_items.*.images.*' => 'required|image|max:10240',
                    'director_items.*.description' => 'required|string|max:1000',
                    'director_items.*.qty' => 'required|numeric|gt:0',
                    'director_items.*.price' => 'required|numeric|min:0',
                    'director_items.*.po' => 'nullable|string|max:100',
                    'director_items.*.supplier' => 'nullable|string|max:255',
                    'director_items.*.category' => 'nullable|string|max:150',
                    'director_items.*.unit' => 'nullable|string|max:50',
                    'director_items.*.keterangan' => 'nullable|string|max:2000',
                    'images' => 'nullable|array|max:100',
                    'images.*' => 'required|image|max:10240',
                ]);
                $directorDivisi = Divisi::whereRaw('UPPER(TRIM(nama)) = ?', ['DIREKTUR'])->first()
                    ?? Divisi::whereRaw('UPPER(TRIM(nama)) = ?', ['DIRECTOR'])->first();
                if (!$directorDivisi) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['divisi_id' => 'Divisi DIREKTUR belum tersedia.']);
                }

                $pengajuan = Pengajuan::create([
                    'type_pengajuan' => 'Director',
                    'user_id' => $user->id,
                    'status' => 'pending',
                    'divisi_id' => $directorDivisi->id,
                    'request_date' => $v['director_date'],
                    'need_date' => $v['director_need'] ?? null,
                    'vendor_name' => $v['director_vendor'] ?? null,
                    'bank_account' => $v['director_account'] ?? null,
                    'account_name' => $v['director_account_name'] ?? null,
                    'keterangan' => $request->keterangan,
                ]);
                DB::table('pengajuans')->where('id', $pengajuan->id)->update(['request_type' => 'reimbursement']);
                foreach ($v['director_items'] as $item) {
                    $row = PengajuanDivisi::create([
                        'pengajuan_id' => $pengajuan->id,
                        'divisi_id' => $directorDivisi->id,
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
                    foreach ($item['images'] ?? [] as $image) {
                        $path = $image->store('pengajuan', 'public');
                        if (!$path)
                            throw new \RuntimeException('Gagal menyimpan foto');
                        $directorUploadedPaths[] = $path;
                        DB::table('pengajuan_files')->insert([
                            'pengajuan_id' => $pengajuan->id,
                            'pengajuan_divisi_id' => $row->id,
                            'file_path' => $path,
                            'type' => 'image',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
                foreach ($request->file('images', []) as $image) {
                    $path = $image->store('pengajuan', 'public');
                    if (!$path) {
                        throw new \RuntimeException('Gagal menyimpan foto');
                    }
                    $directorUploadedPaths[] = $path;
                    DB::table('pengajuan_files')->insert(['pengajuan_id' => $pengajuan->id, 'file_path' => $path, 'type' => 'image', 'created_at' => now(), 'updated_at' => now()]);
                }
                $this->saveDynamicApprovers($request, $pengajuan->id);
                $this->scheduleApprovalNotice((int) $pengajuan->id, 'created');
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

                $financeDraft = null;
                if ($request->filled('finance_draft_id')) {
                    $financeDraft = $this->financeDraftRecord($request->finance_draft_id);
                    // Draft owner or reviewer may submit; financeDraftRecord enforces access.
                    abort_unless((int) $financeDraft->version === (int) $request->finance_draft_version, 409, 'Draft berubah, buka ulang');
                    // Save latest budgeting inside the existing final-submit transaction.
                    $state = json_decode($request->input('finance_draft_state', ''), true);
                    abort_unless(is_array($state), 422, 'Data budgeting tidak lengkap');
                    $draftResult = $this->financeDraftSave(new Request([
                        'id' => $financeDraft->id,
                        'version' => $financeDraft->version,
                        'state' => $state,
                    ]))->getData(true);
                    $saved = $draftResult['state'];
                    // Use one canonical budgeting payload after server-side validation.
                    // Keep zero SPK rows for the existing reconciliation path.
                    $submittedRows = collect($saved['spk'])->map(fn($item) => [
                        'draft_id' => $item['draft_id'],
                        'spk_id' => $item['spk_id'],
                        'payment_id' => $item['payment_id'],
                        'amount' => $item['payment_request_amount'],
                        'pending' => !empty($item['pending']),
                        'original_recon' => $item['original_recon'],
                        'original_hold' => $item['original_hold'],
                        'original_remaining' => !empty($item['pending']) ? $item['remaining'] : null,
                        'type_biaya' => $item['type_biaya'] ?? '',
                    ])->values()->all();
                    $request->merge([
                        'spk_rows' => json_encode($submittedRows, JSON_THROW_ON_ERROR),
                        'details_json' => json_encode($saved['excel'], JSON_THROW_ON_ERROR),
                        'meta_json' => json_encode($saved['meta'] ?? [], JSON_THROW_ON_ERROR),
                        'approval_json' => json_encode($saved['approval'] ?? [], JSON_THROW_ON_ERROR),
                        'vendor_ids' => collect($saved['vendor'])->pluck('0')->values()->all(),
                        'vendor_edits' => json_encode((object) collect($saved['edits'] ?? [])->mapWithKeys(fn($pair) => [$pair[0] => $pair[1]])->all(), JSON_THROW_ON_ERROR),
                    ]);
                }
                $meta = json_decode($request->meta_json, true);
                $details = json_decode($request->details_json, true) ?? [];
                $approval = json_decode($request->approval_json, true) ?? [];
                // Filter only the Excel payload, AFTER comparing the complete saved draft.
                // Never remove held rows from the saved JSON or the SPK reconciliation path.
                $excelBudgetChanged = false;
                $details = array_values(array_filter($details, function ($d) use (&$excelBudgetChanged) {
                    if (empty($d['no']))
                        return false;
                    $price = $d['harga_satuan'] ?? null;
                    if (
                        (float) str_replace('.', '', (string) ($d['total_harga'] ?? 0)) === 0.0
                        || (is_numeric($price) && ((float) $price === 0.0 || (float) ($d['qty'] ?? 0) === 0.0))
                    ) {
                        $excelBudgetChanged = true;
                        return false;
                    }
                    if (
                        isset($d['original_harga_satuan']) && is_numeric($price)
                        && (float) $price !== (float) $d['original_harga_satuan']
                    ) {
                        $excelBudgetChanged = true;
                    }
                    return true;
                }));
                if ($excelBudgetChanged && is_array($meta)) {
                    $meta['grand_total'] = array_sum(array_map(fn($d) => (float) ($d['total_harga'] ?? 0), $details));
                    if (strtoupper(trim((string) ($meta['type_pembayaran'] ?? ''))) === 'TRANSFER') {
                        $meta['transfer'] = $meta['grand_total'];
                    }
                }
                // Generate metadata only when the original Excel identity is unavailable.
                if (!empty($details) && (!is_array($meta) || trim((string) ($meta['nomor'] ?? '')) === '')) {
                    $meta = is_array($meta) ? $meta : [];
                    $meta['tanggal'] = trim((string) ($meta['tanggal'] ?? '')) ?: now()->format('d/m/Y');
                    $metaDate = \Carbon\Carbon::createFromFormat('d/m/Y', $meta['tanggal']);
                    $base = $metaDate->format('jmY');
                    $meta['nomor'] = $base;
                    // Stable draft suffix; do not silently bypass duplicate checks for direct submissions.
                    if ($financeDraft && PengajuanMeta::where('tanggal', $metaDate->format('Y-m-d'))->where('nomor', $base)->exists()) {
                        $meta['nomor'] = $base . '-D' . $financeDraft->id;
                    }
                    $meta['grand_total'] = array_sum(array_map(fn($d) => (float) str_replace('.', '', (string) ($d['total_harga'] ?? 0)), $details));
                    if (strtoupper(trim((string) ($meta['type_pembayaran'] ?? ''))) === 'TRANSFER') {
                        $meta['transfer'] = $meta['grand_total'];
                    }
                }
                $spkRows = $this->lockSpkFinanceRows($request);
                if ($spkRows) {
                    if (!$meta || empty($meta['nomor']))
                        $meta = ['nomor' => 'SPK-' . Str::uuid(), 'tanggal' => now()->format('d/m/Y'), 'type_pembayaran' => 'TRANSFER'];
                    $sum = array_sum(array_column($spkRows, 'amount'));
                    $meta['grand_total'] = (float) ($meta['grand_total'] ?? 0) + $sum;
                    $meta['transfer'] = (float) ($meta['transfer'] ?? 0) + $sum;
                }
                $vendorIds = $request->input('vendor_ids', []);
                $vendorDrafts = collect();
                if (!empty($vendorIds)) {
                    abort_unless($this->vendorFinance(), 403);
                    $request->validate(['vendor_ids' => 'array|max:200', 'vendor_ids.*' => 'required|integer|distinct']);
                    $vendorDrafts = $this->lockMixedDrafts($vendorIds);
                    abort_unless($vendorDrafts->count() === count($vendorIds) && $vendorDrafts->every(fn($v) => $v->status === 'posted' && !$v->finance_pengajuan_id), 422, 'Draft sudah berubah atau digunakan. Refresh drawer.');
                    if (!$meta || empty($meta['nomor'])) {
                        $meta = ['nomor' => 'VP-' . Str::uuid(), 'tanggal' => now()->format('d/m/Y'), 'type_pembayaran' => 'TRANSFER'];
                    }
                    $meta['grand_total'] = (float) ($meta['grand_total'] ?? 0) + $vendorDrafts->sum('amount');
                    $meta['transfer'] = (float) ($meta['transfer'] ?? 0) + $vendorDrafts->sum('amount');
                }


                abort_unless(
                    collect($details)->contains(fn($d) => (float) ($d['total_harga'] ?? 0) > 0)
                    || collect($spkRows)->contains(fn($r) => (float) $r['amount'] > 0)
                    || $vendorDrafts->contains(fn($v) => (float) $v->amount > 0),
                    422,
                    'Tidak ada pembayaran positif. Simpan Draft Finance terlebih dahulu.'
                );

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

                        'no_po' => mb_strtoupper((string) ($d['no_po'] ?? '')),

                        'no_inv' => mb_strtoupper((string) ($d['no_inv'] ?? '')),

                        'type_biaya' => mb_strtoupper((string) ($d['type_biaya'] ?? '')),
                        'no_telp' => mb_substr((string) ($d['no_telp'] ?? ''), 0, 30),

                        'nama_barang' => mb_strtoupper((string) ($d['nama_barang'] ?? '')),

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
                foreach ($spkRows as $row) {
                    $r = $row['source'];
                    $d = $row['data'];
                    $pay = $row['payment'];
                    // HOLD is budgeting only: no final detail or allocation mapping.
                    if ((float) $row['amount'] <= 0) {
                        // Draft save already synchronizes normal SPK holds. Also preserve
                        // the existing reconciliation behavior for direct Finance submits.
                        if (empty($r['pending']) && !$financeDraft) {
                            $spk = \App\Models\Spk::lockForUpdate()->findOrFail($r['spk_id']);
                            $current = is_string($spk->data) ? json_decode($spk->data, true) : $spk->data;
                            foreach ($current['payments'] as &$payment) {
                                if ((string) ($payment['payment_id'] ?? '') !== $r['payment_id'])
                                    continue;
                                $payment['adjustment'] = 0;
                                $payment['recon_hold'] = true;
                                $payment['adjustment_by'] = auth()->id();
                                $payment['adjustment_at'] = now()->format('Y-m-d H:i:s');
                                break;
                            }
                            unset($payment);
                            $spk->update(['data' => $current]);
                        }
                        continue;
                    }
                    $detailId = DB::table('pengajuan_details')->insertGetId([
                        'pengajuan_id' => $pengajuan->id,
                        'no' => count($insertDetails) + 1,
                        'date' => now()->toDateString(),
                        'no_po' => mb_substr(mb_strtoupper($d['no_po'] ?? ''), 0, 255),
                        'no_inv' => mb_substr(mb_strtoupper($d['no_spk'] ?? ''), 0, 255),
                        'type_biaya' => mb_strtoupper($r['type_biaya']),
                        'nama_barang' => mb_substr(mb_strtoupper(($d['sup'] ?? '') . ' (' . ($pay['note'] ?? '') . ')'), 0, 255),
                        'qty' => 1,
                        'harga_satuan' => $row['amount'],
                        'total_harga' => $row['amount'],
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    $spk = \App\Models\Spk::lockForUpdate()->findOrFail($r['spk_id']);
                    $current = is_string($spk->data) ? json_decode($spk->data, true) : $spk->data;
                    $mappingId = $r['payment_id'];
                    if (!empty($r['pending'])) {
                        $mappingId = 'fin_alloc_' . Str::uuid();
                        $current['payments'][] = ['payment_id' => $mappingId, 'finance_parent' => $r['payment_id'], 'finance_draft_id' => $r['draft_id'], 'amount' => 0, 'adjustment' => 0, 'allocated_amount' => $row['amount'], 'finance_status' => 'allocated', 'recon_hold' => true, 'date' => now()->format('d/m/Y'), 'note' => $pay['note'] ?? '', 'note_tambahan' => 'Allocated By Finance', 'is_request' => true, 'pr_id' => null, 'finance_approved' => false, 'finance_pengajuan_id' => $pengajuan->id, 'finance_detail_id' => $detailId];
                    } else {
                        foreach ($current['payments'] as &$payment) {
                            if ((string) ($payment['payment_id'] ?? '') !== $r['payment_id'])
                                continue;
                            $current['finance_original_recon'][$mappingId] = array_intersect_key($payment, array_flip(['adjustment', 'recon_hold', 'adjustment_by', 'adjustment_at']));
                            $payment['adjustment'] = $row['amount'];
                            $payment['recon_hold'] = $row['amount'] == 0;
                            $payment['adjustment_by'] = auth()->id();
                            $payment['adjustment_at'] = now()->format('Y-m-d H:i:s');
                            break;
                        }
                        unset($payment);
                    }
                    $spk->update(['data' => $current]);
                    DB::table('finance_spk_sources')->insert(['spk_id' => $r['spk_id'], 'payment_id' => $mappingId, 'draft_id' => $r['draft_id'], 'finance_pengajuan_id' => $pengajuan->id, 'finance_detail_id' => $detailId]);
                    $insertDetails[] = [];
                }
                $vendorEdits = json_decode($request->input('vendor_edits', '{}'), true) ?: [];
                foreach ($vendorDrafts as $v) {
                    $edit = $vendorEdits[$v->id] ?? [];
                    $text = function ($key, $default) use ($edit) {
                        return mb_substr(mb_strtoupper(isset($edit[$key]) && is_string($edit[$key]) ? $edit[$key] : (string) $default), 0, 255);
                    };
                    $date = $v->payment_date;
                    if (!empty($edit['date']) && is_string($edit['date'])) {
                        try {
                            $date = \Carbon\Carbon::createFromFormat(str_contains($edit['date'], '/') ? 'd/m/Y' : 'Y-m-d', $edit['date'])->format('Y-m-d');
                        } catch (\Exception $e) {
                            abort(422, 'Tanggal draft tidak valid.');
                        }
                    }
                    $detailId = DB::table('pengajuan_details')->insertGetId([
                        'pengajuan_id' => $pengajuan->id,
                        'no' => count($insertDetails) + 1,
                        'date' => $date,
                        'no_po' => $text('no_po', $v->no_po ?? ''),
                        'no_inv' => $text('no_inv', $v->no_invoice_spk ?? ($v->id < 0 ? '' : ('Director #' . $v->pengajuan_id))),
                        'type_biaya' => $text('type_biaya', $v->kategori ?? ''),
                        'no_telp' => $v->no_telp ?? null,
                        'nama_barang' => $text('nama_barang', trim((string) ($v->vendor_name ?? '')) . ' (' . $this->vendorDescription($v) . ')'),
                        'qty' => 1,
                        'harga_satuan' => $v->amount,
                        'total_harga' => $v->amount,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $insertDetails[] = [];
                    $this->linkMixedDraft($v, $pengajuan->id, $detailId);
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
                        'approver_user_id' => [auth()->id(), 215, 141, 190, 211][$i],
                        'acted_by_user_id' => $i === 0 ? auth()->id() : null,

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
                if ($financeDraft)
                    DB::table('finance_payment_drafts')->where('id', $financeDraft->id)->update(['status' => 'submitted', 'pengajuan_id' => $pengajuan->id, 'submitted_at' => now(), 'updated_at' => now()]);
                $this->scheduleApprovalNotice((int) $pengajuan->id, 'created');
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
    private function canHidePengajuan(): bool
    {
        return auth()->check() && strtolower(trim((string) auth()->user()->role)) === 'it';
    }

    public function setHidden(Request $request, $id)
    {
        abort_unless($this->canHidePengajuan(), 403);
        $v = $request->validate(['is_hidden' => 'required|boolean']);
        Pengajuan::findOrFail($id);
        DB::table('pengajuans')->where('id', $id)->update(['is_hidden' => (int) $v['is_hidden']]);
        return response()->json(['success' => true]);
    }

    public function list(Request $request)
    {
        // dd($request->all());
        $user = auth()->user();
        $type = trim($request->type ?? '');
        if ($type === 'IT Archive') {
            abort_unless($this->canHidePengajuan(), 403);
            return response()->json($this->pengajuanListPage(Pengajuan::with(['user', 'approvalSteps', 'divisi']), $request));
        }
        // IT may manage visibility across departments, without granting approval permissions.
        if ($this->canHidePengajuan() && in_array($type, ['Finance', 'All Divisi', 'Director'], true)) {
            $query = Pengajuan::with(['user', 'approvalSteps', 'divisi'])->where('type_pengajuan', $type);
            if ($type === 'Director') {
                $query->withExists(['vendorPayments as added_list_pay' => fn($q) => $q->whereIn('status', ['queued', 'posted'])]);
            }
            if ($type === 'All Divisi' && in_array($request->request_type, ['purchase_request', 'payment_request', 'photo_request'], true)) {
                $query->where('request_type', $request->request_type);
            }
            $rows = $this->pengajuanListPage($query, $request);
            if ($type === 'Director') {
                foreach ($rows as $row) {
                    $row->setAttribute('waiting_approvers', $row->approvalSteps->where('status', 'pending')->sortBy('step_order')->pluck('user_name')->filter()->values());
                }
            }
            return response()->json($rows);
        }
        if ($type === 'My Approval') {
            abort_unless($user, 403);
            $query = Pengajuan::with(['user', 'approvalSteps', 'divisi'])
                ->whereHas('approvalSteps', function ($q) use ($user) {
                    $q->where('approver_user_id', $user->id)->whereRaw('LOWER(TRIM(step_name)) <> ?', ['made by']);
                });
            return response()->json($this->pengajuanListPage($query, $request));
        }
        if ($type === 'Director') {
            abort_unless($user && ($user->hasAccess('pengajuan_director') || app()->environment('local')), 403);
            $query = Pengajuan::with(['user', 'approvalSteps', 'divisi'])->where('type_pengajuan', 'Director')->withExists(['vendorPayments as added_list_pay' => fn($q) => $q->whereIn('status', ['queued', 'posted'])]);
            if (!$this->vendorFinance() && !in_array((int) $user->id, [133, 215, 190], true)) {
                $query->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id)->orWhereHas('approvalSteps', fn($a) => $a->where('approver_user_id', $user->id));
                });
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
            return response()->json($this->pengajuanListPage(Pengajuan::with(['user', 'approvalSteps', 'divisi'])->where('type_pengajuan', 'All Divisi')->whereHas('approvalSteps', fn($a) => $a->where('approver_user_id', $user->id)), $request));
        }

        $divisiId = $karyawan->divisi_id;

        // 🔥 divisi yang boleh akses Finance & All Divisi
        $allowedDivisi = [26, 38, 32, 46, 37];

        $query = Pengajuan::with(['user', 'approvalSteps', 'divisi'])->where('type_pengajuan', '!=', 'Director');

        $type = trim($request->type);

        // =========================
        // 🔥 ADMIN HRD (25)
        // =========================
        if ($type === 'All Divisi' && $this->isPurchasing()) {
            $query->where('type_pengajuan', 'All Divisi')->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)->orWhereHas('approvalSteps', fn($a) => $a->where('approver_user_id', $user->id))
                    ->orWhere(fn($x) => $x->where('request_type', 'purchase_request')->whereIn('divisi_id', $this->purchasingSourceIds()));
            });
        } elseif ($divisiId == 25) {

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
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)->orWhereHas('approvalSteps', fn($a) => $a->where('approver_user_id', $user->id));
            });

            if ($type) {
                $query->where('type_pengajuan', $type);
            }
        }

        if (in_array($request->request_type, ['purchase_request', 'payment_request', 'photo_request'], true)) {
            $query->where('type_pengajuan', 'All Divisi')->where('request_type', $request->request_type);
            if ($request->request_type === 'payment_request')
                $query->orderByRaw('COALESCE(parent_pengajuan_id,id) DESC');
        }
        return response()->json(
            $this->pengajuanListPage($query, $request)
        );
    }
    private function pengajuanListPage($query, Request $request)
    {
        $visibility = $this->canHidePengajuan() ? $request->query('visibility', 'active') : 'active';
        if ($visibility !== 'all')
            $query->where('is_hidden', $visibility === 'hidden' ? 1 : 0);
        if ($request->status === 'approved')
            $query->where('status', 'approved');
        if ($request->status === 'pending')
            $query->where(function ($q) {
                $q->where('status', '!=', 'approved')->orWhereNull('status');
            });
        $term = trim((string) $request->query('q', ''));
        if ($term !== '') {
            $term = mb_substr($term, 0, 200);
            $id = preg_replace('/^(?:A-|#)/i', '', $term);
            $query->where(function ($q) use ($term, $id) {
                $q->where('keterangan', 'like', '%' . $term . '%')
                    ->orWhereHas('user', fn($u) => $u->where('name', 'like', '%' . $term . '%'));
                if (ctype_digit($id))
                    $q->orWhere('id', $id);
            });
        }
        $query->reorder()
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id');
        $rows = $request->has('page') ? $query->forPage(max(1, (int) $request->page), 10)->get() : $query->get();
        $ids = $rows->whereIn('type_pengajuan', ['All Divisi', 'Director'])->pluck('id');
        $history = $this->nwPaymentHistory($ids)->groupBy('pengajuan_id');
        foreach ($rows as $row) {
            $row->setAttribute('can_approver_edit', $this->canApproverEdit($row, $row->approvalSteps));
            if (in_array($row->type_pengajuan, ['All Divisi', 'Director'], true))
                $row->setAttribute('record_payments', $history->get($row->id, collect()));
        }
        return $rows;
    }

    private function nwPaymentHistory($ids)
    {
        return DB::table('kreditor_mutasi as m')->join('kreditor as k', 'k.id', '=', 'm.kreditor_id')->whereIn('k.pengajuan_id', $ids)->orderBy('m.tanggal')->orderBy('m.id')->get(['k.pengajuan_id', 'k.supplier', 'm.tanggal', 'm.nominal', 'm.keterangan', 'm.status', 'm.finance_pengajuan_id']);
    }
    // Director only: read the private master image after approval.
    private array $detailSignatureCache = [];

    private function directorSignatureData($uid, $step): ?string
    {
        if (!$uid || $step->status !== 'approved')
            return null;
        $key = (int) $uid;
        if (!array_key_exists($key, $this->detailSignatureCache)) {
            $this->detailSignatureCache[$key] = $this->readDirectorSignatureData($uid, $step);
        }
        return $this->detailSignatureCache[$key];
    }

    private function readDirectorSignatureData($uid, $step): ?string
    {
        if (!$uid || $step->status !== 'approved')
            return null;
        $path = DB::table('signatures')->where('user_id', $uid)->value('image');
        if (!$path) {
            \Illuminate\Support\Facades\Log::warning('Approval signature missing from master', ['user_id' => $uid, 'step_id' => $step->id]);
            return null;
        }
        if (!$path || !str_starts_with($path, 'signatures/'))
            return null;
        $disk = Storage::disk('local');
        if (!$disk->exists($path)) {
            \Illuminate\Support\Facades\Log::warning('Approval signature file missing on local disk', ['user_id' => $uid, 'step_id' => $step->id]);
            return null;
        }
        $bytes = $disk->get($path);
        if (!$bytes || strlen($bytes) > 4194304)
            return null;
        $info = @getimagesizefromstring($bytes);
        $mime = $info['mime'] ?? '';
        if (!in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
            \Illuminate\Support\Facades\Log::warning('Approval signature invalid image', ['user_id' => $uid, 'step_id' => $step->id]);
            return null;
        }
        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    // Resolve the assigned approver's master signature, only after approval.
    private function allDivisiSignatureUrl(int $uid, $step): ?string
    {
        if ($uid <= 0 || $step->status !== 'approved')
            return null;
        $signatureId = DB::table('signatures')->where('user_id', $uid)->value('id');
        return $signatureId ? route('signature.image', ['signature' => $signatureId], false) : null;
    }

    // Lightweight payload exclusively for the full Edit form.
    private function fullEditDetail($id)
    {
        $start = microtime(true);
        $data = Pengajuan::with(['approvalSteps', 'files'])->findOrFail($id);
        $steps = $data->approvalSteps->sortBy('step_order')->values();
        abort_unless($this->canApproverEdit($data, $steps)
            && $data->type_pengajuan === 'All Divisi'
            && !$data->parent_pengajuan_id
            && in_array($data->request_type, ['purchase_request', 'payment_request', 'photo_request'], true), 403);
        $items = DB::table('pengajuan_divisi')->where('pengajuan_id', $id)->orderBy('id')->get();
        $approval = $steps->map(function ($step) {
            return [
                'id' => $step->id,
                'step_name' => $step->step_name,
                'status' => $step->status,
                'user_name' => $step->user_name,
                'approver_user_id' => $step->approver_user_id,
                'dynamic_signature' => $this->allDivisiSignatureUrl((int) $step->approver_user_id, $step),
            ];
        });
        $payload = $data->only(['id', 'user_id', 'type_pengajuan', 'request_type', 'parent_pengajuan_id', 'divisi_id', 'request_date', 'need_date', 'keterangan', 'urgent']);
        $payload['can_approver_edit'] = true;
        $payload['pr_items'] = $items;
        $payload['approval_steps'] = $approval;
        $payload['files'] = $data->files->map(fn($file) => $file->only(['id', 'type', 'file_path', 'pengajuan_divisi_id']));
        return response()->json($payload)->header('Cache-Control', 'private, no-store')
            ->header('Server-Timing', 'pengajuan_edit;dur=' . round((microtime(true) - $start) * 1000, 1));
    }

    public function detail($id)
    {
        abort_if(!$this->canHidePengajuan() && Pengajuan::whereKey($id)->where('is_hidden', 1)->exists(), 404);
        if (request()->query('mode') === 'full_edit') {
            return $this->fullEditDetail($id);
        }
        $data = Pengajuan::with([
            'user',
            'files',
            'meta',
            'details',
            'approvalSteps.user:id,name,email', // 🔥 FIX
        ])->findOrFail($id);

        if ($data->type_pengajuan === 'All Divisi') {
            $viewer = auth()->user();
            abort_unless($viewer, 403);
            $viewerDivisi = $viewer->karyawan?->divisi_id;
            abort_unless($this->canHidePengajuan()
                || $this->purchasingSource($data)
                || (int) $data->user_id === (int) $viewer->id
                || in_array((int) $viewerDivisi, [25, 26, 38, 32, 46, 37], true)
                || $data->approvalSteps->contains(fn($step) => (int) $step->approver_user_id === (int) $viewer->id), 403);
        }

        if (in_array($data->request_type, ['purchase_request', 'payment_request', 'reimbursement', 'photo_request'], true)) {
            $dynamic = $data->approvalSteps->whereNotNull('approver_user_id')->sortBy('step_order')->values();
            if ($dynamic->isNotEmpty()) {
                $next = $dynamic->first(fn($x) => $x->status !== 'approved');
                $people = User::with('karyawan.divisi')->whereIn('id', $dynamic->pluck('approver_user_id')->merge($dynamic->pluck('acted_by_user_id'))->filter()->unique()->values())->get()->keyBy('id');
                foreach ($dynamic as $st) {
                    $u = $people->get($st->approver_user_id);
                    $st->setAttribute('dynamic_divisi', $u?->karyawan?->divisi?->nama ?? '-');
                    $st->setAttribute('dynamic_actor', $people->get($st->acted_by_user_id)?->name);
                    // Render the assigned approver master signature; retain actual actor for audit.
                    $signer = (int) $st->approver_user_id;
                    $actor = (int) $st->acted_by_user_id;
                    $canViewSignature = $this->vendorFinance() || (int) $data->user_id === (int) auth()->id()
                        || $dynamic->contains(fn($step) => (int) $step->approver_user_id === (int) auth()->id());
                    $st->setAttribute('dynamic_signature', $data->type_pengajuan === 'All Divisi'
                        ? $this->allDivisiSignatureUrl($signer, $st)
                        : ($canViewSignature && $signer > 0 ? $this->directorSignatureData($signer, $st) : null));

                    $st->setAttribute('dynamic_can', $data->status === 'pending' && $next?->id === $st->id && ((int) $st->approver_user_id === (int) auth()->id()));
                }
                $data->setAttribute('dynamic_approval', true);
                $data->setAttribute('dynamic_final', $next && $next->id === $dynamic->last()->id && $next->dynamic_can);
            }
        }
        if ($data->type_pengajuan === 'All Divisi' && in_array($data->request_type, ['purchase_request', 'payment_request', 'photo_request'], true)) {
            $items = DB::table('pengajuan_divisi')->where('pengajuan_id', $id)->get();
            if ($data->request_type === 'purchase_request') {
                $this->attachAvailablePrQty($items);
                $purchasing = $this->purchasingSource($data);
                $data->setAttribute('purchasing_payment', $purchasing);
                $data->setAttribute('can_create_payment', ($purchasing ? $this->purchasingPrApproved($data) : (int) $data->user_id === (int) auth()->id()) && $data->status === 'approved' && $data->approvalSteps->isNotEmpty() && $data->approvalSteps->every(fn($s) => $s->status === 'approved') && $items->contains(fn($i) => $i->approval_status === 'approved' && $i->available_qty > 0));
            }
            $data->load('divisi');
            $data->setAttribute('pr_items', $items);
            $data->setAttribute('record_payments', $this->nwPaymentHistory([$id]));
        }
        if ($data->type_pengajuan === 'Director') {
            abort_unless($this->vendorFinance() || (int) $data->user_id === (int) auth()->id() || in_array((int) auth()->id(), [133, 215, 190], true) || $data->approvalSteps->contains(fn($s) => (int) $s->approver_user_id === (int) auth()->id()), 403);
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
                    'id' => $r->id,
                    'po' => $r->po_no,
                    'supplier' => $r->supplier,
                    'category' => $r->category,
                    'description' => $r->description,
                    'qty' => $r->qty,
                    'unit' => $r->unit,
                    'price' => $r->price,
                    'total' => round($r->qty * $r->price, 2),
                    'keterangan' => $r->keterangan,
                    'approval_status' => $r->approval_status,
                    'approval_remark' => $r->approval_remark,
                    'reviewer2_status' => $r->reviewer2_status ?? 'pending',
                    'reviewer2_remark' => $r->reviewer2_remark ?? '',
                ])->values()->all(),
            ];
            $data->setAttribute('director_payload', $payload);
            $data->setAttribute('can_item_approve', (int) auth()->id() === 190 && $data->status !== 'approved' && $data->approvalSteps->where('step_name', 'Approved By')->where('status', 'pending')->isNotEmpty() && $data->approvalSteps->where('step_name', '!=', 'Approved By')->every(fn($s) => $s->status === 'approved'));
            if ($data->dynamic_approval)
                $data->setAttribute('can_item_approve', (bool) $data->dynamic_final);
            $ordered = $data->approvalSteps->sortBy('step_order')->values();
            $reviewer = $ordered->get(1);
            $nextDirector = $ordered->first(fn($st) => $st->status !== 'approved');
            $data->setAttribute('can_reviewer2', $data->status === 'pending' && $reviewer && $nextDirector && $reviewer->id == $nextDirector->id && $reviewer->id != $ordered->last()->id && $reviewer->status === 'pending' && $this->approvalNoteOwner($reviewer, $data) === (int) auth()->id());

            $data->setAttribute('record_payments', $this->nwPaymentHistory([$id]));
            $data->setAttribute('vendor_summary', $this->vendorSummary($data));
            $data->setAttribute('can_vendor_finance', $this->vendorFinance());
            foreach ($data->files as $file) {
                $file->setAttribute('director_url', url('/pengajuan/director-image/' . $data->id . '/' . $file->id));
            }
            $notes = ApprovalMessage::where('pengajuan_id', $id)->where('message', 'like', '[Director approval step %')->orderBy('id')->get();
            $legacyPeople = User::with('karyawan.divisi')->whereIn('id', [$data->user_id, 133, 215, 190])->get()->keyBy('id');
            foreach ($data->approvalSteps as $step) {
                $uid = $step->approver_user_id ?: (['Made By' => $data->user_id, 'Knowing By' => 215, 'Checked By' => 133, 'Approved By' => 190][$step->step_name] ?? null);
                $person = $legacyPeople->get($uid);
                $employee = $person?->karyawan;
                $step->setAttribute('director_user_id', $uid);
                $step->setAttribute('director_signature', $this->directorSignatureData($uid, $step));
                $prefix = '[Director approval step ' . $step->id . '] ';
                $message = $notes->last(fn($m) => (int) $m->user_id === (int) $uid && str_starts_with($m->message, $prefix));
                $step->setAttribute('director_note', $message ? substr($message->message, strlen($prefix)) : ($legacy['approval_notes'][$step->id] ?? ''));
                $step->setAttribute('director_divisi', $employee?->divisi?->nama ?? '-');
            }
        }
        if ($data->type_pengajuan === 'Finance') {
            foreach ($data->files as $file) {
                if ($file->type === 'image' && $file->pengajuan_detail_id) {
                    $file->setAttribute('finance_preview_url', url('/pengajuan/finance-attachment-image/' . $file->id));
                }
            }
        }
        // Linked Director source for Finance detail rows (existing access rules).
        if (
            $data->type_pengajuan === 'Finance' &&
            \Illuminate\Support\Facades\Schema::hasColumn('pengajuan_vendor', 'finance_detail_id') &&
            \Illuminate\Support\Facades\Schema::hasColumn('pengajuan_vendor', 'finance_pengajuan_id')
        ) {
            $sources = DB::table('pengajuan_vendor as v')
                ->join('pengajuans as p', 'p.id', '=', 'v.pengajuan_id')
                ->where('v.finance_pengajuan_id', $data->id)
                ->where('p.type_pengajuan', 'Director')
                ->whereIn('v.finance_detail_id', $data->details->pluck('id'))
                ->select('v.finance_detail_id', 'v.pengajuan_id', 'p.user_id')
                ->get()->keyBy('finance_detail_id');
            $counts = $this->directorAttachmentCounts($sources->pluck('pengajuan_id'));
            $localCounts = $data->files->where('type', 'image')->groupBy('pengajuan_detail_id');
            foreach ($data->details as $detail) {
                $detail->setAttribute('attachment_count', $localCounts->get($detail->id, collect())->count());
                $source = $sources->get($detail->id);
                if ($source && ($this->vendorFinance() || (int) $source->user_id === (int) auth()->id() || in_array((int) auth()->id(), [133, 215, 190], true))) {
                    $detail->setAttribute('source_director_id', (int) $source->pengajuan_id);
                    $detail->setAttribute('attachment_count', $detail->attachment_count + (int) ($counts[$source->pengajuan_id] ?? 0));
                }
            }
        }
        if ($data->type_pengajuan === 'Finance' && $this->canViewFinanceAttachments($data)) {
            $linked = DB::table('kreditor_mutasi')->where('finance_pengajuan_id', $data->id)->whereNull('pengajuan_vendor_id')->get()->groupBy('finance_detail_id');
            foreach ($data->details as $detail) {
                $files = collect();
                foreach ($linked->get($detail->id, collect()) as $m)
                    $files = $files->concat($this->kreditorAttachmentFiles($m->kreditor_id));
                $detail->setAttribute('attachment_count', (int) $detail->attachment_count + $files->unique('id')->count());
            }
        }
        if ($data->type_pengajuan === 'Finance') {
            $spkSources = DB::table('finance_spk_sources')->where('finance_pengajuan_id', $data->id)->pluck('spk_id', 'finance_detail_id');
            foreach ($data->details as $detail) {
                $detail->setAttribute('spk_id', (int) ($spkSources->get($detail->id) ?? 0));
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

        $data->setAttribute('can_edit_finance_price', $this->vendorFinance() && $data->type_pengajuan === 'Finance' && $data->status === 'pending');
        $data->setAttribute('can_append_finance', $this->canAppendFinance($data));
        // Read-only submitted budgeting snapshot; never use current PPIC balances for historical HOLD.
        if ($data->type_pengajuan === 'Finance') {
            $snapshot = DB::table('finance_payment_drafts')->where('pengajuan_id', $data->id)
                ->where('status', 'submitted')->orderByDesc('id')->first(['id', 'data']);
            $state = $snapshot ? json_decode($snapshot->data, true) : null;
            $holds = [];
            foreach (($state['excel'] ?? []) as $r) {
                if ((float) ($r['qty'] ?? 0) * (float) ($r['harga_satuan'] ?? 0) != 0)
                    continue;
                $original = isset($r['original_qty'], $r['original_harga_satuan'])
                    ? (float) $r['original_qty'] * (float) $r['original_harga_satuan'] : null;
                $holds[] = ['source' => 'Excel', 'date' => $r['date'] ?? '', 'po' => $r['no_po'] ?? '', 'ref' => $r['no_inv'] ?? '', 'item' => $r['nama_barang'] ?? '', 'category' => $r['type_biaya'] ?? '', 'amount' => $original];
            }
            foreach (($state['spk'] ?? []) as $r) {
                if (!isset($r['payment_request_amount']) || (float) $r['payment_request_amount'] != 0)
                    continue;
                $original = !empty($r['pending']) ? ($r['remaining'] ?? null) : ($r['payment_amount'] ?? null);
                $holds[] = ['source' => 'SPK', 'date' => $r['date'] ?? '', 'po' => $r['no_po'] ?? '', 'ref' => $r['spk_no'] ?? '', 'item' => trim(($r['supplier'] ?? '') . ' ' . ($r['payment_note'] ?? '')), 'category' => $r['type_biaya'] ?? '', 'amount' => $original === null ? null : (float) $original];
            }
            $data->setAttribute('finance_pdf_hold_rows', $holds);
            $data->setAttribute('finance_pdf_snapshot_id', is_array($state) ? $snapshot->id : null);
        }

        $data->setAttribute('can_delete_finance_detail', $this->canDeleteFinanceDetail()
            && $data->type_pengajuan === 'Finance');

        $data->setRelation('approvalSteps', $data->approvalSteps->sortBy('step_order')->values());
        $nextStep = $data->approvalSteps->first(fn($s) => $s->status !== 'approved');
        $maySee = $this->vendorFinance() || (int) $data->user_id === (int) auth()->id() || $data->approvalSteps->contains(fn($s) => $this->approvalNoteOwner($s, $data) === (int) auth()->id());
        foreach ($data->approvalSteps as $step) {
            $owner = $this->approvalNoteOwner($step, $data);
            $signatureOwner = $owner;
            if ($data->type_pengajuan === 'Finance') {
                // Display only: use the recorded signer, not the viewer or current role mapping.
                $signatureOwner = (int) ($step->acted_by_user_id ?: $step->approver_user_id);
                if (!$signatureOwner) {
                    $name = trim((string) $step->user_name);
                    if ($name !== '') {
                        $matches = User::query()->whereRaw('LOWER(TRIM(name)) = LOWER(?)', [$name])
                            ->limit(2)->pluck('id');
                        if ($matches->count() === 1) {
                            $signatureOwner = (int) $matches->first();
                        }
                    }
                }
                $signatureUrl = $this->allDivisiSignatureUrl($signatureOwner, $step);
                $step->setAttribute('assigned_signature', $signatureUrl);
                $step->setAttribute('finance_signature_url', $signatureUrl);
            } elseif ($data->type_pengajuan === 'All Divisi') {
                $signatureUrl = $this->allDivisiSignatureUrl((int) $step->approver_user_id, $step);
                $step->setAttribute('assigned_signature', $signatureUrl);
                $step->setAttribute('dynamic_signature', $signatureUrl);
                $step->setAttribute('all_divisi_signature_url', $signatureUrl);
            } else {
                $step->setAttribute('assigned_signature', $maySee ? $this->directorSignatureData($signatureOwner, $step) : null);
            }
            if ($data->type_pengajuan === 'Finance' && $maySee && $step->status === 'approved' && !$signatureOwner) {
                \Illuminate\Support\Facades\Log::warning('Finance approval has no assigned user ID', ['pengajuan_id' => $data->id, 'step_id' => $step->id]);
            }
            $step->setAttribute('can_approve', auth()->check() && $owner > 0 && $owner === (int) auth()->id() && $data->status === 'pending' && $step->status === 'pending' && $nextStep?->id === $step->id);
            if ($data->type_pengajuan === 'Finance') {
                $reason = '';
                if ($step->status === 'pending') {
                    if (!$owner)
                        $reason = 'ID approver belum terhubung';
                    elseif ($data->status !== 'pending')
                        $reason = 'Pengajuan tidak pending';
                    elseif ($nextStep?->id !== $step->id)
                        $reason = 'Menunggu approval sebelumnya';
                    elseif ($owner !== (int) auth()->id())
                        $reason = 'Menunggu approver terkait';
                }
                $step->setAttribute('finance_approval_reason', $reason);
            }
            $step->setAttribute('finance_revised', $data->type_pengajuan === 'Finance' && $step->status === 'pending' && !empty($step->acted_by_user_id) && !empty($step->note));
            $step->setAttribute('approval_note', $step->note ?? $step->director_note ?? '');
            $step->setAttribute('can_edit_note', auth()->check() && $this->approvalNoteOwner($step, $data) === (int) auth()->id());
        }
        if ($data->type_pengajuan === 'Finance') {
            $data->setAttribute('can_finance_item_approve', $data->approvalSteps->contains(fn($s) => strtolower(trim($s->step_name)) === 'approve by' && $s->can_approve));
            $data->setAttribute('has_finance_decisions', $data->details->contains(fn($r) => in_array($r->approval_status, ['approved', 'rejected'], true)));
            if ($data->approvalSteps->contains(fn($s) => (int) $s->step_order === 2 && $s->status === 'approved')) {
                $data->setAttribute('can_edit_finance_price', false);
            }
            if ($data->has_finance_decisions) {
                $data->setAttribute('can_edit_finance_price', false);
                $data->setAttribute('can_delete_finance_detail', false);
            }
        }
        $data->setAttribute('can_approver_edit', $this->canApproverEdit($data, $data->approvalSteps));
        return response()->json($data);
    }

    private function canApproverEdit($parent, $steps): bool
    {
        if (!auth()->check() || $parent->status !== 'pending')
            return false;
        $steps = $steps->sortBy('step_order')->values();
        $made = $steps->first();
        // The creator may edit All Divisi only before any subsequent approval action.
        if ((int) $parent->user_id === (int) auth()->id()) {
            return $parent->type_pengajuan === 'All Divisi'
                && $made && strtolower(trim((string) $made->step_name)) === 'made by'
                && $made->status === 'approved'
                && (!$made->approver_user_id || (int) $made->approver_user_id === (int) auth()->id())
                && $steps->count() > 1
                && $steps->slice(1)->every(fn($s) => $s->status === 'pending'
                    && empty($s->approved_at) && empty($s->acted_by_user_id));
        }
        $next = $steps->first(fn($s) => $s->status !== 'approved');
        return $made && strtolower(trim($made->step_name)) === 'made by' && $made->status === 'approved'
            && $next && $next->status === 'pending' && $next->id !== $made->id
            && $this->approvalNoteOwner($next, $parent) === (int) auth()->id()
            && !$steps->contains(fn($s) => $s->step_order > $next->step_order && $s->status === 'approved');
    }

    public function approverEdit(Request $request, $id)
    {
        if ($request->boolean('full_edit'))
            return $this->updatePrForm($request, $id);
        $v = $request->validate(['keterangan' => 'nullable|string|max:2000', 'need_date' => 'nullable|date_format:Y-m-d', 'urgent' => 'sometimes|required|in:0,1']);
        return DB::transaction(function () use ($id, $v) {
            $parent = Pengajuan::lockForUpdate()->findOrFail($id);
            $steps = PengajuanApprovalStep::where('pengajuan_id', $id)->orderBy('step_order')->lockForUpdate()->get();
            abort_unless($this->canApproverEdit($parent, $steps), 403, 'Hak edit tidak tersedia');
            DB::table('pengajuans')->where('id', $id)->update(['keterangan' => $v['keterangan'] ?? null, 'need_date' => $v['need_date'] ?? null, 'updated_at' => now()] + ($parent->type_pengajuan === 'All Divisi' && array_key_exists('urgent', $v) ? ['urgent' => (int) $v['urgent']] : []));
            Log::info('Pengajuan edited by approver', ['pengajuan_id' => $id, 'user_id' => auth()->id()]);
            return response()->json(['message' => 'Perubahan tersimpan']);
        });
    }
    private function updatePrForm(Request $r, $id)
    {
        $v = $r->validate(['pr_date' => 'required|date', 'pr_need' => 'nullable|date', 'urgent' => 'required|in:0,1', 'keterangan' => 'nullable|string|max:2000', 'pr_items' => 'nullable|array|max:100', 'pr_items.*.edit_id' => 'nullable|integer', 'pr_items.*.description' => 'required|string|max:1000', 'pr_items.*.qty' => 'required|numeric|gt:0|decimal:0,2', 'pr_items.*.price' => 'required|numeric|gt:0|decimal:0,2', 'pr_items.*.vendor_name' => 'nullable|string|max:255', 'pr_items.*.bank_account' => 'nullable|string|max:200', 'pr_items.*.account_name' => 'nullable|string|max:200', 'pr_items.*.category' => 'nullable|string|max:150', 'pr_items.*.po_no' => 'nullable|string|max:100', 'pr_items.*.unit' => 'nullable|string|max:50', 'pr_items.*.keterangan' => 'nullable|string|max:2000', 'pr_items.*.invoice_no' => 'nullable|string|max:150', 'pr_items.*.invoice_date' => 'nullable|date', 'pr_items.*.payment_type' => 'required|in:CASH,TF,ANGGARAN', 'pr_items.*.priority' => 'required|in:terjadwal,urgent', 'pr_items.*.images.*' => 'image|max:10240', 'proposal_images' => 'nullable|array|max:100', 'proposal_images.*' => 'image|max:10240']);
        $paths = [];
        try {
            return DB::transaction(function () use ($r, $id, $v, &$paths) {
                $p = Pengajuan::lockForUpdate()->findOrFail($id);
                $steps = PengajuanApprovalStep::where('pengajuan_id', $id)->orderBy('step_order')->lockForUpdate()->get();
                abort_unless($this->canApproverEdit($p, $steps) && $p->type_pengajuan === 'All Divisi' && in_array($p->request_type, ['purchase_request', 'payment_request', 'photo_request'], true), 403);
                if ($r->has('edit_approval_rows')) {
                    abort_unless((int) $p->user_id === (int) auth()->id(), 403);
                    $av = $r->validate(['edit_approval_rows' => 'required|array|min:1|max:15', 'edit_approval_rows.*.id' => 'nullable|integer|distinct', 'edit_approval_rows.*.role' => 'required|string|max:100', 'edit_approval_rows.*.user_id' => 'required|integer|exists:users,id']);
                    $pending = $steps->slice(1)->keyBy('id');
                    $rows = array_values($av['edit_approval_rows']);
                    $people = User::whereIn('id', array_column($rows, 'user_id'))->get(['id', 'name'])->keyBy('id');
                    $keep = [];
                    foreach ($rows as $row) {
                        abort_if(strtolower(trim($row['role'])) === 'made by', 422, 'Made By tidak dapat ditambahkan');
                        if (!empty($row['id'])) {
                            abort_unless($pending->has($row['id']), 422, 'Step tidak valid');
                            $keep[] = (int) $row['id'];
                        }
                    }
                    foreach ($pending as $st) {
                        abort_unless($st->status === 'pending' && !$st->approved_at && !$st->acted_by_user_id, 422, 'Step sudah diproses');
                        if (!in_array((int) $st->id, $keep, true))
                            DB::table('pengajuan_approval_steps')->where('id', $st->id)->delete();
                        else
                            DB::table('pengajuan_approval_steps')->where('id', $st->id)->update(['step_order' => 100 + (int) $st->step_order]);
                    }
                    foreach ($rows as $n => $row) {
                        $person = $people->get($row['user_id']);
                        abort_unless($person, 422, 'Approver tidak tersedia');
                        $values = ['step_order' => $n + 2, 'step_name' => trim($row['role']), 'user_name' => $person->name, 'approver_user_id' => $person->id, 'updated_at' => now()];
                        if (!empty($row['id'])) {
                            if ((int) $pending->get($row['id'])->approver_user_id !== (int) $person->id)
                                $values['note'] = null;
                            DB::table('pengajuan_approval_steps')->where('id', $row['id'])->update($values);
                        } else
                            DB::table('pengajuan_approval_steps')->insert($values + ['pengajuan_id' => $id, 'status' => 'pending', 'created_at' => now()]);
                    }
                    Log::info('Pengajuan approval sequence edited', ['pengajuan_id' => $id, 'actor' => auth()->id()]);
                } else if ($r->has('edit_approvers')) {
                    abort_unless((int) $p->user_id === (int) auth()->id(), 403, 'Hanya Made By dapat mengganti approver');
                    $av = $r->validate(['edit_approvers' => 'required|array|max:15', 'edit_approvers.*' => 'required|integer|exists:users,id']);
                    $pending = $steps->slice(1)->keyBy('id');
                    abort_unless(count($av['edit_approvers']) === $pending->count(), 422, 'Susunan approval tidak valid');
                    foreach ($av['edit_approvers'] as $sid => $uid) {
                        $st = $pending->get($sid);
                        abort_unless($st && $st->status === 'pending' && !$st->approved_at && !$st->acted_by_user_id, 422, 'Step sudah diproses');
                        if ((int) $st->approver_user_id !== (int) $uid) {
                            $person = User::findOrFail($uid);
                            DB::table('pengajuan_approval_steps')->where('id', $sid)->update(['approver_user_id' => $person->id, 'user_name' => $person->name, 'note' => null, 'updated_at' => now()]);
                            Log::info('Pengajuan approver reassigned', ['pengajuan_id' => $id, 'step_id' => $sid, 'old_user' => $st->approver_user_id, 'new_user' => $uid, 'actor' => auth()->id()]);
                        }
                    }
                }
                abort_if($p->parent_pengajuan_id, 422, 'Payment Request terhubung PR: edit detail belum didukung');
                $old = DB::table('pengajuan_divisi')->where('pengajuan_id', $id)->lockForUpdate()->get()->keyBy('id');
                abort_if($old->contains(fn($i) => $i->source_detail_id || $i->added_to_warehouse || $i->approval_status !== 'pending'), 422, 'Item sudah diproses atau terhubung PR');
                abort_if(DB::table('kreditor')->where('pengajuan_id', $id)->exists(), 422, 'Pengajuan sudah memiliki Kreditor');
                $items = $v['pr_items'] ?? [];
                abort_if($p->request_type !== 'photo_request' && !$items, 422, 'Item wajib diisi');
                abort_if($p->request_type === 'photo_request' && $items, 422, 'Jenis pengajuan tidak boleh diubah');
                if ($p->request_type === 'photo_request') {
                    $hasExistingPhoto = DB::table('pengajuan_files')->where('pengajuan_id', $id)->whereNull('pengajuan_divisi_id')->where('type', 'image')->whereNotNull('file_path')->where('file_path', '!=', '')->exists();
                    abort_if(!$hasExistingPhoto && empty($v['proposal_images']), 422, 'Foto wajib diisi');
                }
                $saveFile = function ($img, $did) use ($id, &$paths) {
                    $path = $img->store('pengajuan', 'public');
                    if (!$path)
                        throw new \RuntimeException('Upload gagal');
                    $paths[] = $path;
                    DB::table('pengajuan_files')->insert(['pengajuan_id' => $id, 'pengajuan_divisi_id' => $did, 'file_path' => $path, 'type' => 'image', 'created_at' => now(), 'updated_at' => now()]);
                };
                $seen = [];
                foreach ($items as $i) {
                    $did = (int) ($i['edit_id'] ?? 0);
                    abort_if($did && (!$old->has($did) || isset($seen[$did])), 422, 'ID item tidak valid');
                    $row = collect($i)->only(['description', 'qty', 'price', 'vendor_name', 'bank_account', 'account_name', 'category', 'po_no', 'unit', 'keterangan', 'invoice_no', 'invoice_date', 'payment_type', 'priority'])->all();
                    if ($p->request_type === 'purchase_request' && $r->boolean('upah_borongan')) {
                        abort_if(empty(trim($row['vendor_name'] ?? '')), 422, 'Nama pekerja wajib');
                        $row = array_replace($row, ['category' => 'Upah Borongan', 'payment_type' => 'CASH', 'bank_account' => null, 'account_name' => null]);
                    }
                    abort_if($row['payment_type'] === 'TF' && empty(trim($row['bank_account'] ?? '')), 422, 'Nomor rekening wajib untuk TF');
                    $row += ['nama_barang' => Str::limit($i['description'], 255, ''), 'updated_at' => now()];
                    if ($did)
                        DB::table('pengajuan_divisi')->where('id', $did)->update($row);
                    else
                        $did = DB::table('pengajuan_divisi')->insertGetId($row + ['pengajuan_id' => $id, 'divisi_id' => $p->divisi_id, 'approval_status' => 'pending', 'created_at' => now()]);
                    $seen[$did] = true;
                    foreach ($i['images'] ?? [] as $img)
                        $saveFile($img, $did);
                }
                foreach ($old as $did => $item)
                    if (!isset($seen[$did])) {
                        abort_if(DB::table('pengajuan_files')->where('pengajuan_divisi_id', $did)->exists(), 422, 'Item dengan lampiran tidak dapat dihapus melalui edit');
                        DB::table('pengajuan_divisi')->where('id', $did)->delete();
                    }
                foreach ($v['proposal_images'] ?? [] as $img)
                    $saveFile($img, null);
                DB::table('pengajuans')->where('id', $id)->update(['request_date' => $v['pr_date'], 'need_date' => $v['pr_need'] ?? null, 'urgent' => (int) $v['urgent'], 'keterangan' => $v['keterangan'] ?? null, 'updated_at' => now()]);
                Log::info('Pengajuan form edited', ['pengajuan_id' => $id, 'user_id' => auth()->id()]);
                return response()->json(['message' => 'Pengajuan berhasil diupdate']);
            });
        } catch (\Throwable $e) {
            foreach ($paths as $path)
                Storage::disk('public')->delete($path);
            throw $e;
        }
    }

    private function uniqueApproverId(string $name): int
    {
        $ids = User::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($name))])->pluck('id');
        abort_unless($ids->count() === 1, 422, 'Approver tidak unik atau belum tersedia: ' . $name);
        return (int) $ids->first();
    }

    private function approvalNoteOwner($step, $parent): int
    {
        if ($parent->type_pengajuan === 'Finance') {
            return (int) ([
                'made by' => $parent->user_id,
                'checked by' => 215,
                'knowing by' => 141,
                'approve by' => 190,
                'record & cashied by' => 211,
            ][strtolower(trim((string) $step->step_name))] ?? 0);
        }
        return (int) ($step->approver_user_id ?: ($step->user_id ?? 0));
    }

    public function saveApprovalNote(Request $request, $id)
    {
        abort_unless(auth()->check(), 403);
        $v = $request->validate(['note' => 'nullable|string|max:2000']);
        DB::transaction(function () use ($id, $v) {
            $step = DB::table('pengajuan_approval_steps')->where('id', $id)->lockForUpdate()->first();
            abort_unless($step, 404);
            $parent = Pengajuan::findOrFail($step->pengajuan_id);
            abort_unless($this->approvalNoteOwner($step, $parent) === (int) auth()->id(), 403);
            abort_if($parent->type_pengajuan === 'Finance' && $step->status === 'rejected', 422, 'Note reject tidak dapat diubah sebelum revisi');
            DB::table('pengajuan_approval_steps')->where('id', $id)->update(['note' => trim($v['note'] ?? ''), 'updated_at' => now()]);
        });
        return response()->json(['message' => 'Note saved']);
    }


    private function financeDraftAccess(): void
    {
        abort_unless($this->vendorFinance(), 403);
    }
    public function financeDraftList()
    {
        $this->financeDraftAccess();
        return DB::table('finance_payment_drafts')->whereIn('status', ['draft', 'budgeting'])->where(fn($q) => $q->where('user_id', auth()->id())->orWhere('reviewer_id', auth()->id()))->orderByDesc('id')->get(['id', 'status', 'total_budget', 'updated_at']);
    }
    private function financeDraftRecord($id)
    {
        $this->financeDraftAccess();
        $d = DB::table('finance_payment_drafts')->where('id', $id)->lockForUpdate()->first();
        abort_unless($d && in_array((int) auth()->id(), [(int) $d->user_id, (int) $d->reviewer_id], true), 403);
        abort_unless(in_array($d->status, ['draft', 'budgeting'], true), 409, 'Draft sudah ditutup');
        return $d;
    }
    public function financeDraftShow($id)
    {
        return DB::transaction(function () use ($id) {
            $d = $this->financeDraftRecord($id);
            $d->data = json_decode($d->data, true);
            return response()->json($d);
        });
    }
    public function financeDraftSave(Request $r)
    {
        $this->financeDraftAccess();
        $v = $r->validate(['id' => 'nullable|integer', 'version' => 'nullable|integer', 'state' => 'required|array', 'state.excel' => 'present|array|max:1000', 'state.spk' => 'present|array|max:200', 'state.vendor' => 'present|array|max:200', 'state.removed' => 'present|array|max:200']);
        return DB::transaction(function () use ($v) {
            $s = $v['state'];
            $d = empty($v['id']) ? null : $this->financeDraftRecord($v['id']);
            abort_if($d && (int) $d->version !== (int) ($v['version'] ?? 0), 409, 'Draft berubah, buka ulang');
            $old = $d ? json_decode($d->data, true) : [];
            // Preserve the original Excel identity if an existing draft loses its metadata.
            if (!empty($s['excel']) && empty($s['meta']['nomor']) && !empty($old['meta']['nomor'])) {
                $s['meta'] = $old['meta'];
            }
            $history = $d ? json_decode($d->history ?? '[]', true) : [];
            $reviewer = $d ? (int) $d->reviewer_id : 215;
            $isReviewer = (int) auth()->id() === $reviewer;
            $rows = [];
            $seen = [];
            foreach (array_merge($s['spk'], $s['removed']) as $item) {
                $key = $item['spk_id'] . ':' . $item['payment_id'];
                abort_if(isset($seen[$key]), 422, 'SPK duplikat');
                $seen[$key] = true;
                $rows[] = ['draft_id' => $item['draft_id'], 'spk_id' => $item['spk_id'], 'payment_id' => $item['payment_id'], 'amount' => $item['payment_request_amount'], 'pending' => !empty($item['pending']), 'original_recon' => $item['original_recon'], 'original_hold' => $item['original_hold'], 'original_remaining' => !empty($item['pending']) ? $item['remaining'] : null, 'type_biaya' => trim($item['type_biaya'] ?? '') ?: 'DRAFT'];
            }
            $req = new Request(['spk_rows' => json_encode($rows), 'finance_draft_id' => $d->id ?? null]);
            $locked = $this->lockSpkFinanceRows($req);
            $byKey = [];
            foreach ($locked as $row)
                $byKey[$row['source']['spk_id'] . ':' . $row['source']['payment_id']] = $row;
            foreach (['spk', 'removed'] as $group)
                foreach ($s[$group] as &$item) {
                    $key = $item['spk_id'] . ':' . $item['payment_id'];
                    $row = $byKey[$key];
                    $src = $row['source'];
                    $amount = $group === 'removed' ? 0 : (float) $src['amount'];
                    $item['payment_request_amount'] = $amount;
                    $item['recon_hold'] = $amount == 0;
                    if (!$src['pending'])
                        $item['adjustment'] = $amount;
                    $changed = $group === 'removed' || (!$src['pending'] && (abs($amount - (float) $src['original_recon']) > 0.001 || ($amount == 0) !== (bool) $src['original_hold']));
                    abort_if($group === 'removed' && $src['pending'], 422, 'Hold pending/partial memerlukan rekonsiliasi terpisah; pembayaran sebelumnya tidak boleh diubah.');
                    if (!$src['pending'] && $changed) {
                        abort_unless($isReviewer, 403, 'Hold/Adjustment hanya oleh reviewer');
                        $spk = \App\Models\Spk::lockForUpdate()->findOrFail($src['spk_id']);
                        $data = is_string($spk->data) ? json_decode($spk->data, true) : $spk->data;
                        foreach ($data['payments'] as &$pay)
                            if ((string) ($pay['payment_id'] ?? '') === $src['payment_id']) {
                                $pay['adjustment'] = $amount;
                                $pay['recon_hold'] = $amount == 0;
                                $pay['adjustment_by'] = auth()->id();
                                $pay['adjustment_at'] = now()->toDateTimeString();
                                break;
                            }unset($pay);
                        $spk->update(['data' => $data]);
                        $item['original_recon'] = $amount;
                        $item['original_hold'] = $amount == 0;
                    }
                    if ($group === 'removed')
                        abort_unless($isReviewer, 403, 'Hold hanya oleh reviewer');
                    if ($changed && ($isReviewer || $src['pending']))
                        $history[] = ['at' => now()->toDateTimeString(), 'by' => auth()->id(), 'key' => $key, 'action' => $amount == 0 ? 'hold' : 'adjustment', 'amount' => $amount, 'pending' => $src['pending']];
                }unset($item);
            $s['removed'] = [];
            foreach ($s['excel'] as &$excelRow) {
                $excelRow['total_harga'] = (float) ($excelRow['qty'] ?? 0) * (float) ($excelRow['harga_satuan'] ?? 0);
            }unset($excelRow);
            $total = collect($s['excel'])->sum(fn($x) => (float) ($x['qty'] ?? 0) * (float) ($x['harga_satuan'] ?? 0)) + collect($s['spk'])->sum('payment_request_amount');
            $vendorIds = collect($s['vendor'])->pluck('0')->all();
            if ($vendorIds) {
                $vendors = $this->lockMixedDrafts($vendorIds);
                abort_unless($vendors->count() === count($vendorIds) && $vendors->every(fn($x) => $x->status === 'posted' && !$x->finance_pengajuan_id), 409, 'Vendor berubah');
                $total += $vendors->sum('amount');
            }
            $values = ['data' => json_encode($s, JSON_THROW_ON_ERROR), 'history' => json_encode($history, JSON_THROW_ON_ERROR), 'total_budget' => $total, 'status' => $isReviewer ? 'budgeting' : 'draft', 'version' => ($d->version ?? 0) + 1, 'updated_at' => now(), 'keterangan' => $s['note'] ?? null];
            if ($d) {
                DB::table('finance_payment_drafts')->where('id', $d->id)->update($values);
                $id = $d->id;
            } else {
                $id = DB::table('finance_payment_drafts')->insertGetId($values + ['user_id' => auth()->id(), 'reviewer_id' => $reviewer, 'total_original' => $total, 'created_at' => now()]);
            }
            return response()->json(['id' => $id, 'version' => $values['version'], 'state' => $s]);
        });
    }

    private function spkFinanceAccess(): void
    {
        abort_unless($this->vendorFinance() && in_array((int) auth()->id(), [215, 211, 134], true), 403);
    }
    public function spkFinanceDrafts(Request $request)
    {
        $this->spkFinanceAccess();
        if ($request->boolean('pending')) {
            $out = [];
            $seen = [];
            foreach (\App\Models\PaymentRequestSaved::latest('id')->cursor() as $draft) {
                foreach (\App\Models\PaymentRequest::with('spk')->whereIn('id', $draft->payment_request_ids ?? [])->get() as $pr) {
                    if (!$pr->spk)
                        continue;
                    $d = $pr->spk->data;
                    if (is_string($d))
                        $d = json_decode($d, true);
                    $pay = collect($d['payments'] ?? [])->firstWhere('payment_id', $pr->payment_id);
                    if (!$pay)
                        continue;
                    $original = (float) ($pay['amount'] ?? 0);
                    $recon = !empty($pay['recon_hold']) ? 0 : ((float) ($pay['adjustment'] ?? 0) ?: $original);
                    $remaining = max(0, $original - $recon - collect($d['payments'] ?? [])->where('finance_parent', $pr->payment_id)->sum('amount') - $this->spkPendingAllocated($d, (string) $pr->payment_id));
                    $key = $pr->spk_id . ':' . $pr->payment_id;
                    if ($remaining <= 0 || isset($seen[$key]))
                        continue;
                    $seen[$key] = true;
                    $out[] = ['draft_id' => $draft->id, 'draft_no' => $draft->request_no, 'spk_id' => $pr->spk_id, 'payment_id' => (string) $pr->payment_id, 'supplier' => $d['sup'] ?? '-', 'no_po' => $d['no_po'] ?? '-', 'spk_no' => $d['no_spk'] ?? '-', 'payment_note' => $pay['note'] ?? '', 'date' => now()->toDateString(), 'payment_amount' => $original, 'recon' => $recon, 'remaining' => $remaining, 'recon_hold' => !empty($pay['recon_hold']), 'linked' => false];
                }
            }
            return response()->json($out);
        }
        $drafts = \App\Models\PaymentRequestSaved::latest('id')->limit(50)
            ->get(['id', 'request_no', 'production_code', 'status', 'created_by', 'request_date', 'need_date']);
        $creators = \App\Models\User::with('karyawan')->whereIn('id', $drafts->pluck('created_by')->filter()->unique())->get()->keyBy('id');
        return $drafts->map(function ($draft) use ($creators) {
            $creator = $creators->get($draft->created_by);
            return array_merge($draft->toArray(), [
                'made_by' => $creator?->name ?: ($creator?->karyawan?->nama ?? '-'),
                'request_date' => $draft->request_date?->format('d/m/Y'),
                'need_date' => $draft->need_date?->format('d/m/Y'),
            ]);
        });
    }
    public function spkFinanceDetail($id)
    {
        $this->spkFinanceAccess();
        $data = app(SpkController::class)->detailDraft($id)->getData(true);
        foreach ($data['items'] as &$item) {
            $item['finance_pengajuan_id'] = DB::table('finance_spk_sources')->where('spk_id', $item['spk_id'])->where('payment_id', $item['payment_id'])->value('finance_pengajuan_id');
            $item['linked'] = $item['finance_pengajuan_id'] !== null;
        }
        return response()->json($data);
    }
    private function spkPendingAllocated(array $data, string $parent): float
    {
        return (float) collect($data['finance_pending_allocations'] ?? [])->where('parent', $parent)->sum('amount') + (float) collect($data['payments'] ?? [])->where('finance_parent', $parent)->where('finance_status', 'allocated')->sum('allocated_amount');
    }
    private function lockSpkFinanceRows(Request $request): array
    {
        $rows = json_decode($request->input('spk_rows', '[]'), true);
        abort_unless(is_array($rows) && count($rows) <= 200, 422, 'Invalid SPK rows');
        if (!$rows)
            return [];
        $this->spkFinanceAccess();
        $rows = validator(['rows' => $rows], ['rows.*.pending' => 'sometimes|boolean', 'rows.*.draft_id' => 'required|integer', 'rows.*.spk_id' => 'required|integer', 'rows.*.payment_id' => 'required|string|max:191', 'rows.*.amount' => 'required|numeric|min:0', 'rows.*.original_recon' => 'required|numeric|min:0', 'rows.*.original_hold' => 'required|boolean', 'rows.*.original_remaining' => 'nullable|numeric|min:0', 'rows.*.type_biaya' => 'required|string|max:255'])->validate()['rows'];
        usort($rows, fn($a, $b) => $a['spk_id'] <=> $b['spk_id']);
        $out = [];
        $seen = [];
        foreach ($rows as $r) {
            $draft = \App\Models\PaymentRequestSaved::findOrFail($r['draft_id']);
            abort_unless(\App\Models\PaymentRequest::whereIn('id', $draft->payment_request_ids ?? [])->where('spk_id', $r['spk_id'])->where('payment_id', $r['payment_id'])->exists(), 422, 'SPK bukan anggota draft');
            $spk = \App\Models\Spk::lockForUpdate()->findOrFail($r['spk_id']);
            $key = $spk->id . ':' . $r['payment_id'];
            // Finance drafts are budgeting only; final allocations are checked below.
            abort_if(isset($seen[$key]) || (empty($r['pending']) && DB::table('finance_spk_sources')->where('spk_id', $spk->id)->where('payment_id', $r['payment_id'])->exists()), 409, 'SPK sudah masuk Finance');
            $seen[$key] = true;
            $data = is_string($spk->data) ? json_decode($spk->data, true) : $spk->data;
            $payment = collect($data['payments'] ?? [])->first(fn($x) => (string) ($x['payment_id'] ?? '') === $r['payment_id']);
            abort_unless($payment, 422, 'Payment tidak ditemukan');
            if (empty($r['pending']))
                abort_if(collect($data['payments'] ?? [])->contains('finance_parent', $r['payment_id']), 409, 'Sudah ada transfer By Finance');
            $amount = !empty($payment['recon_hold']) ? 0 : (float) (!empty($payment['adjustment']) ? $payment['adjustment'] : ($payment['amount'] ?? 0));
            abort_if(abs($amount - (float) $r['original_recon']) > 0.001 || (bool) ($payment['recon_hold'] ?? false) !== (bool) $r['original_hold'], 409, 'Recon berubah. Buka ulang draft SPK.');
            if (!empty($r['pending'])) {
                $remaining = max(0, (float) ($payment['amount'] ?? 0) - $amount - collect($data['payments'] ?? [])->where('finance_parent', $r['payment_id'])->sum('amount') - $this->spkPendingAllocated($data, $r['payment_id']));
                abort_if(!isset($r['original_remaining']) || abs($remaining - (float) $r['original_remaining']) > 0.001 || $remaining <= 0 || $r['amount'] < 0 || $r['amount'] > $remaining, 409, 'Nominal melebihi sisa SPK.');
                $amount = (float) $r['amount'];
            } else {
                abort_if((float) $r['amount'] > (float) ($payment['amount'] ?? 0), 422, 'Recon melebihi nominal awal.');
                $amount = (float) $r['amount'];
            }
            $out[] = ['source' => $r, 'amount' => $amount, 'data' => $data, 'payment' => $payment];
        }
        return $out;
    }

    private function vendorFinance(): bool
    {
        return auth()->check() && in_array(strtolower(trim((string) auth()->user()->role)), ['fin', 'finance', 'finance acc'], true);
    }

    // Vendor payments currently belong to the Director header, not an individual item.
    private function vendorDescriptions($ids)
    {
        return DB::table('pengajuan_divisi')->whereIn('pengajuan_id', $ids)
            ->where('approval_status', '!=', 'rejected')->orderBy('id')->get(['pengajuan_id', 'description', 'nama_barang'])
            ->groupBy('pengajuan_id')->map(fn($rows) => $rows->map(fn($row) =>
                trim((string) ($row->description ?: $row->nama_barang)))->filter()->implode(' | '));
    }

    private function vendorDescription($v): string
    {
        if ($v->id < 0)
            return (string) ($v->description ?: 'Director #' . $v->pengajuan_id);
        $specific = DB::table('kreditor_mutasi as m')->join('kreditor as k', 'k.id', '=', 'm.kreditor_id')->where('m.pengajuan_vendor_id', $v->id)->pluck('k.description')->filter()->unique()->implode(' | ');
        if ($specific !== '')
            return $specific;
        return (string) ($this->vendorDescriptions([$v->pengajuan_id])->get($v->pengajuan_id)
            ?: ('Director #' . $v->pengajuan_id));
    }

    private function vendorPaymentLabel(int $n): string
    {
        $names = [1 => 'Pertama', 2 => 'Kedua', 3 => 'Ketiga', 4 => 'Keempat', 5 => 'Kelima', 6 => 'Keenam', 7 => 'Ketujuh', 8 => 'Kedelapan', 9 => 'Kesembilan', 10 => 'Kesepuluh'];
        return 'Pembayaran ' . ($names[$n] ?? ('ke-' . $n));
    }

    private function vendorSummary(Pengajuan $p): array
    {
        $total = (float) $p->divisiItems()->where('approval_status', '!=', 'rejected')->selectRaw('COALESCE(SUM(ROUND(qty * price,2)),0) AS total')->value('total');
        $records = DB::table('pengajuan_vendor')->where('pengajuan_id', $p->id)->orderBy('id')->get();
        $payments = $records->whereIn('status', ['posted', 'hold'])->values();
        $description = $this->vendorDescriptions([$p->id])->get($p->id) ?: ('Director #' . $p->id);
        $items = $p->divisiItems()->where('approval_status', '!=', 'rejected')->orderBy('id')->get()->map(fn($item) => [
            'supplier' => $item->supplier,
            'description' => $item->description ?: $item->nama_barang,
            'amount' => round((float) $item->qty * (float) $item->price, 2),
        ])->values();
        $finance = Pengajuan::whereIn('id', $payments->pluck('finance_pengajuan_id')->filter())->get(['id', 'status', 'created_at'])->keyBy('id');
        $sequence = 0;
        foreach ($records as $payment) {
            if ($payment->status === 'queued')
                continue;
            $sequence++;
            $payment->payment_type = $this->vendorPaymentLabel($sequence);
            $payment->description = $description;
            $linked = $finance->get($payment->finance_pengajuan_id);
            $payment->finance_status = $linked?->status;
            $payment->finance_submission_date = $linked?->created_at?->format('d-m-Y');
        }
        $paid = round((float) $payments->where('status', 'posted')->sum('amount'), 2);
        $remaining = max(0, round($total - $paid, 2));
        $approved = round((float) $payments->filter(fn($v) => $v->status === 'posted' && $v->finance_pengajuan_id && $v->finance_detail_id && $v->finance_status === 'approved')->sum('amount'), 2);
        $submitted = round((float) $payments->filter(fn($v) => $v->status === 'posted' && $v->finance_pengajuan_id && $v->finance_detail_id && $v->finance_status !== null)->sum('amount'), 2);
        $actual = (float) DB::table('kreditor_mutasi')->where('pengajuan_id', $p->id)->where('status', 'posted')->sum('nominal');
        $approvalRemaining = max(0, round($total - $actual, 2));
        $status = $total > 0 && $approvalRemaining <= 0 ? 'Lunas' : ($total > 0 && $remaining <= 0 ? ($approved >= $total ? 'Waiting Payment' : ($submitted >= $total ? 'Waiting Approval' : 'Ready to Submit')) : ($paid > 0 ? 'Partial' : ($payments->contains('status', 'hold') ? 'Hold' : 'Unpaid')));
        return ['id' => $p->id, 'type' => $p->type_pengajuan, 'submission_date' => $p->created_at?->format('d-m-Y'), 'total' => $total, 'paid' => $paid, 'remaining' => $remaining, 'queued' => $records->isNotEmpty(), 'payments' => $payments, 'items' => $items, 'next_payment_label' => $this->vendorPaymentLabel($sequence + 1), 'actual_paid' => $actual, 'approved_amount' => $approved, 'approval_remaining' => $approvalRemaining, 'status' => $status];
    }

    public function vendorList(Request $request)
    {
        abort_unless($this->vendorFinance(), 403);
        $q = Pengajuan::where('is_hidden', 0)->where('type_pengajuan', 'Director')->whereIn('id', DB::table('pengajuan_vendor')->select('pengajuan_id'));
        if ($request->filled('pengajuan_id'))
            $q->where('id', $request->pengajuan_id);
        $totals = DB::table('pengajuan_divisi')->where('approval_status', '!=', 'rejected')->selectRaw('pengajuan_id, SUM(ROUND(qty * price,2)) AS total')->groupBy('pengajuan_id');
        $paid = DB::table('pengajuan_vendor')->where('status', 'posted')->selectRaw('pengajuan_id, SUM(amount) AS paid')->groupBy('pengajuan_id');
        $outstanding = DB::query()->fromSub((clone $q)->select('id')->toBase(), 'vp')->leftJoinSub($totals, 'vt', 'vt.pengajuan_id', '=', 'vp.id')->leftJoinSub($paid, 'pp', 'pp.pengajuan_id', '=', 'vp.id')->selectRaw('COALESCE(SUM(GREATEST(0, COALESCE(vt.total,0)-COALESCE(pp.paid,0))),0) AS outstanding')->value('outstanding');
        return response()->json(($request->has('page') ? $q->latest()->orderByDesc('id')->forPage(max(1, (int) $request->page), 10)->get() : $q->latest()->get())->map(fn($p) => $this->vendorSummary($p)))->header('X-Vendor-Outstanding', (string) $outstanding);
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
        $v = $request->validate(['amount' => 'required|numeric|gt:0|decimal:0,2', 'note' => 'nullable|string|max:2000', 'payment_date' => 'required|date']);
        return DB::transaction(function () use ($id, $v, $request) {
            $p = Pengajuan::where('type_pengajuan', 'Director')->lockForUpdate()->findOrFail($id);
            $summary = $this->vendorSummary($p);
            abort_unless($p->status === 'approved' && $summary['queued'], 422, 'Pengajuan belum siap dibayar');
            if ($request->filled('payment_id')) {
                $payment = DB::table('pengajuan_vendor')->where('pengajuan_id', $id)->where('id', $request->payment_id)->lockForUpdate()->first();
                abort_unless($payment && in_array($payment->status, ['posted', 'hold'], true) && !$payment->finance_pengajuan_id && !$payment->finance_detail_id, 422, 'Payment tidak dapat diedit');
                abort_if(DB::table('kreditor_mutasi')->where('pengajuan_vendor_id', $payment->id)->where('status', 'posted')->exists(), 422, 'Payment tercatat di Kreditor; nominal terkunci');
                $limit = round($summary['remaining'] + ($payment->status === 'posted' ? (float) $payment->amount : 0), 2);
                abort_if((float) $v['amount'] > $limit, 422, 'Nominal melebihi sisa');
                DB::table('pengajuan_vendor')->where('id', $payment->id)->update(array_merge($v, ['updated_at' => now()]));
                return response()->json($this->vendorSummary($p));
            }
            abort_if(DB::table('kreditor_mutasi')->where('pengajuan_id', $id)->whereIn('status', ['pending', 'hold', 'posted'])->whereNull('pengajuan_vendor_id')->exists(), 422, 'Gunakan Kreditor untuk pembayaran pengajuan ini');
            abort_if(round((float) $v['amount'], 2) > $summary['remaining'], 422, 'Nominal melebihi sisa pembayaran');
            DB::table('pengajuan_vendor')->insert(array_merge($v, ['payment_type' => $summary['next_payment_label'], 'pengajuan_id' => $id, 'user_id' => auth()->id(), 'status' => 'posted', 'payment_method' => 'transfer', 'created_at' => now(), 'updated_at' => now()]));
            return response()->json($this->vendorSummary($p));
        });
    }

    private function directorAttachmentCounts($ids)
    {
        return DB::table('pengajuan_files')->whereIn('pengajuan_id', $ids->unique()->values())
            ->where('type', 'image')->groupBy('pengajuan_id')
            ->selectRaw('pengajuan_id, COUNT(*) as image_count')->pluck('image_count', 'pengajuan_id');
    }

    // Negative drawer IDs identify Kreditor mutasi, never Vendor Payment IDs.
    private function kreditorDraftQuery()
    {
        return DB::table('kreditor_mutasi as m')->join('kreditor as k', 'k.id', '=', 'm.kreditor_id')
            ->join('pengajuans as p', 'p.id', '=', 'm.pengajuan_id')->where('p.status', 'approved')
            ->whereNull('m.pengajuan_vendor_id')->whereNull('m.finance_pengajuan_id')->whereNull('m.finance_detail_id')
            ->whereIn('m.status', ['pending', 'hold', 'posted'])->whereColumn('k.pengajuan_id', 'm.pengajuan_id');
    }
    private function draftVendorPhone($name)
    {
        if (!is_string($name) || trim($name) === '')
            return null;
        $ids = DB::table('vendors')->where('nama_vendor', $name)->pluck('id')
            ->merge(DB::table('suppliers')->where('name', $name)->whereNotNull('vendor_id')->pluck('vendor_id'))->unique()->values();
        return $ids->count() === 1 ? DB::table('vendors')->where('id', $ids->first())->value('no_telp') : null;
    }
    private function kreditorDraftRow($m)
    {
        $m->no_telp = $this->draftVendorPhone($m->vendor_name);
        $m->id = -(int) $m->id;
        $m->amount = $m->nominal;
        $m->payment_date = $m->tanggal;
        $m->note = $m->keterangan;
        $m->payment_type = 'Kreditor';
        $m->source = 'kreditor';
        $m->status = $m->status === 'hold' ? 'hold' : 'posted';
        return $m;
    }
    private function lockMixedDrafts(array $ids)
    {
        $positive = array_values(array_filter($ids, fn($id) => $id > 0));
        $negative = array_values(array_map(fn($id) => abs((int) $id), array_filter($ids, fn($id) => $id < 0)));
        $vendors = DB::table('pengajuan_vendor as v')->join('pengajuans as p', 'p.id', '=', 'v.pengajuan_id')->whereIn('v.id', $positive)->orderBy('v.id')->lockForUpdate()->get(['v.*', 'p.bank_account', 'p.vendor_name'])->map(function ($v) {
            $v->no_telp = $this->draftVendorPhone($v->vendor_name);
            return $v;
        });
        $mutasi = $this->kreditorDraftQuery()->whereIn('m.id', $negative)->where('m.status', '!=', 'hold')->orderBy('m.id')->lockForUpdate()->get(['m.*', 'k.description', 'k.supplier as vendor_name', 'k.no_po', 'k.no_invoice_spk', 'k.kategori', 'k.bank_account'])->map(fn($m) => $this->kreditorDraftRow($m));
        return $vendors->concat($mutasi);
    }
    private function linkMixedDraft($v, $parent, $detail)
    {
        $data = ['finance_pengajuan_id' => $parent, 'finance_detail_id' => $detail, 'updated_at' => now()];
        if ($v->id < 0)
            DB::table('kreditor_mutasi')->where('id', abs($v->id))->update($data);
        else {
            DB::table('pengajuan_vendor')->where('id', $v->id)->update($data);
            DB::table('kreditor_mutasi')->where('pengajuan_vendor_id', $v->id)->update($data);
        }
    }
    // Resolve only the paid item and its linked PR item, not other vendors' photos.
    private function kreditorAttachmentFiles($kreditorId)
    {
        $item = DB::table('kreditor as k')->join('pengajuan_divisi as d', 'd.id', '=', 'k.pengajuan_divisi_id')
            ->where('k.id', $kreditorId)->select('d.id', 'd.pengajuan_id', 'd.source_detail_id')->first();
        if (!$item)
            return collect();
        $items = collect([$item]);
        if ($item->source_detail_id) {
            $source = DB::table('pengajuan_divisi')->where('id', $item->source_detail_id)->first();
            if ($source)
                $items->push($source);
        }
        return \App\Models\PengajuanFile::where('type', 'image')->where(function ($q) use ($items) {
            foreach ($items as $i) {
                $q->orWhere(function ($q) use ($i) {
                    $q->where('pengajuan_id', $i->pengajuan_id)->where('pengajuan_divisi_id', $i->id);
                });
            }
        })->whereIn('pengajuan_id', DB::table('pengajuans')->where('is_hidden', 0)->select('id'))->get();
    }

    public function vendorDrafts()
    {
        abort_unless($this->vendorFinance(), 403);
        $rows = DB::table('pengajuan_vendor as v')->join('pengajuans as p', 'p.id', '=', 'v.pengajuan_id')->where('p.type_pengajuan', 'Director')->whereIn('v.status', ['posted', 'hold'])->whereNull('v.finance_pengajuan_id')->select('v.*', 'p.vendor_name', 'p.bank_account')->orderByDesc('v.id')->get();
        $counts = $this->directorAttachmentCounts($rows->pluck('pengajuan_id'));
        $descriptions = $this->vendorDescriptions($rows->pluck('pengajuan_id')->unique());
        $history = DB::table('pengajuan_vendor')->whereIn('pengajuan_id', $rows->pluck('pengajuan_id')->unique())->where('status', '!=', 'queued')->orderBy('id')->get(['id', 'pengajuan_id'])->groupBy('pengajuan_id');
        $labels = [];
        foreach ($history as $group)
            foreach ($group->values() as $i => $entry)
                $labels[$entry->id] = $this->vendorPaymentLabel($i + 1);
        foreach ($rows as $row) {
            $row->no_telp = $this->draftVendorPhone($row->vendor_name);
            $row->payment_type = $labels[$row->id] ?? $row->payment_type;
            $row->attachment_count = (int) ($counts[$row->pengajuan_id] ?? 0);
            $row->description = $this->vendorDescription($row);
        }
        $kr = $this->kreditorDraftQuery()->orderByDesc('m.id')->get(['m.*', 'k.description', 'k.supplier as vendor_name', 'k.no_po', 'k.no_invoice_spk', 'k.kategori', 'k.bank_account', 'p.request_type', 'p.type_pengajuan', 'k.source_type'])->map(fn($m) => $this->kreditorDraftRow($m));
        foreach ($kr as $m)
            $m->attachment_count = $this->kreditorAttachmentFiles($m->kreditor_id)->count();
        return response()->json($rows->concat($kr)->values());
    }

    public function vendorHold(Request $request, $id)
    {
        abort_unless($this->vendorFinance(), 403);
        $v = $request->validate(['hold' => 'required|boolean', 'confirmed' => 'accepted']);
        return DB::transaction(function () use ($id, $v) {
            $ref = DB::table('pengajuan_vendor')->where('id', $id)->first();
            abort_unless($ref, 404);
            $p = Pengajuan::where('type_pengajuan', 'Director')->lockForUpdate()->findOrFail($ref->pengajuan_id);
            $row = DB::table('pengajuan_vendor')->where('id', $id)->lockForUpdate()->first();
            abort_unless($row && !$row->finance_pengajuan_id && $row->status === ($v['hold'] ? 'posted' : 'hold'), 422, 'Status payment berubah');
            if (!$v['hold'])
                abort_if((float) $row->amount > $this->vendorSummary($p)['remaining'], 422, 'Nominal melebihi sisa');
            DB::table('pengajuan_vendor')->where('id', $id)->update(['status' => $v['hold'] ? 'hold' : 'posted', 'updated_at' => now()]);
            return response()->json($this->vendorSummary($p));
        });
    }

    public function directorImage($id, $fileId)
    {
        $p = Pengajuan::where('type_pengajuan', 'Director')->findOrFail($id);
        abort_unless(auth()->check(), 403);
        abort_if(!$this->canHidePengajuan() && (int) $p->is_hidden === 1, 404);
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
        abort(403, 'Gunakan approval step oleh user approver yang ditunjuk.');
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
    // Called inside the existing Finance transaction. Only mapped rows are affected.
    private function reviseSpkAllocation($detail, ?float $amount, bool $holdOnDelete = false): void
    {
        $source = DB::table('finance_spk_sources')->where('finance_detail_id', $detail->id)->first();
        if (!$source)
            return;
        abort_if($amount !== null && ($amount < 0 || $amount > (float) $detail->total_harga), 422, 'Revisi SPK hanya boleh mengurangi nominal.');
        $spk = \App\Models\Spk::lockForUpdate()->findOrFail($source->spk_id);
        $data = is_string($spk->data) ? json_decode($spk->data, true) : $spk->data;
        $key = $source->payment_id;
        $childIndex = collect($data['payments'] ?? [])->search(fn($p) => ($p['payment_id'] ?? null) === $key && ($p['finance_status'] ?? null) === 'allocated');
        if ($childIndex !== false) {
            $child = $data['payments'][$childIndex];
            abort_unless((int) $child['finance_detail_id'] === (int) $detail->id && (float) $child['allocated_amount'] === (float) $detail->total_harga, 409, 'Alokasi SPK tidak cocok.');
            if ($amount === null) {
                unset($data['payments'][$childIndex]);
                $data['payments'] = array_values($data['payments']);
            } else
                $data['payments'][$childIndex]['allocated_amount'] = $amount;
        } elseif (isset($data['finance_pending_allocations'][$key])) {
            $allocation = $data['finance_pending_allocations'][$key];
            abort_unless((int) $allocation['finance_detail_id'] === (int) $detail->id && (float) $allocation['amount'] === (float) $detail->total_harga, 409, 'Alokasi SPK tidak cocok.');
            if ($amount === null)
                unset($data['finance_pending_allocations'][$key]);
            else
                $data['finance_pending_allocations'][$key]['amount'] = $amount;
        } else {
            abort_if(str_starts_with($key, 'fin_alloc_'), 409, 'Alokasi tidak ditemukan atau sudah direalisasikan.');
            abort_if(collect($data['payments'] ?? [])->contains('finance_parent', $key) || $this->spkPendingAllocated($data, $key) > 0, 409, 'SPK memiliki pembayaran lanjutan.');
            $found = false;
            foreach ($data['payments'] as &$payment) {
                if ((string) ($payment['payment_id'] ?? '') !== $key)
                    continue;
                $found = true;
                $current = !empty($payment['recon_hold']) ? 0 : (float) ($payment['adjustment'] ?: $payment['amount']);
                abort_unless($current === (float) $detail->total_harga, 409, 'Recon SPK berubah.');
                if ($amount === null && $holdOnDelete) {
                    $payment['adjustment'] = 0;
                    $payment['recon_hold'] = true;
                    $payment['adjustment_by'] = auth()->id();
                    $payment['adjustment_at'] = now()->toDateTimeString();
                    unset($data['finance_original_recon'][$key]);
                } elseif ($amount === null) {
                    abort_unless(isset($data['finance_original_recon'][$key]), 409, 'Snapshot Recon lama tidak tersedia; rekonsiliasi manual diperlukan.');
                    foreach (['adjustment', 'recon_hold', 'adjustment_by', 'adjustment_at'] as $field)
                        unset($payment[$field]);
                    $payment = array_replace($payment, $data['finance_original_recon'][$key]);
                    unset($data['finance_original_recon'][$key]);
                } else {
                    $payment['adjustment'] = $amount;
                    $payment['recon_hold'] = $amount == 0;
                    $payment['adjustment_by'] = auth()->id();
                    $payment['adjustment_at'] = now()->toDateTimeString();
                }
                break;
            }
            unset($payment);
            abort_unless($found, 409, 'Payment SPK tidak ditemukan.');
        }
        $spk->update(['data' => $data]);
        if ($amount === null)
            DB::table('finance_spk_sources')->where('id', $source->id)->delete();
    }

    private function financeRevisionAction($parentId, $stepId)
    {
        $v = request()->validate(['finance_action' => 'required|in:reject,price', 'note' => 'required_if:finance_action,reject|nullable|string|max:2000', 'detail_id' => 'required_if:finance_action,price|nullable|integer', 'price' => 'required_if:finance_action,price|nullable|numeric|min:0|max:999999999999|decimal:0,2']);
        return DB::transaction(function () use ($parentId, $stepId, $v) {
            $parent = Pengajuan::lockForUpdate()->findOrFail($parentId);
            abort_unless($parent->type_pengajuan === 'Finance' && $parent->status === 'pending', 422, 'Pengajuan tidak pending');
            $steps = PengajuanApprovalStep::where('pengajuan_id', $parentId)->orderBy('step_order')->lockForUpdate()->get();
            $next = $steps->first(fn($s) => $s->status !== 'approved');
            abort_unless($next && (int) $next->id === (int) $stepId, 422, 'Refresh pengajuan: step berubah');
            if ($v['finance_action'] === 'reject') {
                abort_unless($this->approvalNoteOwner($next, $parent) === (int) auth()->id() && $next->status === 'pending', 403);
                abort_if(trim($v['note']) === '', 422, 'Alasan reject wajib diisi');
                DB::table('pengajuan_approval_steps')->where('id', $stepId)->update(['status' => 'rejected', 'note' => trim($v['note']), 'acted_by_user_id' => auth()->id(), 'approved_at' => null, 'updated_at' => now()]);
                return response()->json(['success' => true]);
            }
            abort_unless($this->vendorFinance(), 403);
            abort_unless(in_array($next->status, ['pending', 'rejected'], true), 422);
            $row = PengajuanDetail::where('pengajuan_id', $parentId)->whereKey($v['detail_id'])->lockForUpdate()->firstOrFail();
            abort_if($steps->contains(fn($s) => (int) $s->step_order === 2 && $s->status === 'approved'), 422, 'Harga terkunci: Checked By sudah approve');
            abort_if(\Illuminate\Support\Facades\Schema::hasColumn('pengajuan_details', 'approval_status') && DB::table('pengajuan_details')->where('pengajuan_id', $parentId)->whereIn('approval_status', ['approved', 'rejected'])->exists(), 422, 'Keputusan item sudah tersimpan');
            abort_if((float) $row->qty <= 0, 422, 'Item hold tidak dapat diubah');
            foreach (['pengajuan_vendor', 'kreditor_mutasi'] as $table) {
                abort_if(DB::table($table)->where('finance_detail_id', $row->id)->exists(), 422, 'Item terhubung pembayaran. Revisi dari sumber pembayaran.');
            }
            abort_if(round((float) $row->harga_satuan, 2) === round((float) $v['price'], 2), 422, 'Harga belum berubah');
            $this->reviseSpkAllocation($row, round($row->qty * $v['price'], 2));
            DB::table('pengajuan_details')->where('id', $row->id)->update(['harga_satuan' => $v['price'], 'total_harga' => round($row->qty * $v['price'], 2), 'updated_at' => now()]);
            if ($next->status === 'rejected') {
                DB::table('pengajuan_approval_steps')->where('id', $stepId)->update(['status' => 'pending', 'updated_at' => now()]);
                $this->scheduleApprovalNotice((int) $parentId, 'next', ':revision:' . Str::uuid());
            }
            return response()->json(['success' => true]);
        }, 3);
    }

    public function approveStep($id)
    {
        abort_unless(auth()->check(), 403);
        $seed = PengajuanApprovalStep::findOrFail($id);
        $parentSeed = Pengajuan::findOrFail($seed->pengajuan_id);
        if (request()->filled('finance_action')) {
            abort_unless($parentSeed->type_pengajuan === 'Finance', 403);
            return $this->financeRevisionAction($seed->pengajuan_id, $id);
        }
        if ($seed->approver_user_id && in_array($parentSeed->request_type, ['purchase_request', 'payment_request', 'reimbursement', 'photo_request'], true))
            return $this->dynamicApprove($id);
        DB::beginTransaction();

        try {

            // =========================
            // 🔥 AMBIL STEP
            // =========================
            $parent = Pengajuan::lockForUpdate()->findOrFail($seed->pengajuan_id);
            $step = PengajuanApprovalStep::lockForUpdate()->findOrFail($id);

            $authorized = $this->approvalNoteOwner($step, $parent) === (int) auth()->id();
            if (!$authorized) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak punya akses approve/step sebelumnya belum di-approve',
                ], 403);
            }

            // =========================
            // 🔥 VALIDASI SUDAH APPROVED
            // =========================
            if ($parent->status !== 'pending' || $step->status !== 'pending') {
                DB::rollBack();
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
                        ->orWhere('status', '!=', 'approved');
                })
                ->exists();

            if ($previousNotApproved) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Step sebelumnya belum di-approve',
                ], 400);
            }

            // =========================
            // 🔥 APPROVE STEP
            // =========================
            if ($parent->type_pengajuan === 'Finance' && strtolower(trim($step->step_name)) === 'approve by') {
                $items = DB::table('pengajuan_details')->where('pengajuan_id', $parent->id)->where('qty', '>', 0)->lockForUpdate()->get();
                $choices = request()->input('finance_item_decisions', []);
                if (!is_array($choices) || count($choices) !== $items->count() || $items->isEmpty()) {
                    DB::rollBack();
                    return response()->json(['message' => 'Pilih ACC atau Reject setiap item non-hold'], 422);
                }
                $acc = 0;
                foreach ($items as $item) {
                    $choice = $choices[$item->id] ?? [];
                    $decision = $choice['status'] ?? '';
                    $remark = $choice['remark'] ?? '';
                    if (!in_array($decision, ['approved', 'rejected'], true) || !is_string($remark) || mb_strlen($remark) > 2000) {
                        DB::rollBack();
                        return response()->json(['message' => 'Keputusan item tidak valid'], 422);
                    }
                    $acc += (int) ($decision === 'approved');
                    if ($decision === 'rejected')
                        $this->reviseSpkAllocation($item, null);
                    DB::table('pengajuan_details')->where('id', $item->id)->update(['approval_status' => $decision, 'approval_remark' => $decision === 'rejected' ? trim($remark) : null, 'approved_by' => auth()->id(), 'approved_at' => now()]);
                }
                if (!$acc) {
                    DB::table('pengajuan_approval_steps')->where('id', $id)->update(['status' => 'rejected', 'acted_by_user_id' => auth()->id(), 'approved_at' => now(), 'updated_at' => now()]);
                    DB::table('pengajuans')->where('id', $parent->id)->update(['status' => 'rejected']);
                    $this->scheduleApprovalNotice((int) $parent->id, 'next');
                    DB::commit();
                    return response()->json(['success' => true, 'message' => 'Seluruh item ditolak']);
                }
            }
            if ($parent->type_pengajuan === 'Director') {
                $ordered = PengajuanApprovalStep::where('pengajuan_id', $parent->id)->orderBy('step_order')->lockForUpdate()->get();
                if ($ordered->get(1)?->id == $step->id && $ordered->last()->id != $step->id) {
                    $this->saveReviewerTwo((int) $parent->id);
                }
                if ($step->step_name === 'Approved By') {
                    $items = DB::table('pengajuan_divisi')->where('pengajuan_id', $parent->id)->lockForUpdate()->get();
                    $choices = request()->input('item_decisions', []);
                    if ($items->isEmpty() || !is_array($choices) || count($choices) !== $items->count()) {
                        DB::rollBack();
                        return response()->json(['message' => 'Lengkapi ACC/Reject setiap barang'], 422);
                    }
                    foreach ($items as $item) {
                        $choice = $choices[$item->id] ?? [];
                        $decision = $choice['status'] ?? '';
                        $remark = trim((string) ($choice['remark'] ?? ''));
                        if (!in_array($decision, ['approved', 'rejected'], true) || mb_strlen($remark) > 2000) {
                            DB::rollBack();
                            return response()->json(['message' => 'Pilih ACC atau Reject setiap item'], 422);
                        }
                        DB::table('pengajuan_divisi')->where('id', $item->id)->update(['approval_status' => $decision, 'approval_remark' => $remark, 'approved_by' => auth()->id(), 'approved_at' => now()]);

                    }
                }
                $note = request()->input('director_note');
                if (is_string($note) && trim($note) !== '') {
                    ApprovalMessage::create([
                        'pengajuan_id' => $parent->id,
                        'user_id' => auth()->id(),
                        'message' => '[Director approval step ' . $step->id . '] ' . trim($note),
                    ]);
                }
            }
            DB::table('pengajuan_approval_steps')->where('id', $id)->update(['status' => 'approved', 'approved_at' => now(), 'acted_by_user_id' => auth()->id(), 'updated_at' => now()]);

            // =========================
            // 🔥 CEK SEMUA STEP
            // =========================
            $remaining = PengajuanApprovalStep::where('pengajuan_id', $step->pengajuan_id)
                ->where(function ($q) {
                    $q->whereNull('status')
                        ->orWhere('status', '!=', 'approved');
                })
                ->count();

            // =========================
            // 🔥 UPDATE STATUS PENGAJUAN
            // =========================
            if ($remaining == 0) {
                if ($parent->type_pengajuan === 'Director') {
                    $approvedItems = DB::table('pengajuan_divisi')
                        ->where('pengajuan_id', $parent->id)
                        ->where('approval_status', 'approved')->lockForUpdate()->get();
                    foreach ($approvedItems as $item) {
                        if (!DB::table('kreditor')->where('pengajuan_divisi_id', $item->id)->exists()) {
                            DB::table('kreditor')->insert([
                                'pengajuan_id' => $parent->id,
                                'pengajuan_divisi_id' => $item->id,
                                'source_type' => 'reimbursement',
                                'bank_account' => $item->bank_account ?: $parent->bank_account,
                                'account_name' => $item->account_name ?: $parent->account_name,
                                'kategori' => $item->category,
                                'tgl_invoice' => $item->tgl_invoice ?? $item->invoice_date ?? $parent->tgl_invoice ?? $parent->invoice_date ?? null,
                                'no_invoice_spk' => ($item->invoice_no ?? $item->no_invoice_spk ?? $item->no_inv ?? $item->no_spk ?? $parent->no_inv ?? $parent->no_spk ?? null) ?: null,
                                'no_po' => ($item->po_no ?? $parent->no_po ?? null) ?: null,
                                'tgl_jt' => $parent->need_date ? \Carbon\Carbon::parse($parent->need_date)->toDateString() : null,
                                'supplier' => $item->supplier ?: $parent->vendor_name,
                                'description' => $item->description ?: $item->nama_barang,
                                'pembelian' => round($item->qty * $item->price, 2),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }

                }
                Pengajuan::where('id', $step->pengajuan_id)
                    ->update([
                        'status' => 'approved',
                        'approved_date' => now(),
                    ]);
            }

            $this->scheduleApprovalNotice((int) $parent->id, 'next');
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
    // Read-only attachment permission; does not grant Finance transaction access.
    private function canViewFinanceAttachments(Pengajuan $parent): bool
    {
        $user = auth()->user();
        if (!$user || $parent->type_pengajuan !== 'Finance' || ((int) $parent->is_hidden && !$this->canHidePengajuan()))
            return false;
        return $this->vendorFinance() || $this->canHidePengajuan()
            || $user->hasAccess('pengajuan_finance')
            || (int) $parent->user_id === (int) $user->id
            || $parent->approvalSteps->contains(fn($step) => (int) $step->approver_user_id === (int) $user->id
                || $this->approvalNoteOwner($step, $parent) === (int) $user->id);
    }

    public function viewDetailImage($detailId)
    {
        $scope = request()->query('photo_scope');
        if (in_array($scope, ['proposal', 'item'], true)) {
            $parent = Pengajuan::with('approvalSteps')->where('type_pengajuan', 'All Divisi')->findOrFail($detailId);
            $viewer = auth()->user();
            abort_unless($viewer, 403);
            abort_if(!$this->canHidePengajuan() && (int) $parent->is_hidden === 1, 404);
            abort_unless($this->canHidePengajuan()
                || $this->purchasingSource($parent)
                || (int) $parent->user_id === (int) $viewer->id
                || in_array((int) $viewer->karyawan?->divisi_id, [25, 26, 38, 32, 46, 37], true)
                || $parent->approvalSteps->contains(fn($step) => (int) $step->approver_user_id === (int) $viewer->id), 403);
            $query = $parent->files()->where('type', 'image');
            if ($scope === 'proposal') {
                abort_unless($parent->request_type === 'photo_request', 404);
                $query->whereNull('pengajuan_divisi_id');
            } else {
                $itemId = (int) request()->query('item_id');
                abort_unless($itemId > 0, 404);
                $query->where('pengajuan_divisi_id', $itemId);
            }
            $files = $query->orderBy('id')->get();
            abort_if($files->isEmpty(), 404, 'Tidak ada gambar');
            return view('pages.pengajuan.viewer', compact('files'));
        }
        $detail = \App\Models\PengajuanDetail::findOrFail($detailId);
        $files = \App\Models\PengajuanFile::where('pengajuan_detail_id', $detailId)->get();
        if (\Illuminate\Support\Facades\Schema::hasColumn('pengajuan_vendor', 'finance_detail_id')) {
            $source = DB::table('pengajuan_vendor')->where('finance_detail_id', $detailId)
                ->where('finance_pengajuan_id', $detail->pengajuan_id)->first();
            if ($source) {
                $director = Pengajuan::where('type_pengajuan', 'Director')->findOrFail($source->pengajuan_id);
                if ($this->vendorFinance() || (int) $director->user_id === (int) auth()->id() || in_array((int) auth()->id(), [133, 215, 190], true)) {
                    $files = $files->concat($director->files()->where('type', 'image')->get())->unique('id')->values();
                }
            }
        }
        $financeParent = Pengajuan::whereKey($detail->pengajuan_id)->where('type_pengajuan', 'Finance')->first();
        if ($financeParent && $this->canViewFinanceAttachments($financeParent)) {
            foreach (DB::table('kreditor_mutasi')->where('finance_pengajuan_id', $detail->pengajuan_id)->where('finance_detail_id', $detailId)->whereNull('pengajuan_vendor_id')->get() as $m) {
                $files = $files->concat($this->kreditorAttachmentFiles($m->kreditor_id));
            }
            $files = $files->unique('id')->values();
        }
        if ($files->isEmpty())
            abort(404, 'Tidak ada gambar');
        if (Pengajuan::whereKey($detail->pengajuan_id)->where('type_pengajuan', 'Finance')->exists()) {
            foreach ($files as $file) {
                $file->setAttribute('preview_url', url('/pengajuan/finance-attachment-image/' . $file->id));
            }
        }
        return view('pages.pengajuan.viewer', compact('files'));
    }

    public function financeAttachmentImage($fileId)
    {
        $file = \App\Models\PengajuanFile::where('type', 'image')->findOrFail($fileId);
        $parent = Pengajuan::findOrFail($file->pengajuan_id);
        if ($parent->type_pengajuan === 'Director') {
            return $this->directorImage($parent->id, $file->id);
        }
        if ($parent->type_pengajuan !== 'Finance') {
            abort_unless(auth()->check() && $file->pengajuan_divisi_id && !(int) $parent->is_hidden, 403);
            if (!$this->vendorFinance()) {
                // Verify that this exact source item is linked to an accessible Finance submission.
                $ids = DB::table('kreditor_mutasi as m')
                    ->join('kreditor as k', 'k.id', '=', 'm.kreditor_id')
                    ->join('pengajuan_divisi as d', 'd.id', '=', 'k.pengajuan_divisi_id')
                    ->join((new PengajuanDetail)->getTable() . ' as fd', function ($join) {
                        $join->on('fd.id', '=', 'm.finance_detail_id')->on('fd.pengajuan_id', '=', 'm.finance_pengajuan_id');
                    })
                    ->whereNull('m.pengajuan_vendor_id')
                    ->where(function ($q) use ($file) {
                        $q->where(function ($q) use ($file) {
                            $q->where('d.id', $file->pengajuan_divisi_id)->where('d.pengajuan_id', $file->pengajuan_id);
                        })->orWhereExists(function ($q) use ($file) {
                            $q->selectRaw('1')->from('pengajuan_divisi as src')
                                ->whereColumn('src.id', 'd.source_detail_id')
                                ->where('src.id', $file->pengajuan_divisi_id)->where('src.pengajuan_id', $file->pengajuan_id);
                        });
                    })->distinct()->pluck('m.finance_pengajuan_id');
                $allowed = Pengajuan::with('approvalSteps')->whereIn('id', $ids)->where('type_pengajuan', 'Finance')->get()
                    ->contains(fn($finance) => $this->canViewFinanceAttachments($finance));
                abort_unless($allowed, 403);
            }
            abort_unless(Storage::disk('public')->exists($file->file_path), 404);
            return Storage::disk('public')->response($file->file_path);
        }
        abort_unless(auth()->check(), 403);
        abort_if(!$this->canHidePengajuan() && (int) $parent->is_hidden === 1, 404);
        abort_unless(Storage::disk('public')->exists($file->file_path), 404);
        return Storage::disk('public')->response($file->file_path);
    }

    public function vendorAttachmentViewer($id)
    {
        abort_unless($this->vendorFinance(), 403);
        if ((int) $id < 0) {
            $m = $this->kreditorDraftQuery()->where('m.id', abs((int) $id))->first(['m.kreditor_id']);
            abort_unless($m, 404);
            $files = $this->kreditorAttachmentFiles($m->kreditor_id);
        } else {
            $director = Pengajuan::where('type_pengajuan', 'Director')->findOrFail($id);
            $files = $director->files()->where('type', 'image')->get();
        }
        abort_if($files->isEmpty(), 404, 'Tidak ada gambar');
        foreach ($files as $file) {
            $file->setAttribute('preview_url', url('/pengajuan/finance-attachment-image/' . $file->id));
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
        abort_unless(auth()->check(), 403);
        $data = Pengajuan::where('is_hidden', 0)->where('status', 'pending')->whereHas('approvalSteps')->with('approvalSteps')->latest()->get()->filter(function ($p) {
            $s = $p->approvalSteps->sortBy('step_order')->first(fn($s) => $s->status !== 'approved');
            return $s && $s->status === 'pending' && $this->approvalNoteOwner($s, $p) === (int) auth()->id();
        })->values();
        return response()->json(['total_pengajuan' => $data->count(), 'total_step' => $data->count(), 'data' => $data]);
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

    private function canAppendFinance(Pengajuan $parent): bool
    {
        return $this->vendorFinance() && $parent->type_pengajuan === 'Finance'
            && $parent->status === 'pending'
            && !$parent->approvalSteps()->where('step_order', '>', 1)->where('status', '!=', 'pending')->exists();
    }

    public function appendFinanceDetails(Request $request, $id)
    {
        abort_unless($this->vendorFinance(), 403);
        $data = $request->validate([
            'vendor_ids' => 'nullable|array|max:100',
            'vendor_ids.*' => 'integer|distinct',
            'vendor_costs' => 'nullable|array|max:100',
            'vendor_costs.*' => 'required|string|max:255',
            'manual' => 'nullable|array|max:100',
            'manual.*.date' => 'required|date_format:Y-m-d',
            'manual.*.no_po' => 'nullable|string|max:255',
            'manual.*.no_inv' => 'nullable|string|max:255',
            'manual.*.type_biaya' => 'nullable|string|max:255',
            'manual.*.no_telp' => 'nullable|string|max:30',
            'manual.*.nama_barang' => 'required|string|max:255',
            'manual.*.qty' => 'required|numeric|min:0.001|max:1000000',
            'manual.*.harga_satuan' => 'required|numeric|min:0|max:100000000000',
        ]);
        $ids = $data['vendor_ids'] ?? [];
        $manual = $data['manual'] ?? [];
        $costs = $data['vendor_costs'] ?? [];
        abort_if(!$ids && !$manual && $request->input('spk_rows', '[]') === '[]', 422, 'Pilih draft atau isi baris manual.');
        return DB::transaction(function () use ($id, $ids, $manual, $costs, $request) {
            // Lock approval steps first, consistent with approveStep().
            PengajuanApprovalStep::where('pengajuan_id', $id)->orderBy('id')->lockForUpdate()->get();
            $parent = Pengajuan::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($this->canAppendFinance($parent), 403, 'Pengajuan sudah diproses approval atau akses ditolak.');
            $vendors = $this->lockMixedDrafts($ids);
            abort_unless($vendors->count() === count($ids) && $vendors->every(fn($v) => $v->status === 'posted' && !$v->finance_pengajuan_id && !$v->finance_detail_id && (float) $v->amount > 0), 422, 'Draft berubah atau sudah digunakan. Refresh drawer.');
            $directorIds = $vendors->filter(fn($v) => $v->id > 0)->pluck('pengajuan_id')->unique();
            abort_unless(Pengajuan::whereIn('id', $directorIds)->where('type_pengajuan', 'Director')->count() === $directorIds->count(), 422, 'Sumber draft tidak valid.');
            $no = (int) PengajuanDetail::where('pengajuan_id', $id)->max('no');
            $insert = function ($row) use ($id, &$no) {
                return DB::table('pengajuan_details')->insertGetId(array_merge($row, [
                    'pengajuan_id' => $id,
                    'no' => ++$no,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            };
            $spkRows = $this->lockSpkFinanceRows($request);
            abort_if(!$ids && !$manual && !$spkRows, 422, 'Tidak ada item.');
            foreach ($spkRows as $row) {
                $r = $row['source'];
                $d = $row['data'];
                $pay = $row['payment'];
                $detailId = $insert([
                    'date' => now()->toDateString(),
                    'no_po' => mb_substr(mb_strtoupper($d['no_po'] ?? ''), 0, 255),
                    'no_inv' => mb_substr(mb_strtoupper($d['no_spk'] ?? ''), 0, 255),
                    'type_biaya' => mb_strtoupper($r['type_biaya']),
                    'nama_barang' => mb_substr(mb_strtoupper(($d['sup'] ?? '') . ' (' . ($pay['note'] ?? '') . ')'), 0, 255),
                    'qty' => 1,
                    'harga_satuan' => $row['amount'],
                    'total_harga' => $row['amount']
                ]);
                $spk = \App\Models\Spk::lockForUpdate()->findOrFail($r['spk_id']);
                $current = is_string($spk->data) ? json_decode($spk->data, true) : $spk->data;
                $mappingId = $r['payment_id'];
                if (!empty($r['pending'])) {
                    $mappingId = 'fin_alloc_' . Str::uuid();
                    $current['payments'][] = ['payment_id' => $mappingId, 'finance_parent' => $r['payment_id'], 'finance_draft_id' => $r['draft_id'], 'amount' => 0, 'adjustment' => 0, 'allocated_amount' => $row['amount'], 'finance_status' => 'allocated', 'recon_hold' => true, 'date' => now()->format('d/m/Y'), 'note' => $pay['note'] ?? '', 'note_tambahan' => 'Allocated By Finance', 'is_request' => true, 'pr_id' => null, 'finance_approved' => false, 'finance_pengajuan_id' => $id, 'finance_detail_id' => $detailId];
                } else {
                    foreach ($current['payments'] as &$payment) {
                        if ((string) ($payment['payment_id'] ?? '') !== $r['payment_id'])
                            continue;
                        $current['finance_original_recon'][$mappingId] = array_intersect_key($payment, array_flip(['adjustment', 'recon_hold', 'adjustment_by', 'adjustment_at']));
                        $payment['adjustment'] = $row['amount'];
                        $payment['recon_hold'] = $row['amount'] == 0;
                        $payment['adjustment_by'] = auth()->id();
                        $payment['adjustment_at'] = now()->format('Y-m-d H:i:s');
                        break;
                    }
                    unset($payment);
                }
                $spk->update(['data' => $current]);
                DB::table('finance_spk_sources')->insert(['spk_id' => $r['spk_id'], 'payment_id' => $mappingId, 'draft_id' => $r['draft_id'], 'finance_pengajuan_id' => $id, 'finance_detail_id' => $detailId]);
            }
            foreach ($manual as $row) {
                $row['type_biaya'] = mb_strtoupper(trim($row['type_biaya'] ?? ''));
                $row['total_harga'] = round($row['qty'] * $row['harga_satuan'], 2);
                $insert($row);
            }
            foreach ($vendors as $v) {
                $detailId = $insert([
                    'date' => $v->payment_date,
                    'no_po' => $v->no_po ?? '',
                    'no_inv' => $v->no_invoice_spk ?? ($v->id < 0 ? '' : ('Director #' . $v->pengajuan_id)),
                    'type_biaya' => mb_strtoupper(trim($costs[$v->id] ?? $v->kategori ?? '')),
                    'no_telp' => $v->no_telp ?? null,
                    'nama_barang' => mb_substr($this->vendorDescription($v), 0, 255),
                    'qty' => 1,
                    'harga_satuan' => $v->amount,
                    'total_harga' => $v->amount
                ]);
                $this->linkMixedDraft($v, $id, $detailId);
            }
            return response()->json(['status' => true, 'message' => 'Baris berhasil ditambahkan.']);
        }, 3);
    }

    public function destroyFinanceDetail($id, $detailId)
    {
        $paths = [];
        try {
            $result = DB::transaction(function () use ($id, $detailId, &$paths) {
                $parent = Pengajuan::whereKey($id)->lockForUpdate()->firstOrFail();
                abort_unless($this->canDeleteFinanceDetail() && $parent->type_pengajuan === 'Finance', 403, 'Hanya role Finance / Finance ACC yang dapat menghapus item Finance');
                abort_if(in_array($parent->status, ['approved', 'rejected'], true), 422, 'Pengajuan sudah diputuskan');
                abort_if(DB::table('pengajuan_approval_steps')->where('pengajuan_id', $id)->whereRaw('LOWER(TRIM(step_name)) = ?', ['approve by'])->where('status', 'approved')->exists(), 422, 'Keputusan item sudah tersimpan');
                abort_if(\Illuminate\Support\Facades\Schema::hasColumn('pengajuan_details', 'approval_status') && DB::table('pengajuan_details')->where('pengajuan_id', $id)->whereIn('approval_status', ['approved', 'rejected'])->exists(), 422, 'Keputusan item sudah tersimpan');
                $rows = PengajuanDetail::where('pengajuan_id', $id)->lockForUpdate()->get();
                $detail = $rows->firstWhere('id', $detailId);
                abort_unless($detail, 404, 'Item tidak ditemukan');
                $spkHeld = DB::table('finance_spk_sources')->where('finance_detail_id', $detailId)->exists();
                if ($spkHeld) {
                    abort_unless($parent->status === 'pending', 422, 'Pengajuan tidak pending');
                    abort_unless(request()->boolean('hold_spk'), 422, 'Konfirmasi Hold Payment SPK diperlukan.');
                    $this->reviseSpkAllocation($detail, null, true);
                }
                // Match both keys: never delete attachments belonging to another item.
                $files = DB::table('pengajuan_files')->where('pengajuan_id', $id)->where('pengajuan_detail_id', $detailId);
                $paths = $files->pluck('file_path')->unique()->values()->all();
                $files->delete();
                $linked = DB::table('pengajuan_vendor')->where('finance_detail_id', $detailId)->lockForUpdate()->get();
                foreach ($linked as $payment) {
                    abort_unless((int) $payment->finance_pengajuan_id === (int) $id && in_array($payment->status, ['posted', 'hold'], true), 422, 'Relasi Vendor Payment tidak valid.');
                    DB::table('pengajuan_vendor')->where('id', $payment->id)->update([
                        'status' => 'hold',
                        'finance_pengajuan_id' => null,
                        'finance_detail_id' => null,
                        'updated_at' => now(),
                    ]);
                    DB::table('kreditor_mutasi')->where('pengajuan_vendor_id', $payment->id)->update(['finance_pengajuan_id' => null, 'finance_detail_id' => null, 'updated_at' => now()]);
                }
                $km = DB::table('kreditor_mutasi')->whereNull('pengajuan_vendor_id')->where('finance_pengajuan_id', $id)->where('finance_detail_id', $detailId)->lockForUpdate()->get();
                abort_if($km->contains('status', 'posted'), 422, 'Pembayaran Kreditor sudah terealisasi; rekonsiliasi dahulu');
                DB::table('kreditor_mutasi')->whereIn('id', $km->pluck('id'))->update(['status' => 'hold', 'finance_pengajuan_id' => null, 'finance_detail_id' => null, 'updated_at' => now()]);
                $detail->delete();

                // Totals are derived by the existing detail view; meta has no total columns.
                return ['status' => true, 'vendor_held' => $linked->isNotEmpty(), 'message' => $spkHeld ? 'Item SPK dikeluarkan; recon normal di-Hold atau alokasi partial dikembalikan ke sisa pembayaran.' : ($linked->isNotEmpty() ? 'Item dihapus dan Vendor Payment dipindahkan ke Hold.' : 'Item berhasil dihapus')];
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
            abort_if(DB::table('finance_spk_sources')->where('finance_pengajuan_id', $id)->exists(), 422, 'SPK terhubung; rekonsiliasi dahulu.');

            if (in_array($pengajuan->request_type, ['purchase_request', 'payment_request'], true)) {
                DB::rollBack();
                return response()->json(['message' => 'Pengajuan PR/Payment Request tidak dapat dihapus melalui flow lama'], 422);
            }
            // 🔥 VALIDASI: hanya owner yang boleh delete
            if ($pengajuan->user_id != auth()->id()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Tidak punya akses hapus',
                ], 403);
            }

            if ($pengajuan->type_pengajuan === 'Director' && (DB::table('pengajuan_vendor')->where('pengajuan_id', $id)->exists() || DB::table('kreditor')->where('pengajuan_id', $id)->exists())) {
                DB::rollBack();
                return response()->json(['status' => false, 'message' => 'Pengajuan sudah memiliki histori pembayaran'], 422);
            }

            // =========================
            // 🔥 HAPUS FILE STORAGE
            // =========================
            if (DB::table('pengajuan_vendor')->where('finance_pengajuan_id', $id)->exists() || DB::table('kreditor_mutasi')->where('finance_pengajuan_id', $id)->exists()) {
                DB::rollBack();
                return response()->json(['status' => false, 'message' => 'Pengajuan terhubung Vendor Payment; rekonsiliasi dahulu.'], 422);
            }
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
