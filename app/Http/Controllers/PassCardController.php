<?php
namespace App\Http\Controllers;
use App\Models\{Po,DetailPo};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class PassCardController extends Controller {
 private function canSign(Request $r): bool {
  // Temporary manual entry by authenticated users.
  return $r->user() !== null;
 }
 public function index(Request $r) {
  $q=trim((string)$r->query('q',''));
  $rows=DB::table('pass_cards as p')->leftJoin('users as u','u.id','=','p.created_by')->select('p.*','u.name as creator')->when($q!=='',fn($b)=>$b->where(fn($x)=>$x->where('p.po_no','like','%'.$q.'%')->orWhere('p.article_code','like','%'.$q.'%')))->orderByDesc('p.id')->paginate(25)->withQueryString();
   $canSign=$this->canSign($r);
  return view('pages.pps.pass_card',compact('rows','q','canSign'));
 }
 public function save(Request $r) {
  $v=$r->validate(['id'=>'nullable|integer','card_date'=>'required|date_format:Y-m-d','po_id'=>'nullable|integer|exists:po,id','detail_po_id'=>'nullable|integer','po_no'=>'required|string|max:100','article_code'=>'required|string|max:100','pass_mr_ley'=>'sometimes|boolean','sign_date'=>'nullable|date_format:Y-m-d','comment_mr_ley'=>'nullable|string|max:5000','bom'=>'required|boolean','cad'=>'required|boolean','master_sample'=>'required|boolean']);
  if(!empty($v['po_id'])) { $po=Po::findOrFail($v['po_id']); $v['po_no']=(string)$po->order_no; }
  if(!empty($v['detail_po_id'])) { $item=DetailPo::findOrFail($v['detail_po_id']); if(empty($v['po_id']) || (int)$item->po_id!==(int)$v['po_id']) throw ValidationException::withMessages(['article_code'=>'Article tidak sesuai PO']); $code=trim((string)($item->detail['nw_code']??'')); if($code===''||$code==='-') throw ValidationException::withMessages(['article_code'=>'Isi article manual']); $v['article_code']=$code; }
  $id=$v['id']??null; unset($v['id']); $v['po_id']=$v['po_id']??null; $v['detail_po_id']=$v['detail_po_id']??null;
  return DB::transaction(function()use($r,$v,$id){
   $old=$id?DB::table('pass_cards')->where('id',$id)->lockForUpdate()->first():null; if($id&&!$old) abort(404);
   foreach(['pass_mr_ley','sign_date','comment_mr_ley'] as $key) { if(!array_key_exists($key,$v)) $v[$key]=$old->$key??($key==='pass_mr_ley'?false:null); }
   if($v['pass_mr_ley'] && empty($v['sign_date'])) throw ValidationException::withMessages(['sign_date'=>'Tanggal sign wajib diisi']);
   if ((bool)($old->pass_mr_ley??false)!==(bool)$v['pass_mr_ley'] || ($old->sign_date??null)!==($v['pass_mr_ley']?$v['sign_date']:null) || (string)($old->comment_mr_ley??'')!==(string)($v['comment_mr_ley']??'')) {
    abort_unless($this->canSign($r),403,'Hanya signer yang ditunjuk boleh mengubah sign/comment Mr Ley');
   }
   $v['sign_date']=$v['pass_mr_ley']?$v['sign_date']:null;
   $v['signed_by']=$v['pass_mr_ley']?($old && $old->pass_mr_ley && $old->sign_date===$v['sign_date']?$old->signed_by:$r->user()->id):null;
   $v['updated_at']=now();
   if($old) DB::table('pass_cards')->where('id',$id)->update($v); else $id=DB::table('pass_cards')->insertGetId($v+['created_by'=>$r->user()->id,'created_at'=>now()]);
   return response()->json(['id'=>$id,'message'=>'Pass Card tersimpan']);
  });
 }
 public function destroy(Request $r, int $id){
  DB::transaction(function() use($r,$id){
   $row=DB::table('pass_cards')->where('id',$id)->lockForUpdate()->first();
   abort_unless($row,404);
   abort_unless((int)$row->created_by === (int)$r->user()->id,403);
   DB::table('pass_cards')->where('id',$id)->delete();
  });
  return response()->json(['message'=>'Pass Card berhasil dihapus']);
 }
}
