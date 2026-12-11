<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PpsAttachment extends Model {
 protected $fillable=['pps_id','row_uuid','section','file_path','original_name','mime_type','file_size','uploaded_by'];
 public function pps(){return $this->belongsTo(Pps::class);}
}
