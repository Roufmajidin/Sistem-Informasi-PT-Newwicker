<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Pps extends Model {
 protected $table='pps';
 protected $fillable=['article_code','product_name','pfi_code','data','signature','pps_date','created_by'];
 protected $casts=['data'=>'array','signature'=>'array','pps_date'=>'date:Y-m-d'];
 public function attachments(){return $this->hasMany(PpsAttachment::class);}
 public function creator(){return $this->belongsTo(User::class,'created_by');}
}
