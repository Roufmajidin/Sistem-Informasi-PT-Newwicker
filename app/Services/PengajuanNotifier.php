<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use App\Events\PengajuanNotificationCreated;
class PengajuanNotifier {
 public function send(int $id,int $recipient,string $actor,string $kind,string $key): void {
  $name=DB::table('users')->where('id',$recipient)->value('name');
  if (!$name) return;
  $ref='A-'.$id;
  $message=match($kind){
   'created'=>"Hello, $name. Request number $ref has been submitted by $actor and is awaiting your review and approval.",
   'approved'=>"Hello, $name. Your request, $ref, has completed the approval process. Please review the final decision.",
   'rejected'=>"Hello, $name. Your request, $ref, has been rejected. Please review the decision.",
   default=>"Hello, $name. Request number $ref has been approved by $actor and is now awaiting your review and approval."
  };
  $row=['user_id'=>$recipient,'pengajuan_id'=>$id,'event_key'=>$key,'title'=>in_array($kind,['approved','rejected'])?'Approval completed':'Approval required','message'=>$message,'created_at'=>now(),'read_at'=>null];
  if (!DB::table('pengajuan_notifications')->insertOrIgnore($row)) return;
  $saved=DB::table('pengajuan_notifications')->where('pengajuan_id',$id)->where('event_key',$key)->where('user_id',$recipient)->first();
  event(new PengajuanNotificationCreated($recipient,(array)$saved));
  \Illuminate\Support\Facades\Log::info('Approval notification dispatched',['pengajuan_id'=>$id,'recipient_id'=>$recipient]);
 }
}
