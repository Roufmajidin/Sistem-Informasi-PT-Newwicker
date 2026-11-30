<?php
namespace App\Http\Controllers;
use App\Models\Po;
use App\Models\PackingEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class PackingController extends Controller
{
    private string $password = '1234';
    private function guard(Request $r): void { abort_unless($r->session()->get('packing_access') === true, 403); }
    public function unlock(Request $r) {
        $r->validate(['password'=>'required|string|max:200']);
        if (!hash_equals($this->password,$r->input('password'))) return back()->withErrors(['password'=>'Password salah.']);
        $r->session()->regenerate(); $r->session()->put('packing_access',true); return redirect()->route('produksi.packing');
    }
    public function lock(Request $r) { $r->session()->forget('packing_access'); return redirect()->route('produksi.packing'); }
    private function category() { return DB::table('upah_active')->where('is_active',1)->whereRaw('LOWER(TRIM(nama)) = ?', ['packing'])->first(); }
    private function item($detail): array {
        $d=is_array($detail->detail)?$detail->detail:(json_decode($detail->detail,true)?:[]);
        $photo=$d['photo']??null; if(is_array($photo)) $photo=$photo['url']??$photo['path']??null;
        if(!$photo && filter_var($d['no_']??'',FILTER_VALIDATE_URL)) $photo=$d['no_'];
        if(is_string($photo)&&$photo&&!preg_match('~^(https?://|/)~i',$photo)) $photo=asset('storage/'.ltrim($photo,'/'));
        return ['id'=>$detail->id,'article'=>$d['article_nr_']??$d['article_nr_nw']??$d['nw_code']??$d['article_nr']??'-','name'=>$d['description']??$d['nw_description']??$d['nama']??$d['item']??'-','qty'=>is_numeric($d['qty']??null)?(float)$d['qty']:0,'image'=>$photo];
    }
    public function index(Request $r) {
        $unlocked=$r->session()->get('packing_access')===true;
        if(!$unlocked) return view('pages.tomo.packing',compact('unlocked'));
        $search=trim((string)$r->query('search',''));
        $pos=Po::with('detailPos')->when($search!=='',function($q)use($search){$q->where(function($q)use($search){$q->where('order_no','like',"%$search%")->orWhere('company_name','like',"%$search%")->orWhereHas('detailPos',fn($d)=>$d->where('detail','like',"%$search%"));});})->orderByRaw("CAST(TRIM(SUBSTRING_INDEX(TRIM(SUBSTRING_INDEX(order_no, '-', 1)), ' ', -1)) AS UNSIGNED) DESC")->orderByRaw("CAST(TRIM(SUBSTRING_INDEX(order_no, '-', -1)) AS UNSIGNED) DESC")->orderByDesc('id')->paginate(15)->withQueryString();
        $ids=$pos->getCollection()->flatMap(fn($p)=>$p->detailPos->pluck('id'));
        $progress=PackingEntry::query()->whereIn('detail_po_id',$ids)->selectRaw('detail_po_id, sub_id, SUM(qty) as total')->groupBy('detail_po_id','sub_id')->get()->groupBy('detail_po_id');
        $cards=$pos->getCollection()->map(function($p)use($progress){return ['id'=>$p->id,'po'=>$p->order_no,'buyer'=>$p->company_name,'items'=>$p->detailPos->map(function($d)use($progress){$i=$this->item($d);$i['progress']=($progress->get($d->id)??collect())->pluck('total','sub_id');return $i;})->filter(fn($i)=>$i['qty']>0)->values()];});
        return view('pages.tomo.packing',compact('unlocked','search','pos','cards'));
    }
    public function masters(Request $r) { $this->guard($r); $c=$this->category(); return response()->json(['workers'=>$c?DB::table('pekerja_active')->where('upah_active_id',$c->id)->where('is_active',1)->orderBy('nama')->get(['id','nama']):[], 'subs'=>$c?DB::table('sub_upah_active')->where('upah_active_id',$c->id)->where('is_active',1)->orderBy('sort_order')->get(['id','nama']):[]]); }
    public function worker(Request $r) { $this->guard($r); $v=$r->validate(['nama'=>'required|string|max:150']); $c=$this->category(); abort_unless($c,422,'Kategori Packing belum aktif.'); $name=trim($v['nama']); abort_if($name==='',422,'Nama wajib diisi.'); $old=DB::table('pekerja_active')->where('upah_active_id',$c->id)->where('nama',$name)->first(); if($old){abort_unless($old->is_active,422,'Pekerja tidak aktif. Hubungi admin.');return response()->json($old);} $data=['nama'=>$name,'upah_active_id'=>$c->id,'is_active'=>1,'added_by'=>$r->user()?->id,'created_at'=>now(),'updated_at'=>now()]; if(\Illuminate\Support\Facades\Schema::hasColumn('pekerja_active','posisi')) $data['posisi']=$c->nama; $id=DB::table('pekerja_active')->insertGetId($data); return response()->json(['id'=>$id,'nama'=>$name]); }
    public function history(Request $r) { $this->guard($r); return response()->json(PackingEntry::query()->orderByDesc('id')->limit(200)->get()); }
    public function store(Request $r) {
        $this->guard($r); $v=$r->validate(['po_id'=>'required|integer','detail_po_id'=>'required|integer','notes'=>'nullable|string|max:3000','rows'=>'required|array|min:1|max:100','rows.*.worker_id'=>'required|integer','rows.*.sub_id'=>'required|integer','rows.*.qty'=>'required|integer|min:1|max:999999']);
        $c=$this->category(); abort_unless($c,422,'Kategori Packing belum aktif.');
        DB::transaction(function()use($v,$c,$r){$po=Po::findOrFail($v['po_id']);$d=$po->detailPos()->whereKey($v['detail_po_id'])->lockForUpdate()->firstOrFail();$i=$this->item($d);$batch=(string)\Illuminate\Support\Str::uuid();$totals=[];
        foreach($v['rows'] as $row){$w=DB::table('pekerja_active')->where('upah_active_id',$c->id)->where('is_active',1)->find($row['worker_id']);$s=DB::table('sub_upah_active')->where('upah_active_id',$c->id)->where('is_active',1)->find($row['sub_id']);abort_unless($w&&$s,422,'Pekerja atau jenis packing tidak aktif.');$sid=$s->id;$totals[$sid]=($totals[$sid]??0)+$row['qty'];$existing=PackingEntry::query()->where('detail_po_id',$d->id)->where('sub_id',$sid)->sum('qty');if($existing+$row['qty']>$i['qty']) throw ValidationException::withMessages(['rows'=>'Qty '.$s->nama.' melebihi Qty PO.']);PackingEntry::create(['batch_id'=>$batch,'po_id'=>$po->id,'detail_po_id'=>$d->id,'po_code'=>$po->order_no,'article_code'=>$i['article'],'item_name'=>$i['name'],'worker_id'=>$w->id,'worker_name'=>$w->nama,'sub_id'=>$sid,'sub_name'=>$s->nama,'qty'=>$row['qty'],'notes'=>$v['notes']??null,'added_by'=>$r->user()?->id]);}
        });return response()->json(['success'=>true]);
    }
}
