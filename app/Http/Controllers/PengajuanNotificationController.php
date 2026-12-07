<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class PengajuanNotificationController extends Controller {
 public function index(Request $r) {
  $q=DB::table('pengajuan_notifications')->where('user_id',$r->user()->id);
  return response()->json(['unread'=>(clone $q)->whereNull('read_at')->count(),'notifications'=>$q->orderByDesc('id')->limit(30)->get()]);
 }
 public function read(Request $r,int $id) {
  $q=DB::table('pengajuan_notifications')->where('user_id',$r->user()->id)->where('id',$id);
  abort_unless($q->exists(),404); $q->whereNull('read_at')->update(['read_at'=>now()]);
  return response()->json(['ok'=>true]);
 }
}
