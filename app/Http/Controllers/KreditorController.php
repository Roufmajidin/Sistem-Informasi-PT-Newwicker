<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class KreditorController extends Controller
{
    private function guardFinance(): void
    {
        abort_unless(auth()->check() && in_array(strtolower(trim((string) auth()->user()->role)), ['fin', 'finance', 'finance acc', 'fin acc',], true), 403);
    }
    public function index(Request $r)
    {
        $this->guardFinance();
        $tab = $r->query('tab', 'nota');
        abort_unless(in_array($tab, ['nota', 'kontrabon', 'reimbursement', 'legacy', 'purchase', 'lembur'], true), 404);
        $q = DB::table('kreditor')->where('kreditor.is_registered', 0);
        if ($tab === 'legacy') {
            $q->where(function ($q) {
                $q->whereNull('kreditor.source_type')->orWhereNotIn('kreditor.source_type', ['nota', 'kontrabon', 'reimbursement', 'purchase_request', 'lembur']);
            });
        } elseif ($tab === 'purchase') {
            $q->where('kreditor.source_type', 'purchase_request');
        } elseif ($tab === 'lembur') {
            $q->where('kreditor.source_type', 'lembur');
        } else {
            $q->where('kreditor.source_type', $tab);
        }
        if ($r->filled('q'))
            $q->where(function ($q) use ($r) {
                $q->where('kreditor.supplier', 'like', '%' . $r->q . '%')->orWhere('kreditor.description', 'like', '%' . $r->q . '%')->orWhere('kreditor.pengajuan_id', $r->q)->orWhereExists(function ($sub) use ($r) {
                    $sub->selectRaw('1')->from('pengajuan_divisi as sd')->whereColumn('sd.id', 'kreditor.pengajuan_divisi_id')->whereColumn('sd.pengajuan_id', 'kreditor.pengajuan_id')->where(function ($text) use ($r) {
                        $text->where('sd.description', 'like', '%' . $r->q . '%')->orWhere('sd.keterangan', 'like', '%' . $r->q . '%');
                    });
                });
            });
        if ($tab === 'nota' && $r->filled('focus')) {
            $q->where('kreditor.pengajuan_id', (int) $r->query('focus'));
        }
        $grouped = in_array($tab, ['nota', 'purchase', 'reimbursement'], true) && $r->query('mode', 'group') !== 'item';
        $groups = null;
        if ($grouped) {
            $groups = (clone $q)->select('kreditor.pengajuan_id')->whereNotNull('kreditor.pengajuan_id')->groupBy('kreditor.pengajuan_id')->orderByDesc(DB::raw('MAX(kreditor.id)'))->paginate(25)->withQueryString();
            $q = DB::table('kreditor')->where('kreditor.is_registered', 0)->where('kreditor.source_type', $tab === 'purchase' ? 'purchase_request' : $tab)->whereIn('kreditor.pengajuan_id', $groups->pluck('pengajuan_id'));
        }
        $rowQuery = $q->leftJoin('pengajuans as p', 'p.id', '=', 'kreditor.pengajuan_id')->leftJoin('pengajuan_divisi as kd', function ($join) {
            $join->on('kd.id', '=', 'kreditor.pengajuan_divisi_id')->on('kd.pengajuan_id', '=', 'kreditor.pengajuan_id');
        })->select('kreditor.*', 'kd.description as row_description', 'kd.nama_barang as row_name', 'kd.keterangan as row_remark', 'p.keterangan as request_remark', 'p.request_date as tgl_pengajuan', 'p.approved_date', 'p.parent_pengajuan_id as source_pr_id')->orderByDesc('kreditor.id');
        $rows = $grouped ? $rowQuery->get() : $rowQuery->paginate(25)->withQueryString();
        // Resolve phone numbers in one query, preserving database name matching.
        $names = null;
        foreach ($rows as $row) {
            if (in_array($tab, ['nota', 'reimbursement'], true)) {
                $row->description = trim((string) $row->row_description) !== '' ? $row->row_description
                    : (trim((string) $row->description) !== '' ? $row->description : $row->row_name);
            }
            $row->classification_description = $tab === 'nota' && trim((string) $row->row_remark) !== ''
                ? $row->row_remark : $row->description;
            $row->no_telp = null;
            if (!trim((string) $row->supplier))
                continue;
            $part = DB::query()->selectRaw('? as row_id, ? as supplier_name', [$row->id, $row->supplier]);
            $names = $names ? $names->unionAll($part) : $part;
        }
        if ($names) {
            $direct = DB::query()->fromSub(clone $names, 'n')
                ->join('vendors as v', 'v.nama_vendor', '=', 'n.supplier_name')
                ->select('n.row_id', 'v.id as vendor_id');
            $linked = DB::query()->fromSub(clone $names, 'n')
                ->join('suppliers as s', 's.name', '=', 'n.supplier_name')
                ->whereNotNull('s.vendor_id')->select('n.row_id', 's.vendor_id');
            $unique = DB::query()->fromSub($direct->unionAll($linked), 'matches')
                ->selectRaw('row_id, MIN(vendor_id) as vendor_id')
                ->groupBy('row_id')->havingRaw('COUNT(DISTINCT vendor_id) = 1');
            $phones = DB::query()->fromSub($unique, 'u')->join('vendors as v', 'v.id', '=', 'u.vendor_id')
                ->pluck('v.no_telp', 'u.row_id');
            foreach ($rows as $row)
                $row->no_telp = $phones->get($row->id);
        }
        $history = DB::table('kreditor_mutasi')->whereIn('kreditor_id', $rows->pluck('id'))->orderBy('tanggal')->orderBy('id')->get()->groupBy('kreditor_id');
        $vendors = DB::table('pengajuan_vendor as v')->leftJoin('pengajuans as f', 'f.id', '=', 'v.finance_pengajuan_id')->whereIn('v.id', $history->flatten()->pluck('pengajuan_vendor_id')->filter())->select('v.*', 'f.status as finance_status', 'f.created_at as finance_date')->get()->keyBy('id');
        $finance = DB::table('pengajuans')->whereIn('id', $history->flatten()->pluck('finance_pengajuan_id')->filter())->get()->keyBy('id');
        $linkedPayments = collect();
        if ($tab === 'purchase') {
            $linkedPayments = DB::table('pengajuan_divisi as d')
                ->join('pengajuans as p', 'p.id', '=', 'd.pengajuan_id')
                ->whereIn('d.source_detail_id', $rows->pluck('pengajuan_divisi_id')->filter())
                ->where('p.request_type', 'payment_request')
                ->whereIn('p.status', ['pending', 'approved'])
                ->where('d.approval_status', '!=', 'rejected')
                ->select('d.source_detail_id', 'p.id as payment_id', 'p.status')
                ->distinct()->get()->groupBy('source_detail_id');
        }
        return view('pages.kreditor.index', compact('rows', 'history', 'vendors', 'finance', 'tab', 'grouped', 'groups', 'linkedPayments'));
    }
    public function register(Request $r)
    {
        $this->guardFinance();
        $v = $r->validate(['ids' => 'required|array|min:1|max:500', 'ids.*' => 'required|integer|distinct', 'confirmed' => 'accepted']);
        DB::transaction(function () use ($v) {
            $rows = DB::table('kreditor')->whereIn('id', $v['ids'])->orderBy('id')->lockForUpdate()->get();
            abort_unless($rows->count() === count($v['ids']), 422, 'Item tidak ditemukan');
            foreach ($rows as $k) {
                abort_if($k->is_registered, 422, 'Item sudah terdaftar');
                abort_unless(in_array($k->source_type, ['nota', 'reimbursement', 'purchase_request'], true) && DB::table('pengajuans')->where('id', $k->pengajuan_id)->where('status', 'approved')->exists(), 422, 'Pengajuan belum approved atau tipe tidak didukung');
                if ($k->source_type === 'purchase_request') {
                    abort_if(DB::table('pengajuan_divisi as d')->join('pengajuans as p', 'p.id', '=', 'd.pengajuan_id')->where('d.source_detail_id', $k->pengajuan_divisi_id)->where('p.request_type', 'payment_request')->whereIn('p.status', ['pending', 'approved'])->where('d.approval_status', '!=', 'rejected')->exists(), 422, 'PR memiliki Payment Request aktif. Daftarkan Payment Request saja.');
                } elseif ($k->source_type === 'nota') {
                    $source = DB::table('pengajuan_divisi')->where('id', $k->pengajuan_divisi_id)->value('source_detail_id');
                    abort_if($source && DB::table('kreditor')->where('pengajuan_divisi_id', $source)->where('source_type', 'purchase_request')->where('is_registered', 1)->exists(), 422, 'PR sumber sudah masuk ledger. Rekonsiliasi dahulu.');
                }
                DB::table('kreditor')->where('id', $k->id)->update(['is_registered' => 1, 'registered_at' => now(), 'registered_by' => auth()->id(), 'updated_at' => now()]);
            }
        }, 3);
        return back()->with('success', 'Item masuk Kreditor Ledger.');
    }

    public function manualFinanceLink(Request $r, $id)
    {
        $this->guardFinance();
        $v = $r->validate(['finance_pengajuan_id' => 'required|integer|min:1', 'finance_detail_id' => $r->isMethod('post') ? 'required|integer|min:1' : 'nullable', 'remark' => 'nullable|string|max:200']);
        return DB::transaction(function () use ($r, $id, $v) {
            $f = DB::table('pengajuans')->where('id', $v['finance_pengajuan_id'])->where('type_pengajuan', 'Finance')->lockForUpdate()->first();
            abort_unless($f && in_array($f->status, ['pending', 'approved'], true), 422, 'Finance tidak tersedia atau status tidak valid.');
            $m = DB::table('kreditor_mutasi')->where('id', $id)->lockForUpdate()->first();
            abort_unless($m && $m->status === 'pending' && !$m->pengajuan_vendor_id && !$m->finance_pengajuan_id && !$m->finance_detail_id, 422, 'Mutasi bukan draft bebas.');
            abort_unless(DB::table('kreditor')->where('id', $m->kreditor_id)->where('is_registered', 1)->exists(), 422, 'Kreditor belum terdaftar.');
            $q = DB::table('pengajuan_details')->where('pengajuan_id', $f->id)->where('total_harga', $m->nominal);
            foreach (['kreditor_mutasi', 'pengajuan_vendor', 'finance_spk_sources'] as $table) {
                if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'finance_detail_id'))
                    $q->whereNotIn('id', DB::table($table)->whereNotNull('finance_detail_id')->select('finance_detail_id'));
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('pengajuan_details', 'approval_status'))
                $q->where(function ($q) {
                    $q->whereNull('approval_status')->orWhere('approval_status', '!=', 'rejected'); });
            if ($r->isMethod('get'))
                return response()->json(['details' => $q->get()->map(fn($d) => ['id' => $d->id, 'label' => '#' . $d->id . ' · ' . ($d->nama_barang ?? $d->description ?? $d->keterangan ?? 'Detail Finance') . ' · Rp ' . number_format($d->total_harga, 2, ',', '.')])]);
            $d = $q->where('id', $v['finance_detail_id'])->lockForUpdate()->first();
            abort_unless($d, 422, 'Detail tidak cocok atau sudah ditautkan.');
            $history = json_decode($m->link_history ?? '[]', true) ?: [];
            $history[] = ['action' => 'LINK', 'method' => 'MANUAL', 'remark' => $v['remark'] ?? 'MANUAL', 'user_id' => auth()->id(), 'at' => now()->toDateTimeString(), 'before' => ['finance_pengajuan_id' => null, 'finance_detail_id' => null], 'after' => ['finance_pengajuan_id' => $f->id, 'finance_detail_id' => $d->id], 'nominal' => $m->nominal];
            DB::table('kreditor_mutasi')->where('id', $id)->update(['finance_pengajuan_id' => $f->id, 'finance_detail_id' => $d->id, 'link_method' => 'MANUAL', 'linked_by' => auth()->id(), 'linked_at' => now(), 'link_history' => json_encode($history, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
            return back()->with('success', 'Manual Link berhasil.');
        }, 3);
    }

    public function ledger(Request $r)
    {
        $this->guardFinance();
        $q = DB::table('kreditor')->where('is_registered', 1);
        if ($r->filled('q'))
            $q->where(function ($q) use ($r) {
                foreach (['supplier', 'no_po', 'no_invoice_spk', 'description', 'pengajuan_id'] as $f)
                    $q->orWhere($f, 'like', '%' . $r->q . '%'); });
        $mode = $r->query('mode') === 'item' ? 'item' : 'group';
        if ($mode === 'group') {
            // Standalone creditors must never be merged into a single NULL group.
            $key = "CASE WHEN pengajuan_id IS NULL OR pengajuan_id = 0 THEN CONCAT('k-',id) ELSE CONCAT('p-',pengajuan_id) END";
            // Compute the grouping key before aggregation for ONLY_FULL_GROUP_BY compatibility.
            $groupBase = (clone $q)->select('id')->selectRaw("$key AS group_key");
            $pages = DB::query()->fromSub($groupBase, 'kr_base')
                ->selectRaw('group_key, MAX(id) AS latest_id')
                ->groupBy('group_key')->orderByDesc('latest_id')->paginate(100)->withQueryString();
            $rows = DB::table('kreditor')->where('is_registered', 1)
                ->whereIn(DB::raw($key), $pages->pluck('group_key')->all())->orderByDesc('id')->get();
        } else {
            $rows = $q->orderByDesc('id')->paginate(100)->withQueryString();
            $pages = $rows;
        }
        $history = DB::table('kreditor_mutasi')->whereIn('kreditor_id', $rows->pluck('id'))->orderBy('tanggal')->orderBy('id')->get()->groupBy('kreditor_id');
        $vendors = DB::table('pengajuan_vendor')->whereIn('id', $history->flatten()->pluck('pengajuan_vendor_id')->filter())->get()->keyBy('id');
        $finance = DB::table('pengajuans')->whereIn('id', $history->flatten()->pluck('finance_pengajuan_id')->merge($vendors->pluck('finance_pengajuan_id'))->filter())->get()->keyBy('id');
        return view('pages.kreditor.ledger', compact('rows', 'history', 'vendors', 'finance', 'mode', 'pages'));
    }

    public function updateLedger(Request $r, $id)
    {
        $this->guardFinance();
        $rules = ['supplier' => 'nullable|string|max:255', 'kategori' => 'nullable|string|max:150', 'no_invoice_spk' => 'nullable|string|max:150', 'no_po' => 'nullable|string|max:100', 'tgl_invoice' => 'nullable|date_format:Y-m-d', 'tgl_jt' => 'nullable|date_format:Y-m-d', 'description' => 'nullable|string|max:2000', 'finance_remark' => 'nullable|string|max:2000', 'bank_account' => 'nullable|string|max:200', 'account_name' => 'nullable|string|max:200', 'pembelian' => 'required|numeric|gt:0|decimal:0,2|max:999999999999'];
        $field = $r->validate(['field' => 'required|in:' . implode(',', array_keys($rules))])['field'];
        $value = $r->validate(['value' => $rules[$field]])['value'] ?? null;
        DB::transaction(function () use ($id, $field, $value) {
            $k = DB::table('kreditor')->where('id', $id)->where('is_registered', 1)->lockForUpdate()->first();
            abort_unless($k, 404);
            if ($field === 'pembelian')
                abort_if(DB::table('kreditor_mutasi')->where('kreditor_id', $id)->exists(), 422, 'Nominal terkunci setelah ada mutasi.');
            DB::table('kreditor')->where('id', $id)->update([$field => $value, 'last_edited_by' => auth()->id(), 'last_edited_at' => now(), 'updated_at' => now()]);
        }, 3);
        return back()->with('success', 'Ledger updated.');
    }

    public function deletePayment(Request $r, $id)
    {
        $this->guardFinance();
        $r->validate(['confirmed' => 'accepted']);
        return DB::transaction(function () use ($id) {
            $ref = DB::table('kreditor_mutasi')->where('id', $id)->first();
            abort_unless($ref, 404);
            DB::table('pengajuans')->where('id', $ref->pengajuan_id)->lockForUpdate()->first();
            DB::table('kreditor')->where('id', $ref->kreditor_id)->lockForUpdate()->first();
            $m = DB::table('kreditor_mutasi')->where('id', $id)->lockForUpdate()->first();
            abort_unless($m, 404);
            abort_unless(in_array($m->status, ['pending', 'hold'], true) && !$m->pengajuan_vendor_id && !$m->finance_pengajuan_id && !$m->finance_detail_id, 422, 'Record sudah terhubung Finance atau terealisasi. Tidak dapat dihapus.');
            DB::table('kreditor_mutasi')->where('id', $id)->delete();
            return back()->with('success', 'Draft payment record deleted. Available balance restored.');
        }, 3);
    }

    public function kontrabon(Request $r)
    {
        $this->guardFinance();
        $v = $r->validate(['supplier' => 'required|string|max:255', 'bank_account' => 'nullable|string|max:200', 'account_name' => 'nullable|string|max:200', 'kategori' => 'nullable|string|max:150', 'no_invoice_spk' => 'required|string|max:150', 'no_po' => 'nullable|string|max:100', 'tgl_invoice' => 'required|date', 'tgl_jt' => 'nullable|date', 'description' => 'required|string|max:2000', 'pembelian' => 'required|numeric|gt:0|decimal:0,2']);
        DB::table('kreditor')->insert($v + ['source_type' => 'kontrabon', 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
        return redirect()->route('kreditor.index', ['tab' => 'kontrabon']);
    }
    public function hold(Request $r, $id)
    {
        $this->guardFinance();
        $v = $r->validate(['hold' => 'required|boolean', 'confirmed' => 'accepted']);
        return DB::transaction(function () use ($id, $v) {
            $m = DB::table('kreditor_mutasi')->where('id', $id)->lockForUpdate()->first();
            abort_unless($m && !$m->pengajuan_vendor_id && !$m->finance_pengajuan_id && !$m->finance_detail_id && $m->status === ($v['hold'] ? 'pending' : 'hold'), 422, 'Status berubah atau pembayaran sudah terealisasi');
            DB::table('kreditor_mutasi')->where('id', $id)->update(['status' => $v['hold'] ? 'hold' : 'pending', 'updated_at' => now()]);
            return response()->json(['status' => true]);
        }, 3);
    }
    public function realize(Request $r, $id)
    {
        $this->guardFinance();
        $v = $r->validate(['tanggal' => 'required|date_format:Y-m-d|before_or_equal:today']);
        return DB::transaction(function () use ($id, $v) {
            $ref = DB::table('kreditor_mutasi')->where('id', $id)->first();
            abort_unless($ref, 404);
            $f = DB::table('pengajuans')->where('id', $ref->finance_pengajuan_id)->where('type_pengajuan', 'Finance')->lockForUpdate()->first();
            abort_unless($f && $f->status === 'approved', 422, 'Finance belum approved');
            DB::table('pengajuans')->where('id', $ref->pengajuan_id)->lockForUpdate()->first();
            $m = DB::table('kreditor_mutasi')->where('id', $id)->lockForUpdate()->first();
            abort_unless($m && $m->status === 'pending' && !$m->pengajuan_vendor_id && $m->finance_pengajuan_id == $f->id && DB::table('pengajuan_details')->where('id', $m->finance_detail_id)->where('pengajuan_id', $f->id)->where('total_harga', $m->nominal)->exists(), 422, 'Relasi Finance tidak valid');
            DB::table('kreditor_mutasi')->where('id', $id)->update(['status' => 'posted', 'tanggal' => $v['tanggal'], 'updated_at' => now()]);
            $total = DB::table('kreditor')->where('pengajuan_id', $m->pengajuan_id)->sum('pembelian');
            $paid = DB::table('kreditor_mutasi')->where('pengajuan_id', $m->pengajuan_id)->where('status', 'posted');
            $actual = $total > 0 && round($total - (clone $paid)->sum('nominal'), 2) === 0.0 ? $paid->max('tanggal') : null;
            DB::table('pengajuans')->where('id', $m->pengajuan_id)->update(['actual_payment_date' => $actual, 'updated_at' => now()]);
            return back()->with('success', 'Realisasi tercatat');
        }, 3);
    }
    public function dates(Request $r, $id)
    {
        $this->guardFinance();
        $v = $r->validate(['estimate_payment_date' => 'nullable|date_format:Y-m-d', 'actual_payment_date' => 'prohibited']);
        return DB::transaction(function () use ($id, $v) {
            $p = DB::table('pengajuans')->where('type_pengajuan', 'Director')->where('id', $id)->lockForUpdate()->first();
            abort_unless($p, 404);

            DB::table('pengajuans')->where('id', $id)->update($v);
            return response()->json(['status' => true]);
        });
    }
    private function paymentSummary($kreditor): array
    {
        $history = DB::table('kreditor_mutasi')->where('kreditor_id', $kreditor->id);
        $paid = (float) (clone $history)->where('status', 'posted')->sum('nominal');
        $reserved = (float) (clone $history)->whereIn('status', ['pending', 'hold'])->sum('nominal');
        $total = (float) $kreditor->pembelian;
        return [
            'total' => $total,
            'paid' => $paid,
            'reserved' => $reserved,
            'outstanding' => max(0, round($total - $paid, 2)),
            'available' => max(0, round($total - $paid - $reserved, 2)),
        ];
    }

    public function payment(Request $r, $id)
    {
        $this->guardFinance();
        $v = $r->validate([
            'tanggal' => 'required|date_format:Y-m-d',
            'nominal' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/'],
            'keterangan' => 'nullable|string|max:2000',
            'source' => 'nullable|in:Petty Cash,TRF',
        ]);

        return DB::transaction(function () use ($r, $id, $v) {
            $ref = DB::table('kreditor')->where('id', $id)->first();
            abort_unless($ref, 404);
            $pengajuan = DB::table('pengajuans')->where('id', $ref->pengajuan_id)->lockForUpdate()->first();
            abort_unless($pengajuan && $pengajuan->status === 'approved', 422, 'Pengajuan belum final approved.');
            $kreditor = DB::table('kreditor')->where('id', $id)->lockForUpdate()->first();
            abort_unless($kreditor && $kreditor->pengajuan_id == $pengajuan->id, 422, 'Data kreditor berubah.');

            if (in_array($kreditor->source_type, ['nota', 'purchase_request'], true)) {
                $r->validate(['source' => 'required|in:Petty Cash,TRF']);
            }

            // Serialize direct PR payments and creation of linked Payment Requests on the source item.
            if ($kreditor->pengajuan_divisi_id) {
                $item = DB::table('pengajuan_divisi')->where('id', $kreditor->pengajuan_divisi_id)->first();
                if ($kreditor->source_type === 'purchase_request') {
                    abort_unless($item, 422, 'Item PR tidak ditemukan.');
                    DB::table('pengajuan_divisi')->where('id', $item->id)->lockForUpdate()->first();
                    $linked = DB::table('pengajuan_divisi as d')->join('pengajuans as p', 'p.id', '=', 'd.pengajuan_id')
                        ->where('d.source_detail_id', $item->id)->where('p.request_type', 'payment_request')
                        ->whereIn('p.status', ['pending', 'approved'])->where('d.approval_status', '!=', 'rejected')
                        ->lockForUpdate()->first(['d.id']);
                    abort_if($linked, 422, 'Item PR sudah memiliki Payment Request aktif. Bayar melalui Payment Request tersebut.');
                } elseif ($item && $item->source_detail_id) {
                    DB::table('pengajuan_divisi')->where('id', $item->source_detail_id)->lockForUpdate()->first();
                    $direct = DB::table('kreditor as k')->join('kreditor_mutasi as m', 'm.kreditor_id', '=', 'k.id')
                        ->where('k.pengajuan_divisi_id', $item->source_detail_id)->whereIn('m.status', ['pending', 'hold', 'posted'])
                        ->lockForUpdate()->first(['m.id']);
                    abort_if($direct, 422, 'Item PR sudah memiliki Record Payment langsung. Rekonsiliasi dahulu.');
                }
            }
            // Locking reads avoid an older consistent-read snapshot in MySQL.
            $vendorPayment = DB::table('pengajuan_vendor')
                ->where('pengajuan_id', $pengajuan->id)
                ->whereIn('status', ['posted', 'hold'])->where('amount', '>', 0)
                ->lockForUpdate()->first();
            abort_if($vendorPayment, 422, 'Ada Vendor Payment aktif. Rekonsiliasi dahulu.');

            $allocated = DB::table('kreditor_mutasi')->where('kreditor_id', $id)
                ->whereIn('status', ['pending', 'hold', 'posted'])->lockForUpdate()->get(['nominal']);
            // Compare exact integer cents as decimal strings, without float rounding.
            $toCents = static function ($value): string {
                $parts = explode('.', (string) $value, 2);
                return ltrim($parts[0] . str_pad($parts[1] ?? '', 2, '0'), '0') ?: '0';
            };
            // DECIMAL(18,2) fits in signed 64-bit integer cents.
            $available = (int) $toCents($kreditor->pembelian);
            foreach ($allocated as $row) {
                $available -= (int) $toCents($row->nominal);
                if ($available < 0)
                    break;
            }
            abort_if((int) $toCents($v['nominal']) > $available, 422, 'Nominal melebihi saldo yang tersedia.');

            $mutasiId = DB::table('kreditor_mutasi')->insertGetId([
                'kreditor_id' => $id,
                'pengajuan_id' => $pengajuan->id,
                'tanggal' => $v['tanggal'],
                'nominal' => $v['nominal'],
                'keterangan' => $v['keterangan'] ?? null,
                'source' => $v['source'] ?? null,
                'status' => 'pending',
                'user_id' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            if ($r->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Pembayaran berhasil masuk Draft Finance.',
                    'mutasi_id' => $mutasiId,
                ]);
            }
            return back()->with('success', 'Pembayaran berhasil masuk Draft Finance.');
        }, 3);
    }

    // Salin method ini ke dalam class KreditorController.



    public function hutang(\Illuminate\Http\Request $request)
    {
        // $this->guardFinance();

        $today = now()->startOfDay();
        $rows = collect();

        // ==========================================
        // DEFAULT PPN SPK
        // ==========================================
        $defaultPpnRate = 11;

        // ==========================================
        // HELPER BOOLEAN
        // ==========================================
        $toBool = static function ($value) {
            return filter_var(
                $value,
                FILTER_VALIDATE_BOOLEAN
            );
        };

        // ==========================================
        // HELPER NORMALISASI PPN
        // ==========================================
        $normalizePpn = static function ($enabled, $rate) use ($toBool, $defaultPpnRate) {

            if (!$toBool($enabled)) {
                return 0;
            }

            $rate = (float) $rate;

            // PPN aktif tetapi rate kosong atau 0
            if ($rate <= 0) {
                return $defaultPpnRate;
            }

            // Format 0.11 menjadi 11%
            if ($rate > 0 && $rate < 1) {
                $rate *= 100;
            }

            return $rate;
        };

        // ==========================================
        // HELPER PARSE TANGGAL
        // ==========================================
        $parseDate = static function ($value) {

            if (!$value) {
                return null;
            }

            $value = str_ireplace(
                [
                    'Januari',
                    'Februari',
                    'Maret',
                    'Mei',
                    'Juni',
                    'Juli',
                    'Agustus',
                    'Oktober',
                    'Desember'
                ],
                [
                    'January',
                    'February',
                    'March',
                    'May',
                    'June',
                    'July',
                    'August',
                    'October',
                    'December'
                ],
                trim((string) $value)
            );

            $value = preg_replace('/\s*-\s*/', '-', $value);

            foreach ([
                'Y-m-d',
                'd/m/Y',
                'd/m/y',
                'd-M-Y',
                'd-F-Y',
                'd-m-Y'
            ] as $format) {

                $date = \DateTimeImmutable::createFromFormat(
                    '!' . $format,
                    $value
                );

                $errors = \DateTimeImmutable::getLastErrors();

                if (
                    $date &&
                    (
                        !$errors ||
                        (
                            !$errors['warning_count'] &&
                            !$errors['error_count']
                        )
                    )
                ) {
                    return \Carbon\Carbon::instance($date)
                        ->startOfDay();
                }
            }

            return null;
        };

        // ==========================================
        // AMBIL SELURUH SPK
        // TANPA FILTER STATUS APPROVED
        // ==========================================
        $spks = \App\Models\Spk::query()
            ->select('id', 'data', 'status')
            ->lazyById(200);

        foreach ($spks as $spk) {

            $d = $spk->data ?? [];

            if (is_string($d)) {
                $d = json_decode($d, true) ?: [];
            }

            if (!is_array($d)) {
                $d = [];
            }

            // ======================================
            // INITIAL VALUE
            // ======================================
            $subtotal = 0;
            $customTotal = 0;

            $ppnSpk = 0;
            $ppnCustom = 0;
            $totalPpn = 0;

            $purchase = 0;
            $payment = 0;
            $returnBahan = 0;

            $totalHold = 0;
            $totalNotHold = 0;
            $totalAdjustment = 0;
            $totalAllocated = 0;

            $history = [];
            $purchaseHistory = [];

            // ======================================
            // PPN HEADER SPK
            // ======================================
            $ppnEnabled = $toBool(
                $d['ppn_enabled'] ?? false
            );

            $ppnRateOriginal = (float) (
                $d['ppn_rate'] ?? 0
            );

            $ppnRate = $normalizePpn(
                $ppnEnabled,
                $ppnRateOriginal
            );

            $ppnDefaultApplied = (
                $ppnEnabled &&
                $ppnRateOriginal <= 0
            );

            // ======================================
            // TOTAL ITEM SPK
            // ======================================
            foreach (($d['items'] ?? []) as $item) {

                if (!is_array($item)) {
                    continue;
                }

                $itemTotal = (float) (
                    $item['total'] ?? 0
                );

                $subtotal += $itemTotal;

                $itemPpn = 0;

                if ($ppnEnabled && $ppnRate > 0) {

                    $itemPpn = round(
                        $itemTotal * ($ppnRate / 100),
                        2
                    );
                }

                // ==================================
                // PURCHASE HISTORY ITEM
                // ==================================
                $purchaseHistory[] = [
                    'type' => 'item',

                    'kode' => $item['kode'] ?? '',

                    'nama' => $item['nama'] ?? '',

                    'qty' => (float) (
                        $item['qty'] ?? 0
                    ),

                    'harga' => (float) (
                        $item['harga'] ?? 0
                    ),

                    'total' => $itemTotal,

                    'ppn_enabled' => $ppnEnabled,

                    'ppn_rate' => $ppnRate,

                    'ppn' => $itemPpn,

                    'grand_total' => round(
                        $itemTotal + $itemPpn,
                        2
                    ),
                ];

                // ==================================
                // CUSTOM COLUMNS
                // ==================================
                foreach (
                    ($item['custom_columns'] ?? []) as $extra
                ) {

                    if (!is_array($extra) || empty($extra)) {
                        continue;
                    }

                    $extraTotal = (float) (
                        $extra['total'] ?? 0
                    );

                    $customTotal += $extraTotal;

                    // ==============================
                    // PPN CUSTOM COLUMNS
                    // ==============================
                    $extraPpnEnabled = $toBool(
                        $extra['ppn_enabled'] ?? false
                    );

                    $extraPpnRate = $normalizePpn(
                        $extraPpnEnabled,
                        $extra['ppn_rate'] ?? 0
                    );

                    $extraPpn = 0;

                    if (
                        $extraPpnEnabled &&
                        $extraPpnRate > 0
                    ) {

                        $extraPpn = round(
                            $extraTotal * (
                                $extraPpnRate / 100
                            ),
                            2
                        );

                        $ppnCustom += $extraPpn;
                    }

                    // ==============================
                    // PURCHASE HISTORY CUSTOM
                    // ==============================
                    if ($extraTotal != 0) {

                        $purchaseHistory[] = [
                            'type' => 'custom',

                            'kode' => $item['kode'] ?? '',

                            'nama' => $item['nama'] ?? '',

                            'proses' => (
                                $extra['proses'] ?? ''
                            ),

                            'pcs' => (
                                $extra['pcs'] ?? 0
                            ),

                            'set' => (
                                $extra['set'] ?? 0
                            ),

                            'harga' => (float) (
                                $extra['harga'] ?? 0
                            ),

                            'total' => $extraTotal,

                            'ppn_enabled' => (
                                $extraPpnEnabled
                            ),

                            'ppn_rate' => $extraPpnRate,

                            'ppn' => $extraPpn,

                            'grand_total' => round(
                                $extraTotal + $extraPpn,
                                2
                            ),
                        ];
                    }
                }
            }

            // ======================================
            // HITUNG PPN UTAMA SPK
            // ======================================
            if ($ppnEnabled && $ppnRate > 0) {

                $ppnSpk = round(
                    $subtotal * ($ppnRate / 100),
                    2
                );
            }

            // ======================================
            // TOTAL PPN
            // ======================================
            $totalPpn = round(
                $ppnSpk + $ppnCustom,
                2
            );

            // ======================================
            // NILAI SPK TERMASUK PPN
            // SEBELUM RETURN BAHAN
            // ======================================
            $nilaiSpk = round(
                $subtotal +
                $customTotal +
                $totalPpn,
                2
            );

            // ======================================
            // MUTASI PEMBAYARAN SPK
            // ======================================
            foreach (($d['payments'] ?? []) as $p) {

                if (!is_array($p)) {
                    continue;
                }

                $amount = (float) (
                    $p['amount'] ?? 0
                );

                $adjustment = (float) (
                    $p['adjustment'] ?? 0
                );

                $jenis = strtolower(
                    trim((string) ($p['note'] ?? ''))
                );

                // Normalisasi jenis mutasi
                $jenis = preg_replace(
                    '/[\s\-]+/',
                    '_',
                    $jenis
                );

                $isHold = $toBool(
                    $p['recon_hold'] ?? false
                );

                $isRequest = $toBool(
                    $p['is_request'] ?? false
                );

                $isReturn = (
                    $jenis === 'return_bahan'
                );

                $isAllocated = ($p['finance_status'] ?? '') === 'allocated';
                $allocated = $isAllocated ? max(0, (float) ($p['allocated_amount'] ?? 0)) : 0;
                $actual = $isAllocated || $isHold ? 0 : ($adjustment > 0 ? $adjustment : $amount);
                $totalAllocated += $allocated;
                $totalAdjustment += $isAllocated ? 0 : $adjustment;

                // ==================================
                // RETURN BAHAN MENAMBAH HUTANG
                // ==================================
                if ($isAllocated) {
                    // Reservation only; never count as payment or return.
                } elseif ($isReturn) {

                    $returnBahan += $actual;

                } else {

                    // DP
                    // Kasbon
                    // Bahan
                    // Pelunasan
                    // Mutasi pembayaran lainnya

                    $payment += $actual;

                    if ($isHold) {

                        $totalHold += $amount;

                    } else {

                        $totalNotHold += $actual;
                    }
                }

                // ==================================
                // PAYMENT HISTORY
                // ==================================
                $history[] = [

                    'date' => $p['date'] ?? '',

                    'note' => $p['note'] ?? '',

                    'description' => (
                        $p['note_tambahan'] ?? ''
                    ),

                    'amount' => $isAllocated ? $allocated : $amount,
                    'allocated' => $allocated,
                    'actual' => $isReturn ? 0 : $actual,
                    'is_allocated' => $isAllocated,
                    'finance_id' => $p['finance_pengajuan_id'] ?? null,

                    'adjustment' => $adjustment,

                    'hold' => !$isAllocated && $isHold,

                    'request' => $isRequest,

                    'pr_id' => (
                        $p['pr_id'] ?? null
                    ),

                    'payment_id' => (
                        $p['payment_id'] ?? null
                    ),

                    'payment_request_amount' => (float) (
                        $p['payment_request_amount'] ?? 0
                    ),

                    'remaining_amount' => (float) (
                        $p['remaining_amount'] ?? 0
                    ),

                    'is_return_bahan' => $isReturn,

                    'mutation_type' => $isReturn
                        ? 'debit'
                        : 'credit',

                    'effect' => $isReturn
                        ? 'Menambah Hutang'
                        : 'Mengurangi Hutang',
                ];
            }

            // Legacy reservations stored outside payments. Deduplicate by mapping ID.
            $paymentIds = array_column(array_filter($d['payments'] ?? [], 'is_array'), 'payment_id');
            foreach (($d['finance_pending_allocations'] ?? []) as $key => $a) {
                if (!is_array($a) || in_array((string) $key, $paymentIds, true))
                    continue;
                $allocated = max(0, (float) ($a['amount'] ?? 0));
                if (!$allocated)
                    continue;
                $totalAllocated += $allocated;
                $history[] = [
                    'date' => '',
                    'note' => 'Finance',
                    'description' => 'Allocated By Finance',
                    'amount' => $allocated,
                    'adjustment' => 0,
                    'hold' => false,
                    'request' => true,
                    'pr_id' => null,
                    'allocated' => $allocated,
                    'actual' => 0,
                    'is_allocated' => true,
                    'finance_id' => $a['finance_pengajuan_id'] ?? null
                ];
            }

            // ======================================
            // FINAL TOTAL PEMBELIAN
            //
            // SUBTOTAL ITEM
            // + CUSTOM COLUMNS
            // + PPN SPK
            // + PPN CUSTOM
            // + RETURN BAHAN
            // ======================================
            $purchase = round(
                $nilaiSpk + $returnBahan,
                2
            );

            $payment = round($payment, 2);

            $returnBahan = round($returnBahan, 2);

            $totalHold = round($totalHold, 2);

            $totalNotHold = round($totalNotHold, 2);

            $totalAdjustment = round(
                $totalAdjustment,
                2
            );

            // ======================================
            // SALDO AKHIR
            // ======================================
            $balance = round(
                $purchase - $payment,
                2
            );

            // ======================================
            // TANGGAL INVOICE DAN JATUH TEMPO
            // ======================================
            $date = $parseDate(
                $d['tgl_selesai'] ?? null
            );

            // ======================================
            // STATUS TERM
            // ======================================
            if ($balance < 0) {

                $term = 'Lebih Bayar';

            } elseif ($balance == 0) {

                $term = 'Lunas';

            } elseif (!$date) {

                $term = 'Tanggal JT Belum Ada';

            } elseif ($date->lte($today)) {

                $term = 'Sudah Jatuh Tempo';

            } else {

                $term = 'Belum Jatuh Tempo';
            }

            // ======================================
            // DATA UNTUK BLADE
            // ======================================
            $rows->push([

                'spk_id' => $spk->id,

                'category' => 'SPK',

                'status' => $spk->status,

                'kategori_spk' => (
                    $d['kategori'] ?? ''
                ),

                'date' => (
                    $date?->format('d/m/Y') ?? ''
                ),

                'invoice' => (
                    $d['no_spk'] ?? ''
                ),

                'po' => (
                    $d['no_po'] ?? ''
                ),

                'due' => (
                    $date?->format('d/m/Y') ?? ''
                ),

                'supplier' => (
                    $d['sup'] ?? ''
                ),

                'supplier_id' => (
                    $d['sup_id'] ?? null
                ),

                // ==============================
                // BREAKDOWN PEMBELIAN
                // ==============================
                'subtotal' => round($subtotal, 2),

                'custom_total' => round(
                    $customTotal,
                    2
                ),

                'ppn_enabled' => $ppnEnabled,

                'ppn_rate_original' => (
                    $ppnRateOriginal
                ),

                'ppn_rate' => $ppnRate,

                'ppn_default_applied' => (
                    $ppnDefaultApplied
                ),

                'ppn_spk' => $ppnSpk,

                'ppn_custom' => $ppnCustom,

                'total_ppn' => $totalPpn,

                'nilai_spk' => $nilaiSpk,

                'return_bahan' => $returnBahan,

                // ==============================
                // MUTASI
                // ==============================
                'purchase' => $purchase,

                'payment' => $payment,
                'allocated' => round($totalAllocated, 2),

                'total_hold' => $totalHold,

                'total_not_hold' => $totalNotHold,

                'total_adjustment' => (
                    $totalAdjustment
                ),

                'balance' => $balance,

                'term' => $term,

                // ==============================
                // HISTORY MODAL
                // ==============================
                'history' => $history,

                'purchase_history' => (
                    $purchaseHistory
                ),
            ]);
        }

        // ==========================================
        // SORTING BERDASARKAN SUPPLIER
        // ==========================================
        $rows = $rows
            ->sortBy(
                'supplier',
                SORT_NATURAL | SORT_FLAG_CASE
            )
            ->values();

        // ==========================================
        // GRAND TOTAL
        // ==========================================
        $summary = [

            'total_spk' => $rows->count(),
            'allocated' => round($rows->sum('allocated'), 2),

            'subtotal' => round(
                $rows->sum('subtotal'),
                2
            ),

            'custom_total' => round(
                $rows->sum('custom_total'),
                2
            ),

            'total_ppn' => round(
                $rows->sum('total_ppn'),
                2
            ),

            'return_bahan' => round(
                $rows->sum('return_bahan'),
                2
            ),

            'purchase' => round(
                $rows->sum('purchase'),
                2
            ),

            'payment' => round(
                $rows->sum('payment'),
                2
            ),

            'total_hold' => round(
                $rows->sum('total_hold'),
                2
            ),

            'total_not_hold' => round(
                $rows->sum('total_not_hold'),
                2
            ),

            'total_adjustment' => round(
                $rows->sum('total_adjustment'),
                2
            ),

            'balance' => round(
                $rows->sum('balance'),
                2
            ),

            'hutang_positif' => round(
                $rows
                    ->filter(
                        fn($row) => $row['balance'] > 0
                    )
                    ->sum('balance'),
                2
            ),

            'lebih_bayar' => round(
                abs(
                    $rows
                        ->filter(
                            fn($row) => $row['balance'] < 0
                        )
                        ->sum('balance')
                ),
                2
            ),

            'total_spk_ppn' => $rows
                ->where('ppn_enabled', true)
                ->count(),

            'total_spk_ppn_default' => $rows
                ->where('ppn_default_applied', true)
                ->count(),
        ];

        // ==========================================
        // RETURN VIEW
        // ==========================================
        return view(
            'pages.kreditor.hutang',
            compact('rows', 'summary')
        );
    }



}
