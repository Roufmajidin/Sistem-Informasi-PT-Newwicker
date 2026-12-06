<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class KreditorController extends Controller
{
    private function guardFinance(): void
    {
        abort_unless(auth()->check() && in_array(strtolower(trim((string) auth()->user()->role)), ['fin', 'finance', 'finance acc', 'fin acc'], true), 403);
    }
    public function index(Request $r)
    {
        $this->guardFinance();
        $tab = $r->query('tab', 'nota');
        abort_unless(in_array($tab, ['nota', 'kontrabon', 'reimbursement', 'legacy', 'purchase', 'lembur'], true), 404);
        $q = DB::table('kreditor');
        if ($tab === 'legacy') {
            $q->where(function ($q) {
                $q->whereNull('source_type')->orWhereNotIn('source_type', ['nota', 'kontrabon', 'reimbursement', 'purchase_request', 'lembur']); });
        } elseif ($tab === 'purchase') {
            $q->where('source_type', 'purchase_request');
        } elseif ($tab === 'lembur') {
            $q->where('source_type', 'lembur');
        } else {
            $q->where('source_type', $tab);
        }
        if ($r->filled('q'))
            $q->where(function ($q) use ($r) {
                $q->where('kreditor.supplier', 'like', '%' . $r->q . '%')->orWhere('kreditor.description', 'like', '%' . $r->q . '%')->orWhere('kreditor.pengajuan_id', $r->q); });
        $rows = $q->leftJoin('pengajuans as p', 'p.id', '=', 'kreditor.pengajuan_id')->select('kreditor.*', 'p.request_date as tgl_pengajuan', 'p.approved_date')->orderByDesc('kreditor.id')->paginate(25)->withQueryString();
        // Resolve phone numbers in one query, preserving database name matching.
        $names = null;
        foreach ($rows as $row) {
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
        return view('pages.kreditor.index', compact('rows', 'history', 'vendors', 'finance', 'tab'));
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
        ]);

        return DB::transaction(function () use ($r, $id, $v) {
            $ref = DB::table('kreditor')->where('id', $id)->first();
            abort_unless($ref, 404);
            $pengajuan = DB::table('pengajuans')->where('id', $ref->pengajuan_id)->lockForUpdate()->first();
            abort_unless($pengajuan && $pengajuan->status === 'approved', 422, 'Pengajuan belum final approved.');
            $kreditor = DB::table('kreditor')->where('id', $id)->lockForUpdate()->first();
            abort_unless($kreditor && $kreditor->pengajuan_id == $pengajuan->id, 422, 'Data kreditor berubah.');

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
}
