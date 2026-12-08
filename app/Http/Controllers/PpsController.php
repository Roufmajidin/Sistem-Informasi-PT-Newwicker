<?php
namespace App\Http\Controllers;
use App\Models\Pps;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Style\Border;
class PpsController extends Controller {
 public function index(Request $r){
  $q=trim((string)$r->query('q',''));
  $rows=Pps::query()->with('creator:id,name')->select(['id','article_code','product_name','pfi_code','pps_date','created_by','updated_at'])->when($q!=='',fn($b)=>$b->where(fn($x)=>$x->where('article_code','like','%'.$q.'%')->orWhere('product_name','like','%'.$q.'%')->orWhere('pfi_code','like','%'.$q.'%')))->latest('id')->paginate(25)->withQueryString();
  return view('pages.pps.index',compact('rows','q'));
 }
 private function payload(Request $r):array {
  $v=$r->validate(['article_code'=>'required|string|max:100','product_name'=>'required|string|max:255','pfi_code'=>'required|string|max:100','pps_date'=>'required|date_format:Y-m-d','data'=>'required|array:size,photo,points,notes','data.size'=>'nullable|string|max:1000','data.photo'=>'nullable|string|max:2800000','data.points'=>'present|array|max:100','data.points.*'=>'array:name,values','data.points.*.name'=>'required|string|max:150','data.points.*.values'=>'required|array|max:100','data.points.*.values.*'=>'nullable|string|max:3000','data.notes'=>'present|array|max:100','data.notes.*'=>'nullable|string|max:3000','signature'=>'required|array|size:7','signature.*'=>'array:department,name','signature.*.department'=>'required|string|max:50','signature.*.name'=>'nullable|string|max:100']);
  $photo=$v['data']['photo']??'';
  if($photo){ if(!preg_match('~^data:image/(png|jpeg|webp);base64,(.+)$~D',$photo,$m)||!($raw=base64_decode($m[2],true))||strlen($raw)>2000000||!($info=@getimagesizefromstring($raw))||!in_array($info['mime'],['image/png','image/jpeg','image/webp'],true)||$info[0]*$info[1]>16000000) throw \Illuminate\Validation\ValidationException::withMessages(['data.photo'=>'Foto tidak valid atau terlalu besar.']); }
  return $v;
 }
 public function store(Request $r){$v=$this->payload($r);$v['created_by']=$r->user()->id;$p=Pps::create($v);return response()->json(['id'=>$p->id,'message'=>'PPS berhasil disimpan'],201);}
 public function show(Pps $pps){return response()->json($pps);}
 public function update(Request $r,Pps $pps){abort_unless((int)$pps->created_by===(int)$r->user()->id,403);$pps->update($this->payload($r));return response()->json(['id'=>$pps->id,'message'=>'PPS berhasil diperbarui']);}
 public function excel(Pps $pps){
  $book=new Spreadsheet();$s=$book->getActiveSheet();$s->setTitle('PPS');$d=$pps->data??[];
  $put=function($cell,$value)use($s){$s->setCellValueExplicit($cell,(string)$value,DataType::TYPE_STRING);};
  $merge=function($range,$value)use($s,$put){$s->mergeCells($range);$put(explode(':',$range)[0],$value);};
  foreach(range('A','N') as $c)$s->getColumnDimension($c)->setWidth(8);
  $merge('A1:N1','PRE PRODUCTION SAMPLE CARD');$s->getRowDimension(1)->setRowHeight(27);
  $r=2;foreach(['PFI'=>$pps->pfi_code,'PRODUCT NAME'=>$pps->product_name,'ARTICLE CODE'=>$pps->article_code,'OVER ALL SIZE'=>$d['size']??''] as $k=>$v){$merge("A$r:D$r",$k);$merge("E$r:K$r",$v);$s->getRowDimension($r)->setRowHeight(max(22,15*ceil(mb_strlen($v)/48)));$r++;}
  $s->mergeCells('L2:N5');if(!empty($d['photo'])&&function_exists('imagecreatefromstring')){$raw=base64_decode(explode(',',$d['photo'],2)[1]??'',true);$im=$raw?@imagecreatefromstring($raw):false;if($im){$drawing=new MemoryDrawing();$drawing->setImageResource($im);$drawing->setRenderingFunction(MemoryDrawing::RENDERING_PNG);$drawing->setMimeType(MemoryDrawing::MIMETYPE_PNG);$drawing->setCoordinates('L2');$drawing->setWidthAndHeight(150,85);$drawing->setWorksheet($s);}}
  $headers=[1];$merge("A$r:N$r",'MATERIAL & TECHNICAL DETAILS');$headers[]=$r++;
  foreach($d['points']??[] as $p){foreach($p['values']??[''] as $i=>$v){$merge("A$r:D$r",$i===0?$p['name']:'');$merge("E$r:N$r",$v);$s->getRowDimension($r)->setRowHeight(max(18,15*max(ceil(mb_strlen((string)$v)/75),substr_count((string)$v,"\n")+1)));$r++;}}
  $merge("A$r:N$r",'NOTES PPS');$headers[]=$r++;foreach($d['notes']??[] as $i=>$v){$merge("A$r:B$r",$i+1);$merge("C$r:N$r",$v);$s->getRowDimension($r)->setRowHeight(max(18,15*max(ceil(mb_strlen((string)$v)/90),substr_count((string)$v,"\n")+1)));$r++;}
  $merge("A$r:N$r",'Cirebon, '.$pps->pps_date->format('d/m/Y'));$r++;$s->getRowDimension($r)->setRowHeight(60);
  foreach(array_values($pps->signature??[]) as $i=>$a){if($i>6)break;$l=chr(65+$i*2);$h=chr(66+$i*2);$merge("$l$r:$h$r",'');$n=$r+1;$merge("$l$n:$h$n",$a['name']??'');$n++;$merge("$l$n:$h$n",$a['department']??'');}
  $end=$r+2;$s->getStyle("A1:N$end")->getFont()->setName('Arial')->setSize(10);$s->getStyle("A1:N$end")->getAlignment()->setWrapText(true)->setVertical('center');$s->getStyle("A1:N$end")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CCCCCC');foreach($headers as $h){$s->getStyle("A$h:N$h")->getFont()->setBold(true);$s->getStyle("A$h:N$h")->getFill()->setFillType('solid')->getStartColor()->setRGB('EAEAEA');}$s->getStyle('A1')->getAlignment()->setHorizontal('center');$s->getStyle("A$r:N$end")->getAlignment()->setHorizontal('center');$s->setShowGridlines(false);$s->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4)->setOrientation(PageSetup::ORIENTATION_PORTRAIT)->setFitToWidth(1)->setFitToHeight(0)->setPrintArea("A1:N$end");$s->getPageMargins()->setTop(.3)->setBottom(.3)->setLeft(.25)->setRight(.25);
  $safe = static function ($value) {
   $value = preg_replace('~[\x00-\x1F\x7F<>:"/\\\\|?*]+~u', '-', (string) $value);
   return trim(mb_substr($value, 0, 65), ' .-') ?: 'NA';
  };
  $filename = 'PPS - '.$safe($pps->product_name).' - '.$safe($pps->article_code).' - '.$pps->pps_date->format('d-m-Y').'.xlsx';
  return response()->streamDownload(function()use($book){(new Xlsx($book))->save('php://output');},$filename,['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
 }
}
